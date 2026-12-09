@extends('layouts.public')
@section('title', 'Tentang kami')
@section('content')
<section class="mx-auto max-w-3xl px-5 pt-14">
    <h1 class="font-display text-4xl font-extrabold">Tentang DesaininAja</h1>
    @if ($about = \App\Support\Site::setting('about_text'))
        <div class="mt-6 space-y-4 text-lg leading-relaxed text-navy-700">{!! nl2br(e($about)) !!}</div>
    @else
        <p class="mt-6 text-lg leading-relaxed text-navy-700">DesaininAja dimulai sebagai praktik usaha mahasiswa Teknik Informatika Universitas Muhammadiyah Purwokerto pada 2026. Kami melihat banyak UMKM butuh konten promosi rutin tetapi khawatir hasilnya pasaran, jadi setiap desain kami kerjakan dari brief dan dicek keunikannya sebelum dikirim.</p>
    @endif
    <h2 class="mt-14 font-display text-2xl font-extrabold">Tim</h2>
    <dl class="mt-6 divide-y divide-navy-100 border-y border-navy-100">
        @foreach ([
            ['Fakhriza Alwi', 'Pemilik. Menerima brief, menyepakati harga, mengatur jadwal, dan serah terima.'],
            ['Ifan Nur F.', 'Bendahara. Mencatat keuangan dan mengarsipkan pesanan.'],
            ['Fadila Syifa A.', 'Desainer. Poster, logo, banner, dan desain UMKM.'],
            ['Della Agnesica P.', 'Desainer. CV, ID card, lanyard, dan atribut event.'],
            ['Ronggo Nur M.', 'Marketing dan quality control. Konten promosi dan cek keunikan desain.'],
        ] as [$name, $role])
            <div class="grid gap-1 py-4 sm:grid-cols-[12rem_1fr]"><dt class="font-semibold">{{ $name }}</dt><dd class="text-sm leading-relaxed text-navy-700">{{ $role }}</dd></div>
        @endforeach
    </dl>
</section>
@endsection
