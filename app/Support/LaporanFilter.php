<?php

namespace App\Support;

use App\Models\Peminjaman;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\MessageBag;
use Illuminate\Validation\Rule;

/**
 * Filter laporan UC-11 yang dipakai bersama oleh halaman laporan, PDF, dan Excel,
 * supaya ketiganya selalu menampilkan data yang sama persis.
 */
final class LaporanFilter
{
    public const STATUS = [
        'menunggu' => Peminjaman::STATUS_MENUNGGU,
        'disetujui' => Peminjaman::STATUS_DISETUJUI,
        'dipinjam' => Peminjaman::STATUS_DIPINJAM,
        'dikembalikan' => Peminjaman::STATUS_DIKEMBALIKAN,
        'bermasalah' => Peminjaman::STATUS_BERMASALAH,
        'ditolak' => Peminjaman::STATUS_DITOLAK,
    ];

    /** Status yang dihitung sebagai "disetujui" (lolos verifikasi). */
    public const STATUS_LOLOS = [
        Peminjaman::STATUS_DISETUJUI,
        Peminjaman::STATUS_DIPINJAM,
        Peminjaman::STATUS_DIKEMBALIKAN,
        Peminjaman::STATUS_BERMASALAH,
    ];

    private function __construct(
        public readonly Carbon $dari,
        public readonly Carbon $sampai,
        public readonly ?string $jenis,
        public readonly ?string $status,
        public readonly ?string $prodi,
        public readonly MessageBag $errors,
    ) {}

    /**
     * Input tidak valid diganti nilai default (bulan berjalan / semua) dan error-nya disimpan di $errors.
     * Halaman laporan menampilkan error tersebut; ekspor PDF/Excel menolak jika ada error.
     *
     * @param  array<string, mixed>  $input
     */
    public static function dari(array $input): self
    {
        $validator = Validator::make($input, self::rules(), self::messages());
        $errors = $validator->errors();
        $data = $validator->valid();

        // Jika rentang tanggal tidak valid, kembali ke bulan berjalan.
        $tanggalValid = ! $errors->hasAny(['dari', 'sampai']);
        $dari = $tanggalValid && ! empty($data['dari']) ? Carbon::parse($data['dari'])->startOfDay() : today()->startOfMonth();
        $sampai = $tanggalValid && ! empty($data['sampai']) ? Carbon::parse($data['sampai'])->startOfDay() : today()->endOfMonth()->startOfDay();
        if ($tanggalValid && empty($data['sampai']) && ! empty($data['dari'])) {
            $sampai = $dari->copy()->endOfMonth()->startOfDay();
        }

        $prodi = isset($data['prodi']) ? trim((string) $data['prodi']) : '';

        return new self(
            dari: $dari,
            sampai: $sampai,
            jenis: $errors->has('jenis') ? null : ($data['jenis'] ?? null ?: null),
            status: $errors->has('status') ? null : ($data['status'] ?? null ?: null),
            prodi: $errors->has('prodi') || $prodi === '' ? null : $prodi,
            errors: $errors,
        );
    }

