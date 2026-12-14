@extends('layouts.public')
@use('App\Support\Site')
@section('title', 'Tentang kami')
@section('band_class', 'bg-cobalt text-white')

@section('page_header')
<header class="pub-wrap py-12">
    <h1 class="anim-hero-1 font-display text-[clamp(44px,7vw,80px)] font-extrabold leading-none tracking-tight">{{ Site::text('about_title') }}</h1>
    <div class="anim-hero-2 mt-5 max-w-[600px] space-y-3 text-[19px] leading-relaxed text-white/90">{!! nl2br(e(Site::text('about_text'))) !!}</div>
</header>
@endsection

@section('content')
@php
    $teamColors = ['bg-sun text-ink', 'bg-[#e4e8f8] text-ink', 'bg-aqua text-ink', 'bg-coral text-ink', 'bg-mist text-ink'];
@endphp
<section class="pub-wrap py-12">
    <div class="grid grid-cols-[repeat(auto-fit,minmax(220px,1fr))] gap-6">
        @foreach (Site::list('about_team') as $idx => $member)
            <div data-reveal="scale" data-reveal-delay="{{ ($idx % 5) * 80 }}" class="group">
                <div class="pub-card-hover flex aspect-square w-full items-center justify-center rounded-[20px] font-display text-4xl font-extrabold {{ $teamColors[$idx % count($teamColors)] }}" aria-hidden="true">{{ $member['initials'] ?? 'DA' }}</div>
                <h2 class="mt-4 font-display text-xl font-extrabold tracking-tight">{{ $member['name'] ?? '' }}</h2>
                <p class="mt-1 text-sm leading-relaxed text-ink/80">{{ $member['role'] ?? '' }}</p>
            </div>
        @endforeach
    </div>
</section>
@endsection
