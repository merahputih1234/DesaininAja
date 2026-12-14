@extends('layouts.internal')
@use('App\Services\OrderService')
@use('App\Support\Site')
@section('title', 'Pesanan')
@section('heading', auth()->user()->hasRole('karyawan') ? 'Pesanan saya' : 'Pesanan')
@section('content')
<div class="flex flex-wrap items-center justify-between gap-3">
    <form method="GET" class="flex gap-2">
        @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
        <label for="q" class="sr-only">Cari pesanan</label>
        <input id="q" name="q" value="{{ $search }}" placeholder="Nomor atau nama pelanggan" class="field mt-0 w-64">
        <button class="btn-secondary">Cari</button>
    </form>
    @if (auth()->user()->hasRole('admin'))<a href="{{ route('orders.create') }}" class="btn-primary">Buat pesanan</a>@endif
</div>

<div class="mt-4 flex flex-wrap gap-2 text-sm">
    <a href="{{ route('orders.index', array_filter(['q' => $search])) }}" @class(['rounded-full border px-3 py-1', 'border-navy-900 bg-navy-900 text-white' => ! $status && ! $qrisPending, 'border-navy-100 bg-white' => $status || $qrisPending])>Semua ({{ $counts->sum() }})</a>
    @if ($canSeePrice && ($pendingQrisCount > 0 || $qrisPending))
        <a href="{{ route('orders.index', array_filter(['qris' => 'pending', 'q' => $search])) }}" @class([
            'rounded-full border px-3 py-1 font-semibold',
            'border-amber-600 bg-amber-500 text-white' => $qrisPending,
            'border-amber-300 bg-amber-50 text-amber-900 hover:bg-amber-100' => ! $qrisPending,
        ])>QRIS pending ({{ $pendingQrisCount }})</a>
    @endif
    @foreach (OrderService::STATUSES as $key => $label)
        @if (($counts[$key] ?? 0) > 0)
            <a href="{{ route('orders.index', array_filter(['status' => $key, 'q' => $search])) }}" @class(['rounded-full border px-3 py-1', 'border-navy-900 bg-navy-900 text-white' => $status === $key && ! $qrisPending, 'border-navy-100 bg-white' => $status !== $key || $qrisPending])>{{ $label }} ({{ $counts[$key] }})</a>
        @endif
    @endforeach
</div>

<div class="mt-6 overflow-x-auto rounded-xl border border-navy-100 bg-white">
    <table class="w-full text-left text-sm">
        <thead class="border-b border-navy-100 bg-navy-50 text-navy-700">
            <tr><th class="px-4 py-3 font-medium">Nomor</th><th class="px-4 py-3 font-medium">Pelanggan</th><th class="px-4 py-3 font-medium">Desainer</th><th class="px-4 py-3 font-medium">Deadline</th><th class="px-4 py-3 font-medium">Status</th>@if ($canSeePrice)<th class="px-4 py-3 text-right font-medium">Total</th>@endif</tr>
        </thead>
        <tbody class="divide-y divide-navy-100">
            @forelse ($orders as $o)
                <tr class="hover:bg-navy-50">
                    <td class="px-4 py-3 font-semibold tabular-nums">
                        <a href="{{ route('orders.show', $o->id) }}" class="text-cyan-700 hover:underline">{{ $o->order_no }}</a>
                        @if ($o->is_express)<span class="ml-1 rounded bg-rose-100 px-1.5 text-xs text-rose-800">express</span>@endif
                        @if ($canSeePrice && ($o->pending_qris_count ?? 0) > 0)<span class="ml-1 rounded bg-amber-100 px-1.5 py-0.5 text-xs font-bold text-amber-900">QRIS pending</span>@endif
                    </td>
                    <td class="px-4 py-3">{{ $o->customer?->name }}</td>
                    <td class="px-4 py-3">{{ $designerName[$o->designer_id] ?? '-' }}</td>
                    <td class="px-4 py-3 tabular-nums">{{ $o->deadline_at?->translatedFormat('d M Y') ?? '-' }}</td>
                    <td class="px-4 py-3">@include('orders._badge', ['status' => $o->status])</td>
                    @if ($canSeePrice)<td class="px-4 py-3 text-right tabular-nums">{{ Site::rupiah($o->total_price) }}</td>@endif
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-10 text-center text-navy-500">Belum ada pesanan{{ $status || $search ? ' yang cocok dengan filter' : '' }}.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $orders->links() }}</div>
@endsection
