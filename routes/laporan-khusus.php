<?php

use App\Http\Controllers\LaporanKhususController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'can:pengguna-aktif'])
    ->prefix('laporan-khusus')
    ->name('laporan-khusus.')
    ->controller(LaporanKhususController::class)
    ->group(function () {

        // Daftar laporan
        Route::get('/', 'index')
            ->name('index');

        // Form pembuatan laporan
        Route::middleware('role:wasit,manager')->group(function () {
            Route::get('/create', 'create')
                ->name('create');

            Route::post('/', 'store')
                ->name('store');
        });

        // Perubahan status oleh Ketua dan Manager
        Route::patch('/{laporanKhusus}/status', 'updateStatus')
            ->middleware('role:ketua,manager')
            ->name('status');

        // Unduh lampiran
        Route::get('/lampiran/{lampiran}/download', 'downloadLampiran')
            ->name('lampiran');

        // Detail laporan
        Route::get('/{laporanKhusus}', 'show')
            ->name('show');
    });
