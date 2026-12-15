@extends('layouts.internal')
@section('title', $isKaryawan ? 'Ajukan pengeluaran' : 'Catat transaksi')
@section('heading', $isKaryawan ? 'Ajukan pengeluaran' : 'Catat transaksi')
@section('content')
@if ($isKaryawan)
    <p class="mb-4 max-w-2xl rounded-lg bg-amber-50 p-3 text-sm text-amber-900">Pengajuan baru masuk ke kas setelah disetujui admin.</p>
@endif
<form method="POST" enctype="multipart/form-data" action="{{ route('finance.store') }}" class="max-w-2xl space-y-5 rounded-xl border border-navy-100 bg-white p-6">
    @csrf
    <input type="hidden" name="_once" value="{{ old('_once', (string) \Illuminate\Support\Str::uuid()) }}">
    @error('_once')<p class="text-sm text-rose-700">{{ $message }}</p>@enderror
    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="category" class="label">Jenis</label>
            <select id="category" name="category" class="field">@foreach ($kinds as $k => $l)<option value="{{ $k }}" @selected(old('category', 'expense') === $k)>{{ $l }}</option>@endforeach</select>
            @error('category')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="expense_category_id" class="label">Kategori pengeluaran</label>
            <select id="expense_category_id" name="expense_category_id" class="field">
                <option value="">Pilih kategori</option>
                @foreach ($categories as $c)<option value="{{ $c->id }}" @selected((string) old('expense_category_id') === (string) $c->id)>{{ $c->name }}</option>@endforeach
            </select>
            @error('expense_category_id')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="transaction_date" class="label">Tanggal</label>
            <input id="transaction_date" name="transaction_date" type="date" max="{{ now()->toDateString() }}" value="{{ old('transaction_date', now()->toDateString()) }}" required class="field">
            @error('transaction_date')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="amount" class="label">Nominal (Rp)</label>
            <input id="amount" name="amount" type="number" min="1" step="1" value="{{ old('amount') }}" required class="field tabular-nums">
            @error('amount')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="method" class="label">Metode</label>
            <select id="method" name="method" class="field"><option value="">Tidak dicatat</option>@foreach ($methods as $k => $l)<option value="{{ $k }}" @selected(old('method') === $k)>{{ $l }}</option>@endforeach</select>
        </div>
        <div>
            <label for="counterparty" class="label">Dibayarkan kepada <span class="font-normal text-navy-500">(opsional)</span></label>
            <input id="counterparty" name="counterparty" value="{{ old('counterparty') }}" maxlength="255" class="field">
        </div>
    </div>
    <div>
        <label for="description" class="label">Keterangan</label>
        <textarea id="description" name="description" rows="3" maxlength="500" required class="field">{{ old('description') }}</textarea>
        @error('description')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="proof" class="label">Bukti pengeluaran <span class="font-normal text-navy-500">({{ $isKaryawan ? 'wajib; ' : '' }}JPG, PNG, WEBP, atau PDF, maksimal 5 MB)</span></label>
        <input id="proof" name="proof" type="file" accept="image/jpeg,image/png,image/webp,application/pdf" @required($isKaryawan) class="field">
        @error('proof')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
    </div>
    <div class="flex gap-3">
        <button class="btn-primary">{{ $isKaryawan ? 'Kirim pengajuan' : 'Simpan' }}</button>
        <a href="{{ $isKaryawan ? route('finance.mine') : route('finance.index') }}" class="btn-secondary">Batal</a>
    </div>
</form>
@endsection
