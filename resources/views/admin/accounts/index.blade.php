@extends('layouts.internal')
@section('title', 'Akun Tim, Sekretaris & Admin')
@section('heading', 'Akun Tim, Sekretaris & Admin')
@section('content')
<div class="flex flex-wrap items-center justify-between gap-3">
    <form method="GET" class="flex flex-wrap items-center gap-2">
        <label for="q" class="sr-only">Cari akun</label>
        <input id="q" name="q" value="{{ $search }}" placeholder="Nama, email, atau jabatan" class="field mt-0 w-64">
        <label for="role" class="sr-only">Filter peran</label>
        <select id="role" name="role" class="field mt-0 w-44">
            <option value="">Semua peran ({{ $counts['total'] }})</option>
            <option value="karyawan" @selected($roleFilter === 'karyawan')>Tim ({{ $counts['karyawan'] }})</option>
            <option value="sekretaris" @selected($roleFilter === 'sekretaris')>Sekretaris ({{ $counts['sekretaris'] }})</option>
            <option value="bendahara" @selected($roleFilter === 'bendahara')>Bendahara ({{ $counts['bendahara'] }})</option>
            <option value="admin" @selected($roleFilter === 'admin')>Admin ({{ $counts['admin'] }})</option>
        </select>
        <button class="btn-secondary">Filter</button>
        @if ($search !== '' || $roleFilter)
            <a href="{{ route('admin.accounts.index') }}" class="text-xs font-bold text-[#1B6F7C] hover:underline">Reset</a>
        @endif
    </form>
    <a href="{{ route('admin.accounts.create') }}" class="rounded-[12px] bg-[#FEC93B] px-5 py-3 text-sm font-extrabold text-[#14214A] shadow-xs transition-colors hover:bg-[#FDB913]">+ Tambah akun</a>
</div>

<div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
    <div class="rounded-2xl border border-navy-100 bg-white px-4 py-3">
        <p class="text-xs font-medium text-[#4A5778]">Semua akun</p>
        <p class="mt-1 font-display text-2xl font-extrabold text-[#14214A]">{{ $counts['total'] }} <span class="text-xs font-semibold text-emerald-700">({{ $counts['active'] }} aktif)</span></p>
    </div>
    <div class="rounded-2xl border border-navy-100 bg-white px-4 py-3">
        <p class="text-xs font-medium text-[#4A5778]">Tim</p>
        <p class="mt-1 font-display text-2xl font-extrabold text-[#14214A]">{{ $counts['karyawan'] }}</p>
    </div>
    <div class="rounded-2xl border border-navy-100 bg-white px-4 py-3">
        <p class="text-xs font-medium text-[#4A5778]">Sekretaris</p>
        <p class="mt-1 font-display text-2xl font-extrabold text-[#14214A]">{{ $counts['sekretaris'] }}</p>
    </div>
    <div class="rounded-2xl border border-navy-100 bg-white px-4 py-3">
        <p class="text-xs font-medium text-[#4A5778]">Bendahara</p>
        <p class="mt-1 font-display text-2xl font-extrabold text-[#14214A]">{{ $counts['bendahara'] }}</p>
    </div>
    <div class="rounded-2xl border border-navy-100 bg-white px-4 py-3">
        <p class="text-xs font-medium text-[#4A5778]">Admin</p>
        <p class="mt-1 font-display text-2xl font-extrabold text-[#14214A]">{{ $counts['admin'] }}</p>
    </div>
</div>

<div class="mt-5 overflow-x-auto rounded-2xl border border-navy-100 bg-white">
    <table class="w-full text-left text-sm">
        <thead class="border-b border-navy-100 bg-navy-50 text-navy-700">
            <tr>
                <th class="px-4 py-3 font-medium">Nama &amp; Email</th>
                <th class="px-4 py-3 font-medium">Peran</th>
                <th class="px-4 py-3 font-medium">Jabatan</th>
                <th class="px-4 py-3 font-medium">WhatsApp</th>
                <th class="px-4 py-3 text-right font-medium">Pesanan</th>
                <th class="px-4 py-3 font-medium">Status</th>
                <th class="px-4 py-3 font-medium">Terakhir masuk</th>
                <th class="px-4 py-3"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-navy-100">
            @forelse ($accounts as $acc)
                @php
                    $roleName = $acc->role?->name;
                    $empId = $acc->employee?->id;
                    $assignedCount = $empId ? (int) ($orderCounts[$empId] ?? 0) : 0;
                @endphp
                <tr>
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-2.5">
                            @if ($acc->avatar_path)
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($acc->avatar_path) }}" alt="" class="size-9 rounded-full object-cover">
                            @else
                                <span class="flex size-9 items-center justify-center rounded-full bg-navy-100 text-xs font-extrabold text-[#14214A]" aria-hidden="true">{{ mb_strtoupper(mb_substr($acc->name, 0, 1)) }}</span>
                            @endif
                            <div>
                                <p class="font-bold text-[#14214A]">{{ $acc->name }}</p>
                                <p class="text-xs text-[#4A5778]">{{ $acc->email }}</p>
                            </div>
                        </div>
                    </td>
                    <td class="px-4 py-3">
                        <span @class([
                            'rounded-full px-2.5 py-0.5 text-xs font-bold',
                            'bg-cyan-100 text-cyan-900' => $roleName === 'karyawan',
                            'bg-violet-100 text-violet-900' => $roleName === 'sekretaris',
                            'bg-amber-100 text-amber-900' => $roleName === 'bendahara',
                            'bg-indigo-100 text-indigo-900' => $roleName === 'admin',
                        ])>{{ $acc->role?->label ?? $roleName }}</span>
                    </td>
                    <td class="px-4 py-3 text-[#14214A]">{{ $acc->employee?->position ?? '-' }}</td>
                    <td class="px-4 py-3 tabular-nums text-[#4A5778]">{{ $acc->whatsapp ?? ($acc->employee?->phone ? '+' . $acc->employee->phone : '-') }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ $assignedCount }}</td>
                    <td class="px-4 py-3">
                        <span @class([
                            'rounded-full px-2.5 py-0.5 text-xs font-semibold',
                            'bg-emerald-100 text-emerald-900' => $acc->is_active,
                            'bg-slate-200 text-slate-700' => ! $acc->is_active,
                        ])>{{ $acc->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                    </td>
                    <td class="px-4 py-3 text-xs tabular-nums text-[#4A5778]">
                        {{ $acc->last_login_at ? $acc->last_login_at->translatedFormat('d M Y, H:i') : 'Belum pernah' }}
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-right">
                        <a href="{{ route('admin.accounts.edit', $acc) }}" class="font-bold text-[#1B6F7C] hover:underline">Ubah</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="px-4 py-10 text-center text-navy-500">Belum ada akun yang cocok.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $accounts->links() }}</div>

<div class="mt-6 rounded-2xl border border-navy-100 bg-white p-4 text-xs text-[#4A5778]">
    <p class="font-bold text-[#14214A]">Catatan pengelolaan akun</p>
    <p class="mt-1">Admin dapat mengelola akun Tim, Sekretaris, Bendahara, dan Admin. Foto akun dapat diperbarui di sini atau oleh pemilik akun melalui Pengaturan akun.</p>
</div>
@endsection