    /** @return array<string, mixed> */
    public static function rules(): array
    {
        return [
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dari'],
            'jenis' => ['nullable', Rule::in(Peminjaman::JENIS)],
            'status' => ['nullable', Rule::in(array_keys(self::STATUS))],
            'prodi' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return [
            'dari.date_format' => 'Format tanggal "dari" tidak valid.',
            'sampai.date_format' => 'Format tanggal "sampai" tidak valid.',
            'sampai.after_or_equal' => 'Tanggal "sampai" harus sama dengan atau setelah tanggal "dari".',
            'jenis.in' => 'Kategori fasilitas tidak valid.',
            'status.in' => 'Status peminjaman tidak valid.',
            'prodi.max' => 'Prodi / organisasi maksimal 255 karakter.',
        ];
    }

    /** Query transaksi sesuai filter, berdasarkan tanggal_pinjam. */
    public function query(): Builder
    {
        $pattern = $this->prodi !== null ? '%'.addcslashes($this->prodi, '\\%_').'%' : null;

        return Peminjaman::query()
            ->whereDate('tanggal_pinjam', '>=', $this->dari->toDateString())
            ->whereDate('tanggal_pinjam', '<=', $this->sampai->toDateString())
            ->when($this->jenis, fn ($q) => $q->where('jenis', $this->jenis))
            ->when($this->status, fn ($q) => $q->where('status', self::STATUS[$this->status]))
            // whereLike(caseSensitive: false) = ILIKE di PostgreSQL.
            ->when($pattern, fn ($q) => $q->whereHas('user', fn ($u) => $u->whereLike('prodi_organisasi', $pattern)));
    }

    /** Query daftar transaksi lengkap dengan relasi, urut tanggal. */
    public function transaksi(): Builder
    {
        return $this->query()
            ->with(['user:id,nama,nim_nip,prodi_organisasi', 'alat:id,nama_alat,kategori', 'ruangan:id,nama_ruang,gedung,lantai', 'verifikator:id,nama'])
            ->orderBy('tanggal_pinjam')
            ->orderBy('jam_mulai')
            ->orderBy('id');
    }

    /**
     * Ringkasan statistik + rekap per prodi/organisasi untuk filter aktif.
     *
     * @return array<string, mixed>
     */
    public function ringkasan(): array
    {
        $rows = $this->query()
            ->with(['user:id,prodi_organisasi', 'alat:id,nama_alat', 'ruangan:id,nama_ruang'])
            ->get(['id', 'user_id', 'jenis', 'alat_id', 'ruangan_id', 'status', 'is_terlambat']);

        $perStatus = $rows->countBy('status');
        $lolos = $rows->whereIn('status', self::STATUS_LOLOS)->count();
        $ditolak = (int) $perStatus->get(Peminjaman::STATUS_DITOLAK, 0);
        $diputus = $lolos + $ditolak;

        $fasilitas = fn (Collection $list) => $list
            ->groupBy(fn ($p) => $p->namaFasilitasSingkat())
            ->map->count()
            ->sortDesc();

        $perUnit = $rows
            ->groupBy(fn ($p) => $p->user?->prodi_organisasi ?: 'Tanpa prodi / organisasi')
            ->map(fn (Collection $list, string $unit) => [
                'unit' => $unit,
                'total' => $list->count(),
                'fasilitas' => $fasilitas($list)->keys()->first() ?? '-',
                'disetujui' => $list->whereIn('status', self::STATUS_LOLOS)->count(),
                'ditolak' => $list->where('status', Peminjaman::STATUS_DITOLAK)->count(),
            ])
            ->sortByDesc('total')
            ->values();

        $teratas = $fasilitas($rows)->take(5);

        return [
            'total' => $rows->count(),
            'ruangan' => $rows->where('jenis', Peminjaman::JENIS_RUANGAN)->count(),
            'alat' => $rows->where('jenis', Peminjaman::JENIS_ALAT)->count(),
            'menunggu' => (int) $perStatus->get(Peminjaman::STATUS_MENUNGGU, 0),
            'lolos' => $lolos,
            'ditolak' => $ditolak,
            'bermasalah' => (int) $perStatus->get(Peminjaman::STATUS_BERMASALAH, 0),
            'terlambat' => $rows->where('is_terlambat', true)->count(),
            'persenLolos' => $diputus > 0 ? round($lolos / $diputus * 100, 1) : 0.0,
            'persenDitolak' => $diputus > 0 ? round($ditolak / $diputus * 100, 1) : 0.0,
            'perStatus' => collect(self::STATUS)->mapWithKeys(fn ($label) => [$label => (int) $perStatus->get($label, 0)])->all(),
            'fasilitasTeratas' => $teratas->all(),
            'perUnit' => $perUnit->all(),
        ];
    }

    /** Parameter query untuk tautan (paginasi, PDF, Excel). */
    public function toQuery(): array
    {
        return array_filter([
            'dari' => $this->dari->toDateString(),
            'sampai' => $this->sampai->toDateString(),
            'jenis' => $this->jenis,
            'status' => $this->status,
            'prodi' => $this->prodi,
        ], fn ($v) => $v !== null && $v !== '');
    }

    /** Label filter aktif untuk kop PDF / Excel. @return array<string, string> */
    public function label(): array
    {
        return [
            'Periode' => $this->labelPeriode(),
            'Kategori' => match ($this->jenis) {
                Peminjaman::JENIS_RUANGAN => 'Ruangan',
                Peminjaman::JENIS_ALAT => 'Alat',
                default => 'Semua (Ruangan & Alat)',
            },
            'Status' => $this->status ? self::STATUS[$this->status] : 'Semua status',
            'Prodi / Organisasi' => $this->prodi ?? 'Semua',
        ];
    }

    public function labelPeriode(): string
    {
        return $this->dari->isSameDay($this->sampai)
            ? $this->dari->translatedFormat('d F Y')
            : $this->dari->translatedFormat('d F Y').' – '.$this->sampai->translatedFormat('d F Y');
    }

    public function namaFile(string $ext): string
    {
        return 'laporan-peminjaman-'.$this->dari->format('Ymd').'-'.$this->sampai->format('Ymd').'.'.$ext;
    }

    /** Daftar prodi/organisasi yang ada di data user (untuk dropdown). @return array<int, string> */
    public static function opsiProdi(): array
    {
        return User::query()
            ->whereNotNull('prodi_organisasi')
            ->where('prodi_organisasi', '!=', '')
            ->distinct()
            ->orderBy('prodi_organisasi')
            ->pluck('prodi_organisasi')
            ->all();
    }
}
