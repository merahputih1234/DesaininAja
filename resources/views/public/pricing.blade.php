@extends('layouts.public')
@use('App\Support\Site')
@section('title', 'Daftar harga')
@section('description', 'Daftar harga jasa desain DesaininAja: poster, CV, paket event, banner, dan biaya express.')
@section('content')
<section class="mx-auto max-w-3xl px-5 pt-14">
    <h1 class="font-display text-4xl font-extrabold">Daftar harga</h1>
    <p class="mt-4 text-lg text-navy-700">Harga final tergantung ukuran dan tingkat kerumitan, dan disepakati sebelum desain dimulai.</p>
    <div class="mt-10 overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b-2 border-navy-900"><tr><th class="py-3 font-semibold">Layanan</th><th class="py-3 text-right font-semibold">Harga</th></tr></thead>
            <tbody class="divide-y divide-navy-100">
                @foreach ($services as $s)
                    <tr><td class="py-4">{{ $s->name }}</td><td class="py-4 text-right font-semibold tabular-nums">{{ $s->price_label }}</td></tr>
                @endforeach
                <tr><td class="py-4">Express (deadline mepet)</td><td class="py-4 text-right font-semibold tabular-nums">+{{ Site::rupiah($expressFee) }}</td></tr>
            </tbody>
        </table>
    </div>
    <ul class="mt-10 space-y-3 text-sm leading-relaxed text-navy-700">
        <li>DP minimal 50% untuk paket event dan pesanan bernilai besar.</li>
        <li>Maksimal 3 revisi mayor per pesanan.</li>
        <li>File final beresolusi tinggi dikirim setelah pelunasan.</li>
    </ul>
    <a href="{{ route('public.order') }}" class="btn-primary mt-10">Isi form pemesanan</a>
</section>
@endsection
