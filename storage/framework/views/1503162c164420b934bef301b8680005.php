

<?php $__env->startSection('title', 'Login - PT. Arthur Teknik Indoprima'); ?>

<?php $__env->startPush('styles'); ?>
<style>
    /* ─── CARD & PANELS ─── */
    .login-card {
        display: flex;
        flex-direction: column;
        width: 100%;
        max-width: 1120px;
        border-radius: 24px;
        background: rgba(255, 255, 255, 0.08);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        box-shadow: 0 20px 60px -12px rgba(20, 40, 30, 0.6);
        overflow: hidden;
        animation: fadeInUp 0.6s ease-out forwards;
        margin: 20px 16px;
    }

    .panel-left {
        position: relative;
        width: 100%;
        background: rgba(10, 35, 25, 0.85);
        backdrop-filter: blur(6px);
        -webkit-backdrop-filter: blur(6px);
        padding: 20px 24px 18px;
        display: flex;
        flex-direction: column;
        justify-content: center;
        flex-shrink: 0;
        overflow: hidden;
        min-height: 160px;
        height: 160px;
    }

    .panel-left .bg-genset {
        position: absolute;
        inset: 0;
        z-index: 0;
        pointer-events: none;
        overflow: hidden;
    }

    .panel-left .bg-genset img {
        position: absolute;
        top: 50%;
        left: 20%;
        width: 500px;
        max-width: 700px;
        transform: translate(-5%, -45%);
        object-fit: contain;
        opacity: 0.7;
        user-select: none;
    }

    .panel-left .content {
        position: relative;
        z-index: 2;
        display: flex;
        flex-direction: column;
        justify-content: flex-start;
        gap: 8px;
        height: 100%;
    }

    .panel-left .logo-wrap {
        display: flex;
        align-items: center;
        height: 40px;
        margin-bottom: 4px;
        flex-shrink: 0;
    }

    .panel-left .logo-wrap img {
        height: 100%;
        width: auto;
        object-fit: contain;
        filter: brightness(1.05);
    }

    .panel-left .brand-text h2 {
        font-size: 18px;
        font-weight: 800;
        color: #f0f7f2;
        line-height: 1.2;
        letter-spacing: -0.02em;
        text-shadow: 0 1px 4px rgba(0, 0, 0, 0.15);
    }

    .panel-left .brand-text p {
        font-size: 13px;
        font-weight: 500;
        color: rgba(220, 240, 225, 0.85);
        margin-top: 2px;
    }

    .panel-right {
        width: 100%;
        background: #ffffff;
        backdrop-filter: blur(16px);
        -webkit-backdrop-filter: blur(16px);
        padding: 28px 24px 28px;
        display: flex;
        align-items: flex-start;
        justify-content: center;
        overflow-y: visible;
        flex: 0 0 auto;
    }

    .panel-right .form-wrap {
        width: 100%;
        max-width: 380px;
        animation: fadeInUp 0.6s ease-out 0.15s both;
    }

    .panel-right .form-header {
        text-align: center;
        margin-bottom: 16px;
    }

    .panel-right .form-header h1 {
        font-size: 22px;
        font-weight: 800;
        color: #1e3a2f;
        letter-spacing: -0.02em;
    }

    /* ─── FORM ELEMENTS ─── */
    .login-form {
        display: flex;
        flex-direction: column;
        gap: 14px;
    }

    .form-group label {
        display: block;
        font-size: 12px;
        font-weight: 600;
        color: #2a4a3a;
        margin-bottom: 4px;
    }

    .input-wrap {
        position: relative;
    }

    .icon-left {
        position: absolute;
        top: 0;
        bottom: 0;
        left: 0;
        width: 46px;
        display: flex;
        align-items: center;
        justify-content: center;
        pointer-events: none;
        color: #8aa89a;
        transition: color 0.2s;
    }

    .icon-left svg {
        width: 20px;
        height: 20px;
    }

    .input-wrap:focus-within .icon-left {
        color: #2d7a5a;
    }

    .input-wrap input {
        display: block;
        width: 100%;
        padding: 10px 12px 10px 46px;
        border-radius: 12px;
        border: 1.5px solid #d0ddd6;
        background: #fff;
        color: #1a2f26;
        font-size: 14px;
        font-weight: 500;
        transition: border-color 0.2s, box-shadow 0.2s;
        outline: none;
        -webkit-appearance: none;
        appearance: none;
        touch-action: manipulation;
        min-height: 44px;
    }

    .input-wrap input::placeholder {
        color: #8aa89a;
        font-weight: 400;
        font-size: 13px;
    }

    .input-wrap input:focus {
        border-color: #2d7a5a;
        box-shadow: 0 0 0 3px rgba(45, 122, 90, 0.18);
    }

    .toggle-pw {
        position: absolute;
        top: 0;
        bottom: 0;
        right: 0;
        width: 46px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #8aa89a;
        background: transparent;
        border: 0;
        padding: 0;
        cursor: pointer;
        touch-action: manipulation;
        transition: color 0.2s;
        outline: none;
    }

    .toggle-pw svg {
        width: 18px;
        height: 18px;
    }

    .toggle-pw:hover,
    .toggle-pw:focus {
        color: #2d7a5a;
    }

    .form-remember {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 2px 0;
    }

    .form-remember .remember-box {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .form-remember .remember-box input[type="checkbox"] {
        width: 17px;
        height: 17px;
        accent-color: #2d7a5a;
        border-radius: 4px;
        border: 1.5px solid #b0c8bc;
        cursor: pointer;
        flex-shrink: 0;
        margin: 0;
    }

    .form-remember .remember-box label {
        font-size: 12px;
        font-weight: 500;
        color: #2a4a3a;
        cursor: pointer;
        user-select: none;
    }

    .btn-submit {
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 12px 16px;
        border: 0;
        border-radius: 12px;
        background: #2d7a5a;
        color: #fff;
        font-size: 15px;
        font-weight: 700;
        cursor: pointer;
        transition: background 0.2s, transform 0.1s, box-shadow 0.2s;
        touch-action: manipulation;
        min-height: 48px;
        box-shadow: 0 6px 18px -4px rgba(45, 122, 90, 0.35);
        outline: none;
    }

    .btn-submit:hover {
        background: #1e5e46;
    }

    .btn-submit:active {
        transform: scale(0.97);
    }

    .btn-submit:disabled {
        opacity: 0.75;
        cursor: not-allowed;
        transform: none;
    }

    .btn-submit .spinner {
        display: none;
        width: 20px;
        height: 20px;
        animation: spin 0.8s linear infinite;
        flex-shrink: 0;
    }

    .btn-submit .spinner.show {
        display: block;
    }

    @keyframes spin {
        to {
            transform: rotate(360deg);
        }
    }

    .form-footer {
        text-align: center;
        margin-top: 14px;
    }

    .form-footer p {
        font-size: 12px;
        font-weight: 600;
        color: #3a5a4a;
        letter-spacing: 0.3px;
    }

    .form-footer p .sep {
        color: #8aa89a;
        margin: 0 4px;
    }

    .form-footer p .brand-name {
        color: #2d7a5a;
    }

    /* ─── ALERTS ─── */
    .alert {
        padding: 10px 14px;
        border-radius: 12px;
        font-size: 13px;
        font-weight: 500;
        display: flex;
        align-items: flex-start;
        gap: 10px;
        margin-bottom: 12px;
        border: 1px solid transparent;
    }

    .alert svg {
        width: 20px;
        height: 20px;
        flex-shrink: 0;
        margin-top: 1px;
    }

    .alert-success {
        background: #eaf5f0;
        border-color: #b8d9cb;
        color: #1e4d3a;
    }

    .alert-success svg {
        color: #2d7a5a;
    }

    .alert-error {
        background: #fdf0ee;
        border-color: #f5cdc8;
        color: #8a3a33;
    }

    .alert-error svg {
        color: #b55a52;
    }

    #ajax-feedback {
        min-height: 0;
        transition: all 0.25s ease;
    }

    #ajax-feedback:not(:empty) {
        margin-bottom: 12px;
    }

    /* ─── RESPONSIVE DESKTOP ─── */
    @media (min-width: 768px) {

        html,
        body {
            overflow: hidden !important;
            position: fixed;
            width: 100%;
            top: 0;
            left: 0;
        }

        .page-wrapper {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            padding: 24px;
            align-items: center;
            overflow: hidden;
        }

        .login-card {
            flex-direction: row;
            max-height: 92vh;
            border-radius: 32px;
            min-height: unset;
            overflow: hidden;
        }

        .panel-left {
            width: 50%;
            padding: 36px 40px 32px;
            min-height: 420px;
            height: auto;
        }

        .panel-left .bg-genset img {
            width: 700px;
            max-width: 900px;
            transform: translate(-8%, -45%);
            opacity: 0.8;
        }

        .panel-left .logo-wrap {
            height: 52px;
            margin-bottom: 8px;
        }

        .panel-left .brand-text h2 {
            font-size: 30px;
        }

        .panel-left .brand-text p {
            font-size: 17px;
        }

        .panel-right {
            width: 50%;
            padding: 36px 40px 32px;
            align-items: center;
            overflow-y: auto;
        }

        .panel-right .form-wrap {
            max-width: 400px;
        }

        .panel-right .form-header {
            text-align: left;
            margin-bottom: 22px;
        }

        .panel-right .form-header h1 {
            font-size: 30px;
            color: #1a3a2c;
        }

        .login-form {
            gap: 18px;
        }

        .form-group label {
            font-size: 13px;
        }

        .input-wrap input {
            padding: 12px 14px 12px 48px;
            font-size: 15px;
            min-height: 50px;
        }

        .icon-left,
        .toggle-pw {
            width: 48px;
        }

        .icon-left svg,
        .toggle-pw svg {
            width: 20px;
            height: 20px;
        }

        .btn-submit {
            padding: 14px 20px;
            font-size: 17px;
            min-height: 54px;
        }

        .form-footer p {
            font-size: 14px;
        }
    }

    @media (min-width: 1024px) {
        .panel-left {
            padding: 48px 56px 40px;
        }

        .panel-left .brand-text h2 {
            font-size: 38px;
        }

        .panel-left .brand-text p {
            font-size: 19px;
        }

        .panel-right {
            padding: 48px 56px 40px;
        }

        .panel-right .form-header h1 {
            font-size: 34px;
        }
    }

    /* ─── RESPONSIVE MOBILE ─── */
    @media (max-width: 420px) {
        .login-card {
            margin: 12px 10px;
            border-radius: 20px;
        }

        .panel-left {
            padding: 16px 16px 14px;
            min-height: 120px;
            height: 120px;
        }

        .panel-left .logo-wrap {
            height: 28px;
            margin-bottom: 3px;
        }

        .panel-left .brand-text h2 {
            font-size: 14px;
        }

        .panel-left .brand-text p {
            font-size: 11px;
        }

        .panel-left .bg-genset img {
            width: 260px;
            opacity: 0.4;
        }

        .panel-right {
            padding: 22px 18px 22px;
        }

        .panel-right .form-header {
            margin-bottom: 14px;
        }

        .panel-right .form-header h1 {
            font-size: 18px;
        }

        .login-form {
            gap: 11px;
        }

        .input-wrap input {
            padding: 9px 10px 9px 40px;
            font-size: 13px;
            min-height: 42px;
            border-radius: 10px;
        }

        .icon-left,
        .toggle-pw {
            width: 40px;
        }

        .icon-left svg,
        .toggle-pw svg {
            width: 17px;
            height: 17px;
        }

        .form-group label {
            font-size: 11px;
            margin-bottom: 3px;
        }

        .form-remember .remember-box label {
            font-size: 11px;
        }

        .form-remember .remember-box input[type="checkbox"] {
            width: 15px;
            height: 15px;
        }

        .btn-submit {
            padding: 11px 14px;
            font-size: 13px;
            min-height: 44px;
            border-radius: 10px;
        }

        .btn-submit .spinner {
            width: 16px;
            height: 16px;
        }

        .form-footer {
            margin-top: 10px;
        }

        .form-footer p {
            font-size: 10px;
        }

        .alert {
            padding: 8px 12px;
            font-size: 12px;
            border-radius: 10px;
            margin-bottom: 8px;
        }

        .alert svg {
            width: 16px;
            height: 16px;
        }
    }

    @media (min-width: 421px) and (max-width: 767px) {
        .login-card {
            margin: 16px 20px;
            border-radius: 22px;
        }

        .panel-left {
            padding: 18px 22px 16px;
            min-height: 145px;
            height: 145px;
        }

        .panel-left .logo-wrap {
            height: 34px;
        }

        .panel-left .brand-text h2 {
            font-size: 16px;
        }

        .panel-left .brand-text p {
            font-size: 12px;
        }

        .panel-left .bg-genset img {
            width: 360px;
            opacity: 0.5;
        }

        .panel-right {
            padding: 26px 22px 26px;
        }

        .panel-right .form-header {
            margin-bottom: 16px;
        }

        .panel-right .form-header h1 {
            font-size: 20px;
        }

        .login-form {
            gap: 12px;
        }

        .form-footer {
            margin-top: 12px;
        }
    }
