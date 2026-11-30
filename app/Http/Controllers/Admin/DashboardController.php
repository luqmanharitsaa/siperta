<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Alat;
use App\Models\Peminjaman;
use App\Models\Ruangan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Overview & Statistik Peminjaman (Figma 2003:8961 / 2003:9290). */
class DashboardController extends Controller
{
    public const TREN = ['mingguan' => 'Mingguan', 'bulanan' => 'Bulanan'];

    public function __invoke(Request $request): View
    {
        $tren = array_key_exists($request->query('tren'), self::TREN) ? $request->query('tren') : 'mingguan';
        $bulanIni = [today()->startOfMonth(), today()->endOfMonth()];
        $bulanLalu = [today()->subMonthNoOverflow()->startOfMonth(), today()->subMonthNoOverflow()->endOfMonth()];

        return view('admin.dashboard', [
            'kartu' => $this->kartu($bulanIni, $bulanLalu),
            'tren' => $tren,
            'grafik' => $tren === 'bulanan' ? $this->trenBulanan() : $this->trenMingguan(),
            'teratas' => $this->fasilitasTeratas($bulanIni),
            'jadwal' => $this->jadwalHariIni(),
        ]);
    }

    /** Hitung pengajuan (semua status kecuali Ditolak) dengan tanggal_pinjam dalam rentang. */
    private function hitung(Carbon $dari, Carbon $sampai): int
    {
        return Peminjaman::query()
            ->where('status', '!=', Peminjaman::STATUS_DITOLAK)
            ->whereDate('tanggal_pinjam', '>=', $dari->toDateString())
            ->whereDate('tanggal_pinjam', '<=', $sampai->toDateString())
            ->count();
    }

    /** @return array<string, mixed> */
    private function kartu(array $bulanIni, array $bulanLalu): array
    {
        $total = $this->hitung(...$bulanIni);
        $lalu = $this->hitung(...$bulanLalu);

        $ruanganTotal = Ruangan::count();
        $ruanganTerpakai = Peminjaman::query()
            ->where('jenis', Peminjaman::JENIS_RUANGAN)
            ->whereIn('status', Peminjaman::STATUS_MENEMPATI)
            ->whereDate('tanggal_pinjam', today())
            ->distinct()
            ->count('ruangan_id');

        // Total unit dikelola = di tangan peminjam + stok baik + perlu kalibrasi + rusak.
        $alatDipinjam = (int) Peminjaman::query()
            ->where('jenis', Peminjaman::JENIS_ALAT)
            ->where('status', Peminjaman::STATUS_DIPINJAM)
            ->sum('jumlah_pinjam');
        $alatTersedia = (int) Alat::query()->sum('jumlah_stok');                       // stok baik di rak
        $alatNonaktif = (int) Alat::query()->sum(DB::raw('stok_perlu_kalibrasi + stok_rusak'));

        $menunggu = Peminjaman::where('status', Peminjaman::STATUS_MENUNGGU)->count();

        return [
            'total' => $total,
            'perubahan' => $lalu > 0 ? round(($total - $lalu) / $lalu * 100, 1) : null,
            'ruanganTerpakai' => $ruanganTerpakai,
            'ruanganTotal' => $ruanganTotal,
            'ruanganPersen' => $ruanganTotal > 0 ? (int) round($ruanganTerpakai / $ruanganTotal * 100) : 0,
            'alatDipinjam' => $alatDipinjam,
            'alatTotal' => $alatDipinjam + $alatTersedia + $alatNonaktif,
            'alatPersen' => ($alatDipinjam + $alatTersedia + $alatNonaktif) > 0 ? (int) round($alatDipinjam / ($alatDipinjam + $alatTersedia + $alatNonaktif) * 100) : 0,
            'alatTersedia' => $alatTersedia,
            'menunggu' => $menunggu,
            'menungguHariIni' => Peminjaman::where('status', Peminjaman::STATUS_MENUNGGU)->whereDate('created_at', today())->count(),
        ];
    }

    /** Bulan berjalan dipecah per minggu (1–7, 8–14, 15–21, 22–28, 29–akhir). @return array<string, mixed> */
    private function trenMingguan(): array
    {
        $awal = today()->startOfMonth();
        $akhir = today()->endOfMonth()->startOfDay();
        $buckets = [];
        for ($d = $awal->copy(); $d->lte($akhir); $d->addDays(7)) {
            $buckets[] = [$d->copy(), $d->copy()->addDays(6)->min($akhir)];
        }

        return $this->seri(
            $awal, $akhir, $buckets,
            fn (Carbon $a, Carbon $b) => $a->format('d').'–'.$b->translatedFormat('d M'),
            'Perbandingan peminjaman ruangan dan alat per minggu, '.today()->translatedFormat('F Y'),
        );
    }

