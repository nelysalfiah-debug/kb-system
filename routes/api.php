<?php

use App\Http\Controllers\Api\PasienController;
use Illuminate\Support\Facades\Route;

Route::post('login', [PasienController::class, 'login'])->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('logout', [PasienController::class, 'logout']);
    Route::get('jadwal', [PasienController::class, 'jadwal']);
    Route::get('riwayat', [PasienController::class, 'riwayat']);
    Route::get('metode', [PasienController::class, 'metode']);
});
