@extends('layouts.public')
@use('App\Support\Site')
@section('title', 'Portofolio')
@section('content')
<section class="mx-auto max-w-6xl px-5 pt-14">
    <h1 class="font-display text-4xl font-extrabold">Portofolio</h1>
    @if ($items->isEmpty())
        <div class="mt-10 max-w-xl rounded-2xl border border-dashed border-navy-100 p-8">
            <p class="font-semibold">Portofolio sedang disiapkan.</p>
            <p class="mt-2 text-sm text-navy-700">Sementara itu, hasil kerja terbaru kami ada di Instagram.</p>
            @if ($ig = Site::instagramUrl())<a href="{{ $ig }}" class="btn-secondary mt-5" target="_blank" rel="noopener">Buka Instagram</a>@endif
        </div>
    @else
        <div class="mt-10 grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($items as $item)
                <figure>
                    @if ($item->image_path)
                        <img src="{{ asset('storage/' . $item->image_path) }}" alt="{{ $item->title }}" class="aspect-[4/5] w-full rounded-xl object-cover" loading="lazy">
                    @else
                        <div class="flex aspect-[4/5] items-end rounded-xl bg-navy-900 p-5 font-display text-lg font-extrabold text-white">{{ $item->category ?? 'Desain' }}</div>
                    @endif
                    <figcaption class="mt-3"><span class="font-semibold">{{ $item->title }}</span>@if ($item->category)<span class="block text-sm text-navy-700">{{ $item->category }}</span>@endif</figcaption>
                </figure>
            @endforeach
        </div>
    @endif
</section>
@endsection
