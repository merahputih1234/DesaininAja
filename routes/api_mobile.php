<?php

use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\ExpenseController;
use App\Http\Controllers\Api\V1\OrderFlowController;
use App\Http\Controllers\Api\V1\PaymentController;
use Illuminate\Support\Facades\Route;

// Endpoint tambahan untuk aplikasi Android (Tahap 6A). Dimuat dari routes/api.php, jadi berawalan /api.
Route::prefix('v1')->middleware(['auth:sanctum', 'throttle:120,1'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'show']);
    Route::get('lookups', [DashboardController::class, 'lookups']);

    Route::get('orders/{order}/workflow', [OrderFlowController::class, 'workflow'])->whereNumber('order');
    Route::post('orders/{order}/status', [OrderFlowController::class, 'transition'])->whereNumber('order');
    Route::post('orders/{order}/files', [OrderFlowController::class, 'upload'])->whereNumber('order');
    Route::get('orders/{order}/files/{file}', [OrderFlowController::class, 'download'])->whereNumber(['order', 'file']);

    Route::post('orders/{order}/payments', [PaymentController::class, 'store'])->whereNumber('order');
    Route::post('payments/{payment}/reverse', [PaymentController::class, 'reverse'])->whereNumber('payment');
    Route::get('payments/{payment}/proof', [PaymentController::class, 'proof'])->whereNumber('payment');

    Route::post('finance/expenses', [ExpenseController::class, 'store']);
    Route::get('finance/transactions/{transaction}/proof', [ExpenseController::class, 'proof'])->whereNumber('transaction');
});
