@extends('layouts.public')
@use('App\Support\Site')
@section('band_class', 'bg-cobalt text-white')

@section('page_header')
@php
    $minPrice = $services->min('price_min');
    $wa = Site::whatsappUrl('Halo DesaininAja, saya ingin pesan desain.');
    $heroSubtitle = Site::text('hero_subtitle');
@endphp
<header class="pub-wrap flex flex-wrap items-center gap-6 pb-18 pt-12">
    <div class="flex min-w-[280px] flex-[1_1_440px] flex-col gap-7">
        <h1 class="anim-hero-1 font-display text-[clamp(48px,7vw,86px)] font-extrabold leading-[0.98] tracking-tight">{{ Site::text('hero_title') }}</h1>
        <p class="anim-hero-2 max-w-[460px] text-[19px] leading-relaxed text-white/90">
            {{ $heroSubtitle }}{{ $minPrice && ! str_contains($heroSubtitle, 'Rp') ? ', mulai ' . Site::rupiah($minPrice) . '.' : '' }}
        </p>
        <div class="anim-hero-3 flex flex-wrap gap-3">
            <a href="{{ route('public.order') }}" class="pub-btn bg-sun text-ink">{{ Site::text('hero_cta_text') }}</a>
            @if ($wa)
                <a href="{{ $wa }}" class="pub-btn border-2 border-white text-white" target="_blank" rel="noopener">Tanya lewat WhatsApp</a>
            @else
                <a href="{{ route('public.pricing') }}" class="pub-btn border-2 border-white text-white">Lihat daftar harga</a>
            @endif
        </div>
    </div>

    <div class="anim-hero-2 anim-float-soft relative h-[420px] min-w-[280px] flex-[1_1_320px] sm:h-[480px]">
        <img
            src="{{ asset('images/desaininaja-mascot.png') }}"
            alt="Maskot DesaininAja membawa tablet desain"
            class="h-full w-full object-contain drop-shadow-[0_18px_32px_rgba(5,10,50,0.25)]"
            fetchpriority="high"
        >
    </div>
</header>
@endsection

@section('content')
@php
    $cardThemes = [
        ['flex-[3_1_460px] bg-sun text-ink', 'text-ink'],
        ['flex-[2_1_300px] bg-mist text-ink', 'text-ink'],
        ['flex-[2_1_300px] bg-aqua text-ink', 'text-ink'],
        ['flex-[3_1_460px] bg-ink text-white', 'text-sun'],
    ];
    $stepBorders = ['border-cobalt', 'border-aqua', 'border-sun', 'border-coral'];
@endphp

<section class="pub-wrap py-8 sm:py-12">
    <a href="{{ route('public.order') }}" aria-label="Pesan desain dari banner promosi DesaininAja" class="block overflow-hidden rounded-[24px] shadow-[0_18px_40px_rgba(10,18,48,0.16)] transition-transform duration-300 hover:-translate-y-1 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-cobalt">
        <img
            src="{{ asset('images/desaininaja-promo-banner.jpeg') }}"
            alt="Banner promosi DesaininAja: jasa poster, feeds, CV, banner, dan atribut event mulai Rp25.000"
            class="h-auto w-full"
            loading="lazy"
            decoding="async"
        >
    </a>
</section>

<section id="layanan" class="pub-wrap flex flex-col gap-8 py-20">
    <div data-reveal class="flex flex-wrap items-end justify-between gap-4">
        <h2 class="font-display text-4xl font-extrabold tracking-tight sm:text-[48px]">{{ Site::text('home_services_title') }}</h2>
        <p class="text-sm text-ink/80 sm:text-base">{{ Site::text('home_services_note', null, ['{express}' => Site::rupiah($expressFee)]) }}</p>
    </div>

    <div class="flex flex-wrap gap-6">
        @forelse ($services as $i => $s)
            @php
                [$cardStyle, $priceColor] = $cardThemes[$i % count($cardThemes)];
            @endphp
            <article data-reveal="scale" data-reveal-delay="{{ ($i % 4) * 90 }}" class="pub-card-hover group flex min-h-[280px] flex-col gap-3 rounded-[24px] p-8 {{ $cardStyle }}">
                <h3 class="font-display text-[30px] font-extrabold leading-tight tracking-tight sm:text-[32px]">{{ $s->name }}</h3>
                <p class="leading-relaxed opacity-90">{{ $s->blurb }}</p>
                <div class="mt-auto font-display text-[26px] font-extrabold tabular-nums {{ $priceColor }}">{{ $s->price_label }}</div>
                <a href="{{ route('public.order', ['layanan' => $s->id]) }}" class="inline-flex w-fit items-center gap-1.5 font-semibold underline underline-offset-4">
                    <span>Pesan {{ \Illuminate\Support\Str::lower(\Illuminate\Support\Str::words($s->name, 2, '')) }}</span>
                    <span aria-hidden="true" class="inline-block transition-transform duration-200 group-hover:translate-x-1">&rarr;</span>
                </a>
            </article>
        @empty
            <div class="w-full rounded-[24px] bg-mist p-8 text-sm text-ink/80">Daftar layanan sedang diperbarui.</div>
        @endforelse
    </div>
