<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Alat;
use App\Models\Peminjaman;
use App\Models\Ruangan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** UC-07: Verifikasi peminjaman (Figma 2003:8594 / 8764, detail 11855 / 11877). */
class VerifikasiController extends Controller
{
    public const FILTER_STATUS = [
        'menunggu' => Peminjaman::STATUS_MENUNGGU,
        'disetujui' => Peminjaman::STATUS_DISETUJUI,
        'dipinjam' => Peminjaman::STATUS_DIPINJAM,
        'ditolak' => Peminjaman::STATUS_DITOLAK,
        'dikembalikan' => Peminjaman::STATUS_DIKEMBALIKAN,
        'bermasalah' => Peminjaman::STATUS_BERMASALAH,
    ];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(array_keys(self::FILTER_STATUS))],
            'jenis' => ['nullable', Rule::in(Peminjaman::JENIS)],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $status = $filters['status'] ?? null;
        $jenis = $filters['jenis'] ?? null;
        $term = trim($filters['q'] ?? '');
        $pattern = '%'.addcslashes($term, '\\%_').'%';

        $items = Peminjaman::query()
            ->with(['user:id,nama,nim_nip,prodi_organisasi', 'alat:id,nama_alat,kategori', 'ruangan:id,nama_ruang,gedung,lantai', 'verifikator:id,nama'])
            ->when($status, fn ($q) => $q->where('status', self::FILTER_STATUS[$status]))
            ->when($jenis, fn ($q) => $q->where('jenis', $jenis))
            // whereLike(caseSensitive: false) = ILIKE di PostgreSQL.
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w
                ->whereLike('kode_booking', $pattern)
                ->orWhereLike('keperluan', $pattern)
                ->orWhereHas('user', fn ($u) => $u->whereLike('nama', $pattern)->orWhereLike('nim_nip', $pattern))
                ->orWhereHas('ruangan', fn ($r) => $r->whereLike('nama_ruang', $pattern))
                ->orWhereHas('alat', fn ($a) => $a->whereLike('nama_alat', $pattern))))
            // Yang menunggu tampil paling atas, lalu terbaru.
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [Peminjaman::STATUS_MENUNGGU])
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $bulanIni = [now()->startOfMonth(), now()->endOfMonth()];
        $perStatus = Peminjaman::query()->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');

        return view('admin.verifikasi.index', [
            'items' => $items,
            'status' => $status,
            'jenis' => $jenis,
            'term' => $term,
            'perStatus' => $perStatus,
            'stat' => [
                'menunggu' => (int) $perStatus->get(Peminjaman::STATUS_MENUNGGU, 0),
                'disetujuiBulanIni' => Peminjaman::where('status', Peminjaman::STATUS_DISETUJUI)->whereBetween('updated_at', $bulanIni)->count(),
                'ditolakBulanIni' => Peminjaman::where('status', Peminjaman::STATUS_DITOLAK)->whereBetween('updated_at', $bulanIni)->count(),
                'ruanganTerpakai' => Peminjaman::where('jenis', Peminjaman::JENIS_RUANGAN)
                    ->whereIn('status', Peminjaman::STATUS_MENEMPATI)
                    ->whereDate('tanggal_pinjam', today())
                    ->distinct()->count('ruangan_id'),
                'totalRuangan' => Ruangan::count(),
                // Alat Disetujui (termasuk yang disetujui otomatis) yang menunggu diambil fisik.
                'siapDiambil' => Peminjaman::where('jenis', Peminjaman::JENIS_ALAT)->where('status', Peminjaman::STATUS_DISETUJUI)->count(),
            ],
        ]);
    }

    public function show(Peminjaman $peminjaman): View
    {
        $peminjaman->load(['user', 'alat', 'ruangan', 'verifikator:id,nama']);

        // Info bentrok untuk ruangan yang masih menunggu (dibantu sebelum admin menekan Setujui).
        $bentrok = collect();
        if (! $peminjaman->isAlat() && $peminjaman->status === Peminjaman::STATUS_MENUNGGU) {
            $bentrok = Peminjaman::query()
                ->with('user:id,nama')
                ->where('ruangan_id', $peminjaman->ruangan_id)
                ->whereKeyNot($peminjaman->id)
                ->bentrokDengan($peminjaman->tanggal_pinjam->toDateString(), $peminjaman->jam_mulai, $peminjaman->jam_selesai)
                ->get();
        }

        return view('admin.verifikasi.show', [
            'p' => $peminjaman,
            'bentrok' => $bentrok,
        ]);
    }

    public function setujui(Request $request, Peminjaman $peminjaman): RedirectResponse
    {
        $admin = $request->user();

        $kode = DB::transaction(function () use ($peminjaman, $admin) {
            $p = $this->kunciMenunggu($peminjaman);

            $p->isAlat() ? $this->setujuiAlat($p) : $this->setujuiRuangan($p);

            $p->status = Peminjaman::STATUS_DISETUJUI;
            $p->verified_by = $admin->id;
            $p->alasan_penolakan = null;
            $p->save();

            return $p->kode_booking;
        });

        return redirect()->route('admin.verifikasi.show', $peminjaman)
            ->with('success', "Pengajuan {$kode} disetujui.");
    }

    public function tolak(Request $request, Peminjaman $peminjaman): RedirectResponse
    {
        $request->merge(['alasan_penolakan' => trim((string) $request->input('alasan_penolakan'))]);
        $data = $request->validate([
            'alasan_penolakan' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'alasan_penolakan.required' => 'Alasan penolakan wajib diisi.',
            'alasan_penolakan.min' => 'Alasan penolakan minimal 5 karakter.',
            'alasan_penolakan.max' => 'Alasan penolakan maksimal 1.000 karakter.',
        ]);

        $kode = DB::transaction(function () use ($peminjaman, $request, $data) {
            $p = $this->kunciMenunggu($peminjaman);
            $p->status = Peminjaman::STATUS_DITOLAK;
            $p->alasan_penolakan = $data['alasan_penolakan'];
            $p->verified_by = $request->user()->id;
            $p->save();

            return $p->kode_booking;
        });

        return redirect()->route('admin.verifikasi.show', $peminjaman)
            ->with('success', "Pengajuan {$kode} ditolak. Alasan penolakan sudah dikirim ke peminjam.");
    }

    /** Alat yang sudah disetujui diambil peminjam: Disetujui → Dipinjam. */
    public function serahkan(Peminjaman $peminjaman): RedirectResponse
    {
        $kode = DB::transaction(function () use ($peminjaman) {
            $p = Peminjaman::whereKey($peminjaman->id)->lockForUpdate()->firstOrFail();

            if (! $p->isAlat() || $p->status !== Peminjaman::STATUS_DISETUJUI) {
                throw ValidationException::withMessages([
                    'aksi' => 'Hanya peminjaman alat berstatus Disetujui yang bisa diserahkan.',
                ]);
            }

            $p->status = Peminjaman::STATUS_DIPINJAM;
            $p->save();

            return $p->kode_booking;
        });

        return redirect()->route('admin.verifikasi.show', $peminjaman)
            ->with('success', "Alat untuk {$kode} sudah diserahkan. Status: Dipinjam.");
    }

    /** Kunci baris peminjaman dan pastikan belum diproses admin lain. */
    private function kunciMenunggu(Peminjaman $peminjaman): Peminjaman
    {
        $p = Peminjaman::whereKey($peminjaman->id)->lockForUpdate()->firstOrFail();

        if ($p->status !== Peminjaman::STATUS_MENUNGGU) {
            throw ValidationException::withMessages([
                'aksi' => "Pengajuan ini sudah diproses sebelumnya (status: {$p->status}).",
            ]);
        }

        return $p;
    }

    private function setujuiAlat(Peminjaman $p): void
    {
        $alat = Alat::whereKey($p->alat_id)->lockForUpdate()->firstOrFail();

        if ($p->tanggal_kembali && $p->tanggal_kembali->lt(today())) {
            throw ValidationException::withMessages(['aksi' => 'Tanggal kembali pengajuan ini sudah lewat. Tolak pengajuan dan minta peminjam mengajukan ulang.']);
        }

        if ($alat->jumlah_stok < $p->jumlah_pinjam) {
            throw ValidationException::withMessages([
                'aksi' => "Stok baik {$alat->nama_alat} tidak cukup: tersedia {$alat->jumlah_stok} unit, diajukan {$p->jumlah_pinjam} unit.",
            ]);
        }

        $alat->jumlah_stok -= $p->jumlah_pinjam; // baris sudah dikunci; save() juga menyinkronkan ringkasan kondisi
        $alat->save();
    }

    private function setujuiRuangan(Peminjaman $p): void
    {
        $ruangan = Ruangan::whereKey($p->ruangan_id)->lockForUpdate()->firstOrFail();

        if ($p->tanggal_pinjam->lt(today())) {
            throw ValidationException::withMessages(['aksi' => 'Tanggal peminjaman sudah lewat. Tolak pengajuan ini.']);
        }

        if ($ruangan->status === Ruangan::STATUS_PERBAIKAN) {
            throw ValidationException::withMessages(['aksi' => "Ruangan {$ruangan->nama_ruang} sedang dalam perbaikan."]);
        }

        $bentrok = Peminjaman::query()
            ->where('ruangan_id', $ruangan->id)
            ->whereKeyNot($p->id)
            ->bentrokDengan($p->tanggal_pinjam->toDateString(), $p->jam_mulai, $p->jam_selesai)
            ->lockForUpdate()
            ->get(['kode_booking', 'jam_mulai', 'jam_selesai']);

        if ($bentrok->isNotEmpty()) {
            $daftar = $bentrok->map(fn ($b) => "{$b->kode_booking} (".substr($b->jam_mulai, 0, 5).'–'.substr($b->jam_selesai, 0, 5).')')->implode(', ');

            throw ValidationException::withMessages([
                'aksi' => "Tidak bisa disetujui: jadwal bentrok dengan {$daftar} di {$ruangan->nama_ruang}.",
            ]);
        }
    }
}
