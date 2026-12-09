@extends('layouts.internal')
@section('title', $service->exists ? 'Ubah layanan' : 'Tambah layanan')
@section('heading', $service->exists ? 'Ubah layanan' : 'Tambah layanan')
@section('content')
<form method="POST" action="{{ $service->exists ? route('admin.services.update', $service) : route('admin.services.store') }}" class="max-w-2xl space-y-5 rounded-xl border border-navy-100 bg-white p-6">
    @csrf @if ($service->exists) @method('PUT') @endif
    <div>
        <label for="name" class="label">Nama layanan</label>
        <input id="name" name="name" value="{{ old('name', $service->name) }}" required maxlength="255" class="field">
        @error('name')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
    </div>
    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="price_min" class="label">Harga minimal (Rp)</label>
            <input id="price_min" name="price_min" type="number" min="0" step="1000" value="{{ old('price_min', $service->price_min) }}" required class="field tabular-nums">
            @error('price_min')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="price_max" class="label">Harga maksimal (Rp) <span class="font-normal text-navy-500">(kosong = sama dengan minimal)</span></label>
            <input id="price_max" name="price_max" type="number" min="0" step="1000" value="{{ old('price_max', $service->price_max) }}" class="field tabular-nums">
            @error('price_max')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
        </div>
    </div>
    <div>
        <label for="description" class="label">Deskripsi singkat <span class="font-normal text-navy-500">(kosong = teks bawaan)</span></label>
        <textarea id="description" name="description" rows="3" maxlength="1000" class="field">{{ old('description', $service->description) }}</textarea>
        @error('description')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
    </div>
    <div class="grid gap-5 sm:grid-cols-3">
        <div>
            <label for="sort_order" class="label">Urutan</label>
            <input id="sort_order" name="sort_order" type="number" min="0" value="{{ old('sort_order', $service->sort_order) }}" required class="field">
            @error('sort_order')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="is_addon" class="label">Jenis</label>
            <select id="is_addon" name="is_addon" class="field">
                <option value="0" @selected(! old('is_addon', $service->is_addon))>Layanan utama</option>
                <option value="1" @selected(old('is_addon', $service->is_addon))>Tambahan (seperti Express)</option>
            </select>
        </div>
        <div>
            <label for="is_active" class="label">Status</label>
            <select id="is_active" name="is_active" class="field">
                <option value="1" @selected(old('is_active', $service->is_active))>Aktif</option>
                <option value="0" @selected(! old('is_active', $service->is_active))>Nonaktif</option>
            </select>
        </div>
    </div>
    <div class="flex gap-3">
        <button class="btn-primary">Simpan</button>
        <a href="{{ route('admin.services.index') }}" class="btn-secondary">Batal</a>
    </div>
</form>
@endsection
