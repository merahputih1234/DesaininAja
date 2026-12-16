<?php

use App\Http\Controllers\Web\CustomerController;
use App\Http\Controllers\Web\FinanceController;
use App\Http\Controllers\Web\OrderController;
use App\Http\Controllers\Web\OrderFileController;
use App\Http\Controllers\Web\PaymentController;
use Illuminate\Support\Facades\Route;

// Pesanan, pelanggan (5A), pembayaran, berkas, dan keuangan (5B). Hak akses per peran diperiksa di controller dan Order::visibleTo.
Route::middleware(['auth', 'secretary.approval'])->group(function () {
    Route::get('/pesanan', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/pesanan/baru', [OrderController::class, 'create'])->name('orders.create');
    Route::post('/pesanan', [OrderController::class, 'store'])->name('orders.store');
    Route::get('/pesanan/{order}', [OrderController::class, 'show'])->whereNumber('order')->name('orders.show');
    Route::get('/pesanan/{order}/ubah', [OrderController::class, 'edit'])->whereNumber('order')->name('orders.edit');
    Route::put('/pesanan/{order}', [OrderController::class, 'update'])->whereNumber('order')->name('orders.update');
    Route::post('/pesanan/{order}/status', [OrderController::class, 'transition'])->whereNumber('order')->name('orders.transition');
    Route::delete('/pesanan/{order}', [OrderController::class, 'destroy'])->whereNumber('order')->name('orders.destroy');
    Route::post('/pesanan/bersihkan-riwayat', [OrderController::class, 'clearHistory'])->name('orders.clear-history');

    Route::get('/pelanggan', [CustomerController::class, 'index'])->name('customers.index');
    Route::get('/pelanggan/baru', [CustomerController::class, 'create'])->name('customers.create');
    Route::post('/pelanggan', [CustomerController::class, 'store'])->name('customers.store');
    Route::get('/pelanggan/{customer}/ubah', [CustomerController::class, 'edit'])->whereNumber('customer')->name('customers.edit');
    Route::put('/pelanggan/{customer}', [CustomerController::class, 'update'])->whereNumber('customer')->name('customers.update');

    // Pembayaran pesanan dan berkas pesanan
    Route::post('/pesanan/{order}/pembayaran', [PaymentController::class, 'store'])->whereNumber('order')->name('payments.store');
    Route::post('/pembayaran/{payment}/bukti', [PaymentController::class, 'attachProof'])->whereNumber('payment')->name('payments.proof.store');
    Route::post('/pembayaran/{payment}/balik', [PaymentController::class, 'reverse'])->whereNumber('payment')->name('payments.reverse');
    Route::get('/bukti/pembayaran/{payment}', [PaymentController::class, 'proof'])->whereNumber('payment')->name('payments.proof');
    Route::post('/konfirmasi-pembayaran/{confirmation}/setujui', [PaymentController::class, 'approveConfirmation'])->whereNumber('confirmation')->name('payments.confirmations.approve');
    Route::post('/konfirmasi-pembayaran/{confirmation}/tolak', [PaymentController::class, 'rejectConfirmation'])->whereNumber('confirmation')->name('payments.confirmations.reject');
    Route::get('/bukti/konfirmasi/{confirmation}', [PaymentController::class, 'confirmationProof'])->whereNumber('confirmation')->name('payments.confirmations.proof');
    Route::post('/pesanan/{order}/berkas', [OrderFileController::class, 'store'])->whereNumber('order')->name('files.store');
    Route::get('/pesanan/{order}/berkas/{file}', [OrderFileController::class, 'download'])->whereNumber(['order', 'file'])->name('files.download');
    Route::delete('/pesanan/{order}/berkas/{file}', [OrderFileController::class, 'destroy'])->whereNumber(['order', 'file'])->name('files.destroy');

    // Keuangan: buku kas (admin, bendahara), laporan & export Excel, serta pengajuan pengeluaran
    Route::get('/keuangan', [FinanceController::class, 'index'])->name('finance.index');
    Route::get('/keuangan/export', [FinanceController::class, 'export'])->name('finance.export');
    Route::get('/keuangan/catat', [FinanceController::class, 'create'])->name('finance.create');
    Route::post('/keuangan/catat', [FinanceController::class, 'store'])->name('finance.store');
    Route::get('/keuangan/{transaction}/ubah', [FinanceController::class, 'edit'])->whereNumber('transaction')->name('finance.edit');
    Route::put('/keuangan/{transaction}', [FinanceController::class, 'update'])->whereNumber('transaction')->name('finance.update');
    Route::delete('/keuangan/{transaction}', [FinanceController::class, 'destroy'])->whereNumber('transaction')->name('finance.destroy');
    Route::get('/pengajuan', [FinanceController::class, 'mine'])->name('finance.mine');
    Route::post('/keuangan/{transaction}/setujui', [FinanceController::class, 'approve'])->whereNumber('transaction')->name('finance.approve');
    Route::post('/keuangan/{transaction}/tolak', [FinanceController::class, 'reject'])->whereNumber('transaction')->name('finance.reject');
    Route::post('/keuangan/{transaction}/balik', [FinanceController::class, 'reverse'])->whereNumber('transaction')->name('finance.reverse');
    Route::get('/bukti/transaksi/{transaction}', [FinanceController::class, 'proof'])->whereNumber('transaction')->name('finance.proof');
});
