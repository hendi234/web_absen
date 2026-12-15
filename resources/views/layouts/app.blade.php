<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Sistem Absensi - PT Arthur Teknik Indoprima')</title>

    <!-- Favicon & PWA Manifest -->
    <link rel="icon" href="{{ asset('images/artur.png') }}" type="image/png">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <meta name="theme-color" content="#0F6A3A">

    <script>
        (function () {
            var KEY = 'web_absen_theme';
            function resolveDark(pref) {
                if (pref === 'dark') return true;
                if (pref === 'light') return false;
                var h = new Date().getHours();
                return h >= 18 || h < 6;
            }
            function applyTheme(pref) {
                var mode = (pref === 'light' || pref === 'dark' || pref === 'auto') ? pref : 'auto';
                var isDark = resolveDark(mode);
                var root = document.documentElement;
                root.classList.toggle('dark', isDark);
                root.dataset.themePref = mode;
                root.style.colorScheme = isDark ? 'dark' : 'light';
                return { mode: mode, isDark: isDark };
            }
            var saved = 'auto';
            try {
                if (localStorage.getItem('sidebarOpen') === 'false') {
                    document.documentElement.classList.add('sidebar-collapsed');
                }
                saved = localStorage.getItem(KEY) || 'auto';
            } catch (e) {}
            var initial = applyTheme(saved);
            var tcInit = document.querySelector('meta[name="theme-color"]');
            if (tcInit && initial.isDark) tcInit.setAttribute('content', '#0f172a');

            window.__webAbsenTheme = {
                key: KEY,
                getPreference: function () {
                    try {
                        var v = localStorage.getItem(KEY);
                        return (v === 'light' || v === 'dark' || v === 'auto') ? v : 'auto';
                    } catch (e) {
                        return 'auto';
                    }
                },
                setPreference: function (mode) {
                    var next = (mode === 'light' || mode === 'dark' || mode === 'auto') ? mode : 'auto';
                    try { localStorage.setItem(KEY, next); } catch (e) {}
                    var state = applyTheme(next);
                    this.syncUI();
                    window.dispatchEvent(new CustomEvent('web-absen-theme-changed', { detail: state }));
                    return state;
                },
                cycle: function () {
                    var order = ['auto', 'light', 'dark'];
                    var cur = this.getPreference();
                    var next = order[(order.indexOf(cur) + 1) % order.length];
                    return this.setPreference(next);
                },
                syncUI: function () {
                    var mode = this.getPreference();
                    var isDark = document.documentElement.classList.contains('dark');
                    var meta = {
                        auto:  { icon: 'brightness_auto', label: 'Auto',   title: 'Tema Otomatis (Gelap 18:00–06:00)' },
                        light: { icon: 'light_mode',      label: 'Terang', title: 'Tema Terang' },
                        dark:  { icon: 'dark_mode',       label: 'Gelap',  title: 'Tema Gelap' }
                    }[mode];
                    document.querySelectorAll('[data-theme-cycle-btn]').forEach(function (btn) {
                        btn.setAttribute('title', meta.title + ' — klik untuk ganti');
                        btn.setAttribute('aria-label', meta.title);
                        var iconEl = btn.querySelector('[data-theme-icon]');
                        var labelEl = btn.querySelector('[data-theme-label]');
                        if (iconEl) iconEl.textContent = meta.icon;
                        if (labelEl) labelEl.textContent = meta.label;
                    });
                    document.querySelectorAll('[data-theme-choice]').forEach(function (btn) {
                        var active = btn.getAttribute('data-theme-choice') === mode;
                        btn.setAttribute('aria-pressed', active ? 'true' : 'false');
                        btn.classList.toggle('bg-emerald-700', active);
                        btn.classList.toggle('text-white', active);
                        btn.classList.toggle('shadow-sm', active);
                        btn.classList.toggle('text-slate-600', !active);
                        btn.classList.toggle('dark:text-slate-300', !active);
                    });
                    var tc = document.querySelector('meta[name="theme-color"]');
                    if (tc) tc.setAttribute('content', isDark ? '#0f172a' : '#0F6A3A');
                }
            };

            setInterval(function () {
                if (window.__webAbsenTheme && window.__webAbsenTheme.getPreference() === 'auto') {
                    applyTheme('auto');
                    window.__webAbsenTheme.syncUI();
                }
            }, 60000);

            document.addEventListener('DOMContentLoaded', function () {
                if (window.__webAbsenTheme) window.__webAbsenTheme.syncUI();
            });
        })();
    </script>

    <!-- Fonts & Icons (100% Host Lokal di public/fonts/) -->
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}?v=2">

    <!-- Vite Assets -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Alpine.js (Host Lokal — bebas ketergantungan CDN) -->
    <script defer src="{{ asset('js/alpine.min.js') }}"></script>

    @stack('styles')

    <style>
        html,
        body {
            overflow-x: clip;
            max-width: 100%;
            background-color: #f8fafc;
            font-family: 'Inter', sans-serif;
            touch-action: manipulation;
        }

        html.dark,
        html.dark body {
            background-color: #0b1220;
            color: #e2e8f0;
        }

        a,
        button {
            touch-action: manipulation;
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f1f1;
        }

        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }

        .loading-spinner {
            width: 40px;
            height: 40px;
            border: 3px solid #f3f3f3;
            border-top: 3px solid #10b981;
            border-radius: 50%;
        }

        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg);
            }
        }

        /* Toast Notifications — Kompak di HP, aman dari poni/notch, & mendukung Dark Mode */
        .toast-wrapper {
            position: fixed;
            top: 76px;
            right: 20px;
            z-index: 100000;
            display: flex;
            flex-direction: column;
            gap: 8px;
            max-width: 360px;
            pointer-events: none;
        }

        .toast-item {
            pointer-events: auto;
            background: #ffffff;
            color: #0f172a;
            border-radius: 12px;
            box-shadow: 0 10px 24px -6px rgba(15, 23, 42, 0.22);
            padding: 10px 13px;
            display: flex;
            align-items: center;
            gap: 10px;
            border: 1px solid rgba(15, 23, 42, 0.08);
            width: 100%;
        }

        .toast-item .toast-icon {
            font-size: 19px;
            line-height: 1;
            flex-shrink: 0;
        }

        .toast-item .toast-message {
            flex: 1;
            min-width: 0;
            font-size: 13px;
            font-weight: 600;
            line-height: 1.38;
            word-break: break-word;
        }

        .toast-item .toast-close {
            flex-shrink: 0;
            width: 24px;
            height: 24px;
            border-radius: 8px;
            border: 0;
            background: transparent;
            color: inherit;
            opacity: 0.72;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            padding: 0;
        }

        .toast-item .toast-close:hover {
            opacity: 1;
            background: rgba(255, 255, 255, 0.16);
        }

        .toast-item .toast-close .material-symbols-outlined {
            font-size: 16px;
        }

        .toast-item.toast-success {
            background: #059669;
            color: #ffffff;
            border-color: rgba(16, 185, 129, 0.45);
        }

        .toast-item.toast-error {
            background: #dc2626;
            color: #ffffff;
            border-color: rgba(248, 113, 113, 0.45);
        }

        .toast-item.toast-warning {
            background: #d97706;
            color: #ffffff;
            border-color: rgba(251, 191, 36, 0.45);
        }

        .toast-item.toast-info {
            background: #0284c7;
            color: #ffffff;
            border-color: rgba(56, 189, 248, 0.45);
        }

        html.dark .toast-item {
            box-shadow: 0 12px 28px -6px rgba(0, 0, 0, 0.55);
        }

        html.dark .toast-item.toast-success {
            background: #065f46;
            color: #ecfdf5;
            border-color: #10b981;
        }

        html.dark .toast-item.toast-error {
            background: #991b1b;
            color: #fef2f2;
            border-color: #ef4444;
        }

        html.dark .toast-item.toast-warning {
            background: #92400e;
            color: #fffbeb;
            border-color: #f59e0b;
        }

        html.dark .toast-item.toast-info {
            background: #075985;
            color: #f0f9ff;
            border-color: #38bdf8;
        }

        @media (max-width: 767px) {
            .toast-wrapper {
                top: max(12px, env(safe-area-inset-top));
                left: 12px;
                right: 12px;
                max-width: calc(100vw - 24px);
                gap: 6px;
            }

            .toast-item {
                padding: 9px 12px;
                border-radius: 12px;
                gap: 8px;
            }

            .toast-item .toast-icon {
                font-size: 18px;
            }

            .toast-item .toast-message {
                font-size: 12px;
                line-height: 1.35;
            }

            .toast-item .toast-close {
                width: 22px;
                height: 22px;
            }

            .toast-item .toast-close .material-symbols-outlined {
                font-size: 15px;
            }
        }


        [x-cloak] {
            display: none !important;
        }

        #nav-progress-bar {
            position: fixed;
            top: 0;
            left: 0;
            height: 2.5px;
            width: 0;
            background: linear-gradient(90deg, #10b981, #22d3ee);
            z-index: 99999;
            opacity: 0;
            pointer-events: none;
            transition: width 0.25s ease-out, opacity 0.2s ease;
        }

        /* Sidebar Collapse CSS Murni (menghindari Alpine.js memindai seluruh <body>) */
        #desktop-sidebar .sidebar-only-collapsed,
        #mobile-sidebar .sidebar-only-collapsed {
            display: none;
        }
        #desktop-sidebar .sidebar-align-header,
        #mobile-sidebar .sidebar-align-header {
            justify-content: flex-start;
        }
        #desktop-sidebar .sidebar-align-item,
        #mobile-sidebar .sidebar-align-item {
            justify-content: flex-start;
            padding-left: 0.5rem;
            padding-right: 0.5rem;
        }
        html.sidebar-collapsed #desktop-sidebar {
            width: 80px !important;
        }
        @media (min-width: 768px) {
            html.sidebar-collapsed #main-layout-container {
                padding-left: 80px !important;
            }
        }
        html.sidebar-collapsed #desktop-sidebar .sidebar-only-expanded {
            display: none !important;
        }
        html.sidebar-collapsed #desktop-sidebar .sidebar-only-collapsed {
            display: flex !important;
        }
        html.sidebar-collapsed #desktop-sidebar .sidebar-align-header {
            justify-content: center !important;
        }
        html.sidebar-collapsed #desktop-sidebar .sidebar-align-item {
            justify-content: center !important;
            padding-left: 0 !important;
            padding-right: 0 !important;
        }
        html.sidebar-collapsed .sidebar-toggle-icon-open {
            display: none !important;
        }
        html:not(.sidebar-collapsed) .sidebar-toggle-icon-closed {
            display: none !important;
        }
    </style>
