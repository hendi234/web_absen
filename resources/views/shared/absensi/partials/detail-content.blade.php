@php
    $tz = $timezone ?? (Auth::user()?->employe?->cabang?->timezone ?? config('app.timezone'));
    $hasShiftDetail = (bool) ($absensi->has_shift ?? (Auth::user()?->employe?->shift !== null));
    $sessionsDetail = is_array($absensi->sessions ?? null) ? $absensi->sessions : [];
    $sessionCountDetail = (int) ($absensi->session_count ?? count($sessionsDetail));
    $isActiveDetail = (bool) $absensi->status;
    $isCrossDayOut = (bool) ($absensi->is_cross_day_out ?? false);
    $keluarDateLabel = $absensi->keluar_date_label ?? null;

    $isAbsenKeluarValid = false;
    $isKeluarAutoClosed = false;
    $jamPulangText = $isActiveDetail ? 'Sedang Bekerja' : 'Belum absen pulang';
    $deskripsiPulang = null;
    $fotoPulang = null;
    $lokasiPulang = null;

    if (!$isActiveDetail && $absensi->absenKeluar) {
        $foto = $absensi->absenKeluar->foto ?? '';
        $desc = $absensi->absenKeluar->desc ?? '';

        if ((bool) ($absensi->absenKeluar->is_auto_closed ?? false) || str_contains($foto, 'auto_closed') || str_contains($desc, 'Belum absen pulang') || str_contains($desc, 'Auto-Close')) {
            $isKeluarAutoClosed = true;
            $jamPulangText = 'Auto-Close (Lupa Pulang)';
        } else {
            $isAbsenKeluarValid = true;
            $outCarbon = \Carbon\Carbon::parse($absensi->absenKeluar->time_attendance)->timezone($tz);
            $jamPulangText = $outCarbon->format('H:i:s');
            if ($isCrossDayOut && $keluarDateLabel) {
                $jamPulangText .= " ({$keluarDateLabel})";
            }
            $deskripsiPulang = $absensi->absenKeluar->desc;
            $fotoPulang = $absensi->absenKeluar->foto;
            $lokasiPulang = [
                'lat'  => $absensi->absenKeluar->latitude,
                'long' => $absensi->absenKeluar->longitude,
                'name' => $absensi->absenKeluar->location_name,
            ];
        }
    }

    $durasiTampil = $isActiveDetail
        ? ($absensi->work_time ? "{$absensi->work_time} (Sesi aktif)" : 'Sedang Bekerja')
        : (($absensi->work_time || $isAbsenKeluarValid) ? ($absensi->durasi_kerja_teks ?? '-') : ($isKeluarAutoClosed ? '00:00:00' : '-'));
@endphp

