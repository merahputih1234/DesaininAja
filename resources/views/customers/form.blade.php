@extends('layouts.internal')
@section('title', $customer ? 'Ubah pelanggan' : 'Tambah pelanggan')
@section('heading', $customer ? 'Ubah pelanggan' : 'Tambah pelanggan')
@section('content')
<form method="POST" action="{{ $customer ? route('customers.update', $customer->id) : route('customers.store') }}" class="max-w-xl space-y-5 rounded-xl border border-navy-100 bg-white p-6">
    @csrf @if ($customer) @method('PUT') @endif
    <div><label for="name" class="label">Nama</label><input id="name" name="name" value="{{ old('name', $customer?->name) }}" required maxlength="255" class="field">@error('name')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror</div>
    <div><label for="phone" class="label">WhatsApp</label><input id="phone" name="phone" value="{{ old('phone', $customer?->phone) }}" inputmode="tel" placeholder="081234567890" class="field">@error('phone')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror</div>
    <div><label for="segment" class="label">Jenis</label><select id="segment" name="segment" class="field">@foreach ($segments as $k => $l)<option value="{{ $k }}" @selected(old('segment', $customer?->segment ?? 'umum') === $k)>{{ $l }}</option>@endforeach</select>@error('segment')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror</div>
    <div><label for="notes" class="label">Catatan <span class="font-normal text-navy-500">(opsional)</span></label><textarea id="notes" name="notes" rows="3" maxlength="1000" class="field">{{ old('notes', $customer?->notes) }}</textarea>@error('notes')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror</div>
    <div class="flex gap-3"><button class="btn-primary">Simpan</button><a href="{{ route('customers.index') }}" class="btn-secondary">Batal</a></div>
</form>
@endsection
