{{-- Overlay Bingkai Oval Putus-Putus Futuristik untuk Area Dalam Kamera --}}
@php
    $suffix = $suffix ?? 'mobile';
    $labelClock = $labelClock ?? 'Absen Masuk';
    $ovalW = $suffix === 'desktop' ? 225 : 275;
    $ovalH = $suffix === 'desktop' ? 265 : 345;
    $gapY = $suffix === 'desktop' ? '16px' : '24px';
@endphp

<div id="oval-overlay-{{ $suffix }}"
    class="absolute inset-0 z-20 pointer-events-none flex flex-col items-center justify-center px-3">

    {{-- Badge Status Real-Time di Atas Bingkai Oval --}}
    <div id="oval-pill-{{ $suffix }}"
        class="inline-flex items-center gap-1.5 rounded-full px-3.5 py-1 shadow-lg transition-colors duration-200"
        style="margin-bottom: {{ $gapY }}; background: rgba(124, 45, 18, 0.92); border: 1px solid rgba(251, 146, 60, 0.85); color: #ffedd5;">
        <span id="oval-dot-{{ $suffix }}" class="rounded-full"
            style="width: 8px; height: 8px; background: #fb923c; display: inline-block;"></span>
        <span id="oval-status-{{ $suffix }}" class="font-extrabold uppercase tracking-wider"
            style="font-size: 10px;">POSISIKAN WAJAH DI LINGKARAN</span>
    </div>

    {{-- Bingkai Oval Putus-Putus (Tanpa Garis Naik-Turun) --}}
    <div class="relative flex items-center justify-center shrink-0"
        style="width: {{ $ovalW }}px; height: {{ $ovalH }}px;">
        <div id="oval-ring-{{ $suffix }}"
            class="absolute inset-0"
            style="border-radius: 50%; box-shadow: 0 0 0 9999px rgba(2, 6, 23, 0.52);"></div>
        <svg viewBox="0 0 {{ $ovalW }} {{ $ovalH }}" width="{{ $ovalW }}" height="{{ $ovalH }}"
            class="absolute inset-0 overflow-visible" style="display: block;">
            <ellipse id="oval-dash-{{ $suffix }}"
                class="oval-dash-ring"
                cx="{{ $ovalW / 2 }}" cy="{{ $ovalH / 2 }}"
                rx="{{ ($ovalW / 2) - 3 }}" ry="{{ ($ovalH / 2) - 3 }}"
                fill="none"
                stroke="#fb923c"
                stroke-width="3.5"
                stroke-linecap="round"
                stroke-dasharray="14 10"
                style="filter: drop-shadow(0 0 8px rgba(251, 146, 60, 0.75)); transition: stroke 0.2s ease, filter 0.2s ease;" />
        </svg>
    </div>

    {{-- Pill Jam Real-Time & Instruksi di Bawah Bingkai Oval --}}
    <div class="inline-flex items-center gap-1.5 rounded-full px-3.5 py-1 text-white shadow"
        style="margin-top: {{ $gapY }}; background: rgba(15, 23, 42, 0.88); border: 1px solid rgba(255, 255, 255, 0.16); font-size: 11px;">
        <span class="material-symbols-outlined" style="font-size: 14px; color: #34d399;">check_circle</span>
        <span class="font-bold">{{ $labelClock }} &bull; <span class="oval-live-clock font-mono" style="color: #a7f3d0;">--:--:--</span></span>
    </div>
    <p id="oval-hint-{{ $suffix }}" class="text-white/95 font-semibold text-center drop-shadow px-4" style="margin-top: 10px; font-size: 11.5px;">
        Posisikan wajah Anda di dalam lingkaran
    </p>
</div>
