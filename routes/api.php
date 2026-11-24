<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MenuController;
use App\Http\Controllers\Api\PesananController;
use Illuminate\Support\Facades\Route;

// REST API untuk APK Pelanggan. Prefix otomatis: /api
Route::get('/ping', fn () => ['status' => 'ok', 'app' => config('app.name')]);

Route::post('/auth/register', [AuthController::class, 'register'])->middleware('throttle:20,1');
Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:30,1');

Route::middleware('api.auth')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::post('/auth/change-password', [AuthController::class, 'changePassword']);

    Route::get('/menu', [MenuController::class, 'index']);

    Route::get('/pesanan', [PesananController::class, 'index']);
    Route::post('/pesanan', [PesananController::class, 'store']);
    Route::get('/pesanan/{id}', [PesananController::class, 'show'])->whereNumber('id');
    Route::get('/pesanan/{id}/struk', [PesananController::class, 'show'])->whereNumber('id');
    Route::post('/pesanan/{id}/batal', [PesananController::class, 'batal'])->whereNumber('id'); // selalu 403 untuk Pelanggan
});
