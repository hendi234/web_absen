<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">

    <title><?php echo $__env->yieldContent('title', 'Sistem Absensi - PT Arthur Teknik Indoprima'); ?></title>

    <!-- Favicon & PWA Manifest -->
    <link rel="icon" href="<?php echo e(asset('images/artur.png')); ?>" type="image/png">
    <link rel="manifest" href="<?php echo e(asset('manifest.json')); ?>">
    <meta name="theme-color" content="#0F6A3A">

    <script>
        try {
            if (localStorage.getItem('sidebarOpen') === 'false') {
                document.documentElement.classList.add('sidebar-collapsed');
            }
        } catch (e) {}
    </script>

    <!-- Fonts & Icons (100% Host Lokal di public/fonts/) -->
    <link rel="stylesheet" href="<?php echo e(asset('fonts/fonts.css')); ?>?v=2">

    <!-- Vite Assets -->
    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css', 'resources/js/app.js']); ?>

    <!-- Alpine.js (Host Lokal — bebas ketergantungan CDN) -->
    <script defer src="<?php echo e(asset('js/alpine.min.js')); ?>"></script>

    <?php echo $__env->yieldPushContent('styles'); ?>

    <style>
        html,
        body {
            overflow-x: clip;
            max-width: 100%;
            background-color: #f8fafc;
            font-family: 'Inter', sans-serif;
            touch-action: manipulation;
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

        /* Toast Notifications */
        .toast-wrapper {
            position: fixed;
            top: 80px;
            right: 20px;
            z-index: 9999;
            display: flex;
            flex-direction: column;
            gap: 10px;
            max-width: 380px;
        }

        .toast-item {
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
            padding: 12px 16px;
            display: flex;
            align-items: center;
            gap: 12px;
            border: 1px solid rgba(0, 0, 0, 0.05);
        }

        .toast-item.toast-success {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
        }

        .toast-item.toast-error {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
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

<body class="bg-slate-50 text-slate-800 antialiased">

    <?php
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
    ?>

    <div id="nav-progress-bar" aria-hidden="true"></div>
    <div class="min-h-screen flex w-full min-w-0">
        
        <aside id="desktop-sidebar"
            class="fixed top-0 left-0 h-full bg-white z-40 overflow-hidden hidden md:block md:w-[200px] border-r border-slate-200/80 shadow-sm">
            <?php echo $__env->make('components.sidebar.base', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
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

        
        <div id="mobile-sidebar-drawer" class="hidden fixed inset-0 z-50 md:hidden">
            <div class="fixed inset-0 bg-slate-900/50" onclick="window.closeMobileSidebar()"></div>
            <aside id="mobile-sidebar" class="relative w-[240px] max-w-[80vw] h-full bg-white z-10 shadow-2xl">
                <?php echo $__env->make('components.sidebar.base', ['sidebarOpen' => true], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            </aside>
        </div>

        
        <div id="main-layout-container" class="min-h-screen flex-1 flex flex-col min-w-0 md:pl-[200px]">

            
            <div class="hidden md:block w-full min-w-0 sticky top-0 z-30 bg-white">
                <?php echo $__env->make("components.navbar.{$userRole}", array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            </div>

            
            <main class="p-3 md:p-5 lg:p-6 pb-24 md:pb-8 w-full min-w-0 flex-1 bg-slate-50">
                <?php echo $__env->yieldContent('content'); ?>
            </main>
        </div>

        
        <div class="md:hidden fixed bottom-0 left-0 right-0 z-40 bg-white border-t border-slate-200 shadow-lg">
            <?php echo $__env->make("components.bottom-nav.{$userRole}", array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        </div>
    </div>

    
    <div id="toast-wrapper" class="toast-wrapper"></div>

    
    <div id="loading-overlay"
        style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 9999; align-items: center; justify-content: center;">
        <div class="loading-spinner"></div>
    </div>

    <?php echo $__env->yieldPushContent('scripts'); ?>

    <script>
        const globalTimezone = '<?php echo e($timezone); ?>';

        function showToast(message, type) {
            type = type || 'success';
            const wrapper = document.getElementById('toast-wrapper');
            if (!wrapper) return;

            const toast = document.createElement('div');
            toast.className = `toast-item toast-${type}`;
            const icons = { success: '✅', error: '❌', warning: '⚠️', info: 'ℹ️' };
            const icon = icons[type] || 'ℹ️';

            toast.innerHTML = `
                <span class="toast-icon">${icon}</span>
                <span class="toast-message" style="flex:1; font-size:14px; font-weight:500;">${message}</span>
            `;
            wrapper.appendChild(toast);
            setTimeout(() => toast.remove(), 3000);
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
            badge.className = 'flex flex-col items-center justify-center gap-1 rounded-xl bg-slate-100 border border-slate-200 text-slate-500 p-4 text-center w-full min-h-[96px]';
            badge.innerHTML = '<span class="material-symbols-outlined text-slate-400 text-2xl">inventory_2</span><span class="text-xs font-semibold text-slate-600">Foto diarsipkan</span>';
            img.replaceWith(badge);
        }, true);
    </script>
</body>

</html><?php /**PATH C:\Users\hi\web_absen\resources\views/layouts/app.blade.php ENDPATH**/ ?>