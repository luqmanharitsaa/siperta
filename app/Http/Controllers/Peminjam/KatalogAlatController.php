<?php

namespace App\Http\Controllers\Peminjam;

use App\Http\Controllers\Controller;
use App\Models\Alat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** UC-02: Katalog alat (Figma 2003:7367). */
class KatalogAlatController extends Controller
{
    public const KETERSEDIAAN = [
        'tersedia' => 'Tersedia',
        'habis' => 'Habis / Tidak Tersedia',
    ];

    public function index(Request $request): View
    {
        $filters = Validator::make($request->only('q', 'kategori', 'ketersediaan'), [
            'q' => ['nullable', 'string', 'max:100'],
            'kategori' => ['nullable', 'string', 'max:100'],
            'ketersediaan' => ['nullable', Rule::in(array_keys(self::KETERSEDIAAN))],
        ])->valid();

        $term = trim($filters['q'] ?? '');
        $kategori = $filters['kategori'] ?? null;
        $ketersediaan = $filters['ketersediaan'] ?? null;
        $pattern = '%'.addcslashes($term, '\\%_').'%';

        $alats = Alat::query()
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w
                // whereLike(caseSensitive: false) = ILIKE di PostgreSQL.
                ->whereLike('nama_alat', $pattern)
                ->orWhereLike('kategori', $pattern)
                ->orWhereLike('spesifikasi', $pattern)))
            ->when($kategori, fn ($q) => $q->where('kategori', $kategori))
            ->when($ketersediaan === 'tersedia', fn ($q) => $q->bisaDipinjam())
            ->when($ketersediaan === 'habis', fn ($q) => $q->tidakTersedia())
            // Alat yang bisa dipinjam tampil lebih dulu.
            ->orderByRaw("CASE WHEN jumlah_stok > 0 AND kondisi <> 'Rusak' THEN 0 ELSE 1 END")
            ->orderBy('nama_alat')
            ->paginate(8)
            ->withQueryString();

        return view('peminjam.alat.index', [
            'alats' => $alats,
            'term' => $term,
            'kategori' => $kategori,
            'ketersediaan' => $ketersediaan,
            'kategoris' => Alat::query()->distinct()->orderBy('kategori')->pluck('kategori'),
        ]);
    }
}
