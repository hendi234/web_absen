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
        class="inline-flex items-center gap-1.5 rounded-full px-3.5 py-1 shadow-lg backdrop-blur-md transition-all duration-200"
        style="margin-bottom: {{ $gapY }}; background: rgba(8, 51, 68, 0.85); border: 1px solid rgba(34, 211, 238, 0.65); color: #a5f3fc;">
        <span id="oval-dot-{{ $suffix }}" class="rounded-full animate-pulse"
            style="width: 8px; height: 8px; background: #22d3ee; display: inline-block;"></span>
        <span id="oval-status-{{ $suffix }}" class="font-extrabold uppercase tracking-wider"
            style="font-size: 10px;">MENDETEKSI WAJAH...</span>
    </div>

    {{-- Bingkai Oval Putus-Putus (Tanpa Garis Naik-Turun) --}}
    <div class="relative flex items-center justify-center shrink-0"
        style="width: {{ $ovalW }}px; height: {{ $ovalH }}px;">
        <div id="oval-ring-{{ $suffix }}"
            class="absolute inset-0 transition-all duration-200"
            style="border-radius: 50%; box-shadow: 0 0 0 9999px rgba(2, 6, 23, 0.52);"></div>
        <svg viewBox="0 0 {{ $ovalW }} {{ $ovalH }}" width="{{ $ovalW }}" height="{{ $ovalH }}"
            class="absolute inset-0 overflow-visible" style="display: block;">
            <ellipse id="oval-dash-{{ $suffix }}"
                class="oval-dash-ring"
                cx="{{ $ovalW / 2 }}" cy="{{ $ovalH / 2 }}"
                rx="{{ ($ovalW / 2) - 3 }}" ry="{{ ($ovalH / 2) - 3 }}"
                fill="none"
                stroke="#22d3ee"
                stroke-width="3.5"
                stroke-linecap="round"
                stroke-dasharray="14 10"
                style="filter: drop-shadow(0 0 8px rgba(34, 211, 238, 0.7)); transition: stroke 0.2s ease, filter 0.2s ease;" />
        </svg>
    </div>

    {{-- Pill Jam Real-Time & Instruksi di Bawah Bingkai Oval --}}
    <div class="inline-flex items-center gap-1.5 rounded-full px-3.5 py-1 text-white shadow backdrop-blur-md"
        style="margin-top: {{ $gapY }}; background: rgba(15, 23, 42, 0.82); border: 1px solid rgba(255, 255, 255, 0.16); font-size: 11px;">
        <span class="material-symbols-outlined" style="font-size: 14px; color: #22d3ee;">check_circle</span>
        <span class="font-bold">{{ $labelClock }} &bull; <span class="oval-live-clock font-mono" style="color: #67e8f9;">--:--:--</span></span>
    </div>
    <p class="text-white/90 font-semibold text-center drop-shadow" style="margin-top: 10px; font-size: 11px;">
        Posisikan wajah Anda di dalam lingkaran
    </p>
</div>
