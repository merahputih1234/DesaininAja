@extends('layouts.public')
@use('App\Support\Site')
@section('title', 'Kontak')
@section('band_class', 'bg-sun text-ink')

@section('page_header')
<header class="pub-wrap py-12">
    <h1 class="anim-hero-1 font-display text-[clamp(44px,7vw,80px)] font-extrabold leading-none tracking-tight">{{ Site::text('contact_title') }}</h1>
    <p class="anim-hero-2 mt-5 max-w-[560px] text-[19px] leading-relaxed text-ink/90">{{ Site::text('contact_subtitle') }}</p>
</header>
@endsection

@section('content')
<section class="pub-wrap py-12">
    <div class="grid grid-cols-[repeat(auto-fit,minmax(280px,1fr))] gap-6">
        <div data-reveal="scale" data-reveal-delay="0" class="pub-card-hover flex min-h-[240px] flex-col gap-3 rounded-[24px] bg-ink p-7 text-white">
            <h2 class="font-display text-3xl font-extrabold tracking-tight">WhatsApp</h2>
            <p class="text-white/85">Tanya harga dan jadwal.</p>
            @if ($wa = Site::whatsappUrl('Halo DesaininAja'))
                <a href="{{ $wa }}" class="mt-auto w-fit font-semibold text-sun underline underline-offset-4" target="_blank" rel="noopener">Chat sekarang</a>
            @else
                <span class="mt-auto text-sm text-white/80">Gunakan form pemesanan, kami yang menghubungi Anda.</span>
            @endif
        </div>

        <div data-reveal="scale" data-reveal-delay="90" class="pub-card-hover flex min-h-[240px] flex-col gap-3 rounded-[24px] bg-aqua p-7 text-ink">
            <h2 class="font-display text-3xl font-extrabold tracking-tight">Instagram</h2>
            @if ($ig = Site::instagramUrl())
                <p>&#64;{{ ltrim(Site::setting('instagram'), '@') }}</p>
                <a href="{{ $ig }}" class="mt-auto w-fit font-semibold underline underline-offset-4" target="_blank" rel="noopener">Buka Instagram</a>
            @else
                <p>Akun Instagram belum diatur.</p>
            @endif
        </div>

        <div data-reveal="scale" data-reveal-delay="180" class="pub-card-hover flex min-h-[240px] flex-col gap-3 rounded-[24px] bg-mist p-7 text-ink">
            <h2 class="font-display text-3xl font-extrabold tracking-tight">Lokasi</h2>
            <p>{{ Site::setting('city') }}. Melayani pesanan online.</p>
            @if (Site::setting('email'))
                <a href="mailto:{{ Site::setting('email') }}" class="w-fit text-sm font-semibold text-cobalt underline underline-offset-4">{{ Site::setting('email') }}</a>
            @endif
            <a href="{{ route('public.order') }}" class="mt-auto w-fit font-semibold underline underline-offset-4">Isi form pemesanan</a>
        </div>
    </div>
</section>
@endsection
