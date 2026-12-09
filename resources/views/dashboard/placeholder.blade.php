@extends('layouts.internal')
@section('title', 'Dashboard')
@section('heading', 'Halo, ' . auth()->user()->name)
@section('content')
@php
    $user = auth()->user();
    $isAdmin = $user->hasRole('admin');
    $isKaryawan = $user->hasRole('karyawan');

    $open = \App\Models\Order::visibleTo($user)->whereNotIn('status', ['selesai', 'dibatalkan']);
    $openCount = (clone $open)->count();
    $nextDeadline = (clone $open)->whereNotNull('deadline_at')->orderBy('deadline_at')->first();

    $cards = [[
        $isKaryawan ? 'Pesanan saya' : 'Pesanan',
        $openCount . ' pesanan sedang berjalan' . ($nextDeadline ? ', deadline terdekat ' . $nextDeadline->deadline_at->translatedFormat('d M Y') : ''),
        route('orders.index'),
    ]];
    if (! $isKaryawan) {
        $cards[] = ['Pelanggan', 'Daftar dan riwayat pelanggan', route('customers.index')];
    }
    if ($isAdmin) {
        $newRequests = \App\Models\OrderRequest::where('status', 'baru')->count();
        $cards[] = ['Permintaan website', $newRequests . ' permintaan baru menunggu', route('admin.requests.index')];
        $cards[] = ['Layanan dan harga', 'Ubah harga dan daftar layanan', route('admin.services.index')];
        $cards[] = ['Portofolio', 'Kelola karya yang tampil di website', route('admin.portfolio.index')];
        $cards[] = ['Testimoni', 'Kelola testimoni klien', route('admin.testimonials.index')];
        $cards[] = ['Kontak dan teks halaman', 'WhatsApp, Instagram, dan teks Tentang Kami', route('admin.content.edit')];
    }
@endphp
<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
    @foreach ($cards as [$title, $text, $href])
        <a href="{{ $href }}" class="rounded-xl border border-navy-100 bg-white p-5 transition-colors hover:border-cyan-500">
            <h2 class="font-display text-lg font-extrabold">{{ $title }}</h2>
            <p class="mt-1 text-sm text-navy-700">{{ $text }}</p>
        </a>
    @endforeach
</div>
<p class="mt-8 text-sm text-navy-500">Ringkasan keuangan dan grafik akan ditambahkan di tahap berikutnya.</p>
@endsection