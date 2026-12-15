@extends('layouts.internal')
@use('App\Models\OrderRequest')
@section('title', 'Permintaan website')
@section('heading', 'Permintaan dari website')
@section('content')
@php
    $badge = ['baru' => 'bg-cyan-100 text-cyan-900', 'dihubungi' => 'bg-amber-100 text-amber-900', 'dijadikan_pesanan' => 'bg-emerald-100 text-emerald-900', 'ditolak' => 'bg-slate-200 text-slate-700'];
@endphp
<div class="flex flex-wrap gap-2 text-sm">
    <a href="{{ route('admin.requests.index') }}" @class(['rounded-full border px-3 py-1', 'border-navy-900 bg-navy-900 text-white' => ! $status, 'border-navy-100 bg-white' => $status])>Semua</a>
    @foreach (OrderRequest::STATUSES as $key => $label)
        <a href="{{ route('admin.requests.index', ['status' => $key]) }}" @class(['rounded-full border px-3 py-1', 'border-navy-900 bg-navy-900 text-white' => $status === $key, 'border-navy-100 bg-white' => $status !== $key])>{{ $label }} ({{ $counts[$key] ?? 0 }})</a>
    @endforeach
</div>

<div class="mt-6 overflow-x-auto rounded-xl border border-navy-100 bg-white">
    <table class="w-full text-left text-sm">
        <thead class="border-b border-navy-100 bg-navy-50 text-navy-700">
            <tr><th class="px-4 py-3 font-medium">Nomor</th><th class="px-4 py-3 font-medium">Pemesan</th><th class="px-4 py-3 font-medium">Layanan</th><th class="px-4 py-3 font-medium">Deadline</th><th class="px-4 py-3 font-medium">Status</th><th class="px-4 py-3 font-medium">Masuk</th><th class="px-4 py-3 font-medium">Aksi</th></tr>
        </thead>
        <tbody class="divide-y divide-navy-100">
            @forelse ($requests as $r)
                <tr class="hover:bg-navy-50">
                    <td class="px-4 py-3 font-semibold tabular-nums"><a href="{{ route('admin.requests.show', $r) }}" class="text-cyan-700 hover:underline">{{ $r->request_no }}</a></td>
                    <td class="px-4 py-3">{{ $r->name }}<span class="block text-xs text-navy-500">{{ OrderRequest::CUSTOMER_TYPES[$r->customer_type] ?? $r->customer_type }}</span></td>
                    <td class="px-4 py-3">{{ $r->service_name ?? 'Belum dipilih' }}@if ($r->is_express) <span class="ml-1 rounded bg-rose-100 px-1.5 text-xs text-rose-800">express</span>@endif</td>
                    <td class="px-4 py-3 tabular-nums">{{ $r->deadline?->translatedFormat('d M Y') ?? '-' }}</td>
                    <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $badge[$r->status] ?? '' }}">{{ OrderRequest::STATUSES[$r->status] ?? $r->status }}</span></td>
                    <td class="px-4 py-3 tabular-nums text-navy-500">{{ $r->created_at->translatedFormat('d M Y H:i') }}</td>
                    <td class="px-4 py-3">
                        @if ($r->status === 'ditolak')
                            <form method="POST" action="{{ route('admin.requests.destroy', $r) }}" onsubmit="return confirm('Hapus permintaan yang ditolak ini? Tindakan ini tidak dapat dibatalkan.')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-rose-700 hover:underline">Hapus</button>
                            </form>
                        @else
                            <span class="text-navy-400">-</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-4 py-10 text-center text-navy-500">Belum ada permintaan. Permintaan dari form pemesanan website akan muncul di sini.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $requests->links() }}</div>
@endsection
