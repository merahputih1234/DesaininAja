@extends('layouts.internal')
@section('title', 'Persetujuan Sekretaris')
@section('heading', 'Persetujuan Sekretaris')
@section('content')
<div class="mb-4 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
    Perubahan yang diajukan Sekretaris belum diterapkan. Tinjau detailnya sebelum menyetujui atau menolak.
</div>
<div class="overflow-x-auto rounded-2xl border border-navy-100 bg-white">
    <table class="w-full text-left text-sm">
        <thead class="border-b border-navy-100 bg-navy-50 text-navy-700">
            <tr>
                <th class="px-4 py-3 font-medium">Permintaan</th>
                <th class="px-4 py-3 font-medium">Diajukan oleh</th>
                <th class="px-4 py-3 font-medium">Dikirim</th>
                <th class="px-4 py-3 font-medium">Status</th>
                <th class="px-4 py-3"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-navy-100">
            @forelse ($requests as $approval)
                <tr>
                    <td class="px-4 py-3">
                        <p class="font-bold text-[#14214A]">#{{ $approval->id }} · {{ $approval->route_name }}</p>
                        <p class="text-xs text-navy-500">{{ $approval->method }} {{ $approval->uri }}</p>
                    </td>
                    <td class="px-4 py-3">{{ $approval->actor?->name ?? 'Akun dihapus' }}</td>
                    <td class="px-4 py-3 text-xs">{{ $approval->created_at->translatedFormat('d M Y, H:i') }}</td>
                    <td class="px-4 py-3">
                        <span @class([
                            'rounded-full px-2.5 py-0.5 text-xs font-bold',
                            'bg-amber-100 text-amber-900' => $approval->status === 'pending',
                            'bg-rose-100 text-rose-900' => $approval->status === 'failed',
                        ])>{{ $approval->status === 'pending' ? 'Menunggu' : 'Gagal diterapkan' }}</span>
                    </td>
                    <td class="px-4 py-3 text-right">
                        <a href="{{ route('admin.approvals.show', $approval) }}" class="font-bold text-[#1B6F7C] hover:underline">Tinjau</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-10 text-center text-navy-500">Tidak ada permintaan yang menunggu.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $requests->links() }}</div>
@endsection
