@extends('layouts.internal')
@use('App\Services\OrderService')
@use('App\Support\Site')
@section('title', $order->order_no)
@section('heading', 'Pesanan ' . $order->order_no)
@section('content')
<div class="flex flex-wrap items-center gap-3">
    <a href="{{ route('orders.index') }}" class="text-sm text-cyan-700 hover:underline">Kembali ke daftar</a>
    @if ($canEdit)<a href="{{ route('orders.edit', $order->id) }}" class="btn-secondary ml-auto">Ubah pesanan</a>@endif
</div>

<div class="mt-4 grid gap-6 lg:grid-cols-[1fr_20rem]">
    <div class="space-y-6">
        <section class="rounded-xl border border-navy-100 bg-white p-6">
            <div class="flex flex-wrap items-center gap-3">@include('orders._badge', ['status' => $order->status])@if ($order->is_express)<span class="rounded bg-rose-100 px-1.5 text-xs text-rose-800">express</span>@endif @if ($order->is_historical)<span class="rounded bg-slate-200 px-1.5 text-xs text-slate-700">data historis</span>@endif</div>
            <dl class="mt-4 grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                <div><dt class="text-navy-500">Pelanggan</dt><dd class="font-semibold">{{ $order->customer?->name }}</dd></div>
                @if ($canSeePrice)<div><dt class="text-navy-500">WhatsApp</dt><dd>{{ $order->customer?->phone ? '+' . $order->customer->phone : '-' }}</dd></div>@endif
                <div><dt class="text-navy-500">Desainer</dt><dd>{{ $designerName ?? 'Belum ditentukan' }}</dd></div>
                <div><dt class="text-navy-500">Deadline</dt><dd class="tabular-nums">{{ $order->deadline_at?->translatedFormat('d F Y') ?? '-' }}</dd></div>
                <div><dt class="text-navy-500">Tanggal pesan</dt><dd class="tabular-nums">{{ $order->ordered_at->translatedFormat('d F Y') }}</dd></div>
                <div><dt class="text-navy-500">Revisi terpakai</dt><dd class="tabular-nums">{{ $order->revision_count }} dari {{ OrderService::MAX_REVISIONS }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-navy-500">Brief</dt><dd class="mt-1 whitespace-pre-line leading-relaxed">{{ $order->brief ?: '-' }}</dd></div>
                @if ($order->status === 'dibatalkan')<div class="sm:col-span-2"><dt class="text-navy-500">Alasan pembatalan</dt><dd>{{ $order->cancel_reason }}</dd></div>@endif
            </dl>
        </section>

        <section class="rounded-xl border border-navy-100 bg-white p-6">
            <h2 class="font-display text-lg font-extrabold">Layanan</h2>
            <table class="mt-3 w-full text-left text-sm">
                <thead class="border-b border-navy-100 text-navy-500"><tr><th class="py-2 font-medium">Layanan</th><th class="py-2 font-medium">Jumlah</th>@if ($canSeePrice)<th class="py-2 text-right font-medium">Subtotal</th>@endif</tr></thead>
                <tbody class="divide-y divide-navy-100">
                    @foreach ($items as $i)
                        <tr><td class="py-2">{{ $i->service_name }}@if ($i->description)<span class="block text-xs text-navy-500">{{ $i->description }}</span>@endif</td><td class="py-2 tabular-nums">{{ $i->qty }}</td>@if ($canSeePrice)<td class="py-2 text-right tabular-nums">{{ Site::rupiah($i->subtotal) }}</td>@endif</tr>
                    @endforeach
                </tbody>
                @if ($canSeePrice)<tfoot class="border-t-2 border-navy-900"><tr><td class="py-2 font-semibold" colspan="2">Total</td><td class="py-2 text-right font-semibold tabular-nums">{{ Site::rupiah($order->total_price) }}</td></tr></tfoot>@endif
            </table>
            @if ($canSeePrice && ! $order->is_historical && ! app(OrderService::class)->isTerminal($order->status) && $order->total_price >= 100000)
                <p class="mt-3 rounded-lg bg-navy-50 p-3 text-xs text-navy-700">Saran DP 50%: <strong class="tabular-nums">{{ Site::rupiah(intdiv($order->total_price, 2)) }}</strong>. Pencatatan DP dan pelunasan tersedia di Tahap 5B.</p>
            @endif
        </section>
    </div>

    <div class="space-y-6">
        <section class="rounded-xl border border-navy-100 bg-white p-6">
            <h2 class="font-display text-lg font-extrabold">Ubah status</h2>
            @error('status')<p class="mt-2 text-sm text-rose-700" role="alert">{{ $message }}</p>@enderror
            @if (count($next))
                <div class="mt-3 space-y-2">
                    @foreach ($next as $to)
                        @if ($to === 'dibatalkan') @continue @endif
                        <form method="POST" action="{{ route('orders.transition', $order->id) }}">@csrf<input type="hidden" name="status" value="{{ $to }}"><button class="btn-secondary w-full">{{ OrderService::STATUSES[$to] }}</button></form>
                    @endforeach
                    @if (in_array('dibatalkan', $next, true))
                        <form method="POST" action="{{ route('orders.transition', $order->id) }}" class="mt-4 space-y-2 border-t border-navy-100 pt-4" onsubmit="return confirm('Batalkan pesanan ini?')">
                            @csrf<input type="hidden" name="status" value="dibatalkan">
                            <label for="reason" class="label">Alasan pembatalan</label>
                            <input id="reason" name="reason" maxlength="255" class="field" required>
                            @error('reason')<p class="text-sm text-rose-700">{{ $message }}</p>@enderror
                            <button class="w-full rounded-lg border border-rose-200 px-5 py-3 text-sm font-semibold text-rose-700 hover:bg-rose-50">Batalkan pesanan</button>
                        </form>
                    @endif
                </div>
            @else
                <p class="mt-3 text-sm text-navy-500">Tidak ada perubahan status yang bisa Anda lakukan sekarang.</p>
            @endif
        </section>

        @if ($isAdmin && $history->isNotEmpty())
            <section class="rounded-xl border border-navy-100 bg-white p-6">
                <h2 class="font-display text-lg font-extrabold">Riwayat</h2>
                <ul class="mt-3 space-y-2 text-sm">
                    @foreach ($history as $h)<li><span class="font-medium">{{ str_replace('order.', '', $h->action) }}</span> <span class="text-navy-500">oleh {{ $h->user_name ?? '-' }}, {{ \Illuminate\Support\Carbon::parse($h->created_at)->translatedFormat('d M H:i') }}</span></li>@endforeach
                </ul>
            </section>
        @endif
    </div>
</div>
@endsection
