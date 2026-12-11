@extends('layouts.app')

@section('title', 'Detail Absensi')

@php
$timezone = Auth::user()->employe?->cabang?->timezone ?? config('app.timezone');
@endphp

@section('content')
<div class="max-w-4xl mx-auto px-3 sm:px-4 py-4 sm:py-6">

    {{-- Tombol Kembali dengan Animasi --}}
    <div class="animate-item transform -translate-x-8 opacity-0 transition-all duration-500 ease-out mb-4 sm:mb-6">
        <a href="{{ route('shared.absensi.history') }}"
            class="group inline-flex items-center gap-2 text-slate-600 hover:text-green-700 transition-all duration-300 hover:gap-3">
            <span
                class="material-symbols-outlined text-base group-hover:-translate-x-1 transition-transform">arrow_back</span>
            <span class="text-sm">Kembali ke Riwayat</span>
        </a>
    </div>

    {{-- Card Utama dengan Animasi Pop --}}
    <div class="animate-item transform translate-y-8 opacity-0 transition-all duration-500 ease-out"
        style="transition-delay: 0.1s">
        <div
            class="bg-white/80 backdrop-blur-xl rounded-2xl shadow-lg border border-white/50 overflow-hidden hover:shadow-xl transition-all duration-300">

            {{-- Header dengan Gradient dan Animasi --}}
            <div
                class="bg-gradient-to-r from-green-700 to-emerald-600 px-4 sm:px-6 py-4 sm:py-5 relative overflow-hidden group">
                <div
                    class="absolute inset-0 bg-white/10 transform -skew-x-12 translate-x-full group-hover:translate-x-0 transition-transform duration-700">
                </div>
                <div class="relative z-10">
                    <div class="flex items-center justify-between">
                        <div>
                            <h1 class="text-white font-bold text-lg sm:text-xl flex items-center gap-2">
                                <span
                                    class="material-symbols-outlined text-base sm:text-xl animate-pulse">event_note</span>
                                Detail Absensi
                            </h1>
                            <p class="text-white/80 text-xs sm:text-sm mt-1 animate-fade-in">
                                {{ \Carbon\Carbon::parse($absensi->tanggal)->translatedFormat('l, d F Y') }}
                            </p>
                        </div>
                        <div
                            class="bg-white/20 rounded-full px-3 py-1 hover:scale-105 transition-transform duration-300">
                            <span class="text-white text-xs font-medium flex items-center gap-1">
                                <span
                                    class="w-2 h-2 rounded-full {{ $absensi->status ? 'bg-yellow-400 animate-pulse' : 'bg-green-400' }}"></span>
                                {{ $absensi->status ? 'Sedang Bekerja' : 'Selesai' }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Content --}}
            <div class="p-4 sm:p-6">

                {{-- LOGIKA DETEKSI ABSEN KELUAR VALID --}}
                @php
                $isAbsenKeluarValid = false;
                $jamPulangText = 'Belum absen pulang';
                $deskripsiPulang = null;
                $fotoPulang = null;
                $lokasiPulang = null;

                if ($absensi->absenKeluar) {
                $foto = $absensi->absenKeluar->foto ?? '';
                $desc = $absensi->absenKeluar->desc ?? '';

                // Cek apakah ini data dummy dari auto-close sistem
                if (str_contains($foto, 'auto_closed') || str_contains($desc, 'Belum absen pulang')) {
                $isAbsenKeluarValid = false;
                } else {
                $isAbsenKeluarValid = true;
                $jamPulangText =
                \Carbon\Carbon::parse($absensi->absenKeluar->time_attendance)->timezone($timezone)->format('H:i:s');
                $deskripsiPulang = $absensi->absenKeluar->desc;
                $fotoPulang = $absensi->absenKeluar->foto;
                $lokasiPulang = [
                'lat' => $absensi->absenKeluar->latitude,
                'long' => $absensi->absenKeluar->longitude,
                'name' => $absensi->absenKeluar->location_name
                ];
                }
                }
                @endphp

                {{-- TAMPILAN DESKTOP (Grid 2 kolom) --}}
                <div class="hidden md:grid md:grid-cols-2 gap-6">

                    {{-- KOLOM KIRI - Absen Masuk --}}
                    <div class="space-y-4">
                        <div class="flex items-center gap-2 border-b border-slate-200 pb-2 group">
                            <span
                                class="material-symbols-outlined text-green-700 text-lg group-hover:scale-110 transition-transform">login</span>
                            <h3 class="font-semibold text-slate-700">Absen Masuk</h3>
                        </div>

                        {{-- Jam Masuk --}}
                        <div
                            class="bg-gradient-to-br from-green-50 to-green-100 rounded-xl p-4 hover:shadow-md transition-all duration-300 hover:scale-[1.02]">
                            <p class="text-xs text-slate-500 mb-1 flex items-center gap-1">
                                <span class="material-symbols-outlined text-sm">schedule</span>
                                Jam Masuk
                            </p>
                            <p class="text-xl font-bold text-green-700">
                                {{ $absensi->absenMasuk ?
                                \Carbon\Carbon::parse($absensi->absenMasuk->time_attendance)->timezone($timezone)->format('H:i:s')
                                : '-' }}
                            </p>

                            @if($absensi->absenMasuk)
                            <div class="mt-2">
                                @if($absensi->status_terlambat_boolean)
                                <span
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1.5 bg-red-100 text-red-700 text-xs font-bold rounded-lg leading-tight">
                                    <span class="material-symbols-outlined text-[16px] shrink-0">error</span>
                                    {{ $absensi->status_terlambat_teks }}
                                </span>
                                @else
                                <span
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1.5 bg-green-100 text-green-700 text-xs font-bold rounded-lg">
                                    <span class="material-symbols-outlined text-[16px] shrink-0">check_circle</span>
                                    Tepat Waktu
                                </span>
                                @endif
                            </div>
                            @endif

                            @if($absensi->absenMasuk && $absensi->absenMasuk->desc)
                            <div class="mt-2 pt-2 border-t border-green-200/50">
                                <p class="text-xs text-slate-500 flex items-center gap-1">
                                    <span class="material-symbols-outlined text-sm">description</span>
                                    Keterangan
                                </p>
                                <div class="text-sm text-slate-600 mt-1 whitespace-pre-wrap break-words">
                                    {{ $absensi->absenMasuk->desc }}
                                </div>
                            </div>
                            @endif
                        </div>

                        {{-- Foto Masuk --}}
                        @if($absensi->absenMasuk && $absensi->absenMasuk->foto)
                        <div class="animate-on-scroll">
                            <p class="text-xs text-slate-500 mb-2 flex items-center gap-1">
                                <span class="material-symbols-outlined text-sm">photo_camera</span>
                                Foto Saat Absen Masuk
                            </p>
                            <div class="relative group cursor-pointer rounded-xl overflow-hidden photo-trigger shadow-md hover:shadow-xl transition-all duration-300"
                                data-image="{{ asset('storage/' . $absensi->absenMasuk->foto) }}"
                                data-caption="Foto Absen Masuk - {{ $absensi->absenMasuk && $absensi->absenMasuk->time_attendance ? \Carbon\Carbon::parse($absensi->absenMasuk->time_attendance)->timezone($timezone)->format('H:i:s') : '' }}">
                                <img src="{{ asset('storage/' . $absensi->absenMasuk->foto) }}" alt="Foto Absen Masuk"
                                    class="w-full h-48 object-cover transition-transform duration-500 group-hover:scale-105"
                                    onerror="this.src='https://ui-avatars.com/api/?name=Foto+Tidak+Ada&background=ef4444&color=fff'">
                            </div>
                        </div>
                        @endif

                        {{-- Lokasi Masuk --}}
                        @if($absensi->absenMasuk && $absensi->absenMasuk->latitude && $absensi->absenMasuk->longitude)
                        <div>
                            <p class="text-xs text-slate-500 mb-2 flex items-center gap-1">
                                <span class="material-symbols-outlined text-sm">location_on</span>
                                Lokasi Absen Masuk
                            </p>

                            @if($absensi->absenMasuk->location_name)
                            <p
                                class="text-sm font-semibold text-slate-700 mb-2 bg-slate-50 p-2.5 rounded-lg border border-slate-100">
                                {{ $absensi->absenMasuk->location_name }}</p>
                            @endif

                            <a href="https://www.google.com/maps?q={{ $absensi->absenMasuk->latitude }},{{ $absensi->absenMasuk->longitude }}"
                                target="_blank"
                                class="group flex items-center justify-between p-3 bg-gradient-to-br from-green-50 to-green-100 rounded-xl hover:from-green-100 hover:to-green-200 transition-all duration-300 hover:shadow-md">
                                <div class="flex items-center gap-2">
                                    <span
                                        class="material-symbols-outlined text-green-700 group-hover:animate-bounce">map</span>
                                    <span class="text-sm text-slate-600 group-hover:text-green-700">Lihat di Google
                                        Maps</span>
                                </div>
                                <span
                                    class="material-symbols-outlined text-sm text-slate-400 group-hover:text-green-700 group-hover:translate-x-1 transition-transform">open_in_new</span>
                            </a>
                        </div>
                        @endif
                    </div>

                    {{-- KOLOM KANAN - Absen Keluar --}}
                    <div class="space-y-4">
                        <div class="flex items-center gap-2 border-b border-slate-200 pb-2 group">
                            <span
                                class="material-symbols-outlined text-orange-600 text-lg group-hover:scale-110 transition-transform">logout</span>
                            <h3 class="font-semibold text-slate-700">Absen Keluar</h3>
                        </div>

                        {{-- Jam Keluar --}}
                        <div
                            class="bg-gradient-to-br from-orange-50 to-orange-100 rounded-xl p-4 hover:shadow-md transition-all duration-300 hover:scale-[1.02]">
                            <p class="text-xs text-slate-500 mb-1 flex items-center gap-1">
                                <span class="material-symbols-outlined text-sm">schedule</span>
                                Jam Keluar
                            </p>
                            <p
                                class="text-xl font-bold {{ $isAbsenKeluarValid ? 'text-orange-600' : 'text-slate-400' }}">
                                {{ $jamPulangText }}
                            </p>

                            @if($isAbsenKeluarValid && $absensi->status_pulang_cepat_boolean)
                            <div class="mt-2">
                                <span
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1.5 bg-yellow-100 text-yellow-700 text-xs font-bold rounded-lg leading-tight">
                                    <span class="material-symbols-outlined text-[16px] shrink-0">warning</span>
                                    {{ $absensi->status_pulang_cepat_teks }}
                                </span>
                            </div>
                            @endif

                            @if($isAbsenKeluarValid && $deskripsiPulang)
                            <div class="mt-2 pt-2 border-t border-orange-200/50">
                                <p class="text-xs text-slate-500 flex items-center gap-1">
                                    <span class="material-symbols-outlined text-sm">description</span>
                                    Keterangan
                                </p>
                                <div class="text-sm text-slate-600 mt-1 whitespace-pre-wrap break-words">
                                    {{ $deskripsiPulang }}
                                </div>
                            </div>
                            @endif
                        </div>

                        {{-- Foto Keluar - HANYA TAMPIL JIKA VALID --}}
                        @if($isAbsenKeluarValid && $fotoPulang)
                        <div>
                            <p class="text-xs text-slate-500 mb-2 flex items-center gap-1">
                                <span class="material-symbols-outlined text-sm">photo_camera</span>
                                Foto Saat Absen Keluar
                            </p>
                            <div class="relative group cursor-pointer rounded-xl overflow-hidden photo-trigger shadow-md hover:shadow-xl transition-all duration-300"
                                data-image="{{ asset('storage/' . $fotoPulang) }}"
                                data-caption="Foto Absen Keluar - {{ $jamPulangText }}">
                                <img src="{{ asset('storage/' . $fotoPulang) }}" alt="Foto Absen Keluar"
                                    class="w-full h-48 object-cover transition-transform duration-500 group-hover:scale-105"
                                    onerror="this.src='https://ui-avatars.com/api/?name=Foto+Tidak+Ada&background=ef4444&color=fff'">
                            </div>
                        </div>
                        @endif

                        {{-- Lokasi Keluar - HANYA TAMPIL JIKA VALID --}}
                        @if($isAbsenKeluarValid && $lokasiPulang)
                        <div>
                            <p class="text-xs text-slate-500 mb-2 flex items-center gap-1">
                                <span class="material-symbols-outlined text-sm">location_on</span>
                                Lokasi Absen Keluar
                            </p>

                            @if($lokasiPulang['name'])
                            <p
                                class="text-sm font-semibold text-slate-700 mb-2 bg-slate-50 p-2.5 rounded-lg border border-slate-100">
                                {{ $lokasiPulang['name'] }}</p>
                            @endif

                            <a href="https://www.google.com/maps?q={{ $lokasiPulang['lat'] }},{{ $lokasiPulang['long'] }}"
                                target="_blank"
                                class="group flex items-center justify-between p-3 bg-gradient-to-br from-orange-50 to-orange-100 rounded-xl hover:from-orange-100 hover:to-orange-200 transition-all duration-300 hover:shadow-md">
                                <div class="flex items-center gap-2">
                                    <span
                                        class="material-symbols-outlined text-orange-600 group-hover:animate-bounce">map</span>
                                    <span class="text-sm text-slate-600 group-hover:text-orange-600">Lihat di Google
                                        Maps</span>
                                </div>
                                <span
                                    class="material-symbols-outlined text-sm text-slate-400 group-hover:text-orange-600 group-hover:translate-x-1 transition-transform">open_in_new</span>
                            </a>
                        </div>
                        @endif
                    </div>
                </div>

                {{-- TAMPILAN MOBILE (Stacked/Card) --}}
                <div class="md:hidden space-y-4">

                    {{-- Absen Masuk --}}
                    <div
                        class="bg-gradient-to-br from-green-50 to-green-100 rounded-xl p-4 transform transition-all duration-300 hover:scale-[1.02]">
                        <div class="flex items-center gap-2 mb-3">
                            <span class="material-symbols-outlined text-green-700 animate-pulse">login</span>
                            <h3 class="font-semibold text-slate-700">Absen Masuk</h3>
                        </div>

                        <div class="space-y-3">
                            <div>
                                <p class="text-xs text-slate-500">Jam Masuk</p>
                                <p class="text-lg font-bold text-green-700">
                                    {{ $absensi->absenMasuk ?
                                    \Carbon\Carbon::parse($absensi->absenMasuk->time_attendance)->timezone($timezone)->format('H:i:s')
                                    : '-' }}
                                </p>

                                @if($absensi->absenMasuk)
                                <div class="mt-1">
                                    @if($absensi->status_terlambat_boolean)
                                    <span
                                        class="inline-flex items-center gap-1 px-2 py-1 bg-red-100 text-red-700 text-[10px] font-bold rounded leading-tight">
                                        <span class="material-symbols-outlined text-[12px] shrink-0">error</span>
                                        {{ $absensi->status_terlambat_teks }}
                                    </span>
                                    @else
                                    <span
                                        class="inline-flex items-center gap-1 px-2 py-1 bg-green-100 text-green-700 text-[10px] font-bold rounded">
                                        <span class="material-symbols-outlined text-[12px] shrink-0">check_circle</span>
                                        Tepat Waktu
                                    </span>
                                    @endif
                                </div>
                                @endif
                            </div>

                            @if($absensi->absenMasuk && $absensi->absenMasuk->desc)
                            <div class="bg-white/50 rounded-lg p-3">
                                <p class="text-xs text-slate-500 flex items-center gap-1 mb-1">
                                    <span class="material-symbols-outlined text-sm">description</span>
                                    Keterangan
                                </p>
                                <div
                                    class="text-sm text-slate-700 whitespace-pre-wrap break-words max-h-32 overflow-y-auto">
                                    {{ $absensi->absenMasuk->desc }}
                                </div>
                            </div>
                            @endif

                            @if($absensi->absenMasuk && $absensi->absenMasuk->foto)
                            <div>
                                <p class="text-xs text-slate-500 mb-2 flex items-center gap-1">
                                    <span class="material-symbols-outlined text-sm">photo_camera</span>
                                    Foto
                                </p>
                                <div class="relative group cursor-pointer rounded-xl overflow-hidden photo-trigger shadow-md"
                                    data-image="{{ asset('storage/' . $absensi->absenMasuk->foto) }}"
                                    data-caption="Foto Absen Masuk">
                                    <img src="{{ asset('storage/' . $absensi->absenMasuk->foto) }}"
                                        alt="Foto Absen Masuk"
                                        class="w-full h-40 object-cover transition-transform duration-500 group-hover:scale-105"
                                        onerror="this.src='https://ui-avatars.com/api/?name=Foto+Tidak+Ada&background=ef4444&color=fff'">
                                </div>
                            </div>
                            @endif

                            @if($absensi->absenMasuk && $absensi->absenMasuk->latitude &&
                            $absensi->absenMasuk->longitude)

                            @if($absensi->absenMasuk->location_name)
                            <div class="bg-white/50 rounded-lg p-3 mb-2">
                                <p class="text-xs text-slate-500 flex items-center gap-1 mb-1">
                                    <span class="material-symbols-outlined text-sm">location_on</span>
                                    Lokasi
                                </p>
                                <p class="text-sm font-semibold text-slate-700">{{ $absensi->absenMasuk->location_name
                                    }}</p>
                            </div>
                            @endif

                            <a href="https://www.google.com/maps?q={{ $absensi->absenMasuk->latitude }},{{ $absensi->absenMasuk->longitude }}"
                                target="_blank"
                                class="flex items-center justify-between p-3 bg-white rounded-xl hover:bg-green-100 transition-all duration-300 group">
                                <span class="text-sm text-slate-600 group-hover:text-green-700">📍 Lihat Lokasi</span>
                                <span
                                    class="material-symbols-outlined text-sm text-slate-400 group-hover:translate-x-1 transition-transform">open_in_new</span>
                            </a>
                            @endif
                        </div>
                    </div>

                    {{-- Absen Keluar --}}
                    <div
                        class="bg-gradient-to-br from-orange-50 to-orange-100 rounded-xl p-4 transform transition-all duration-300 hover:scale-[1.02]">
                        <div class="flex items-center gap-2 mb-3">
                            <span class="material-symbols-outlined text-orange-600 animate-pulse">logout</span>
                            <h3 class="font-semibold text-slate-700">Absen Keluar</h3>
                        </div>

                        <div class="space-y-3">
                            <div>
                                <p class="text-xs text-slate-500">Jam Keluar</p>
                                <p
                                    class="text-lg font-bold {{ $isAbsenKeluarValid ? 'text-orange-600' : 'text-slate-400' }}">
                                    {{ $jamPulangText }}
                                </p>

                                @if($isAbsenKeluarValid && $absensi->status_pulang_cepat_boolean)
                                <div class="mt-1">
                                    <span
                                        class="inline-flex items-center gap-1 px-2 py-1 bg-yellow-100 text-yellow-700 text-[10px] font-bold rounded leading-tight">
                                        <span class="material-symbols-outlined text-[12px] shrink-0">warning</span>
                                        {{ $absensi->status_pulang_cepat_teks }}
                                    </span>
                                </div>
                                @endif
                            </div>

                            @if($isAbsenKeluarValid && $deskripsiPulang)
                            <div class="bg-white/50 rounded-lg p-3">
                                <p class="text-xs text-slate-500 flex items-center gap-1 mb-1">
                                    <span class="material-symbols-outlined text-sm">description</span>
                                    Keterangan
                                </p>
                                <div
                                    class="text-sm text-slate-700 whitespace-pre-wrap break-words max-h-32 overflow-y-auto">
                                    {{ $deskripsiPulang }}
                                </div>
                            </div>
                            @endif

                            @if($isAbsenKeluarValid && $fotoPulang)
                            <div>
                                <p class="text-xs text-slate-500 mb-2 flex items-center gap-1">
                                    <span class="material-symbols-outlined text-sm">photo_camera</span>
                                    Foto
                                </p>
                                <div class="relative group cursor-pointer rounded-xl overflow-hidden photo-trigger shadow-md"
                                    data-image="{{ asset('storage/' . $fotoPulang) }}" data-caption="Foto Absen Keluar">
                                    <img src="{{ asset('storage/' . $fotoPulang) }}" alt="Foto Absen Keluar"
                                        class="w-full h-40 object-cover transition-transform duration-500 group-hover:scale-105"
                                        onerror="this.src='https://ui-avatars.com/api/?name=Foto+Tidak+Ada&background=ef4444&color=fff'">
                                </div>
                            </div>
                            @endif

                            @if($isAbsenKeluarValid && $lokasiPulang)

                            @if($lokasiPulang['name'])
                            <div class="bg-white/50 rounded-lg p-3 mb-2">
                                <p class="text-xs text-slate-500 flex items-center gap-1 mb-1">
                                    <span class="material-symbols-outlined text-sm">location_on</span>
                                    Lokasi
                                </p>
                                <p class="text-sm font-semibold text-slate-700">{{ $lokasiPulang['name'] }}</p>
                            </div>
                            @endif

                            <a href="https://www.google.com/maps?q={{ $lokasiPulang['lat'] }},{{ $lokasiPulang['long'] }}"
                                target="_blank"
                                class="flex items-center justify-between p-3 bg-white rounded-xl hover:bg-orange-100 transition-all duration-300 group">
                                <span class="text-sm text-slate-600 group-hover:text-orange-600">📍 Lihat Lokasi</span>
                                <span
                                    class="material-symbols-outlined text-sm text-slate-400 group-hover:translate-x-1 transition-transform">open_in_new</span>
                            </a>
                            @endif
                        </div>
                    </div>

                    {{-- Durasi Kerja --}}
                    <div
                        class="bg-gradient-to-br from-green-50 to-green-100 rounded-xl p-4 transform transition-all duration-300 hover:scale-[1.02]">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="material-symbols-outlined text-green-700 animate-spin-slow">timer</span>
                                <span class="font-semibold text-slate-700">Durasi Kerja</span>
                            </div>
                            <span class="text-lg font-bold text-green-700">
                                {{ $isAbsenKeluarValid ? ($absensi->durasi_kerja_teks ?? '-') : '-' }}
                            </span>
                        </div>
                    </div>
                </div>

                {{-- Durasi Kerja (Desktop) --}}
                <div class="hidden md:block mt-6 pt-6 border-t border-slate-200">
                    <div
                        class="group flex items-center justify-between p-4 bg-gradient-to-r from-green-50 to-emerald-50 rounded-xl hover:shadow-md transition-all duration-300 hover:scale-[1.01]">
                        <div class="flex items-center gap-3">
                            <div
                                class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center group-hover:scale-110 transition-transform duration-300">
                                <span
                                    class="material-symbols-outlined text-green-700 text-xl animate-pulse">timer</span>
                            </div>
                            <div>
                                <p class="text-xs text-slate-500">Durasi Kerja</p>
                                <p class="text-lg font-bold text-green-700">
                                    {{ $isAbsenKeluarValid ? ($absensi->durasi_kerja_teks ?? '-') : '-' }}
                                </p>
                            </div>
                        </div>
                        <div>
                            <p class="text-xs text-slate-500">Status</p>
                            <span
                                class="text-xs px-3 py-1.5 rounded-full font-medium flex items-center gap-1 {{ $absensi->status ? 'bg-yellow-100 text-yellow-700' : 'bg-green-100 text-green-700' }}">
                                <span
                                    class="w-1.5 h-1.5 rounded-full {{ $absensi->status ? 'bg-yellow-500 animate-pulse' : 'bg-green-500' }}"></span>
                                {{ $absensi->status ? 'Sedang Bekerja' : 'Selesai' }}
                            </span>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

