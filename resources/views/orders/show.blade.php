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

        @if ($revisions->isNotEmpty())
        <section class="rounded-xl border border-navy-100 bg-white p-6">
            <h2 class="font-display text-lg font-extrabold">Revisi</h2>
            <ol class="mt-3 space-y-3 text-sm">
                @foreach ($revisions as $rv)
                    <li><span class="font-semibold">Revisi {{ $rv->number }}</span> <span class="text-navy-500">{{ $rv->resolved_at ? 'selesai' : 'sedang dikerjakan' }}</span>
                        <span class="block whitespace-pre-line text-navy-700">{{ $rv->notes ?: 'Tanpa catatan.' }}</span></li>
                @endforeach
            </ol>
        </section>
        @endif

        <section class="rounded-xl border border-navy-100 bg-white p-6">
            <h2 class="font-display text-lg font-extrabold">Berkas</h2>
            @error('file')<p class="mt-2 text-sm text-rose-700" role="alert">{{ $message }}</p>@enderror
            @error('type')<p class="mt-2 text-sm text-rose-700" role="alert">{{ $message }}</p>@enderror
            <ul class="mt-3 divide-y divide-navy-100 text-sm">
                @forelse ($files as $f)
                    <li class="flex flex-wrap items-center gap-3 py-2">
                        <span class="rounded bg-navy-50 px-1.5 text-xs">{{ ['brief' => 'Brief', 'design' => 'Desain', 'final' => 'File final'][$f->type] ?? $f->type }}</span>
                        <a href="{{ route('files.download', [$order->id, $f->id]) }}" class="text-cyan-700 hover:underline">{{ $f->original_name }}</a>
                        <span class="text-xs text-navy-500">{{ number_format($f->size / 1024, 0, ',', '.') }} KB · {{ $f->uploader_name ?? '-' }}</span>
                        @if (($isAdmin || (int) $f->uploaded_by === (int) auth()->id()) && ! in_array($order->status, ['selesai', 'dibatalkan'], true))
                            <form method="POST" action="{{ route('files.destroy', [$order->id, $f->id]) }}" class="ml-auto" onsubmit="return confirm('Hapus berkas ini?')">@csrf @method('DELETE')<button class="text-rose-700 hover:underline">Hapus</button></form>
                        @endif
                    </li>
                @empty
                    <li class="py-2 text-navy-500">Belum ada berkas.</li>
                @endforelse
            </ul>
            @if (count($fileTypes))
                <form method="POST" enctype="multipart/form-data" action="{{ route('files.store', $order->id) }}" class="mt-4 grid gap-3 border-t border-navy-100 pt-4 sm:grid-cols-[9rem_1fr_auto]">
                    @csrf
                    <div><label for="file_type" class="sr-only">Jenis berkas</label><select id="file_type" name="type" class="field mt-0">@foreach ($fileTypes as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                    <div><label for="file" class="sr-only">Berkas</label><input id="file" name="file" type="file" required accept=".jpg,.jpeg,.png,.webp,.pdf,.zip" class="field mt-0"></div>
                    <button class="btn-secondary">Unggah</button>
                    <p class="text-xs text-navy-500 sm:col-span-3">JPG, PNG, WEBP, PDF, atau ZIP, maksimal 20 MB.</p>
                </form>
            @endif
        </section>

        @if ($canSeePrice)
        <section class="rounded-xl border border-navy-100 bg-white p-6">
            <h2 class="font-display text-lg font-extrabold">Pembayaran</h2>
            <dl class="mt-3 grid grid-cols-3 gap-3 text-sm">
                <div><dt class="text-navy-500">Total</dt><dd class="font-semibold tabular-nums">{{ Site::rupiah($order->total_price) }}</dd></div>
                <div><dt class="text-navy-500">Diterima</dt><dd class="font-semibold tabular-nums text-emerald-700">{{ Site::rupiah($paid) }}</dd></div>
                <div><dt class="text-navy-500">Sisa</dt><dd class="font-semibold tabular-nums {{ $remaining > 0 ? 'text-rose-700' : '' }}">{{ Site::rupiah($remaining) }}</dd></div>
            </dl>
            @foreach (['amount', 'type', 'received_at', 'method', 'proof', 'payment'] as $field)@error($field)<p class="mt-2 text-sm text-rose-700" role="alert">{{ $message }}</p>@enderror @endforeach

            @if ($payments->isNotEmpty())
            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-navy-100 text-navy-500"><tr><th class="py-2 font-medium">Jenis</th><th class="py-2 font-medium">Tanggal</th><th class="py-2 text-right font-medium">Nominal</th><th class="py-2 font-medium">Status</th><th class="py-2"></th></tr></thead>
                    <tbody class="divide-y divide-navy-100">
                        @foreach ($payments as $pm)
                            <tr>
                                <td class="py-2">{{ ['dp' => 'DP', 'pelunasan' => 'Pelunasan'][$pm->type] ?? $pm->type }}<span class="block text-xs text-navy-500">{{ $pm->method ? ['tunai' => 'Tunai', 'transfer' => 'Transfer', 'qris' => 'QRIS', 'lainnya' => 'Lainnya'][$pm->method] ?? $pm->method : '' }}</span></td>
                                <td class="py-2 tabular-nums">{{ \Illuminate\Support\Carbon::parse($pm->received_at)->translatedFormat('d M Y') }}</td>
                                <td class="py-2 text-right tabular-nums">{{ Site::rupiah($pm->amount) }}</td>
                                <td class="py-2">{{ $pm->status === 'reversed' ? 'Dibalik' : 'Tercatat' }}@if ($pm->proof_path)<a href="{{ route('payments.proof', $pm->id) }}" class="ml-2 text-xs text-cyan-700 hover:underline" target="_blank" rel="noopener">bukti</a>@endif</td>
                                <td class="py-2 text-right">
                                    @if ($isAdmin && $pm->status !== 'reversed')
                                        <details class="text-left"><summary class="cursor-pointer text-right text-cyan-700 hover:underline">Balik</summary>
                                            <form method="POST" action="{{ route('payments.reverse', $pm->id) }}" class="mt-2 w-52 space-y-2" onsubmit="return confirm('Balik pembayaran ini? Kas dan pendapatan ikut dikoreksi.')">
                                                @csrf<input name="reason" required maxlength="200" placeholder="Alasan (salah catat, refund)" class="field mt-0" aria-label="Alasan pembalikan pembayaran">
                                                <button class="btn-secondary w-full py-2">Balik pembayaran</button>
                                            </form>
                                        </details>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif

            @if ($remaining > 0 && $order->status !== 'dibatalkan')
                <form method="POST" enctype="multipart/form-data" action="{{ route('payments.store', $order->id) }}" class="mt-4 grid gap-3 border-t border-navy-100 pt-4 sm:grid-cols-2" data-remaining="{{ $remaining }}" id="payment-form">
                    @csrf<input type="hidden" name="_once" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                    <div><label for="p_type" class="label">Jenis</label><select id="p_type" name="type" class="field"><option value="dp">DP</option><option value="pelunasan">Pelunasan (sisa tagihan)</option></select></div>
                    <div><label for="p_amount" class="label">Nominal (Rp)</label><input id="p_amount" name="amount" type="number" min="1" max="{{ $remaining }}" step="500" required class="field tabular-nums" value="{{ $payments->isEmpty() ? intdiv($order->total_price, 2) : $remaining }}"></div>
                    <div><label for="p_date" class="label">Tanggal diterima</label><input id="p_date" name="received_at" type="date" max="{{ now()->toDateString() }}" value="{{ now()->toDateString() }}" required class="field"></div>
                    <div><label for="p_method" class="label">Metode</label><select id="p_method" name="method" class="field">@foreach ($methods as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                    <div class="sm:col-span-2"><label for="p_proof" class="label">Bukti <span class="font-normal text-navy-500">(opsional, JPG, PNG, WEBP, atau PDF, maksimal 5 MB)</span></label><input id="p_proof" name="proof" type="file" accept="image/jpeg,image/png,image/webp,application/pdf" class="field"></div>
                    <div class="sm:col-span-2"><button class="btn-primary">Catat pembayaran</button><p class="mt-2 text-xs text-navy-500">Pembayaran langsung masuk ke kas dengan tanggal diterima. Pelunasan harus sama dengan sisa tagihan.</p></div>
                </form>
                <script>
                (function () {
                    var f = document.getElementById('payment-form'); if (!f) return;
                    var type = f.querySelector('[name=type]'), amount = f.querySelector('[name=amount]');
                    type.addEventListener('change', function () { if (type.value === 'pelunasan') { amount.value = f.dataset.remaining; } });
                })();
                </script>
            @endif
        </section>
        @endif
    </div>

    <div class="space-y-6">
        <section class="rounded-xl border border-navy-100 bg-white p-6">
            <h2 class="font-display text-lg font-extrabold">Ubah status</h2>
            @error('status')<p class="mt-2 text-sm text-rose-700" role="alert">{{ $message }}</p>@enderror
            @if (count($next))
                <div class="mt-3 space-y-2">
                    @foreach ($next as $to)
                        @if ($to === 'dibatalkan') @continue @endif
                        @if ($to === 'menunggu_revisi')
                            <form method="POST" action="{{ route('orders.transition', $order->id) }}" class="space-y-2 rounded-lg border border-navy-100 p-3">
                                @csrf<input type="hidden" name="status" value="menunggu_revisi">
                                <label for="notes" class="label">Catatan revisi dari pelanggan</label>
                                <textarea id="notes" name="notes" rows="3" maxlength="1000" class="field" placeholder="Apa yang perlu diubah?"></textarea>
                                <button class="btn-secondary w-full">Minta revisi (ke-{{ $order->revision_count + 1 }} dari {{ OrderService::MAX_REVISIONS }})</button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('orders.transition', $order->id) }}">@csrf<input type="hidden" name="status" value="{{ $to }}"><button class="btn-secondary w-full">{{ OrderService::STATUSES[$to] }}</button></form>
                        @endif
                    @endforeach
                    @if (in_array('dibatalkan', $next, true))
                        <form method="POST" action="{{ route('orders.transition', $order->id) }}" class="mt-4 space-y-2 border-t border-navy-100 pt-4" onsubmit="return confirm('Batalkan pesanan ini?')">
                            @csrf<input type="hidden" name="status" value="dibatalkan">
                            @if ($canSeePrice && $paid > 0)<p class="rounded-lg bg-amber-50 p-2 text-xs text-amber-900">Pesanan ini sudah menerima Rp{{ number_format($paid, 0, ',', '.') }}. Jika dibatalkan tanpa pengembalian, uang itu tetap menjadi pendapatan (DP hangus). Untuk mengembalikan dana, balik pembayarannya di bagian Pembayaran.</p>@endif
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
