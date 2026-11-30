<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('ruangans')]
#[Fillable(['nama_ruang', 'gedung', 'lantai', 'kapasitas', 'fasilitas', 'status', 'foto'])]
class Ruangan extends Model
{
    public const STATUS_TERSEDIA = 'Tersedia';

    public const STATUS_PERBAIKAN = 'Perbaikan';

    public const STATUSES = [self::STATUS_TERSEDIA, self::STATUS_PERBAIKAN];

    protected function casts(): array
    {
        return [
            'kapasitas' => 'integer',
            'fasilitas' => 'array',
        ];
    }

    /** @return HasMany<Peminjaman, $this> */
    public function peminjamans(): HasMany
    {
        return $this->hasMany(Peminjaman::class);
    }
}
