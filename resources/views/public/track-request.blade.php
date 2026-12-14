@extends('layouts.public')
@use('App\Models\OrderRequest')
@use('App\Support\Site')
@section('title', 'Status Permintaan ' . $req->request_no)
@section('band_class', 'bg-aqua text-ink')

@section('page_header')
<header class="pub-wrap py-12">
    <p class="text-sm font-bold uppercase tracking-wider text-ink/70">Status permintaan website</p>
    <h1 class="mt-2 font-display text-[clamp(34px,5vw,56px)] font-extrabold leading-none tracking-tight">{{ $req->request_no }}</h1>
    <p class="mt-4 max-w-xl text-base text-ink/85">Halo <strong>{{ $req->name }}</strong>, berikut perkembangan terbaru permintaan desain Anda.</p>
</header>
@endsection

@section('content')
<section class="pub-wrap py-12">
    <div class="mx-auto max-w-2xl space-y-6">
        <div class="rounded-[24px] border-2 border-[#dfe4f5] bg-white p-6 sm:p-8">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <span class="text-sm font-semibold text-ink/70">Status saat ini</span>
                <span @class([
                    'rounded-full px-3.5 py-1 text-xs font-extrabold',
                    'bg-amber-100 text-amber-900' => in_array($req->status, ['baru', 'dihubungi'], true),
                    'bg-rose-100 text-rose-900' => $req->status === 'ditolak',
                ])>{{ OrderRequest::STATUSES[$req->status] ?? $req->status }}</span>
            </div>

            @if ($req->status === 'ditolak')
                <div class="mt-5 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900">
                    Mohon maaf, permintaan ini belum dapat kami proses saat ini. Silakan hubungi admin melalui WhatsApp untuk diskusi lebih lanjut.
                </div>
            @else
                <div class="mt-5 rounded-2xl border border-cyan-200 bg-cyan-50/70 p-4 text-sm text-ink/90">
                    <strong class="block text-cobalt">Menunggu konfirmasi harga dari admin</strong>
                    Admin sedang meninjau brief Anda. Begitu harga dikonfirmasi dan pesanan dibuat, halaman ini otomatis menampilkan rincian harga &amp; kode <strong>QRIS Dinamis</strong> untuk pembayaran DP.
                </div>
            @endif

            <dl class="mt-6 grid gap-4 border-t border-[#eef1f8] pt-5 text-sm sm:grid-cols-2">
                <div><dt class="text-ink/60">Nama pemesan</dt><dd class="font-semibold">{{ $req->name }}</dd></div>
                <div><dt class="text-ink/60">Layanan</dt><dd class="font-semibold">{{ $req->service_name ?? 'Konsultasi layanan' }}{{ $req->is_express ? ' (Express)' : '' }}</dd></div>
                <div><dt class="text-ink/60">Deadline diinginkan</dt><dd>{{ $req->deadline?->translatedFormat('d F Y') ?? 'Fleksibel' }}</dd></div>
                <div><dt class="text-ink/60">Tanggal kirim</dt><dd>{{ $req->created_at->translatedFormat('d F Y H:i') }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-ink/60">Brief</dt><dd class="mt-1 whitespace-pre-line leading-relaxed text-ink/85">{{ $req->brief }}</dd></div>
            </dl>

            <div class="mt-6 flex flex-wrap gap-3">
                <a href="{{ route('public.track.show', ['kode' => $req->request_no]) }}" class="pub-btn bg-cobalt text-white">Muat ulang status</a>
                @if ($wa = Site::whatsappUrl("Halo DesaininAja, saya ingin cek konfirmasi harga untuk permintaan {$req->request_no}."))
                    <a href="{{ $wa }}" target="_blank" rel="noopener" class="pub-btn bg-ink text-white">Tanya admin di WhatsApp</a>
                @endif
                <a href="{{ route('public.track') }}" class="pub-btn border-2 border-ink text-ink">Cek kode lain</a>
            </div>
        </div>
    </div>
</section>
@endsection
