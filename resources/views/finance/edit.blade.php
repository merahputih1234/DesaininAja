@extends('layouts.internal')
@section('title', 'Edit riwayat transaksi')
@section('heading', 'Edit riwayat transaksi')
@section('content')
<form method="POST" enctype="multipart/form-data" action="{{ route('finance.update', $transaction) }}" class="max-w-2xl space-y-5 rounded-xl border border-navy-100 bg-white p-6">
    @csrf
    @method('PUT')

    <div class="rounded-lg bg-amber-50 p-3 text-sm text-amber-900">
        Hanya riwayat transaksi historis yang dapat diedit. Transaksi live tetap permanen dan harus dikoreksi melalui pembalikan.
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="category_id" class="label">Jenis transaksi</label>
            <select id="category_id" name="category_id" required class="field">
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) old('category_id', $transaction->category_id) === (string) $category->id)>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
            @error('category_id')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="expense_category_id" class="label">Kategori pengeluaran</label>
            <select id="expense_category_id" name="expense_category_id" class="field">
                <option value="">Tidak digunakan</option>
                @foreach ($expenseCategories as $category)
                    <option value="{{ $category->id }}" @selected((string) old('expense_category_id', $transaction->expense_category_id) === (string) $category->id)>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
            @error('expense_category_id')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="transaction_date" class="label">Tanggal</label>
            <input id="transaction_date" name="transaction_date" type="date" max="{{ now()->toDateString() }}" value="{{ old('transaction_date', $transaction->transaction_date?->toDateString()) }}" class="field">
            <p class="mt-1 text-xs text-navy-500">Kosongkan bila tanggal historis belum diketahui.</p>
            @error('transaction_date')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="amount" class="label">Nominal (Rp)</label>
            <input id="amount" name="amount" type="number" min="1" max="100000000" step="1" value="{{ old('amount', $transaction->amount) }}" required class="field tabular-nums">
            @error('amount')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="method" class="label">Metode</label>
            <select id="method" name="method" class="field">
                <option value="">Tidak dicatat</option>
                @foreach ($methods as $key => $label)
                    <option value="{{ $key }}" @selected(old('method', $transaction->method) === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="counterparty" class="label">Dibayarkan kepada <span class="font-normal text-navy-500">(opsional)</span></label>
            <input id="counterparty" name="counterparty" value="{{ old('counterparty', $transaction->counterparty) }}" maxlength="255" class="field">
        </div>
    </div>

    <div>
        <label for="description" class="label">Keterangan</label>
        <textarea id="description" name="description" rows="3" maxlength="500" required class="field">{{ old('description', $transaction->description) }}</textarea>
        @error('description')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
    </div>

    @if ($transaction->proof_path)
        <p class="text-sm text-navy-600">
            Bukti saat ini:
            <a href="{{ route('finance.proof', $transaction->id) }}" target="_blank" rel="noopener" class="text-cyan-700 underline">Lihat bukti</a>
        </p>
    @endif

    <div>
        <label for="proof" class="label">Bukti pembayaran/pengeluaran <span class="font-normal text-navy-500">(JPG, PNG, WEBP, atau PDF, maksimal 5 MB)</span></label>
        <input id="proof" name="proof" type="file" accept="image/jpeg,image/png,image/webp,application/pdf" class="field">
        <p class="mt-1 text-xs text-navy-500">Unggah file baru untuk mengganti bukti saat ini.</p>
        @error('proof')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
    </div>

    <div class="flex gap-3">
        <button type="submit" class="btn-primary">Simpan perubahan</button>
        <a href="{{ route('finance.index') }}" class="btn-secondary">Batal</a>
    </div>
</form>
@endsection
