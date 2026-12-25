<?php

use App\Http\Controllers\BiayaOperasionalController;
use App\Http\Controllers\BlokKebunController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DetailUpahController;
use App\Http\Controllers\PanenController;
use App\Http\Controllers\PekerjaController;
use App\Http\Controllers\PerhitunganUpahController;
use App\Http\Controllers\PeriodePanenController;
use App\Http\Controllers\SharedUpahController;
use Illuminate\Support\Facades\Route;

// Dashboard (root URL)
Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

Route::get('/dashboard/export/{report}/{format}', [DashboardController::class, 'download'])
    ->whereIn('report',['periode','produksi','nota','upah','biaya','laba'])
    ->whereIn('format',['xlsx','pdf'])->name('dashboard.download');

// Blok Kebun
Route::resource('blok-kebun', BlokKebunController::class);

// Pekerja
Route::resource('pekerja', PekerjaController::class);

// Periode Panen
Route::resource('periode-panen', PeriodePanenController::class);

// Panen
Route::resource('panen', PanenController::class);

// Detail Upah
Route::resource('detail-upah', DetailUpahController::class);

Route::get('/hasil-upah/{detailUpah}', [SharedUpahController::class, 'show'])
    ->middleware('signed')
    ->name('hasil-upah.show');

// Perhitungan Upah
Route::resource('perhitungan-upah', PerhitunganUpahController::class);

// Biaya Operasional
Route::resource('biaya-operasional', BiayaOperasionalController::class);
