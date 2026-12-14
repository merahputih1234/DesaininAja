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

    <div aria-label="Ilustrasi contoh poster, CV, dan ID card" role="img" data-hero-collage class="anim-hero-2 relative h-[460px] min-w-[280px] flex-[1_1_320px] text-ink">
        <div data-depth="10" class="anim-float-card-1 absolute left-[2%] top-[50px] flex h-[340px] w-[56%] -rotate-[7deg] flex-col gap-2.5 rounded-xl bg-sun p-[18px] shadow-[0_18px_40px_rgba(5,10,50,0.35)]">
            <div class="font-display text-[44px] font-extrabold leading-[0.92] tracking-tight sm:text-[54px]">{{ Site::text('hero_card_1_title') }}</div>
            <div class="mt-auto size-[110px] self-end rounded-full bg-coral transition-transform duration-500 sm:size-[120px]"></div>
        </div>
        <div data-depth="-14" class="anim-float-card-2 absolute right-[2%] top-[10px] flex h-[270px] w-[46%] rotate-[6deg] flex-col gap-2.5 rounded-xl bg-white p-[18px] shadow-[0_18px_40px_rgba(5,10,50,0.35)]">
            <div class="size-[52px] rounded-full bg-cobalt"></div>
            <div class="font-display text-[22px] font-extrabold tracking-tight">{{ Site::text('hero_card_2_title') }}</div>
            <div class="h-[7px] rounded bg-[#c9d0e4]"></div>
            <div class="h-[7px] w-4/5 rounded bg-[#c9d0e4]"></div>
            <div class="h-[7px] w-[90%] rounded bg-[#c9d0e4]"></div>
            <div class="h-[7px] w-3/5 rounded bg-[#c9d0e4]"></div>
        </div>
        <div data-depth="18" class="anim-float-card-3 absolute bottom-0 right-[12%] flex h-[210px] w-[44%] -rotate-[3deg] flex-col items-center gap-2.5 rounded-xl bg-aqua p-[18px] text-center shadow-[0_18px_40px_rgba(5,10,50,0.35)]">
            <div class="h-2 w-[50px] rounded bg-ink"></div>
            <div class="font-display text-[36px] font-extrabold leading-none tracking-tight sm:text-[44px]">{{ Site::text('hero_card_3_title') }}</div>
            <div class="font-display text-lg font-semibold tracking-tight">{{ Site::text('hero_card_3_subtitle') }}</div>
        </div>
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
