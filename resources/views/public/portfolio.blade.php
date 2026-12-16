@extends('layouts.public')
@use('App\Support\Site')
@section('title', 'Portofolio')
@section('band_class', 'bg-cobalt text-white')

@section('page_header')
<header class="pub-page-hero">
    <div class="pub-page-hero-content">
        <h1 class="pub-page-title">{{ Site::text('portfolio_title') }}</h1>
        <p class="pub-page-subtitle">{{ Site::text('portfolio_subtitle') }}</p>
    </div>
</header>
@endsection

@section('content')
<section class="pub-wrap py-10 sm:py-12">
    @if ($items->isEmpty())
        <div data-reveal="scale" class="pub-panel border-dashed p-6 sm:p-8">
            <p class="font-display text-2xl font-extrabold tracking-tight">Portofolio sedang disiapkan.</p>
            <p class="mt-2 text-ink/80">Sementara itu, hasil kerja terbaru kami ada di Instagram.</p>
        </div>
    @else
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($items as $idx => $item)
                <figure data-reveal="scale" data-reveal-delay="{{ ($idx % 3) * 90 }}" class="pub-panel group overflow-hidden transition-transform duration-300 hover:-translate-y-1">
                    <div class="overflow-hidden bg-[#e4e8f8]">
                        @if ($item->image_path)
                            <img src="{{ asset('storage/' . $item->image_path) }}" alt="{{ $item->title }}" class="aspect-[4/5] w-full object-cover transition-transform duration-500 ease-out group-hover:scale-105" loading="lazy">
                        @else
                            <div class="flex aspect-[4/5] w-full items-center justify-center bg-gradient-to-br from-sun/40 to-aqua/20 p-6 text-center font-display text-xl font-extrabold text-ink transition-transform duration-500 ease-out group-hover:scale-105">{{ $item->category ?? $item->title }}</div>
                        @endif
                    </div>
                    <figcaption class="p-4">
                        <span class="block font-display font-extrabold text-ink">{{ $item->title }}</span>
                        @if ($item->category)
                            <span class="mt-1 inline-flex rounded-full bg-cobalt/8 px-2.5 py-1 text-xs font-semibold text-cobalt">{{ $item->category }}</span>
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
