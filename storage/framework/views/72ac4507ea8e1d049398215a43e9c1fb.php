<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">

    <title><?php echo $__env->yieldContent('title', 'Sistem Absensi - PT Arthur Teknik Indoprima'); ?></title>

    <!-- Favicon -->
    <link rel="icon" href="<?php echo e(asset('images/artur.png')); ?>" type="image/png">

    <!-- Fonts & Icons (Non-blocking agar tidak menahan First Paint / layar putih) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Manrope:wght@600;700;800&display=swap"
        rel="stylesheet" media="print" onload="this.media='all'">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined&display=swap"
        rel="stylesheet" media="print" onload="this.media='all'">
    <noscript>
        <link
            href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Manrope:wght@600;700;800&display=swap"
            rel="stylesheet">
        <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined&display=swap" rel="stylesheet">
    </noscript>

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
            animation: spin 1s linear infinite;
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
            animation: slideInRight 0.3s ease-out;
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

        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }

            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        [x-cloak] {
            display: none !important;
        }
    </style>
</head>

<body class="bg-slate-50 text-slate-800 antialiased" x-data="{
        sidebarOpen: true,
        mobileSidebarOpen: false,
        isDesktop: window.innerWidth >= 768,
        init() {
            let saved = localStorage.getItem('sidebarOpen');
            if (saved !== null) { this.sidebarOpen = saved === 'true'; }
            this.$watch('sidebarOpen', value => { localStorage.setItem('sidebarOpen', value); });
            window.addEventListener('resize', () => {
                this.isDesktop = window.innerWidth >= 768;
                if (this.isDesktop) { this.mobileSidebarOpen = false; }
            });
        }
      }" x-init="init()">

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

    <div class="min-h-screen flex w-full min-w-0">
        
        <aside
            class="fixed top-0 left-0 h-full bg-white z-40 transition-all duration-300 overflow-y-auto hidden md:block border-r border-slate-200/80 shadow-sm"
            :style="{ width: sidebarOpen ? '200px' : '80px' }">
            <?php echo $__env->make('components.sidebar.base', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        </aside>

        
        <div x-show="mobileSidebarOpen" x-cloak class="fixed inset-0 z-50 md:hidden flex">
            <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]" @click="mobileSidebarOpen = false"></div>
            <aside class="relative w-[240px] max-w-[80vw] h-full bg-white z-10 shadow-2xl">
                <?php echo $__env->make('components.sidebar.base', ['sidebarOpen' => true], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            </aside>
        </div>

        
        <div class="min-h-screen flex-1 flex flex-col min-w-0 md:transition-all md:duration-300"
            :style="isDesktop ? { paddingLeft: sidebarOpen ? '200px' : '80px' } : {}">

            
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
    </script>
</body>

</html><?php /**PATH C:\Users\hi\web_absen\resources\views/layouts/app.blade.php ENDPATH**/ ?>