</style>
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
<div class="login-card">

    <!-- ─── LEFT PANEL ─── -->
    <div class="panel-left">
        <div class="bg-genset" aria-hidden="true">
            <img src="/images/genset.png" alt="" loading="lazy" draggable="false">
        </div>

        <div class="content">
            <div>
                <div class="logo-wrap">
                    <img src="/images/logologin.png" alt="PT. Arthur Teknik Indoprima" draggable="false">
                </div>
                <div class="brand-text">
                    <h2>Selamat Datang di<br>Sistem Absensi Digital</h2>
                    <p>PT. Arthur Teknik Indoprima</p>
                </div>
            </div>
        </div>
    </div>

    <!-- ─── RIGHT PANEL ─── -->
    <div class="panel-right">
        <div class="form-wrap">

            <div class="form-header">
                <h1>Masuk ke Akun Anda</h1>
            </div>

            <div id="ajax-feedback"></div>

            <?php if(session('status')): ?>
            <div class="alert alert-success">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span><?php echo e(session('status')); ?></span>
            </div>
            <?php endif; ?>

            <?php if($errors->any()): ?>
            <div class="alert alert-error">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <span><?php echo e($errors->first()); ?></span>
            </div>
            <?php endif; ?>

            <form action="<?php echo e(route('login.process')); ?>" method="POST" id="loginForm" class="login-form">
                <?php echo csrf_field(); ?>
                <div class="form-group">
                    <label for="login">Email / Username</label>
                    <div class="input-wrap">
                        <span class="icon-left">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                        </span>
                        <input type="text" name="login" id="login" value="<?php echo e(old('login')); ?>" required autofocus
                            autocomplete="username" placeholder="Masukkan email atau username" inputmode="text"
                            enterkeyhint="next">
                    </div>
                </div>

                <div class="form-group" x-data="{ show: false }">
                    <label for="password">Kata Sandi</label>
                    <div class="input-wrap">
                        <span class="icon-left">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                            </svg>
                        </span>
                        <input :type="show ? 'text' : 'password'" name="password" id="password" required
                            autocomplete="current-password" placeholder="••••••••" inputmode="text" enterkeyhint="done">
                        <button type="button" class="toggle-pw" @click="show = !show"
                            aria-label="Tampilkan atau sembunyikan password" tabindex="-1">
                            <svg x-show="!show" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            <svg x-show="show" x-cloak fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="form-remember">
                    <div class="remember-box">
                        <input type="checkbox" name="remember" id="remember_me">
                        <label for="remember_me">Ingat saya di perangkat ini</label>
                    </div>
                </div>

                <button type="submit" id="submitBtn" class="btn-submit">
                    <span id="btnText">MASUK SEKARANG</span>
                    <svg class="spinner" id="btnSpinner" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="3">
                        <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-opacity="0.25" />
                        <path d="M12 2a10 10 0 0110 10" stroke="currentColor" stroke-linecap="round" />
                    </svg>
                </button>
            </form>

            <div class="form-footer">
                <p>Sistem Absensi Digital <span class="sep">|</span> Keamanan Terjamin <span class="sep">|</span> <span
                        class="brand-name">arthurteknik.com</span></p>
            </div>

        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
