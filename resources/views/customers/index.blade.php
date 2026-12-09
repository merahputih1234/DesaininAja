@extends('layouts.internal')
@use('App\Support\Site')
@section('title', 'Pelanggan')
@section('heading', 'Pelanggan')
@section('content')
<div class="flex flex-wrap items-center justify-between gap-3">
    <form method="GET" class="flex gap-2">
        <label for="q" class="sr-only">Cari pelanggan</label>
        <input id="q" name="q" value="{{ $search }}" placeholder="Nama atau nomor WhatsApp" class="field mt-0 w-64">
        <button class="btn-secondary">Cari</button>
    </form>
    @if ($canWrite)<a href="{{ route('customers.create') }}" class="btn-primary">Tambah pelanggan</a>@endif
</div>
<div class="mt-6 overflow-x-auto rounded-xl border border-navy-100 bg-white">
    <table class="w-full text-left text-sm">
        <thead class="border-b border-navy-100 bg-navy-50 text-navy-700"><tr><th class="px-4 py-3 font-medium">Nama</th><th class="px-4 py-3 font-medium">WhatsApp</th><th class="px-4 py-3 font-medium">Jenis</th><th class="px-4 py-3 text-right font-medium">Pesanan</th><th class="px-4 py-3 font-medium">Terakhir</th><th class="px-4 py-3"></th></tr></thead>
        <tbody class="divide-y divide-navy-100">
            @forelse ($customers as $c)
                <tr>
                    <td class="px-4 py-3 font-medium"><a href="{{ route('orders.index', ['q' => $c->name]) }}" class="text-cyan-700 hover:underline">{{ $c->name }}</a></td>
                    <td class="px-4 py-3 tabular-nums">{{ $c->phone ? '+' . $c->phone : '-' }}</td>
                    <td class="px-4 py-3">{{ $segments[$c->segment] ?? $c->segment }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ $c->orders_count }}</td>
                    <td class="px-4 py-3 tabular-nums text-navy-500">{{ $c->last_order ? \Illuminate\Support\Carbon::parse($c->last_order)->translatedFormat('d M Y') : '-' }}</td>
                    <td class="px-4 py-3 text-right">@if ($canWrite)<a href="{{ route('customers.edit', $c->id) }}" class="text-cyan-700 hover:underline">Ubah</a>@endif</td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-10 text-center text-navy-500">Belum ada pelanggan{{ $search ? ' yang cocok' : '' }}.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $customers->links() }}</div>
@endsection
