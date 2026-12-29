<?php

use App\Http\Controllers\WasitController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'can:pengguna-aktif', 'role:ketua,manager'])
    ->prefix('wasit')->name('wasit.')
    ->controller(WasitController::class)->group(function () {
        Route::get('/', 'index')->name('index');

        Route::middleware('can:ketua')->group(function () {
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{wasit}/edit', 'edit')->whereNumber('wasit')->name('edit');
            Route::put('/{wasit}', 'update')->whereNumber('wasit')->name('update');
            Route::patch('/{wasit}/ketersediaan', 'updateKetersediaan')->whereNumber('wasit')->name('ketersediaan');
            Route::patch('/{wasit}/toggle-status', 'toggleStatusAkun')->whereNumber('wasit')->name('toggle-status');
            Route::delete('/{wasit}', 'destroy')->whereNumber('wasit')->name('destroy');
        });

        Route::get('/{wasit}', 'show')->whereNumber('wasit')->name('show');
    });
