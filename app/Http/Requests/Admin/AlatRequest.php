<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * UC-09: validasi tambah & edit alat.
 * Stok diisi per kondisi (Baik / Perlu Kalibrasi / Rusak); kolom `kondisi` dihitung otomatis oleh model.
 */
class AlatRequest extends FormRequest
{
    public const STOK = ['jumlah_stok', 'stok_perlu_kalibrasi', 'stok_rusak'];

    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $clean = fn ($v) => is_string($v) ? trim(preg_replace('/[ \t]+/', ' ', $v)) : $v;
        $opsional = fn ($v) => is_string($v) && trim($v) !== '' ? trim($v) : null;

        $data = [
            'nama_alat' => $clean($this->nama_alat),
            'kategori' => $clean($this->kategori),
            'spesifikasi' => $opsional($this->spesifikasi),
            'status_kalibrasi' => $opsional($this->status_kalibrasi),
        ];
        foreach (self::STOK as $field) {
            // Kosong pada stok kalibrasi/rusak dianggap 0; stok baik tetap wajib diisi.
            $nilai = is_string($this->input($field)) ? trim($this->input($field)) : $this->input($field);
            $data[$field] = ($nilai === null || $nilai === '') && $field !== 'jumlah_stok' ? '0' : $nilai;
        }

        $this->merge($data);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        // "integer" menolak teks & desimal; "min:0" menolak angka negatif.
        $stok = ['required', 'integer', 'min:0', 'max:100000'];

        return [
            'nama_alat' => ['required', 'string', 'max:255'],
            'kategori' => ['required', 'string', 'max:100'],
            'spesifikasi' => ['nullable', 'string', 'max:5000'],
            'jumlah_stok' => $stok,
            'stok_perlu_kalibrasi' => $stok,
            'stok_rusak' => $stok,
            'status_kalibrasi' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $pesan = [
            'nama_alat.required' => 'Nama alat wajib diisi.',
            'nama_alat.max' => 'Nama alat maksimal 255 karakter.',
            'kategori.required' => 'Kategori wajib diisi.',
            'kategori.max' => 'Kategori maksimal 100 karakter.',
            'spesifikasi.max' => 'Spesifikasi maksimal 5.000 karakter.',
            'status_kalibrasi.max' => 'Status kalibrasi maksimal 255 karakter.',
        ];

        foreach (['jumlah_stok' => 'Stok baik', 'stok_perlu_kalibrasi' => 'Stok perlu kalibrasi', 'stok_rusak' => 'Stok rusak'] as $field => $label) {
            $pesan["{$field}.required"] = "{$label} wajib diisi.";
            $pesan["{$field}.integer"] = "{$label} harus berupa bilangan bulat (tanpa huruf atau desimal).";
            $pesan["{$field}.min"] = "{$label} tidak boleh negatif.";
            $pesan["{$field}.max"] = "{$label} maksimal 100.000.";
        }

        return $pesan;
    }
}
