<?php

namespace App\Policies;

use App\Models\Peminjaman;
use App\Models\User;

/** Aturan anti-IDOR untuk dokumen peminjaman. */
class PeminjamanPolicy
{
    /** Surat izin hanya boleh dibuka pemilik transaksi atau admin. */
    public function lihatSurat(User $user, Peminjaman $peminjaman): bool
    {
        return $user->isAdmin() || $peminjaman->user_id === $user->id;
    }

    /** E-tiket hanya untuk pemilik transaksi dan hanya jika statusnya Disetujui. */
    public function cetakEtiket(User $user, Peminjaman $peminjaman): bool
    {
        return $peminjaman->user_id === $user->id
            && $peminjaman->status === Peminjaman::STATUS_DISETUJUI;
    }
}
