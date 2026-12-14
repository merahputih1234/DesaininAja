@extends('layouts.internal')
@use('App\Support\Site')
@section('title', 'Dashboard Bendahara')
@section('heading', 'Dashboard Bendahara')
@section('content')
<div class="mb-5 flex flex-wrap items-center justify-between gap-4">
    <div>
        <div class="text-[13px] font-medium text-[#4A5778]">{{ auth()->user()?->name }}</div>
        <h1 class="font-display text-[26px] font-extrabold leading-tight text-[#14214A]">Dashboard Bendahara</h1>
    </div>
    <div class="flex flex-wrap gap-2.5">
        <a href="{{ route('finance.create') }}" class="rounded-[12px] bg-[#FEC93B] px-4 py-2.5 text-sm font-extrabold text-[#14214A] hover:bg-[#FDB913]">+ Catat pengeluaran</a>
        <a href="{{ route('public.home') }}" class="inline-flex items-center gap-1.5 rounded-[12px] bg-white px-4 py-2.5 text-sm font-bold text-[#14214A] shadow-[0_4px_14px_rgba(20,33,74,0.07)] hover:bg-[#EDF0F7]">Web utama</a>
    </div>
</div>

<div class="grid gap-3.5 sm:grid-cols-2 xl:grid-cols-4">
    <div class="rounded-[18px] bg-white p-5 shadow-[0_6px_20px_rgba(20,33,74,0.07)]">
        <p class="text-[13px] text-[#4A5778]">Saldo kas</p>
        <p class="mt-2 font-display text-[26px] font-extrabold tabular-nums text-[#14214A]">{{ Site::rupiah($summary['cash']) }}</p>
        <p class="mt-1 text-xs text-[#4A5778]">Laba bersih total: {{ Site::rupiah($summary['profit']) }}</p>
    </div>
    <div class="rounded-[18px] bg-white p-5 shadow-[0_6px_20px_rgba(20,33,74,0.07)]">
        <p class="text-[13px] text-[#4A5778]">Pendapatan bulan ini</p>
        <p class="mt-2 font-display text-[26px] font-extrabold tabular-nums text-[#0B7A4F]">{{ Site::rupiah($monthSummary['revenue']) }}</p>
        <p class="mt-1 text-xs text-[#4A5778]">Total: {{ Site::rupiah($summary['revenue']) }}</p>
    </div>
    <div class="rounded-[18px] bg-white p-5 shadow-[0_6px_20px_rgba(20,33,74,0.07)]">
        <p class="text-[13px] text-[#4A5778]">Pengeluaran bulan ini</p>
        <p class="mt-2 font-display text-[26px] font-extrabold tabular-nums text-rose-700">{{ Site::rupiah($monthSummary['expense']) }}</p>
        <p class="mt-1 text-xs text-[#4A5778]">Total: {{ Site::rupiah($summary['expense']) }}</p>
    </div>
    <a href="{{ route('finance.index', ['status' => 'pending']) }}" class="block rounded-[18px] bg-white p-5 shadow-[0_6px_20px_rgba(20,33,74,0.07)] transition-transform hover:-translate-y-0.5">
        <p class="text-[13px] text-[#4A5778]">Perlu tindakan</p>
        <p class="mt-2 font-display text-[26px] font-extrabold tabular-nums text-[#B34700]">{{ $pendingTxnCount + $pendingQrisCount }}</p>
        <p class="mt-1 text-xs font-bold text-[#1B6F7C]">{{ $pendingTxnCount }} pengajuan · {{ $pendingQrisCount }} bukti QRIS →</p>
    </a>
</div>

@if ($pendingQrisCount > 0)
    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-[16px] border border-amber-300 bg-amber-50 px-5 py-3.5 text-sm text-amber-950">
        <div>
            <span class="font-extrabold">{{ $pendingQrisCount }} bukti pembayaran QRIS</span> menunggu verifikasi dari pelanggan.
        </div>
        <a href="{{ route('orders.index', ['qris' => 'pending']) }}" class="rounded-[10px] bg-[#14214A] px-3.5 py-2 text-xs font-extrabold text-[#FEC93B] hover:bg-[#1F3272]">Verifikasi sekarang →</a>
    </div>
@endif

<div class="mt-4 grid gap-3.5 lg:grid-cols-2">
    <section class="rounded-[18px] bg-white p-5 shadow-[0_6px_20px_rgba(20,33,74,0.07)]">
        <div class="mb-1 flex items-center justify-between">
            <h2 class="font-display text-base font-extrabold text-[#14214A]">Transaksi terbaru</h2>
            <a href="{{ route('finance.create') }}" class="text-[13px] font-bold text-[#1B6F7C] hover:underline">+ Catat pengeluaran</a>
        </div>
        <div class="divide-y divide-[#EDF0F7]">
            @forelse ($recentTransactions as $t)
                <div class="flex items-center justify-between gap-3 py-3 text-sm">
                    <div class="min-w-0">
                        <p class="font-bold text-[#14214A]">{{ $t->category_name }}@if ($t->expense_name) <span class="font-normal text-[#4A5778]">({{ $t->expense_name }})</span>@endif</p>
                        <p class="truncate text-xs text-[#4A5778]">{{ $t->txn_no }}@if ($t->order_no) · {{ $t->order_no }}@endif @if ($t->description) · {{ $t->description }}@endif</p>
                    </div>
                    <div class="shrink-0 text-right">
                        <p @class(['font-extrabold tabular-nums', 'text-[#0B7A4F]' => $t->direction === 'in', 'text-rose-700' => $t->direction === 'out'])>
                            {{ $t->direction === 'in' ? '+' : '-' }}{{ Site::rupiah($t->amount) }}
                        </p>
                        <p class="text-xs text-[#4A5778]">{{ ['approved' => 'Disetujui', 'pending' => 'Menunggu', 'rejected' => 'Ditolak'][$t->status] ?? $t->status }}</p>
                    </div>
                </div>
            @empty
                <p class="py-6 text-center text-sm text-[#4A5778]">Belum ada transaksi tercatat.</p>
            @endforelse
        </div>
    </section>

    <section class="rounded-[18px] bg-white p-5 shadow-[0_6px_20px_rgba(20,33,74,0.07)]">
        <div class="mb-1 flex items-center justify-between">
            <h2 class="font-display text-base font-extrabold text-[#14214A]">Pesanan berjalan ({{ $activeOrderCount }})</h2>
            <a href="{{ route('orders.index') }}" class="text-[13px] font-bold text-[#1B6F7C] hover:underline">Semua pesanan →</a>
        </div>
        <div class="divide-y divide-[#EDF0F7]">
            @forelse ($upcomingOrders as $o)
                <div class="flex items-center justify-between gap-3 py-3 text-sm">
                    <div class="min-w-0">
                        <a href="{{ route('orders.show', $o->id) }}" class="font-bold text-[#1B6F7C] hover:underline tabular-nums">{{ $o->order_no }}</a>
                        <p class="truncate text-xs text-[#4A5778]">{{ $o->customer?->name ?? '-' }} · {{ Site::rupiah($o->total_price) }}</p>
                    </div>
                    <div class="shrink-0 text-right">
                        @include('orders._badge', ['status' => $o->status])
                        <p class="mt-1 text-xs tabular-nums text-[#4A5778]">{{ $o->deadline_at?->translatedFormat('d M Y') ?? 'Tanpa deadline' }}</p>
                    </div>
                </div>
            @empty
                <p class="py-6 text-center text-sm text-[#4A5778]">Tidak ada pesanan yang sedang berjalan.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
