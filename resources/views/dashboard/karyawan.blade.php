@extends('layouts.internal')
@use('App\Support\Site')
@section('title', 'Dashboard Karyawan')
@section('heading', 'Halo, ' . auth()->user()->name)
@section('content')
@php
    $progressPct = $totalThisMonthCount > 0 ? min(100, (int) round(($doneThisMonthCount / $totalThisMonthCount) * 100)) : 0;
    $deadlineChip = function ($order): array {
        if (! $order->deadline_at) {
            return ['Tanpa deadline', 'bg-[#EDF0F7] text-[#4A5778]'];
        }
        $days = now()->startOfDay()->diffInDays($order->deadline_at->copy()->startOfDay(), false);
        if ($days < 0) {
            return ['Terlambat ' . abs($days) . ' hari', 'bg-rose-100 text-rose-800'];
        }
        if ($days === 0) {
            return ['Deadline hari ini', 'bg-[#FFF1E0] text-[#8A3B00]'];
        }
        if ($days === 1) {
            return ['Deadline besok', 'bg-[#FFF1E0] text-[#8A3B00]'];
        }
        if ($days <= 5) {
            return [$days . ' hari lagi', 'bg-[#E8F6F8] text-[#07586B]'];
        }

        return [$order->deadline_at->translatedFormat('d M Y'), 'bg-[#E4F7EC] text-[#08603E]'];
    };
@endphp

<section class="relative mb-4 overflow-hidden rounded-[22px] bg-[#FEC93B] px-6 py-6 text-[#14214A] sm:px-7">
    <div class="pointer-events-none absolute -right-10 -top-16 size-56 rounded-full bg-[#FDB913] opacity-70"></div>
    <div class="relative flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="text-sm font-bold">Halo, {{ auth()->user()->name }}</div>
            <h1 class="mt-1 font-display text-[28px] font-extrabold leading-tight">Kamu punya {{ $activeOrderCount }} tugas aktif</h1>
        </div>
        <a href="{{ route('public.home') }}" class="inline-flex items-center gap-1.5 rounded-[12px] bg-white/85 px-3.5 py-2 text-xs font-extrabold text-[#14214A] transition-colors hover:bg-white">
            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
            Website utama
        </a>
    </div>

    <div class="relative mt-3.5 flex max-w-[440px] flex-wrap items-center gap-3">
        <div class="h-2.5 min-w-[160px] flex-1 overflow-hidden rounded-full bg-white">
            <div class="h-full rounded-full bg-[#14214A]" style="width: {{ $progressPct }}%"></div>
        </div>
        <strong class="text-[13px]">{{ $doneThisMonthCount }} dari {{ $totalThisMonthCount }} selesai bulan ini</strong>
    </div>
</section>

<div class="mb-4 grid gap-3.5 sm:grid-cols-3">
    <a href="{{ route('orders.index') }}" class="block rounded-[18px] bg-white p-5 shadow-[0_6px_20px_rgba(20,33,74,0.07)] transition-transform hover:-translate-y-0.5">
        <div class="text-[13px] text-[#4A5778]">Ditugaskan ke saya</div>
        <div class="mt-2 font-display text-[26px] font-extrabold tabular-nums text-[#14214A]">{{ $activeOrderCount }}</div>
        <div class="mt-1 text-xs font-bold text-[#1B6F7C]">Lihat pesanan saya →</div>
    </a>

    <div class="rounded-[18px] bg-white p-5 shadow-[0_6px_20px_rgba(20,33,74,0.07)]">
        <div class="text-[13px] text-[#4A5778]">Deadline minggu ini</div>
        <div class="mt-2 font-display text-[26px] font-extrabold tabular-nums text-[#B34700]">{{ $dueThisWeekCount }}</div>
        <div class="mt-1 text-xs text-[#4A5778]">Dalam 7 hari ke depan</div>
    </div>

    <div class="rounded-[18px] bg-white p-5 shadow-[0_6px_20px_rgba(20,33,74,0.07)]">
        <div class="text-[13px] text-[#4A5778]">Selesai bulan ini</div>
        <div class="mt-2 font-display text-[26px] font-extrabold tabular-nums text-[#0B7A4F]">{{ $doneThisMonthCount }}</div>
        <div class="mt-1 text-xs text-[#4A5778]">Total selesai: {{ $doneOrderCount }}</div>
    </div>
</div>

