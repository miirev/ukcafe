<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\BahanController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\ImporController;
use App\Http\Controllers\Web\KasirController;
use App\Http\Controllers\Web\LaporanController;
use App\Http\Controllers\Web\MenuController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $u = Auth::user();
    if (! $u) {
        return redirect()->route('login');
    }

    return redirect()->route($u->role === 'manajer' ? 'manajer.dashboard' : 'kasir.pesanan.index');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'form'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:15,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/password', [AuthController::class, 'passwordForm'])->name('password');
    Route::post('/password', [AuthController::class, 'passwordUpdate'])->name('password.update');
});

// ---------------- MANAJER ----------------
Route::middleware(['auth', 'role:manajer'])->prefix('manajer')->name('manajer.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/bahan', [BahanController::class, 'index'])->name('bahan');
    Route::post('/bahan', [BahanController::class, 'store'])->name('bahan.store');
    Route::post('/bahan/impor', [BahanController::class, 'impor'])->name('bahan.impor');
    Route::put('/bahan/{ingredient}', [BahanController::class, 'update'])->name('bahan.update');
    Route::delete('/bahan/{ingredient}', [BahanController::class, 'destroy'])->name('bahan.destroy');
    Route::patch('/bahan/{ingredient}/minimum', [BahanController::class, 'minimum'])->name('bahan.minimum');
    Route::post('/stok-masuk', [BahanController::class, 'stokMasuk'])->name('stok.masuk');

    Route::get('/menu', [MenuController::class, 'index'])->name('menu');
    Route::post('/menu', [MenuController::class, 'store'])->name('menu.store');
    Route::post('/menu/impor', [MenuController::class, 'impor'])->name('menu.impor');
    Route::put('/menu/{menu}', [MenuController::class, 'update'])->name('menu.update');
    Route::patch('/menu/{menu}/aktif', [MenuController::class, 'toggle'])->name('menu.toggle');
    Route::delete('/menu/{menu}', [MenuController::class, 'destroy'])->name('menu.destroy');
    Route::post('/menu/{menu}/resep', [MenuController::class, 'resepTambah'])->name('resep.store');
    Route::put('/resep/{recipe}', [MenuController::class, 'resepUbah'])->name('resep.update');
    Route::delete('/resep/{recipe}', [MenuController::class, 'resepHapus'])->name('resep.destroy');

    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan');
    Route::post('/supplier/sinkron', [LaporanController::class, 'sinkron'])->name('supplier.sinkron');

    Route::post('/impor', [ImporController::class, 'store'])->name('impor.store');
});

Route::middleware(['auth', 'role:kasir'])->prefix('kasir')->name('kasir.')->group(function () {
    Route::get('/pesanan', [KasirController::class, 'index'])->name('pesanan.index');
    Route::get('/pesanan/{order}', [KasirController::class, 'show'])->name('pesanan.show');
    Route::post('/pesanan/{order}/status', [KasirController::class, 'status'])->name('pesanan.status');
    Route::post('/pesanan/{order}/batal', [KasirController::class, 'batal'])->name('pesanan.batal');
    Route::get('/menu', [KasirController::class, 'menu'])->name('menu');
    Route::get('/pelanggan', [KasirController::class, 'pelanggan'])->name('pelanggan');
    Route::post('/pelanggan/{user}/reset', [KasirController::class, 'resetPassword'])->name('pelanggan.reset');
});