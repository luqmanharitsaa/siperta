<?php

namespace App\Http\Requests\Admin;

use App\Models\Alat;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** UC-09: validasi tambah & edit alat. */
class AlatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $clean = fn ($v) => is_string($v) ? trim(preg_replace('/[ \t]+/', ' ', $v)) : $v;

        $this->merge([
            'nama_alat' => $clean($this->nama_alat),
            'kategori' => $clean($this->kategori),
            'spesifikasi' => is_string($this->spesifikasi) && trim($this->spesifikasi) !== '' ? trim($this->spesifikasi) : null,
            'jumlah_stok' => is_string($this->jumlah_stok) ? trim($this->jumlah_stok) : $this->jumlah_stok,
            'status_kalibrasi' => is_string($this->status_kalibrasi) && trim($this->status_kalibrasi) !== '' ? trim($this->status_kalibrasi) : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nama_alat' => ['required', 'string', 'max:255'],
            'kategori' => ['required', 'string', 'max:100'],
            'spesifikasi' => ['nullable', 'string', 'max:5000'],
            // "integer" menolak teks dan desimal; "min:0" menolak angka negatif.
            'jumlah_stok' => ['required', 'integer', 'min:0', 'max:100000'],
            'kondisi' => ['required', 'string', Rule::in(Alat::KONDISI)],
            'status_kalibrasi' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_alat.required' => 'Nama alat wajib diisi.',
            'nama_alat.max' => 'Nama alat maksimal 255 karakter.',
            'kategori.required' => 'Kategori wajib diisi.',
            'kategori.max' => 'Kategori maksimal 100 karakter.',
            'spesifikasi.max' => 'Spesifikasi maksimal 5.000 karakter.',
            'jumlah_stok.required' => 'Jumlah stok wajib diisi.',
            'jumlah_stok.integer' => 'Jumlah stok harus berupa bilangan bulat (tanpa huruf atau desimal).',
            'jumlah_stok.min' => 'Jumlah stok tidak boleh negatif.',
            'jumlah_stok.max' => 'Jumlah stok maksimal 100.000.',
            'kondisi.required' => 'Kondisi wajib dipilih.',
            'kondisi.in' => 'Kondisi hanya boleh Baik, Perlu Kalibrasi, atau Rusak.',
            'status_kalibrasi.max' => 'Status kalibrasi maksimal 255 karakter.',
        ];
    }
}
