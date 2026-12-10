@extends('layouts.internal')
@use('App\Support\Site')
@section('title', 'Pengajuan pengeluaran')
@section('heading', 'Pengajuan pengeluaran saya')
@section('content')
<a href="{{ route('finance.create') }}" class="btn-primary">Ajukan pengeluaran</a>
<div class="mt-6 overflow-x-auto rounded-xl border border-navy-100 bg-white">
    <table class="w-full text-left text-sm">
        <thead class="border-b border-navy-100 bg-navy-50 text-navy-700"><tr><th class="px-4 py-3 font-medium">Nomor</th><th class="px-4 py-3 font-medium">Tanggal</th><th class="px-4 py-3 font-medium">Keterangan</th><th class="px-4 py-3 text-right font-medium">Nominal</th><th class="px-4 py-3 font-medium">Status</th></tr></thead>
        <tbody class="divide-y divide-navy-100">
            @forelse ($rows as $r)
                <tr>
                    <td class="px-4 py-3 font-semibold tabular-nums">{{ $r->txn_no }}</td>
                    <td class="px-4 py-3 tabular-nums">{{ $r->transaction_date ? \Illuminate\Support\Carbon::parse($r->transaction_date)->translatedFormat('d M Y') : '-' }}</td>
                    <td class="px-4 py-3">{{ $r->expense_name }}<span class="block text-xs text-navy-500">{{ $r->description }}</span></td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ Site::rupiah($r->amount) }}</td>
                    <td class="px-4 py-3"><span @class(['rounded-full px-2 py-0.5 text-xs font-medium', 'bg-emerald-100 text-emerald-900' => $r->status === 'approved', 'bg-amber-100 text-amber-900' => $r->status === 'pending', 'bg-slate-200 text-slate-700' => $r->status === 'rejected'])>{{ ['approved' => 'Disetujui', 'pending' => 'Menunggu admin', 'rejected' => 'Ditolak'][$r->status] ?? $r->status }}</span></td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-10 text-center text-navy-500">Belum ada pengajuan.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $rows->links() }}</div>
@endsection
