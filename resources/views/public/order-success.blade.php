@extends('layouts.public')
@use('App\Support\Site')
@section('title', 'Permintaan terkirim')
@section('band_class', 'bg-aqua text-ink')

@section('page_header')
<header class="pub-wrap py-12 text-center">
    <h1 class="font-display text-[clamp(40px,6vw,64px)] font-extrabold leading-none tracking-tight">Permintaan terkirim</h1>
    @if ($requestNo)
        <p class="mt-5 text-lg text-ink/85">Nomor permintaan Anda</p>
        <p class="mt-2 font-display text-3xl font-extrabold tabular-nums text-cobalt">{{ $requestNo }}</p>
    @endif
</header>
@endsection

@section('content')
<section class="pub-wrap py-14">
    <div class="mx-auto max-w-2xl rounded-[24px] bg-mist p-6 text-center sm:p-8">
        @if ($autoRedirectWa && $waUrl)
            <div id="wa-redirect-banner" class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-semibold text-emerald-900" role="status">
                Mengarahkan Anda ke chat WhatsApp admin dalam <span id="wa-countdown">2</span> detik untuk menanyakan pesanan ini...
            </div>
        @endif

        <p class="text-lg leading-relaxed text-ink/90">
            @if ($waUrl)
                Silakan lanjutkan ke chat WhatsApp untuk menanyakan konfirmasi harga dan jadwal pesanan Anda. Setelah harga dikonfirmasi admin, Anda bisa langsung membayar DP lewat QRIS Dinamis.
            @else
                Kami akan menghubungi Anda lewat WhatsApp untuk konfirmasi harga dan jadwal. Setelah harga dikonfirmasi oleh admin, Anda bisa langsung membayar DP lewat QRIS Dinamis di halaman cek pesanan.
            @endif
        </p>

        @if ($waMessage)
            <div class="mt-6 rounded-2xl border border-[#dfe4f5] bg-white p-4 text-left">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-bold uppercase tracking-wider text-ink/60">Pesan otomatis untuk WhatsApp</span>
                    <button type="button" id="copy-wa-msg-btn" class="text-xs font-bold text-cobalt hover:underline">Salin pesan</button>
                </div>
                <pre id="wa-msg-preview" class="mt-2 whitespace-pre-wrap font-sans text-xs leading-relaxed text-ink/85">{{ $waMessage }}</pre>
            </div>
        @endif

        <div class="mt-8 flex flex-wrap justify-center gap-3">
            @if ($waUrl)
                <a href="{{ $waUrl }}" id="wa-direct-btn" class="pub-btn bg-sun text-ink" rel="noopener">Chat WhatsApp Sekarang</a>
            @endif
            @if ($requestNo)
                <a href="{{ route('public.track.show', ['kode' => $requestNo]) }}" class="pub-btn bg-cobalt text-white">Cek Status &amp; Bayar DP</a>
            @else
                <a href="{{ route('public.track') }}" class="pub-btn bg-cobalt text-white">Cek Pesanan</a>
            @endif
            <a href="{{ route('public.home') }}" class="pub-btn border-2 border-ink text-ink">Kembali ke beranda</a>
        </div>
    </div>
</section>

@if ($waUrl)
<script>
document.addEventListener('DOMContentLoaded', () => {
    const waUrl = @json($waUrl);
    const shouldAutoRedirect = @json($autoRedirectWa);
    const copyBtn = document.getElementById('copy-wa-msg-btn');
    const previewEl = document.getElementById('wa-msg-preview');

    copyBtn?.addEventListener('click', async () => {
        if (!previewEl) return;
        await navigator.clipboard?.writeText(previewEl.textContent || '');
        copyBtn.textContent = 'Pesan disalin!';
    });

    if (shouldAutoRedirect && waUrl) {
        let sec = 2;
        const countEl = document.getElementById('wa-countdown');
        const bannerEl = document.getElementById('wa-redirect-banner');
        const timer = setInterval(() => {
            sec -= 1;
            if (countEl && sec > 0) {
                countEl.textContent = String(sec);
            } else {
                clearInterval(timer);
                if (bannerEl) {
                    bannerEl.textContent = 'Membuka WhatsApp... Jika tidak terbuka otomatis, klik tombol "Chat WhatsApp Sekarang" di bawah.';
                }
                window.location.assign(waUrl);
            }
        }, 750);
    }
});
</script>
@endif
@endsection
