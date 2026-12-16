@extends('layouts.public')
@use('App\Support\Site')
@section('title', 'Testimoni')
@section('band_class', 'bg-cobalt text-white')

@section('page_header')
<header class="pub-page-hero">
    <div class="pub-page-hero-content">
        <h1 class="pub-page-title">{{ Site::text('testimonials_title') }}</h1>
        <p class="pub-page-subtitle">{{ Site::text('testimonials_subtitle') }}</p>
    </div>
</header>
@endsection

@section('content')
<section class="pub-wrap py-10 sm:py-12">
    @if ($testimonials->isEmpty())
        <div data-reveal="scale" class="pub-panel p-6 text-ink/70 sm:p-8">Testimoni akan tampil setelah ditambahkan tim.</div>
    @else
        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
            @foreach ($testimonials as $i => $t)
                <figure data-reveal="scale" data-reveal-delay="{{ ($i % 3) * 90 }}" class="pub-panel pub-card-hover flex min-h-[240px] flex-col justify-between gap-6 p-6 sm:p-7">
                    <div>
                        <div class="mb-4 flex gap-1 text-sm text-sun" aria-hidden="true">
                            @for ($star = 0; $star < 5; $star++)
                                <span>&#9733;</span>
                            @endfor
                        </div>
                        <blockquote class="font-display text-2xl font-extrabold leading-[1.2] tracking-tight text-ink sm:text-[30px]">“{{ $t->content }}”</blockquote>
                    </div>
                    <figcaption class="border-t border-[#edf0f6] pt-4 text-sm font-semibold text-ink/65">{{ $t->client_name }}</figcaption>
                </figure>
            @endforeach
        </div>
    @endif
</section>
@endsection
