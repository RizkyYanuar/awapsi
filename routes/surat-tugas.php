<?php

use App\Http\Controllers\ArsipController;
use App\Http\Controllers\SuratTugasController;
use App\Http\Controllers\VerifikasiSuratController;
use App\Http\Controllers\NotifikasiController;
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
        Route::post('/{suratTugas}/ajukan', 'ajukan')->whereNumber('suratTugas')->name('ajukan');
    });

Route::middleware(['auth', 'can:pengguna-aktif'])->group(function () {
    Route::middleware('can:ketua')->prefix('verifikasi')->name('verifikasi.')
        ->controller(VerifikasiSuratController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/{suratTugas}/proses', 'proses')->whereNumber('suratTugas')->name('proses');
            Route::get('/{suratTugas}', 'show')->whereNumber('suratTugas')->name('show');
        });

    Route::get('/surat-tugas-saya', [SuratTugasController::class, 'saya'])
        ->middleware('can:wasit')->name('surat-tugas.saya');

    Route::middleware('role:ketua,manager,wasit')->controller(SuratTugasController::class)
        ->prefix('surat-tugas/{suratTugas}/pdf')->name('surat-tugas.')->group(function () {
            Route::get('/', 'downloadPdf')->whereNumber('suratTugas')->name('pdf');
            Route::get('/preview', 'previewPdf')->whereNumber('suratTugas')->name('pdf.preview');
        });

    Route::get('/arsip/surat', [ArsipController::class, 'surat'])
        ->middleware('role:ketua,manager')->name('arsip.surat');
    Route::get('/riwayat-penugasan', [ArsipController::class, 'riwayatPenugasan'])
        ->middleware('role:ketua,manager,wasit')->name('riwayat-penugasan.index');

    Route::get('/notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi.index');
    Route::post('/notifikasi/baca-semua', [NotifikasiController::class, 'bacaSemua'])->name('notifikasi.read-all');
    Route::post('/notifikasi/{id}/baca', [NotifikasiController::class, 'baca'])
        ->whereUuid('id')->name('notifikasi.baca');
});
