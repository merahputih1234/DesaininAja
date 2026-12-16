@extends('layouts.internal')
@use('App\Support\Site')
@section('title', $order ? 'Ubah pesanan' : 'Buat pesanan')
@section('heading', $order ? 'Ubah pesanan ' . $order->order_no : 'Buat pesanan')
@section('content')
@php
    $editing = (bool) $order;
    $rows = old('items', $items);
    $rows = count($rows) ? array_values($rows) : [[]];
    while (count($rows) < 4) { $rows[] = []; }
@endphp
@if ($from)
    <div class="mb-5 max-w-3xl rounded-lg border border-cyan-200 bg-cyan-50 p-4 text-sm">Dari permintaan website <strong>{{ $from->request_no }}</strong>. Lengkapi harga lalu simpan, maka permintaan ditandai sudah dijadikan pesanan.</div>
@endif
<form method="POST" action="{{ $editing ? route('orders.update', $order->id) : route('orders.store') }}" class="max-w-3xl space-y-6 rounded-xl border border-navy-100 bg-white p-6">
    @csrf @if ($editing) @method('PUT') @else <input type="hidden" name="_once" value="{{ old('_once', (string) \Illuminate\Support\Str::uuid()) }}"> @endif
    @if ($from)<input type="hidden" name="from_request" value="{{ $from->id }}">@endif
    @error('from_request')<p class="text-sm text-rose-700">{{ $message }}</p>@enderror
    @error('status')<p class="text-sm text-rose-700">{{ $message }}</p>@enderror

    <fieldset class="space-y-4">
        <legend class="font-display text-lg font-extrabold">Pelanggan</legend>
        <div>
            <label for="customer_id" class="label">Pelanggan yang sudah ada</label>
            <select id="customer_id" name="customer_id" class="field" @required($editing)>
                @unless ($editing)<option value="">Pelanggan baru (isi di bawah)</option>@endunless
                @foreach ($customers as $c)<option value="{{ $c->id }}" @selected((string) old('customer_id', $order?->customer_id) === (string) $c->id)>{{ $c->name }}{{ $c->phone ? ' (+' . $c->phone . ')' : '' }}</option>@endforeach
            </select>
            @error('customer_id')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
        </div>
        @unless ($editing)
        <div class="grid gap-4 sm:grid-cols-3">
            <div><label for="new_name" class="label">Nama pelanggan baru</label><input id="new_name" name="new_name" value="{{ old('new_name', $from?->name) }}" class="field">@error('new_name')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror</div>
            <div><label for="new_phone" class="label">WhatsApp</label><input id="new_phone" name="new_phone" value="{{ old('new_phone', $from?->whatsapp) }}" inputmode="tel" class="field">@error('new_phone')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror</div>
            <div><label for="new_segment" class="label">Jenis</label><select id="new_segment" name="new_segment" class="field">@foreach ($segments as $k => $l)<option value="{{ $k }}" @selected(old('new_segment', $from?->customer_type) === $k)>{{ $l }}</option>@endforeach</select></div>
        </div>
        <p class="text-xs text-navy-500">Nomor WhatsApp yang sudah terdaftar otomatis memakai pelanggan lama, jadi tidak terbentuk pelanggan ganda.</p>
        @else
            <p class="text-xs text-navy-500">Untuk mengubah nama atau WhatsApp pelanggan, <a href="{{ route('customers.edit', $order->customer_id) }}" class="font-semibold text-cyan-700 hover:underline">ubah profil pelanggan</a>. Perubahan profil berlaku pada semua pesanan pelanggan tersebut.</p>
        @endunless
    </fieldset>

    <fieldset class="space-y-4">
        <legend class="font-display text-lg font-extrabold">Layanan dan harga</legend>
        @if ($itemsEditable)
            <div class="space-y-3">
                @foreach ($rows as $i => $r)
                    <div data-item-row class="grid gap-3 sm:grid-cols-[1fr_5rem_9rem]">
                        <div>
                            <label class="label sr-only" for="items_{{ $i }}_service">Layanan {{ $i + 1 }}</label>
                            <select id="items_{{ $i }}_service" name="items[{{ $i }}][service_id]" class="field mt-0">
                                <option value="">{{ $i === 0 ? 'Pilih layanan' : 'Layanan tambahan (opsional)' }}</option>
                                @foreach ($services as $s)<option value="{{ $s->id }}" data-price="{{ $s->price_min }}" @selected((string) ($r['service_id'] ?? '') === (string) $s->id)>{{ $s->name }} ({{ Site::priceRange($s->price_min, $s->price_max) }})</option>@endforeach
                            </select>
                        </div>
                        <div><label class="sr-only" for="items_{{ $i }}_qty">Jumlah</label><input id="items_{{ $i }}_qty" name="items[{{ $i }}][qty]" type="number" min="1" max="100" value="{{ $r['qty'] ?? 1 }}" class="field mt-0 tabular-nums" aria-label="Jumlah"></div>
                        <div><label class="sr-only" for="items_{{ $i }}_price">Harga satuan</label><input id="items_{{ $i }}_price" data-price-input name="items[{{ $i }}][unit_price]" type="number" min="0" step="1" value="{{ $r['unit_price'] ?? '' }}" placeholder="Harga (Rp)" class="field mt-0 tabular-nums"></div>
                        <input name="items[{{ $i }}][description]" value="{{ $r['description'] ?? '' }}" placeholder="Keterangan (opsional)" maxlength="255" class="field mt-0 sm:col-span-3" aria-label="Keterangan layanan {{ $i + 1 }}">
                    </div>
                @endforeach
            </div>
            @error('items')<p class="text-sm text-rose-700">{{ $message }}</p>@enderror
            @foreach ($errors->get('items.*') as $messages)<p class="text-sm text-rose-700">{{ $messages[0] }}</p>@endforeach
            <label class="flex items-start gap-3 text-sm">
                <input type="hidden" name="is_express" value="0">
                <input type="checkbox" name="is_express" value="1" class="mt-0.5 size-4 accent-cyan-600" @checked(old('is_express', $order?->is_express ?? $from?->is_express))>
                <span>Express <span class="block text-navy-500">Biaya express ditambahkan otomatis dari daftar layanan.</span></span>
            </label>
            <div class="max-w-xs">
                <label for="dp_amount" class="label">Nominal DP yang ditagihkan (Rp, opsional)</label>
                <input id="dp_amount" name="dp_amount" type="number" min="0" step="1000" value="{{ old('dp_amount', $order?->dp_amount) }}" placeholder="Otomatis {{ $defaultDpPercent ?? 50 }}% dari total" class="field tabular-nums">
                <p class="mt-1 text-xs text-navy-500">Jika dikosongkan, nominal DP QRIS otomatis {{ $defaultDpPercent ?? 50 }}% dari total harga pesanan.</p>
                @error('dp_amount')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
            </div>
        @else
            <p class="rounded-lg bg-amber-50 p-3 text-sm text-amber-900">Layanan dan harga sudah dikunci karena pengerjaan dimulai atau pembayaran sudah tercatat.</p>
        @endif
    </fieldset>

    <fieldset class="space-y-4">
        <legend class="font-display text-lg font-extrabold">Pengerjaan</legend>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="designer_id" class="label">Desainer</label>
                <select id="designer_id" name="designer_id" class="field">
                    <option value="">Belum ditentukan</option>
                    @foreach ($designers as $d)<option value="{{ $d->id }}" @selected((string) old('designer_id', $order?->designer_id) === (string) $d->id)>{{ $d->user_name }}{{ ($d->position ?? null) ? ' (' . $d->position . ')' : '' }}</option>@endforeach
                </select>
                @error('designer_id')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="deadline" class="label">Deadline</label>
                <input id="deadline" name="deadline" type="date" value="{{ old('deadline', $order?->deadline_at?->toDateString() ?? $from?->deadline?->toDateString()) }}" class="field">
                @error('deadline')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
            </div>
            @if ($editing)
                <div>
                    <label for="ordered_at" class="label">Tanggal pesanan</label>
                    <input id="ordered_at" name="ordered_at" type="date" max="{{ now()->toDateString() }}" value="{{ old('ordered_at', $order->ordered_at?->toDateString()) }}" class="field">
                    @error('ordered_at')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>
            @endif
        </div>
        @unless ($editing)
        <div>
            <label for="status" class="label">Status awal</label>
            <select id="status" name="status" class="field">
                @foreach (\App\Services\OrderService::INITIAL_STATUSES as $st)<option value="{{ $st }}" @selected(old('status', $from ? 'menunggu_dp' : 'calon_pesanan') === $st)>{{ \App\Services\OrderService::STATUSES[$st] }}</option>@endforeach
            </select>
            <p class="mt-1 text-xs text-navy-500">Pilih "Menunggu DP" agar pembeli dapat langsung membayar DP lewat QRIS dinamis setelah harga tersimpan.</p>
        </div>
        @endunless
        <div>
            <label for="brief" class="label">Brief</label>
            <textarea id="brief" name="brief" rows="5" maxlength="2000" class="field">{{ old('brief', $order?->brief ?? ($from ? trim($from->brief . ($from->reference_link ? "\nReferensi: " . $from->reference_link : '')) : '')) }}</textarea>
            @error('brief')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
        </div>
    </fieldset>

    <div class="flex gap-3">
        <button class="btn-primary">Simpan</button>
        <a href="{{ $editing ? route('orders.show', $order->id) : route('orders.index') }}" class="btn-secondary">Batal</a>
    </div>
</form>
<script>
document.querySelectorAll('[data-item-row]').forEach(function (row) {
    var select = row.querySelector('select'), price = row.querySelector('[data-price-input]');
    select.addEventListener('change', function () {
        var p = select.selectedOptions[0] && select.selectedOptions[0].dataset.price;
        if (p && !price.value) { price.value = p; }
    });
});
</script>
@endsection
