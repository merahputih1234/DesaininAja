@extends('layouts.public')
@use('App\Support\Site')
@section('title', 'Cara pemesanan')
@section('band_class', 'bg-cobalt text-white')

@section('page_header')
<header class="pub-page-hero">
    <div class="pub-page-hero-content">
        <h1 class="pub-page-title">{{ Site::text('how_title') }}</h1>
        <p class="pub-page-subtitle">{{ Site::text('how_subtitle') }}</p>
    </div>
</header>
@endsection

@section('content')
<section class="pub-wrap py-10 sm:py-12">
    <ol class="grid gap-4 md:grid-cols-2">
        @foreach (Site::list('how_steps') as $i => $step)
            <li data-reveal data-reveal-delay="{{ ($i % 4) * 70 }}" class="pub-panel pub-card-hover flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:gap-6 sm:p-6">
                <div class="flex size-11 shrink-0 items-center justify-center rounded-full bg-cobalt text-lg font-extrabold text-white" aria-hidden="true">{{ $i + 1 }}</div>
                <div>
                    <h2 class="font-display text-xl font-extrabold tracking-tight text-ink">{{ $step['title'] ?? '' }}</h2>
                    <p class="mt-1 leading-relaxed text-ink/70">{{ $step['text'] ?? '' }}</p>
                </div>
            </li>
        @endforeach
    </ol>

    <div data-reveal class="mt-10">
        <a href="{{ route('public.order') }}" class="pub-btn bg-cobalt text-white">{{ Site::text('hero_cta_text') }}</a>
    </div>
</section>
@endsection
