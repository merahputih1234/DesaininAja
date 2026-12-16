@extends('layouts.public')
@use('App\Support\Site')
@section('band_class', 'bg-cobalt text-white')

@section('page_header')
@php
    $minPrice = $services->min('price_min');
    $heroSubtitle = Site::text('hero_subtitle');
    $heroTitle = Site::text('hero_title');
    $heroTitleParts = [];
    preg_match('/^(.*?)(nggak kelihatan pasaran)(.*)$/iu', $heroTitle, $heroTitleParts);
@endphp
<header class="relative isolate overflow-hidden bg-gradient-to-br from-[#1d4ed8] via-[#2452d2] to-[#1e3a8a] text-white">
    <div aria-hidden="true" class="pointer-events-none absolute -right-36 -top-32 size-[440px] rounded-full bg-aqua/15 blur-3xl"></div>
    <div aria-hidden="true" class="pointer-events-none absolute -bottom-48 left-1/4 size-[420px] rounded-full bg-cobalt/45 blur-3xl"></div>

    <div class="pub-wrap relative grid items-center gap-7 py-9 sm:gap-10 sm:py-12 lg:min-h-[440px] lg:grid-cols-[1.05fr_.95fr] lg:gap-4 lg:py-10">
        <div class="flex min-w-0 flex-col gap-4 sm:gap-5">
            <span class="anim-hero-1 inline-flex w-fit items-center gap-2 rounded-full border border-white/25 bg-white/10 px-3.5 py-1.5 text-[11px] font-bold text-white/95 backdrop-blur sm:text-xs">
                <span class="text-sun" aria-hidden="true">&#10022;</span>
                Jasa desain grafis {{ Site::setting('city') }} untuk UMKM, mahasiswa & acara
            </span>
            <h1 class="anim-hero-1 max-w-[620px] font-display text-[clamp(36px,4.4vw,58px)] font-extrabold leading-[1.02] tracking-tight">
                @if (isset($heroTitleParts[2]))
                    <span class="block">{{ mb_convert_case(trim($heroTitleParts[1]), MB_CASE_TITLE, 'UTF-8') }}</span>
                    <span class="block text-sun">{{ mb_convert_case($heroTitleParts[2], MB_CASE_TITLE, 'UTF-8') }}{{ preg_replace('/\.$/u', '!', $heroTitleParts[3]) }}</span>
                @else
                    {{ $heroTitle }}
                @endif
            </h1>
            <p class="anim-hero-2 max-w-[540px] text-sm leading-relaxed text-white/90 sm:text-base">
                {{ $heroSubtitle }}{{ $minPrice && ! str_contains($heroSubtitle, 'Rp') ? ', mulai ' . Site::rupiah($minPrice) . '.' : '' }}
            </p>
            <div class="anim-hero-3 flex w-full flex-col gap-2.5 min-[420px]:flex-row sm:w-auto">
                <a href="{{ route('public.order') }}" class="pub-btn w-full rounded-xl bg-sun text-ink shadow-[0_12px_28px_rgba(10,18,48,0.2)] sm:w-auto">{{ Site::text('hero_cta_text') }} <span aria-hidden="true" class="ml-2">&rarr;</span></a>
                <a href="{{ route('public.pricing') }}" class="pub-btn w-full rounded-xl border border-white/55 bg-white/10 text-white backdrop-blur hover:bg-white/20 sm:w-auto">Lihat daftar harga <span aria-hidden="true" class="ml-1">&rsaquo;</span></a>
            </div>
            <div class="anim-hero-3 flex flex-wrap gap-2 text-[11px] font-semibold text-white/95 sm:text-xs">
                <span class="rounded-full border border-sun/45 bg-sun/15 px-3 py-1.5 text-sun">Express +{{ Site::rupiah($expressFee) }}</span>
                <span class="rounded-full border border-white/25 bg-white/10 px-3 py-1.5">Maks. 3 revisi mayor</span>
                <span class="rounded-full border border-white/25 bg-white/10 px-3 py-1.5">Harga final disepakati</span>
            </div>
        </div>

        <div class="anim-hero-2 relative mx-auto flex aspect-[1.38] w-full max-w-[560px] items-center justify-center sm:aspect-[1.49]">
            <img
                src="{{ asset('images/hero-poster-splash.png') }}"
                alt="Maskot DesaininAja dikelilingi contoh poster kedai, CV, poster acara, dan banner toko"
                class="h-full w-full object-contain"
                fetchpriority="high"
            >
        </div>
    </div>
</header>
@endsection

@section('content')
@php
    $previewThemes = [
        'from-[#fff6d2] to-[#e8f1ff]',
        'from-[#e7f2ff] to-[#e5faf7]',
        'from-[#ffede6] to-[#f1eaff]',
        'from-[#e7f8f5] to-[#fff4d8]',
    ];
