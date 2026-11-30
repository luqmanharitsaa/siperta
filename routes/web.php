<?php

use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Peminjam\DashboardController;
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
    });

    Route::middleware('role:'.User::ROLE_ADMIN)
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::view('/dashboard', 'admin.dashboard')->name('dashboard');

            // UC-12 Kelola Pengguna & Hak Akses
            Route::resource('users', UserController::class)->except('show');
            Route::put('/users/{user}/password', [UserController::class, 'resetPassword'])->name('users.password');

            // Harus tetap paling bawah di grup ini: URL /admin/* yang tidak dikenal
            // tetap melewati middleware role (non-admin = 403, admin = 404).
            Route::any('/{any}', fn () => abort(404))->where('any', '.*')->name('fallback');
        });
});