<div class="grid gap-3.5 lg:grid-cols-3">
    <div>
        <div class="mb-2.5 flex items-center justify-between">
            <span class="rounded-full bg-[#FFE3D0] px-3 py-1 text-xs font-extrabold text-[#8A3B00]">Desain</span>
            <span class="text-xs font-semibold text-[#4A5778]">{{ $kanbanOrders['desain']->count() }}</span>
        </div>
        <div class="space-y-3">
            @forelse ($kanbanOrders['desain'] as $o)
                @php [$dLabel, $dClass] = $deadlineChip($o); @endphp
                <a href="{{ route('orders.show', $o->id) }}" class="block rounded-[18px] border-t-[5px] border-[#FD8A4B] bg-white p-5 shadow-[0_6px_20px_rgba(20,33,74,0.07)] transition-transform hover:-translate-y-0.5">
                    <div class="font-extrabold text-[#14214A]">{{ $orderTitles[$o->id] ?? 'Pesanan desain' }}</div>
                    <div class="mt-1 mb-3.5 text-xs text-[#4A5778] tabular-nums">{{ $o->order_no }} · Pelanggan: {{ $o->customer?->name ?? '-' }}</div>
                    <span class="inline-block rounded-full px-3 py-1 text-xs font-bold {{ $dClass }}">{{ $dLabel }}</span>
                </a>
            @empty
                <div class="rounded-[18px] border border-dashed border-[#DDE3F0] bg-white/60 p-5 text-center text-xs text-[#4A5778]">Tidak ada tugas di tahap desain.</div>
            @endforelse
        </div>
    </div>

    <div>
        <div class="mb-2.5 flex items-center justify-between">
            <span class="rounded-full bg-[#D8F1F5] px-3 py-1 text-xs font-extrabold text-[#07586B]">Revisi &amp; QC</span>
            <span class="text-xs font-semibold text-[#4A5778]">{{ $kanbanOrders['revisi']->count() }}</span>
        </div>
        <div class="space-y-3">
            @forelse ($kanbanOrders['revisi'] as $o)
                @php [$dLabel, $dClass] = $deadlineChip($o); @endphp
                <a href="{{ route('orders.show', $o->id) }}" class="block rounded-[18px] border-t-[5px] border-[#72C1CB] bg-white p-5 shadow-[0_6px_20px_rgba(20,33,74,0.07)] transition-transform hover:-translate-y-0.5">
                    <div class="font-extrabold text-[#14214A]">{{ $orderTitles[$o->id] ?? 'Pesanan desain' }}</div>
                    <div class="mt-1 mb-3.5 text-xs text-[#4A5778] tabular-nums">{{ $o->order_no }} · Pelanggan: {{ $o->customer?->name ?? '-' }}</div>
                    <span class="inline-block rounded-full px-3 py-1 text-xs font-bold {{ $dClass }}">{{ $dLabel }}</span>
                </a>
            @empty
                <div class="rounded-[18px] border border-dashed border-[#DDE3F0] bg-white/60 p-5 text-center text-xs text-[#4A5778]">Tidak ada tugas revisi atau QC.</div>
            @endforelse
        </div>
    </div>

    <div>
        <div class="mb-2.5 flex items-center justify-between">
            <span class="rounded-full bg-[#DDF5E8] px-3 py-1 text-xs font-extrabold text-[#08603E]">Siap kirim</span>
            <span class="text-xs font-semibold text-[#4A5778]">{{ $kanbanOrders['siap_kirim']->count() }}</span>
        </div>
        <div class="space-y-3">
            @forelse ($kanbanOrders['siap_kirim'] as $o)
                @php
                    [$dLabel, $dClass] = $o->status === 'selesai'
                        ? ['Selesai', 'bg-[#E4F7EC] text-[#08603E]']
                        : $deadlineChip($o);
                @endphp
                <a href="{{ route('orders.show', $o->id) }}" class="block rounded-[18px] border-t-[5px] border-[#3DBE86] bg-white p-5 shadow-[0_6px_20px_rgba(20,33,74,0.07)] transition-transform hover:-translate-y-0.5">
                    <div class="font-extrabold text-[#14214A]">{{ $orderTitles[$o->id] ?? 'Pesanan desain' }}</div>
                    <div class="mt-1 mb-3.5 text-xs text-[#4A5778] tabular-nums">{{ $o->order_no }} · Pelanggan: {{ $o->customer?->name ?? '-' }}</div>
                    <span class="inline-block rounded-full px-3 py-1 text-xs font-bold {{ $dClass }}">{{ $dLabel }}</span>
                </a>
            @empty
                <div class="rounded-[18px] border border-dashed border-[#DDE3F0] bg-white/60 p-5 text-center text-xs text-[#4A5778]">Belum ada pesanan siap kirim.</div>
            @endforelse
        </div>
    </div>
</div>

<section class="mt-4 rounded-[18px] bg-white p-5 shadow-[0_6px_20px_rgba(20,33,74,0.07)]">
    <div class="mb-1 flex items-center justify-between">
        <div>
            <h2 class="font-display text-base font-extrabold text-[#14214A]">Pengajuan pengeluaran saya</h2>
            <p class="text-xs text-[#4A5778]">{{ $expenseCounts['pending'] ?? 0 }} menunggu · {{ $expenseCounts['approved'] ?? 0 }} disetujui · {{ $expenseCounts['rejected'] ?? 0 }} ditolak</p>
        </div>
        <a href="{{ route('finance.create') }}" class="rounded-[10px] bg-[#FEC93B] px-3.5 py-2 text-xs font-extrabold text-[#14214A] hover:bg-[#FDB913]">+ Ajukan baru</a>
    </div>
    <div class="mt-2 divide-y divide-[#EDF0F7]">
        @forelse ($myExpenses as $e)
            <div class="flex items-center justify-between gap-3 py-3 text-sm">
                <div class="min-w-0">
                    <p class="font-bold text-[#14214A]">{{ $e->expense_name ?? 'Pengeluaran' }}</p>
                    <p class="truncate text-xs text-[#4A5778]">{{ $e->txn_no }}@if ($e->description) · {{ $e->description }}@endif</p>
                </div>
                <div class="shrink-0 text-right">
                    <p class="font-extrabold tabular-nums text-[#14214A]">{{ Site::rupiah($e->amount) }}</p>
                    <p class="text-xs text-[#4A5778]">{{ ['approved' => 'Disetujui', 'pending' => 'Menunggu admin', 'rejected' => 'Ditolak'][$e->status] ?? $e->status }}</p>
                </div>
            </div>
        @empty
            <p class="py-5 text-center text-sm text-[#4A5778]">Belum ada pengajuan pengeluaran.</p>
        @endforelse
    </div>
</section>
@endsection
