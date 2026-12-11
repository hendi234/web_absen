@extends('layouts.app')

@section('title', 'Detail Cabang')

@php
$routePrefix = auth()->user()->id_roles == 1 ? 'superadmin.' : 'admin.';
$hasCoords = !empty($cabang->latitude) && !empty($cabang->longitude);
@endphp

@section('content')
<div class="w-full space-y-6">

    <!-- HERO BANNER -->
    <div
        class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-emerald-800 via-emerald-700 to-teal-700 p-6 md:p-7 text-white shadow-md">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-start md:items-center gap-4">
                <a href="{{ route($routePrefix . 'cabang.index') }}"
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/15 text-white backdrop-blur-sm hover:bg-white/25 transition"
                    title="Kembali ke daftar">
                    <span class="material-symbols-outlined text-xl">arrow_back</span>
                </a>
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-xl md:text-2xl font-bold tracking-tight">
                            Detail Cabang: {{ $cabang->name }}
                        </h1>
                        <span
                            class="rounded-full bg-white/20 px-3 py-0.5 text-[11px] font-bold uppercase tracking-wider text-emerald-50 backdrop-blur-sm">
                            {{ $cabang->employes_count }} KARYAWAN
                        </span>
                    </div>
                    <p class="mt-1 text-sm text-emerald-100">
                        Informasi koordinat, radius presensi, dan daftar karyawan pada cabang ini.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="{{ route($routePrefix . 'cabang.edit', $cabang->id) }}"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-emerald-800 shadow-sm hover:bg-emerald-50 transition">
                    <span class="material-symbols-outlined text-base">edit</span>
                    Edit Cabang
                </a>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- KOLOM KIRI: PROFIL CABANG (4 KOLOM) -->
        <div class="lg:col-span-4 overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-sm">
            <div class="bg-emerald-700 px-5 py-3 text-center">
                <span class="text-xs font-bold uppercase tracking-wider text-white">INFORMASI CABANG</span>
            </div>

            <div class="p-6">
                <div class="text-center pb-5 border-b border-gray-100">
                    <div
                        class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-700 border border-emerald-200">
                        <span class="material-symbols-outlined text-3xl">location_city</span>
                    </div>
                    <h2 class="mt-3 text-lg font-bold text-gray-800">{{ $cabang->name }}</h2>
                    <span
                        class="mt-1.5 inline-flex items-center rounded-full bg-emerald-100 px-3 py-0.5 text-xs font-bold text-emerald-800">
                        {{ $cabang->employes_count }} Karyawan
                    </span>
                </div>

                <div class="mt-4 space-y-2.5 text-xs">
                    <div class="flex justify-between gap-3 py-2 border-b border-gray-100">
                        <span class="text-gray-500">ID Cabang</span>
                        <span class="font-bold text-gray-800">#{{ $cabang->id }}</span>
                    </div>
                    <div class="flex justify-between gap-3 py-2 border-b border-gray-100">
                        <span class="text-gray-500">Zona Waktu</span>
                        <span class="font-semibold text-gray-800">{{ $cabang->timezone ?? '-' }}</span>
                    </div>
                    <div class="flex justify-between gap-3 py-2 border-b border-gray-100">
                        <span class="text-gray-500 shrink-0">Alamat</span>
                        <span class="font-medium text-gray-800 text-right">{{ $cabang->address ?? '-' }}</span>
                    </div>
                    <div class="flex justify-between gap-3 py-2 border-b border-gray-100">
                        <span class="text-gray-500 shrink-0">Koordinat</span>
                        <span class="font-mono text-[11px] font-semibold text-gray-800 text-right">
                            @if($hasCoords)
                            Lat: {{ $cabang->latitude }}<br>
                            Lng: {{ $cabang->longitude }}
                            @else
                            <span class="font-sans text-red-500 italic">Belum disetting</span>
                            @endif
                        </span>
                    </div>
                    <div class="flex justify-between gap-3 py-2 border-b border-gray-100">
                        <span class="text-gray-500">Radius Absen</span>
                        <span class="font-bold text-emerald-700">{{ $cabang->radius_meter ?? 100 }} Meter</span>
                    </div>
                    <div class="flex justify-between gap-3 py-2">
                        <span class="text-gray-500">Dibuat</span>
                        <span class="font-medium text-gray-800">{{ $cabang->created_at ?
                            $cabang->created_at->translatedFormat('d M Y, H:i') : '-' }}</span>
                    </div>
                </div>

                <div class="mt-5 flex gap-2">
                    <a href="{{ route($routePrefix . 'cabang.edit', $cabang->id) }}"
                        class="flex-1 text-center rounded-xl bg-emerald-700 px-4 py-2.5 text-xs font-bold text-white hover:bg-emerald-800 transition">
                        Edit
                    </a>
                    <a href="{{ route($routePrefix . 'cabang.index') }}"
                        class="flex-1 text-center rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-xs font-bold text-gray-700 hover:bg-gray-100 transition">
                        Kembali
                    </a>
                </div>
            </div>
        </div>

        <!-- KOLOM KANAN: PETA & DAFTAR KARYAWAN (8 KOLOM) -->
        <div class="lg:col-span-8 space-y-6">
            @if($hasCoords)
            <div class="rounded-2xl border border-gray-200/80 bg-white p-5 md:p-6 shadow-sm">
                <h3 class="mb-3 flex items-center gap-2 text-base font-bold text-gray-800">
                    <span class="material-symbols-outlined text-emerald-600">map</span>
                    Peta Lokasi & Radius Cabang
                </h3>
                <div id="map" data-lat="{{ (float) $cabang->latitude }}" data-lng="{{ (float) $cabang->longitude }}"
                    data-radius="{{ (float) ($cabang->radius_meter ?? 100) }}"
                    class="h-64 md:h-72 w-full rounded-xl border border-gray-200 overflow-hidden">
                </div>
            </div>
            @endif

            <div class="overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-sm">
                <div class="p-5 md:p-6 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="flex items-center gap-2 text-base font-bold text-gray-800">
                        <span class="material-symbols-outlined text-emerald-600">people</span>
                        Daftar Karyawan di Cabang Ini
                    </h3>
                    <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700">
                        {{ $cabang->employes->count() }} Orang
                    </span>
                </div>

                @if($cabang->employes->count() > 0)
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-emerald-800 text-[11px] font-bold uppercase tracking-wider text-white">
                            <tr>
                                <th class="px-5 py-3">NAMA</th>
                                <th class="px-5 py-3">NIP</th>
                                <th class="px-5 py-3">POSISI</th>
                                <th class="px-5 py-3">DIVISI</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($cabang->employes as $employe)
                            <tr class="hover:bg-emerald-50/30 transition">
                                <td class="px-5 py-3 font-semibold text-gray-800">{{ $employe->name }}</td>
                                <td class="px-5 py-3 text-xs text-gray-600">{{ $employe->nip ?? '-' }}</td>
                                <td class="px-5 py-3 text-xs text-gray-600">{{ $employe->position ?? '-' }}</td>
                                <td class="px-5 py-3 text-xs text-gray-600">{{ $employe->division->name ?? '-' }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <div class="py-10 text-center text-gray-400">
                    <span class="material-symbols-outlined text-3xl block mb-2">person_off</span>
                    <p class="text-sm font-medium text-gray-600">Belum ada karyawan di cabang ini</p>
                </div>
                @endif
            </div>
        </div>

    </div>
</div>
@endsection

@push('styles')
@if($hasCoords)
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<style>
    #map {
        z-index: 1;
    }

    .leaflet-control-attribution {
        display: none !important;
    }
</style>
@endif
@endpush

@push('scripts')
@if($hasCoords)
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const mapEl = document.getElementById('map');
        if (!mapEl || typeof L === 'undefined') return;

        const lat = Number.parseFloat(mapEl.dataset.lat);
        const lng = Number.parseFloat(mapEl.dataset.lng);
        const radius = Number.parseFloat(mapEl.dataset.radius) || 100;

        if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;

        const map = L.map('map', {
            attributionControl: false
        }).setView([lat, lng], 16);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19
        }).addTo(map);

        L.marker([lat, lng]).addTo(map);

        L.circle([lat, lng], {
            color: '#059669',
            fillColor: '#10b981',
            fillOpacity: 0.2,
            radius: radius
        }).addTo(map);

        setTimeout(function () {
            map.invalidateSize();
        }, 300);
    });
</script>
@endif
@endpush