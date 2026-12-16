@use('App\Support\Site')
@php
    $nav = [
        'public.services' => 'Layanan',
        'public.pricing' => 'Harga',
        'public.portfolio' => 'Portofolio',
        'public.how' => 'Cara pesan',
        'public.track' => 'Cek pesanan',
        'public.testimonials' => 'Testimoni',
        'public.about' => 'Tentang',
        'public.contact' => 'Kontak',
    ];
    $wa = Site::whatsappUrl('Halo DesaininAja, saya ingin tanya soal desain.');
    $ig = Site::instagramUrl();
    $bandClass = trim($__env->yieldContent('band_class', 'bg-cobalt text-white'));
    $isHome = request()->routeIs('public.home');
    $isDarkBand = str_contains($bandClass, 'text-white');
    $isDarkNav = ! $isHome && $isDarkBand;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Jasa desain grafis untuk UMKM, mahasiswa, dan acara') | DesaininAja</title>
    <meta name="description" content="@yield('description', 'DesaininAja mengerjakan poster dan feeds promosi, CV, banner, serta kebutuhan event. Bisa express dan revisi sampai tiga kali.')">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="DesaininAja">
    <meta property="og:title" content="@yield('title', 'DesaininAja') | DesaininAja">
    <meta property="og:description" content="@yield('description', 'Jasa desain grafis untuk UMKM, mahasiswa, dan panitia acara.')">
    <meta property="og:image" content="{{ asset('images/logo-desaininaja.png') }}">
    <link rel="icon" type="image/png" href="{{ asset('images/logo-desaininaja.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,800&family=Figtree:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body @class([
    'min-h-screen font-[Figtree,sans-serif] text-ink antialiased',
    'bg-[#f3f6fb]' => $isHome,
    'bg-white' => ! $isHome,
])>
<div @class([
    'min-h-screen bg-white',
    'mx-auto max-w-[1440px] overflow-hidden shadow-[0_24px_80px_rgba(15,23,42,0.12)] ring-1 ring-ink/5 sm:my-7 sm:rounded-[30px]' => $isHome,
])>
<div class="scroll-progress-bar" data-scroll-progress aria-hidden="true"></div>
<a href="#isi" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded focus:bg-white focus:px-3 focus:py-2 focus:text-ink">Lewati ke isi</a>

<div class="{{ $bandClass }} overflow-x-clip">
    <nav @class([
        'w-full',
        'bg-white text-ink shadow-[0_2px_16px_rgba(15,23,42,0.06)]' => $isHome,
    ]) aria-label="Menu utama">
        <div @class([
            'pub-wrap flex items-center justify-between gap-4',
            'py-3 sm:py-3.5' => $isHome,
            'py-4 sm:py-5' => ! $isHome,
        ])>
            <a href="{{ route('public.home') }}" class="group flex shrink-0 items-center gap-2.5 font-display text-xl font-extrabold tracking-tight hover:no-underline sm:text-2xl">
                <img src="{{ asset('images/logo-desaininaja.png') }}" alt="Logo DesaininAja" class="size-9 rounded-full bg-white object-cover shadow-sm transition-transform duration-300 group-hover:rotate-12 group-hover:scale-105 sm:size-10">
                <span>Desainin<span @class(['text-cobalt' => $isHome])>Aja</span></span>
            </a>

            <div @class([
                'hidden items-center font-semibold',
                'lg:flex lg:gap-2 lg:text-[10px] xl:gap-3 xl:text-xs 2xl:gap-5 2xl:text-sm' => $isHome,
                'xl:flex xl:gap-4 xl:text-sm 2xl:gap-5' => ! $isHome,
            ])>
                @foreach ($nav as $route => $label)
                    <a href="{{ route($route) }}" class="nav-link-anim whitespace-nowrap" @if(request()->routeIs($route)) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </div>

            <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                <div @class([
                    'hidden items-center gap-1.5',
                    'lg:flex' => $isHome,
                ])>
                    @if ($wa)
                        <a href="{{ $wa }}" aria-label="Hubungi DesaininAja melalui WhatsApp" title="WhatsApp" class="inline-flex size-8 items-center justify-center rounded-full border border-emerald-100 bg-white text-emerald-600 transition hover:-translate-y-0.5 hover:bg-emerald-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-cobalt" target="_blank" rel="noopener">
                            <svg aria-hidden="true" class="size-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M20 11.5a8.3 8.3 0 0 1-12.5 7.1L3 20l1.5-4.3A8.3 8.3 0 1 1 20 11.5Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8.8 8.6c.4 2.4 2.2 4.2 4.6 4.6l1-1 1.9.9-.2 1.4c-.1.5-.6.8-1.1.8-3.8-.4-6.7-3.3-7.1-7.1-.1-.5.3-1 .8-1.1l1.4-.2.9 1.9-1 1Z" />
                            </svg>
                        </a>
                    @endif
                    @if ($ig)
                        <a href="{{ $ig }}" aria-label="Buka Instagram DesaininAja" title="Instagram" class="inline-flex size-8 items-center justify-center rounded-full border border-rose-100 bg-white text-rose-500 transition hover:-translate-y-0.5 hover:bg-rose-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-cobalt" target="_blank" rel="noopener">
                            <svg aria-hidden="true" class="size-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <rect width="17" height="17" x="3.5" y="3.5" rx="5" />
                                <circle cx="12" cy="12" r="3.5" />
                                <circle cx="17.5" cy="6.8" r=".7" fill="currentColor" stroke="none" />
                            </svg>
                        </a>
                    @endif
                </div>

                <a href="{{ route('public.order') }}" @class([
                    'pub-btn hidden',
                    'lg:inline-flex lg:min-h-9 lg:px-3 lg:text-xs xl:px-4' => $isHome,
                    'xl:inline-flex' => ! $isHome,
                    'bg-sun text-ink' => $isDarkBand,
                    'bg-ink text-white' => ! $isDarkBand,
                ])>Pesan desain <span aria-hidden="true" class="ml-1">&rarr;</span></a>

                <details @class([
                    'relative',
                    'lg:hidden' => $isHome,
                    'xl:hidden' => ! $isHome,
                ])>
                    <summary @class([
                        'cursor-pointer list-none rounded-full px-4 py-2 text-sm font-semibold',
                        'border border-white/40 text-white' => $isDarkNav,
                        'border border-ink/20 text-ink' => ! $isDarkNav,
                    ])>Menu</summary>
                    <div class="absolute right-0 z-40 mt-2 w-60 rounded-2xl border border-[#dfe4f5] bg-white p-2 text-ink shadow-xl">
                        @foreach ($nav as $route => $label)
                            <a href="{{ route($route) }}" @class([
                                'block rounded-xl px-3 py-2.5 text-sm font-semibold hover:bg-mist',
                                'bg-mist text-cobalt' => request()->routeIs($route),
                            ])>{{ $label }}</a>
                        @endforeach
                        <a href="{{ route('public.order') }}" class="mt-1 block rounded-xl bg-sun px-3 py-2.5 text-center text-sm font-bold text-ink">Pesan desain</a>
                    </div>
                </details>
            </div>
        </div>
    </nav>

    @yield('page_header')
