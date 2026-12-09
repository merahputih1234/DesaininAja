@extends('layouts.public')
@section('title', 'Cara pemesanan')
@section('content')
<section class="mx-auto max-w-3xl px-5 pt-14">
    <h1 class="font-display text-4xl font-extrabold">Cara pemesanan</h1>
    <ol class="mt-10 space-y-8">
        @foreach ([
            ['Hubungi kami', 'Isi form pemesanan, chat WhatsApp, atau DM Instagram.'],
            ['Isi brief', 'Referensi warna, gaya visual, teks utama, dan deadline. Brief disetujui sebelum desain dimulai.'],
            ['Sepakati harga', 'Termasuk pilihan express bila deadline mepet.'],
            ['Bayar DP', 'Minimal 50% untuk paket event dan pesanan bernilai besar.'],
            ['Desain dikerjakan', 'Desainer mengerjakan, lalu quality control memeriksa keunikannya.'],
            ['Revisi', 'Draf dikirim dan bisa direvisi sampai 3 kali revisi mayor. Mohon konfirmasi draf dalam 1 × 24 jam.'],
            ['Pelunasan dan file final', 'File beresolusi tinggi dikirim setelah pelunasan.'],
        ] as $i => [$title, $text])
            <li class="grid grid-cols-[3rem_1fr] gap-4">
                <span class="font-display text-3xl font-extrabold text-cyan-600" aria-hidden="true">{{ $i + 1 }}</span>
                <div><h2 class="font-semibold">{{ $title }}</h2><p class="mt-1 text-sm leading-relaxed text-navy-700">{{ $text }}</p></div>
            </li>
        @endforeach
    </ol>
    <a href="{{ route('public.order') }}" class="btn-primary mt-12">Isi form pemesanan</a>
</section>
@endsection
