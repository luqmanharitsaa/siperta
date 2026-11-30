<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Peminjaman;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Jadwal & Kalender Penggunaan (Figma 2003:10320 hari, 10767 bulan, 11050 minggu). */
class KalenderController extends Controller
{
    public const VIEWS = ['bulan' => 'Bulan', 'minggu' => 'Minggu', 'hari' => 'Hari'];

    public function index(Request $request): View
    {
        $input = Validator::make($request->only('view', 'tanggal', 'jenis'), [
            'view' => ['nullable', Rule::in(array_keys(self::VIEWS))],
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'jenis' => ['nullable', Rule::in(Peminjaman::JENIS)],
        ])->valid();

        $view = $input['view'] ?? 'bulan';
        $jenis = $input['jenis'] ?? null;
        $tanggal = isset($input['tanggal']) ? Carbon::parse($input['tanggal']) : today();

        [$mulai, $akhir] = match ($view) {
            'hari' => [$tanggal->copy(), $tanggal->copy()],
            'minggu' => [$tanggal->copy()->startOfWeek(Carbon::MONDAY), $tanggal->copy()->endOfWeek(Carbon::SUNDAY)],
            default => [$tanggal->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY), $tanggal->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY)],
        };

        $events = $this->jadwal($mulai, $akhir, $jenis);
        $perHari = $this->kelompokkanPerHari($events, $mulai, $akhir);
        $hariIni = $perHari->get($tanggal->toDateString(), collect());

        [$prev, $next] = match ($view) {
            'hari' => [$tanggal->copy()->subDay(), $tanggal->copy()->addDay()],
            'minggu' => [$tanggal->copy()->subWeek(), $tanggal->copy()->addWeek()],
            default => [$tanggal->copy()->subMonthNoOverflow()->startOfMonth(), $tanggal->copy()->addMonthNoOverflow()->startOfMonth()],
        };

        return view('admin.kalender.index', [
            'view' => $view,
            'jenis' => $jenis,
            'tanggal' => $tanggal,
            'mulai' => $mulai,
            'akhir' => $akhir,
            'perHari' => $perHari,
            'agenda' => $hariIni,
            'prev' => $prev,
            'next' => $next,
            'stat' => $this->statistik($tanggal, $jenis),
        ]);
    }

    /**
     * Jadwal Disetujui & Dipinjam yang beririsan dengan rentang tanggal.
     * Ruangan: satu tanggal. Alat: rentang tanggal_pinjam s.d. tanggal_kembali.
     *
     * @return Collection<int, Peminjaman>
     */
    private function jadwal(Carbon $mulai, Carbon $akhir, ?string $jenis): Collection
    {
        return Peminjaman::query()
            ->with(['user:id,nama,nim_nip,prodi_organisasi', 'ruangan:id,nama_ruang,gedung,lantai', 'alat:id,nama_alat,kategori'])
            ->whereIn('status', Peminjaman::STATUS_MENEMPATI)
            ->when($jenis, fn ($q) => $q->where('jenis', $jenis))
            ->whereDate('tanggal_pinjam', '<=', $akhir->toDateString())
            ->where(fn ($q) => $q
                ->whereDate('tanggal_pinjam', '>=', $mulai->toDateString())
                ->orWhereDate('tanggal_kembali', '>=', $mulai->toDateString()))
            ->orderBy('tanggal_pinjam')
            ->orderBy('jam_mulai')
            ->get();
    }

    /**
     * @param  Collection<int, Peminjaman>  $events
     * @return Collection<string, Collection<int, Peminjaman>>
     */
    private function kelompokkanPerHari(Collection $events, Carbon $mulai, Carbon $akhir): Collection
    {
        $hasil = collect();

        foreach ($events as $e) {
            $dari = $e->tanggal_pinjam->copy()->max($mulai);
            $sampai = ($e->isAlat() && $e->tanggal_kembali ? $e->tanggal_kembali : $e->tanggal_pinjam)->copy()->min($akhir);

            for ($d = $dari->copy(); $d->lte($sampai); $d->addDay()) {
                $key = $d->toDateString();
                $hasil->put($key, $hasil->get($key, collect())->push($e));
            }
        }

        // Urutkan per hari: ruangan berdasarkan jam, alat (sepanjang hari) di atas.
        return $hasil->map(fn (Collection $list) => $list->sortBy(fn ($e) => $e->jam_mulai ?? '00:00:00')->values());
    }

    /** @return array<string, int> */
    private function statistik(Carbon $tanggal, ?string $jenis): array
    {
        // whereDate (bukan whereBetween) agar hari terakhir bulan ikut terhitung di semua database.
        $base = fn () => Peminjaman::query()
            ->when($jenis, fn ($q) => $q->where('jenis', $jenis))
            ->whereDate('tanggal_pinjam', '>=', $tanggal->copy()->startOfMonth()->toDateString())
            ->whereDate('tanggal_pinjam', '<=', $tanggal->copy()->endOfMonth()->toDateString());

        $sekarang = now()->format('H:i:s');

        return [
            'totalBulan' => $base()->whereIn('status', Peminjaman::STATUS_MENEMPATI)->count(),
            'disetujui' => $base()->where('status', Peminjaman::STATUS_DISETUJUI)->count(),
            'menunggu' => $base()->where('status', Peminjaman::STATUS_MENUNGGU)->count(),
            'berlangsung' => Peminjaman::query()->when($jenis, fn ($q) => $q->where('jenis', $jenis))->where(fn ($q) => $q
                // Alat yang sedang di tangan peminjam
                ->where(fn ($a) => $a->where('jenis', Peminjaman::JENIS_ALAT)->where('status', Peminjaman::STATUS_DIPINJAM))
                // Ruangan yang jadwalnya sedang berjalan saat ini
                ->orWhere(fn ($r) => $r->where('jenis', Peminjaman::JENIS_RUANGAN)
                    ->whereIn('status', Peminjaman::STATUS_MENEMPATI)
                    ->whereDate('tanggal_pinjam', today())
                    ->where('jam_mulai', '<=', $sekarang)
                    ->where('jam_selesai', '>', $sekarang)))
                ->count(),
        ];
    }
}
