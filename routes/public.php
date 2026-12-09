<?php

use App\Http\Controllers\Web\Admin\OrderRequestController;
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

// Permintaan dari form website, khusus admin
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/permintaan', [OrderRequestController::class, 'index'])->name('requests.index');
    Route::get('/permintaan/{orderRequest}', [OrderRequestController::class, 'show'])->name('requests.show');
    Route::patch('/permintaan/{orderRequest}', [OrderRequestController::class, 'update'])->name('requests.update');
});
