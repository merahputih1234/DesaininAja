@extends('layouts.public')
@use('App\Support\Site')
@section('title', 'Cara pemesanan')
@section('band_class', 'bg-aqua text-ink')

@section('page_header')
<header class="pub-wrap py-12">
    <h1 class="anim-hero-1 font-display text-[clamp(44px,7vw,80px)] font-extrabold leading-none tracking-tight">{{ Site::text('how_title') }}</h1>
    <p class="anim-hero-2 mt-5 max-w-[560px] text-[19px] leading-relaxed text-ink/90">{{ Site::text('how_subtitle') }}</p>
</header>
@endsection

@section('content')
<section class="pub-wrap py-12">
    <ol class="flex flex-col gap-4">
        @foreach (Site::list('how_steps') as $i => $step)
            <li data-reveal data-reveal-delay="{{ ($i % 5) * 70 }}" class="pub-card-hover flex flex-col gap-4 rounded-[24px] bg-mist p-7 sm:flex-row sm:items-center sm:gap-7">
                <div class="min-w-[40px] font-display text-[48px] font-extrabold leading-none text-cobalt" aria-hidden="true">{{ $i + 1 }}</div>
                <div>
                    <h2 class="font-display text-2xl font-extrabold tracking-tight">{{ $step['title'] ?? '' }}</h2>
                    <p class="mt-1 leading-relaxed text-ink/85">{{ $step['text'] ?? '' }}</p>
                </div>
            </li>
        @endforeach
    </ol>

    <div data-reveal class="mt-10">
        <a href="{{ route('public.order') }}" class="pub-btn bg-cobalt text-white">{{ Site::text('hero_cta_text') }}</a>
    </div>
</section>
@endsection