</div>

<main id="isi">@yield('content')</main>

@yield('pre_footer')

<footer class="@hasSection('pre_footer') @else mt-20 @endif bg-[#09122a] text-white">
    <div class="pub-wrap flex flex-wrap gap-10 py-14">
        <div class="min-w-[260px] flex-1">
            <div class="flex items-center gap-3">
                <img src="{{ asset('images/logo-desaininaja.png') }}" alt="Logo DesaininAja" class="size-10 rounded-full bg-white object-cover">
                <p class="font-display text-2xl font-extrabold">Desainin<span class="text-aqua">Aja</span></p>
            </div>
            <p class="mt-3 max-w-[320px] text-sm leading-relaxed text-[#dbe2f7]">{{ Site::text('footer_tagline', null, ['{city}' => (string) Site::setting('city')]) }}</p>
        </div>
        <div class="min-w-[200px] flex-1 text-sm">
            <strong class="block font-semibold text-white">Hubungi kami</strong>
            <div class="mt-2 flex flex-col">
                @if ($wa)
                    <a href="{{ $wa }}" class="flex min-h-[44px] items-center hover:text-aqua hover:underline" rel="noopener" target="_blank">WhatsApp</a>
                @endif
                @if ($ig)
                    <a href="{{ $ig }}" class="flex min-h-[44px] items-center hover:text-aqua hover:underline" rel="noopener" target="_blank">Instagram &#64;{{ ltrim(Site::setting('instagram'), '@') }}</a>
                @endif
                @if (Site::setting('email'))
                    <a href="mailto:{{ Site::setting('email') }}" class="flex min-h-[44px] items-center hover:text-aqua hover:underline">{{ Site::setting('email') }}</a>
                @endif
            </div>
        </div>
        <div class="min-w-[260px] flex-1 text-sm">
            <strong class="block font-semibold text-white">Halaman</strong>
            <div class="mt-2 grid grid-cols-2 gap-x-6">
                @foreach ($nav as $route => $label)
                    <a href="{{ route($route) }}" class="flex min-h-[44px] items-center hover:text-aqua hover:underline">{{ $label }}</a>
                @endforeach
                <a href="{{ url('/login') }}" class="flex min-h-[44px] items-center hover:text-aqua hover:underline">Login tim</a>
            </div>
        </div>
    </div>
    <div class="border-t border-[#26345c] py-6 text-center text-xs text-[#a9b4d6]">&copy; {{ date('Y') }} DesaininAja</div>
</footer>
</div>
</body>
</html>
