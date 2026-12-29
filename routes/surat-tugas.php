<?php

use App\Http\Controllers\SuratTugasController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'can:pengguna-aktif', 'can:manager'])
    ->prefix('surat-tugas')->name('surat-tugas.')
    ->controller(SuratTugasController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::get('/cek-ketersediaan', 'cekKetersediaan')->name('cek-ketersediaan');
        Route::post('/', 'store')->name('store');
        Route::get('/{suratTugas}', 'show')->whereNumber('suratTugas')->name('show');
        Route::get('/{suratTugas}/edit', 'edit')->whereNumber('suratTugas')->name('edit');
        Route::put('/{suratTugas}', 'update')->whereNumber('suratTugas')->name('update');
        Route::delete('/{suratTugas}', 'destroy')->whereNumber('suratTugas')->name('destroy');
    });
