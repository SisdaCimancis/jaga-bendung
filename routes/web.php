<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\LaporanController as AdminLaporanController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Superadmin\BendunganController;
use App\Http\Controllers\Superadmin\DashboardController as SuperadminDashboardController;
use App\Http\Controllers\Superadmin\LaporanController as SuperadminLaporanController;
use App\Http\Controllers\Superadmin\StatistikBendunganController;
use App\Http\Controllers\Superadmin\UserController;
use Illuminate\Support\Facades\Route;

// Autentikasi
Route::get('/', [AuthController::class, 'showLogin'])->name('login');
Route::get('/login', [AuthController::class, 'showLogin'])->name('login.form');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');


// Menu Superadmin
Route::middleware(['auth', 'role:superadmin'])
    ->prefix('superadmin')
    ->name('superadmin.')
    ->group(function () {
        Route::get('/dashboard', [SuperadminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/bendungan/{bendungan}/statistik', [StatistikBendunganController::class, 'show'])->name('bendungan.statistik');

        Route::resource('/users', UserController::class)->except(['create', 'show', 'edit']);
        Route::resource('/bendungans', BendunganController::class)->except(['create', 'show', 'edit']);

        Route::get('/laporan', [SuperadminLaporanController::class, 'index'])->name('laporan.index');
    });

// Menu Admin per Bendungan
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/laporan', [AdminLaporanController::class, 'index'])->name('laporan.index');
        Route::post('/laporan', [AdminLaporanController::class, 'store'])->name('laporan.store');
        Route::get('/laporan/cetak', [AdminLaporanController::class, 'cetak'])->name('laporan.cetak');
        Route::put('/laporan/{monev}', [AdminLaporanController::class, 'update'])->name('laporan.update');
        Route::delete('/laporan/{monev}', [AdminLaporanController::class, 'destroy'])->name('laporan.destroy');

        Route::get('/laporan/curah-hujan-otomatis', [AdminLaporanController::class, 'curahHujanOtomatis'])->name('laporan.curah-hujan');
    });
