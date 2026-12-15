<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full antialiased">

<head>
    <meta charset="UTF-8">
    <meta name="viewport"
        content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#1b4d3a">

    <title>@yield('title', 'PT. Arthur Teknik Indoprima')</title>

    <link rel="icon" href="{{ asset('images/artur.png') }}" type="image/png">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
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
            try { saved = localStorage.getItem(KEY) || 'auto'; } catch (e) {}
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
                    return state;
                },
                cycle: function () {
                    var order = ['auto', 'light', 'dark'];
                    var cur = this.getPreference();
                    return this.setPreference(order[(order.indexOf(cur) + 1) % order.length]);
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
                    var tc = document.querySelector('meta[name="theme-color"]');
                    if (tc) tc.setAttribute('content', isDark ? '#0f172a' : '#1b4d3a');
                }
            };

            document.addEventListener('DOMContentLoaded', function () {
                if (window.__webAbsenTheme) window.__webAbsenTheme.syncUI();
            });
        })();
    </script>
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}?v=2">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        /* ─── RESET & BASE ─── */
        *,
        *::before,
        *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html,
        body {
            height: 100%;
            font-family: 'Inter', sans-serif;
            -webkit-font-smoothing: antialiased;
            touch-action: manipulation;
        }

        [x-cloak] {
            display: none !important;
        }

        /* ─── FIXED WAREHOUSE BACKGROUND ─── */
        .bg-warehouse {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background-color: #1b4d3a;
            background-image: url('/images/bg.png');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            z-index: 0;
            pointer-events: none;
        }

        /* ─── MAIN WRAPPER ─── */
        .page-wrapper {
            position: relative;
            width: 100%;
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0;
            z-index: 10;
            overflow-y: auto;
        }

        /* ─── FIXED FOOTER ─── */
        .global-footer {
            display: none;
        }

        @media (min-width: 768px) {
            .global-footer {
                display: block;
                position: fixed;
                bottom: 18px;
                left: 0;
                right: 0;
                z-index: 20;
                text-align: center;
                pointer-events: none;
            }

            .global-footer p {
                font-size: 13px;
                font-weight: 500;
                color: rgba(255, 255, 255, 0.6);
                text-shadow: 0 1px 8px rgba(0, 0, 0, 0.4);
            }

            .global-footer p .sep {
                margin: 0 4px;
                opacity: 0.4;
            }

            .global-footer p .highlight {
                color: rgba(255, 255, 255, 0.8);
            }
        }

        /* Hide scrollbar */
        .page-wrapper::-webkit-scrollbar {
            width: 0;
            display: none;
        }

        .page-wrapper {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }

        /* ─── DARK MODE 24 JAM (HALAMAN LOGIN / AUTH) ─── */
        html.dark .bg-warehouse {
            background-color: #091310;
            filter: brightness(0.45) saturate(0.85);
        }

        html.dark .login-card {
            background: rgba(15, 23, 42, 0.72);
            box-shadow: 0 24px 64px -12px rgba(0, 0, 0, 0.85);
            border: 1px solid rgba(51, 65, 85, 0.7);
        }

        html.dark .panel-right {
            background: #0f172a;
            color: #e2e8f0;
        }

        html.dark .panel-right .form-header h1,
        html.dark .panel-right h1,
        html.dark .panel-right h2 {
            color: #f1f5f9;
        }

        html.dark .panel-right .form-header p,
        html.dark .form-remember label,
        html.dark .form-group label {
            color: #cbd5e1;
        }

        html.dark .input-wrap input {
            background: #1e293b;
            border-color: #334155;
            color: #f8fafc;
        }

        html.dark .input-wrap input::placeholder {
            color: #64748b;
        }

        html.dark .input-wrap input:focus {
            border-color: #10b981;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.25);
        }

        html.dark .icon-left,
        html.dark .toggle-pw {
            color: #94a3b8;
        }

    </style>

    @stack('styles')
</head>

<body>

    <div class="bg-warehouse" aria-hidden="true"></div>

    <div class="fixed top-3 right-3 z-30">
        @include('components.theme-toggle')
    </div>

    <div class="page-wrapper">
        @yield('content')
    </div>

    <div class="global-footer" aria-hidden="true">
        <p>Sistem Absensi Digital <span class="sep">|</span> Keamanan Terjamin <span class="sep">|</span> <span
                class="highlight">arthurteknik.com</span></p>
    </div>

    <!-- Alpine.js (Host Lokal) -->
    <script defer src="{{ asset('js/alpine.min.js') }}"></script>

    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register('/sw.js', { updateViaCache: 'all' }).catch(function () {});
            });
        }
    </script>

    @stack('scripts')
</body>

</html>