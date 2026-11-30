<?php

namespace App\Http\Requests\Admin;

use App\Models\Ruangan;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** UC-10: validasi tambah & edit ruangan. */
class RuanganRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        // Fasilitas diinput satu item per baris di textarea, disimpan sebagai array JSON.
        $fasilitas = is_string($this->fasilitas)
            ? collect(preg_split('/\r\n|\r|\n/', $this->fasilitas))
                ->map(fn ($item) => trim($item))
                ->filter()
                ->unique()
                ->values()
                ->all()
            : $this->fasilitas;

        $this->merge([
            'nama_ruang' => is_string($this->nama_ruang) ? preg_replace('/\s+/', ' ', trim($this->nama_ruang)) : $this->nama_ruang,
            'lantai' => is_string($this->lantai) ? trim($this->lantai) : $this->lantai,
            'kapasitas' => is_string($this->kapasitas) ? trim($this->kapasitas) : $this->kapasitas,
            'fasilitas' => $fasilitas,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Ruangan|null $ruangan */
        $ruangan = $this->route('ruangan');

        return [
            'nama_ruang' => [
                'required', 'string', 'max:255',
                // Unik tanpa membedakan huruf besar/kecil ("Lab A" = "lab a").
                // Unique index di database tetap menjadi pengaman terakhir.
                function (string $attribute, mixed $value, Closure $fail) use ($ruangan) {
                    $exists = Ruangan::query()
                        ->whereRaw('LOWER(nama_ruang) = LOWER(?)', [$value])
                        ->when($ruangan, fn ($q) => $q->whereKeyNot($ruangan->id))
                        ->exists();

                    if ($exists) {
                        $fail('Nama ruangan ini sudah terdaftar.');
                    }
                },
            ],
            'gedung' => ['required', 'string', Rule::in(config('siperta.gedung'))],
            'lantai' => ['required', 'string', 'max:20'],
            'kapasitas' => ['required', 'integer', 'min:1', 'max:10000'],
            'fasilitas' => ['nullable', 'array', 'max:30'],
            'fasilitas.*' => ['string', 'max:100'],
            'status' => ['required', 'string', Rule::in(Ruangan::STATUSES)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_ruang.required' => 'Nama ruangan wajib diisi.',
            'nama_ruang.max' => 'Nama ruangan maksimal 255 karakter.',
            'gedung.required' => 'Gedung wajib dipilih.',
            'gedung.in' => 'Gedung tidak valid.',
            'lantai.required' => 'Lantai wajib diisi.',
            'lantai.max' => 'Lantai maksimal 20 karakter.',
            'kapasitas.required' => 'Kapasitas wajib diisi.',
            'kapasitas.integer' => 'Kapasitas harus berupa bilangan bulat.',
            'kapasitas.min' => 'Kapasitas minimal 1 orang.',
            'kapasitas.max' => 'Kapasitas maksimal 10.000 orang.',
            'fasilitas.max' => 'Fasilitas maksimal 30 item.',
            'fasilitas.*.max' => 'Setiap item fasilitas maksimal 100 karakter.',
            'status.required' => 'Status ketersediaan wajib dipilih.',
            'status.in' => 'Status hanya boleh Tersedia atau Perbaikan.',
        ];
    }
}
