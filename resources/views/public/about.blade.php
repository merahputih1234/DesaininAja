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
<section class="pub-wrap py-12">
    <div class="grid grid-cols-[repeat(auto-fit,minmax(220px,1fr))] gap-6">
        @forelse ($teamMembers as $idx => $member)
            @php
                $initials = collect(preg_split('/\s+/', trim($member->name)) ?: [])
                    ->filter()
                    ->take(2)
                    ->map(fn ($part) => mb_substr($part, 0, 1))
                    ->implode('');
            @endphp
            <div data-reveal="scale" data-reveal-delay="{{ ($idx % 5) * 80 }}" class="group">
                @if ($member->avatar_path)
                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($member->avatar_path) }}" alt="Foto {{ $member->name }}" class="pub-card-hover aspect-square w-full rounded-[20px] object-cover">
                @else
                    <div class="pub-card-hover flex aspect-square w-full items-center justify-center rounded-[20px] bg-sun font-display text-4xl font-extrabold text-ink" aria-hidden="true">{{ mb_strtoupper($initials ?: 'DA') }}</div>
                @endif
                <h2 class="mt-4 font-display text-xl font-extrabold tracking-tight">{{ $member->name }}</h2>
                <p class="mt-1 text-sm leading-relaxed text-ink/80">{{ $member->employee?->position ?: $member->role?->label }}</p>
            </div>
        @empty
            <p class="text-sm text-ink/70">Profil anggota tim akan ditampilkan di sini.</p>
        @endforelse
    </div>
</section>
@endsection
