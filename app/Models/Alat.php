<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('alats')]
#[Fillable(['nama_alat', 'kategori', 'spesifikasi', 'jumlah_stok', 'kondisi', 'status_kalibrasi', 'foto'])]
class Alat extends Model
{
    public const KONDISI_BAIK = 'Baik';

    public const KONDISI_PERLU_KALIBRASI = 'Perlu Kalibrasi';

    public const KONDISI_RUSAK = 'Rusak';

    public const KONDISI = [self::KONDISI_BAIK, self::KONDISI_PERLU_KALIBRASI, self::KONDISI_RUSAK];

    protected function casts(): array
    {
        return [
            'jumlah_stok' => 'integer',
        ];
    }

    /** Alat bisa dipinjam jika stoknya > 0 dan kondisinya tidak Rusak. */
    public function bisaDipinjam(): bool
    {
        return $this->jumlah_stok > 0 && $this->kondisi !== self::KONDISI_RUSAK;
    }

    public function scopeBisaDipinjam(Builder $query): void
    {
        $query->where('jumlah_stok', '>', 0)->where('kondisi', '!=', self::KONDISI_RUSAK);
    }

    public function scopeTidakTersedia(Builder $query): void
    {
        $query->where(fn ($q) => $q->where('jumlah_stok', '<=', 0)->orWhere('kondisi', self::KONDISI_RUSAK));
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
