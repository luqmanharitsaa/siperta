<?php

use App\Http\Controllers\Admin\AlatController;
use App\Http\Controllers\Admin\FasilitasController;
use App\Http\Controllers\Admin\RuanganController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Peminjam\DashboardController;
use App\Http\Controllers\Peminjam\KatalogAlatController;
use App\Http\Controllers\Peminjam\KatalogRuanganController;
use App\Http\Controllers\Peminjam\PeminjamanController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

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
    });

    Route::middleware('role:'.User::ROLE_ADMIN)
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::view('/dashboard', 'admin.dashboard')->name('dashboard');

            // UC-09 & UC-10 Manajemen Ruangan & Alat
            Route::get('/fasilitas', [FasilitasController::class, 'index'])->name('fasilitas.index');
            Route::resource('ruangan', RuanganController::class)
                ->except(['index', 'show'])
                ->parameters(['ruangan' => 'ruangan']);
            Route::resource('alat', AlatController::class)
                ->except(['index', 'show'])
                ->parameters(['alat' => 'alat']);

            // UC-12 Kelola Pengguna & Hak Akses
            Route::resource('users', UserController::class)->except('show');
            Route::put('/users/{user}/password', [UserController::class, 'resetPassword'])->name('users.password');

            // Harus tetap paling bawah di grup ini: URL /admin/* yang tidak dikenal
            // tetap melewati middleware role (non-admin = 403, admin = 404).
            Route::any('/{any}', fn () => abort(404))->where('any', '.*')->name('fallback');
        });
});