</section>

<section id="cara" class="bg-mist">
    <div class="pub-wrap flex flex-col gap-9 py-18">
        <h2 data-reveal class="font-display text-4xl font-extrabold tracking-tight sm:text-[48px]">{{ Site::text('home_steps_title') }}</h2>
        <ol class="grid grid-cols-[repeat(auto-fit,minmax(220px,1fr))] gap-7">
            @foreach (Site::list('home_steps') as $idx => $step)
                <li data-reveal data-reveal-delay="{{ $idx * 100 }}" class="border-t-[6px] pt-[18px] transition-transform duration-300 hover:-translate-y-1 {{ $stepBorders[$idx % count($stepBorders)] }}">
                    <h3 class="font-display text-xl font-extrabold tracking-tight">{{ $step['title'] ?? '' }}</h3>
                    <p class="mt-2 leading-relaxed text-ink/85">{{ $step['text'] ?? '' }}</p>
                </li>
            @endforeach
        </ol>
    </div>
</section>

<section id="testi" class="pub-wrap flex flex-wrap gap-12 py-20">
    <div data-reveal="left" class="min-w-[220px] flex-[1_1_240px]">
        <div data-count-up class="font-display text-[112px] font-extrabold leading-none tracking-tight text-cobalt">{{ Site::text('home_rating_score') }}</div>
        <p class="mt-3 max-w-xs leading-relaxed text-ink/85">{{ Site::text('home_rating_caption') }}</p>
    </div>
    <div class="flex min-w-[280px] flex-[2_1_460px] flex-col gap-9">
        @forelse ($testimonials as $i => $t)
            <div data-reveal data-reveal-delay="{{ $i * 110 }}" class="rounded-2xl transition-transform duration-300 hover:translate-x-1.5">
                <p class="font-display text-[28px] font-extrabold leading-[1.2] tracking-tight sm:text-[34px]">“{{ $t->content }}”</p>
                <p class="mt-2 font-medium text-ink/80">{{ $t->client_name }}</p>
            </div>
        @empty
            <div>
                <p class="font-display text-[28px] font-extrabold leading-[1.2] tracking-tight sm:text-[34px]">Testimoni klien akan tampil di sini.</p>
            </div>
        @endforelse
    </div>
</section>
@endsection

@section('pre_footer')
@php
    $waCta = Site::whatsappUrl('Halo DesaininAja, saya ingin pesan desain.');
    $igCta = Site::instagramUrl();
@endphp
<section id="kontak" class="bg-coral text-ink">
    <div data-reveal class="pub-wrap flex flex-col gap-7 pb-12 pt-18">
        <h2 class="font-display text-[clamp(40px,6vw,72px)] font-extrabold leading-none tracking-tight">{{ Site::text('home_cta_title') }}</h2>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('public.order') }}" class="pub-btn bg-ink text-white">{{ Site::text('hero_cta_text') }}</a>
            @if ($waCta)
                <a href="{{ $waCta }}" class="pub-btn border-2 border-ink text-ink" target="_blank" rel="noopener">Chat WhatsApp</a>
            @endif
            @if ($igCta)
                <a href="{{ $igCta }}" class="pub-btn border-2 border-ink text-ink" target="_blank" rel="noopener">Instagram &#64;{{ ltrim(Site::setting('instagram'), '@') }}</a>
            @endif
        </div>
        <p class="mt-6 max-w-3xl text-sm leading-relaxed text-ink/90 sm:text-base">
            {{ Site::text('home_cta_description', null, ['{city}' => (string) Site::setting('city')]) }}
        </p>
    </div>
</section>
@endsection
