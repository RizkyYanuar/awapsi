<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

Route::middleware(['auth', 'can:pengguna-aktif'])->group(function () {
    Route::get('/dashboard/ketua', [DashboardController::class, 'index'])
        ->middleware('can:ketua')
        ->name('dashboard.ketua');

    Route::get('/dashboard/manager', [DashboardController::class, 'index'])
        ->middleware('can:manager')
        ->name('dashboard.manager');

    Route::get('/dashboard/wasit', [DashboardController::class, 'index'])
        ->middleware('can:wasit')
        ->name('dashboard.wasit');
});

require __DIR__.'/match-summary.php';
require __DIR__.'/surat-tugas.php';
require __DIR__.'/laporan-khusus.php';
require __DIR__.'/wasit.php';
