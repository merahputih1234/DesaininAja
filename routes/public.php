<?php

use App\Http\Controllers\Web\Admin\OrderRequestController;
use App\Http\Controllers\Web\Admin\PortfolioController;
use App\Http\Controllers\Web\Admin\ServiceController;
use App\Http\Controllers\Web\Admin\SiteContentController;
use App\Http\Controllers\Web\Admin\TestimonialController;
use App\Http\Controllers\Web\PublicController;
use Illuminate\Support\Facades\Route;

// Website publik (Tahap 4A)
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
});

// Pengelolaan konten website, khusus admin (Tahap 4A dan 4B)
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/permintaan', [OrderRequestController::class, 'index'])->name('requests.index');
    Route::get('/permintaan/{orderRequest}', [OrderRequestController::class, 'show'])->name('requests.show');
    Route::patch('/permintaan/{orderRequest}', [OrderRequestController::class, 'update'])->name('requests.update');

    Route::resource('layanan', ServiceController::class)->except('show')->parameters(['layanan' => 'service'])->names('services');
    Route::resource('portofolio', PortfolioController::class)->except('show')->parameters(['portofolio' => 'portfolioItem'])->names('portfolio');
    Route::resource('testimoni', TestimonialController::class)->except('show')->parameters(['testimoni' => 'testimonial'])->names('testimonials');

    Route::get('/konten', [SiteContentController::class, 'edit'])->name('content.edit');
    Route::put('/konten', [SiteContentController::class, 'update'])->name('content.update');
});

require __DIR__ . '/internal.php';
