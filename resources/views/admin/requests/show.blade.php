@extends('layouts.internal')
@use('App\Models\OrderRequest')
@use('App\Support\Site')
@section('title', $req->request_no)
@section('heading', 'Permintaan ' . $req->request_no)
@section('content')
<a href="{{ route('admin.requests.index') }}" class="text-sm text-cyan-700 hover:underline">Kembali ke daftar</a>
<div class="mt-4 grid gap-6 lg:grid-cols-[1fr_20rem]">
    <section class="rounded-xl border border-navy-100 bg-white p-6">
        <dl class="grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
            <div><dt class="text-navy-500">Pemesan</dt><dd class="font-semibold">{{ $req->name }}</dd></div>
            <div><dt class="text-navy-500">Jenis</dt><dd>{{ OrderRequest::CUSTOMER_TYPES[$req->customer_type] ?? $req->customer_type }}</dd></div>
            <div><dt class="text-navy-500">WhatsApp</dt><dd><a href="{{ Site::whatsappUrl('Halo ' . $req->name . ', kami dari DesaininAja soal permintaan ' . $req->request_no . '.', $req->whatsapp) }}" class="text-cyan-700 underline" target="_blank" rel="noopener">+{{ $req->whatsapp }}</a></dd></div>
            <div><dt class="text-navy-500">Email</dt><dd>{{ $req->email ?? '-' }}</dd></div>
            <div><dt class="text-navy-500">Layanan</dt><dd>{{ $req->service_name ?? 'Belum dipilih' }}{{ $req->is_express ? ' (express)' : '' }}</dd></div>
            <div><dt class="text-navy-500">Deadline</dt><dd>{{ $req->deadline?->translatedFormat('d F Y') ?? '-' }}</dd></div>
            <div class="sm:col-span-2"><dt class="text-navy-500">Brief</dt><dd class="mt-1 whitespace-pre-line leading-relaxed">{{ $req->brief }}</dd></div>
            @if ($req->reference_link)
                <div class="sm:col-span-2"><dt class="text-navy-500">Referensi</dt><dd><a href="{{ $req->reference_link }}" class="break-all text-cyan-700 underline" target="_blank" rel="noopener nofollow">{{ $req->reference_link }}</a></dd></div>
            @endif
            <div><dt class="text-navy-500">Masuk</dt><dd>{{ $req->created_at->translatedFormat('d F Y H:i') }}</dd></div>
            <div><dt class="text-navy-500">Terakhir ditangani</dt><dd>{{ $req->handler?->name ? $req->handler->name . ', ' . $req->handled_at?->translatedFormat('d M Y H:i') : '-' }}</dd></div>
        </dl>
    </section>
    <section class="rounded-xl border border-navy-100 bg-white p-6">
        @if ($req->status === 'dijadikan_pesanan')
            <p class="text-sm">Permintaan ini sudah menjadi pesanan.</p>
            @if ($req->order_id)<a href="{{ route('orders.show', $req->order_id) }}" class="btn-secondary mt-3 w-full">Buka pesanan</a>@endif
        @else
            <form method="POST" action="{{ route('admin.requests.update', $req) }}" class="space-y-4">
                @csrf @method('PATCH')
                <div>
                    <label for="status" class="label">Status</label>
                    <select id="status" name="status" class="field">
                        @foreach (['baru', 'dihubungi', 'ditolak'] as $s)
                            <option value="{{ $s }}" @selected($req->status === $s)>{{ OrderRequest::STATUSES[$s] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="admin_note" class="label">Catatan internal</label>
                    <textarea id="admin_note" name="admin_note" rows="4" maxlength="1000" class="field">{{ old('admin_note', $req->admin_note) }}</textarea>
                    @error('admin_note')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>
                <button class="btn-primary w-full">Simpan status</button>
            </form>
            @if ($req->status !== 'ditolak')
                <a href="{{ route('orders.create', ['permintaan' => $req->id]) }}" class="btn-secondary mt-4 w-full">Buat pesanan dari permintaan ini</a>
            @endif
        @endif
    </section>
</div>
@endsection