<script>
    (function () {
        'use strict';
        const form = document.getElementById('loginForm');
        const btn = document.getElementById('submitBtn');
        const btnText = document.getElementById('btnText');
        const spinner = document.getElementById('btnSpinner');
        const feedback = document.getElementById('ajax-feedback');

        function showFeedback(message, type = 'error') {
            if (!feedback) return;
            const icon = type === 'success' ?
                `<svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>` :
                `<svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>`;
            feedback.innerHTML = `<div class="alert alert-${type}">${icon}<span>${message}</span></div>`;
        }

        function resetButton() {
            btn.disabled = false;
            btn.classList.remove('opacity-75');
            btnText.textContent = 'MASUK SEKARANG';
            if (spinner) spinner.classList.remove('show');
        }

        if (form && btn) {
            form.addEventListener('submit', async function (e) {
                e.preventDefault();
                if (feedback) feedback.innerHTML = '';
                btn.disabled = true;
                btn.classList.add('opacity-75');
                btnText.textContent = 'Mengautentikasi...';
                if (spinner) spinner.classList.add('show');

                const formData = new FormData(form);
                const url = form.action;

                try {
                    const response = await fetch(url, {
                        method: 'POST',
                        body: formData,
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                        redirect: 'follow'
                    });

                    const finalUrl = response.url;
                    const html = await response.text();
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    const isLoginPage = doc.querySelector('#loginForm') !== null;

                    if (!isLoginPage) {
                        window.location.href = finalUrl;
                        return;
                    }

                    const errorEl = doc.querySelector('.alert-error');
                    if (errorEl) {
                        const msg = errorEl.querySelector('span')?.textContent || errorEl.textContent.trim();
                        showFeedback(msg, 'error');
                    } else {
                        const successEl = doc.querySelector('.alert-success');
                        if (successEl) {
                            const msg = successEl.querySelector('span')?.textContent || successEl.textContent.trim();
                            showFeedback(msg, 'success');
                            setTimeout(() => window.location.reload(), 1500);
                        } else {
                            showFeedback('Login gagal. Periksa kembali data Anda.', 'error');
                        }
                    }
                    resetButton();
                } catch (error) {
                    console.error('AJAX error:', error);
                    showFeedback('Gagal terhubung ke server. Periksa koneksi Anda.', 'error');
                    resetButton();
                }
            });
        }

        if ('vibrate' in navigator && window.innerWidth < 768) {
            const targets = document.querySelectorAll('input, .btn-submit, .toggle-pw');
            targets.forEach(el => {
                el.addEventListener('touchstart', function () {
                    navigator.vibrate && navigator.vibrate(8);
                }, { passive: true });
            });
        }

        if (window.innerWidth >= 768) {
            document.addEventListener('touchmove', function (e) {
                if (e.target.closest('.panel-right')) return;
                e.preventDefault();
            }, { passive: false });

            document.addEventListener('wheel', function (e) {
                if (e.target.closest('.panel-right')) return;
                e.preventDefault();
            }, { passive: false });
        }

        document.addEventListener('keydown', function (e) {
            const keys = ['Space', 'ArrowUp', 'ArrowDown', 'PageUp', 'PageDown', 'Home', 'End'];
            if (keys.includes(e.code) && !e.target.closest('input, textarea, button')) {
                e.preventDefault();
            }
        }, { passive: false });
    })();
</script>
<?php $__env->stopPush(); ?>
<?php echo $__env->make('layouts.auth', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\hi\web_absen\resources\views/auth/login.blade.php ENDPATH**/ ?>