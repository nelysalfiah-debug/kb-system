<?php

use App\Http\Controllers\CetakController;
use Filament\Http\Middleware\Authenticate;
use Illuminate\Support\Facades\Route;

// Hanya pengguna yang boleh masuk panel (admin dan bidan aktif).
Route::middleware(['panel:admin', Authenticate::class])->prefix('cetak')->name('cetak.')->group(function () {
    Route::get('peserta/{peserta}', [CetakController::class, 'riwayat'])->name('riwayat');
    Route::get('laporan', [CetakController::class, 'laporan'])->name('laporan');
});
