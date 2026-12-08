<?php

use App\Http\Controllers\Web\AuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('welcome'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('login.attempt');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Placeholder dashboard per role (diisi sungguhan di Tahap 4-5)
Route::middleware(['auth', 'role:admin'])->get('/admin', fn () => view('dashboard.placeholder', ['title' => 'Dashboard Admin']))
    ->name('dashboard.admin');
Route::middleware(['auth', 'role:bendahara'])->get('/bendahara', fn () => view('dashboard.placeholder', ['title' => 'Dashboard Bendahara']))
    ->name('dashboard.bendahara');
Route::middleware(['auth', 'role:karyawan'])->get('/karyawan', fn () => view('dashboard.placeholder', ['title' => 'Dashboard Karyawan']))
    ->name('dashboard.karyawan');
