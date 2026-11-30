<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Kolom `role` sengaja tidak mass-assignable agar tidak bisa dinaikkan lewat input form.
 * Set role secara eksplisit: $user->role = User::ROLE_ADMIN.
 */
#[Fillable(['nim_nip', 'nama', 'email', 'password', 'prodi_organisasi'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_PEMINJAM = 'peminjam';

    public const ROLE_ADMIN = 'admin';

    public const ROLES = [self::ROLE_PEMINJAM, self::ROLE_ADMIN];

    protected $attributes = [
        'role' => self::ROLE_PEMINJAM,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isPeminjam(): bool
    {
        return $this->role === self::ROLE_PEMINJAM;
    }

    /** Rute dashboard sesuai role. */
    public function homeRoute(): string
    {
        return $this->isAdmin() ? route('admin.dashboard') : route('dashboard');
    }

    /** @return HasMany<Peminjaman, $this> */
    public function peminjamans(): HasMany
    {
        return $this->hasMany(Peminjaman::class);
    }

    /**
     * Peminjaman yang diverifikasi oleh admin ini.
     *
     * @return HasMany<Peminjaman, $this>
     */
    public function verifikasiPeminjamans(): HasMany
    {
        return $this->hasMany(Peminjaman::class, 'verified_by');
    }
}
