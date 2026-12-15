@extends('layouts.internal')
@section('title', $account ? 'Ubah akun' : 'Tambah akun')
@section('heading', $account ? 'Ubah akun: ' . $account->name : 'Tambah akun')
@section('content')
<form method="POST" enctype="multipart/form-data" action="{{ $account ? route('admin.accounts.update', $account) : route('admin.accounts.store') }}" class="max-w-2xl space-y-5 rounded-2xl border border-navy-100 bg-white p-6">
    @csrf
    @if ($account)
        @method('PUT')
    @endif

    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="name" class="label">Nama lengkap</label>
            <input id="name" name="name" value="{{ old('name', $account?->name) }}" required maxlength="255" placeholder="Contoh: Budi Santoso" class="field">
            @error('name')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="email" class="label">Email login</label>
            <input id="email" name="email" type="email" value="{{ old('email', $account?->email) }}" required maxlength="255" placeholder="nama@desaininaja.com" class="field">
            @error('email')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="role" class="label">Peran akun</label>
            <select id="role" name="role" class="field">
                @foreach ($roles as $r)
                    <option value="{{ $r->name }}" @selected(old('role', $account?->role?->name ?? 'karyawan') === $r->name)>{{ $r->label }}</option>
                @endforeach
            </select>
            @error('role')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="position" class="label">Jabatan / Tugas <span class="font-normal text-navy-500">(opsional untuk Admin)</span></label>
            <input id="position" name="position" value="{{ old('position', $account?->employee?->position ?? ($account ? '' : 'Desainer grafis')) }}" maxlength="100" placeholder="Contoh: Desainer grafis" class="field">
            @error('position')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="phone" class="label">No. WhatsApp <span class="font-normal text-navy-500">(opsional)</span></label>
            <input id="phone" name="phone" value="{{ old('phone', $account?->whatsapp ?? $account?->employee?->phone) }}" inputmode="tel" placeholder="081234567890" class="field">
            @error('phone')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="is_active" class="label">Status akun</label>
            <select id="is_active" name="is_active" class="field">
                <option value="1" @selected((string) old('is_active', $account ? (int) $account->is_active : 1) === '1')>Aktif (bisa login)</option>
                <option value="0" @selected((string) old('is_active', $account ? (int) $account->is_active : 1) === '0')>Nonaktif (akses dicabut)</option>
            </select>
            @error('is_active')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
        </div>
    </div>

    <div>
        <label for="photo" class="label">Foto akun <span class="font-normal text-navy-500">(opsional, JPG/PNG/WEBP maks. 2 MB)</span></label>
        <div class="flex flex-wrap items-center gap-4">
            @if ($account?->avatar_path)
                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($account->avatar_path) }}" alt="Foto {{ $account->name }}" class="size-16 rounded-full object-cover">
                <label class="inline-flex items-center gap-2 text-sm font-semibold text-rose-700">
                    <input type="checkbox" name="remove_photo" value="1" @checked(old('remove_photo')) class="size-4 accent-rose-700">
                    Hapus foto profil saat menyimpan
                </label>
            @endif
            <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp" class="field max-w-md">
        </div>
        <p class="mt-1 text-xs text-navy-500">Pilih foto baru untuk mengganti foto saat ini, atau centang opsi hapus untuk mengosongkannya.</p>
        @error('photo')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
        @error('remove_photo')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
    </div>

    <div class="rounded-xl border border-navy-100 bg-navy-50/60 p-4">
        <p class="text-sm font-bold text-[#14214A]">
            {{ $account ? 'Reset kata sandi (opsional)' : 'Kata sandi awal' }}
        </p>
        <p class="mt-0.5 text-xs text-[#4A5778]">
            {{ $account ? 'Biarkan kosong jika tidak ingin mengganti kata sandi akun ini.' : 'Minimal 10 karakter, mengandung huruf dan angka.' }}
        </p>
        <div class="mt-3 grid gap-4 sm:grid-cols-2">
            <div>
                <label for="password" class="label">Kata sandi {{ $account ? 'baru' : '' }}</label>
                <input id="password" name="password" type="password" @if (! $account) required @endif autocomplete="new-password" class="field">
                @error('password')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="password_confirmation" class="label">Ulangi kata sandi</label>
                <input id="password_confirmation" name="password_confirmation" type="password" @if (! $account) required @endif autocomplete="new-password" class="field">
            </div>
        </div>
    </div>

    <div class="flex flex-wrap gap-3">
        <button class="rounded-[12px] bg-[#FEC93B] px-5 py-3 text-sm font-extrabold text-[#14214A] transition-colors hover:bg-[#FDB913]">
            {{ $account ? 'Simpan perubahan' : 'Buat akun' }}
        </button>
        <a href="{{ route('admin.accounts.index') }}" class="btn-secondary">Batal</a>
    </div>
</form>
@endsection
