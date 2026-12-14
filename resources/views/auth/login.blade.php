@use('App\Support\Site')
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Masuk – DesaininAja</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-desaininaja.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,700;12..96,800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#14214A] font-sans text-[#14214A] antialiased">
<div class="grid min-h-screen lg:grid-cols-[1.15fr_500px]">
    <aside class="relative hidden overflow-hidden bg-[#FEC93B] p-12 lg:flex lg:flex-col xl:p-14">
        <div class="anim-blob pointer-events-none absolute -right-28 -top-28 size-96 rounded-full bg-[#FDB913] opacity-60"></div>

        <div class="anim-hero-1 relative z-10 flex items-center justify-between gap-4">
            <span class="text-xs font-extrabold tracking-[0.12em] text-[#14214A]">SISTEM INTERNAL</span>
            <a href="{{ route('public.home') }}" class="inline-flex items-center gap-2 rounded-full border border-[#14214A]/20 bg-white/75 px-4 py-2 text-xs font-bold text-[#14214A] backdrop-blur transition-all duration-200 hover:-translate-y-0.5 hover:bg-white">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
                Kembali ke website utama
            </a>
        </div>

        <h1 class="anim-hero-1 relative z-10 mt-6 max-w-[480px] font-display text-5xl font-extrabold leading-[1.08] tracking-tight text-[#14214A]">Desain jalan, bisnis tertata.</h1>
        <p class="anim-hero-2 relative z-10 mt-4 max-w-[440px] text-base leading-relaxed text-[#2A3558]">Pantau pesanan, pelanggan, dan kas DesaininAja dari satu dashboard.</p>

        <div class="anim-hero-3 relative mt-auto h-[380px]">
            <img src="{{ asset('images/logo-desaininaja.png') }}" alt="Logo DesaininAja" class="anim-float-soft absolute bottom-2 left-20 size-[310px] rounded-full bg-white object-cover shadow-[0_24px_50px_rgba(20,33,74,0.35)]">

            <div class="anim-float-soft-delay absolute right-4 top-8 rounded-2xl bg-white px-5 py-3.5 shadow-[0_12px_30px_rgba(20,33,74,0.2)]">
                <div class="text-xs font-medium text-[#4A5778]">Pembayaran diterima</div>
                <div class="mt-0.5 text-xl font-extrabold text-[#0B7A4F]">+Rp100.000</div>
            </div>

            <div class="anim-float-soft absolute bottom-14 right-10 rounded-2xl bg-[#14214A] px-5 py-3.5 text-white shadow-[0_12px_30px_rgba(20,33,74,0.25)]">
                <div class="text-xs font-semibold text-[#72C1CB]">Pesanan baru</div>
                <div class="mt-0.5 text-sm font-extrabold">Banner toko</div>
            </div>
        </div>
    </aside>

    <main class="flex items-center justify-center p-5 sm:p-8" style="background: radial-gradient(circle at 80% 10%, #1F3272, #14214A 65%);">
        <div class="anim-hero-2 w-full max-w-[390px]">
            <div class="mb-5 flex items-center justify-between lg:hidden">
                <a href="{{ route('public.home') }}" class="inline-flex items-center gap-2 text-sm font-bold text-[#FEC93B] hover:underline">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
                    Kembali ke website utama
                </a>
                <img src="{{ asset('images/logo-desaininaja.png') }}" alt="Logo DesaininAja" class="size-10 rounded-full bg-white object-cover">
            </div>

            <div class="rounded-[24px] bg-white p-7 shadow-[0_30px_60px_rgba(0,0,0,0.35)] sm:p-9">
                <h2 class="font-display text-[28px] font-extrabold tracking-tight text-[#14214A]">Selamat datang</h2>
                <p class="mt-1.5 text-sm text-[#4A5778]">Masuk ke sistem internal DesaininAja</p>

                @if ($errors->any())
                    <div class="mt-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700" role="alert">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ route('login.attempt') }}" class="mt-6 space-y-4">
                    @csrf
                    <div>
                        <label for="email" class="block text-[13px] font-bold text-[#14214A]">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="nama@desaininaja.com" required autofocus
                            class="mt-1.5 h-[50px] w-full rounded-[14px] border-2 border-[#DDE3F0] bg-[#F7F9FD] px-4 text-sm text-[#14214A] focus:border-[#FEC93B] focus:bg-white focus:outline-none">
                    </div>

                    <div>
                        <label for="password" class="block text-[13px] font-bold text-[#14214A]">Kata sandi</label>
                        <input id="password" type="password" name="password" placeholder="••••••••" required
                            class="mt-1.5 h-[50px] w-full rounded-[14px] border-2 border-[#DDE3F0] bg-[#F7F9FD] px-4 text-sm text-[#14214A] focus:border-[#FEC93B] focus:bg-white focus:outline-none">
                    </div>

                    <label class="flex items-center gap-2.5 pt-1 text-[13px] text-[#4A5778]">
                        <input type="checkbox" name="remember" value="1" class="size-4 accent-[#14214A]">
                        <span>Ingat saya</span>
                    </label>

                    <button type="submit" class="mt-2 h-[52px] w-full cursor-pointer rounded-[12px] bg-[#FEC93B] text-base font-extrabold text-[#14214A] shadow-[0_8px_18px_rgba(254,201,59,0.45)] transition-colors hover:bg-[#FDB913]">Masuk</button>
                </form>

                <div class="mt-6 border-t border-[#EDF0F7] pt-5 text-center">
                    <a href="{{ route('public.home') }}" class="inline-flex items-center gap-1.5 text-sm font-bold text-[#14214A] hover:text-[#1F3272] hover:underline">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
                        Kembali ke halaman utama
                    </a>
                </div>
            </div>
        </div>
    </main>
</div>
</body>
</html>
