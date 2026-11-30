<?php

namespace App\Http\Controllers\Peminjam;

use App\Http\Controllers\Controller;
use App\Models\Alat;
use App\Models\Peminjaman;
use App\Models\Ruangan;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        // Ringkasan hanya dari transaksi milik user yang login (anti-IDOR).
        $perStatus = Peminjaman::milik($user)
            ->selectRaw('status, COUNT(*) AS total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $ringkasan = [
            ['label' => 'Menunggu Verifikasi', 'icon' => 'clock', 'tone' => 'amber',
                'total' => (int) $perStatus->get(Peminjaman::STATUS_MENUNGGU, 0)],
            ['label' => 'Disetujui / Dipinjam', 'icon' => 'circle-check', 'tone' => 'emerald',
                'total' => (int) $perStatus->get(Peminjaman::STATUS_DISETUJUI, 0) + (int) $perStatus->get(Peminjaman::STATUS_DIPINJAM, 0)],
            ['label' => 'Selesai Dikembalikan', 'icon' => 'package', 'tone' => 'slate',
                'total' => (int) $perStatus->get(Peminjaman::STATUS_DIKEMBALIKAN, 0)],
            ['label' => 'Ditolak / Bermasalah', 'icon' => 'triangle-alert', 'tone' => 'red',
                'total' => (int) $perStatus->get(Peminjaman::STATUS_DITOLAK, 0) + (int) $perStatus->get(Peminjaman::STATUS_BERMASALAH, 0)],
        ];

        $terbaru = Peminjaman::milik($user)
            ->with(['alat:id,nama_alat', 'ruangan:id,nama_ruang,gedung'])
            ->latest()
            ->limit(5)
            ->get();

        return view('peminjam.dashboard', [
            'ringkasan' => $ringkasan,
            'totalPeminjaman' => (int) $perStatus->sum(),
            'terbaru' => $terbaru,
            'fasilitas' => $this->statusFasilitas(),
        ]);
    }

    /**
     * Kartu "Status Fasilitas Saat Ini": 2 ruangan + 2 alat.
     *
     * @return array<int, array{nama: string, keterangan: string, label: string, tone: string}>
     */
    private function statusFasilitas(): array
    {
        $aktif = [Peminjaman::STATUS_DISETUJUI, Peminjaman::STATUS_DIPINJAM];

        $ruangans = Ruangan::query()
            ->withExists(['peminjamans as dipakai_hari_ini' => fn ($q) => $q
                ->whereIn('status', $aktif)
                ->whereDate('tanggal_pinjam', today())])
            ->orderBy('nama_ruang')
            ->limit(2)
            ->get()
            ->map(fn (Ruangan $r) => [
                'nama' => $r->nama_ruang,
                'keterangan' => "Peminjaman ruangan · {$r->gedung}",
                ...match (true) {
                    $r->status === Ruangan::STATUS_PERBAIKAN => ['label' => 'Perbaikan', 'tone' => 'red'],
                    $r->dipakai_hari_ini => ['label' => 'Dipakai', 'tone' => 'red'],
                    default => ['label' => 'Tersedia', 'tone' => 'emerald'],
                },
            ]);

        $alats = Alat::query()
            ->where(fn ($q) => $q->where('jumlah_stok', '>', 0)->orWhere('stok_rusak', '>', 0))
            ->orderByDesc('jumlah_stok')
            ->limit(2)
            ->get()
            ->map(fn (Alat $a) => [
                'nama' => $a->nama_alat,
                'keterangan' => "Peralatan {$a->kategori}",
                ...($a->jumlah_stok > 0
                    ? ['label' => "{$a->jumlah_stok} Unit Ready", 'tone' => 'blue']
                    : ['label' => 'Stok Habis', 'tone' => 'red']),
            ]);

        return $ruangans->concat($alats)->all();
    }
}
