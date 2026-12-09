@extends('layouts.public')
@section('title', 'Testimoni')
@section('content')
<section class="mx-auto max-w-4xl px-5 pt-14">
    <h1 class="font-display text-4xl font-extrabold">Testimoni</h1>
    <p class="mt-4 text-navy-700">Rata-rata kepuasan 4,7 dari 5, dari 3 klien yang mengisi penilaian.</p>
    @forelse ($testimonials as $t)
        <figure class="mt-10 border-l-4 border-cyan-500 pl-6">
            <blockquote class="font-display text-3xl font-extrabold">“{{ $t->content }}”</blockquote>
            <figcaption class="mt-3 text-sm text-navy-700"><strong class="text-navy-900">{{ $t->client_name }}</strong></figcaption>
        </figure>
    @empty
        <p class="mt-10 text-navy-700">Testimoni akan tampil setelah ditambahkan tim.</p>
    @endforelse
</section>
@endsection
