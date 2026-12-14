<?php

use App\Http\Controllers\Api\V1\AdminDashboardController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\FinanceController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\OrderController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:60,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('me', [MeController::class, 'show']);
        Route::post('me/password', [MeController::class, 'password'])->middleware('throttle:5,1');

        Route::get('orders', [OrderController::class, 'index']);
        Route::get('orders/{order}', [OrderController::class, 'show']);

        Route::prefix('finance')->group(function () {
            Route::get('summary', [FinanceController::class, 'summary']);
            Route::get('export', [FinanceController::class, 'export']);
            Route::get('transactions', [FinanceController::class, 'index']);
            Route::post('transactions', [FinanceController::class, 'store'])->middleware('throttle:30,1');
            Route::get('my-submissions', [FinanceController::class, 'mine']);
            Route::post('transactions/{transaction}/approve', [FinanceController::class, 'approve']);
            Route::post('transactions/{transaction}/reject', [FinanceController::class, 'reject']);
            Route::post('transactions/{transaction}/reverse', [FinanceController::class, 'reverse']);
        });

        Route::middleware('role:admin')->prefix('admin')->group(function () {
            Route::get('dashboard', [AdminDashboardController::class, 'index']);
            Route::get('stats', [AdminDashboardController::class, 'stats']);
        });
    });
});
require __DIR__ . '/api_mobile.php';
