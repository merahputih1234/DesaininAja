@extends('layouts.internal')
@section('title', 'Notifikasi Admin')
@section('heading', 'Notifikasi Admin')
@section('content')
<div class="flex flex-wrap items-center justify-between gap-3">
    <div class="flex flex-wrap gap-2 text-sm">
        <a href="{{ route('admin.notifications.index') }}" @class([
            'rounded-full border px-3.5 py-1.5 font-semibold',
            'border-[#14214A] bg-[#14214A] text-white' => $type === '',
            'border-[#DDE3F0] bg-white text-[#14214A] hover:bg-[#EDF0F7]' => $type !== '',
        ])>Semua</a>
        <a href="{{ route('admin.notifications.index', ['type' => 'order']) }}" @class([
            'rounded-full border px-3.5 py-1.5 font-semibold',
            'border-[#14214A] bg-[#14214A] text-white' => $type === 'order',
            'border-[#DDE3F0] bg-white text-[#14214A] hover:bg-[#EDF0F7]' => $type !== 'order',
        ])>Pesanan masuk</a>
        <a href="{{ route('admin.notifications.index', ['type' => 'payment']) }}" @class([
            'rounded-full border px-3.5 py-1.5 font-semibold',
            'border-[#14214A] bg-[#14214A] text-white' => $type === 'payment',
            'border-[#DDE3F0] bg-white text-[#14214A] hover:bg-[#EDF0F7]' => $type !== 'payment',
        ])>Pembayaran masuk</a>
        <a href="{{ route('admin.notifications.index', ['type' => 'process']) }}" @class([
            'rounded-full border px-3.5 py-1.5 font-semibold',
            'border-[#14214A] bg-[#14214A] text-white' => $type === 'process',
            'border-[#DDE3F0] bg-white text-[#14214A] hover:bg-[#EDF0F7]' => $type !== 'process',
        ])>Update proses</a>
    </div>

    @if ($unreadCount > 0)
        <form method="POST" action="{{ route('admin.notifications.read-all') }}">
            @csrf
            <button type="submit" class="rounded-[12px] bg-[#FEC93B] px-4 py-2 text-xs font-extrabold text-[#14214A] transition-colors hover:bg-[#FDB913]">
                Tandai semua dibaca ({{ $unreadCount }})
            </button>
        </form>
    @endif
</div>

<div class="mt-5 space-y-3">
    @forelse ($notifications as $item)
        @php
            $isUnread = $item->read_at === null;
            $badgeColor = match ($item->type) {
                'order_request', 'order_created' => 'bg-cyan-100 text-cyan-900',
                'payment_confirmation', 'payment_recorded' => 'bg-emerald-100 text-emerald-900',
                default => 'bg-amber-100 text-amber-900',
            };
        @endphp
        <div @class([
            'flex flex-wrap items-center justify-between gap-4 rounded-[18px] border p-4 shadow-[0_4px_14px_rgba(20,33,74,0.05)] transition-colors',
            'border-[#FEC93B] bg-[#FFFBEB]' => $isUnread,
            'border-[#E2E8F0] bg-white' => ! $isUnread,
        ])>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $badgeColor }}">{{ $item->categoryLabel() }}</span>
                    @if ($isUnread)
                        <span class="inline-block size-2 rounded-full bg-[#FEC93B]" title="Belum dibaca"></span>
                        <span class="text-[11px] font-bold text-[#B34700]">Baru</span>
                    @endif
                    <span class="text-xs text-[#4A5778]">{{ $item->created_at?->diffForHumans() }} · {{ $item->created_at?->translatedFormat('d M Y, H:i') }}</span>
                </div>
                <h2 class="mt-1.5 font-display text-[15px] font-extrabold text-[#14214A]">{{ $item->title }}</h2>
                <p class="mt-0.5 text-sm text-[#4A5778]">{{ $item->message }}</p>
            </div>
            <div class="shrink-0">
                <form method="POST" action="{{ route('admin.notifications.read', $item->id) }}">
                    @csrf
                    <button type="submit" class="rounded-[12px] bg-[#14214A] px-3.5 py-2 text-xs font-extrabold text-[#FEC93B] transition-colors hover:bg-[#1F3272]">
                        Buka detail →
                    </button>
                </form>
            </div>
        </div>
    @empty
        <div class="rounded-[18px] border border-[#E2E8F0] bg-white p-8 text-center text-sm text-[#4A5778]">
            Belum ada notifikasi aktivitas untuk filter ini.
        </div>
    @endforelse
</div>

<div class="mt-4">{{ $notifications->links() }}</div>
@endsection
