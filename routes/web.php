<?php

use App\Http\Controllers\Admin\AlatController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\FasilitasController;
use App\Http\Controllers\Admin\KalenderController;
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Admin\PengembalianController;
use App\Http\Controllers\Admin\RuanganController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VerifikasiController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Peminjam\DashboardController;
use App\Http\Controllers\Peminjam\KatalogAlatController;
use App\Http\Controllers\Peminjam\KatalogRuanganController;
use App\Http\Controllers\Peminjam\PeminjamanController;
use App\Http\Controllers\Peminjam\RiwayatController;
use App\Http\Controllers\SuratIzinController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    // Surat izin dari disk privat: pemilik transaksi atau admin (PeminjamanPolicy::lihatSurat).
    Route::get('/surat-izin/{peminjaman}', SuratIzinController::class)->name('surat-izin.show');

    Route::middleware('role:'.User::ROLE_PEMINJAM)->group(function () {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');
        Route::view('/panduan', 'peminjam.panduan')->name('panduan');

        // UC-03 Daftar Ruangan & UC-02 Katalog Alat
        Route::get('/ruangan', [KatalogRuanganController::class, 'index'])->name('katalog.ruangan');
        Route::get('/ruangan/{ruangan}', [KatalogRuanganController::class, 'show'])->name('katalog.ruangan.show');
        Route::get('/alat', [KatalogAlatController::class, 'index'])->name('katalog.alat');

        // UC-04 & UC-05 Formulir pengajuan
        Route::get('/peminjaman/create', [PeminjamanController::class, 'create'])->name('peminjaman.create');
        Route::post('/peminjaman', [PeminjamanController::class, 'store'])
            ->middleware('throttle:10,1')
            ->name('peminjaman.store');

        // UC-06 Status & riwayat + e-tiket PDF
        Route::get('/riwayat', [RiwayatController::class, 'index'])->name('riwayat.index');
        Route::get('/riwayat/{peminjaman}/etiket', [RiwayatController::class, 'etiket'])->name('riwayat.etiket');
    });

    Route::middleware('role:'.User::ROLE_ADMIN)
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::get('/dashboard', AdminDashboardController::class)->name('dashboard');

            // UC-09 & UC-10 Manajemen Ruangan & Alat
            Route::get('/fasilitas', [FasilitasController::class, 'index'])->name('fasilitas.index');
            Route::resource('ruangan', RuanganController::class)
                ->except(['index', 'show'])
                ->parameters(['ruangan' => 'ruangan']);
            Route::resource('alat', AlatController::class)
                ->except(['index', 'show'])
                ->parameters(['alat' => 'alat']);

            // UC-07 Verifikasi peminjaman
            Route::get('/verifikasi', [VerifikasiController::class, 'index'])->name('verifikasi.index');
            Route::get('/verifikasi/{peminjaman}', [VerifikasiController::class, 'show'])->name('verifikasi.show');
            Route::post('/verifikasi/{peminjaman}/setujui', [VerifikasiController::class, 'setujui'])->name('verifikasi.setujui');
            Route::post('/verifikasi/{peminjaman}/tolak', [VerifikasiController::class, 'tolak'])->name('verifikasi.tolak');
            Route::post('/verifikasi/{peminjaman}/serahkan', [VerifikasiController::class, 'serahkan'])->name('verifikasi.serahkan');

            // UC-08 Pengembalian alat
            Route::get('/pengembalian', [PengembalianController::class, 'index'])->name('pengembalian.index');
            Route::get('/pengembalian/{peminjaman}', [PengembalianController::class, 'create'])->name('pengembalian.create');
            Route::post('/pengembalian/{peminjaman}', [PengembalianController::class, 'store'])->name('pengembalian.store');

            // Jadwal & kalender penggunaan
            Route::get('/kalender', [KalenderController::class, 'index'])->name('kalender.index');

            // UC-11 Laporan & Rekapitulasi
            Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
            Route::get('/laporan/pdf', [LaporanController::class, 'pdf'])->middleware('throttle:20,1')->name('laporan.pdf');
            Route::get('/laporan/excel', [LaporanController::class, 'excel'])->middleware('throttle:20,1')->name('laporan.excel');

            // UC-12 Kelola Pengguna & Hak Akses
            Route::resource('users', UserController::class)->except('show');
            Route::put('/users/{user}/password', [UserController::class, 'resetPassword'])->name('users.password');

            // Harus tetap paling bawah di grup ini: URL /admin/* yang tidak dikenal
            // tetap melewati middleware role (non-admin = 403, admin = 404).
            Route::any('/{any}', fn () => abort(404))->where('any', '.*')->name('fallback');
        });
});
