<?php

namespace App\Http\Requests\Peminjam;

use App\Models\Alat;
use App\Models\Peminjaman;
use App\Models\Ruangan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validasi pengajuan peminjaman (UC-04 alat, UC-05 ruangan).
 * Field yang tidak relevan dengan jenis peminjaman dibuang (exclude_unless).
 * Cek stok & bentrok jadwal di sini hanya untuk pesan cepat; pengecekan final
 * dilakukan ulang di controller di dalam DB::transaction() + lockForUpdate().
 */
class PeminjamanRequest extends FormRequest
{
    public const SURAT_MAX_KB = 2048;

    public function authorize(): bool
    {
        return $this->user()?->isPeminjam() ?? false;
    }

    public function wajibSurat(): bool
    {
        return Peminjaman::wajibSuratIzin($this->input('jenis'), $this->input('kategori_kegiatan'));
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'keperluan' => is_string($this->keperluan) ? trim($this->keperluan) : $this->keperluan,
            'jumlah_pinjam' => is_string($this->jumlah_pinjam) ? trim($this->jumlah_pinjam) : $this->jumlah_pinjam,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $alat = fn (string ...$rules) => ['exclude_unless:jenis,'.Peminjaman::JENIS_ALAT, ...$rules];
        $ruangan = fn (string ...$rules) => ['exclude_unless:jenis,'.Peminjaman::JENIS_RUANGAN, ...$rules];

        return [
            'jenis' => ['required', Rule::in(Peminjaman::JENIS)],
            'tanggal_pinjam' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'kategori_kegiatan' => ['required', 'string', Rule::in(array_keys(Peminjaman::KATEGORI_KEGIATAN))],
            'keperluan' => ['required', 'string', 'min:5', 'max:2000'],
            // Surat izin hanya wajib untuk ruangan + acara_lain. Selain itu field dibuang dari
            // data tervalidasi, sehingga file yang terlanjur dikirim tidak pernah disimpan.
            'surat_izin' => [
                Rule::excludeIf(fn () => ! $this->wajibSurat()),
                'required', 'file', 'mimes:pdf', 'extensions:pdf', 'max:'.self::SURAT_MAX_KB,
            ],

            // UC-04 Alat
            'alat_id' => $alat('required', 'integer', 'exists:alats,id'),
            'jumlah_pinjam' => $alat('required', 'integer', 'min:1', 'max:100000'),
            'tanggal_kembali' => $alat('required', 'date_format:Y-m-d', 'after_or_equal:tanggal_pinjam'),

            // UC-05 Ruangan
            'ruangan_id' => $ruangan('required', 'integer', 'exists:ruangans,id'),
            'jam_mulai' => $ruangan('required', 'date_format:H:i'),
            'jam_selesai' => $ruangan('required', 'date_format:H:i', 'after:jam_mulai'),
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $data = $validator->validated();

                if ($data['jenis'] === Peminjaman::JENIS_ALAT) {
                    $alat = Alat::find($data['alat_id']);

                    if (! $alat->bisaDipinjam()) {
                        $validator->errors()->add('alat_id', "Alat {$alat->nama_alat} sedang habis atau tidak tersedia.");
                    } elseif ((int) $data['jumlah_pinjam'] > $alat->jumlah_stok) {
                        $validator->errors()->add('jumlah_pinjam', "Jumlah pinjam melebihi stok tersedia ({$alat->jumlah_stok} unit).");
                    }

                    return;
                }

                if (Ruangan::whereKey($data['ruangan_id'])->value('status') === Ruangan::STATUS_PERBAIKAN) {
                    $validator->errors()->add('ruangan_id', 'Ruangan ini sedang dalam perbaikan dan tidak dapat dipinjam.');
                }

                if ($data['tanggal_pinjam'] === today()->toDateString() && $data['jam_mulai'] <= now()->format('H:i')) {
                    $validator->errors()->add('jam_mulai', 'Jam mulai untuk hari ini harus setelah jam sekarang ('.now()->format('H:i').' WIB).');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'jenis.required' => 'Pilih jenis peminjaman (alat atau ruangan).',
            'jenis.in' => 'Jenis peminjaman tidak valid.',
            'tanggal_pinjam.required' => 'Tanggal pinjam wajib diisi.',
            'tanggal_pinjam.date_format' => 'Format tanggal pinjam tidak valid.',
            'tanggal_pinjam.after_or_equal' => 'Tanggal pinjam tidak boleh sebelum hari ini.',
            'kategori_kegiatan.required' => 'Pilih jenis / kategori kegiatan.',
            'kategori_kegiatan.in' => 'Kategori kegiatan hanya boleh Keperluan Kelas atau Acara Lain.',
            'keperluan.required' => 'Keperluan / nama kegiatan wajib diisi.',
            'keperluan.min' => 'Keperluan minimal 5 karakter.',
            'keperluan.max' => 'Keperluan maksimal 2.000 karakter.',
            'surat_izin.required' => 'Surat izin (PDF) wajib diunggah untuk peminjaman ruangan kegiatan di luar kelas.',
            'surat_izin.file' => 'Surat izin gagal diunggah. Coba pilih ulang file-nya.',
            'surat_izin.uploaded' => 'Surat izin gagal diunggah. Pastikan ukurannya tidak lebih dari 2 MB.',
            'surat_izin.mimes' => 'Surat izin harus berupa file PDF.',
            'surat_izin.extensions' => 'Surat izin harus berupa file berekstensi .pdf.',
            'surat_izin.max' => 'Ukuran surat izin maksimal 2 MB (2048 KB).',
            'alat_id.required' => 'Pilih alat yang ingin dipinjam.',
            'alat_id.exists' => 'Alat yang dipilih tidak ditemukan.',
            'jumlah_pinjam.required' => 'Jumlah pinjam wajib diisi.',
            'jumlah_pinjam.integer' => 'Jumlah pinjam harus berupa bilangan bulat.',
            'jumlah_pinjam.min' => 'Jumlah pinjam minimal 1 unit.',
            'jumlah_pinjam.max' => 'Jumlah pinjam terlalu besar.',
            'tanggal_kembali.required' => 'Tanggal kembali wajib diisi.',
            'tanggal_kembali.date_format' => 'Format tanggal kembali tidak valid.',
            'tanggal_kembali.after_or_equal' => 'Tanggal kembali harus sama dengan atau setelah tanggal pinjam.',
            'ruangan_id.required' => 'Pilih ruangan yang ingin dipinjam.',
            'ruangan_id.exists' => 'Ruangan yang dipilih tidak ditemukan.',
            'jam_mulai.required' => 'Jam mulai wajib diisi.',
            'jam_mulai.date_format' => 'Format jam mulai tidak valid (HH:MM).',
            'jam_selesai.required' => 'Jam selesai wajib diisi.',
            'jam_selesai.date_format' => 'Format jam selesai tidak valid (HH:MM).',
            'jam_selesai.after' => 'Jam selesai harus lebih besar dari jam mulai.',
        ];
    }
}
