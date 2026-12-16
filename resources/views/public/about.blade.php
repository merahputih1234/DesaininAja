@extends('layouts.public')
@use('App\Support\Site')
@section('title', 'Tentang kami')
@section('band_class', 'bg-cobalt text-white')

@section('page_header')
<header class="pub-page-hero">
    <div class="pub-page-hero-content grid items-center gap-6 lg:grid-cols-[minmax(0,1fr)_250px]">
        <div>
            <h1 class="pub-page-title">{{ Site::text('about_title') }}</h1>
            <div class="pub-page-subtitle max-w-[720px] space-y-3">{!! nl2br(e(Site::text('about_text'))) !!}</div>
        </div>
        <img
            src="{{ asset('images/desaininaja-mascot.png') }}"
            alt="Maskot utama DesaininAja"
            class="anim-float-soft mx-auto h-48 w-auto max-w-full object-contain sm:h-56 lg:h-[300px]"
            fetchpriority="high"
        >
    </div>
</header>
@endsection

@section('content')
<section class="pub-wrap py-10 sm:py-12">
    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 sm:gap-5 lg:grid-cols-4">
        @forelse ($teamMembers as $idx => $member)
            @php
                $initials = collect(preg_split('/\s+/', trim($member->name)) ?: [])
                    ->filter()
                    ->take(2)
                    ->map(fn ($part) => mb_substr($part, 0, 1))
                    ->implode('');
            @endphp
            <div data-reveal="scale" data-reveal-delay="{{ ($idx % 4) * 80 }}" class="pub-panel group overflow-hidden transition-transform duration-300 hover:-translate-y-1">
                @if ($member->avatar_path)
                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($member->avatar_path) }}" alt="Foto {{ $member->name }}" class="aspect-square w-full object-cover transition-transform duration-500 group-hover:scale-105">
                @else
                    <div class="flex aspect-square w-full items-center justify-center bg-gradient-to-br from-sun/60 to-aqua/25 font-display text-4xl font-extrabold text-cobalt" aria-hidden="true">{{ mb_strtoupper($initials ?: 'DA') }}</div>
                @endif
                <div class="p-3 sm:p-4">
                    <h2 class="font-display text-sm font-extrabold leading-tight tracking-tight text-ink sm:text-lg">{{ $member->name }}</h2>
                    <p class="mt-1 text-xs leading-relaxed text-ink/65 sm:text-sm">{{ $member->employee?->position ?: $member->role?->label }}</p>
                </div>
            </div>
        @empty
            <p class="pub-panel col-span-full p-6 text-sm text-ink/70">Profil anggota tim akan ditampilkan di sini.</p>
        @endforelse
    </div>
</section>
@endsection
