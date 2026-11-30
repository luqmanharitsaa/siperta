<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Alat;
use App\Models\Peminjaman;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** UC-08: Pencatatan pengembalian alat. */
class PengembalianController extends Controller
{
    public const KONDISI = [
        'baik' => 'Baik',
        'rusak' => 'Rusak',
        'hilang' => 'Hilang',
    ];

    public function index(Request $request): View
    {
        $term = trim($request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? '');
        $pattern = '%'.addcslashes($term, '\\%_').'%';

        $items = Peminjaman::query()
            ->with(['user:id,nama,nim_nip,prodi_organisasi', 'alat:id,nama_alat,kategori'])
            ->where('jenis', Peminjaman::JENIS_ALAT)
            ->where('status', Peminjaman::STATUS_DIPINJAM)
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w
                ->whereLike('kode_booking', $pattern)
                ->orWhereHas('user', fn ($u) => $u->whereLike('nama', $pattern)->orWhereLike('nim_nip', $pattern))
                ->orWhereHas('alat', fn ($a) => $a->whereLike('nama_alat', $pattern))))
            ->orderBy('tanggal_kembali')
            ->paginate(10)
            ->withQueryString();

        $riwayat = Peminjaman::query()
            ->with(['user:id,nama,nim_nip', 'alat:id,nama_alat'])
            ->where('jenis', Peminjaman::JENIS_ALAT)
            ->whereIn('status', [Peminjaman::STATUS_DIKEMBALIKAN, Peminjaman::STATUS_BERMASALAH])
            ->latest('waktu_kembali_aktual')
            ->limit(5)
            ->get();

        return view('admin.pengembalian.index', [
            'items' => $items,
            'term' => $term,
            'riwayat' => $riwayat,
            'terlambat' => Peminjaman::where('jenis', Peminjaman::JENIS_ALAT)
                ->where('status', Peminjaman::STATUS_DIPINJAM)
                ->whereDate('tanggal_kembali', '<', today())
                ->count(),
        ]);
    }

    public function create(Peminjaman $peminjaman): View
    {
        abort_unless($peminjaman->isAlat() && $peminjaman->status === Peminjaman::STATUS_DIPINJAM, 404);

        return view('admin.pengembalian.create', ['p' => $peminjaman->load(['user', 'alat'])]);
    }

    public function store(Request $request, Peminjaman $peminjaman): RedirectResponse
    {
        $request->merge(['catatan_pengembalian' => trim((string) $request->input('catatan_pengembalian')) ?: null]);
        $data = $request->validate([
            'kondisi' => ['required', Rule::in(array_keys(self::KONDISI))],
            'catatan_pengembalian' => ['nullable', 'required_unless:kondisi,baik', 'string', 'min:5', 'max:1000'],
        ], [
            'kondisi.required' => 'Pilih kondisi alat saat dikembalikan.',
            'kondisi.in' => 'Kondisi tidak valid.',
            'catatan_pengembalian.required_unless' => 'Catatan wajib diisi jika alat rusak atau hilang.',
            'catatan_pengembalian.min' => 'Catatan minimal 5 karakter.',
            'catatan_pengembalian.max' => 'Catatan maksimal 1.000 karakter.',
        ]);

        $p = DB::transaction(function () use ($peminjaman, $data) {
            $p = Peminjaman::whereKey($peminjaman->id)->lockForUpdate()->firstOrFail();

            if (! $p->isAlat() || $p->status !== Peminjaman::STATUS_DIPINJAM) {
                throw ValidationException::withMessages([
                    'aksi' => "Pengembalian hanya untuk alat berstatus Dipinjam (status saat ini: {$p->status}).",
                ]);
            }

            $alat = Alat::whereKey($p->alat_id)->lockForUpdate()->firstOrFail();
            $baik = $data['kondisi'] === 'baik';

            if ($baik) {
                $alat->increment('jumlah_stok', $p->jumlah_pinjam);
            }

            $catatan = $data['catatan_pengembalian'] ?? null;
            $p->status = $baik ? Peminjaman::STATUS_DIKEMBALIKAN : Peminjaman::STATUS_BERMASALAH;
            $p->catatan_pengembalian = $baik ? $catatan : '['.self::KONDISI[$data['kondisi']].'] '.$catatan;
            $p->waktu_kembali_aktual = now();
            // Terlambat jika dikembalikan setelah hari tanggal_kembali rencana berakhir.
            $p->is_terlambat = $p->tanggal_kembali !== null && today()->gt($p->tanggal_kembali);
            $p->save();

            return $p;
        });

        $pesan = $p->status === Peminjaman::STATUS_DIKEMBALIKAN
            ? "Pengembalian {$p->kode_booking} dicatat. Stok alat bertambah {$p->jumlah_pinjam} unit."
            : "Pengembalian {$p->kode_booking} dicatat sebagai Bermasalah. Stok alat tidak ditambahkan.";

        return redirect()->route('admin.pengembalian.index')
            ->with('success', $pesan.($p->is_terlambat ? ' Peminjaman ini terlambat dikembalikan.' : ''));
    }
}
