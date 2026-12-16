@extends('layouts.public')
@use('App\Support\Site')
@section('title', 'Kontak')
@section('band_class', 'bg-cobalt text-white')

@section('page_header')
<header class="pub-page-hero">
    <div class="pub-page-hero-content">
        <h1 class="pub-page-title">{{ Site::text('contact_title') }}</h1>
        <p class="pub-page-subtitle">{{ Site::text('contact_subtitle') }}</p>
    </div>
</header>
@endsection

@section('content')
<section class="pub-wrap py-10 sm:py-12">
    <div class="grid grid-cols-[repeat(auto-fit,minmax(280px,1fr))] gap-6">
        <div data-reveal="scale" data-reveal-delay="0" class="pub-panel pub-card-hover flex min-h-[240px] flex-col gap-3 p-6 sm:p-7">
            <span class="flex size-11 items-center justify-center rounded-full bg-emerald-50 text-lg font-extrabold text-emerald-700" aria-hidden="true">W</span>
            <h2 class="font-display text-2xl font-extrabold tracking-tight text-ink">WhatsApp</h2>
            <p class="text-ink/70">Tanya harga dan jadwal.</p>
            @if ($wa = Site::whatsappUrl('Halo DesaininAja'))
                <a href="{{ $wa }}" class="mt-auto w-fit font-semibold text-cobalt underline underline-offset-4" target="_blank" rel="noopener">Chat sekarang</a>
            @else
                <span class="mt-auto text-sm text-ink/70">Gunakan form pemesanan, kami yang menghubungi Anda.</span>
            @endif
        </div>

        <div data-reveal="scale" data-reveal-delay="90" class="pub-panel pub-card-hover flex min-h-[240px] flex-col gap-3 p-6 sm:p-7">
            <span class="flex size-11 items-center justify-center rounded-full bg-rose-50 text-xs font-extrabold text-rose-500" aria-hidden="true">IG</span>
            <h2 class="font-display text-2xl font-extrabold tracking-tight text-ink">Instagram</h2>
            @if ($ig = Site::instagramUrl())
                <p class="text-ink/70">&#64;{{ ltrim(Site::setting('instagram'), '@') }}</p>
                <a href="{{ $ig }}" class="mt-auto w-fit font-semibold text-cobalt underline underline-offset-4" target="_blank" rel="noopener">Buka Instagram</a>
            @else
                <p class="text-ink/70">Akun Instagram belum diatur.</p>
            @endif
        </div>

        <div data-reveal="scale" data-reveal-delay="180" class="pub-panel pub-card-hover flex min-h-[240px] flex-col gap-3 p-6 sm:p-7">
            <span class="flex size-11 items-center justify-center rounded-full bg-cobalt/10 text-[10px] font-extrabold text-cobalt" aria-hidden="true">LOK</span>
            <h2 class="font-display text-2xl font-extrabold tracking-tight text-ink">Lokasi</h2>
            <p class="text-ink/70">{{ Site::setting('city') }}. Melayani pesanan online.</p>
            @if (Site::setting('email'))
                <a href="mailto:{{ Site::setting('email') }}" class="w-fit text-sm font-semibold text-cobalt underline underline-offset-4">{{ Site::setting('email') }}</a>
            @endif
            <a href="{{ route('public.order') }}" class="mt-auto w-fit font-semibold text-cobalt underline underline-offset-4">Isi form pemesanan</a>
        </div>
    </div>
</section>
@endsection
