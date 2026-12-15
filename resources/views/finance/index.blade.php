@extends('layouts.internal')
@use('App\Support\Site')
@section('title', 'Keuangan')
@section('heading', 'Keuangan')
@section('content')
@php
    $monthNames = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
        7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    $periodQuery = array_filter([
        'period' => $period !== 'all' ? $period : null,
        'month'  => $period === 'monthly' ? $month : null,
        'year'   => $period !== 'all' ? $year : null,
    ]);
    $exportUrl = route('finance.export', ['period' => $period, 'month' => $month, 'year' => $year]);
@endphp

<div class="rounded-xl border border-navy-100 bg-white p-4">
    <form method="GET" action="{{ route('finance.index') }}" class="flex flex-wrap items-end gap-3">
        @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
        <div>
            <label for="period" class="block text-xs font-medium text-navy-600">Periode laporan</label>
            <select id="period" name="period" class="field mt-1" onchange="this.form.submit()">
                <option value="all" @selected($period === 'all')>Semua periode</option>
                <option value="monthly" @selected($period === 'monthly')>Bulanan</option>
                <option value="yearly" @selected($period === 'yearly')>Tahunan</option>
            </select>
        </div>
        @if ($period === 'monthly')
            <div>
                <label for="month" class="block text-xs font-medium text-navy-600">Bulan</label>
                <select id="month" name="month" class="field mt-1">
                    @foreach ($monthNames as $mNum => $mLabel)
                        <option value="{{ $mNum }}" @selected($month === $mNum)>{{ $mLabel }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        @if ($period !== 'all')
            <div>
                <label for="year" class="block text-xs font-medium text-navy-600">Tahun</label>
                <select id="year" name="year" class="field mt-1">
                    @foreach ($availableYears as $yOpt)
                        <option value="{{ $yOpt }}" @selected($year === $yOpt)>{{ $yOpt }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn-secondary py-2.5">Tampilkan</button>
        @endif
        <a href="{{ $exportUrl }}" class="btn-primary ml-auto inline-flex items-center gap-2">
            Export Excel (.xlsx)
        </a>
    </form>
    <p class="mt-2 text-xs text-navy-500">
        Menampilkan: <span class="font-semibold text-navy-800">{{ $periodLabel }}</span>
        @if (($summary['undated_rows_excluded'] ?? 0) > 0)
            · {{ $summary['undated_rows_excluded'] }} transaksi historis tanpa tanggal tidak masuk filter periode ini.
        @endif
    </p>
</div>

<div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    @foreach ([['Pendapatan', $summary['revenue'], 'text-emerald-700'], ['Pengeluaran', $summary['expense'], 'text-rose-700'], ['Laba bersih', $summary['profit'], 'text-navy-900'], ['Saldo kas', $summary['cash'], 'text-navy-900']] as [$label, $value, $color])
        <div class="rounded-xl border border-navy-100 bg-white p-5">
            <p class="text-sm text-navy-500">{{ $label }}</p>
            <p class="mt-1 font-display text-2xl font-extrabold tabular-nums {{ $color }}">{{ Site::rupiah($value) }}</p>
        </div>
    @endforeach
</div>
<p class="mt-2 text-xs text-navy-500">Angka dihitung dari buku kas yang sudah disetujui. Modal dan penarikan pemilik tidak masuk pendapatan atau pengeluaran.</p>

<div class="mt-6 flex flex-wrap items-center gap-2 text-sm">
    <a href="{{ route('finance.index', $periodQuery) }}" @class(['rounded-full border px-3 py-1', 'border-navy-900 bg-navy-900 text-white' => ! $status, 'border-navy-100 bg-white' => $status])>Semua</a>
    <a href="{{ route('finance.index', ['status' => 'pending'] + $periodQuery) }}" @class(['rounded-full border px-3 py-1', 'border-navy-900 bg-navy-900 text-white' => $status === 'pending', 'border-navy-100 bg-white' => $status !== 'pending'])>Menunggu persetujuan ({{ $pending }})</a>
    <a href="{{ route('finance.index', ['status' => 'approved'] + $periodQuery) }}" @class(['rounded-full border px-3 py-1', 'border-navy-900 bg-navy-900 text-white' => $status === 'approved', 'border-navy-100 bg-white' => $status !== 'approved'])>Disetujui</a>
    <a href="{{ route('finance.index', ['status' => 'rejected'] + $periodQuery) }}" @class(['rounded-full border px-3 py-1', 'border-navy-900 bg-navy-900 text-white' => $status === 'rejected', 'border-navy-100 bg-white' => $status !== 'rejected'])>Ditolak</a>
    <a href="{{ route('finance.create') }}" class="btn-primary ml-auto">{{ $isAdmin ? 'Catat transaksi' : 'Catat pengeluaran' }}</a>
</div>
@error('transaction')<p class="mt-3 text-sm text-rose-700" role="alert">{{ $message }}</p>@enderror
@error('payment')<p class="mt-3 text-sm text-rose-700" role="alert">{{ $message }}</p>@enderror
@error('reason')<p class="mt-3 text-sm text-rose-700" role="alert">{{ $message }}</p>@enderror

<div class="mt-4 overflow-x-auto rounded-xl border border-navy-100 bg-white">
    <table class="w-full text-left text-sm">
        <thead class="border-b border-navy-100 bg-navy-50 text-navy-700">
            <tr><th class="px-4 py-3 font-medium">Nomor</th><th class="px-4 py-3 font-medium">Tanggal</th><th class="px-4 py-3 font-medium">Keterangan</th><th class="px-4 py-3 text-right font-medium">Masuk</th><th class="px-4 py-3 text-right font-medium">Keluar</th><th class="px-4 py-3 font-medium">Status</th><th class="px-4 py-3"></th></tr>
        </thead>
        <tbody class="divide-y divide-navy-100">
            @forelse ($rows as $r)
                <tr @class(['bg-amber-50/50' => $r->status === 'pending'])>
                    <td class="whitespace-nowrap px-4 py-3 font-semibold tabular-nums">{{ $r->txn_no }}</td>
                    <td class="whitespace-nowrap px-4 py-3 tabular-nums">{{ $r->transaction_date ? \Illuminate\Support\Carbon::parse($r->transaction_date)->translatedFormat('d M Y') : 'Tanggal belum diverifikasi' }}</td>
                    <td class="px-4 py-3">
                        {{ $r->category_name }}@if ($r->expense_name) <span class="text-navy-500">({{ $r->expense_name }})</span>@endif
                        <span class="block text-xs text-navy-500">{{ $r->description }}@if ($r->order_no) · <a href="{{ route('orders.index', ['q' => $r->order_no]) }}" class="text-cyan-700 hover:underline">{{ $r->order_no }}</a>@endif @if ($r->creator_name) · {{ $r->creator_name }}@endif</span>
                        @if ($r->proof_path)<a href="{{ route('finance.proof', $r->id) }}" class="text-xs text-cyan-700 hover:underline" target="_blank" rel="noopener">Lihat bukti</a>@endif
                    </td>
                    <td class="px-4 py-3 text-right tabular-nums text-emerald-700">{{ $r->direction === 'in' ? Site::rupiah($r->amount) : '' }}</td>
                    <td class="px-4 py-3 text-right tabular-nums text-rose-700">{{ $r->direction === 'out' ? Site::rupiah($r->amount) : '' }}</td>
                    <td class="whitespace-nowrap px-4 py-3">
                        <span @class(['rounded-full px-2 py-0.5 text-xs font-medium', 'bg-emerald-100 text-emerald-900' => $r->status === 'approved', 'bg-amber-100 text-amber-900' => $r->status === 'pending', 'bg-slate-200 text-slate-700' => $r->status === 'rejected'])>{{ ['approved' => 'Disetujui', 'pending' => 'Menunggu', 'rejected' => 'Ditolak'][$r->status] ?? $r->status }}</span>
                        @if ($r->reverses_id)<span class="ml-1 text-xs text-navy-500">pembalik</span>@elseif (isset($reversed[$r->id]))<span class="ml-1 text-xs text-navy-500">sudah dibalik</span>@endif
                    </td>
                    <td class="px-4 py-3 text-right">
                        @if ($canManageHistory && $r->is_historical)
                            <div class="flex justify-end gap-3">
                                <a href="{{ route('finance.edit', $r->id) }}" class="text-cyan-700 hover:underline">Ubah</a>
                                <form method="POST" action="{{ route('finance.destroy', $r->id) }}" onsubmit="return confirm('Hapus riwayat transaksi ini? Tindakan ini tidak dapat dibatalkan.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-rose-700 hover:underline">Hapus</button>
                                </form>
                            </div>
                        @elseif ($isAdmin && $r->status === 'pending')
                            <div class="flex justify-end gap-3">
                                <form method="POST" action="{{ route('finance.approve', $r->id) }}">@csrf<button class="text-emerald-700 hover:underline">Setujui</button></form>
                                <form method="POST" action="{{ route('finance.reject', $r->id) }}" onsubmit="return confirm('Tolak pengajuan ini?')">@csrf<button class="text-rose-700 hover:underline">Tolak</button></form>
                            </div>
                        @elseif ($isAdmin && $r->status === 'approved' && ! $r->reverses_id && ! isset($reversed[$r->id]))
                            <details class="text-left">
                                <summary class="cursor-pointer text-right text-cyan-700 hover:underline">Balik</summary>
                                <form method="POST" action="{{ route('finance.reverse', $r->id) }}" class="mt-2 w-56 space-y-2" onsubmit="return confirm('Balik transaksi ini? Baris asli tetap tersimpan.')">
                                    @csrf
                                    <input name="reason" required maxlength="200" placeholder="Alasan pembalikan" class="field mt-0" aria-label="Alasan pembalikan {{ $r->txn_no }}">
                                    <button class="btn-secondary w-full py-2">Balik transaksi</button>
                                </form>
                            </details>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-4 py-10 text-center text-navy-500">Belum ada transaksi{{ $status ? ' dengan status ini' : '' }}.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $rows->links() }}</div>
@endsection
