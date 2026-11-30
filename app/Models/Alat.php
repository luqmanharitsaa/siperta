<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Stok per kondisi:
 * - jumlah_stok          = stok BAIK, satu-satunya yang bisa dipinjam.
 * - stok_perlu_kalibrasi = menunggu kalibrasi.
 * - stok_rusak           = rusak.
 * `kondisi` adalah ringkasan yang selalu dihitung ulang saat model disimpan.
 * Ubah stok lewat atribut + save() (bukan increment/decrement) agar ringkasan ikut sinkron.
 */
#[Table('alats')]
#[Fillable(['nama_alat', 'kategori', 'spesifikasi', 'jumlah_stok', 'stok_perlu_kalibrasi', 'stok_rusak', 'status_kalibrasi', 'foto'])]
class Alat extends Model
{
    public const KONDISI_BAIK = 'Baik';

    public const KONDISI_PERLU_KALIBRASI = 'Perlu Kalibrasi';

    public const KONDISI_RUSAK = 'Rusak';

    public const KONDISI = [self::KONDISI_BAIK, self::KONDISI_PERLU_KALIBRASI, self::KONDISI_RUSAK];

    protected $attributes = [
        'jumlah_stok' => 0,
        'stok_perlu_kalibrasi' => 0,
        'stok_rusak' => 0,
        'kondisi' => self::KONDISI_BAIK,
    ];

    /**
     * Ringkasan kondisi disinkronkan lewat mutator setiap kali salah satu kolom stok diisi,
     * sehingga tetap benar walau model event dimatikan (mis. seeder dengan WithoutModelEvents).
     * Hook saving di bawah menjadi pengaman tambahan.
     */
    protected function jumlahStok(): Attribute
    {
        return $this->stokSetter('jumlah_stok');
    }

    protected function stokPerluKalibrasi(): Attribute
    {
        return $this->stokSetter('stok_perlu_kalibrasi');
    }

    protected function stokRusak(): Attribute
    {
        return $this->stokSetter('stok_rusak');
    }

    private function stokSetter(string $kolom): Attribute
    {
        return Attribute::make(set: function ($value, array $attributes) use ($kolom) {
            $stok = [
                'jumlah_stok' => (int) ($attributes['jumlah_stok'] ?? 0),
                'stok_perlu_kalibrasi' => (int) ($attributes['stok_perlu_kalibrasi'] ?? 0),
                'stok_rusak' => (int) ($attributes['stok_rusak'] ?? 0),
            ];
            $stok[$kolom] = (int) $value;

            return [$kolom => $stok[$kolom], 'kondisi' => self::ringkasKondisi(...array_values($stok))];
        });
    }

    protected static function booted(): void
    {
        static::saving(function (Alat $alat) {
            $alat->kondisi = self::ringkasKondisi(
                (int) $alat->jumlah_stok, (int) $alat->stok_perlu_kalibrasi, (int) $alat->stok_rusak,
            );
        });
    }

    /** Baik jika ada stok baik; Perlu Kalibrasi jika hanya sisa unit kalibrasi; Rusak jika hanya unit rusak. */
    public static function ringkasKondisi(int $baik, int $kalibrasi, int $rusak): string
    {
        return match (true) {
            $baik > 0 => self::KONDISI_BAIK,
            $kalibrasi > 0 => self::KONDISI_PERLU_KALIBRASI,
            $rusak > 0 => self::KONDISI_RUSAK,
            default => self::KONDISI_BAIK, // semua 0: tidak ada unit bermasalah, ketersediaan tampil "Habis"
        };
    }

    protected function casts(): array
    {
        return [
            'jumlah_stok' => 'integer',
            'stok_perlu_kalibrasi' => 'integer',
            'stok_rusak' => 'integer',
        ];
    }

    public function totalUnit(): int
    {
        return $this->jumlah_stok + $this->stok_perlu_kalibrasi + $this->stok_rusak;
    }

    /** Contoh: "2 Baik · 3 Rusak". Kondisi dengan jumlah 0 tidak ditampilkan (kecuali semua 0). */
    public function rincianStok(): string
    {
        $bagian = array_filter([
            'Baik' => $this->jumlah_stok,
            'Perlu Kalibrasi' => $this->stok_perlu_kalibrasi,
            'Rusak' => $this->stok_rusak,
        ]);

        return $bagian === []
            ? '0 Baik'
            : collect($bagian)->map(fn ($n, $label) => "{$n} {$label}")->implode(' · ');
    }

    /** Alat bisa dipinjam selama masih ada stok kondisi Baik. */
    public function bisaDipinjam(): bool
    {
        return $this->jumlah_stok > 0;
    }

    public function scopeBisaDipinjam(Builder $query): void
    {
        $query->where('jumlah_stok', '>', 0);
    }

    public function scopeTidakTersedia(Builder $query): void
    {
        $query->where('jumlah_stok', '<=', 0);
    }

    /** Kode tampilan, contoh ALT-001. */
    public static function kodeDari(int $id): string
    {
        return sprintf('ALT-%03d', $id);
    }

    /** @return HasMany<Peminjaman, $this> */
    public function peminjamans(): HasMany
    {
        return $this->hasMany(Peminjaman::class);
    }
}
