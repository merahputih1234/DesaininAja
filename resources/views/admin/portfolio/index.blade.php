@extends('layouts.internal')
@section('title', 'Portofolio')
@section('heading', 'Portofolio')
@section('content')
<a href="{{ route('admin.portfolio.create') }}" class="btn-primary">Tambah karya</a>
<div class="mt-6 grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
    @forelse ($items as $item)
        <article class="overflow-hidden rounded-xl border border-navy-100 bg-white">
            @if ($item->image_path)
                <img src="{{ asset('storage/' . $item->image_path) }}" alt="{{ $item->title }}" class="aspect-[4/3] w-full object-cover" loading="lazy">
            @else
                <div class="flex aspect-[4/3] items-center justify-center bg-navy-50 text-sm text-navy-500">Belum ada gambar</div>
            @endif
            <div class="p-4">
                <h2 class="font-semibold">{{ $item->title }}</h2>
                <p class="text-sm text-navy-500">{{ $item->category ?? 'Tanpa kategori' }} · urutan {{ $item->sort_order }}</p>
                <p class="mt-2"><span @class(['rounded-full px-2 py-0.5 text-xs font-medium', 'bg-emerald-100 text-emerald-900' => $item->is_published, 'bg-slate-200 text-slate-700' => ! $item->is_published])>{{ $item->is_published ? 'Tampil di website' : 'Disembunyikan' }}</span></p>
                <div class="mt-3 flex gap-4 text-sm">
                    <a href="{{ route('admin.portfolio.edit', $item) }}" class="text-cyan-700 hover:underline">Ubah</a>
                    <form method="POST" action="{{ route('admin.portfolio.destroy', $item) }}" onsubmit="return confirm('Hapus karya ini beserta gambarnya?')">@csrf @method('DELETE')<button class="text-rose-700 hover:underline">Hapus</button></form>
                </div>
            </div>
        </article>
    @empty
        <p class="text-navy-500">Belum ada karya.</p>
    @endforelse
</div>
@endsection
