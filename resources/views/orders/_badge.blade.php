@php
    $colors = [
        'calon_pesanan' => 'bg-slate-200 text-slate-700', 'menunggu_konfirmasi' => 'bg-slate-200 text-slate-700',
        'menunggu_dp' => 'bg-amber-100 text-amber-900', 'menunggu_pengerjaan' => 'bg-cyan-100 text-cyan-900',
        'sedang_dikerjakan' => 'bg-cyan-100 text-cyan-900', 'menunggu_qc' => 'bg-violet-100 text-violet-900',
        'menunggu_revisi' => 'bg-amber-100 text-amber-900', 'menunggu_pelunasan' => 'bg-amber-100 text-amber-900',
        'selesai' => 'bg-emerald-100 text-emerald-900', 'dibatalkan' => 'bg-rose-100 text-rose-800',
    ];
@endphp
<span class="whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-medium {{ $colors[$status] ?? 'bg-slate-200 text-slate-700' }}">{{ \App\Services\OrderService::STATUSES[$status] ?? $status }}</span>
