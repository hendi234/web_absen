@php
    $tz = $timezone ?? (Auth::user()?->employe?->cabang?->timezone ?? config('app.timezone'));
    $shiftUser = $absensi->user?->employe?->shift ?? Auth::user()?->employe?->shift;
    $hasShiftDetail = (bool) ($absensi->has_shift ?? ($shiftUser !== null));
    $shiftLabelDetail = $hasShiftDetail && $shiftUser
        ? ($shiftUser->nama_shift . ' (' . \Carbon\Carbon::parse($shiftUser->jam_masuk)->format('H:i') . '–' . \Carbon\Carbon::parse($shiftUser->jam_pulang)->format('H:i') . ')')
        : 'Jadwal Fleksibel (Tanpa Shift)';
    $sessionsDetail = is_array($absensi->sessions ?? null) ? $absensi->sessions : [];
    $sessionCountDetail = (int) ($absensi->session_count ?? count($sessionsDetail));
    $isActiveDetail = (bool) $absensi->status;
    $isCrossDayOut = (bool) ($absensi->is_cross_day_out ?? false)
        || collect($sessionsDetail)->contains('is_cross_day', true);

    $isKeluarAutoClosed = false;
    if (!$isActiveDetail && $absensi->absenKeluar) {
        $foto = $absensi->absenKeluar->foto ?? '';
        $desc = $absensi->absenKeluar->desc ?? '';
        if ((bool) ($absensi->absenKeluar->is_auto_closed ?? false) || str_contains($foto, 'auto_closed') || str_contains($desc, 'Belum absen pulang') || str_contains($desc, 'Auto-Close')) {
            $isKeluarAutoClosed = true;
        }
    }

    $durasiTampil = $isActiveDetail
        ? ($absensi->work_time ? "{$absensi->work_time} (Sesi aktif)" : 'Sedang Bekerja')
        : (($absensi->work_time || $absensi->durasi_kerja_teks) ? ($absensi->durasi_kerja_teks ?? $absensi->work_time) : ($isKeluarAutoClosed ? '00:00:00' : '-'));
@endphp

