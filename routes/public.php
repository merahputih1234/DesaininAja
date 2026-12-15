<?php

use App\Http\Controllers\Web\Admin\NotificationController;
use App\Http\Controllers\Web\Admin\OrderRequestController;
use App\Http\Controllers\Web\Admin\PortfolioController;
use App\Http\Controllers\Web\Admin\QrisController;
use App\Http\Controllers\Web\Admin\SecretaryApprovalController;
use App\Http\Controllers\Web\Admin\ServiceController;
use App\Http\Controllers\Web\Admin\SiteContentController;
use App\Http\Controllers\Web\Admin\StaffAccountController;
use App\Http\Controllers\Web\Admin\TestimonialController;
use App\Http\Controllers\Web\PublicController;
use Illuminate\Support\Facades\Route;

// Website publik (Tahap 4A) + Cek pesanan & bayar DP QRIS dinamis
Route::controller(PublicController::class)->name('public.')->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/tentang', 'about')->name('about');
    Route::get('/layanan', 'services')->name('services');
    Route::get('/harga', 'pricing')->name('pricing');
    Route::get('/portofolio', 'portfolio')->name('portfolio');
    Route::get('/testimoni', 'testimonialsPage')->name('testimonials');
    Route::get('/cara-pemesanan', 'howToOrder')->name('how');
    Route::get('/kontak', 'contact')->name('contact');
    Route::get('/pesan', 'orderForm')->name('order');
    Route::post('/pesan', 'storeOrder')->middleware('throttle:5,1')->name('order.store');
    Route::get('/pesan/terkirim', 'orderSuccess')->name('order.success');

    Route::get('/cek-pesanan', 'trackOrderForm')->name('track');
    Route::post('/cek-pesanan', 'trackOrderLookup')->middleware('throttle:20,1')->name('track.lookup');
    Route::get('/cek-pesanan/detail', 'trackOrderShow')->name('track.show');
    Route::get('/bayar/{token}', 'orderByToken')->where('token', '[A-Za-z0-9]{16,64}')->name('order.token');
    Route::post('/bayar/{token}/konfirmasi', 'submitPaymentConfirmation')->where('token', '[A-Za-z0-9]{16,64}')->middleware('throttle:10,1')->name('order.confirm');
});

// Pengelolaan konten website, khusus admin (Tahap 4A dan 4B)
Route::middleware(['auth', 'role:admin,sekretaris', 'secretary.approval'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/permintaan', [OrderRequestController::class, 'index'])->name('requests.index');
    Route::get('/permintaan/{orderRequest}', [OrderRequestController::class, 'show'])->name('requests.show');
    Route::patch('/permintaan/{orderRequest}', [OrderRequestController::class, 'update'])->name('requests.update');
    Route::delete('/permintaan/{orderRequest}', [OrderRequestController::class, 'destroy'])->name('requests.destroy');
    Route::post('/permintaan/{orderRequest}/ai-draft', [OrderRequestController::class, 'aiDraft'])->middleware('throttle:20,1')->name('requests.ai-draft');

    Route::resource('layanan', ServiceController::class)->except('show')->parameters(['layanan' => 'service'])->names('services');
    Route::resource('portofolio', PortfolioController::class)->except('show')->parameters(['portofolio' => 'portfolioItem'])->names('portfolio');
    Route::resource('testimoni', TestimonialController::class)->except('show')->parameters(['testimoni' => 'testimonial'])->names('testimonials');

    Route::get('/konten', [SiteContentController::class, 'edit'])->name('content.edit');
    Route::put('/konten', [SiteContentController::class, 'update'])->name('content.update');
    Route::post('/konten/reset', [SiteContentController::class, 'resetTexts'])->name('content.reset');

    Route::get('/qris', [QrisController::class, 'edit'])->name('qris.edit');
    Route::put('/qris', [QrisController::class, 'update'])->name('qris.update');
    Route::post('/qris/simulasi', [QrisController::class, 'preview'])->name('qris.preview');

    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifikasi/feed', [NotificationController::class, 'feed'])->name('notifications.feed');
    Route::post('/notifikasi/{notification}/baca', [NotificationController::class, 'read'])->whereNumber('notification')->name('notifications.read');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.read-all');

    Route::get('/akun', [StaffAccountController::class, 'index'])->name('accounts.index');
    Route::get('/akun/baru', [StaffAccountController::class, 'create'])->name('accounts.create');
    Route::post('/akun', [StaffAccountController::class, 'store'])->name('accounts.store');
    Route::get('/akun/{user}/ubah', [StaffAccountController::class, 'edit'])->whereNumber('user')->name('accounts.edit');
    Route::put('/akun/{user}', [StaffAccountController::class, 'update'])->whereNumber('user')->name('accounts.update');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin/persetujuan')->name('admin.approvals.')->group(function () {
    Route::get('/', [SecretaryApprovalController::class, 'index'])->name('index');
    Route::get('/{approval}', [SecretaryApprovalController::class, 'show'])->whereNumber('approval')->name('show');
    Route::post('/{approval}/setujui', [SecretaryApprovalController::class, 'approve'])->whereNumber('approval')->name('approve');
    Route::post('/{approval}/tolak', [SecretaryApprovalController::class, 'reject'])->whereNumber('approval')->name('reject');
});

require __DIR__.'/internal.php';
