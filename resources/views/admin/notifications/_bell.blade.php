@php
    $bellUnread = $adminUnreadCount ?? \App\Models\AdminNotification::unread()->count();
@endphp
<div class="relative" data-admin-notif-bell>
    <button type="button"
        data-notif-toggle
        aria-label="Notifikasi admin"
        aria-expanded="false"
        class="relative inline-flex size-11 cursor-pointer items-center justify-center rounded-[12px] bg-white text-[#14214A] shadow-[0_4px_14px_rgba(20,33,74,0.07)] transition-colors hover:bg-[#FEC93B]">
        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/>
            <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>
        </svg>
        <span data-notif-badge @class([
            'absolute -right-1 -top-1 inline-flex min-w-5 items-center justify-center rounded-full bg-rose-600 px-1.5 py-0.5 text-[10px] font-extrabold leading-none text-white',
            'hidden' => $bellUnread <= 0,
        ])>{{ $bellUnread > 99 ? '99+' : $bellUnread }}</span>
    </button>

    <div data-notif-dropdown class="fixed inset-x-4 top-20 z-50 hidden rounded-[18px] border border-[#DDE3F0] bg-white shadow-xl sm:absolute sm:inset-x-auto sm:right-0 sm:top-13 sm:w-[376px]">
        <div class="flex items-center justify-between border-b border-[#EDF0F7] px-4 py-3">
            <div>
                <h3 class="font-display text-sm font-extrabold text-[#14214A]">Notifikasi Admin</h3>
                <p class="text-[11px] text-[#4A5778]">Live Windows notif &amp; ringtone aktif</p>
            </div>
            <button type="button" data-notif-read-all class="cursor-pointer text-xs font-bold text-[#1B6F7C] hover:underline">Tandai dibaca</button>
        </div>

        <div class="border-b border-[#EDF0F7] bg-[#F7F9FD] px-4 py-2.5 text-[11px]">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <button type="button" data-notif-sound-toggle class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-[#DDE3F0] bg-white px-2.5 py-1 font-bold text-[#14214A] hover:border-[#14214A]">
                    <span data-notif-sound-label>Ringtone: Nyala</span>
                </button>
                <div class="flex items-center gap-1.5">
                    <button type="button" data-notif-test class="cursor-pointer rounded-lg bg-[#FEC93B] px-2.5 py-1 font-extrabold text-[#14214A] hover:bg-[#FDB913]">
                        Tes notif &amp; bunyi
                    </button>
                    <button type="button" data-notif-win-enable class="hidden cursor-pointer rounded-lg bg-[#14214A] px-2.5 py-1 font-bold text-white hover:bg-[#1F3272]">
                        Izinkan Windows
                    </button>
                </div>
            </div>
            <p data-notif-win-status class="mt-1.5 text-[10px] text-[#4A5778]"></p>
        </div>

        <div data-notif-list class="max-h-80 divide-y divide-[#EDF0F7] overflow-y-auto">
            <p class="px-4 py-6 text-center text-xs text-[#4A5778]">Memuat notifikasi...</p>
        </div>
        <div class="border-t border-[#EDF0F7] px-4 py-2.5 text-center">
            <a href="{{ route('admin.notifications.index') }}" class="text-xs font-extrabold text-[#14214A] hover:text-[#1B6F7C]">Lihat semua notifikasi →</a>
        </div>
    </div>
</div>
