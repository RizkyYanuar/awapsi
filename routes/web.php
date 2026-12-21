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

    Route::middleware('role:ketua')->group(function () {
        Route::get('/wasit/create', [WasitController::class, 'create'])
            ->name('wasit.create');

        Route::post('/wasit', [WasitController::class, 'store'])
            ->name('wasit.store');

        Route::get('/wasit/{wasit}/edit', [WasitController::class, 'edit'])
            ->name('wasit.edit');

        Route::put('/wasit/{wasit}', [WasitController::class, 'update'])
            ->name('wasit.update');

        Route::patch('/wasit/{wasit}/ketersediaan', [WasitController::class, 'updateKetersediaan'])
            ->name('wasit.ketersediaan');

        Route::patch('/wasit/{wasit}/toggle-status', [WasitController::class, 'toggleStatusAkun'])
            ->name('wasit.toggle-status');

        Route::delete('/wasit/{wasit}', [WasitController::class, 'destroy'])
            ->name('wasit.destroy');
    });

    Route::middleware('role:ketua,manager')->group(function () {
        Route::get('/wasit', [WasitController::class, 'index'])
            ->name('wasit.index');

        Route::get('/wasit/{wasit}', [WasitController::class, 'show'])
            ->name('wasit.show');
    });
});
