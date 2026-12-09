@extends('layouts.internal')
@section('title', $item->exists ? 'Ubah karya' : 'Tambah karya')
@section('heading', $item->exists ? 'Ubah karya' : 'Tambah karya')
@section('content')
<form method="POST" enctype="multipart/form-data" action="{{ $item->exists ? route('admin.portfolio.update', $item) : route('admin.portfolio.store') }}" class="max-w-2xl space-y-5 rounded-xl border border-navy-100 bg-white p-6">
    @csrf @if ($item->exists) @method('PUT') @endif
    <div>
        <label for="title" class="label">Judul karya</label>
        <input id="title" name="title" value="{{ old('title', $item->title) }}" required maxlength="255" class="field">
        @error('title')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
    </div>
    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="category" class="label">Kategori <span class="font-normal text-navy-500">(opsional)</span></label>
            <input id="category" name="category" value="{{ old('category', $item->category) }}" maxlength="40" placeholder="Poster, Banner, CV" class="field">
            @error('category')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="sort_order" class="label">Urutan</label>
            <input id="sort_order" name="sort_order" type="number" min="0" value="{{ old('sort_order', $item->sort_order) }}" required class="field">
            @error('sort_order')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
        </div>
    </div>
    <div>
        <label for="description" class="label">Keterangan <span class="font-normal text-navy-500">(opsional)</span></label>
        <textarea id="description" name="description" rows="3" maxlength="1000" class="field">{{ old('description', $item->description) }}</textarea>
        @error('description')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="image" class="label">Gambar <span class="font-normal text-navy-500">(JPG, PNG, atau WEBP, maksimal 2 MB)</span></label>
        @if ($item->image_path)<img src="{{ asset('storage/' . $item->image_path) }}" alt="" class="mt-2 h-32 rounded-lg object-cover">@endif
        <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" @if (! $item->exists) required @endif class="field">
        @error('image')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="is_published" class="label">Tampilan di website</label>
        <select id="is_published" name="is_published" class="field">
            <option value="0" @selected(! old('is_published', $item->is_published))>Disembunyikan</option>
            <option value="1" @selected(old('is_published', $item->is_published))>Tampil</option>
        </select>
        <p class="mt-1 text-xs text-navy-500">Pastikan klien mengizinkan karyanya ditampilkan sebelum memilih Tampil.</p>
    </div>
    <div class="flex gap-3">
        <button class="btn-primary">Simpan</button>
        <a href="{{ route('admin.portfolio.index') }}" class="btn-secondary">Batal</a>
    </div>
</form>
@endsection