<div class="space-y-5">
    {{-- RINGKASAN HARI KERJA (TANPA FOTO DUPLIKAT) --}}
    <div class="rounded-xl bg-gradient-to-r from-emerald-50 to-teal-50 dark:from-slate-800 dark:to-slate-800 border border-emerald-100 dark:border-slate-700 p-4 space-y-3">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div>
                <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Tanggal Kerja</p>
                <p class="text-sm font-extrabold text-slate-800 dark:text-slate-100">
                    {{ \Carbon\Carbon::parse($absensi->tanggal)->locale('id')->translatedFormat('l, d F Y') }}
                </p>
                <p class="text-[11px] font-semibold {{ $hasShiftDetail ? 'text-emerald-700 dark:text-emerald-400' : 'text-sky-700 dark:text-sky-300' }} mt-0.5">
                    {{ $shiftLabelDetail }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-1.5">
                @if($sessionCountDetail > 0)
                    <span class="text-[11px] px-2.5 py-0.5 rounded-full font-bold bg-sky-100 text-sky-800 dark:bg-sky-900/50 dark:text-sky-300">
                        {{ $sessionCountDetail }} Sesi
                    </span>
                @endif
                @if($isCrossDayOut)
                    <span class="text-[11px] px-2.5 py-0.5 rounded-full font-bold bg-indigo-100 text-indigo-800 dark:bg-indigo-900/50 dark:text-indigo-300">
                        Lintas Hari
                    </span>
                @endif
                <span class="text-[11px] px-2.5 py-0.5 rounded-full font-bold inline-flex items-center gap-1 {{ $isActiveDetail ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-300' : ($isKeluarAutoClosed ? 'bg-rose-100 text-rose-700 dark:bg-rose-900/50 dark:text-rose-300' : 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300') }}">
                    <span class="w-1.5 h-1.5 rounded-full {{ $isActiveDetail ? 'bg-amber-500' : ($isKeluarAutoClosed ? 'bg-rose-500' : 'bg-emerald-500') }}"></span>
                    {{ $isActiveDetail ? 'Sedang Bekerja' : ($isKeluarAutoClosed ? 'Auto-Close' : 'Selesai') }}
                </span>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 pt-2 border-t border-emerald-200/60 dark:border-slate-700">
            <div class="rounded-lg bg-white/85 dark:bg-slate-900/60 border border-emerald-100 dark:border-slate-700 px-3 py-2">
                <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Total Durasi Bersih</p>
                <p class="text-sm font-extrabold text-emerald-700 dark:text-emerald-400 mt-0.5">{{ $durasiTampil }}</p>
            </div>
            <div class="rounded-lg bg-white/85 dark:bg-slate-900/60 border border-emerald-100 dark:border-slate-700 px-3 py-2">
                <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Ketepatan Shift</p>
                @if($hasShiftDetail && $absensi->absenMasuk)
                    <div class="flex flex-wrap gap-1 mt-0.5">
                        @if($absensi->status_terlambat_boolean)
                            <span class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 dark:bg-rose-900/50 dark:text-rose-300 text-[10px] font-bold">{{ $absensi->status_terlambat_teks }}</span>
                        @else
                            <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-300 text-[10px] font-bold">Tepat Waktu</span>
                        @endif
                        @if(!$isActiveDetail && !$isKeluarAutoClosed && $absensi->status_pulang_cepat_boolean)
                            <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-300 text-[10px] font-bold">{{ $absensi->status_pulang_cepat_teks }}</span>
                        @endif
                    </div>
                @else
                    <p class="text-[11px] font-bold text-sky-700 dark:text-sky-300 mt-0.5">Fleksibel</p>
                @endif
            </div>
            <div class="rounded-lg bg-white/85 dark:bg-slate-900/60 border border-emerald-100 dark:border-slate-700 px-3 py-2">
                <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Status Approval</p>
                <div class="mt-0.5">
                    @if(($absensi->approval_status ?? null) === 'pending')
                        <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-300 text-[10px] font-bold">Menunggu ACC Luar Radius</span>
                    @elseif(($absensi->approval_status ?? null) === 'rejected')
                        <span class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 dark:bg-rose-900/50 dark:text-rose-300 text-[10px] font-bold">Luar Radius Ditolak</span>
                    @elseif($absensi->is_out_of_radius)
                        <span class="px-1.5 py-0.5 rounded bg-teal-100 text-teal-800 dark:bg-teal-900/50 dark:text-teal-300 text-[10px] font-bold">Luar Radius Disetujui</span>
                    @else
                        <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-300 text-[10px] font-bold">Dalam Radius</span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- RINCIAN SESI ABSENSI (2 KOLOM MASUK & PULANG + FOTO MASING-MASING SESI) --}}
    <div>
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-sm font-extrabold text-slate-800 dark:text-slate-100 flex items-center gap-1.5">
                <span class="material-symbols-outlined text-emerald-700 dark:text-emerald-400 text-lg">view_timeline</span>
                Rincian Sesi Absensi
            </h3>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-sky-100 text-sky-800 dark:bg-sky-900/50 dark:text-sky-300 text-[11px] font-extrabold">
                {{ $sessionCountDetail }} Sesi
            </span>
        </div>

        @if($sessionCountDetail > 0)
            <div class="space-y-3.5">
                @foreach($sessionsDetail as $sesi)
                    @php
                        $inAddr = ($sesi['in_address'] ?? null) ?: ($sesi['in_location_name'] ?? null);
                        $outAddr = ($sesi['out_address'] ?? null) ?: ($sesi['out_location_name'] ?? null);
                        $sesiAcc = $sesi['approval_status'] ?? 'approved';
                    @endphp
                    <div class="rounded-xl border {{ $sesi['is_auto_closed'] ? 'border-rose-200 bg-rose-50/40 dark:border-rose-900/60 dark:bg-rose-950/20' : ($sesi['is_active'] ? 'border-amber-200 bg-amber-50/40 dark:border-amber-900/60 dark:bg-amber-950/20' : 'border-slate-200 bg-slate-50/60 dark:border-slate-700 dark:bg-slate-800/70') }} p-3.5 text-xs space-y-3">
                        {{-- Header Sesi --}}
                        <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-200/70 dark:border-slate-700">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="px-2 py-0.5 rounded-md bg-emerald-700 text-white font-bold text-[10.5px]">Sesi {{ $sesi['sesi_ke'] }}</span>
                                @if(!empty($sesi['is_cross_day']))
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-800 dark:bg-indigo-900/50 dark:text-indigo-300 font-bold text-[10px]">Lintas Hari (+1 Hari)</span>
                                @endif
                                @if($sesi['is_auto_closed'])
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 dark:bg-rose-900/50 dark:text-rose-300 font-bold text-[10px]">Auto-Close (Lupa Pulang)</span>
                                @elseif($sesi['is_active'])
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-300 font-bold text-[10px]">Sedang Bekerja</span>
                                @endif
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5">
                                @if($sesi['is_out_of_radius'])
                                    <span class="px-2 py-0.5 rounded-full border text-[10px] font-bold {{ $sesiAcc === 'approved' ? 'bg-teal-50 border-teal-200 text-teal-700 dark:bg-teal-900/40 dark:border-teal-700 dark:text-teal-300' : ($sesiAcc === 'rejected' ? 'bg-rose-50 border-rose-200 text-rose-700 dark:bg-rose-900/40 dark:border-rose-700 dark:text-rose-300' : 'bg-amber-50 border-amber-200 text-amber-800 dark:bg-amber-900/40 dark:border-amber-700 dark:text-amber-300') }}">
                                        Luar Radius &bull; {{ $sesiAcc === 'approved' ? 'Disetujui' : ($sesiAcc === 'rejected' ? 'Ditolak' : 'Menunggu ACC') }}
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full bg-teal-50 border border-teal-200 text-teal-700 dark:bg-teal-900/40 dark:border-teal-800 dark:text-teal-300 font-bold text-[10px]">Dalam Radius</span>
                                @endif
                                <span class="px-2 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-900/50 font-extrabold text-emerald-700 dark:text-emerald-300 text-[10.5px]">{{ $sesi['duration_formatted'] }}</span>
                            </div>
                        </div>

                        {{-- 2 Kolom: Masuk & Pulang --}}
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            {{-- Kolom Masuk --}}
                            <div class="rounded-xl border border-emerald-100 dark:border-slate-700 bg-white dark:bg-slate-900/60 p-3 space-y-2.5">
                                <div class="flex items-center justify-between border-b border-emerald-100/80 dark:border-slate-700 pb-1.5">
                                    <span class="inline-flex items-center gap-1 font-bold text-emerald-700 dark:text-emerald-400">
                                        <span class="material-symbols-outlined text-base">login</span> Masuk
                                    </span>
                                    <span class="text-sm font-extrabold text-emerald-700 dark:text-emerald-400">{{ $sesi['jam_masuk'] }}</span>
                                </div>

                                @if(!empty($sesi['in_foto_exists']) && !empty($sesi['in_foto_url']))
                                    <a href="{{ $sesi['in_foto_url'] }}" target="_blank"
                                        class="block relative group cursor-pointer rounded-xl overflow-hidden photo-trigger border border-emerald-200/70 dark:border-slate-700"
                                        data-image="{{ $sesi['in_foto_url'] }}"
                                        data-caption="Foto Masuk Sesi {{ $sesi['sesi_ke'] }} - {{ $sesi['jam_masuk'] }}">
                                        <img src="{{ $sesi['in_foto_url'] }}" alt="Foto Masuk Sesi {{ $sesi['sesi_ke'] }}"
                                            class="w-full h-36 object-cover">
                                    </a>
                                @elseif(!empty($sesi['in_foto']))
                                    <div class="flex flex-col items-center justify-center gap-1 rounded-xl bg-slate-100 dark:bg-slate-800 border border-dashed border-slate-300 dark:border-slate-600 text-slate-500 dark:text-slate-400 h-20">
                                        <span class="material-symbols-outlined text-lg">inventory_2</span>
                                        <span class="text-[10.5px] font-semibold">Foto diarsipkan</span>
                                    </div>
                                @else
                                    <div class="flex flex-col items-center justify-center gap-1 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-dashed border-slate-200 dark:border-slate-700 text-slate-400 h-20">
                                        <span class="material-symbols-outlined text-lg">no_photography</span>
                                        <span class="text-[10.5px] font-semibold">Tidak ada foto</span>
                                    </div>
                                @endif

                                @if(!empty($sesi['in_desc']))
                                    <p class="text-[11px] text-slate-600 dark:text-slate-300 break-words"><strong>Ket:</strong> {{ $sesi['in_desc'] }}</p>
                                @endif
                                @if($inAddr)
                                    <p class="text-[11px] text-slate-600 dark:text-slate-300 leading-snug">{{ $inAddr }}</p>
                                @endif
                                @if(!empty($sesi['in_maps_url']))
                                    <a href="{{ $sesi['in_maps_url'] }}" target="_blank" rel="noopener noreferrer"
                                        class="inline-flex items-center gap-1 text-[11px] font-bold text-emerald-700 dark:text-emerald-400 hover:underline">
                                        <span class="material-symbols-outlined text-xs">map</span> Google Maps Masuk
                                    </a>
                                @endif
                            </div>

                            {{-- Kolom Pulang --}}
                            <div class="rounded-xl border border-orange-100 dark:border-slate-700 bg-white dark:bg-slate-900/60 p-3 space-y-2.5">
                                <div class="flex items-center justify-between gap-1 border-b border-orange-100/80 dark:border-slate-700 pb-1.5">
                                    <span class="inline-flex items-center gap-1 font-bold {{ $sesi['is_auto_closed'] ? 'text-rose-600 dark:text-rose-400' : 'text-orange-600 dark:text-orange-400' }}">
                                        <span class="material-symbols-outlined text-base">logout</span> Pulang
                                    </span>
                                    <div class="flex items-center gap-1">
                                        <span class="text-sm font-extrabold {{ $sesi['is_auto_closed'] ? 'text-rose-600 dark:text-rose-400' : ($sesi['is_active'] ? 'text-amber-600 dark:text-amber-400' : 'text-orange-600 dark:text-orange-400') }}">
                                            {{ $sesi['jam_keluar'] }}
                                        </span>
                                        @if(!empty($sesi['is_cross_day']))
                                            <span class="px-1.5 py-0.5 rounded bg-indigo-100 dark:bg-indigo-900/50 text-indigo-800 dark:text-indigo-200 text-[9px] font-extrabold">+1 Hari</span>
                                        @endif
                                    </div>
                                </div>

                                @if($sesi['is_auto_closed'])
                                    <div class="flex flex-col items-center justify-center gap-1 rounded-xl bg-rose-50 dark:bg-rose-950/30 border border-dashed border-rose-300 dark:border-rose-800 text-rose-600 dark:text-rose-300 h-20 px-2 text-center">
                                        <span class="material-symbols-outlined text-lg">warning</span>
                                        <span class="text-[10.5px] font-bold">Auto-Close (Lupa Pulang)</span>
                                    </div>
                                @elseif($sesi['is_active'])
                                    <div class="flex flex-col items-center justify-center gap-1 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-dashed border-amber-300 dark:border-amber-800 text-amber-700 dark:text-amber-300 h-20 px-2 text-center">
                                        <span class="material-symbols-outlined text-lg">schedule</span>
                                        <span class="text-[10.5px] font-bold">Belum Absen Pulang</span>
                                    </div>
                                @elseif(!empty($sesi['out_foto_exists']) && !empty($sesi['out_foto_url']))
                                    <a href="{{ $sesi['out_foto_url'] }}" target="_blank"
                                        class="block relative group cursor-pointer rounded-xl overflow-hidden photo-trigger border border-orange-200/70 dark:border-slate-700"
                                        data-image="{{ $sesi['out_foto_url'] }}"
                                        data-caption="Foto Pulang Sesi {{ $sesi['sesi_ke'] }} - {{ $sesi['jam_keluar'] }}">
                                        <img src="{{ $sesi['out_foto_url'] }}" alt="Foto Pulang Sesi {{ $sesi['sesi_ke'] }}"
                                            class="w-full h-36 object-cover">
                                    </a>
                                @elseif(!empty($sesi['out_foto']))
                                    <div class="flex flex-col items-center justify-center gap-1 rounded-xl bg-slate-100 dark:bg-slate-800 border border-dashed border-slate-300 dark:border-slate-600 text-slate-500 dark:text-slate-400 h-20">
                                        <span class="material-symbols-outlined text-lg">inventory_2</span>
                                        <span class="text-[10.5px] font-semibold">Foto diarsipkan</span>
                                    </div>
                                @else
                                    <div class="flex flex-col items-center justify-center gap-1 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-dashed border-slate-200 dark:border-slate-700 text-slate-400 h-20">
                                        <span class="material-symbols-outlined text-lg">no_photography</span>
                                        <span class="text-[10.5px] font-semibold">Tidak ada foto</span>
                                    </div>
                                @endif

                                @if(!$sesi['is_active'] && !empty($sesi['out_desc']))
                                    <p class="text-[11px] text-slate-600 dark:text-slate-300 break-words"><strong>Ket:</strong> {{ $sesi['out_desc'] }}</p>
                                @elseif($sesi['is_auto_closed'])
                                    <p class="text-[11px] text-rose-600 dark:text-rose-400 italic">Ditutup otomatis oleh sistem (durasi 00:00:00).</p>
                                @elseif($sesi['is_active'])
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 italic">Sesi sedang berlangsung.</p>
                                @endif
                                @if(!$sesi['is_active'] && !$sesi['is_auto_closed'] && $outAddr)
                                    <p class="text-[11px] text-slate-600 dark:text-slate-300 leading-snug">{{ $outAddr }}</p>
                                @endif
                                @if(!$sesi['is_active'] && !$sesi['is_auto_closed'] && !empty($sesi['out_maps_url']))
                                    <a href="{{ $sesi['out_maps_url'] }}" target="_blank" rel="noopener noreferrer"
                                        class="inline-flex items-center gap-1 text-[11px] font-bold text-orange-600 dark:text-orange-400 hover:underline">
                                        <span class="material-symbols-outlined text-xs">map</span> Google Maps Pulang
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="py-6 text-center text-xs text-slate-400">
                Belum ada catatan sesi masuk/pulang pada tanggal ini.
            </div>
        @endif
    </div>
</div>
