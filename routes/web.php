<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

Route::middleware(['auth', 'can:pengguna-aktif'])->group(function () {

    
    Route::get('/dashboard/ketua', function () {
        return view('dashboard.ketua');
    })->middleware('can:ketua')->name('dashboard.ketua');

    
    Route::get('/dashboard/manager', function () {
        return view('dashboard.manager');
    })->middleware('can:manager')->name('dashboard.manager');

    
    Route::get('/dashboard/wasit', function () {
        return view('dashboard.wasit');
    })->middleware('can:wasit')->name('dashboard.wasit');

});

require __DIR__.'/surat-tugas.php';