<?php

use App\Http\Controllers\Petugas\ScanPlatController;
use App\Http\Controllers\Petugas\TransaksiKeluarController;
use App\Http\Controllers\Petugas\TransaksiMasukController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:petugas'])->prefix('petugas')->name('petugas.')->group(function () {
    Route::post('scan', [ScanPlatController::class, 'store'])->middleware('throttle:30,1')->name('scan.store');
    Route::get('masuk', [TransaksiMasukController::class, 'create'])->name('masuk.create');
    Route::post('masuk', [TransaksiMasukController::class, 'store'])->name('masuk.store');
    Route::get('keluar', [TransaksiKeluarController::class, 'index'])->name('keluar.index');
    Route::get('keluar/{transaksi}', [TransaksiKeluarController::class, 'show'])->name('keluar.show');
    Route::put('keluar/{transaksi}', [TransaksiKeluarController::class, 'update'])->name('keluar.update');
});