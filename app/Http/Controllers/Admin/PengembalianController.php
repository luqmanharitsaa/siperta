<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Alat;
use App\Models\Peminjaman;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** UC-08: Pencatatan pengembalian alat. */
class PengembalianController extends Controller
{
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

    /**
     * Pengembalian parsial per unit: jumlah_baik + jumlah_rusak + jumlah_hilang wajib = jumlah_pinjam.
     * Baik → kembali ke stok baik (jumlah_stok), Rusak → stok_rusak, Hilang → tidak ke stok mana pun.
     */
    public function store(Request $request, Peminjaman $peminjaman): RedirectResponse
    {
        $request->merge(['catatan_pengembalian' => trim((string) $request->input('catatan_pengembalian')) ?: null]);
        $bermasalah = (int) $request->input('jumlah_rusak') > 0 || (int) $request->input('jumlah_hilang') > 0;

        $validator = Validator::make($request->all(), [
            'jumlah_baik' => ['required', 'integer', 'min:0'],
            'jumlah_rusak' => ['required', 'integer', 'min:0'],
            'jumlah_hilang' => ['required', 'integer', 'min:0'],
            'catatan_pengembalian' => [Rule::requiredIf($bermasalah), 'nullable', 'string', 'min:5', 'max:1000'],
        ], [
            'jumlah_baik.required' => 'Jumlah unit baik wajib diisi (isi 0 jika tidak ada).',
            'jumlah_rusak.required' => 'Jumlah unit rusak wajib diisi (isi 0 jika tidak ada).',
            'jumlah_hilang.required' => 'Jumlah unit hilang wajib diisi (isi 0 jika tidak ada).',
            'jumlah_baik.integer' => 'Jumlah unit baik harus bilangan bulat.',
            'jumlah_rusak.integer' => 'Jumlah unit rusak harus bilangan bulat.',
            'jumlah_hilang.integer' => 'Jumlah unit hilang harus bilangan bulat.',
            'jumlah_baik.min' => 'Jumlah unit baik tidak boleh negatif.',
            'jumlah_rusak.min' => 'Jumlah unit rusak tidak boleh negatif.',
            'jumlah_hilang.min' => 'Jumlah unit hilang tidak boleh negatif.',
            'catatan_pengembalian.required' => 'Catatan wajib diisi jika ada unit yang rusak atau hilang.',
            'catatan_pengembalian.min' => 'Catatan minimal 5 karakter.',
            'catatan_pengembalian.max' => 'Catatan maksimal 1.000 karakter.',
        ]);

        $validator->after(function ($v) use ($peminjaman) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }
            $d = $v->validated();
            $total = (int) $d['jumlah_baik'] + (int) $d['jumlah_rusak'] + (int) $d['jumlah_hilang'];
            if ($total !== (int) $peminjaman->jumlah_pinjam) {
                $v->errors()->add('jumlah_baik', "Total unit (baik + rusak + hilang = {$total}) harus sama dengan jumlah dipinjam ({$peminjaman->jumlah_pinjam} unit).");
            }
        });

        $data = $validator->validate();

        $p = DB::transaction(function () use ($peminjaman, $data) {
            $p = Peminjaman::whereKey($peminjaman->id)->lockForUpdate()->firstOrFail();

            if (! $p->isAlat() || $p->status !== Peminjaman::STATUS_DIPINJAM) {
                throw ValidationException::withMessages([
                    'aksi' => "Pengembalian hanya untuk alat berstatus Dipinjam (status saat ini: {$p->status}).",
                ]);
            }

            $baik = (int) $data['jumlah_baik'];
            $rusak = (int) $data['jumlah_rusak'];
            $hilang = (int) $data['jumlah_hilang'];

            // Baris alat dikunci; perubahan lewat save() agar ringkasan kondisi ikut sinkron.
            $alat = Alat::whereKey($p->alat_id)->lockForUpdate()->firstOrFail();
            $alat->jumlah_stok += $baik;
            $alat->stok_rusak += $rusak;
            $alat->save();

            $catatan = $data['catatan_pengembalian'] ?? null;
            $masalah = $rusak > 0 || $hilang > 0;

            $p->status = $masalah ? Peminjaman::STATUS_BERMASALAH : Peminjaman::STATUS_DIKEMBALIKAN;
            $p->catatan_pengembalian = $masalah
                ? "Baik: {$baik}, Rusak: {$rusak}, Hilang: {$hilang}. {$catatan}"
                : $catatan;
            $p->waktu_kembali_aktual = now();
            // Terlambat jika dikembalikan setelah hari tanggal_kembali rencana berakhir.
            $p->is_terlambat = $p->tanggal_kembali !== null && today()->gt($p->tanggal_kembali);
            $p->save();

            return [$p, $baik, $rusak, $hilang];
        });

        [$p, $baik, $rusak, $hilang] = $p;

        $pesan = $p->status === Peminjaman::STATUS_DIKEMBALIKAN
            ? "Pengembalian {$p->kode_booking} dicatat. {$baik} unit kembali ke stok baik."
            : "Pengembalian {$p->kode_booking} dicatat sebagai Bermasalah: {$baik} baik (kembali ke stok), {$rusak} rusak (masuk stok rusak), {$hilang} hilang.";

        return redirect()->route('admin.pengembalian.index')
            ->with('success', $pesan.($p->is_terlambat ? ' Peminjaman ini terlambat dikembalikan.' : ''));
    }
}