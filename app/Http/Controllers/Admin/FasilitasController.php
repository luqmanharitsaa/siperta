<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Alat;
use App\Models\Ruangan;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Daftar gabungan ruangan & alat (Figma: Admin Portal - manajemen, 2003:9640). */
class FasilitasController extends Controller
{
    public const TABS = [
        'semua' => 'Semua',
        'dsfd' => 'Ruangan Gedung DSFD',
        'gedung-l' => 'Ruangan Gedung L',
        'alat' => 'Alat Praktikum',
    ];

    private const TAB_GEDUNG = [
        'dsfd' => 'Gedung DSFD',
        'gedung-l' => 'Gedung L',
    ];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'tab' => ['nullable', Rule::in(array_keys(self::TABS))],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $tab = $filters['tab'] ?? 'semua';
        $term = trim($filters['q'] ?? '');
        $pattern = $term !== '' ? '%'.addcslashes($term, '\\%_').'%' : null;

        $ruangan = $this->ruanganQuery($pattern, self::TAB_GEDUNG[$tab] ?? null);
        $alat = $this->alatQuery($pattern);

        $query = match ($tab) {
            'alat' => $alat,
            'dsfd', 'gedung-l' => $ruangan,
            default => $ruangan->unionAll($alat),
        };

        $items = DB::query()->fromSub($query, 'fasilitas')
            ->orderByRaw("CASE WHEN jenis = 'ruangan' THEN 0 ELSE 1 END")
            ->orderBy('nama')
            ->paginate(9)
            ->withQueryString();

        return view('admin.fasilitas.index', [
            'items' => $items,
            'tab' => $tab,
            'term' => $term,
            'counts' => $this->tabCounts(),
        ]);
    }

    /** Kolom bersama untuk UNION: id, jenis, nama, lokasi, lantai, jumlah, kalibrasi, rusak, status, foto. */
    private function ruanganQuery(?string $pattern, ?string $gedung): Builder
    {
        return DB::table('ruangans')
            ->selectRaw("id, 'ruangan' AS jenis, nama_ruang AS nama, gedung AS lokasi, lantai, kapasitas AS jumlah, NULL AS kalibrasi, NULL AS rusak, status, foto")
            ->when($gedung, fn ($q) => $q->where('gedung', $gedung))
            ->when($pattern, fn ($q) => $q->where(fn ($w) => $w
                // whereLike(caseSensitive: false) = ILIKE di PostgreSQL.
                ->whereLike('nama_ruang', $pattern)
                ->orWhereLike('gedung', $pattern)
                ->orWhereLike('lantai', $pattern)));
    }

    private function alatQuery(?string $pattern): Builder
    {
        return DB::table('alats')
            ->selectRaw("id, 'alat' AS jenis, nama_alat AS nama, kategori AS lokasi, NULL AS lantai, jumlah_stok AS jumlah, stok_perlu_kalibrasi AS kalibrasi, stok_rusak AS rusak, kondisi AS status, foto")
            ->when($pattern, fn ($q) => $q->where(fn ($w) => $w
                ->whereLike('nama_alat', $pattern)
                ->orWhereLike('kategori', $pattern)
                ->orWhereLike('spesifikasi', $pattern)));
    }

    /** @return array<string, int> */
    private function tabCounts(): array
    {
        $perGedung = Ruangan::query()
            ->selectRaw('gedung, COUNT(*) AS total')
            ->groupBy('gedung')
            ->pluck('total', 'gedung');

        $ruangan = (int) $perGedung->sum();
        $alat = Alat::count();

        return [
            'semua' => $ruangan + $alat,
            'dsfd' => (int) $perGedung->get(self::TAB_GEDUNG['dsfd'], 0),
            'gedung-l' => (int) $perGedung->get(self::TAB_GEDUNG['gedung-l'], 0),
            'alat' => $alat,
        ];
    }
}
