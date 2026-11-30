<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validasi tambah & edit pengguna (UC-12). Password hanya wajib saat tambah;
 * penggantian password user lama lewat aksi Reset Password terpisah.
 */
class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nim_nip' => is_string($this->nim_nip) ? trim($this->nim_nip) : $this->nim_nip,
            'nama' => is_string($this->nama) ? trim($this->nama) : $this->nama,
            'email' => is_string($this->email) ? mb_strtolower(trim($this->email)) : $this->email,
            'prodi_organisasi' => is_string($this->prodi_organisasi) && trim($this->prodi_organisasi) !== ''
                ? trim($this->prodi_organisasi)
                : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User|null $target */
        $target = $this->route('user');

        return [
            'nim_nip' => ['required', 'string', 'max:30', 'regex:/^[0-9A-Za-z.\-]+$/', Rule::unique('users', 'nim_nip')->ignore($target)],
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($target)],
            'role' => ['required', 'string', Rule::in(User::ROLES)],
            'prodi_organisasi' => ['nullable', 'string', 'max:255'],
            'password' => $target
                ? ['prohibited']
                : ['required', 'string', 'min:8', 'max:72', 'confirmed'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                /** @var User|null $target */
                $target = $this->route('user');

                // Admin tidak boleh menurunkan role dirinya sendiri (mencegah terkunci dari panel admin).
                if ($target && $target->is($this->user()) && $this->input('role') !== User::ROLE_ADMIN) {
                    $validator->errors()->add('role', 'Anda tidak dapat mengubah role akun Anda sendiri.');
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
            'nim_nip.required' => 'NIM/NIP wajib diisi.',
            'nim_nip.max' => 'NIM/NIP maksimal 30 karakter.',
            'nim_nip.regex' => 'NIM/NIP hanya boleh berisi huruf, angka, titik, atau tanda hubung.',
            'nim_nip.unique' => 'NIM/NIP ini sudah terdaftar.',
            'nama.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah dipakai pengguna lain.',
            'role.required' => 'Role wajib dipilih.',
            'role.in' => 'Role hanya boleh admin atau peminjam.',
            'password.required' => 'Password wajib diisi.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.max' => 'Password maksimal 72 karakter.',
            'password.prohibited' => 'Gunakan menu Reset Password untuk mengganti password.',
        ];
    }
}
