@extends('layouts.public')
@use('App\Support\Site')
@section('title', 'Layanan desain')
@section('description', 'Layanan DesaininAja: poster dan feeds promosi UMKM, CV ATS dan kreatif, paket desain event, banner dan baliho, serta layanan express.')
@section('band_class', 'bg-sun text-ink')

@section('page_header')
<header class="pub-wrap py-12">
    <h1 class="anim-hero-1 font-display text-[clamp(44px,7vw,80px)] font-extrabold leading-none tracking-tight">{{ Site::text('services_title') }}</h1>
    <p class="anim-hero-2 mt-5 max-w-[560px] text-[19px] leading-relaxed text-ink/90">{{ Site::text('services_subtitle') }}</p>
</header>
@endsection

@section('content')
<section class="pub-wrap py-12">
    <div>
        @foreach ($services as $idx => $s)
            <article data-reveal data-reveal-delay="{{ ($idx % 5) * 70 }}" class="flex flex-wrap items-center justify-between gap-6 border-b-2 border-[#dfe4f5] py-7 transition-transform duration-300 hover:translate-x-1.5">
                <div class="max-w-xl">
                    <h2 class="font-display text-[28px] font-extrabold leading-tight tracking-tight">{{ $s->name }}</h2>
                    <p class="mt-1.5 leading-relaxed text-ink/80">{{ $s->blurb }}</p>
                </div>
                <a href="{{ route('public.order', ['layanan' => $s->id]) }}" class="pub-btn bg-cobalt text-white">Pesan layanan</a>
            </article>
        @endforeach

        <article data-reveal class="flex flex-wrap items-center justify-between gap-6 border-b-2 border-[#dfe4f5] py-7 transition-transform duration-300 hover:translate-x-1.5">
            <div class="max-w-xl">
                <h2 class="font-display text-[28px] font-extrabold leading-tight tracking-tight">Express</h2>
                <p class="mt-1.5 leading-relaxed text-ink/80">Untuk deadline mepet.</p>
            </div>
            <a href="{{ route('public.order') }}" class="pub-btn bg-cobalt text-white">Pesan express</a>
        </article>
    </div>

    <div data-reveal="scale" class="pub-card-hover mt-10 flex flex-col gap-3 rounded-[24px] bg-mist p-7 text-ink">
        <h3 class="font-display text-2xl font-extrabold tracking-tight">Mau tahu perkiraan harga?</h3>
        <p class="leading-relaxed">Buka daftar harga untuk melihat rentang biaya setiap layanan dan biaya tambahan express.</p>
        <div>
            <a href="{{ route('public.pricing') }}" class="pub-btn bg-ink text-white">Lihat daftar harga</a>
        </div>
    </div>

    <div data-reveal="scale" class="pub-card-hover mt-10 flex flex-col gap-3 rounded-[24px] bg-sun p-7 text-ink">
        <h3 class="font-display text-2xl font-extrabold tracking-tight">{{ Site::text('services_notice_title') }}</h3>
        <p class="leading-relaxed">{{ Site::text('services_notice_body') }}</p>
    </div>
</section>
@endsection
