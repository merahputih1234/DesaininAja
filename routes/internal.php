<?php

use App\Http\Controllers\Web\CustomerController;
use App\Http\Controllers\Web\OrderController;
use Illuminate\Support\Facades\Route;

// Pesanan dan pelanggan (Tahap 5A). Hak akses per peran diperiksa di controller dan Order::visibleTo.
Route::middleware('auth')->group(function () {
    Route::get('/pesanan', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/pesanan/baru', [OrderController::class, 'create'])->name('orders.create');
    Route::post('/pesanan', [OrderController::class, 'store'])->name('orders.store');
    Route::get('/pesanan/{order}', [OrderController::class, 'show'])->whereNumber('order')->name('orders.show');
    Route::get('/pesanan/{order}/ubah', [OrderController::class, 'edit'])->whereNumber('order')->name('orders.edit');
    Route::put('/pesanan/{order}', [OrderController::class, 'update'])->whereNumber('order')->name('orders.update');
    Route::post('/pesanan/{order}/status', [OrderController::class, 'transition'])->whereNumber('order')->name('orders.transition');

    Route::get('/pelanggan', [CustomerController::class, 'index'])->name('customers.index');
    Route::get('/pelanggan/baru', [CustomerController::class, 'create'])->name('customers.create');
    Route::post('/pelanggan', [CustomerController::class, 'store'])->name('customers.store');
    Route::get('/pelanggan/{customer}/ubah', [CustomerController::class, 'edit'])->whereNumber('customer')->name('customers.edit');
    Route::put('/pelanggan/{customer}', [CustomerController::class, 'update'])->whereNumber('customer')->name('customers.update');
});
