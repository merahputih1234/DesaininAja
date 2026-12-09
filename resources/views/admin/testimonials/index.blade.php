@extends('layouts.internal')
@section('title', 'Testimoni')
@section('heading', 'Testimoni')
@section('content')
<a href="{{ route('admin.testimonials.create') }}" class="btn-primary">Tambah testimoni</a>
<div class="mt-6 space-y-4">
    @forelse ($testimonials as $t)
        <article class="rounded-xl border border-navy-100 bg-white p-5">
            <p class="font-display text-xl font-extrabold">“{{ $t->content }}”</p>
            <p class="mt-2 text-sm text-navy-700">{{ $t->client_name }}</p>
            <div class="mt-3 flex flex-wrap items-center gap-4 text-sm">
                <span @class(['rounded-full px-2 py-0.5 text-xs font-medium', 'bg-emerald-100 text-emerald-900' => $t->is_published, 'bg-slate-200 text-slate-700' => ! $t->is_published])>{{ $t->is_published ? 'Tampil di website' : 'Disembunyikan' }}</span>
                <a href="{{ route('admin.testimonials.edit', $t) }}" class="text-cyan-700 hover:underline">Ubah</a>
                <form method="POST" action="{{ route('admin.testimonials.destroy', $t) }}" onsubmit="return confirm('Hapus testimoni ini?')">@csrf @method('DELETE')<button class="text-rose-700 hover:underline">Hapus</button></form>
            </div>
        </article>
    @empty
        <p class="text-navy-500">Belum ada testimoni.</p>
    @endforelse
</div>
@endsection
