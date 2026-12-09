@extends('layouts.internal')
@section('title', $testimonial->exists ? 'Ubah testimoni' : 'Tambah testimoni')
@section('heading', $testimonial->exists ? 'Ubah testimoni' : 'Tambah testimoni')
@section('content')
<form method="POST" action="{{ $testimonial->exists ? route('admin.testimonials.update', $testimonial) : route('admin.testimonials.store') }}" class="max-w-2xl space-y-5 rounded-xl border border-navy-100 bg-white p-6">
    @csrf @if ($testimonial->exists) @method('PUT') @endif
    <div>
        <label for="client_name" class="label">Nama klien dan usahanya</label>
        <input id="client_name" name="client_name" value="{{ old('client_name', $testimonial->client_name) }}" required maxlength="255" class="field">
        @error('client_name')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="content" class="label">Isi testimoni</label>
        <textarea id="content" name="content" rows="4" required maxlength="1000" class="field">{{ old('content', $testimonial->content) }}</textarea>
        <p class="mt-1 text-xs text-navy-500">Tulis persis seperti yang disampaikan klien. Jangan mengarang atau memperbaiki kutipan.</p>
        @error('content')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="is_published" class="label">Tampilan di website</label>
        <select id="is_published" name="is_published" class="field">
            <option value="0" @selected(! old('is_published', $testimonial->is_published))>Disembunyikan</option>
            <option value="1" @selected(old('is_published', $testimonial->is_published))>Tampil</option>
        </select>
    </div>
    <div class="flex gap-3">
        <button class="btn-primary">Simpan</button>
        <a href="{{ route('admin.testimonials.index') }}" class="btn-secondary">Batal</a>
    </div>
</form>
@endsection
