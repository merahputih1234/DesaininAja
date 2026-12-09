@extends('layouts.public')
@use('App\Support\Site')
@section('title', 'Layanan desain')
@section('description', 'Layanan DesaininAja: poster dan feeds promosi UMKM, CV ATS dan kreatif, paket desain event, banner dan baliho, serta layanan express.')
@section('content')
<section class="mx-auto max-w-4xl px-5 pt-14">
    <h1 class="font-display text-4xl font-extrabold">Layanan</h1>
    <p class="mt-4 max-w-2xl text-lg text-navy-700">Setiap pesanan dimulai dari brief: referensi warna, gaya visual, teks utama, dan deadline.</p>
    <div class="mt-10 divide-y divide-navy-100 border-y border-navy-100">
        @foreach ($services as $s)
            <article class="grid gap-4 py-8 md:grid-cols-[1fr_auto] md:items-center">
                <div>
                    <h2 class="font-display text-2xl font-extrabold">{{ $s->name }}</h2>
                    <p class="mt-2 max-w-xl leading-relaxed text-navy-700">{{ $s->blurb }}</p>
                    <p class="mt-3 text-sm font-semibold tabular-nums">{{ $s->price_label }}</p>
                </div>
                <a href="{{ route('public.order', ['layanan' => $s->id]) }}" class="btn-secondary">Pesan layanan ini</a>
            </article>
        @endforeach
    </div>
    <p class="mt-8 text-sm text-navy-700">Semua layanan bisa dikerjakan express dengan tambahan {{ Site::rupiah($expressFee) }}.</p>
</section>
@endsection