{{-- Modal untuk melihat foto fullscreen dengan animasi --}}
<div id="photoModal" class="fixed inset-0 z-50 hidden bg-black/95 backdrop-blur-md transition-all duration-300">
    <div class="flex flex-col items-center justify-center min-h-screen p-4">
        <div class="relative w-full max-w-4xl">
            <button onclick="closePhotoModal()"
                class="absolute -top-12 right-0 text-white/80 hover:text-white transition-all duration-300 hover:scale-110 hover:rotate-90">
                <span class="material-symbols-outlined text-3xl">close</span>
            </button>
            <img id="modalPhotoImage" src="" alt=""
                class="w-full h-auto rounded-2xl shadow-2xl max-h-[80vh] object-contain animate-modal-pop">
            <p id="modalPhotoCaption" class="text-center text-white/80 mt-4 text-sm animate-fade-in"></p>
        </div>
    </div>
</div>

<style>
    @keyframes fade-in {
        from {
            opacity: 0;
            transform: translateY(10px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @keyframes spin-slow {
        from {
            transform: rotate(0deg);
        }

        to {
            transform: rotate(360deg);
        }
    }

    @keyframes modal-pop {
        0% {
            opacity: 0;
            transform: scale(0.9);
        }

        100% {
            opacity: 1;
            transform: scale(1);
        }
    }

    .animate-fade-in {
        animation: fade-in 0.5s ease-out;
    }

    .animate-spin-slow {
        animation: spin-slow 3s linear infinite;
    }

    .animate-modal-pop {
        animation: modal-pop 0.3s ease-out;
    }

    .animate-item {
        transition: all 0.6s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .-translate-x-8 {
        transform: translateX(-2rem);
    }

    .translate-x-0 {
        transform: translateX(0);
    }

    .translate-y-8 {
        transform: translateY(2rem);
    }

    .translate-y-0 {
        transform: translateY(0);
    }

    .opacity-0 {
        opacity: 0;
    }

    .opacity-100 {
        opacity: 1;
    }

    .break-words {
        word-break: break-word;
        overflow-wrap: break-word;
        white-space: normal;
    }

    .overflow-y-auto {
        scrollbar-width: thin;
    }

    .overflow-y-auto::-webkit-scrollbar {
        width: 4px;
    }

    .overflow-y-auto::-webkit-scrollbar-track {
        background: #e2e8f0;
        border-radius: 10px;
    }

    .overflow-y-auto::-webkit-scrollbar-thumb {
        background: #94a3b8;
        border-radius: 10px;
    }

    body::before {
        content: '';
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 3px;
        background: linear-gradient(90deg, transparent, #166534, #059669, transparent);
        animation: loadingBar 0.5s ease-out forwards;
        z-index: 9999;
        pointer-events: none;
    }

    @keyframes loadingBar {
        0% {
            transform: translateX(-100%);
        }

        100% {
            transform: translateX(100%);
        }
    }

    #photoModal {
        transition: opacity 0.3s ease;
    }

    body.modal-open {
        overflow: hidden;
    }

    img {
        background-color: #f1f5f9;
    }

    .photo-trigger {
        cursor: pointer;
    }

    .photo-trigger img {
        pointer-events: none;
    }

    @media (max-width: 640px) {
        .text-sm {
            font-size: 0.875rem;
        }

        .text-xs {
            font-size: 0.7rem;
        }
    }
</style>

@push('scripts')
<script>
    (function () {
        function startStaggeredAnimation() {
            const animatedItems = document.querySelectorAll('.animate-item');
            animatedItems.forEach((item, index) => {
                const existingDelay = item.style.transitionDelay;
                if (!existingDelay || existingDelay === '0s') {
                    const delay = index === 0 ? 0.05 : (index * 0.12);
                    item.style.transitionDelay = `${delay}s`;
                }
                setTimeout(() => {
                    item.classList.remove('-translate-x-8', 'translate-y-8', 'opacity-0');
                    item.classList.add('translate-x-0', 'translate-y-0', 'opacity-100');
                }, 50);
            });
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', startStaggeredAnimation);
        } else {
            startStaggeredAnimation();
        }
    })();

    function showPhotoModal(imageUrl, caption) {
        var modal = document.getElementById('photoModal');
        var modalImage = document.getElementById('modalPhotoImage');
        var modalCaption = document.getElementById('modalPhotoCaption');
        if (modal && modalImage && modalCaption) {
            modalImage.src = imageUrl;
            modalCaption.textContent = caption || 'Foto Absensi';
            modal.classList.remove('hidden');
            document.body.classList.add('modal-open');
            modal.style.opacity = '0';
            setTimeout(function () { modal.style.opacity = '1'; }, 10);
        }
    }

    function closePhotoModal() {
        var modal = document.getElementById('photoModal');
        if (modal) {
            modal.style.opacity = '0';
            setTimeout(function () {
                modal.classList.add('hidden');
                document.body.classList.remove('modal-open');
            }, 300);
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        var photoTriggers = document.querySelectorAll('.photo-trigger');
        photoTriggers.forEach(function (trigger) {
            trigger.addEventListener('click', function (e) {
                e.stopPropagation();
                var imageUrl = this.getAttribute('data-image');
                var caption = this.getAttribute('data-caption');
                showPhotoModal(imageUrl, caption);
            });
        });
    });

    var modalElement = document.getElementById('photoModal');
    if (modalElement) {
        modalElement.addEventListener('click', function (e) {
            if (e.target === this) { closePhotoModal(); }
        });
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            var modal = document.getElementById('photoModal');
            if (modal && !modal.classList.contains('hidden')) { closePhotoModal(); }
        }
    });

    const observerOptions = { threshold: 0.1, rootMargin: '0px 0px -50px 0px' };
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
                observer.unobserve(entry.target);
            }
        });
    }, observerOptions);

    document.querySelectorAll('.animate-on-scroll').forEach(el => {
        el.style.opacity = '0';
        el.style.transform = 'translateY(20px)';
        el.style.transition = 'all 0.6s cubic-bezier(0.4, 0, 0.2, 1)';
        observer.observe(el);
    });
</script>
@endpush
@endsection