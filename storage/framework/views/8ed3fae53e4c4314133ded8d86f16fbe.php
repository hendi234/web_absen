<style>
    /* =========================================
       THEME VARIABLES (Bisa di-override per halaman)
       ========================================= */
    :root {
        --theme-primary: #0F6A3A;
        --theme-primary-hover: #0A4D2A;
        --theme-accent: #10b981;
        --theme-accent-bg: #ecfdf5;
        --theme-shadow: rgba(22, 101, 52, 0.3);
    }

    /* =========================================
       BASE MOBILE FIX
       ========================================= */
    @media (max-width: 767px) {
        body>.min-h-screen>.lg\:hidden {
            display: none !important;
        }

        html,
        body {
            overflow: hidden !important;
            height: 100vh !important;
            max-height: 100vh !important;
            position: fixed !important;
            width: 100% !important;
            top: 0 !important;
            left: 0 !important;
        }

        main {
            padding: 0 !important;
            margin: 0 !important;
            height: 100vh !important;
            overflow: hidden !important;
        }

        .min-h-screen {
            height: 100vh !important;
            overflow: hidden !important;
            min-height: 100vh !important;
        }
    }

    /* =========================================
       ANIMATIONS
       ========================================= */
    @keyframes fade-in {
        from {
            opacity: 0;
        }

        to {
            opacity: 1;
        }
    }

    @keyframes slide-up {
        from {
            opacity: 0;
            transform: translateY(20px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @keyframes spin {
        0% {
            transform: rotate(0deg);
        }

        100% {
            transform: rotate(360deg);
        }
    }

    @keyframes fadeUp {
        from {
            opacity: 0;
            transform: translateY(15px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @keyframes fade-in-up {
        from {
            opacity: 0;
            transform: translateY(20px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @keyframes slide-down {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @keyframes pulse-ring {
        0% {
            transform: scale(0.8);
            opacity: 0.5;
        }

        100% {
            transform: scale(1.2);
            opacity: 0;
        }
    }

    @keyframes bounce {

        0%,
        100% {
            transform: translateY(0);
        }

        50% {
            transform: translateY(-5px);
        }
    }

    @keyframes pulse {

        0%,
        100% {
            transform: scale(1);
            opacity: 0.7;
        }

        50% {
            transform: scale(1.02);
            opacity: 1;
        }
    }

    @keyframes highlight-pulse {
        0% {
            transform: scale(1);
        }

        50% {
            transform: scale(1.02);
            box-shadow: 0 0 0 3px var(--theme-shadow);
        }

        100% {
            transform: scale(1);
        }
    }

    @keyframes scanning-line {
        0% {
            transform: translate3d(0, -100%, 0);
            opacity: 0;
        }

        10% {
            opacity: 1;
        }

        90% {
            opacity: 1;
        }

        100% {
            transform: translate3d(0, 0, 0);
            opacity: 0;
        }
    }

    @keyframes drawCircle {
        0% {
            stroke-dashoffset: 166;
        }

        100% {
            stroke-dashoffset: 0;
        }
    }

    @keyframes drawCheck {
        0% {
            stroke-dashoffset: 48;
        }

        100% {
            stroke-dashoffset: 0;
        }
    }

    @keyframes float {

        0%,
        100% {
            transform: translateY(0) scale(1);
            opacity: 0.8;
        }

        50% {
            transform: translateY(-6px) scale(1.1);
            opacity: 1;
        }
    }

    /* =========================================
       SUCCESS OVERLAY ANIMATION
       ========================================= */
    .success-checkmark {
        width: 100px;
        height: 100px;
    }

    .checkmark-circle {
        stroke-dasharray: 166;
        stroke-dashoffset: 166;
        animation: drawCircle 0.6s cubic-bezier(0.65, 0, 0.45, 1) forwards;
    }

    .checkmark-check {
        stroke-dasharray: 48;
        stroke-dashoffset: 48;
        animation: drawCheck 0.4s cubic-bezier(0.65, 0, 0.45, 1) 0.6s forwards;
    }

    .sparkle {
        animation: float 2s ease-in-out infinite;
    }

    .sparkle:nth-child(2) {
        animation-delay: 0.4s;
    }

    .sparkle:nth-child(3) {
        animation-delay: 0.8s;
    }

    /* =========================================
       ANIMATION UTILITIES
       ========================================= */
    .animate-fade-in {
        animation: fade-in 0.4s ease-out;
    }

    .animate-fade-in-up {
        animation: fade-in-up 0.4s ease-out;
    }

    .animate-slide-up {
        animation: slide-up 0.4s ease-out;
    }

    .animate-slide-down {
        animation: slide-down 0.3s ease-out;
    }

    .animate-bounce {
        animation: bounce 0.5s ease infinite;
    }

    /* =========================================
       SPINNER
       ========================================= */
    .spinner {
        border: 3px solid #f3f3f3;
        border-top: 3px solid var(--theme-primary);
        border-radius: 50%;
        width: 16px;
        height: 16px;
        animation: spin 1s linear infinite;
        display: inline-block;
        margin-right: 5px;
        vertical-align: middle;
    }

    /* =========================================
       SCANNER BOX & HUD
       ========================================= */
    .scanner-box {
        position: absolute;
        top: 45%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 75%;
        max-width: 280px;
        aspect-ratio: 3/4;
        border-radius: 20px;
        z-index: 20;
        overflow: hidden;
        pointer-events: none;
        transition: all 0.3s ease;
    }

    .scanner-corner {
        position: absolute;
        width: 40px;
        height: 40px;
        border-color: #00ffff;
        border-style: solid;
        z-index: 2;
        transition: border-color 0.3s ease;
    }

    .corner-tl {
        top: 0;
        left: 0;
        border-width: 5px 0 0 5px;
        border-top-left-radius: 20px;
    }

    .corner-tr {
        top: 0;
        right: 0;
        border-width: 5px 5px 0 0;
        border-top-right-radius: 20px;
    }

    .corner-bl {
        bottom: 0;
        left: 0;
        border-width: 0 0 5px 5px;
        border-bottom-left-radius: 20px;
    }

    .corner-br {
        bottom: 0;
        right: 0;
        border-width: 0 5px 5px 0;
        border-bottom-right-radius: 20px;
    }

    .scan-line {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        display: none;
        pointer-events: none;
        z-index: 1;
        will-change: transform, opacity;
    }

    .scan-line::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: #00ffff;
        box-shadow: 0 0 8px rgba(0, 255, 255, 0.8);
    }

    .scan-line::before {
        content: '';
        position: absolute;
        bottom: 4px;
        left: 0;
        right: 0;
        height: 30px;
        background: linear-gradient(to top, rgba(0, 255, 255, 0.3), transparent);
    }

    .scan-line.scanning {
        display: block;
        animation: scanning-line 0.8s ease-in-out forwards;
    }

    /* 800ms Sesuai Request */

    .hud-badge {
        background: rgba(0, 0, 0, 0.6);
        backdrop-filter: blur(4px);
        border: 1px solid rgba(0, 255, 255, 0.4);
        border-radius: 50px;
        padding: 3px 12px;
        color: #00ffff;
        font-size: 8px;
        font-weight: 700;
        letter-spacing: 0.05em;
        text-transform: uppercase;
        box-shadow: 0 0 10px rgba(0, 255, 255, 0.2);
        display: inline-block;
        white-space: nowrap;
        transition: all 0.3s ease;
    }

    .hud-badge.verified {
        color: var(--theme-accent);
        border-color: var(--theme-accent);
        box-shadow: 0 0 10px var(--theme-accent);
        background: var(--theme-accent-bg);
    }

    /* =========================================
       STEPPER (LOKASI, FOTO, KETERANGAN)
       ========================================= */
    .step-icon {
        background: #cbd5e1;
        color: #64748b;
    }

    .step-icon.active {
        background: var(--theme-primary);
        color: white;
        box-shadow: 0 0 0 3px var(--theme-shadow);
        animation: pulse-ring 1.5s infinite;
    }

    .step-icon.completed {
        background: var(--theme-accent);
        color: white;
    }

    .step-text.active {
        color: var(--theme-primary);
        font-weight: 600;
    }

    .step-text.completed {
        color: var(--theme-accent);
        font-weight: 600;
    }

    .step-line {
        background: #cbd5e1;
    }

    .step-line.completed {
        background: var(--theme-accent);
    }

    .step-line.active {
        background: var(--theme-primary);
        animation: pulse 1.5s infinite;
    }

    .scroll-section.highlight {
        animation: highlight-pulse 0.6s ease-out;
    }

    .status-item.ready .material-symbols-outlined {
        color: #16a34a;
    }

    .status-item.not-ready .material-symbols-outlined {
        color: #ef4444;
    }

    /* =========================================
       DESKTOP BUTTONS (Dinamis via Variable)
       ========================================= */
    #captureBtnDesktop:disabled {
        background-color: #9ca3af !important;
        cursor: not-allowed !important;
        opacity: 0.5 !important;
        pointer-events: none !important;
        transform: none !important;
    }

    #captureBtnDesktop:not(:disabled) {
        background: var(--theme-primary) !important;
        cursor: pointer !important;
        opacity: 1 !important;
        pointer-events: auto !important;
    }

    #captureBtnDesktop:not(:disabled):hover {
        background: var(--theme-primary-hover) !important;
        transform: scale(1.02);
        box-shadow: 0 4px 12px var(--theme-shadow);
    }

    #submitBtnDesktop:not(:disabled) {
        background: var(--theme-primary) !important;
        cursor: pointer !important;
        opacity: 1 !important;
        pointer-events: auto !important;
    }

    #submitBtnDesktop:not(:disabled):hover {
        background: var(--theme-primary-hover) !important;
        transform: scale(1.05);
        box-shadow: 0 8px 25px var(--theme-shadow);
    }

    #submitBtnDesktop:disabled {
        background: #9ca3af !important;
        cursor: not-allowed !important;
        opacity: 0.5 !important;
        pointer-events: none !important;
    }

    /* =========================================
       MEDIA QUERIES DESKTOP
       ========================================= */
    @media (min-width: 768px) {
        #video-container-desktop {
            aspect-ratio: 4/3;
            width: 100%;
            margin: 0 auto;
        }

        .scanner-box {
            height: 85%;
            width: auto;
            aspect-ratio: 3/4;
            max-width: 70%;
            top: 50%;
        }

        .scanner-corner {
            width: 24px;
            height: 24px;
        }

        .corner-tl {
            border-width: 3px 0 0 3px;
        }

        .corner-tr {
            border-width: 3px 3px 0 0;
        }

        .corner-bl {
            border-width: 0 0 3px 3px;
        }

        .corner-br {
            border-width: 0 3px 3px 0;
        }

        #photo-result-desktop .photo-result-img {
            max-height: 450px !important;
            width: auto;
            max-width: 100%;
            object-fit: contain;
        }

        #captureBtnDesktop,
        #startCameraBtnDesktop,
        #submitBtnDesktop {
            font-size: 0.95rem !important;
            padding: 0.6rem 1.5rem !important;
        }
    }

    /* =========================================
       FORM INPUTS & CANVAS
       ========================================= */
    #keterangan-desktop {
        border: 1px solid #cbd5e1;
        transition: border-color 0.3s, box-shadow 0.3s;
    }

    #keterangan-desktop:focus {
        outline: none;
        border-color: var(--theme-accent);
        box-shadow: 0 0 0 3px var(--theme-shadow);
    }

    #preview-canvas-mobile,
    #preview-canvas-desktop {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
</style><?php /**PATH C:\Users\hi\web_absen\resources\views/shared/absensi/components/shared-styles.blade.php ENDPATH**/ ?>