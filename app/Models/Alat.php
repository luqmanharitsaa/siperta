<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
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
