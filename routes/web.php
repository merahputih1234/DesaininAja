<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\PasswordController;
use App\Http\Controllers\Web\ProfileSettingsController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('login.attempt');
});

Route::middleware(['auth', 'secretary.approval'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::post('/password', [PasswordController::class, 'update'])
        ->middleware('throttle:5,1')
        ->name('password.update');

    Route::get('/akun-saya', [ProfileSettingsController::class, 'edit'])->name('profile.edit');
    Route::put('/akun-saya', [ProfileSettingsController::class, 'update'])->name('profile.update');
    Route::post('/akun-saya/foto', [ProfileSettingsController::class, 'updatePhoto'])->name('profile.photo');
    Route::post('/akun-saya/whatsapp', [ProfileSettingsController::class, 'updateWhatsapp'])->name('profile.whatsapp');
});

Route::middleware(['auth', 'role:admin,sekretaris', 'secretary.approval'])->get('/admin', [DashboardController::class, 'admin'])
    ->name('dashboard.admin');
Route::middleware(['auth', 'role:bendahara'])->get('/bendahara', [DashboardController::class, 'bendahara'])
    ->name('dashboard.bendahara');
Route::middleware(['auth', 'role:karyawan'])->get('/karyawan', [DashboardController::class, 'karyawan'])
    ->name('dashboard.karyawan');

require __DIR__.'/public.php';
