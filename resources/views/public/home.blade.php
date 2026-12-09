@extends('layouts.public')
@use('App\Support\Site')
@section('content')
<section class="mx-auto grid max-w-6xl items-center gap-12 px-5 pb-16 pt-12 md:grid-cols-[1.15fr_1fr] md:pt-20">
    <div>
        <h1 class="font-display text-4xl font-extrabold leading-[1.05] tracking-tight md:text-6xl">Desain yang tidak pasaran untuk usaha dan acara Anda.</h1>
        <p class="mt-6 max-w-xl text-lg leading-relaxed text-navy-700">Poster dan feeds promosi, CV, banner, sampai atribut event. Kami kerjakan dari brief Anda, cek keunikannya sebelum dikirim, dan bisa direvisi sampai tiga kali.</p>
        <div class="mt-8 flex flex-wrap gap-3">
            <a href="{{ route('public.order') }}" class="btn-primary">Isi form pemesanan</a>
            @if ($wa = Site::whatsappUrl('Halo DesaininAja, saya ingin pesan desain.'))
                <a href="{{ $wa }}" class="btn-secondary" target="_blank" rel="noopener">Tanya lewat WhatsApp</a>
            @else
                <a href="{{ route('public.pricing') }}" class="btn-secondary">Lihat daftar harga</a>
            @endif
        </div>
    </div>

    {{-- Elemen utama: lembar harga. Laporan akhir mencatat postingan pricelist paling banyak mendorong calon klien menghubungi. --}}
    <aside class="rounded-2xl bg-navy-950 p-7 text-white shadow-[0_24px_60px_-30px_rgba(8,19,41,0.8)]" aria-labelledby="harga-singkat">
        <h2 id="harga-singkat" class="font-display text-2xl font-extrabold">Daftar harga</h2>
        <p class="mt-1 text-sm text-navy-100">Harga final disepakati setelah brief.</p>
        <dl class="mt-6 space-y-4">
            @forelse ($services as $s)
                <div class="flex items-baseline gap-3">
                    <dt class="text-sm">{{ $s->name }}</dt>
                    <span class="flex-1 border-b border-dotted border-navy-700" aria-hidden="true"></span>
                    <dd class="whitespace-nowrap text-sm font-semibold tabular-nums text-cyan-300">{{ $s->price_label }}</dd>
                </div>
            @empty
                <p class="text-sm text-navy-100">Daftar harga sedang diperbarui.</p>
            @endforelse
        </dl>
        <p class="mt-6 rounded-lg bg-navy-900 px-4 py-3 text-sm">Deadline mepet? Layanan express tambahan <strong class="text-cyan-300">{{ Site::rupiah($expressFee) }}</strong>.</p>
    </aside>
</section>

<section class="border-y border-navy-100 bg-navy-50">
    <div class="mx-auto grid max-w-6xl gap-8 px-5 py-12 sm:grid-cols-2 lg:grid-cols-4">
        <p class="text-sm leading-relaxed"><strong class="block font-display text-lg">Maksimal 3 revisi mayor</strong>Sesuai SOP, tertulis di lembar brief.</p>
        <p class="text-sm leading-relaxed"><strong class="block font-display text-lg">Cek keunikan</strong>Tim quality control memeriksa desain sebelum dikirim.</p>
        <p class="text-sm leading-relaxed"><strong class="block font-display text-lg">Express</strong>Untuk deadline yang tinggal hitungan jam.</p>
        <p class="text-sm leading-relaxed"><strong class="block font-display text-lg">Kepuasan 4,7 dari 5</strong>Rata-rata dari 3 klien yang mengisi penilaian.</p>
    </div>
</section>

<section class="mx-auto max-w-6xl px-5 py-20">
    <h2 class="font-display text-3xl font-extrabold">Yang kami kerjakan</h2>
    <div class="mt-8 grid gap-x-12 md:grid-cols-2">
        @foreach ($services as $s)
            <a href="{{ route('public.order', ['layanan' => $s->id]) }}" class="group block border-t border-navy-100 py-6">
                <h3 class="font-semibold group-hover:text-cyan-700">{{ $s->name }}</h3>
                <p class="mt-2 text-sm leading-relaxed text-navy-700">{{ $s->blurb }}</p>
            </a>
        @endforeach
    </div>
</section>

@if ($testimonial)
<section class="mx-auto max-w-6xl px-5">
    <figure class="rounded-2xl border border-navy-100 p-10 md:p-14">
        <blockquote class="font-display text-5xl font-extrabold md:text-7xl">“{{ $testimonial->content }}”</blockquote>
        <figcaption class="mt-6 text-sm text-navy-700"><strong class="text-navy-900">{{ $testimonial->client_name }}</strong></figcaption>
    </figure>
</section>
@endif

<section class="mx-auto mt-20 max-w-6xl px-5">
    <div class="flex flex-col items-start justify-between gap-6 rounded-2xl bg-cyan-500 p-10 text-navy-950 md:flex-row md:items-center">
        <div>
            <h2 class="font-display text-3xl font-extrabold">Siap memulai desain?</h2>
            <p class="mt-2 max-w-lg">Isi form singkat, kami hubungi lewat WhatsApp untuk konfirmasi harga dan jadwal.</p>
        </div>
        <a href="{{ route('public.order') }}" class="inline-flex rounded-lg bg-navy-950 px-5 py-3 text-sm font-semibold text-white hover:bg-navy-800">Isi form pemesanan</a>
    </div>
</section>
@endsection
