<!DOCTYPE html>
<html lang="<?php echo e(str_replace('_', '-', app()->getLocale())); ?>" class="h-full antialiased">

<head>
    <meta charset="UTF-8">
    <meta name="viewport"
        content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes, viewport-fit=cover">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <meta name="theme-color" content="#1b4d3a">

    <title><?php echo $__env->yieldContent('title', 'PT. Arthur Teknik Indoprima'); ?></title>

    <link rel="icon" href="<?php echo e(asset('images/artur.png')); ?>" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css', 'resources/js/app.js']); ?>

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

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>

    <?php echo $__env->yieldPushContent('styles'); ?>
</head>

<body>

    <div class="bg-warehouse" aria-hidden="true"></div>

    <div class="page-wrapper">
        <?php echo $__env->yieldContent('content'); ?>
    </div>

    <div class="global-footer" aria-hidden="true">
        <p>Sistem Absensi Digital <span class="sep">|</span> Keamanan Terjamin <span class="sep">|</span> <span
                class="highlight">arthurteknik.com</span></p>
    </div>

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <?php echo $__env->yieldPushContent('scripts'); ?>
</body>

</html><?php /**PATH C:\Users\hi\web_absen\resources\views/layouts/auth.blade.php ENDPATH**/ ?>