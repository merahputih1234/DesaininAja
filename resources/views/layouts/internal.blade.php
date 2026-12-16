@php
    $user = auth()->user();
    $role = $user?->role?->name;
    $links = match ($role) {
        'admin' => [
            ['Dashboard', url('/admin'), 'admin'],
            ['Notifikasi', route('admin.notifications.index'), 'admin/notifikasi*'],
            ['Persetujuan Sekretaris', route('admin.approvals.index'), 'admin/persetujuan*'],
            ['Permintaan website', route('admin.requests.index'), 'admin/permintaan*'],
            ['Pesanan', route('orders.index'), 'pesanan*'],
            ['Pelanggan', route('customers.index'), 'pelanggan*'],
            ['Akun Tim & Peran', route('admin.accounts.index'), 'admin/akun*'],
            ['Keuangan', route('finance.index'), 'keuangan*'],
            ['QRIS dinamis', route('admin.qris.edit'), 'admin/qris*'],
            ['Layanan dan harga', route('admin.services.index'), 'admin/layanan*'],
            ['Portofolio', route('admin.portfolio.index'), 'admin/portofolio*'],
            ['Testimoni', route('admin.testimonials.index'), 'admin/testimoni*'],
            ['Isi web utama & kontak', route('admin.content.edit'), 'admin/konten*'],
        ],
        'sekretaris' => [
            ['Dashboard', url('/admin'), 'admin'],
            ['Notifikasi', route('admin.notifications.index'), 'admin/notifikasi*'],
            ['Permintaan website', route('admin.requests.index'), 'admin/permintaan*'],
            ['Pesanan', route('orders.index'), 'pesanan*'],
            ['Pelanggan', route('customers.index'), 'pelanggan*'],
            ['Akun Tim & Peran', route('admin.accounts.index'), 'admin/akun*'],
            ['Keuangan', route('finance.index'), 'keuangan*'],
            ['QRIS dinamis', route('admin.qris.edit'), 'admin/qris*'],
            ['Layanan dan harga', route('admin.services.index'), 'admin/layanan*'],
            ['Portofolio', route('admin.portfolio.index'), 'admin/portofolio*'],
            ['Testimoni', route('admin.testimonials.index'), 'admin/testimoni*'],
            ['Isi web utama & kontak', route('admin.content.edit'), 'admin/konten*'],
        ],
        'bendahara' => [
            ['Dashboard', url('/bendahara'), 'bendahara'],
            ['Pesanan', route('orders.index'), 'pesanan*'],
            ['Pelanggan', route('customers.index'), 'pelanggan*'],
            ['Keuangan', route('finance.index'), 'keuangan*'],
        ],
        'karyawan' => [
            ['Tugas saya', url('/karyawan'), 'karyawan'],
            ['Pesanan', route('orders.index'), 'pesanan*'],
            ['Ajukan pengeluaran', route('finance.mine'), 'pengajuan*'],
        ],
        default => [],
    };
    $newRequests = in_array($role, ['admin', 'sekretaris'], true) ? \App\Models\OrderRequest::where('status', 'baru')->count() : 0;
    $pendingQris = in_array($role, ['admin', 'sekretaris', 'bendahara'], true) ? \App\Models\PaymentConfirmation::where('status', 'pending')->count() : 0;
    $adminUnreadCount = in_array($role, ['admin', 'sekretaris'], true) ? \App\Models\AdminNotification::unread()->count() : 0;
    $pendingApprovalCount = $role === 'admin' ? \App\Models\SecretaryApprovalRequest::where('status', 'pending')->count() : 0;
    $isDashboardRoute = request()->is('admin', 'bendahara', 'karyawan');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>@yield('title', 'Dashboard') | DesaininAja</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-desaininaja.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,700;12..96,800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F4F6FB] font-sans text-[#14214A] antialiased">
<div class="scroll-progress-bar" data-scroll-progress aria-hidden="true"></div>
<div class="md:flex md:min-h-screen">
    <aside class="flex flex-col bg-[#14214A] px-4 py-5 text-[#C9D3EC] md:w-[248px] md:shrink-0">
        <div class="flex items-center justify-between gap-2.5 px-1.5 md:mb-6">
            <a href="{{ route('public.home') }}" class="flex items-center gap-2.5" title="Buka website utama DesaininAja">
                <img src="{{ asset('images/logo-desaininaja.png') }}" alt="Logo DesaininAja" class="size-11 rounded-full bg-white object-cover">
                <div>
                    <span class="block font-display text-[19px] font-extrabold leading-tight text-white">Desainin<span class="text-[#FEC93B]">Aja</span></span>
                    <span class="block text-[11px] font-medium text-[#72C1CB]">{{ $user?->role?->label ?? $role }}</span>
                </div>
            </a>
            <a href="{{ route('public.home') }}" class="inline-flex items-center gap-1 rounded-lg bg-[#1F3272] px-2.5 py-1.5 text-xs font-semibold text-[#FEC93B] md:hidden">Web</a>
        </div>

        <nav class="mt-4 flex gap-1 overflow-x-auto pb-2 md:mt-0 md:block md:space-y-0.5 md:pb-0" aria-label="Menu internal">
            @foreach ($links as [$label, $href, $pattern])
                @php $active = request()->is($pattern); @endphp
                <a href="{{ $href }}" @class([
                    'flex items-center justify-between whitespace-nowrap rounded-[12px] px-4 py-2.5 text-sm transition-colors',
                    'bg-[#FEC93B] font-extrabold text-[#14214A]' => $active,
                    'text-[#C9D3EC] hover:bg-[#1F3272] hover:text-white' => ! $active,
                ])>
                    <span>{{ $label }}</span>
                    @if ($label === 'Notifikasi' && $adminUnreadCount > 0)
                        <span data-notif-sidebar-badge @class([
                            'ml-2 rounded-full px-2 py-0.5 text-xs font-bold',
                            'bg-[#14214A] text-[#FEC93B]' => $active,
                            'bg-rose-500 text-white' => ! $active,
                        ])>{{ $adminUnreadCount }}</span>
                    @elseif ($label === 'Persetujuan Sekretaris' && $pendingApprovalCount > 0)
                        <span @class([
                            'ml-2 rounded-full px-2 py-0.5 text-xs font-bold',
                            'bg-[#14214A] text-[#FEC93B]' => $active,
                            'bg-rose-500 text-white' => ! $active,
                        ])>{{ $pendingApprovalCount }}</span>
                    @elseif ($label === 'Permintaan website' && $newRequests > 0)
                        <span @class([
                            'ml-2 rounded-full px-2 py-0.5 text-xs font-bold',
                            'bg-[#14214A] text-[#FEC93B]' => $active,
                            'bg-[#FEC93B] text-[#14214A]' => ! $active,
                        ])>{{ $newRequests }}</span>
                    @elseif ($label === 'Pesanan' && $pendingQris > 0)
                        <span @class([
                            'ml-2 rounded-full px-2 py-0.5 text-xs font-bold',
                            'bg-[#14214A] text-[#FEC93B]' => $active,
                            'bg-amber-400 text-[#14214A]' => ! $active,
                        ]) title="{{ $pendingQris }} bukti QRIS pending">{{ $pendingQris }}</span>
                    @endif
                </a>
            @endforeach

            <a href="{{ route('profile.edit') }}" @class([
                'block whitespace-nowrap rounded-[12px] px-4 py-2.5 text-sm transition-colors',
                'bg-[#FEC93B] font-extrabold text-[#14214A]' => request()->is('akun-saya'),
                'text-[#C9D3EC] hover:bg-[#1F3272] hover:text-white' => ! request()->is('akun-saya'),
            ])>Pengaturan akun</a>

            <a href="{{ url('/password') }}" @class([
                'block whitespace-nowrap rounded-[12px] px-4 py-2.5 text-sm transition-colors',
                'bg-[#FEC93B] font-extrabold text-[#14214A]' => request()->is('password'),
                'text-[#C9D3EC] hover:bg-[#1F3272] hover:text-white' => ! request()->is('password'),
            ])>Ganti kata sandi</a>

            <a href="{{ route('public.home') }}" class="flex items-center gap-2 whitespace-nowrap rounded-[12px] px-4 py-2.5 text-sm font-semibold text-[#72C1CB] transition-colors hover:bg-[#1F3272] hover:text-white">
                <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3.6 9h16.8M3.6 15h16.8"/><path d="M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/></svg>
                <span>Website utama</span>
            </a>

            <form method="POST" action="{{ url('/logout') }}">
                @csrf
                <button type="submit" class="w-full cursor-pointer whitespace-nowrap rounded-[12px] px-4 py-2.5 text-left text-sm text-[#C9D3EC] transition-colors hover:bg-[#1F3272] hover:text-white">Keluar</button>
            </form>
        </nav>

        <div class="mt-auto hidden rounded-[16px] bg-[#1F3272] p-4 text-xs leading-relaxed text-[#C9D3EC] md:block">
            <strong class="block text-[#FEC93B]">Tips hari ini</strong>
            Perbarui status pesanan agar pelanggan selalu tahu progresnya.
        </div>
    </aside>

    <main class="min-w-0 flex-1 p-5 md:p-7">
        @unless ($isDashboardRoute)
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-sm text-[#4A5778]">{{ $user?->name }}</p>
                    <h1 class="mt-0.5 font-display text-[26px] font-extrabold text-[#14214A]">@yield('heading')</h1>
                </div>
                <div class="flex items-center gap-2.5">
                    @if (in_array($role, ['admin', 'sekretaris'], true))
                        @include('admin.notifications._bell', ['adminUnreadCount' => $adminUnreadCount])
                    @endif
                    <a href="{{ route('public.home') }}" class="inline-flex items-center gap-1.5 rounded-[12px] border border-[#DDE3F0] bg-white px-3.5 py-2 text-xs font-bold text-[#14214A] shadow-xs transition-colors hover:border-[#14214A]">
                        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
                        Web utama
                    </a>
                </div>
            </div>
        @endunless

        @if (session('status'))
            <div class="mb-4 mt-4 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status">{{ session('status') }}</div>
        @endif

        <div @class(['mt-6' => ! $isDashboardRoute]) data-page-content>@yield('content')</div>
    </main>
</div>

@if (in_array($role, ['admin', 'sekretaris'], true))
    <div id="admin-notif-toasts" class="pointer-events-none fixed bottom-4 right-4 z-50 flex w-80 max-w-[calc(100vw-2rem)] flex-col gap-2" aria-live="polite"></div>
    <script>
        (function () {
            const feedUrl = @json(route('admin.notifications.feed'));
            const readAllUrl = @json(route('admin.notifications.read-all'));
            const readUrlTemplate = @json(route('admin.notifications.read', ['notification' => '__ID__']));
            const iconUrl = @json(asset('images/logo-desaininaja.png'));
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
            const baseTitle = document.title;

            const SOUND_PREF_KEY = 'desaininaja_admin_sound_enabled';
            const LAST_WIN_ID_KEY = 'desaininaja_admin_last_notified_id';

            let soundEnabled = localStorage.getItem(SOUND_PREF_KEY) !== '0';
            let latestId = null;
            let loadedOnce = false;
            let audioCtx = null;

            const badges = () => document.querySelectorAll('[data-notif-badge]');
            const sidebarBadge = () => document.querySelector('[data-notif-sidebar-badge]');
            const toastHost = document.getElementById('admin-notif-toasts');

            function ensureAudioContext() {
                const Ctx = window.AudioContext || window.webkitAudioContext;
                if (!Ctx) return null;
                if (!audioCtx) {
                    audioCtx = new Ctx();
                }
                if (audioCtx.state === 'suspended') {
                    audioCtx.resume().catch(() => {});
                }
                return audioCtx;
            }

            function playRingtone(type) {
                if (!soundEnabled) return;
                const ctx = ensureAudioContext();
                if (!ctx) return;

                // Nada dering singkat berbeda untuk pesanan/pembayaran vs update proses
                const notes = (type === 'process_updated')
                    ? [
                        { freq: 880, start: 0.00, dur: 0.14 },
                        { freq: 1174.66, start: 0.15, dur: 0.24 },
                    ]
                    : [
                        { freq: 1046.50, start: 0.00, dur: 0.12 },
                        { freq: 1318.51, start: 0.11, dur: 0.12 },
                        { freq: 1567.98, start: 0.22, dur: 0.14 },
                        { freq: 2093.00, start: 0.36, dur: 0.28 },
                    ];

                try {
                    if (ctx.state === 'suspended') {
                        ctx.resume();
                    }
                    const now = ctx.currentTime + 0.01;
                    notes.forEach(({ freq, start, dur }) => {
                        const osc = ctx.createOscillator();
                        const gain = ctx.createGain();
                        osc.type = 'triangle';
                        osc.frequency.setValueAtTime(freq, now + start);

                        gain.gain.setValueAtTime(0.0001, now + start);
                        gain.gain.exponentialRampToValueAtTime(0.22, now + start + 0.02);
                        gain.gain.exponentialRampToValueAtTime(0.0001, now + start + dur);

                        osc.connect(gain);
                        gain.connect(ctx.destination);
                        osc.start(now + start);
                        osc.stop(now + start + dur + 0.02);
                    });
                } catch (_) {}
            }

            function syncControlsUi() {
                document.querySelectorAll('[data-notif-sound-label]').forEach((el) => {
                    el.textContent = soundEnabled ? 'Ringtone: Nyala' : 'Ringtone: Mati';
                });

                const hasApi = typeof window.Notification !== 'undefined';
                const perm = hasApi ? Notification.permission : 'unsupported';
                const secure = window.isSecureContext;

                document.querySelectorAll('[data-notif-win-enable]').forEach((btn) => {
                    btn.classList.toggle('hidden', !hasApi || perm === 'granted');
                });

                document.querySelectorAll('[data-notif-win-status]').forEach((el) => {
                    if (!hasApi) {
                        el.textContent = 'Browser ini tidak mendukung notifikasi desktop Windows.';
                    } else if (!secure) {
                        el.textContent = 'Agar muncul di panel Windows, buka lewat HTTPS (SSL Laragon) atau http://127.0.0.1:8000 / localhost.';
                    } else if (perm === 'granted') {
                        el.textContent = 'Panel notifikasi Windows aktif · cek otomatis tiap 5 detik.';
                    } else if (perm === 'denied') {
                        el.textContent = 'Izin notifikasi browser diblokir. Aktifkan lewat ikon gembok/site settings di address bar.';
                    } else {
                        el.textContent = 'Klik "Izinkan Windows" agar notifikasi muncul di panel Windows.';
                    }
                });
            }

            async function requestWindowsPermission() {
                ensureAudioContext();
                if (typeof window.Notification === 'undefined') {
                    syncControlsUi();
                    return 'unsupported';
                }
                let perm = Notification.permission;
                if (perm === 'default') {
                    try {
                        perm = await Notification.requestPermission();
                    } catch (_) {}
                }
                syncControlsUi();
                return perm;
            }

            function showWindowsNotification(item) {
                if (typeof window.Notification === 'undefined' || Notification.permission !== 'granted') return;
                try {
                    const n = new Notification(`${item.category_label}: ${item.title}`, {
                        body: item.message,
                        icon: iconUrl,
                        tag: 'desaininaja-admin-' + item.id,
                        renotify: true,
                    });
                    n.onclick = () => {
                        window.focus();
                        n.close();
                        if (item.id > 0) {
                            const url = readUrlTemplate.replace('__ID__', item.id);
                            fetch(url, {
                                method: 'POST',
                                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                            }).finally(() => {
                                if (item.target_url) window.location.href = item.target_url;
                            });
                        } else if (item.target_url) {
                            window.location.href = item.target_url;
                        }
                    };
                } catch (_) {}
            }

            function updateCounts(count) {
                document.title = count > 0 ? `(${count}) ${baseTitle}` : baseTitle;
                badges().forEach((el) => {
                    el.textContent = count > 99 ? '99+' : String(count);
                    el.classList.toggle('hidden', count <= 0);
                });
                const sb = sidebarBadge();
                if (sb) {
                    sb.textContent = String(count);
                    sb.classList.toggle('hidden', count <= 0);
                }
            }

            function escapeHtml(s) {
                return String(s ?? '').replace(/[&<>"']/g, (c) => ({
                    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
                }[c]));
            }

            function renderList(items) {
                document.querySelectorAll('[data-notif-list]').forEach((listEl) => {
                    if (!items || items.length === 0) {
                        listEl.innerHTML = '<p class="px-4 py-6 text-center text-xs text-[#4A5778]">Belum ada notifikasi baru.</p>';
                        return;
                    }
                    listEl.innerHTML = items.map((n) => `
                        <button type="button" data-notif-item="${n.id}" data-target-url="${escapeHtml(n.target_url)}"
                            class="block w-full cursor-pointer px-4 py-3 text-left transition-colors hover:bg-[#F4F6FB] ${n.is_read ? '' : 'bg-[#FFFBEB]'}">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[10px] font-extrabold uppercase tracking-wide text-[#1B6F7C]">${escapeHtml(n.category_label)}</span>
                                <span class="text-[10px] text-[#4A5778]">${escapeHtml(n.time_ago || '')}</span>
                            </div>
                            <p class="mt-0.5 text-xs font-extrabold text-[#14214A]">${escapeHtml(n.title)}</p>
                            <p class="mt-0.5 line-clamp-2 text-[11px] text-[#4A5778]">${escapeHtml(n.message)}</p>
                        </button>
                    `).join('');
                });
            }

            function showToast(item) {
                if (!toastHost) return;
                const el = document.createElement('div');
                el.className = 'pointer-events-auto rounded-[16px] border border-[#FEC93B] bg-[#14214A] p-3.5 text-white shadow-xl';
                el.innerHTML = `
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <span class="text-[10px] font-extrabold uppercase tracking-wide text-[#FEC93B]">${escapeHtml(item.category_label)}</span>
                            <p class="mt-0.5 text-xs font-extrabold">${escapeHtml(item.title)}</p>
                            <p class="mt-0.5 text-[11px] text-[#C9D3EC]">${escapeHtml(item.message)}</p>
                        </div>
                        <button type="button" class="cursor-pointer text-xs text-[#C9D3EC] hover:text-white" aria-label="Tutup">✕</button>
                    </div>
                    <div class="mt-2 flex justify-end">
                        <a href="${escapeHtml(item.target_url)}" class="rounded-lg bg-[#FEC93B] px-2.5 py-1 text-[11px] font-extrabold text-[#14214A]">Lihat →</a>
                    </div>
                `;
                el.querySelector('button').addEventListener('click', () => el.remove());
                toastHost.prepend(el);
                setTimeout(() => el.remove(), 9000);
            }

            function dispatchLiveAlert(items) {
                if (!items || items.length === 0) return;
                const top = items[0];
                playRingtone(top.type);
                items.slice(0, 3).forEach((item) => {
                    showToast(item);
                    showWindowsNotification(item);
                });
            }

            async function pollNotifications() {
                try {
                    const res = await fetch(feedUrl, { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) return;
                    const data = await res.json();
                    updateCounts(data.unread_count || 0);
                    renderList(data.items || []);

                    const serverLatest = typeof data.latest_id === 'number' ? data.latest_id : 0;
                    const storedWinId = Number(localStorage.getItem(LAST_WIN_ID_KEY) || '0');

                    if (!loadedOnce) {
                        if (storedWinId === 0) {
                            localStorage.setItem(LAST_WIN_ID_KEY, String(serverLatest));
                        } else if (serverLatest > storedWinId && Array.isArray(data.items)) {
                            const missed = data.items.filter((i) => i.id > storedWinId && !i.is_read);
                            if (missed.length > 0) {
                                dispatchLiveAlert(missed);
                            }
                            localStorage.setItem(LAST_WIN_ID_KEY, String(serverLatest));
                        }
                        latestId = serverLatest;
                        loadedOnce = true;
                        return;
                    }

                    if (latestId !== null && serverLatest > latestId && Array.isArray(data.items)) {
                        const fresh = data.items.filter((i) => i.id > latestId && !i.is_read);
                        if (fresh.length > 0) {
                            dispatchLiveAlert(fresh);
                        }
                        localStorage.setItem(LAST_WIN_ID_KEY, String(serverLatest));
                    }
                    latestId = serverLatest;
                } catch (_) {}
            }

            // Buka AudioContext saat interaksi pertama admin di halaman agar ringtone siap berbunyi
            ['pointerdown', 'keydown'].forEach((evt) => {
                window.addEventListener(evt, () => ensureAudioContext(), { once: true, passive: true });
            });

            document.addEventListener('click', async (e) => {
                const toggle = e.target.closest('[data-notif-toggle]');
                if (toggle) {
                    ensureAudioContext();
                    syncControlsUi();
                    const wrap = toggle.closest('[data-admin-notif-bell]');
                    const dd = wrap?.querySelector('[data-notif-dropdown]');
                    if (dd) {
                        const opening = dd.classList.contains('hidden');
                        dd.classList.toggle('hidden');
                        toggle.setAttribute('aria-expanded', opening ? 'true' : 'false');
                        if (opening) pollNotifications();
                    }
                    return;
                }

                if (e.target.closest('[data-notif-sound-toggle]')) {
                    soundEnabled = !soundEnabled;
                    localStorage.setItem(SOUND_PREF_KEY, soundEnabled ? '1' : '0');
                    syncControlsUi();
                    if (soundEnabled) playRingtone('order_request');
                    return;
                }

                if (e.target.closest('[data-notif-win-enable]')) {
                    await requestWindowsPermission();
                    return;
                }

                if (e.target.closest('[data-notif-test]')) {
                    await requestWindowsPermission();
                    const sample = {
                        id: 0,
                        type: 'order_request',
                        category_label: 'Tes Notifikasi',
                        title: 'Tes Notifikasi Live Admin',
                        message: 'Notifikasi Windows & ringtone DesaininAja aktif dan siap digunakan.',
                        target_url: @json(route('admin.notifications.index')),
                    };
                    playRingtone(sample.type);
                    showToast(sample);
                    showWindowsNotification(sample);
                    return;
                }

                const readAllBtn = e.target.closest('[data-notif-read-all]');
                if (readAllBtn) {
                    await fetch(readAllUrl, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    });
                    pollNotifications();
                    return;
                }

                const itemBtn = e.target.closest('[data-notif-item]');
                if (itemBtn) {
                    const id = itemBtn.getAttribute('data-notif-item');
                    const fallbackUrl = itemBtn.getAttribute('data-target-url');
                    const url = readUrlTemplate.replace('__ID__', id);
                    try {
                        const res = await fetch(url, {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                        });
                        const data = await res.json();
                        window.location.href = data.target_url || fallbackUrl;
                    } catch (_) {
                        if (fallbackUrl) window.location.href = fallbackUrl;
                    }
                    return;
                }

                if (!e.target.closest('[data-admin-notif-bell]')) {
                    document.querySelectorAll('[data-notif-dropdown]').forEach((dd) => dd.classList.add('hidden'));
                }
            });

            syncControlsUi();
            pollNotifications();
            setInterval(pollNotifications, 5000);
        })();
    </script>
@endif
</body>
</html>
