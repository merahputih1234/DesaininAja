@extends('layouts.internal')
@use('App\Support\Site')
@section('title', 'Pengaturan QRIS Dinamis')
@section('heading', 'Pengaturan QRIS Dinamis')
@section('content')
<div class="grid gap-6 lg:grid-cols-[1.2fr_1fr]">
    <form method="POST" action="{{ route('admin.qris.update') }}" class="space-y-5 rounded-2xl border border-navy-100 bg-white p-6" id="qris-settings-form">
        @csrf
        @method('PUT')

        <div class="flex items-start justify-between gap-4 rounded-xl border border-navy-100 bg-navy-50/70 p-4">
            <div>
                <h2 class="font-display text-base font-extrabold text-[#14214A]">Aktifkan Pembayaran QRIS Dinamis</h2>
                <p class="mt-0.5 text-xs text-navy-600">Jika aktif, pembeli dapat langsung membayar DP lewat halaman cek pesanan setelah harga dikonfirmasi admin.</p>
            </div>
            <label class="inline-flex cursor-pointer items-center gap-2 text-sm font-bold text-[#14214A]">
                <input type="hidden" name="qris_enabled" value="0">
                <input type="checkbox" name="qris_enabled" value="1" class="size-5 accent-cyan-600" @checked(old('qris_enabled', $settings['qris_enabled']) == '1')>
                <span>Aktif</span>
            </label>
        </div>

        <div>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <label for="qris_image_upload" class="label mt-0">Upload gambar QRIS statis (opsional, otomatis dibaca)</label>
                <button type="button" id="reset-default-qris-btn" class="text-xs font-semibold text-cyan-700 hover:underline">Pakai QRIS bawaan (GENTO PROJECT)</button>
            </div>
            <input id="qris_image_upload" type="file" accept="image/png,image/jpeg,image/webp" class="field">
            <p id="qris_decode_status" class="mt-1.5 text-xs text-navy-500">Pilih gambar QRIS statis Anda (PNG/JPG) untuk membaca string QRIS otomatis di browser.</p>
        </div>

        <div>
            <label for="qris_static_string" class="label">String QRIS Statis</label>
            <textarea id="qris_static_string" name="qris_static_string" rows="4" required class="field font-mono text-xs leading-relaxed">{{ old('qris_static_string', $settings['qris_static_string']) }}</textarea>
            @error('qris_static_string')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <div>
                <label for="qris_dp_percent" class="label">Default DP (%)</label>
                <input id="qris_dp_percent" name="qris_dp_percent" type="number" min="1" max="100" step="1" required class="field tabular-nums" value="{{ old('qris_dp_percent', $settings['qris_dp_percent']) }}">
                @error('qris_dp_percent')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="qris_fee_type" class="label">Biaya Layanan (Opsional)</label>
                <select id="qris_fee_type" name="qris_fee_type" class="field">
                    <option value="none" @selected(old('qris_fee_type', $settings['qris_fee_type']) === 'none')>Tanpa biaya tambahan</option>
                    <option value="fixed" @selected(old('qris_fee_type', $settings['qris_fee_type']) === 'fixed')>Nominal tetap (Rp)</option>
                    <option value="percentage" @selected(old('qris_fee_type', $settings['qris_fee_type']) === 'percentage')>Persentase (%)</option>
                </select>
            </div>
            <div>
                <label for="qris_fee_value" class="label">Nilai Biaya</label>
                <input id="qris_fee_value" name="qris_fee_value" type="number" min="0" step="0.01" class="field tabular-nums" value="{{ old('qris_fee_value', $settings['qris_fee_value']) }}">
                @error('qris_fee_value')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
            </div>
        </div>

        <div>
            <label for="qris_instructions" class="label">Instruksi Pembayaran untuk Pelanggan</label>
            <textarea id="qris_instructions" name="qris_instructions" rows="3" maxlength="1000" class="field">{{ old('qris_instructions', $settings['qris_instructions']) }}</textarea>
            @error('qris_instructions')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
        </div>

        <div class="flex flex-wrap items-center gap-3 pt-1">
            <button class="btn-primary">Simpan pengaturan QRIS</button>
        </div>
    </form>

    <div class="space-y-6">
        <section class="rounded-2xl border border-navy-100 bg-white p-6">
            <h2 class="font-display text-lg font-extrabold text-[#14214A]">Info Merchant QRIS Aktif</h2>
            <div id="merchant-meta-box" class="mt-4">
                @if ($validation['valid'] && $parsed)
                    <div class="mb-3 inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700">
                        <span class="size-2 rounded-full bg-emerald-500"></span> Valid EMVCo &amp; CRC16 ({{ $parsed['crc'] }})
                    </div>
                    <dl class="grid grid-cols-2 gap-3 text-sm">
                        <div><dt class="text-xs text-navy-500">Nama Merchant</dt><dd class="font-bold text-[#14214A]" id="meta-merchant-name">{{ $parsed['merchantName'] }}</dd></div>
                        <div><dt class="text-xs text-navy-500">Kota</dt><dd class="font-semibold" id="meta-merchant-city">{{ $parsed['merchantCity'] }}</dd></div>
                        <div><dt class="text-xs text-navy-500">Tipe Asal</dt><dd id="meta-method">{{ $parsed['method'] === 'static' ? 'Statis (01=11)' : 'Dinamis (01=12)' }}</dd></div>
                        <div><dt class="text-xs text-navy-500">Kode Negara / Mata Uang</dt><dd>{{ $parsed['countryCode'] }} / {{ $parsed['currency'] }}</dd></div>
                        @if (!empty($parsed['merchantAccountInfo']))
                            <div class="col-span-2">
                                <dt class="text-xs text-navy-500">Acquirer / ID Merchant</dt>
                                <dd class="mt-1 space-y-1 text-xs font-mono text-navy-700">
                                    @foreach ($parsed['merchantAccountInfo'] as $acc)
                                        <div class="rounded bg-navy-50 px-2 py-1">[{{ $acc['tag'] }}] {{ $acc['globallyUniqueId'] }} · {{ $acc['merchantId'] ?? '-' }}</div>
                                    @endforeach
                                </dd>
                            </div>
                        @endif
                    </dl>
                @else
                    <div class="rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-800">
                        {{ implode(' ', $validation['errors']) }}
                    </div>
                @endif
            </div>
        </section>

        <section class="rounded-2xl border border-navy-100 bg-white p-6">
            <h2 class="font-display text-lg font-extrabold text-[#14214A]">Uji Simulasi QRIS Dinamis</h2>
            <p class="mt-1 text-xs text-navy-500">Coba generate QRIS dinamis dengan nominal tertentu menggunakan engine server.</p>

            <div class="mt-3 flex gap-2">
                <input id="sim-amount" type="number" min="1" step="1000" value="50000" class="field mt-0 tabular-nums" aria-label="Nominal simulasi">
                <button type="button" id="sim-generate-btn" class="btn-secondary shrink-0">Generate QR</button>
            </div>
            <p id="sim-error" class="mt-2 hidden text-xs text-rose-700" role="alert"></p>

            <div id="sim-result" class="mt-4 hidden rounded-xl border border-navy-100 bg-[#F8FAFC] p-4 text-center">
                <canvas id="sim-qr-canvas" class="mx-auto rounded-lg bg-white p-2 shadow-xs"></canvas>
                <p id="sim-total-label" class="mt-3 font-display text-lg font-extrabold text-[#14214A] tabular-nums"></p>
                <p id="sim-fee-label" class="text-xs text-navy-500"></p>
                <textarea id="sim-payload" readonly rows="3" class="field mt-3 font-mono text-[11px]"></textarea>
                <div class="mt-3 flex justify-center gap-2">
                    <button type="button" id="sim-download-btn" class="btn-secondary py-2 text-xs">Unduh PNG</button>
                    <button type="button" id="sim-copy-btn" class="btn-secondary py-2 text-xs">Salin string</button>
                </div>
            </div>
        </section>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const defaultStatic = @json($defaultStatic);
    const previewEndpoint = @json(route('admin.qris.preview'));
    const csrf = @json(csrf_token());

    const staticEl = document.getElementById('qris_static_string');
    const feeTypeEl = document.getElementById('qris_fee_type');
    const feeValueEl = document.getElementById('qris_fee_value');
    const fileEl = document.getElementById('qris_image_upload');
    const decodeStatusEl = document.getElementById('qris_decode_status');
    const resetBtn = document.getElementById('reset-default-qris-btn');

    const simAmountEl = document.getElementById('sim-amount');
    const simBtn = document.getElementById('sim-generate-btn');
    const simErrorEl = document.getElementById('sim-error');
    const simResultEl = document.getElementById('sim-result');
    const simCanvas = document.getElementById('sim-qr-canvas');
    const simPayloadEl = document.getElementById('sim-payload');
    const simTotalEl = document.getElementById('sim-total-label');
    const simFeeEl = document.getElementById('sim-fee-label');

    const formatRp = (n) => 'Rp' + Number(n || 0).toLocaleString('id-ID');

    const runPreview = async () => {
        if (!window.DesaininQris) return;
        simErrorEl.classList.add('hidden');
        try {
            const res = await fetch(previewEndpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({
                    static_string: staticEl.value,
                    amount: Number(simAmountEl.value || 50000),
                    fee_type: feeTypeEl.value,
                    fee_value: Number(feeValueEl.value || 0),
                }),
            });
            const data = await res.json();
            if (!res.ok || !data.valid) {
                simErrorEl.textContent = data.message || 'QRIS tidak valid untuk disimulasikan.';
                simErrorEl.classList.remove('hidden');
                simResultEl.classList.add('hidden');
                return;
            }
            simPayloadEl.value = data.dynamic_payload;
            simTotalEl.textContent = formatRp(data.totals.total_amount);
            simFeeEl.textContent = data.totals.fee_amount > 0
                ? `Nominal ${formatRp(data.totals.base_amount)} + Biaya ${formatRp(data.totals.fee_amount)}`
                : `Merchant: ${data.parsed.merchantName || '-'}`;
            await window.DesaininQris.renderToCanvas(simCanvas, data.dynamic_payload, 220);
            simResultEl.classList.remove('hidden');
        } catch (err) {
            simErrorEl.textContent = 'Gagal memproses simulasi QRIS.';
            simErrorEl.classList.remove('hidden');
        }
    };

    resetBtn?.addEventListener('click', () => {
        staticEl.value = defaultStatic;
        decodeStatusEl.textContent = 'String QRIS bawaan (GENTO PROJECT, Otomotif) dipulihkan.';
        decodeStatusEl.className = 'mt-1.5 text-xs text-emerald-700 font-medium';
        runPreview();
    });

    fileEl?.addEventListener('change', async (e) => {
        const file = e.target.files?.[0];
        if (!file || !window.DesaininQris) return;
        decodeStatusEl.textContent = 'Membaca QR Code dari gambar...';
        decodeStatusEl.className = 'mt-1.5 text-xs text-navy-600';
        try {
            const decoded = await window.DesaininQris.decodeImageFile(file);
            if (!decoded) {
                decodeStatusEl.textContent = 'QR Code tidak terdeteksi pada gambar tersebut. Coba gambar lebih jelas atau tempel string QRIS secara manual.';
                decodeStatusEl.className = 'mt-1.5 text-xs text-rose-700 font-medium';
                return;
            }
            staticEl.value = decoded;
            decodeStatusEl.textContent = 'Berhasil membaca QRIS dari gambar! Periksa simulasi di kanan lalu klik Simpan.';
            decodeStatusEl.className = 'mt-1.5 text-xs text-emerald-700 font-medium';
            runPreview();
        } catch {
            decodeStatusEl.textContent = 'Gagal membaca berkas gambar.';
            decodeStatusEl.className = 'mt-1.5 text-xs text-rose-700 font-medium';
        }
    });

    simBtn?.addEventListener('click', runPreview);
    document.getElementById('sim-download-btn')?.addEventListener('click', () => {
        if (!simCanvas) return;
        const a = document.createElement('a');
        a.href = simCanvas.toDataURL('image/png');
        a.download = `simulasi-qris-${simAmountEl.value || 50000}.png`;
        a.click();
    });
    document.getElementById('sim-copy-btn')?.addEventListener('click', async () => {
        if (!simPayloadEl.value) return;
        await navigator.clipboard?.writeText(simPayloadEl.value);
        simFeeEl.textContent = 'String QRIS dinamis disalin ke clipboard.';
    });

    // Jalankan preview awal jika valid
    if (staticEl.value.trim().length > 20) {
        setTimeout(runPreview, 150);
    }
});
</script>
@endsection
