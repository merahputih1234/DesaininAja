@extends('layouts.internal')
@section('title', 'Pengaturan akun')
@section('heading', 'Pengaturan akun')
@section('content')
<div class="grid max-w-4xl gap-5">
    @if ($user->hasRole('sekretaris'))
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            Perubahan nama, email, dan kata sandi akan masuk antrean persetujuan Admin/Owner. Foto dan WhatsApp dapat diperbarui langsung.
        </div>
    @endif

    <section class="rounded-2xl border border-navy-100 bg-white p-6">
        <h2 class="font-display text-lg font-extrabold text-[#14214A]">Foto akun</h2>
        <div class="mt-4 flex flex-wrap items-center gap-5">
            @if ($photoUrl)
                <img src="{{ $photoUrl }}" alt="Foto {{ $user->name }}" class="size-24 rounded-full object-cover ring-2 ring-navy-100">
            @else
                <div class="flex size-24 items-center justify-center rounded-full bg-navy-100 font-display text-2xl font-extrabold text-[#14214A]" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</div>
            @endif
            <form method="POST" action="{{ route('profile.photo') }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-3">
                @csrf
                <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required class="field max-w-sm">
                <button class="btn-primary">Ganti foto</button>
                @error('photo')<p class="w-full text-sm text-rose-700">{{ $message }}</p>@enderror
            </form>
        </div>
        <p class="mt-3 text-xs text-navy-500">Format JPG, PNG, atau WEBP; ukuran maksimal 2 MB. Foto anggota aktif ditampilkan di halaman Tentang.</p>
    </section>

    <section class="rounded-2xl border border-navy-100 bg-white p-6">
        <h2 class="font-display text-lg font-extrabold text-[#14214A]">Nama, email, dan kata sandi</h2>
        <form method="POST" action="{{ route('profile.update') }}" class="mt-4 grid gap-4 sm:grid-cols-2" onsubmit="return confirm('Konfirmasi perubahan nama, email, atau kata sandi akun?')">
            @csrf
            @method('PUT')
            <div>
                <label for="name" class="label">Nama</label>
                <input id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="255" class="field">
                @error('name')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="email" class="label">Email login</label>
                <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required maxlength="255" class="field">
                @error('email')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="current_password" class="label">Kata sandi saat ini <span class="font-normal text-navy-500">(wajib untuk mengganti email/kata sandi)</span></label>
                <input id="current_password" name="current_password" type="password" autocomplete="current-password" class="field">
                @error('current_password')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="password" class="label">Kata sandi baru <span class="font-normal text-navy-500">(opsional)</span></label>
                <input id="password" name="password" type="password" autocomplete="new-password" class="field">
                @error('password')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="password_confirmation" class="label">Ulangi kata sandi baru</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="field">
            </div>
            <div class="flex items-end">
                <button class="btn-primary">Simpan perubahan akun</button>
            </div>
        </form>
        <p class="mt-3 text-xs text-navy-500">Kata sandi minimal 10 karakter dan mengandung huruf serta angka.</p>
    </section>

    <section class="rounded-2xl border border-navy-100 bg-white p-6">
        <h2 class="font-display text-lg font-extrabold text-[#14214A]">Nomor WhatsApp</h2>
        <form method="POST" action="{{ route('profile.whatsapp') }}" class="mt-4 flex flex-wrap items-end gap-3">
            @csrf
            <div class="w-full max-w-sm">
                <label for="whatsapp" class="label">Nomor WhatsApp</label>
                <input id="whatsapp" name="whatsapp" value="{{ old('whatsapp', $whatsapp) }}" inputmode="tel" placeholder="081234567890" class="field">
                @error('whatsapp')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
            </div>
            <button class="btn-primary">Simpan WhatsApp</button>
        </form>
        <p class="mt-3 text-xs text-navy-500">Perubahan nomor WhatsApp disimpan langsung.</p>
    </section>
</div>
@endsection