<div class="space-y-5">
    {{-- Ringkasan Atas --}}
    <div class="flex flex-wrap items-center justify-between gap-3 p-3.5 rounded-xl bg-gradient-to-r from-emerald-50 to-teal-50 dark:from-slate-800 dark:to-slate-800 border border-emerald-100 dark:border-slate-700">
        <div>
            <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Tanggal Shift</p>
            <p class="text-sm font-extrabold text-slate-800 dark:text-slate-100">
                {{ \Carbon\Carbon::parse($absensi->tanggal)->locale('id')->translatedFormat('l, d F Y') }}
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-1.5">
            @if($sessionCountDetail > 1)
                <span class="text-[11px] px-2.5 py-1 rounded-full font-bold bg-sky-100 text-sky-800 dark:bg-sky-900/50 dark:text-sky-300">
                    {{ $sessionCountDetail }} Sesi
                </span>
            @endif
            @if($isCrossDayOut)
                <span class="text-[11px] px-2.5 py-1 rounded-full font-bold bg-indigo-100 text-indigo-800 dark:bg-indigo-900/50 dark:text-indigo-300">
                    Lintas Hari
                </span>
            @endif
            <span class="text-[11px] px-2.5 py-1 rounded-full font-bold inline-flex items-center gap-1 {{ $isActiveDetail ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-300' : ($isKeluarAutoClosed ? 'bg-rose-100 text-rose-700 dark:bg-rose-900/50 dark:text-rose-300' : 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300') }}">
                <span class="w-1.5 h-1.5 rounded-full {{ $isActiveDetail ? 'bg-amber-500' : ($isKeluarAutoClosed ? 'bg-rose-500' : 'bg-emerald-500') }}"></span>
                {{ $isActiveDetail ? 'Sedang Bekerja' : ($isKeluarAutoClosed ? 'Auto-Close' : 'Selesai') }}
            </span>
            @if(($absensi->approval_status ?? null) === 'pending')
                <span class="text-[11px] px-2.5 py-1 rounded-full font-bold bg-amber-50 border border-amber-200 text-amber-800 dark:bg-amber-900/40 dark:border-amber-700 dark:text-amber-300">
                    Menunggu ACC Luar Radius
                </span>
            @elseif(($absensi->approval_status ?? null) === 'rejected')
                <span class="text-[11px] px-2.5 py-1 rounded-full font-bold bg-rose-50 border border-rose-200 text-rose-700 dark:bg-rose-900/40 dark:border-rose-700 dark:text-rose-300">
                    Luar Radius Ditolak
                </span>
            @endif
        </div>
    </div>

    {{-- Grid Absen Masuk & Absen Keluar --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        {{-- Absen Masuk --}}
        <div class="space-y-3 rounded-xl border border-emerald-100 dark:border-slate-700 bg-emerald-50/50 dark:bg-slate-800/70 p-4">
            <div class="flex items-center gap-2 border-b border-emerald-200/70 dark:border-slate-700 pb-2">
                <span class="material-symbols-outlined text-emerald-700 dark:text-emerald-400 text-lg">login</span>
                <h3 class="font-bold text-slate-800 dark:text-slate-100 text-sm">Absen Masuk</h3>
            </div>

            <div>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 flex items-center gap-1">
                    <span class="material-symbols-outlined text-sm">schedule</span> Jam Masuk
                </p>
                <p class="text-xl font-extrabold text-emerald-700 dark:text-emerald-400 mt-0.5">
                    {{ $absensi->absenMasuk ? \Carbon\Carbon::parse($absensi->absenMasuk->time_attendance)->timezone($tz)->format('H:i:s') : '-' }}
                </p>

                @if($absensi->absenMasuk && $hasShiftDetail)
                    <div class="mt-2">
                        @if($absensi->status_terlambat_boolean)
                            <span class="inline-flex items-center gap-1 px-2 py-1 bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300 text-[11px] font-bold rounded-lg">
                                <span class="material-symbols-outlined text-sm shrink-0">error</span>
                                {{ $absensi->status_terlambat_teks }}
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 px-2 py-1 bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300 text-[11px] font-bold rounded-lg">
                                <span class="material-symbols-outlined text-sm shrink-0">check_circle</span>
                                Tepat Waktu
                            </span>
                        @endif
                    </div>
                @endif
            </div>

            @if($absensi->absenMasuk && $absensi->absenMasuk->desc)
                <div class="pt-2 border-t border-emerald-200/50 dark:border-slate-700">
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 font-semibold">Keterangan</p>
                    <p class="text-xs text-slate-700 dark:text-slate-200 mt-0.5 whitespace-pre-wrap break-words">{{ $absensi->absenMasuk->desc }}</p>
                </div>
            @endif

            @if($absensi->absenMasuk && $absensi->absenMasuk->foto)
                <div>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mb-1.5 font-semibold">Foto Masuk</p>
                    @if(\Illuminate\Support\Facades\Storage::disk('public')->exists($absensi->absenMasuk->foto))
                        <a href="{{ asset('storage/' . $absensi->absenMasuk->foto) }}" target="_blank"
                            class="block relative group cursor-pointer rounded-xl overflow-hidden photo-trigger shadow-sm border border-emerald-200/70 dark:border-slate-700"
                            data-image="{{ asset('storage/' . $absensi->absenMasuk->foto) }}"
                            data-caption="Foto Absen Masuk - {{ \Carbon\Carbon::parse($absensi->absenMasuk->time_attendance)->timezone($tz)->format('H:i:s') }}">
                            <img src="{{ asset('storage/' . $absensi->absenMasuk->foto) }}" alt="Foto Absen Masuk"
                                class="w-full h-40 object-cover">
                        </a>
                    @else
                        <div class="flex flex-col items-center justify-center gap-1 rounded-xl bg-slate-100 dark:bg-slate-700/60 border border-slate-200 dark:border-slate-600 text-slate-500 dark:text-slate-300 h-24">
                            <span class="material-symbols-outlined text-slate-400 text-xl">inventory_2</span>
                            <span class="text-[11px] font-semibold">Foto diarsipkan</span>
                        </div>
                    @endif
                </div>
            @endif

            @if($absensi->absenMasuk && $absensi->absenMasuk->latitude && $absensi->absenMasuk->longitude)
                <div class="space-y-1.5">
                    @if($absensi->absenMasuk->location_name)
                        <p class="text-xs font-medium text-slate-700 dark:text-slate-200 bg-white/80 dark:bg-slate-900/50 p-2 rounded-lg border border-emerald-100 dark:border-slate-700">
                            {{ $absensi->absenMasuk->location_name }}
                        </p>
                    @endif
                    <a href="https://www.google.com/maps?q={{ $absensi->absenMasuk->latitude }},{{ $absensi->absenMasuk->longitude }}"
                        target="_blank"
                        class="flex items-center justify-between px-3 py-2 bg-white dark:bg-slate-900/70 rounded-lg border border-emerald-200/80 dark:border-slate-700 text-xs font-bold text-emerald-700 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-slate-800 transition-colors">
                        <span class="inline-flex items-center gap-1.5"><span class="material-symbols-outlined text-sm">map</span> Lihat di Google Maps</span>
                        <span class="material-symbols-outlined text-sm">open_in_new</span>
                    </a>
                </div>
            @endif
        </div>

        {{-- Absen Keluar --}}
        <div class="space-y-3 rounded-xl border border-orange-100 dark:border-slate-700 bg-orange-50/50 dark:bg-slate-800/70 p-4">
            <div class="flex items-center gap-2 border-b border-orange-200/70 dark:border-slate-700 pb-2">
                <span class="material-symbols-outlined text-orange-600 dark:text-orange-400 text-lg">logout</span>
                <h3 class="font-bold text-slate-800 dark:text-slate-100 text-sm">Absen Keluar</h3>
            </div>

            <div>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 flex items-center gap-1">
                    <span class="material-symbols-outlined text-sm">schedule</span> Jam Keluar
                </p>
                <p class="text-xl font-extrabold mt-0.5 {{ $isAbsenKeluarValid ? 'text-orange-600 dark:text-orange-400' : ($isActiveDetail ? 'text-amber-600 dark:text-amber-400' : ($isKeluarAutoClosed ? 'text-rose-600 dark:text-rose-400' : 'text-slate-400')) }}">
                    {{ $jamPulangText }}
                </p>

                @if($isAbsenKeluarValid && $hasShiftDetail && $absensi->status_pulang_cepat_boolean)
                    <div class="mt-2">
                        <span class="inline-flex items-center gap-1 px-2 py-1 bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 text-[11px] font-bold rounded-lg">
                            <span class="material-symbols-outlined text-sm shrink-0">warning</span>
                            {{ $absensi->status_pulang_cepat_teks }}
                        </span>
                    </div>
                @endif
            </div>

            @if($isAbsenKeluarValid && $deskripsiPulang)
                <div class="pt-2 border-t border-orange-200/50 dark:border-slate-700">
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 font-semibold">Keterangan</p>
                    <p class="text-xs text-slate-700 dark:text-slate-200 mt-0.5 whitespace-pre-wrap break-words">{{ $deskripsiPulang }}</p>
                </div>
            @elseif($isActiveDetail)
                <p class="text-xs text-slate-500 dark:text-slate-400 italic">Sesi sedang berlangsung — belum melakukan absen pulang.</p>
            @elseif($isKeluarAutoClosed)
                <p class="text-xs text-rose-600 dark:text-rose-400 italic">Ditutup otomatis oleh sistem karena lupa absen pulang.</p>
            @endif

            @if($isAbsenKeluarValid && $fotoPulang)
                <div>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mb-1.5 font-semibold">Foto Keluar</p>
                    @if(\Illuminate\Support\Facades\Storage::disk('public')->exists($fotoPulang))
                        <a href="{{ asset('storage/' . $fotoPulang) }}" target="_blank"
                            class="block relative group cursor-pointer rounded-xl overflow-hidden photo-trigger shadow-sm border border-orange-200/70 dark:border-slate-700"
                            data-image="{{ asset('storage/' . $fotoPulang) }}"
                            data-caption="Foto Absen Keluar - {{ $jamPulangText }}">
                            <img src="{{ asset('storage/' . $fotoPulang) }}" alt="Foto Absen Keluar"
                                class="w-full h-40 object-cover">
                        </a>
                    @else
                        <div class="flex flex-col items-center justify-center gap-1 rounded-xl bg-slate-100 dark:bg-slate-700/60 border border-slate-200 dark:border-slate-600 text-slate-500 dark:text-slate-300 h-24">
                            <span class="material-symbols-outlined text-slate-400 text-xl">inventory_2</span>
                            <span class="text-[11px] font-semibold">Foto diarsipkan</span>
                        </div>
                    @endif
                </div>
            @endif

            @if($isAbsenKeluarValid && $lokasiPulang && $lokasiPulang['lat'] && $lokasiPulang['long'])
                <div class="space-y-1.5">
                    @if($lokasiPulang['name'])
                        <p class="text-xs font-medium text-slate-700 dark:text-slate-200 bg-white/80 dark:bg-slate-900/50 p-2 rounded-lg border border-orange-100 dark:border-slate-700">
                            {{ $lokasiPulang['name'] }}
                        </p>
                    @endif
                    <a href="https://www.google.com/maps?q={{ $lokasiPulang['lat'] }},{{ $lokasiPulang['long'] }}"
                        target="_blank"
                        class="flex items-center justify-between px-3 py-2 bg-white dark:bg-slate-900/70 rounded-lg border border-orange-200/80 dark:border-slate-700 text-xs font-bold text-orange-600 dark:text-orange-400 hover:bg-orange-50 dark:hover:bg-slate-800 transition-colors">
                        <span class="inline-flex items-center gap-1.5"><span class="material-symbols-outlined text-sm">map</span> Lihat di Google Maps</span>
                        <span class="material-symbols-outlined text-sm">open_in_new</span>
                    </a>
                </div>
            @endif
        </div>
    </div>

    {{-- Durasi Kerja --}}
    <div class="flex items-center justify-between p-3.5 rounded-xl bg-emerald-50/70 dark:bg-slate-800 border border-emerald-100 dark:border-slate-700">
        <div class="flex items-center gap-2.5">
            <div class="w-9 h-9 rounded-full bg-emerald-100 dark:bg-emerald-900/40 flex items-center justify-center">
                <span class="material-symbols-outlined text-emerald-700 dark:text-emerald-400 text-lg">timer</span>
            </div>
            <div>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 font-semibold">Akumulasi Durasi Kerja</p>
                <p class="text-base font-extrabold text-emerald-700 dark:text-emerald-400">{{ $durasiTampil }}</p>
            </div>
        </div>
    </div>

    {{-- Rincian Sesi Absensi --}}
    @if($sessionCountDetail > 0)
        <div class="pt-4 border-t border-slate-200 dark:border-slate-700">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-sm font-extrabold text-slate-800 dark:text-slate-100 flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-emerald-700 dark:text-emerald-400 text-lg">view_timeline</span>
                    Rincian Sesi Absensi
                </h3>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-sky-100 text-sky-800 dark:bg-sky-900/50 dark:text-sky-300 text-[11px] font-extrabold">
                    {{ $sessionCountDetail }} Sesi
                </span>
            </div>
            <div class="space-y-2.5">
                @foreach($sessionsDetail as $sesi)
                    <div class="rounded-xl border {{ $sesi['is_auto_closed'] ? 'border-rose-200 bg-rose-50/40 dark:border-rose-900/60 dark:bg-rose-950/20' : ($sesi['is_active'] ? 'border-amber-200 bg-amber-50/40 dark:border-amber-900/60 dark:bg-amber-950/20' : 'border-slate-200 bg-slate-50/60 dark:border-slate-700 dark:bg-slate-800/70') }} p-3.5 text-xs space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="px-2 py-0.5 rounded-md bg-emerald-700 text-white font-bold text-[10px]">Sesi {{ $sesi['sesi_ke'] }}</span>
                                <span class="font-bold text-slate-800 dark:text-slate-100">Masuk {{ $sesi['jam_masuk'] }} – Pulang {{ $sesi['jam_keluar'] }}</span>
                                @if(!empty($sesi['is_cross_day']))
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-800 dark:bg-indigo-900/50 dark:text-indigo-300 font-bold text-[10px]">Lintas Hari</span>
                                @endif
                                @if($sesi['is_auto_closed'])
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 dark:bg-rose-900/50 dark:text-rose-300 font-bold text-[10px]">Auto-Close (Lupa Pulang)</span>
                                @elseif($sesi['is_active'])
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-300 font-bold text-[10px]">Sedang Bekerja</span>
                                @endif
                            </div>
                            <div class="flex items-center gap-1.5">
                                @if($sesi['is_out_of_radius'])
                                    <span class="px-2 py-0.5 rounded-full bg-rose-50 border border-rose-200 text-rose-700 dark:bg-rose-900/40 dark:border-rose-800 dark:text-rose-300 font-bold text-[10px]">Luar Radius</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full bg-teal-50 border border-teal-200 text-teal-700 dark:bg-teal-900/40 dark:border-teal-800 dark:text-teal-300 font-bold text-[10px]">Dalam Radius</span>
                                @endif
                                <span class="font-extrabold text-emerald-700 dark:text-emerald-400">{{ $sesi['duration_formatted'] }}</span>
                            </div>
                        </div>
                        @if($sesi['in_desc'] || $sesi['out_desc'])
                            <div class="text-[11px] text-slate-600 dark:text-slate-300 space-y-0.5">
                                @if($sesi['in_desc'])<p><strong>Ket. Masuk:</strong> {{ $sesi['in_desc'] }}</p>@endif
                                @if($sesi['out_desc'])<p><strong>Ket. Pulang:</strong> {{ $sesi['out_desc'] }}</p>@endif
                            </div>
                        @endif
                        <div class="flex flex-wrap items-center gap-3 text-[11px]">
                            @if($sesi['in_foto_exists'] && $sesi['in_foto'])
                                <a href="{{ asset('storage/' . $sesi['in_foto']) }}" target="_blank" class="text-slate-700 dark:text-slate-200 font-bold hover:underline inline-flex items-center gap-0.5">
                                    <span class="material-symbols-outlined text-xs">photo_camera</span> Foto Masuk
                                </a>
                            @endif
                            @if($sesi['out_foto_exists'] && $sesi['out_foto'])
                                <a href="{{ asset('storage/' . $sesi['out_foto']) }}" target="_blank" class="text-slate-700 dark:text-slate-200 font-bold hover:underline inline-flex items-center gap-0.5">
                                    <span class="material-symbols-outlined text-xs">photo_camera</span> Foto Pulang
                                </a>
                            @endif
                            @if($sesi['in_maps_url'])
                                <a href="{{ $sesi['in_maps_url'] }}" target="_blank" class="text-emerald-700 dark:text-emerald-400 font-bold hover:underline inline-flex items-center gap-0.5">
                                    <span class="material-symbols-outlined text-xs">map</span> Maps Masuk
                                </a>
                            @endif
                            @if($sesi['out_maps_url'])
                                <a href="{{ $sesi['out_maps_url'] }}" target="_blank" class="text-teal-700 dark:text-teal-400 font-bold hover:underline inline-flex items-center gap-0.5">
                                    <span class="material-symbols-outlined text-xs">map</span> Maps Pulang
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
