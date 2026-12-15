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

        @if ($req->status === 'ditolak')
            <form method="POST" action="{{ route('admin.requests.destroy', $req) }}" class="mt-4" onsubmit="return confirm('Hapus permintaan yang ditolak ini? Tindakan ini tidak dapat dibatalkan.')">
                @csrf
                @method('DELETE')
                <button type="submit" class="w-full rounded-lg border border-rose-200 bg-rose-50 px-4 py-2.5 text-sm font-bold text-rose-700 hover:bg-rose-100">
                    Hapus permintaan
                </button>
            </form>
        @endif
    </section>
</div>

<section class="mt-6 rounded-xl border border-navy-100 bg-white p-6" aria-labelledby="ai-draft-heading">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 id="ai-draft-heading" class="font-display text-lg font-extrabold">Asisten AI (Draft)</h2>
            <p class="text-xs text-navy-500">Hasil AI hanya berupa draft dan tidak dikirim atau disimpan otomatis.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button type="button" data-ai-kind="reply" class="btn-secondary text-sm">Draft balasan WhatsApp</button>
            <button type="button" data-ai-kind="summary" class="btn-secondary text-sm">Draft ringkasan brief</button>
        </div>
    </div>
    <p id="ai-draft-status" class="mt-3 hidden text-sm" role="status"></p>
    <div id="ai-draft-box" class="mt-4 hidden space-y-3">
        <label for="ai-draft-text" class="sr-only">Hasil draft AI</label>
        <textarea id="ai-draft-text" rows="5" class="field mt-0"></textarea>
        <div class="flex flex-wrap gap-2">
            <button type="button" id="ai-copy-btn" class="btn-secondary text-sm">Salin draft</button>
            @if ($req->status !== 'dijadikan_pesanan')
                <button type="button" id="ai-use-note-btn" class="btn-secondary text-sm">Salin ke catatan internal</button>
            @endif
        </div>
    </div>
</section>

<script>
(() => {
    const endpoint = @json(route('admin.requests.ai-draft', $req));
    const csrf = @json(csrf_token());
    const statusEl = document.getElementById('ai-draft-status');
    const boxEl = document.getElementById('ai-draft-box');
    const textEl = document.getElementById('ai-draft-text');

    const setStatus = (msg, isError = false) => {
        statusEl.textContent = msg;
        statusEl.className = 'mt-3 text-sm ' + (isError ? 'text-rose-700' : 'text-navy-600');
    };

    document.querySelectorAll('[data-ai-kind]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            setStatus('Menyusun draft dengan Gemini AI...');
            try {
                const res = await fetch(endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({ kind: btn.dataset.aiKind }),
                });
                const json = await res.json();
                if (!res.ok) {
                    setStatus(json.message || 'Gagal membuat draft.', true);
                    return;
                }
                textEl.value = json.draft || '';
                boxEl.classList.remove('hidden');
                setStatus('Draft siap. Periksa kembali sebelum digunakan.');
            } catch {
                setStatus('Terjadi kesalahan jaringan saat menghubungi server.', true);
            }
        });
    });

    document.getElementById('ai-copy-btn')?.addEventListener('click', async () => {
        if (!textEl.value) return;
        await navigator.clipboard?.writeText(textEl.value);
        setStatus('Draft disalin ke clipboard.');
    });

    document.getElementById('ai-use-note-btn')?.addEventListener('click', () => {
        const noteEl = document.getElementById('admin_note');
        if (!noteEl || !textEl.value) return;
        noteEl.value = textEl.value;
        setStatus('Draft dimasukkan ke catatan internal. Klik "Simpan status" untuk menyimpan.');
    });
})();
</script>
@endsection
