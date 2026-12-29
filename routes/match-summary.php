<?php

use App\Http\Controllers\MatchSummaryController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'can:pengguna-aktif', 'role:ketua,manager,wasit'])
    ->prefix('match-summary')
    ->name('match-summary.')
    ->controller(MatchSummaryController::class)
    ->group(function () {
        // Form pembuatan harus sebelum route parameter
        Route::middleware('can:wasit')->group(function () {
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{laporan}/edit', 'edit')->name('edit');
            Route::put('/{laporan}', 'update')->name('update');
        });

        Route::get('/', 'index')->name('index');


        Route::middleware('role:ketua,manager')
            ->get('/arsip', 'arsip')
            ->name('arsip');

        Route::get('/{laporan}', 'show')->name('show');
    });
