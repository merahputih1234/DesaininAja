@extends('layouts.public')
@use('App\Support\Site')
@section('title', 'Portofolio')
@section('band_class', 'bg-cobalt text-white')

@section('page_header')
<header class="pub-wrap py-12">
    <h1 class="anim-hero-1 font-display text-[clamp(44px,7vw,80px)] font-extrabold leading-none tracking-tight">{{ Site::text('portfolio_title') }}</h1>
    <p class="anim-hero-2 mt-5 max-w-[560px] text-[19px] leading-relaxed text-white/90">{{ Site::text('portfolio_subtitle') }}</p>
</header>
@endsection

@section('content')
<section class="pub-wrap py-12">
    @if ($items->isEmpty())
        <div data-reveal="scale" class="rounded-[24px] border-2 border-dashed border-[#dfe4f5] bg-mist p-8">
            <p class="font-display text-2xl font-extrabold tracking-tight">Portofolio sedang disiapkan.</p>
            <p class="mt-2 text-ink/80">Sementara itu, hasil kerja terbaru kami ada di Instagram.</p>
        </div>
    @else
        <div class="grid grid-cols-[repeat(auto-fit,minmax(280px,1fr))] gap-6">
            @foreach ($items as $idx => $item)
                <figure data-reveal="scale" data-reveal-delay="{{ ($idx % 3) * 90 }}" class="group">
                    <div class="overflow-hidden rounded-[20px] bg-[#e4e8f8] shadow-xs transition-shadow duration-300 group-hover:shadow-lg">
                        @if ($item->image_path)
                            <img src="{{ asset('storage/' . $item->image_path) }}" alt="{{ $item->title }}" class="aspect-[4/5] w-full object-cover transition-transform duration-500 ease-out group-hover:scale-105" loading="lazy">
                        @else
                            <div class="flex aspect-[4/5] w-full items-center justify-center p-6 text-center font-display text-xl font-extrabold text-ink transition-transform duration-500 ease-out group-hover:scale-105">{{ $item->category ?? $item->title }}</div>
                        @endif
                    </div>
                    <figcaption class="mt-3">
                        <span class="block font-semibold">{{ $item->title }}</span>
                        @if ($item->category)
                            <span class="block text-sm text-ink/70">{{ $item->category }}</span>
                        @endif
                    </figcaption>
                </figure>
            @endforeach
        </div>
    @endif

    @if ($ig = Site::instagramUrl())
        <div data-reveal class="mt-8">
            <a href="{{ $ig }}" class="pub-btn bg-ink text-white" target="_blank" rel="noopener">Lihat karya terbaru di Instagram</a>
        </div>
    @endif
</section>
@endsection
