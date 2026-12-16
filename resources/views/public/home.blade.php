@extends('layouts.public')
@use('App\Support\Site')
@section('band_class', 'bg-cobalt text-white')

@section('page_header')
@php
    $minPrice = $services->min('price_min');
    $wa = Site::whatsappUrl('Halo DesaininAja, saya ingin pesan desain.');
    $heroSubtitle = Site::text('hero_subtitle');
@endphp
<header class="relative isolate overflow-hidden bg-gradient-to-br from-[#1d4ed8] via-[#2848cf] to-[#1e3a8a] text-white">
    <div aria-hidden="true" class="pointer-events-none absolute -right-36 -top-32 size-[440px] rounded-full bg-aqua/15 blur-3xl"></div>
    <div aria-hidden="true" class="pointer-events-none absolute -bottom-48 left-1/4 size-[420px] rounded-full bg-cobalt/45 blur-3xl"></div>

    <div class="pub-wrap relative grid items-center gap-8 py-12 sm:gap-10 sm:py-14 lg:min-h-[470px] lg:grid-cols-[1.05fr_.95fr] lg:gap-6 lg:py-16">
        <div class="flex min-w-0 flex-col gap-5 sm:gap-6">
            <span class="anim-hero-1 inline-flex w-fit items-center gap-2 rounded-full border border-white/25 bg-white/10 px-3.5 py-1.5 text-xs font-bold text-white/95 backdrop-blur">
                <span class="size-2 rounded-full bg-sun"></span>
                Jasa desain {{ Site::setting('city') }} untuk UMKM, mahasiswa & acara
            </span>
            <h1 class="anim-hero-1 max-w-[700px] font-display text-[clamp(42px,8vw,78px)] font-extrabold leading-[0.98] tracking-tight">{{ Site::text('hero_title') }}</h1>
            <p class="anim-hero-2 max-w-[540px] text-base leading-relaxed text-white/90 sm:text-lg">
            {{ $heroSubtitle }}{{ $minPrice && ! str_contains($heroSubtitle, 'Rp') ? ', mulai ' . Site::rupiah($minPrice) . '.' : '' }}
            </p>
            <div class="anim-hero-3 flex w-full flex-col gap-3 sm:w-auto sm:flex-row sm:flex-wrap">
                <a href="{{ route('public.order') }}" class="pub-btn w-full rounded-xl bg-sun text-ink shadow-[0_12px_28px_rgba(10,18,48,0.2)] sm:w-auto">{{ Site::text('hero_cta_text') }} <span aria-hidden="true" class="ml-2">&rarr;</span></a>
                @if ($wa)
                    <a href="{{ $wa }}" class="pub-btn w-full rounded-xl border border-white/55 bg-white/10 text-white backdrop-blur hover:bg-white/20 sm:w-auto" target="_blank" rel="noopener">Tanya lewat WhatsApp</a>
                @else
                    <a href="{{ route('public.pricing') }}" class="pub-btn w-full rounded-xl border border-white/55 bg-white/10 text-white backdrop-blur hover:bg-white/20 sm:w-auto">Lihat daftar harga</a>
                @endif
            </div>
            <div class="anim-hero-3 flex flex-wrap gap-2 text-xs font-semibold text-white/95 sm:text-sm">
                <span class="rounded-full border border-white/25 bg-white/10 px-3 py-1.5">Harga jelas</span>
                <span class="rounded-full border border-white/25 bg-white/10 px-3 py-1.5">Revisi terkontrol</span>
                <span class="rounded-full border border-sun/45 bg-sun/15 px-3 py-1.5 text-sun">Express tersedia</span>
            </div>
        </div>

        <div class="anim-hero-2 relative mx-auto flex w-full max-w-[500px] items-center justify-center py-2 lg:min-h-[430px]">
            <div aria-hidden="true" class="absolute size-[min(82vw,390px)] rounded-full border border-white/15 bg-white/5 shadow-[0_0_70px_rgba(34,211,238,0.18)]"></div>
            <div class="anim-float-soft relative z-10 w-full max-w-[360px] rounded-[30px] border border-white/35 bg-white/90 p-3 shadow-[0_28px_70px_rgba(5,10,50,0.3)] backdrop-blur">
                <img
                    src="{{ asset('images/desaininaja-mascot.png') }}"
                    alt="Maskot DesaininAja membawa tablet desain"
                    class="h-[350px] w-full rounded-[22px] bg-[#d5d2cd] object-contain sm:h-[420px]"
                    fetchpriority="high"
                >
            </div>
            <div class="absolute left-0 top-[16%] z-20 hidden max-w-[190px] items-center gap-2 rounded-2xl border border-white/35 bg-white px-3 py-2.5 text-xs font-bold text-ink shadow-xl sm:flex lg:-left-5">
                <span class="flex size-8 shrink-0 items-center justify-center rounded-xl bg-sun text-lg text-ink" aria-hidden="true">&#10022;</span>
                <span>{{ Site::text('hero_card_1_title') }}</span>
            </div>
            <div class="absolute bottom-[18%] right-0 z-20 hidden max-w-[190px] items-center gap-2 rounded-2xl border border-white/35 bg-white px-3 py-2.5 text-xs font-bold text-ink shadow-xl sm:flex lg:-right-5">
                <span class="flex size-8 shrink-0 items-center justify-center rounded-xl bg-aqua/20 text-sm font-extrabold text-cobalt" aria-hidden="true">CV</span>
                <span>{{ Site::text('hero_card_2_title') }}</span>
            </div>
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

