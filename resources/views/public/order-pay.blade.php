@extends('layouts.public')
@use('App\Services\OrderService')
@use('App\Support\Site')
@section('title', 'Pesanan ' . $order->order_no . ' & Pembayaran QRIS')
@section('band_class', 'bg-cobalt text-white')

@section('page_header')
<header class="pub-wrap py-10">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="text-sm font-bold uppercase tracking-wider text-aqua">Rincian pesanan &amp; pembayaran</p>
            <h1 class="mt-1 font-display text-[clamp(34px,5vw,52px)] font-extrabold leading-none tracking-tight">{{ $order->order_no }}</h1>
            <p class="mt-2 text-base text-white/90">Pemesan: <strong>{{ $order->customer?->name }}</strong>@if ($linkedRequest) · Permintaan {{ $linkedRequest->request_no }}@endif</p>
        </div>
        <span class="rounded-full bg-sun px-4 py-1.5 text-sm font-extrabold text-ink">{{ OrderService::STATUSES[$order->status] ?? $order->status }}</span>
    </div>
</header>
@endsection

@section('content')
<section class="pub-wrap py-10">
    @if (session('status'))
        <div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-semibold text-emerald-900" role="status">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="mb-6 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900" role="alert">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $err)<li>{{ $err }}</li>@endforeach
            </ul>
        </div>
    @endif

    <div class="grid gap-8 lg:grid-cols-[1.15fr_1fr]">
        <div class="space-y-6">
            <section class="rounded-[24px] border-2 border-[#dfe4f5] bg-white p-6 sm:p-8">
                <h2 class="font-display text-xl font-extrabold text-ink">Rincian Harga Terkonfirmasi</h2>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-[#dfe4f5] text-ink/60">
                            <tr>
                                <th class="py-2 font-semibold">Layanan</th>
                                <th class="py-2 font-semibold">Qty</th>
                                <th class="py-2 text-right font-semibold">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#eef1f8]">
                            @foreach ($items as $item)
                                <tr>
                                    <td class="py-3 font-medium text-ink">
                                        {{ $item->service_name }}
                                        @if ($item->description)<span class="block text-xs text-ink/60">{{ $item->description }}</span>@endif
                                    </td>
                                    <td class="py-3 tabular-nums">{{ $item->qty }}</td>
                                    <td class="py-3 text-right font-semibold tabular-nums">{{ Site::rupiah($item->subtotal) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="border-t-2 border-ink">
                            <tr>
                                <td colspan="2" class="py-3 font-bold text-ink">Total Harga Pesanan</td>
                                <td class="py-3 text-right font-display text-lg font-extrabold text-cobalt tabular-nums">{{ Site::rupiah($order->total_price) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <dl class="mt-5 grid grid-cols-3 gap-3 rounded-2xl bg-mist p-4 text-sm">
                    <div>
                        <dt class="text-xs text-ink/65">Target DP</dt>
                        <dd class="font-bold text-ink tabular-nums">{{ Site::rupiah($dpAmount) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-ink/65">Sudah dibayar</dt>
                        <dd class="font-bold text-emerald-700 tabular-nums">{{ Site::rupiah($paid) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-ink/65">Sisa tagihan</dt>
                        <dd class="font-bold tabular-nums {{ $remaining > 0 ? 'text-rose-700' : 'text-emerald-700' }}">{{ Site::rupiah($remaining) }}</dd>
                    </div>
                </dl>

                @if ($order->deadline_at)
                    <p class="mt-4 text-xs text-ink/70">Target deadline: <strong>{{ $order->deadline_at->translatedFormat('d F Y') }}</strong></p>
                @endif
            </section>

            @if ($confirmations->isNotEmpty())
                <section class="rounded-[24px] border-2 border-[#dfe4f5] bg-white p-6 sm:p-8">
                    <h2 class="font-display text-lg font-extrabold text-ink">Riwayat Konfirmasi Pembayaran Anda</h2>
                    <div class="mt-4 space-y-3">
                        @foreach ($confirmations as $cf)
                            <div class="rounded-2xl border border-[#eef1f8] bg-mist/60 p-4 text-sm">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <span class="font-bold">{{ $cf->type === 'dp' ? 'DP' : 'Pelunasan' }} · {{ Site::rupiah($cf->total_paid) }}</span>
                                        <span class="block text-xs text-ink/65">Atas nama: {{ $cf->payer_name }} · {{ $cf->created_at->translatedFormat('d M Y H:i') }}</span>
                                    </div>
                                    <span @class([
                                        'rounded-full px-3 py-1 text-xs font-extrabold',
                                        'bg-amber-100 text-amber-900' => $cf->status === 'pending',
                                        'bg-emerald-100 text-emerald-900' => $cf->status === 'approved',
                                        'bg-rose-100 text-rose-900' => $cf->status === 'rejected',
                                    ])>{{ ['pending' => 'Menunggu verifikasi admin', 'approved' => 'Terverifikasi', 'rejected' => 'Ditolak'][$cf->status] ?? $cf->status }}</span>
                                </div>
                                @if ($cf->status === 'rejected' && $cf->rejection_reason)
                                    <p class="mt-2 rounded-lg bg-rose-50 px-3 py-2 text-xs font-medium text-rose-800">Alasan penolakan: {{ $cf->rejection_reason }}. Anda dapat mengirim ulang bukti pembayaran yang benar.</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>

        <div class="space-y-6">
            @if ($order->status === 'dibatalkan')
                <div class="rounded-[24px] border-2 border-rose-200 bg-rose-50 p-6 text-sm text-rose-900">
                    <strong class="block font-display text-lg">Pesanan Dibatalkan</strong>
                    <p class="mt-2">{{ $order->cancel_reason ?: 'Pesanan ini telah dibatalkan.' }}</p>
                </div>
            @elseif ($remaining <= 0)
                <div class="rounded-[24px] border-2 border-emerald-200 bg-emerald-50 p-6 text-center">
                    <span class="inline-block rounded-full bg-emerald-600 px-3 py-1 text-xs font-extrabold text-white">LUNAS</span>
                    <h2 class="mt-3 font-display text-2xl font-extrabold text-emerald-950">Pembayaran Sudah Lunas</h2>
                    <p class="mt-2 text-sm text-emerald-900">Terima kasih! Seluruh tagihan sebesar {{ Site::rupiah($order->total_price) }} telah diterima.</p>
                </div>
            @elseif (! $priceConfirmed)
                <div class="rounded-[24px] border-2 border-amber-200 bg-amber-50 p-6 text-sm text-amber-950">
                    <strong class="block font-display text-lg">Menunggu Finalisasi Harga Admin</strong>
                    <p class="mt-2 leading-relaxed">Pesanan Anda masih dalam status draft awal. Setelah admin mengonfirmasi harga final, QRIS Dinamis akan aktif di halaman ini.</p>
                </div>
            @elseif (! $qrisReady)
                <div class="rounded-[24px] border-2 border-[#dfe4f5] bg-mist p-6 text-sm text-ink">
                    <strong class="block font-display text-lg">Pembayaran QRIS Sedang Tidak Aktif</strong>
                    <p class="mt-2">Silakan hubungi admin lewat WhatsApp untuk informasi rekening atau QRIS pembayaran {{ $payLabel }} sebesar <strong>{{ Site::rupiah($payAmount) }}</strong>.</p>
                    @if ($wa = Site::whatsappUrl("Halo DesaininAja, saya ingin membayar {$payLabel} pesanan {$order->order_no} sebesar " . Site::rupiah($payAmount) . "."))
                        <a href="{{ $wa }}" target="_blank" rel="noopener" class="pub-btn mt-4 bg-ink text-white">Hubungi Admin via WhatsApp</a>
                    @endif
                </div>
            @else
                <section class="rounded-[24px] border-2 border-cobalt/20 bg-white p-6 shadow-sm sm:p-7">
                    <div class="text-center">
                        <span class="inline-block rounded-full bg-cobalt px-3 py-1 text-xs font-extrabold text-white">QRIS DINAMIS · {{ strtoupper($payLabel) }}</span>
                        <h2 class="mt-3 font-display text-2xl font-extrabold text-ink">Scan QRIS untuk Bayar {{ $payLabel }}</h2>
                        <p class="mt-1 text-xs font-semibold text-ink/70">{{ $qrisMeta['merchantName'] ?? 'DesaininAja' }} · {{ $qrisMeta['merchantCity'] ?? '' }}</p>

                        <div class="mt-4 inline-block rounded-2xl border-2 border-[#dfe4f5] bg-white p-3 shadow-xs">
                            <canvas id="public-qris-canvas" data-payload="{{ $qrisPayload }}" class="mx-auto block"></canvas>
                        </div>

                        <div class="mt-4 rounded-2xl bg-mist p-4">
                            <p class="text-xs font-semibold uppercase tracking-wider text-ink/60">Nominal {{ $payLabel }} yang dibayar</p>
                            <p class="mt-1 font-display text-3xl font-extrabold text-cobalt tabular-nums">{{ Site::rupiah($qrisTotals['total_amount']) }}</p>
                            @if ($qrisTotals['fee_amount'] > 0)
                                <p class="mt-1 text-xs text-ink/70">{{ $payLabel }} {{ Site::rupiah($qrisTotals['base_amount']) }} + Biaya layanan QRIS {{ Site::rupiah($qrisTotals['fee_amount']) }}</p>
                            @else
                                <p class="mt-1 text-xs text-ink/70">Nominal sudah tertanam otomatis di QRIS — tidak perlu ketik ulang.</p>
                            @endif
                        </div>

                        <div class="mt-4 flex flex-wrap justify-center gap-2">
                            <button type="button" id="public-download-qris-btn" class="pub-btn bg-ink text-white text-xs px-4 py-2.5">Unduh Gambar QRIS</button>
                            <button type="button" id="public-copy-qris-btn" class="pub-btn border-2 border-ink text-ink text-xs px-4 py-2.5">Salin String QRIS</button>
                        </div>
                        <p id="public-copy-status" class="mt-2 hidden text-xs font-semibold text-emerald-700">Kode QRIS disalin!</p>
                        <textarea id="public-qris-payload" class="sr-only" readonly>{{ $qrisPayload }}</textarea>
                    </div>

                    <div class="mt-5 rounded-2xl bg-cyan-50/70 p-4 text-xs leading-relaxed text-ink/85">
                        <strong class="block text-cobalt">Cara bayar QRIS:</strong>
                        {{ $qrisInstructions }}
                    </div>

                    <div class="mt-6 border-t border-[#eef1f8] pt-6">
                        <h3 class="font-display text-lg font-extrabold text-ink">Konfirmasi Sudah Transfer {{ $payLabel }}</h3>
                        @if ($hasPendingConfirmation)
                            <div class="mt-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950">
                                <strong>Menunggu Verifikasi Admin</strong>
                                <p class="mt-1 text-xs leading-relaxed">Bukti pembayaran Anda sudah kami terima dan sedang dicek oleh admin/bendahara. Muat ulang halaman ini secara berkala untuk melihat perubahan status.</p>
                            </div>
                        @else
                            <form method="POST" enctype="multipart/form-data" action="{{ route('public.order.confirm', $order->public_token) }}" class="mt-3 space-y-4">
                                @csrf
                                <div>
                                    <label for="payer_name" class="label">Nama pemilik akun e-wallet / bank</label>
                                    <input id="payer_name" name="payer_name" value="{{ old('payer_name', $order->customer?->name) }}" required maxlength="100" placeholder="Contoh: Budi Santoso (GoPay/BCA)" class="field">
                                </div>
                                <div>
                                    <label for="proof" class="label">Upload bukti pembayaran QRIS</label>
                                    <input id="proof" name="proof" type="file" required accept="image/jpeg,image/png,image/webp,application/pdf" class="field">
                                    <p class="mt-1 text-xs text-ink/60">Format JPG, PNG, WEBP, atau PDF (maks. 5 MB).</p>
                                </div>
                                <div>
                                    <label for="notes" class="label">Catatan tambahan <span class="font-normal text-ink/60">(opsional)</span></label>
                                    <input id="notes" name="notes" value="{{ old('notes') }}" maxlength="500" placeholder="Misal: Dibayar jam 14:20 via DANA" class="field">
                                </div>
                                <button class="pub-btn w-full bg-sun text-ink">Kirim Bukti Pembayaran {{ $payLabel }}</button>
                            </form>
                        @endif
                    </div>
                </section>
            @endif
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const canvas = document.getElementById('public-qris-canvas');
    if (canvas && window.DesaininQris && canvas.dataset.payload) {
        window.DesaininQris.renderToCanvas(canvas, canvas.dataset.payload, 250);
    }
    document.getElementById('public-download-qris-btn')?.addEventListener('click', () => {
        if (!canvas) return;
        const a = document.createElement('a');
        a.href = canvas.toDataURL('image/png');
        a.download = 'QRIS-{{ $order->order_no }}-{{ $payType }}.png';
        a.click();
    });
    document.getElementById('public-copy-qris-btn')?.addEventListener('click', async () => {
        const payload = document.getElementById('public-qris-payload')?.value;
        if (!payload) return;
        await navigator.clipboard?.writeText(payload);
        document.getElementById('public-copy-status')?.classList.remove('hidden');
    });
});
</script>
@endsection
