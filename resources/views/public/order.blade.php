@extends('layouts.public')
@use('App\Support\Site')
@use('App\Models\OrderRequest')
@section('title', 'Form pemesanan')
@section('band_class', 'bg-cobalt text-white')

@section('page_header')
<header class="pub-wrap py-12">
    <h1 class="anim-hero-1 font-display text-[clamp(40px,6vw,64px)] font-extrabold leading-none tracking-tight">{{ Site::text('order_title') }}</h1>
    <p class="anim-hero-2 mt-5 max-w-[580px] text-[19px] leading-relaxed text-white/90">{{ Site::text('order_subtitle') }}</p>
</header>
@endsection

@section('content')
<section class="pub-wrap py-12">
    <div class="anim-hero-2 max-w-2xl rounded-[24px] border-2 border-[#dfe4f5] bg-white p-6 sm:p-9">
        @if ($errors->any())
            <div class="mb-6 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800" role="alert">Periksa kembali isian yang ditandai.</div>
        @endif

        <form method="POST" action="{{ route('public.order.store') }}" class="space-y-6" novalidate>
            @csrf
            <div class="hidden" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

            <div>
                <label for="name" class="label">Nama atau nama usaha</label>
                <input id="name" name="name" value="{{ old('name') }}" required maxlength="100" class="field" autocomplete="name">
                @error('name')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
            </div>
            <div class="grid gap-6 sm:grid-cols-2">
                <div>
                    <label for="whatsapp" class="label">Nomor WhatsApp</label>
                    <input id="whatsapp" name="whatsapp" value="{{ old('whatsapp') }}" required inputmode="tel" placeholder="081234567890" class="field" autocomplete="tel">
                    @error('whatsapp')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="email" class="label">Email <span class="font-normal text-navy-500">(opsional)</span></label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" class="field" autocomplete="email">
                    @error('email')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>
            </div>
            <div class="grid gap-6 sm:grid-cols-2">
                <div>
                    <label for="customer_type" class="label">Anda memesan sebagai</label>
                    <select id="customer_type" name="customer_type" class="field" required>
                        @foreach (OrderRequest::CUSTOMER_TYPES as $value => $label)
                            <option value="{{ $value }}" @selected(old('customer_type') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('customer_type')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="service_id" class="label">Layanan</label>
                    <select id="service_id" name="service_id" class="field">
                        <option value="">Belum tahu, mohon dibantu</option>
                        @foreach ($services as $s)
                            <option value="{{ $s->id }}" @selected((int) $selected === (int) $s->id)>{{ $s->name }} ({{ $s->price_label }})</option>
                        @endforeach
                    </select>
                    @error('service_id')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>
            </div>
            <div class="grid gap-6 sm:grid-cols-2">
                <div>
                    <label for="deadline" class="label">Deadline <span class="font-normal text-navy-500">(opsional)</span></label>
                    <input id="deadline" name="deadline" type="date" value="{{ old('deadline') }}" min="{{ now()->toDateString() }}" class="field">
                    @error('deadline')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>
                <label class="flex items-start gap-3 self-end rounded-xl bg-mist p-3.5 text-sm">
                    <input type="hidden" name="is_express" value="0">
                    <input type="checkbox" name="is_express" value="1" class="mt-0.5 size-4 accent-cobalt" @checked(old('is_express'))>
                    <span>Perlu express <span class="block text-ink/70">Tambahan {{ Site::rupiah($expressFee) }}</span></span>
                </label>
            </div>
            <div>
                <label for="brief" class="label">Ceritakan kebutuhan desain Anda</label>
                <textarea id="brief" name="brief" rows="6" required minlength="20" maxlength="2000" class="field" placeholder="Contoh: poster promo menu baru, ukuran feeds Instagram, warna hijau-putih, teks utama 'Diskon 20% minggu ini'.">{{ old('brief') }}</textarea>
                @error('brief')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="reference_link" class="label">Link referensi <span class="font-normal text-navy-500">(opsional)</span></label>
                <input id="reference_link" name="reference_link" type="url" value="{{ old('reference_link') }}" placeholder="https://" class="field">
                @error('reference_link')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
            </div>
            <p class="text-xs text-ink/70">Data Anda hanya dipakai untuk menghubungi Anda soal pesanan ini.</p>
            <button type="submit" class="pub-btn w-full bg-cobalt text-white sm:w-auto">Kirim permintaan</button>
        </form>
    </div>
</section>
@endsection
