@extends('layouts.public')
@use('App\Support\Site')
@section('title', 'Daftar harga')
@section('description', 'Daftar harga jasa desain DesaininAja: poster, CV, paket event, banner, dan biaya express.')
@section('band_class', 'bg-sun text-ink')

@section('page_header')
<header class="pub-wrap py-12">
    <h1 class="anim-hero-1 font-display text-[clamp(44px,7vw,80px)] font-extrabold leading-none tracking-tight">{{ Site::text('pricing_title') }}</h1>
    <p class="anim-hero-2 mt-5 max-w-[560px] text-[19px] leading-relaxed text-ink/90">{{ Site::text('pricing_subtitle') }}</p>
</header>
@endsection

@section('content')
<section class="pub-wrap py-12">
    <div>
        @foreach ($services as $idx => $s)
            <div data-reveal data-reveal-delay="{{ ($idx % 5) * 70 }}" class="flex flex-wrap items-center justify-between gap-6 border-b-2 border-[#dfe4f5] py-7 transition-transform duration-300 hover:translate-x-1.5">
                <div class="max-w-xl">
                    <h2 class="font-display text-[28px] font-extrabold leading-tight tracking-tight">{{ $s->name }}</h2>
                    <p class="mt-1.5 leading-relaxed text-ink/80">{{ $s->blurb }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-6">
                    <div class="font-display text-[26px] font-extrabold tabular-nums">{{ $s->price_label }}</div>
                    <a href="{{ route('public.order', ['layanan' => $s->id]) }}" class="pub-btn bg-cobalt text-white">Pesan</a>
                </div>
            </div>
        @endforeach

        <div data-reveal class="flex flex-wrap items-center justify-between gap-6 border-b-2 border-[#dfe4f5] py-7 transition-transform duration-300 hover:translate-x-1.5">
            <div class="max-w-xl">
                <h2 class="font-display text-[28px] font-extrabold leading-tight tracking-tight">Express (deadline mepet)</h2>
                <p class="mt-1.5 leading-relaxed text-ink/80">Prioritas pengerjaan cepat.</p>
            </div>
            <div class="flex flex-wrap items-center gap-6">
                <div class="font-display text-[26px] font-extrabold tabular-nums">+{{ Site::rupiah($expressFee) }}</div>
                <a href="{{ route('public.order') }}" class="pub-btn bg-cobalt text-white">Pesan</a>
            </div>
        </div>
    </div>

    <div data-reveal="scale" class="pub-card-hover mt-10 flex flex-col gap-3 rounded-[24px] bg-sun p-7 text-ink">
        <h3 class="font-display text-2xl font-extrabold tracking-tight">{{ Site::text('pricing_terms_title') }}</h3>
        <ul class="space-y-1.5 leading-relaxed">
            @foreach (Site::lines('pricing_terms_items') as $line)
                <li>{{ $line }}</li>
            @endforeach
        </ul>
        <div class="pt-2">
            <a href="{{ route('public.order') }}" class="pub-btn bg-ink text-white">{{ Site::text('hero_cta_text') }}</a>
        </div>
    </div>
</section>
@endsection
