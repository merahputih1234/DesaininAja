@extends('layouts.internal')
@section('title', 'Tinjau permintaan #' . $approval->id)
@section('heading', 'Tinjau permintaan #' . $approval->id)
@section('content')
<div class="max-w-3xl space-y-5">
    @if ($errors->any())
        <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800" role="alert">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <section class="rounded-2xl border border-navy-100 bg-white p-6">
        <dl class="grid gap-4 sm:grid-cols-2">
            <div><dt class="text-xs text-navy-500">Diajukan oleh</dt><dd class="font-bold">{{ $approval->actor?->name ?? 'Akun dihapus' }}</dd></div>
            <div><dt class="text-xs text-navy-500">Waktu</dt><dd>{{ $approval->created_at->translatedFormat('d M Y, H:i') }}</dd></div>
            <div><dt class="text-xs text-navy-500">Aksi</dt><dd class="font-mono text-sm">{{ $approval->method }} {{ $approval->route_name }}</dd></div>
            <div><dt class="text-xs text-navy-500">Status</dt><dd>{{ $approval->status }}</dd></div>
        </dl>
        @if ($approval->review_note)
            <p class="mt-4 rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-800">{{ $approval->review_note }}</p>
        @endif
    </section>

    <section class="rounded-2xl border border-navy-100 bg-white p-6">
        <h2 class="font-display text-lg font-extrabold text-[#14214A]">Rincian perubahan yang diminta</h2>
        <dl class="mt-4 divide-y divide-navy-100">
            @foreach ($approval->reviewFields() as $field => $value)
                <div class="grid gap-1 py-3 sm:grid-cols-[12rem_1fr]">
                    <dt class="break-all text-xs font-semibold text-navy-500">{{ $field }}</dt>
                    <dd class="break-words text-sm text-[#14214A]">{{ $value !== '' ? $value : '(kosong)' }}</dd>
                </div>
            @endforeach
        </dl>
        <p class="mt-3 text-xs text-navy-500">Nilai kata sandi tidak ditampilkan. Persetujuan menjalankan aksi dengan validasi dan hak akses aplikasi.</p>
    </section>

    @if (in_array($approval->status, ['pending', 'failed'], true))
        <div class="flex flex-wrap gap-3">
            @if ($approval->status === 'pending')
                <form method="POST" action="{{ route('admin.approvals.approve', $approval) }}" onsubmit="return confirm('Setujui dan terapkan permintaan ini?')">
                    @csrf
                    <button class="btn-primary">Setujui dan terapkan</button>
                </form>
            @endif
            <form method="POST" action="{{ route('admin.approvals.reject', $approval) }}" class="flex flex-wrap items-end gap-2" onsubmit="return confirm('Tolak permintaan ini?')">
                @csrf
                <div>
                    <label for="review_note" class="label">Alasan penolakan</label>
                    <input id="review_note" name="review_note" required maxlength="500" class="field">
                    @error('review_note')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>
                <button class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-sm font-bold text-rose-800 hover:bg-rose-100">Tolak</button>
            </form>
        </div>
    @endif
    <a href="{{ route('admin.approvals.index') }}" class="btn-secondary inline-flex">Kembali ke daftar</a>
</div>
@endsection
