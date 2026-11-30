<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Kolom status/verifikasi (status, alasan_penolakan, verified_by, dll.) tidak mass-assignable.
 * Ubah lewat assignment eksplisit di alur admin.
 */
#[Table('peminjamans')]
#[Fillable([
    'jenis', 'alat_id', 'ruangan_id', 'jumlah_pinjam',
    'tanggal_pinjam', 'tanggal_kembali', 'jam_mulai', 'jam_selesai',
    'keperluan', 'surat_izin_path',
])]
class Peminjaman extends Model
{
    public const JENIS_ALAT = 'alat';

    public const JENIS_RUANGAN = 'ruangan';

    public const JENIS = [self::JENIS_ALAT, self::JENIS_RUANGAN];

    public const STATUS_MENUNGGU = 'Menunggu Verifikasi';

    public const STATUS_DISETUJUI = 'Disetujui';

    public const STATUS_DITOLAK = 'Ditolak';

    public const STATUS_DIPINJAM = 'Dipinjam';

    public const STATUS_DIKEMBALIKAN = 'Dikembalikan';

    public const STATUS_BERMASALAH = 'Bermasalah';

    /** Status yang masih "mengikat" fasilitas (belum selesai / belum ditolak). */
    public const STATUS_AKTIF = [
        self::STATUS_MENUNGGU,
        self::STATUS_DISETUJUI,
        self::STATUS_DIPINJAM,
    ];

    public const STATUSES = [
        self::STATUS_MENUNGGU,
        self::STATUS_DISETUJUI,
        self::STATUS_DITOLAK,
        self::STATUS_DIPINJAM,
        self::STATUS_DIKEMBALIKAN,
        self::STATUS_BERMASALAH,
    ];

    protected $attributes = [
        'status' => self::STATUS_MENUNGGU,
        'is_terlambat' => false,
    ];

    protected function casts(): array
    {
        return [
            'jumlah_pinjam' => 'integer',
            'tanggal_pinjam' => 'date',
            'tanggal_kembali' => 'date',
            'waktu_kembali_aktual' => 'datetime',
            'is_terlambat' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Alat, $this> */
    public function alat(): BelongsTo
    {
        return $this->belongsTo(Alat::class);
    }

    /** @return BelongsTo<Ruangan, $this> */
    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class);
    }

    /** @return BelongsTo<User, $this> */
    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /** Batasi query ke transaksi milik user tertentu (anti-IDOR). */
    public function scopeMilik(Builder $query, User $user): void
    {
        $query->where('user_id', $user->id);
    }
}