<section class="pub-wrap py-8 sm:py-10 lg:max-w-[1136px]">
    <a href="{{ route('public.order') }}" aria-label="Pesan desain dari banner promosi DesaininAja" class="group grid overflow-hidden rounded-[24px] border border-[#e2e8f3] bg-white shadow-[0_14px_36px_rgba(10,18,48,0.08)] transition duration-300 hover:-translate-y-1 hover:shadow-[0_22px_48px_rgba(10,18,48,0.14)] focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-cobalt lg:grid-cols-[0.9fr_1.1fr]">
        <div class="relative min-h-[190px] overflow-hidden bg-navy-900 sm:min-h-[230px]">
            <img
                src="{{ asset('images/desaininaja-promo-banner.jpeg') }}"
                alt=""
                aria-hidden="true"
                class="absolute inset-0 h-full w-full object-cover object-[72%_center] transition-transform duration-700 group-hover:scale-105"
                loading="lazy"
                decoding="async"
            >
            <div class="absolute inset-0 bg-gradient-to-r from-navy-950/25 via-transparent to-transparent"></div>
            <span class="absolute left-4 top-4 rounded-full bg-sun px-3 py-1.5 text-xs font-extrabold text-ink shadow-md sm:left-6 sm:top-6">Promo DesaininAja</span>
        </div>
        <div class="flex flex-col items-start justify-center gap-4 p-5 sm:p-7 lg:p-8">
            <div class="flex flex-wrap gap-2">
                <span class="rounded-full bg-sun/25 px-3 py-1 text-xs font-extrabold text-ink">Express +{{ Site::rupiah($expressFee) }}</span>
                <span class="rounded-full bg-aqua/20 px-3 py-1 text-xs font-extrabold text-cobalt">Maks. 3 revisi mayor</span>
            </div>
            <div>
                <h2 class="font-display text-2xl font-extrabold leading-tight tracking-tight text-ink sm:text-[30px]">Butuh desain untuk jualan, tugas, atau acara?</h2>
                <p class="mt-2 max-w-xl text-sm leading-relaxed text-ink/70 sm:text-base">{{ Site::text('home_services_note', null, ['{express}' => Site::rupiah($expressFee)]) }}</p>
            </div>
            <span class="pub-btn min-h-11 rounded-xl bg-cobalt px-5 text-white group-hover:bg-[#1e3a8a]">Pesan desain sekarang <span aria-hidden="true" class="ml-2">&rarr;</span></span>
        </div>
    </a>
</section>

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
    <div data-reveal class="pub-wrap relative flex flex-col gap-6 py-10 sm:gap-7 sm:py-14">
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
</section>
@endsection
