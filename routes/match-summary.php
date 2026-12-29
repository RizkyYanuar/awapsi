<?php

use App\Http\Controllers\MatchSummaryController;
use Illuminate\Support\Facades\Route;

// Daftar Match Summary untuk Ketua, Manager, dan Wasit
Route::middleware(['auth', 'can:pengguna-aktif', 'role:ketua,manager,wasit'])
    ->prefix('match-summary')
    ->name('match-summary.')
    ->controller(MatchSummaryController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
    });

// Pembuatan Match Summary oleh Wasit
Route::middleware(['auth', 'can:pengguna-aktif', 'can:wasit'])
    ->prefix('match-summary')
    ->name('match-summary.')
    ->controller(MatchSummaryController::class)
    ->group(function () {
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
    });
