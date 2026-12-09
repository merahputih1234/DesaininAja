@extends('layouts.public')
@use('App\Support\Site')
@section('title', 'Kontak')
@section('content')
<section class="mx-auto max-w-3xl px-5 pt-14">
    <h1 class="font-display text-4xl font-extrabold">Kontak</h1>
    <p class="mt-4 text-lg text-navy-700">Cara tercepat menghubungi kami adalah WhatsApp.</p>
    <dl class="mt-10 divide-y divide-navy-100 border-y border-navy-100">
        <div class="grid gap-1 py-5 sm:grid-cols-[10rem_1fr]"><dt class="font-semibold">WhatsApp</dt><dd>
            @if ($wa = Site::whatsappUrl('Halo DesaininAja'))<a href="{{ $wa }}" class="text-cyan-700 underline" target="_blank" rel="noopener">Chat sekarang</a>@else<span class="text-navy-700">Gunakan form pemesanan, kami yang menghubungi Anda.</span>@endif
        </dd></div>
        @if ($ig = Site::instagramUrl())
        <div class="grid gap-1 py-5 sm:grid-cols-[10rem_1fr]"><dt class="font-semibold">Instagram</dt><dd><a href="{{ $ig }}" class="text-cyan-700 underline" target="_blank" rel="noopener">&#64;{{ ltrim(Site::setting('instagram'), '@') }}</a></dd></div>
        @endif
        @if (Site::setting('email'))
        <div class="grid gap-1 py-5 sm:grid-cols-[10rem_1fr]"><dt class="font-semibold">Email</dt><dd><a href="mailto:{{ Site::setting('email') }}" class="text-cyan-700 underline">{{ Site::setting('email') }}</a></dd></div>
        @endif
        <div class="grid gap-1 py-5 sm:grid-cols-[10rem_1fr]"><dt class="font-semibold">Lokasi</dt><dd>{{ Site::setting('city') }}. Melayani pesanan online.</dd></div>
    </dl>
</section>
@endsection