@endphp

<section id="layanan" class="pub-wrap flex flex-col gap-6 py-10 sm:gap-8 sm:py-12 lg:max-w-[1136px] lg:py-14">
    <div data-reveal class="flex flex-col items-start justify-between gap-2 sm:flex-row sm:flex-wrap sm:items-end sm:gap-4">
        <div>
            <span class="text-xs font-bold uppercase tracking-[0.16em] text-cobalt">Layanan Desain</span>
            <h2 class="mt-1 font-display text-3xl font-extrabold tracking-tight sm:text-[42px]">{{ Site::text('home_services_title') }}</h2>
        </div>
        <p class="max-w-xl text-sm leading-relaxed text-ink/70 sm:text-base">{{ Site::text('home_services_note', null, ['{express}' => Site::rupiah($expressFee)]) }}</p>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 sm:gap-5 lg:grid-cols-4">
        @forelse ($services as $i => $s)
            @php
                $previewTheme = $previewThemes[$i % count($previewThemes)];
            @endphp
            <article data-reveal="scale" data-reveal-delay="{{ ($i % 4) * 90 }}" class="pub-card-hover group flex min-h-[330px] flex-col gap-4 rounded-[22px] border border-[#e4e9f2] bg-white p-4 shadow-[0_8px_24px_rgba(15,23,42,0.045)] sm:p-5">
                <div @class([
                    'relative flex h-32 items-center justify-center overflow-hidden rounded-[16px] bg-gradient-to-br',
                    $previewTheme,
                ]) aria-hidden="true">
                    <span class="absolute -left-4 -top-7 size-24 rounded-full bg-white/60 blur-xl"></span>
                    <div class="relative flex h-[88px] w-[70px] rotate-[-6deg] flex-col gap-2 rounded-[10px] border border-white bg-white p-2.5 shadow-[0_8px_18px_rgba(15,23,42,0.14)] transition-transform duration-300 group-hover:rotate-[-2deg] group-hover:scale-105">
                        <span class="h-2 w-9 rounded-full bg-cobalt/80"></span>
                        <span class="h-1.5 w-11 rounded-full bg-ink/10"></span>
                        <span class="h-1.5 w-8 rounded-full bg-ink/10"></span>
                        <span class="mt-auto flex h-7 items-center justify-center rounded-md bg-sun/80 text-[9px] font-extrabold text-ink">DESAIN</span>
                    </div>
                    <span class="absolute bottom-3 right-3 rounded-full bg-white/80 px-2.5 py-1 text-[10px] font-bold text-cobalt shadow-sm">Kreatif & siap pakai</span>
                </div>
                <span class="w-fit rounded-full bg-cobalt/8 px-3 py-1 text-[11px] font-bold text-cobalt">Layanan {{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}</span>
                <h3 class="font-display text-xl font-extrabold leading-tight tracking-tight text-ink sm:text-[22px]">{{ $s->name }}</h3>
                <p class="text-sm leading-relaxed text-ink/70">{{ $s->blurb }}</p>
                <div class="mt-auto flex flex-wrap items-center justify-between gap-3 border-t border-[#edf0f6] pt-4">
                    <div class="font-display text-lg font-extrabold tabular-nums text-cobalt">{{ $s->price_label }}</div>
                    <a href="{{ route('public.order', ['layanan' => $s->id]) }}" class="inline-flex min-h-10 items-center gap-1.5 rounded-xl bg-cobalt px-3.5 text-xs font-bold text-white transition hover:bg-[#1e3a8a]">
                        <span>Pesan</span>
                        <span aria-hidden="true" class="inline-block transition-transform duration-200 group-hover:translate-x-1">&rarr;</span>
                    </a>
            </article>
        @empty
            <div class="w-full rounded-[24px] border border-[#e4e9f2] bg-mist p-8 text-sm text-ink/80">Daftar layanan sedang diperbarui.</div>
        @endforelse
    </div>
</section>

<section id="cara" class="bg-[#f5f7fb]">
    <div class="pub-wrap flex flex-col gap-7 py-12 sm:gap-9 sm:py-16">
        <div data-reveal>
            <span class="text-xs font-bold uppercase tracking-[0.16em] text-cobalt">Cara Pesan</span>
            <h2 class="mt-1 font-display text-3xl font-extrabold tracking-tight sm:text-[42px]">{{ Site::text('home_steps_title') }}</h2>
        </div>
        <ol class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach (Site::list('home_steps') as $idx => $step)
                <li data-reveal data-reveal-delay="{{ $idx * 100 }}" class="flex min-h-[190px] flex-col gap-3 rounded-[20px] border border-white bg-white p-5 shadow-[0_8px_24px_rgba(15,23,42,0.045)] transition-transform duration-300 hover:-translate-y-1">
                    <span class="flex size-10 items-center justify-center rounded-full bg-cobalt/10 text-cobalt" aria-hidden="true">
                        <svg class="size-5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" viewBox="0 0 24 24">
                            <path d="M5 5.5h14v13H5z" />
                            <path d="m6 7 6 5 6-5M8 16h8" />
                        </svg>
                    </span>
                    <h3 class="font-display text-lg font-extrabold tracking-tight text-ink">{{ $step['title'] ?? '' }}</h3>
                    <p class="text-sm leading-relaxed text-ink/70">{{ $step['text'] ?? '' }}</p>
                </li>
            @endforeach
        </ol>
    </div>
</section>

<section id="testi" class="pub-wrap grid gap-8 py-14 sm:py-18 lg:grid-cols-[0.75fr_1.25fr] lg:gap-12 lg:py-20">
    <div data-reveal="left" class="flex flex-col justify-center">
        <span class="text-xs font-bold uppercase tracking-[0.16em] text-cobalt">Dipercaya Klien</span>
        <div class="mt-2 font-display text-[76px] font-extrabold leading-none tracking-tight text-cobalt sm:text-[100px]">{{ Site::text('home_rating_score') }}<span class="text-sun">/5</span></div>
        <p class="mt-3 max-w-sm leading-relaxed text-ink/70">{{ Site::text('home_rating_caption') }}</p>
        <a href="{{ route('public.testimonials') }}" class="mt-5 inline-flex w-fit items-center gap-2 text-sm font-bold text-cobalt underline underline-offset-4 hover:text-[#1e3a8a]">Lihat semua testimoni <span aria-hidden="true">&rarr;</span></a>
    </div>
    <div class="grid content-center gap-4">
        @forelse ($testimonials as $i => $t)
            <div data-reveal data-reveal-delay="{{ $i * 110 }}" class="rounded-[22px] border border-[#e4e9f2] bg-white p-5 shadow-[0_8px_24px_rgba(15,23,42,0.045)] transition-transform duration-300 hover:translate-x-1 sm:p-6">
                <div class="mb-3 flex gap-1 text-sm text-sun" aria-hidden="true">
                    @for ($star = 0; $star < 5; $star++)
                        <span aria-hidden="true">&#9733;</span>
                    @endfor
                </div>
                <p class="font-display text-xl font-extrabold leading-snug tracking-tight text-ink sm:text-2xl">“{{ $t->content }}”</p>
                <p class="mt-3 text-sm font-semibold text-ink/60">{{ $t->client_name }}</p>
            </div>
        @empty
            <div class="rounded-[22px] border border-[#e4e9f2] bg-white p-6">
                <p class="font-display text-xl font-extrabold leading-snug tracking-tight sm:text-2xl">Testimoni klien akan tampil di sini.</p>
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
<section id="kontak" class="relative isolate overflow-hidden bg-gradient-to-r from-[#f04f61] via-[#a33f9e] to-[#2854d8] text-white">
    <div aria-hidden="true" class="pointer-events-none absolute -right-28 -top-32 size-[360px] rounded-full border-[48px] border-white/10"></div>
    <div data-reveal class="pub-wrap relative grid gap-6 py-10 sm:gap-7 sm:py-14 lg:grid-cols-[minmax(0,1fr)_190px] lg:items-center">
        <div class="flex flex-col gap-6 sm:gap-7">
            <h2 class="max-w-4xl font-display text-[clamp(36px,6vw,64px)] font-extrabold leading-[1.02] tracking-tight">{{ Site::text('home_cta_title') }}</h2>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('public.order') }}" class="pub-btn rounded-xl bg-sun text-ink">{{ Site::text('hero_cta_text') }} <span aria-hidden="true" class="ml-2">&rarr;</span></a>
                @if ($waCta)
                    <a href="{{ $waCta }}" class="pub-btn rounded-xl border border-white/55 bg-white/10 text-white backdrop-blur hover:bg-white/20" target="_blank" rel="noopener">Chat WhatsApp</a>
                @endif
                @if ($igCta)
                    <a href="{{ $igCta }}" class="pub-btn rounded-xl border border-white/55 bg-white/10 text-white backdrop-blur hover:bg-white/20" target="_blank" rel="noopener">Instagram &#64;{{ ltrim(Site::setting('instagram'), '@') }}</a>
                @endif
            </div>
            <p class="max-w-3xl text-sm leading-relaxed text-white/85 sm:text-base">
                {{ Site::text('home_cta_description', null, ['{city}' => (string) Site::setting('city')]) }}
            </p>
        </div>
        <img
            src="{{ asset('images/desaininaja-mascot.png') }}"
            alt="Maskot utama DesaininAja"
            class="mx-auto h-48 w-auto max-w-full object-contain sm:h-56 lg:h-[250px]"
            loading="lazy"
        >
    </div>
</section>
@endsection
