@extends('layouts.public')
@use('App\Support\Site')
@section('title', 'Layanan desain')
@section('description', 'Layanan DesaininAja: poster dan feeds promosi UMKM, CV ATS dan kreatif, paket desain event, banner dan baliho, serta layanan express.')
@section('band_class', 'bg-cobalt text-white')

@section('page_header')
<header class="pub-page-hero">
    <div class="pub-page-hero-content">
        <h1 class="pub-page-title">{{ Site::text('services_title') }}</h1>
        <p class="pub-page-subtitle">{{ Site::text('services_subtitle') }}</p>
    </div>
</header>
@endsection

@section('content')
<section class="pub-wrap py-10 sm:py-12">
    <div class="grid gap-4 md:grid-cols-2">
        @foreach ($services as $idx => $s)
            <article data-reveal data-reveal-delay="{{ ($idx % 4) * 70 }}" class="pub-panel flex flex-col items-start justify-between gap-5 p-5 transition-transform duration-300 hover:-translate-y-1 sm:p-6">
                <div class="max-w-xl">
                    <span class="inline-flex rounded-full bg-cobalt/8 px-3 py-1 text-[11px] font-bold text-cobalt">Layanan {{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}</span>
                    <h2 class="mt-3 font-display text-2xl font-extrabold leading-tight tracking-tight text-ink">{{ $s->name }}</h2>
                    <p class="mt-2 leading-relaxed text-ink/70">{{ $s->blurb }}</p>
                </div>
                <a href="{{ route('public.order', ['layanan' => $s->id]) }}" class="pub-btn bg-cobalt text-white">Pesan layanan</a>
            </article>
        @endforeach

        <article data-reveal class="pub-panel flex flex-col items-start justify-between gap-5 p-5 transition-transform duration-300 hover:-translate-y-1 sm:p-6">
            <div class="max-w-xl">
                <span class="inline-flex rounded-full bg-sun/30 px-3 py-1 text-[11px] font-bold text-ink">Pilihan tambahan</span>
                <h2 class="mt-3 font-display text-2xl font-extrabold leading-tight tracking-tight text-ink">Express</h2>
                <p class="mt-2 leading-relaxed text-ink/70">Untuk deadline mepet.</p>
            </div>
            <a href="{{ route('public.order') }}" class="pub-btn bg-cobalt text-white">Pesan express</a>
        </article>
    </div>

    <div data-reveal="scale" class="pub-panel mt-8 flex flex-col gap-3 p-6 text-ink sm:p-7">
        <h3 class="font-display text-2xl font-extrabold tracking-tight">Mau tahu perkiraan harga?</h3>
        <p class="leading-relaxed">Buka daftar harga untuk melihat rentang biaya setiap layanan dan biaya tambahan express.</p>
        <div>
            <a href="{{ route('public.pricing') }}" class="pub-btn bg-cobalt text-white">Lihat daftar harga</a>
        </div>
    </div>

    <div data-reveal="scale" class="mt-5 flex flex-col gap-3 rounded-[22px] border border-cobalt/15 bg-[#f3f6fb] p-6 text-ink sm:p-7">
        <h3 class="font-display text-2xl font-extrabold tracking-tight text-cobalt">{{ Site::text('services_notice_title') }}</h3>
        <p class="leading-relaxed text-ink/75">{{ Site::text('services_notice_body') }}</p>
    </div>
</section>
@endsection
