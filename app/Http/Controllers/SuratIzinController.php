<?php

namespace App\Http\Controllers;

use App\Models\Peminjaman;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Menyajikan surat izin dari disk privat (storage/app/private/surat_izin).
 * Hanya pemilik transaksi atau admin (policy lihatSurat); selain itu HTTP 403.
 */
class SuratIzinController extends Controller
{
    public function __invoke(Request $request, Peminjaman $peminjaman): StreamedResponse
    {
        Gate::authorize('lihatSurat', $peminjaman);

        $disk = Storage::disk('local');

        // Pengajuan tanpa surat (alat / keperluan kelas) atau file yang hilang: 404 dengan pesan jelas.
        abort_unless($peminjaman->surat_izin_path, 404, 'Pengajuan ini tidak memerlukan surat izin, sehingga tidak ada file yang dapat ditampilkan.');
        abort_unless($disk->exists($peminjaman->surat_izin_path), 404, 'File surat izin tidak ditemukan di penyimpanan.');

        $nama = "surat-izin-{$peminjaman->kode_booking}.pdf";
        $headers = [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ];

        return $request->boolean('unduh')
            ? $disk->download($peminjaman->surat_izin_path, $nama, $headers)
            : $disk->response($peminjaman->surat_izin_path, $nama, $headers);
    }
}
