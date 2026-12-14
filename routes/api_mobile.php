<?php

use App\Http\Controllers\Api\V1\AdminNotificationController;
use App\Http\Controllers\Api\V1\AdminOrderController;
use App\Http\Controllers\Api\V1\CustomerController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\ExpenseController;
use App\Http\Controllers\Api\V1\OrderFlowController;
use App\Http\Controllers\Api\V1\OrderRequestController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\PortfolioController;
use App\Http\Controllers\Api\V1\QrisSettingsController;
use App\Http\Controllers\Api\V1\ServiceController;
use App\Http\Controllers\Api\V1\SiteContentController;
use App\Http\Controllers\Api\V1\StaffAccountController;
use App\Http\Controllers\Api\V1\TestimonialController;
use Illuminate\Support\Facades\Route;

// Endpoint tambahan untuk aplikasi Android (Tahap 6A). Dimuat dari routes/api.php, jadi berawalan /api.
Route::prefix('v1')->middleware(['auth:sanctum', 'throttle:120,1'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'show']);
    Route::get('lookups', [DashboardController::class, 'lookups']);

    Route::get('orders/{order}/workflow', [OrderFlowController::class, 'workflow'])->whereNumber('order');
    Route::post('orders/{order}/status', [OrderFlowController::class, 'transition'])->whereNumber('order');
    Route::post('orders/{order}/files', [OrderFlowController::class, 'upload'])->whereNumber('order');
    Route::delete('orders/{order}/files/{file}', [OrderFlowController::class, 'destroyFile'])->whereNumber(['order', 'file']);
    Route::get('orders/{order}/files/{file}', [OrderFlowController::class, 'download'])->whereNumber(['order', 'file']);

    Route::post('orders/{order}/payments', [PaymentController::class, 'store'])->whereNumber('order');
    Route::post('payments/{payment}/reverse', [PaymentController::class, 'reverse'])->whereNumber('payment');
    Route::get('payments/{payment}/proof', [PaymentController::class, 'proof'])->whereNumber('payment');
    Route::post('payment-confirmations/{confirmation}/approve', [PaymentController::class, 'approveConfirmation'])->whereNumber('confirmation');
    Route::post('payment-confirmations/{confirmation}/reject', [PaymentController::class, 'rejectConfirmation'])->whereNumber('confirmation');
    Route::get('payment-confirmations/{confirmation}/proof', [PaymentController::class, 'confirmationProof'])->whereNumber('confirmation');

    Route::post('finance/expenses', [ExpenseController::class, 'store']);
    Route::get('finance/transactions/{transaction}/proof', [ExpenseController::class, 'proof'])->whereNumber('transaction');

    // Pelanggan (GET: admin & bendahara; POST/PUT: admin via controller guard)
    Route::get('customers', [CustomerController::class, 'index']);
    Route::post('customers', [CustomerController::class, 'store']);
    Route::put('customers/{customer}', [CustomerController::class, 'update'])->whereNumber('customer');

    // Modul Admin Web (khusus admin)
    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::get('orders/lookups', [AdminOrderController::class, 'lookups']);
        Route::get('orders/{order}/edit-data', [AdminOrderController::class, 'editData'])->whereNumber('order');
        Route::post('orders', [AdminOrderController::class, 'store']);
        Route::put('orders/{order}', [AdminOrderController::class, 'update'])->whereNumber('order');
        Route::delete('orders/{order}', [AdminOrderController::class, 'destroy'])->whereNumber('order');
        Route::post('orders/clear-history', [AdminOrderController::class, 'clearHistory']);

        Route::get('accounts', [StaffAccountController::class, 'index']);
        Route::post('accounts', [StaffAccountController::class, 'store']);
        Route::put('accounts/{user}', [StaffAccountController::class, 'update'])->whereNumber('user');

        Route::get('qris', [QrisSettingsController::class, 'show']);
        Route::put('qris', [QrisSettingsController::class, 'update']);
        Route::post('qris/preview', [QrisSettingsController::class, 'preview'])->middleware('throttle:20,1');

        Route::get('requests', [OrderRequestController::class, 'index']);
        Route::get('requests/{orderRequest}', [OrderRequestController::class, 'show'])->whereNumber('orderRequest');
        Route::patch('requests/{orderRequest}', [OrderRequestController::class, 'update'])->whereNumber('orderRequest');
        Route::post('requests/{orderRequest}/ai-draft', [OrderRequestController::class, 'aiDraft'])
            ->middleware('throttle:20,1')
            ->whereNumber('orderRequest');

        Route::get('services', [ServiceController::class, 'index']);
        Route::post('services', [ServiceController::class, 'store']);
        Route::put('services/{service}', [ServiceController::class, 'update'])->whereNumber('service');
        Route::delete('services/{service}', [ServiceController::class, 'destroy'])->whereNumber('service');

        Route::get('portfolio', [PortfolioController::class, 'index']);
        Route::post('portfolio', [PortfolioController::class, 'store']);
        Route::match(['put', 'post'], 'portfolio/{portfolioItem}', [PortfolioController::class, 'update'])->whereNumber('portfolioItem');
        Route::delete('portfolio/{portfolioItem}', [PortfolioController::class, 'destroy'])->whereNumber('portfolioItem');

        Route::get('testimonials', [TestimonialController::class, 'index']);
        Route::post('testimonials', [TestimonialController::class, 'store']);
        Route::put('testimonials/{testimonial}', [TestimonialController::class, 'update'])->whereNumber('testimonial');
        Route::delete('testimonials/{testimonial}', [TestimonialController::class, 'destroy'])->whereNumber('testimonial');

        Route::get('content', [SiteContentController::class, 'show']);
        Route::put('content', [SiteContentController::class, 'update']);

        Route::get('notifications', [AdminNotificationController::class, 'index']);
        Route::post('notifications/{notification}/read', [AdminNotificationController::class, 'read'])->whereNumber('notification');
        Route::post('notifications/read-all', [AdminNotificationController::class, 'readAll']);
    });
});