</head>

<body class="bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-100 antialiased">

    @php
    $user = auth()->user();
    $user?->loadMissing(['role', 'employe.cabang', 'employe.division']);
    $timezone = $user?->employe?->cabang?->timezone ?? config('app.timezone');

    if ($user) {
    $idRoles = (int) ($user->id_roles ?? $user->role_id ?? 4);
    $roleName = strtolower(trim($user->role?->name ?? ''));

    if (str_contains($roleName, 'super') || $idRoles === 1 || $idRoles === 101) {
    $userRole = 'superadmin';
    } elseif (str_contains($roleName, 'admin') || $idRoles === 2) {
    $userRole = 'admin';
    } elseif (str_contains($roleName, 'atasan') || str_contains($roleName, 'manager') || str_contains($roleName, 'spv')
    || $idRoles === 3) {
    $userRole = 'atasan';
    } elseif (str_contains($roleName, 'management') || str_contains($roleName, 'owner') || str_contains($roleName,
    'direktur') || $idRoles === 5 || $idRoles === 105) {
    $userRole = 'management';
    } elseif (str_contains($roleName, 'finance') || str_contains($roleName, 'keuangan') || $idRoles === 6 || $idRoles
    === 106) {
    $userRole = 'finance';
    } else {
    $userRole = 'karyawan';
    }
    } else {
    $userRole = 'karyawan';
    }

    $validRoles = ['superadmin', 'admin', 'management', 'atasan', 'karyawan', 'finance'];
    if (!in_array($userRole, $validRoles, true)) {
    $userRole = 'karyawan';
    }
    @endphp

    <div id="nav-progress-bar" aria-hidden="true"></div>
    <div class="min-h-screen flex w-full min-w-0">
        {{-- SIDEBAR SAMPING DESKTOP --}}
        <aside id="desktop-sidebar"
            class="fixed top-0 left-0 h-full bg-white dark:bg-slate-900 z-40 overflow-hidden hidden md:block md:w-[200px] border-r border-slate-200/80 dark:border-slate-800 shadow-sm">
            @include('components.sidebar.base')
        </aside>
        <script>
            (function () {
                const key = 'sidebar_scroll_top';
                const nav = document.querySelector('#desktop-sidebar .sidebar-scroll');
                if (nav) {
                    const saved = parseInt(sessionStorage.getItem(key) || '', 10);
                    if (!Number.isNaN(saved) && saved >= 0) {
                        nav.scrollTop = saved;
                    }

                    const ensureActiveVisible = () => {
                        const active = nav.querySelector('a.bg-gradient-to-r');
                        if (!active) return;
                        const navRect = nav.getBoundingClientRect();
                        if (navRect.height <= 0) return;
                        const itemRect = active.getBoundingClientRect();
                        const pad = 20;
                        if (itemRect.top < navRect.top + pad || itemRect.bottom > navRect.bottom - pad) {
                            const target = nav.scrollTop + (itemRect.top - navRect.top) - (nav.clientHeight / 2) + (itemRect.height / 2);
                            nav.scrollTop = Math.max(0, target);
                            sessionStorage.setItem(key, String(Math.round(nav.scrollTop)));
                        }
                    };

                    ensureActiveVisible();
                    requestAnimationFrame(ensureActiveVisible);

                    nav.addEventListener('scroll', function () {
                        sessionStorage.setItem(key, String(Math.round(nav.scrollTop)));
                    }, { passive: true });

                    nav.addEventListener('click', function (e) {
                        if (e.target.closest('a[href]')) {
                            sessionStorage.setItem(key, String(Math.round(nav.scrollTop)));
                        }
                    });
                }

                window.toggleSidebar = function () {
                    const collapsed = document.documentElement.classList.toggle('sidebar-collapsed');
                    try { localStorage.setItem('sidebarOpen', collapsed ? 'false' : 'true'); } catch (e) {}
                };

                window.openMobileSidebar = function () {
                    const drawer = document.getElementById('mobile-sidebar-drawer');
                    if (!drawer) return;
                    drawer.classList.remove('hidden');
                    drawer.classList.add('flex');
                    requestAnimationFrame(() => {
                        const mNav = document.querySelector('#mobile-sidebar .sidebar-scroll');
                        const active = mNav?.querySelector('a.bg-gradient-to-r');
                        if (mNav && active) {
                            const navRect = mNav.getBoundingClientRect();
                            const itemRect = active.getBoundingClientRect();
                            const target = mNav.scrollTop + (itemRect.top - navRect.top) - (mNav.clientHeight / 2) + (itemRect.height / 2);
                            mNav.scrollTop = Math.max(0, target);
                        }
                    });
                };

                window.closeMobileSidebar = function () {
                    const drawer = document.getElementById('mobile-sidebar-drawer');
                    if (!drawer) return;
                    drawer.classList.add('hidden');
                    drawer.classList.remove('flex');
                };

                window.toggleMobileSidebar = function () {
                    const drawer = document.getElementById('mobile-sidebar-drawer');
                    if (!drawer) return;
                    if (drawer.classList.contains('hidden')) window.openMobileSidebar();
                    else window.closeMobileSidebar();
                };

                window.addEventListener('resize', function () {
                    if (window.innerWidth >= 768) window.closeMobileSidebar();
                }, { passive: true });
            })();
        </script>

        {{-- SIDEBAR DRAWER MOBILE --}}
        <div id="mobile-sidebar-drawer" class="hidden fixed inset-0 z-50 md:hidden">
            <div class="fixed inset-0 bg-slate-900/50 dark:bg-black/70" onclick="window.closeMobileSidebar()"></div>
            <aside id="mobile-sidebar" class="relative w-[240px] max-w-[80vw] h-full bg-white dark:bg-slate-900 z-10 shadow-2xl border-r border-transparent dark:border-slate-800">
                @include('components.sidebar.base', ['sidebarOpen' => true])
            </aside>
        </div>

        {{-- MAIN CONTAINER --}}
        <div id="main-layout-container" class="min-h-screen flex-1 flex flex-col min-w-0 md:pl-[200px]">

            {{-- NAVBAR (Desktop/Tablet only) --}}
            <div class="hidden md:block w-full min-w-0 sticky top-0 z-30 bg-white dark:bg-slate-900">
                @include("components.navbar.{$userRole}")
            </div>

            {{-- KONTEN UTAMA --}}
            <main class="p-3 md:p-5 lg:p-6 pb-24 md:pb-8 w-full min-w-0 flex-1 bg-slate-50 dark:bg-slate-950">
                @yield('content')
            </main>
        </div>

        {{-- BOTTOM NAV MOBILE --}}
        <div class="md:hidden fixed bottom-0 left-0 right-0 z-40 bg-white dark:bg-slate-900 border-t border-slate-200 dark:border-slate-800 shadow-lg">
            @include("components.bottom-nav.{$userRole}")
        </div>
    </div>

    {{-- Global Toast Container --}}
    <div id="toast-wrapper" class="toast-wrapper"></div>

    {{-- Global Loading Overlay --}}
    <div id="loading-overlay"
        style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 9999; align-items: center; justify-content: center;">
        <div class="loading-spinner"></div>
    </div>

    @stack('scripts')

    <script>
        const globalTimezone = '{{ $timezone }}';

        function showToast(message, type) {
            const normalizedType = ['success', 'error', 'warning', 'info'].includes(type) ? type : 'success';
            const wrapper = document.getElementById('toast-wrapper');
            if (!wrapper) return;

            const iconMap = {
                success: 'check_circle',
                error: 'error',
                warning: 'warning',
                info: 'info',
            };

            const toast = document.createElement('div');
            toast.className = `toast-item toast-${normalizedType}`;
            toast.setAttribute('role', normalizedType === 'error' ? 'alert' : 'status');
            toast.setAttribute('aria-live', 'polite');

            const iconEl = document.createElement('span');
            iconEl.className = 'material-symbols-outlined toast-icon';
            iconEl.textContent = iconMap[normalizedType];

            const msgEl = document.createElement('span');
            msgEl.className = 'toast-message';
            msgEl.textContent = String(message ?? '');

            const closeBtn = document.createElement('button');
            closeBtn.type = 'button';
            closeBtn.className = 'toast-close';
            closeBtn.setAttribute('aria-label', 'Tutup notifikasi');
            const closeIcon = document.createElement('span');
            closeIcon.className = 'material-symbols-outlined';
            closeIcon.textContent = 'close';
            closeBtn.appendChild(closeIcon);

            const timer = setTimeout(() => toast.remove(), 3500);
            closeBtn.addEventListener('click', function () {
                clearTimeout(timer);
                toast.remove();
            });

            toast.appendChild(iconEl);
            toast.appendChild(msgEl);
            toast.appendChild(closeBtn);
            wrapper.appendChild(toast);
        }

        // Proteksi double-submit global untuk form non-AJAX (abaikan form dengan data-no-submit-lock atau yang preventDefault)
        document.addEventListener('submit', function (e) {
            const form = e.target;
            if (!(form instanceof HTMLFormElement) || e.defaultPrevented || form.hasAttribute('data-no-submit-lock')) return;
            if ((form.method || 'get').toLowerCase() === 'get') return;
            if (form.dataset.submitting === '1') {
                e.preventDefault();
                return;
            }
            form.dataset.submitting = '1';
            const submitBtns = form.querySelectorAll('button[type="submit"], input[type="submit"]');
            submitBtns.forEach((btn) => {
                btn.disabled = true;
                btn.classList.add('opacity-60', 'cursor-not-allowed');
            });
            setTimeout(() => {
                form.dataset.submitting = '0';
                submitBtns.forEach((btn) => {
                    btn.disabled = false;
                    btn.classList.remove('opacity-60', 'cursor-not-allowed');
                });
            }, 8000);
        });

        // Top slim progress bar ringan untuk feedback instan saat berpindah halaman
        (function () {
            const bar = document.getElementById('nav-progress-bar');
            if (!bar) return;
            let barTimer = null;

            const startProgress = () => {
                clearTimeout(barTimer);
                bar.style.opacity = '1';
                bar.style.width = '35%';
                barTimer = setTimeout(() => { bar.style.width = '82%'; }, 120);
            };
            const resetProgress = () => {
                clearTimeout(barTimer);
                bar.style.opacity = '0';
                bar.style.width = '0';
            };

            document.addEventListener('click', function (e) {
                if (e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
                const link = e.target.closest('a[href]');
                if (!link) return;
                const href = link.getAttribute('href') || '';
                if (!href || href.startsWith('#') || href.startsWith('javascript:') || link.hasAttribute('download') || link.target === '_blank') return;
                if (link.origin !== window.location.origin) return;
                if (link.href === window.location.href) return;
                startProgress();
            });

            window.addEventListener('pageshow', resetProgress);

            // Prefetch ringan saat jari menyentuh link di bottom-nav agar navigasi Home terasa instan
            const prefetchedUrls = new Set();
            const prefetchOnIntent = (e) => {
                const link = e.target.closest('.mobile-nav-container a[href], nav.md\\:hidden a[href]');
                if (!link || link.origin !== window.location.origin) return;
                const url = link.href;
                if (!url || url === window.location.href || prefetchedUrls.has(url)) return;
                prefetchedUrls.add(url);
                const pf = document.createElement('link');
                pf.rel = 'prefetch';
                pf.href = url;
                pf.as = 'document';
                document.head.appendChild(pf);
            };
            document.addEventListener('pointerdown', prefetchOnIntent, { passive: true });
            document.addEventListener('touchstart', prefetchOnIntent, { passive: true });
        })();

        // Fallback rapi untuk foto absensi yang sudah diarsipkan/dihapus secara manual oleh SuperAdmin
        document.addEventListener('error', function (e) {
            const img = e.target;
            if (!(img instanceof HTMLImageElement) || img.dataset.archivedHandled === '1') return;
            const src = img.getAttribute('src') || '';
            if (!src.includes('/storage/absensi_images/')) return;
            img.dataset.archivedHandled = '1';
            const badge = document.createElement('div');
            badge.className = 'flex flex-col items-center justify-center gap-1 rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-500 dark:text-slate-400 p-4 text-center w-full min-h-[96px]';
            badge.innerHTML = '<span class="material-symbols-outlined text-slate-400 text-2xl">inventory_2</span><span class="text-xs font-semibold text-slate-600 dark:text-slate-300">Foto diarsipkan</span>';
            img.replaceWith(badge);
        }, true);

        // Heartbeat Sesi 24 Jam (Anti 419 Page Expired): ping /keep-alive setiap 30 menit & saat tab aktif kembali setelah idle
        (function () {
            const KEEP_ALIVE_URL = '{{ route("keep-alive") }}';
            const HEARTBEAT_INTERVAL_MS = 30 * 60 * 1000;
            const IDLE_REFRESH_THRESHOLD_MS = 5 * 60 * 1000;
            let lastHeartbeatAt = Date.now();
            let inFlight = false;
            let stopped = false;

            function applyFreshCsrfToken(token) {
                if (!token) return;
                const meta = document.querySelector('meta[name="csrf-token"]');
                if (meta) meta.setAttribute('content', token);
                if (window.axios && window.axios.defaults && window.axios.defaults.headers) {
                    window.axios.defaults.headers.common = window.axios.defaults.headers.common || {};
                    window.axios.defaults.headers.common['X-CSRF-TOKEN'] = token;
                }
                document.querySelectorAll('form input[name="_token"]').forEach(function (input) {
                    input.value = token;
                });
            }

            async function sendKeepAlive() {
                if (inFlight || stopped) return;
                inFlight = true;
                try {
                    let data = null;
                    if (window.axios) {
                        const res = await window.axios.get(KEEP_ALIVE_URL, {
                            headers: { 'Cache-Control': 'no-cache', 'Accept': 'application/json' },
                        });
                        data = res && res.data ? res.data : null;
                    } else {
                        const res = await fetch(KEEP_ALIVE_URL, {
                            method: 'GET',
                            credentials: 'same-origin',
                            cache: 'no-store',
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        });
                        if (res.status === 401 || res.status === 419) {
                            stopped = true;
                            return;
                        }
                        if (res.ok) data = await res.json();
                    }

                    if (data && data.ok && data.csrf_token) {
                        applyFreshCsrfToken(data.csrf_token);
                        lastHeartbeatAt = Date.now();
                    }
                } catch (err) {
                    const status = err && err.response ? err.response.status : 0;
                    if (status === 401 || status === 419) {
                        stopped = true;
                    }
                } finally {
                    inFlight = false;
                }
            }

            setInterval(function () {
                if (document.visibilityState === 'visible') {
                    sendKeepAlive();
                }
            }, HEARTBEAT_INTERVAL_MS);

            document.addEventListener('visibilitychange', function () {
                if (document.visibilityState === 'visible' && (Date.now() - lastHeartbeatAt) >= IDLE_REFRESH_THRESHOLD_MS) {
                    sendKeepAlive();
                }
            });
        })();

        // PWA Service Worker untuk caching aset statis berat (skala 1.000 user)
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register('/sw.js').catch(function () {});
            });
        }
    </script>
</body>

</html>