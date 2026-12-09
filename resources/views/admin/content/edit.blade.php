@extends('layouts.internal')
@section('title', 'Kontak dan teks halaman')
@section('heading', 'Kontak dan teks halaman')
@section('content')
<form method="POST" action="{{ route('admin.content.update') }}" class="max-w-2xl space-y-5 rounded-xl border border-navy-100 bg-white p-6">
    @csrf @method('PUT')
    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="whatsapp" class="label">Nomor WhatsApp</label>
            <input id="whatsapp" name="whatsapp" value="{{ old('whatsapp', $values['whatsapp']) }}" inputmode="tel" placeholder="081234567890" class="field">
            <p class="mt-1 text-xs text-navy-500">Kosong = tombol WhatsApp disembunyikan.</p>
            @error('whatsapp')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="instagram" class="label">Akun Instagram</label>
            <input id="instagram" name="instagram" value="{{ old('instagram', $values['instagram']) }}" placeholder="desainin_.aja" class="field">
            @error('instagram')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="email" class="label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $values['email']) }}" class="field">
            @error('email')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="city" class="label">Kota</label>
            <input id="city" name="city" value="{{ old('city', $values['city']) }}" required maxlength="60" class="field">
            @error('city')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
        </div>
    </div>
    <div>
        <label for="about_text" class="label">Teks halaman Tentang Kami <span class="font-normal text-navy-500">(kosong = teks bawaan)</span></label>
        <textarea id="about_text" name="about_text" rows="6" maxlength="2000" class="field">{{ old('about_text', $values['about_text']) }}</textarea>
        @error('about_text')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
    </div>
    <button class="btn-primary">Simpan</button>
</form>
@endsection
