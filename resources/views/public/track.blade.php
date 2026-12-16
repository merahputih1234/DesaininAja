@extends('layouts.public')
@section('title', 'Cek pesanan & bayar DP')
@section('band_class', 'bg-cobalt text-white')

@section('page_header')
<header class="pub-page-hero">
    <div class="pub-page-hero-content">
        <h1 class="pub-page-title">Cek pesanan &amp; bayar DP</h1>
        <p class="pub-page-subtitle">Pantau status konfirmasi harga dari admin dan bayar DP langsung lewat QRIS Dinamis sesuai nominal tagihan Anda.</p>
    </div>
</header>
@endsection

@section('content')
<section class="pub-wrap py-10 sm:py-12">
    <div class="anim-hero-2 pub-panel mx-auto max-w-xl p-5 sm:p-8">
        <form method="POST" action="{{ route('public.track.lookup') }}" class="space-y-5" novalidate>
            @csrf
            <div>
                <label for="kode" class="label">Nomor permintaan atau pesanan</label>
                <input id="kode" name="kode" value="{{ $prefillCode }}" required maxlength="40" placeholder="Contoh: WEB-2026-00001 atau DA-2026-0001" class="field uppercase">
                @error('kode')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="whatsapp" class="label">Nomor WhatsApp saat memesan</label>
                <input id="whatsapp" name="whatsapp" value="{{ old('whatsapp') }}" required inputmode="tel" placeholder="081234567890" class="field">
                <p class="mt-1 text-xs text-ink/60">Untuk menjaga privasi pesanan Anda, kami mencocokkan nomor WhatsApp pemesan.</p>
                @error('whatsapp')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
            </div>
            <button class="pub-btn w-full bg-sun text-ink">Cek status &amp; tagihan</button>
        </form>
    </div>
</section>
@endsection
