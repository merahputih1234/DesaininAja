@extends('layouts.public')
@use('App\Support\Site')
@section('title', 'Daftar harga')
@section('description', 'Daftar harga jasa desain DesaininAja: poster, CV, paket event, banner, dan biaya express.')
@section('band_class', 'bg-cobalt text-white')

@section('page_header')
<header class="pub-page-hero">
    <div class="pub-page-hero-content">
        <h1 class="pub-page-title">{{ Site::text('pricing_title') }}</h1>
        <p class="pub-page-subtitle">{{ Site::text('pricing_subtitle') }}</p>
    </div>
</header>
@endsection

@section('content')
<section class="pub-wrap py-10 sm:py-12">
    <div class="grid gap-4 md:grid-cols-2">
        @foreach ($services as $idx => $s)
            <div data-reveal data-reveal-delay="{{ ($idx % 4) * 70 }}" class="pub-panel flex flex-col justify-between gap-5 p-5 transition-transform duration-300 hover:-translate-y-1 sm:p-6">
                <div class="max-w-xl">
                    <span class="inline-flex rounded-full bg-cobalt/8 px-3 py-1 text-[11px] font-bold text-cobalt">Layanan {{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}</span>
                    <h2 class="mt-3 font-display text-2xl font-extrabold leading-tight tracking-tight text-ink">{{ $s->name }}</h2>
                    <p class="mt-2 leading-relaxed text-ink/70">{{ $s->blurb }}</p>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-4 border-t border-[#edf0f6] pt-4">
                    <div class="font-display text-xl font-extrabold tabular-nums text-cobalt">{{ $s->price_label }}</div>
                    <a href="{{ route('public.order', ['layanan' => $s->id]) }}" class="pub-btn bg-cobalt px-5 text-white">Pesan</a>
                </div>
            </div>
        @endforeach

        <div data-reveal class="pub-panel flex flex-col justify-between gap-5 p-5 transition-transform duration-300 hover:-translate-y-1 sm:p-6">
            <div class="max-w-xl">
                <span class="inline-flex rounded-full bg-sun/30 px-3 py-1 text-[11px] font-bold text-ink">Pilihan tambahan</span>
                <h2 class="mt-3 font-display text-2xl font-extrabold leading-tight tracking-tight text-ink">Express (deadline mepet)</h2>
                <p class="mt-2 leading-relaxed text-ink/70">Prioritas pengerjaan cepat.</p>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-4 border-t border-[#edf0f6] pt-4">
                <div class="font-display text-xl font-extrabold tabular-nums text-cobalt">+{{ Site::rupiah($expressFee) }}</div>
                <a href="{{ route('public.order') }}" class="pub-btn bg-cobalt px-5 text-white">Pesan</a>
            </div>
        </div>
    </div>

    <div data-reveal="scale" class="mt-8 rounded-[22px] border border-cobalt/15 bg-[#f3f6fb] p-6 text-ink sm:p-7">
        <h3 class="font-display text-2xl font-extrabold tracking-tight text-cobalt">{{ Site::text('pricing_terms_title') }}</h3>
        <ul class="mt-3 space-y-1.5 leading-relaxed text-ink/75">
            @foreach (Site::lines('pricing_terms_items') as $line)
                <li>{{ $line }}</li>
            @endforeach
        </ul>
        <div class="mt-5">
            <a href="{{ route('public.order') }}" class="pub-btn bg-cobalt text-white">{{ Site::text('hero_cta_text') }}</a>
        </div>
    </div>
</section>
@endsection
