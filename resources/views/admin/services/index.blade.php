@extends('layouts.internal')
@use('App\Support\Site')
@section('title', 'Layanan dan harga')
@section('heading', 'Layanan dan harga')
@section('content')
<a href="{{ route('admin.services.create') }}" class="btn-primary">Tambah layanan</a>
<div class="mt-6 overflow-x-auto rounded-xl border border-navy-100 bg-white">
    <table class="w-full text-left text-sm">
        <thead class="border-b border-navy-100 bg-navy-50 text-navy-700">
            <tr><th class="px-4 py-3 font-medium">Urutan</th><th class="px-4 py-3 font-medium">Layanan</th><th class="px-4 py-3 font-medium">Harga</th><th class="px-4 py-3 font-medium">Jenis</th><th class="px-4 py-3 font-medium">Status</th><th class="px-4 py-3"></th></tr>
        </thead>
        <tbody class="divide-y divide-navy-100">
            @forelse ($services as $s)
                <tr>
                    <td class="px-4 py-3 tabular-nums">{{ $s->sort_order }}</td>
                    <td class="px-4 py-3 font-medium">{{ $s->name }}</td>
                    <td class="px-4 py-3 tabular-nums">{{ Site::priceRange($s->price_min, $s->price_max) }}</td>
                    <td class="px-4 py-3">{{ $s->is_addon ? 'Tambahan' : 'Layanan utama' }}</td>
                    <td class="px-4 py-3"><span @class(['rounded-full px-2 py-0.5 text-xs font-medium', 'bg-emerald-100 text-emerald-900' => $s->is_active, 'bg-slate-200 text-slate-700' => ! $s->is_active])>{{ $s->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                    <td class="whitespace-nowrap px-4 py-3 text-right">
                        <a href="{{ route('admin.services.edit', $s) }}" class="text-cyan-700 hover:underline">Ubah</a>
                        <form method="POST" action="{{ route('admin.services.destroy', $s) }}" class="ml-3 inline" onsubmit="return confirm('Hapus layanan ini dari daftar? Pesanan lama tidak terpengaruh.')">@csrf @method('DELETE')<button class="text-rose-700 hover:underline">Hapus</button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-10 text-center text-navy-500">Belum ada layanan.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<p class="mt-4 text-sm text-navy-500">Layanan nonaktif tidak tampil di website dan form pemesanan. Layanan tambahan (misalnya Express) tampil sebagai biaya tambahan.</p>
@endsection
