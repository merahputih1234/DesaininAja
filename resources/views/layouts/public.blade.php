@use('App\Support\Site')
@php
    $nav = [
        'public.services' => 'Layanan', 'public.pricing' => 'Harga', 'public.portfolio' => 'Portofolio',
        'public.testimonials' => 'Testimoni', 'public.how' => 'Cara pesan', 'public.about' => 'Tentang', 'public.contact' => 'Kontak',
    ];
    $wa = Site::whatsappUrl('Halo DesaininAja, saya ingin tanya soal desain.');
    $ig = Site::instagramUrl();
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
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white font-sans text-navy-900 antialiased">
<a href="#isi" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded focus:bg-white focus:px-3 focus:py-2">Lewati ke isi</a>

<header class="sticky top-0 z-30 border-b border-navy-100 bg-white/95 backdrop-blur">
    <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-6 px-5">
        <a href="{{ route('public.home') }}" class="font-display text-xl font-extrabold tracking-tight">Desainin<span class="text-cyan-600">Aja</span></a>
        <nav class="hidden items-center gap-5 text-sm font-medium lg:flex" aria-label="Menu utama">
            @foreach ($nav as $route => $label)
                <a href="{{ route($route) }}" @class(['hover:text-cyan-700', 'text-cyan-700' => request()->routeIs($route)]) @if(request()->routeIs($route)) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        <a href="{{ route('public.order') }}" class="btn-primary hidden lg:inline-flex">Pesan desain</a>
        <details class="relative lg:hidden">
            <summary class="cursor-pointer list-none rounded-lg border border-navy-100 px-3 py-2 text-sm font-medium">Menu</summary>
            <div class="absolute right-0 mt-2 w-56 rounded-xl border border-navy-100 bg-white p-2 shadow-lg">
                @foreach ($nav as $route => $label)
                    <a href="{{ route($route) }}" class="block rounded-lg px-3 py-2 text-sm hover:bg-navy-50">{{ $label }}</a>
                @endforeach
                <a href="{{ route('public.order') }}" class="mt-1 block rounded-lg bg-cyan-500 px-3 py-2 text-sm font-semibold text-navy-950">Pesan desain</a>
            </div>
        </details>
    </div>
</header>

<main id="isi">@yield('content')</main>

<footer class="mt-24 bg-navy-950 text-navy-100">
    <div class="mx-auto grid max-w-6xl gap-10 px-5 py-14 md:grid-cols-3">
        <div>
            <p class="font-display text-xl font-extrabold text-white">Desainin<span class="text-cyan-400">Aja</span></p>
            <p class="mt-3 max-w-xs text-sm leading-relaxed">Jasa desain grafis dari {{ config('desaininaja.city') }} untuk UMKM, mahasiswa, organisasi, dan panitia acara.</p>
        </div>
        <div class="text-sm">
            <p class="font-semibold text-white">Hubungi kami</p>
            <ul class="mt-3 space-y-2">
                @if ($wa)<li><a href="{{ $wa }}" class="hover:text-cyan-300" rel="noopener" target="_blank">WhatsApp</a></li>@endif
                @if ($ig)<li><a href="{{ $ig }}" class="hover:text-cyan-300" rel="noopener" target="_blank">Instagram &#64;{{ ltrim(config('desaininaja.instagram'), '@') }}</a></li>@endif
                @if (config('desaininaja.email'))<li><a href="mailto:{{ config('desaininaja.email') }}" class="hover:text-cyan-300">{{ config('desaininaja.email') }}</a></li>@endif
            </ul>
        </div>
        <div class="text-sm">
            <p class="font-semibold text-white">Halaman</p>
            <ul class="mt-3 grid grid-cols-2 gap-2">
                @foreach ($nav as $route => $label)
                    <li><a href="{{ route($route) }}" class="hover:text-cyan-300">{{ $label }}</a></li>
                @endforeach
                <li><a href="{{ url('/login') }}" class="hover:text-cyan-300">Login tim</a></li>
            </ul>
        </div>
    </div>
    <p class="border-t border-navy-800 py-5 text-center text-xs text-navy-500">&copy; {{ date('Y') }} DesaininAja</p>
</footer>
</body>
</html>
