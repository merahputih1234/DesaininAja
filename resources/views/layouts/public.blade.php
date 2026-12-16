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
    $isDarkBand = str_contains($bandClass, 'text-white');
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
<body class="bg-white font-[Figtree,sans-serif] text-ink antialiased">
<div class="scroll-progress-bar" data-scroll-progress aria-hidden="true"></div>
<a href="#isi" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded focus:bg-white focus:px-3 focus:py-2 focus:text-ink">Lewati ke isi</a>

<div class="{{ $bandClass }} overflow-x-clip">
    <nav class="pub-wrap flex items-center justify-between gap-4 py-4 sm:py-5" aria-label="Menu utama">
        <a href="{{ route('public.home') }}" class="group flex items-center gap-2.5 font-display text-2xl font-extrabold tracking-tight hover:no-underline">
            <img src="{{ asset('images/logo-desaininaja.png') }}" alt="Logo DesaininAja" class="size-10 rounded-full bg-white object-cover shadow-sm transition-transform duration-300 group-hover:rotate-12 group-hover:scale-105">
            <span>DesaininAja</span>
        </a>

        <div class="hidden items-center gap-4 text-sm font-semibold xl:flex 2xl:gap-5">
            @foreach ($nav as $route => $label)
                <a href="{{ route($route) }}" class="nav-link-anim" @if(request()->routeIs($route)) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('public.order') }}" @class([
                'pub-btn hidden xl:inline-flex',
                'bg-sun text-ink' => $isDarkBand,
                'bg-ink text-white' => ! $isDarkBand,
            ])>Pesan desain</a>

            <details class="relative xl:hidden">
                <summary @class([
                    'cursor-pointer list-none rounded-full px-4 py-2 text-sm font-semibold',
                    'border border-white/40 text-white' => $isDarkBand,
                    'border border-ink/25 text-ink' => ! $isDarkBand,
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
</body>
</html>
