@php
    $user = auth()->user();
    $role = $user?->role?->name;
    $links = match ($role) {
        'admin' => [
            ['Dashboard', url('/admin'), 'admin'],
            ['Permintaan website', route('admin.requests.index'), 'admin/permintaan*'],
            ['Pesanan', route('orders.index'), 'pesanan*'],
            ['Pelanggan', route('customers.index'), 'pelanggan*'],
            ['Keuangan', route('finance.index'), 'keuangan*'],
            ['Layanan dan harga', route('admin.services.index'), 'admin/layanan*'],
            ['Portofolio', route('admin.portfolio.index'), 'admin/portofolio*'],
            ['Testimoni', route('admin.testimonials.index'), 'admin/testimoni*'],
            ['Kontak dan teks halaman', route('admin.content.edit'), 'admin/konten*'],
        ],
        'bendahara' => [['Dashboard', url('/bendahara'), 'bendahara'], ['Pesanan', route('orders.index'), 'pesanan*'], ['Pelanggan', route('customers.index'), 'pelanggan*'], ['Keuangan', route('finance.index'), 'keuangan*']],
        'karyawan' => [['Dashboard', url('/karyawan'), 'karyawan'], ['Pesanan saya', route('orders.index'), 'pesanan*'], ['Ajukan pengeluaran', route('finance.mine'), 'pengajuan*']],
        default => [],
    };
    $newRequests = $role === 'admin' ? \App\Models\OrderRequest::where('status', 'baru')->count() : 0;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title', 'Dashboard') | DesaininAja</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-navy-50 font-sans text-navy-900 antialiased">
<div class="md:flex md:min-h-screen">
    <aside class="bg-navy-950 text-navy-100 md:w-60 md:shrink-0">
        <div class="flex items-center justify-between px-5 py-5">
            <a href="{{ url('/') }}" class="font-display text-lg font-extrabold text-white">Desainin<span class="text-cyan-400">Aja</span></a>
            <span class="rounded bg-navy-800 px-2 py-0.5 text-xs capitalize">{{ $role }}</span>
        </div>
        <nav class="flex gap-1 overflow-x-auto px-3 pb-3 md:block md:space-y-1" aria-label="Menu internal">
            @foreach ($links as [$label, $href, $pattern])
                <a href="{{ $href }}" @class(['flex items-center justify-between whitespace-nowrap rounded-lg px-3 py-2 text-sm hover:bg-navy-800', 'bg-navy-800 text-white' => request()->is($pattern)])>
                    {{ $label }}
                    @if ($label === 'Permintaan website' && $newRequests > 0)
                        <span class="ml-2 rounded-full bg-cyan-500 px-2 text-xs font-semibold text-navy-950">{{ $newRequests }}</span>
                    @endif
                </a>
            @endforeach
            <a href="{{ url('/password') }}" class="block whitespace-nowrap rounded-lg px-3 py-2 text-sm hover:bg-navy-800">Ganti kata sandi</a>
            <form method="POST" action="{{ url('/logout') }}">@csrf<button class="w-full whitespace-nowrap rounded-lg px-3 py-2 text-left text-sm hover:bg-navy-800">Keluar</button></form>
        </nav>
    </aside>
    <main class="min-w-0 flex-1 p-5 md:p-8">
        <p class="text-sm text-navy-500">{{ $user?->name }}</p>
        <h1 class="mt-1 font-display text-2xl font-extrabold">@yield('heading')</h1>
        @if (session('status'))
            <div class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('status') }}</div>
        @endif
        <div class="mt-6">@yield('content')</div>
    </main>
</div>
</body>
</html>