    /** Enam bulan terakhir termasuk bulan berjalan. @return array<string, mixed> */
    private function trenBulanan(): array
    {
        $awal = today()->subMonthsNoOverflow(5)->startOfMonth();
        $buckets = [];
        for ($d = $awal->copy(); $d->lte(today()); $d->addMonthNoOverflow()) {
            $buckets[] = [$d->copy()->startOfMonth(), $d->copy()->endOfMonth()->startOfDay()];
        }

        return $this->seri(
            $awal, today()->endOfMonth()->startOfDay(), $buckets,
            fn (Carbon $a) => $a->translatedFormat('M Y'),
            'Perbandingan peminjaman ruangan dan alat, 6 bulan terakhir',
        );
    }

    /**
     * Ambil sekali lalu kelompokkan di PHP (portabel antara PostgreSQL & SQLite untuk tes).
     *
     * @param  array<int, array{0: Carbon, 1: Carbon}>  $buckets
     * @return array<string, mixed>
     */
    private function seri(Carbon $awal, Carbon $akhir, array $buckets, callable $label, string $keterangan): array
    {
        $rows = Peminjaman::query()
            ->where('status', '!=', Peminjaman::STATUS_DITOLAK)
            ->whereDate('tanggal_pinjam', '>=', $awal->toDateString())
            ->whereDate('tanggal_pinjam', '<=', $akhir->toDateString())
            ->get(['jenis', 'tanggal_pinjam']);

        $hitung = fn (string $jenis, Carbon $a, Carbon $b) => $rows
            ->where('jenis', $jenis)
            ->filter(fn ($p) => $p->tanggal_pinjam->betweenIncluded($a, $b))
            ->count();

        return [
            'labels' => array_map(fn ($b) => $label($b[0], $b[1]), $buckets),
            'ruangan' => array_map(fn ($b) => $hitung(Peminjaman::JENIS_RUANGAN, $b[0], $b[1]), $buckets),
            'alat' => array_map(fn ($b) => $hitung(Peminjaman::JENIS_ALAT, $b[0], $b[1]), $buckets),
            'keterangan' => $keterangan,
            'total' => $rows->count(),
        ];
    }

    /** @return Collection<int, array{nama: string, jenis: string, total: int, persen: int}> */
    private function fasilitasTeratas(array $bulanIni): Collection
    {
        $rows = Peminjaman::query()
            ->with(['alat:id,nama_alat', 'ruangan:id,nama_ruang'])
            ->where('status', '!=', Peminjaman::STATUS_DITOLAK)
            ->whereDate('tanggal_pinjam', '>=', $bulanIni[0]->toDateString())
            ->whereDate('tanggal_pinjam', '<=', $bulanIni[1]->toDateString())
            ->get(['id', 'jenis', 'alat_id', 'ruangan_id']);

        $total = max($rows->count(), 1);

        return $rows
            ->groupBy(fn ($p) => $p->jenis.'|'.$p->namaFasilitasSingkat())
            ->map(fn ($list, $key) => [
                'nama' => explode('|', $key, 2)[1],
                'jenis' => explode('|', $key, 2)[0],
                'total' => $list->count(),
                'persen' => (int) round($list->count() / $total * 100),
            ])
            ->sortByDesc('total')
            ->take(5)
            ->values();
    }

    /** Ruangan terjadwal hari ini + alat yang periodenya mencakup hari ini (kecuali Ditolak). */
    private function jadwalHariIni(): Collection
    {
        return Peminjaman::query()
            ->with(['user:id,nama,nim_nip,prodi_organisasi', 'alat:id,nama_alat,kategori', 'ruangan:id,nama_ruang,gedung,lantai'])
            ->whereIn('status', [Peminjaman::STATUS_MENUNGGU, ...Peminjaman::STATUS_MENEMPATI])
            ->where(fn ($q) => $q
                ->where(fn ($r) => $r->where('jenis', Peminjaman::JENIS_RUANGAN)->whereDate('tanggal_pinjam', today()))
                ->orWhere(fn ($a) => $a->where('jenis', Peminjaman::JENIS_ALAT)
                    ->whereDate('tanggal_pinjam', '<=', today())
                    ->whereDate('tanggal_kembali', '>=', today())))
            ->orderByRaw('CASE WHEN jam_mulai IS NULL THEN 0 ELSE 1 END')
            ->orderBy('jam_mulai')
            ->limit(8)
            ->get();
    }
}
