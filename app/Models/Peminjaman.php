<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use App\Policies\PeminjamanPolicy;
use Database\Factories\PeminjamanFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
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
    'keperluan', 'kategori_kegiatan', 'surat_izin_path',
])]
#[UseFactory(PeminjamanFactory::class)]
#[UsePolicy(PeminjamanPolicy::class)]
class Peminjaman extends Model
{
    /** @use HasFactory<PeminjamanFactory> */
    use HasFactory;

    public const JENIS_ALAT = 'alat';

    public const JENIS_RUANGAN = 'ruangan';

    public const JENIS = [self::JENIS_ALAT, self::JENIS_RUANGAN];

    public const KATEGORI_KELAS = 'kelas';

    public const KATEGORI_ACARA_LAIN = 'acara_lain';

    /** Nilai kategori_kegiatan => label tampilan. */
    public const KATEGORI_KEGIATAN = [
        self::KATEGORI_KELAS => 'Keperluan Kelas / Perkuliahan',
        self::KATEGORI_ACARA_LAIN => 'Acara Lain / Kegiatan di Luar Kelas',
    ];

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

    /**
     * Status yang benar-benar menempati slot ruangan (dipakai untuk status Dipakai
     * dan anti-bentrok). Pengajuan yang masih menunggu verifikasi belum mengunci slot.
     */
    public const STATUS_MENEMPATI = [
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

    /**
     * Peminjaman ruangan yang menempati slot dan beririsan dengan rentang waktu tertentu.
     * Dua rentang [a,b) dan [c,d) beririsan jika a < d dan c < b. Jam yang bersentuhan
     * (selesai 10:00, mulai 10:00) tidak dianggap bentrok.
     *
     * @param  string  $jamMulai  format H:i:s
     * @param  string  $jamSelesai  format H:i:s
     */
    public function scopeBentrokDengan(Builder $query, string $tanggal, string $jamMulai, string $jamSelesai): void
    {
        $query->where('jenis', self::JENIS_RUANGAN)
            ->whereIn('status', self::STATUS_MENEMPATI)
            ->whereDate('tanggal_pinjam', $tanggal)
            ->where('jam_mulai', '<', $jamSelesai)
            ->where('jam_selesai', '>', $jamMulai);
    }

    public function isAlat(): bool
    {
        return $this->jenis === self::JENIS_ALAT;
    }

    /**
     * Aturan surat izin FT UNJ: hanya peminjaman RUANGAN untuk ACARA LAIN (di luar kelas)
     * yang wajib melampirkan surat izin PDF. Alat dan keperluan kelas tidak memerlukan surat.
     */
    public static function wajibSuratIzin(?string $jenis, ?string $kategori): bool
    {
        return $jenis === self::JENIS_RUANGAN && $kategori === self::KATEGORI_ACARA_LAIN;
    }

    public function perluSuratIzin(): bool
    {
        return self::wajibSuratIzin($this->jenis, $this->kategori_kegiatan);
    }

    /**
     * Persetujuan otomatis: alat (semua kategori) dan ruangan untuk keperluan kelas langsung
     * Disetujui saat diajukan jika stok cukup / slot kosong. Hanya ruangan acara lain yang
     * menunggu verifikasi admin (sama persis dengan aturan wajib surat izin).
     */
    public static function disetujuiOtomatis(?string $jenis, ?string $kategori): bool
    {
        return ! self::wajibSuratIzin($jenis, $kategori);
    }

    /** Sudah lolos persetujuan tanpa admin verifikator (verified_by null). */
    public function isOtomatis(): bool
    {
        return $this->verified_by === null && in_array($this->status, [
            self::STATUS_DISETUJUI, self::STATUS_DIPINJAM, self::STATUS_DIKEMBALIKAN, self::STATUS_BERMASALAH,
        ], true);
    }

    /** Teks verifikator untuk tampilan, PDF, dan Excel. */
    public function labelVerifikator(): string
    {
        return match (true) {
            $this->verifikator !== null => $this->verifikator->nama,
            $this->isOtomatis() => 'Disetujui Otomatis oleh Sistem',
            default => '-',
        };
    }

    public function labelKategori(): string
    {
        return self::KATEGORI_KEGIATAN[$this->kategori_kegiatan] ?? 'Belum dikategorikan';
    }

    /** Nama fasilitas untuk tampilan. Muat relasi alat/ruangan lebih dulu untuk menghindari N+1. */
    public function namaFasilitas(): string
    {
        return $this->isAlat()
            ? ($this->alat?->nama_alat ?? 'Alat dihapus').' × '.$this->jumlah_pinjam
            : ($this->ruangan?->nama_ruang ?? 'Ruangan dihapus');
    }

    /** Nama fasilitas tanpa jumlah (untuk pengelompokan statistik). */
    public function namaFasilitasSingkat(): string
    {
        return $this->isAlat()
            ? ($this->alat?->nama_alat ?? 'Alat dihapus')
            : ($this->ruangan?->nama_ruang ?? 'Ruangan dihapus');
    }

    public function lokasiFasilitas(): string
    {
        return $this->isAlat()
            ? ($this->alat?->kategori ?? '-')
            : ($this->ruangan ? "{$this->ruangan->gedung} · Lantai {$this->ruangan->lantai}" : '-');
    }

    /** Contoh: "12 Okt 2026, 08:00–10:00 WIB" atau "12 Okt – 15 Okt 2026" untuk alat. */
    public function labelJadwal(string $format = 'd M Y'): string
    {
        if ($this->isAlat()) {
            $kembali = $this->tanggal_kembali && ! $this->tanggal_kembali->isSameDay($this->tanggal_pinjam)
                ? ' – '.$this->tanggal_kembali->translatedFormat($format)
                : '';

            return $this->tanggal_pinjam->translatedFormat($format).$kembali;
        }

        return $this->tanggal_pinjam->translatedFormat($format).', '
            .substr((string) $this->jam_mulai, 0, 5).'–'.substr((string) $this->jam_selesai, 0, 5).' WIB';
    }

    /** Ubah "08:00" / "08:00:00" menjadi "08:00:00" agar perbandingan konsisten di semua database. */
    public static function normalisasiJam(string $jam): string
    {
        return strlen($jam) === 5 ? "{$jam}:00" : $jam;
    }

    /**
     * Kode booking unik, format SPR-YYYYMMDD-XXXX (XXXX = 4 karakter huruf/angka acak).
     * Unique index pada kolom kode_booking tetap menjadi pengaman terakhir.
     */
    public static function buatKodeBooking(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // tanpa 0/O/1/I agar mudah dibaca

        do {
            $acak = '';
            for ($i = 0; $i < 4; $i++) {
                $acak .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $kode = 'SPR-'.now()->format('Ymd').'-'.$acak;
        } while (static::where('kode_booking', $kode)->exists());

        return $kode;
    }
}
