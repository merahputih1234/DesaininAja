@extends('layouts.public')
@use('App\Support\Site')
@section('title', 'Permintaan terkirim')
@section('content')
<section class="mx-auto max-w-xl px-5 pt-20 text-center">
    <h1 class="font-display text-4xl font-extrabold">Permintaan terkirim</h1>
    @if ($requestNo)
        <p class="mt-4 text-navy-700">Nomor permintaan Anda</p>
        <p class="mt-2 font-display text-3xl font-extrabold tabular-nums text-cyan-700">{{ $requestNo }}</p>
    @endif
    <p class="mt-6 text-navy-700">Kami akan menghubungi Anda lewat WhatsApp untuk konfirmasi harga dan jadwal.</p>
    @if ($requestNo && ($wa = Site::whatsappUrl("Halo DesaininAja, saya sudah mengisi form pemesanan dengan nomor {$requestNo}.")))
        <a href="{{ $wa }}" class="btn-primary mt-8" target="_blank" rel="noopener">Kabari kami di WhatsApp</a>
    @endif
    <a href="{{ route('public.home') }}" class="mt-4 block text-sm text-navy-700 underline">Kembali ke beranda</a>
</section>
@endsection
