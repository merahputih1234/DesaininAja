@extends('layouts.public')
@use('App\Support\Site')
@section('title', 'Testimoni')
@section('band_class', 'bg-coral text-ink')

@section('page_header')
<header class="pub-wrap py-12">
    <h1 class="anim-hero-1 font-display text-[clamp(44px,7vw,80px)] font-extrabold leading-none tracking-tight">{{ Site::text('testimonials_title') }}</h1>
    <p class="anim-hero-2 mt-5 max-w-[560px] text-[19px] leading-relaxed text-ink/90">{{ Site::text('testimonials_subtitle') }}</p>
</header>
@endsection

@section('content')
<section class="pub-wrap py-12">
    @if ($testimonials->isEmpty())
        <div data-reveal="scale" class="rounded-[24px] bg-mist p-8 text-ink/80">Testimoni akan tampil setelah ditambahkan tim.</div>
    @else
        <div class="grid grid-cols-[repeat(auto-fit,minmax(280px,1fr))] gap-6">
            @foreach ($testimonials as $i => $t)
                <figure data-reveal="scale" data-reveal-delay="{{ ($i % 3) * 90 }}" class="pub-card-hover flex min-h-[260px] flex-col justify-between gap-6 rounded-[24px] p-7 {{ $i % 2 === 0 ? 'bg-sun' : 'bg-mist' }}">
                    <blockquote class="font-display text-[28px] font-extrabold leading-[1.2] tracking-tight sm:text-[34px]">“{{ $t->content }}”</blockquote>
                    <figcaption class="font-medium text-ink/85">{{ $t->client_name }}</figcaption>
                </figure>
            @endforeach
        </div>
    @endif
</section>
@endsection
