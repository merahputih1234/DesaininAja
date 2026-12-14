@extends('layouts.internal')
@use('App\Support\Site')
@section('title', 'Dashboard Admin')
@section('heading', 'Dashboard Admin')
@section('content')
@php
    $userName = auth()->user()?->name ?? 'Admin';
    $initials = collect(preg_split('/\s+/', trim($userName)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
@endphp

<div class="mb-5 flex flex-wrap items-center justify-between gap-4">
    <div>
        <div class="text-[13px] font-medium text-[#4A5778]">{{ $userName }}</div>
        <h1 class="font-display text-[26px] font-extrabold leading-tight text-[#14214A]">Dashboard Admin</h1>
    </div>

    <div class="flex flex-wrap items-center gap-3">
        <form method="GET" action="{{ route('orders.index') }}" class="flex items-center">
            <input type="search" name="q" aria-label="Cari pesanan atau pelanggan" placeholder="Cari pesanan atau pelanggan"
                class="h-11 w-56 rounded-[12px] border-0 bg-white px-4 text-[13px] text-[#14214A] shadow-[0_4px_14px_rgba(20,33,74,0.07)] placeholder:text-[#4A5778] focus:outline-2 focus:outline-[#FEC93B] sm:w-[260px]">
        </form>
        <a href="{{ route('public.home') }}" class="inline-flex h-11 items-center gap-1.5 rounded-[12px] bg-white px-4 text-[13px] font-bold text-[#14214A] shadow-[0_4px_14px_rgba(20,33,74,0.07)] transition-colors hover:bg-[#FEC93B]" title="Kembali ke website utama">
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
            Web utama
        </a>
        @include('admin.notifications._bell')
        <div class="flex size-11 items-center justify-center rounded-full bg-[#14214A] text-sm font-extrabold text-[#FEC93B]" title="{{ $userName }}">{{ $initials ?: 'AD' }}</div>
    </div>
</div>

<section class="relative mb-4 overflow-hidden rounded-[22px] px-6 py-6 text-white sm:px-7" style="background: linear-gradient(110deg, #14214A, #1F3272);">
    <div class="pointer-events-none absolute -top-16 right-56 size-44 rounded-full bg-[#72C1CB] opacity-25"></div>
    <div class="relative flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="font-display text-xl font-extrabold">
                @if ($activeOrderCount === 0 && $pendingTxnCount === 0 && $newRequestCount === 0 && $pendingQrisCount === 0)
                    Hari ini semuanya terkendali
                @else
                    Pantau ringkasan operasional hari ini
                @endif
            </h2>
            <p class="mt-1 text-sm text-[#C9D3EC]">
                @if ($activeOrderCount === 0 && $pendingTxnCount === 0 && $newRequestCount === 0 && $pendingQrisCount === 0)
                    Tidak ada pesanan berjalan dan tidak ada pengajuan pending.
                @else
                    {{ $activeOrderCount }} pesanan berjalan · {{ $newRequestCount }} permintaan baru · {{ $pendingQrisCount }} bukti QRIS pending · {{ $pendingTxnCount }} pengajuan pending.
                @endif
            </p>
        </div>
        <div class="relative flex flex-wrap gap-2.5">
            <a href="{{ route('orders.create') }}" class="rounded-[12px] bg-[#FEC93B] px-[18px] py-3 text-sm font-extrabold text-[#14214A] transition-colors hover:bg-[#FDB913]">+ Buat pesanan</a>
            <a href="{{ route('admin.accounts.create') }}" class="rounded-[12px] bg-[#2A3F7E] px-[18px] py-3 text-sm font-extrabold text-white transition-colors hover:bg-[#354E96]">+ Akun karyawan</a>
            <a href="{{ route('admin.content.edit') }}" class="rounded-[12px] bg-[#2A3F7E] px-[18px] py-3 text-sm font-extrabold text-white transition-colors hover:bg-[#354E96]">Edit isi web utama</a>
            <a href="{{ route('finance.index') }}" class="rounded-[12px] bg-[#2A3F7E] px-[18px] py-3 text-sm font-extrabold text-white transition-colors hover:bg-[#354E96]">Buka buku kas</a>
        </div>
    </div>
</section>

<div class="grid gap-3.5 sm:grid-cols-2 xl:grid-cols-4">
    <div class="rounded-[18px] bg-white p-5 shadow-[0_6px_20px_rgba(20,33,74,0.07)]">
        <div class="flex size-[38px] items-center justify-center rounded-[12px] bg-[#FEC93B]">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#14214A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="6" width="18" height="13" rx="3"/><path d="M16 12h5"/></svg>
        </div>
        <p class="mt-2.5 text-[13px] text-[#4A5778]">Saldo kas</p>
        <p class="mt-1.5 font-display text-[26px] font-extrabold tabular-nums text-[#14214A]">{{ Site::rupiah($summary['cash']) }}</p>
        <p class="mt-0.5 text-xs text-[#4A5778]">Laba bersih total: {{ Site::rupiah($summary['profit']) }}</p>
    </div>

    <div class="rounded-[18px] bg-white p-5 shadow-[0_6px_20px_rgba(20,33,74,0.07)]">
        <div class="flex size-[38px] items-center justify-center rounded-[12px] bg-[#72C1CB]">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#14214A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 17l6-6 4 4 8-8"/></svg>
        </div>
        <p class="mt-2.5 text-[13px] text-[#4A5778]">Pendapatan bulan ini</p>
        <p class="mt-1.5 font-display text-[26px] font-extrabold tabular-nums text-[#0B7A4F]">{{ Site::rupiah($monthSummary['revenue']) }}</p>
        <p class="mt-0.5 text-xs text-[#4A5778]">Pengeluaran: {{ Site::rupiah($monthSummary['expense']) }}</p>
    </div>

    <a href="{{ route('orders.index') }}" class="block rounded-[18px] bg-white p-5 shadow-[0_6px_20px_rgba(20,33,74,0.07)] transition-transform hover:-translate-y-0.5">
        <div class="flex size-[38px] items-center justify-center rounded-[12px] bg-[#FD8A4B]">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#14214A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8l8-4 8 4v8l-8 4-8-4z"/></svg>
        </div>
        <p class="mt-2.5 text-[13px] text-[#4A5778]">Pesanan berjalan</p>
        <p class="mt-1.5 font-display text-[26px] font-extrabold tabular-nums text-[#14214A]">{{ $activeOrderCount }}</p>
        <p class="mt-0.5 text-xs font-bold text-[#1B6F7C]">Lihat daftar pesanan →</p>
    </a>

    <div class="rounded-[18px] bg-white p-5 shadow-[0_6px_20px_rgba(20,33,74,0.07)]">
        <div class="flex size-[38px] items-center justify-center rounded-[12px] bg-[#DAE4F2]">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#14214A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 8v5M12 17h.01"/><circle cx="12" cy="12" r="9"/></svg>
        </div>
        <p class="mt-2.5 text-[13px] text-[#4A5778]">Perlu tindakan</p>
        <div class="mt-2.5 space-y-1 text-sm font-bold">
            <a href="{{ route('admin.requests.index') }}" class="block text-[#1B6F7C] hover:underline">{{ $newRequestCount }} permintaan website baru</a>
            <a href="{{ route('orders.index', ['qris' => 'pending']) }}" @class([
                'block hover:underline',
                'text-amber-700' => $pendingQrisCount > 0,
                'text-[#4A5778] font-semibold' => $pendingQrisCount === 0,
            ])>{{ $pendingQrisCount }} bukti bayar QRIS pending</a>
            <a href="{{ route('finance.index', ['status' => 'pending']) }}" class="block text-[#B34700] hover:underline">{{ $pendingTxnCount }} pengajuan keuangan pending</a>
        </div>
    </div>
</div>

<div class="mt-3.5 grid gap-3.5 lg:grid-cols-[1.1fr_1fr]">
    <section class="flex flex-col rounded-[18px] bg-white p-5 shadow-[0_6px_20px_rgba(20,33,74,0.07)]">
        <div class="flex items-center justify-between gap-2">
            <h2 class="font-display text-base font-extrabold text-[#14214A]">Pendapatan 7 hari</h2>
            <span class="text-xs font-semibold tabular-nums text-[#4A5778]">Total: {{ Site::rupiah($sevenDaysRevenue['sum']) }}</span>
        </div>

        <div class="mt-5 flex h-[210px] items-end gap-3.5 border-b-2 border-[#EDF0F7] px-1.5">
            @foreach ($sevenDaysRevenue['days'] as $d)
                <div class="flex h-full flex-1 flex-col items-center justify-end" title="{{ $d['date'] }}: {{ Site::rupiah($d['amount']) }}">
                    <div @class([
                        'w-full rounded-t-[10px] transition-all',
                        'bg-[#FEC93B]' => $d['is_peak'],
                        'bg-[#DAE4F2]' => ! $d['is_peak'],
                    ]) style="height: {{ $d['height_pct'] }}%"></div>
                </div>
            @endforeach
        </div>
        <div class="flex gap-3.5 px-1.5 pt-2 text-center text-xs text-[#4A5778]">
            @foreach ($sevenDaysRevenue['days'] as $d)
                <span @class(['flex-1', 'font-bold text-[#14214A]' => $d['is_today']])>{{ $d['label'] }}</span>
            @endforeach
        </div>
    </section>

    <section class="rounded-[18px] bg-white p-5 shadow-[0_6px_20px_rgba(20,33,74,0.07)]">
        <div class="mb-1 flex items-center justify-between">
            <h2 class="font-display text-base font-extrabold text-[#14214A]">Transaksi terbaru</h2>
            <a href="{{ route('finance.index') }}" class="text-[13px] font-bold text-[#1B6F7C] hover:underline">Lihat semua →</a>
        </div>
        <div class="divide-y divide-[#EDF0F7]">
            @forelse ($recentTransactions as $t)
                <div class="flex items-center justify-between gap-3 py-3 text-sm">
                    <div class="min-w-0">
                        <p class="truncate font-bold text-[#14214A]">{{ $t->category_name }}@if ($t->expense_name) <span class="font-normal text-[#4A5778]">({{ $t->expense_name }})</span>@endif</p>
                        <p class="truncate text-xs text-[#4A5778]">
                            {{ $t->order_no ?: $t->txn_no }} · {{ ['approved' => 'Disetujui', 'pending' => 'Menunggu', 'rejected' => 'Ditolak'][$t->status] ?? $t->status }}
                            @if ($t->description) · {{ $t->description }}@endif
                        </p>
                    </div>
                    <span @class(['shrink-0 font-extrabold tabular-nums', 'text-[#0B7A4F]' => $t->direction === 'in', 'text-rose-700' => $t->direction === 'out'])>
                        {{ $t->direction === 'in' ? '+' : '-' }}{{ Site::rupiah($t->amount) }}
                    </span>
                </div>
            @empty
                <p class="py-10 text-center text-sm text-[#4A5778]">Belum ada transaksi tercatat.</p>
            @endforelse
        </div>
    </section>
</div>

<section class="mt-3.5 rounded-[18px] bg-white p-5 shadow-[0_6px_20px_rgba(20,33,74,0.07)]">
    <div class="mb-1 flex items-center justify-between">
        <h2 class="font-display text-base font-extrabold text-[#14214A]">Pesanan terdekat</h2>
        <a href="{{ route('orders.index') }}" class="text-[13px] font-bold text-[#1B6F7C] hover:underline">Semua pesanan →</a>
    </div>
    <div class="divide-y divide-[#EDF0F7]">
        @forelse ($upcomingOrders as $o)
            <div class="flex items-center justify-between gap-3 py-3 text-sm">
                <div class="min-w-0">
                    <a href="{{ route('orders.show', $o->id) }}" class="font-bold text-[#1B6F7C] hover:underline tabular-nums">{{ $o->order_no }}</a>
                    @if ($o->is_express)<span class="ml-1.5 rounded-full bg-[#FFE3D0] px-2 py-0.5 text-[11px] font-bold text-[#8A3B00]">Express</span>@endif
                    <p class="truncate text-xs text-[#4A5778]">{{ $o->customer?->name ?? '-' }} · {{ $o->designer?->name ?? 'Belum ada desainer' }}</p>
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

<section class="mt-3.5 rounded-[18px] bg-white p-5 shadow-[0_6px_20px_rgba(20,33,74,0.07)]">
    <div class="mb-2 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="font-display text-base font-extrabold text-[#14214A]">Riwayat pesanan ({{ $historyOrderCount }})</h2>
            <p class="text-xs text-[#4A5778]">Pesanan selesai, dibatalkan, atau data historis. Menghapus riwayat tidak mengubah catatan kas.</p>
        </div>
        @if ($historyOrderCount > 0)
            <form method="POST" action="{{ route('orders.clear-history') }}" onsubmit="return confirm('Hapus semua {{ $historyOrderCount }} riwayat pesanan dari daftar? Catatan kas keuangan tetap aman.');">
                @csrf
                <button type="submit" class="cursor-pointer rounded-[10px] border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-extrabold text-rose-700 transition-colors hover:bg-rose-600 hover:text-white">
                    Hapus semua riwayat
                </button>
            </form>
        @endif
    </div>
    <div class="divide-y divide-[#EDF0F7]">
        @forelse ($historyOrders as $h)
            <div class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('orders.show', $h->id) }}" class="font-bold text-[#1B6F7C] hover:underline tabular-nums">{{ $h->order_no }}</a>
                        @include('orders._badge', ['status' => $h->status])
                        @if ($h->is_historical)<span class="rounded bg-slate-100 px-1.5 py-0.5 text-[11px] font-semibold text-slate-600">historis</span>@endif
                    </div>
                    <p class="mt-0.5 truncate text-xs text-[#4A5778]">{{ $h->customer?->name ?? '-' }} · {{ Site::rupiah($h->total_price) }} · {{ $h->ordered_at?->translatedFormat('d M Y') ?? '-' }}</p>
                </div>
                <form method="POST" action="{{ route('orders.destroy', $h->id) }}" onsubmit="return confirm('Hapus riwayat pesanan {{ $h->order_no }}? Catatan kas tetap aman.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="cursor-pointer rounded-[10px] border border-rose-200 px-3 py-1.5 text-xs font-bold text-rose-700 transition-colors hover:bg-rose-600 hover:text-white">
                        Hapus
                    </button>
                </form>
            </div>
        @empty
            <p class="py-6 text-center text-sm text-[#4A5778]">Belum ada riwayat pesanan selesai atau dibatalkan.</p>
        @endforelse
    </div>
</section>
@endsection
