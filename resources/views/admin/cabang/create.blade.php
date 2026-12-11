@extends('layouts.app')

@section('title', 'Tambah Cabang')

@php
$routePrefix = auth()->user()->id_roles == 1 ? 'superadmin.' : 'admin.';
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
                            Tambah Cabang
                        </h1>
                        <span
                            class="rounded-full bg-white/20 px-3 py-0.5 text-[11px] font-bold uppercase tracking-wider text-emerald-50 backdrop-blur-sm">
                            MASTER CABANG
                        </span>
                    </div>
                    <p class="mt-1 text-sm text-emerald-100">
                        Buat data cabang kantor atau gudang baru beserta koordinat dan radius presensi.
                    </p>
                </div>
            </div>

            <div class="shrink-0">
                <a href="{{ route($routePrefix . 'cabang.index') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-white/15 px-4 py-2.5 text-sm font-semibold text-white backdrop-blur-sm hover:bg-white/25 transition">
                    <span class="material-symbols-outlined text-base">list</span>
                    Daftar Cabang
                </a>
            </div>
        </div>
    </div>

    <!-- ALERT ERROR -->
    @if ($errors->any())
    <div class="rounded-2xl border border-red-200 bg-red-50 p-4 text-red-700 shadow-sm">
        <div class="flex items-center gap-2 font-bold text-sm mb-1">
            <span class="material-symbols-outlined text-base text-red-600">error</span>
            Terjadi kesalahan pengisian data:
        </div>
        <ul class="list-inside list-disc text-xs space-y-1 pl-1">
            @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <!-- FORM 2 KOLOM -->
    <form action="{{ route($routePrefix . 'cabang.store') }}" method="POST"
        class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        @csrf

        <!-- KOLOM KIRI: DATA & PETA (8 KOLOM) -->
        <div class="lg:col-span-8 space-y-6 rounded-2xl border border-gray-200/80 bg-white p-6 md:p-7 shadow-sm">
            <div class="flex items-center justify-between border-b border-gray-100 pb-4">
                <div>
                    <h2 class="text-base font-bold text-gray-800">Identitas & Lokasi Cabang</h2>
                    <p class="text-xs text-gray-500 mt-0.5">Isi nama cabang, zona waktu, alamat, dan titik koordinat
                        lokasi.</p>
                </div>
                <span
                    class="rounded-full bg-rose-50 px-3 py-1 text-xs font-semibold text-rose-600 border border-rose-100">
                    * Wajib diisi
                </span>
            </div>

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <div>
                    <label for="name" class="mb-2 block text-xs font-bold uppercase tracking-wider text-gray-700">
                        Nama Cabang <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}"
                        placeholder="Contoh: Jakarta, Legok, BSD, Bali" required
                        class="w-full rounded-xl border border-gray-200 bg-gray-50/50 px-4 py-3 text-sm text-gray-800 placeholder-gray-400 outline-none transition focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20">
                    @error('name') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="timezone" class="mb-2 block text-xs font-bold uppercase tracking-wider text-gray-700">
                        Zona Waktu <span class="text-rose-500">*</span>
                    </label>
                    <select name="timezone" id="timezone" required
                        class="w-full rounded-xl border border-gray-200 bg-gray-50/50 px-4 py-3 text-sm text-gray-800 outline-none transition focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20">
                        <option value="Asia/Jakarta" {{ old('timezone')=='Asia/Jakarta' ? 'selected' : '' }}>WIB
                            (Asia/Jakarta)</option>
                        <option value="Asia/Makassar" {{ old('timezone')=='Asia/Makassar' ? 'selected' : '' }}>WITA
                            (Asia/Makassar)</option>
                        <option value="Asia/Jayapura" {{ old('timezone')=='Asia/Jayapura' ? 'selected' : '' }}>WIT
                            (Asia/Jayapura)</option>
                    </select>
                    @error('timezone') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label for="address_input" class="mb-2 block text-xs font-bold uppercase tracking-wider text-gray-700">
                    Alamat Lengkap Kantor / Gudang (Teks)
                </label>
                <textarea name="address" id="address_input" rows="3"
                    placeholder="Masukkan alamat lengkap kantor atau gudang..."
                    class="w-full rounded-xl border border-gray-200 bg-gray-50/50 px-4 py-3 text-sm text-gray-800 placeholder-gray-400 outline-none transition focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20">{{ old('address') }}</textarea>
                @error('address') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>

            <div class="border-t border-gray-100 pt-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="flex items-center gap-2 text-base font-bold text-gray-800">
                        <span class="material-symbols-outlined text-emerald-600">location_on</span>
                        Titik Koordinat & Radius Presensi
                    </h3>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" id="btn_satellite"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-gray-50 px-3.5 py-2 text-xs font-bold text-gray-700 hover:bg-gray-100 transition">
                            <span class="material-symbols-outlined text-base">satellite_alt</span> Satelit
                        </button>
                        <button type="button" id="btn_street"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-gray-50 px-3.5 py-2 text-xs font-bold text-gray-700 hover:bg-gray-100 transition">
                            <span class="material-symbols-outlined text-base">map</span> Peta Jalan
                        </button>
                    </div>
                </div>

                <div id="map"
                    class="h-[340px] md:h-[440px] w-full overflow-hidden rounded-2xl border border-gray-200 bg-gray-100 shadow-inner">
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <label for="latitude"
                            class="mb-2 block text-xs font-bold uppercase tracking-wider text-gray-700">
                            Latitude <span class="text-rose-500">*</span>
                        </label>
                        <input type="number" step="any" name="latitude" id="latitude" value="{{ old('latitude') }}"
                            required
                            class="w-full rounded-xl border border-gray-200 bg-gray-50/70 px-4 py-3 text-sm text-gray-800 outline-none focus:border-emerald-500 focus:bg-white">
                        @error('latitude') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="longitude"
                            class="mb-2 block text-xs font-bold uppercase tracking-wider text-gray-700">
                            Longitude <span class="text-rose-500">*</span>
                        </label>
                        <input type="number" step="any" name="longitude" id="longitude" value="{{ old('longitude') }}"
                            required
                            class="w-full rounded-xl border border-gray-200 bg-gray-50/70 px-4 py-3 text-sm text-gray-800 outline-none focus:border-emerald-500 focus:bg-white">
                        @error('longitude') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="radius_meter"
                            class="mb-2 block text-xs font-bold uppercase tracking-wider text-gray-700">
                            Radius Maksimal (Meter) <span class="text-rose-500">*</span>
                        </label>
                        <input type="number" min="10" max="5000" name="radius_meter" id="radius_meter"
                            value="{{ old('radius_meter', 100) }}" required
                            class="w-full rounded-xl border border-gray-200 bg-gray-50/50 px-4 py-3 text-sm text-gray-800 outline-none focus:border-emerald-500 focus:bg-white">
                        @error('radius_meter') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <button type="button" id="btn_search_address"
                        class="inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-emerald-800">
                        <span class="material-symbols-outlined text-base">search</span> Cari & Pusatkan Koordinat
                    </button>
                    <p id="map_message" class="text-xs font-semibold text-emerald-700"></p>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-3 border-t border-gray-100 pt-5">
                <a href="{{ route($routePrefix . 'cabang.index') }}"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-5 py-2.5 text-sm font-semibold text-gray-600 transition hover:bg-gray-50">
                    <span class="material-symbols-outlined text-base">close</span> Batal
                </a>
                <button type="submit"
                    class="inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-6 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-800">
                    <span class="material-symbols-outlined text-base">save</span> Simpan Cabang
                </button>
            </div>
        </div>

        <!-- KOLOM KANAN: PANDUAN LOKASI (4 KOLOM) -->
        <div class="lg:col-span-4 space-y-6">
            <div class="overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-sm">
                <div class="bg-emerald-700 px-5 py-3 text-center">
                    <span class="text-xs font-bold uppercase tracking-wider text-white">PANDUAN TITIK LOKASI</span>
                </div>
                <div class="p-5 space-y-3 text-xs text-gray-600 leading-relaxed">
                    <p>
                        Buka Google Maps, <strong class="text-gray-800">klik kanan</strong> pada atap gedung kantor atau
                        gudang, lalu klik angka koordinat untuk menyalinnya (contoh: <code
                            class="rounded bg-gray-100 px-1.5 py-0.5 text-emerald-800">-6.3182, 106.5611</code>).
                    </p>
                    <p>
                        Tempelkan nilai <strong class="text-gray-800">Latitude</strong> dan <strong
                            class="text-gray-800">Longitude</strong> ke kolom yang tersedia, lalu klik <strong
                            class="text-gray-800">Cari & Pusatkan Koordinat</strong>.
                    </p>
                    <p>
                        Lingkaran biru pada peta menunjukkan area radius absensi karyawan (dalam meter).
                    </p>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<style>
    #map {
        background: #e5e7eb;
        z-index: 1;
    }

    #map .leaflet-container {
        font-family: inherit;
    }

    .leaflet-control-attribution {
        display: none !important;
    }
</style>
@endpush

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const mapElement = document.getElementById('map');
        const latInput = document.getElementById('latitude');
        const lngInput = document.getElementById('longitude');
        const radiusInput = document.getElementById('radius_meter');
        const searchButton = document.getElementById('btn_search_address');
        const message = document.getElementById('map_message');

        if (!mapElement || typeof L === 'undefined') {
            if (message) {
                message.textContent = 'Peta gagal dimuat.';
                message.className = 'text-xs font-semibold text-red-600';
            }
            return;
        }

        const fallbackLat = -6.175392;
        const fallbackLng = 106.827153;

        let initialLat = Number.parseFloat(latInput.value);
        let initialLng = Number.parseFloat(lngInput.value);

        if (!Number.isFinite(initialLat) || !Number.isFinite(initialLng)) {
            initialLat = fallbackLat;
            initialLng = fallbackLng;
            latInput.value = initialLat.toFixed(7);
            lngInput.value = initialLng.toFixed(7);
        }

        const satelliteLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 19,
            noWrap: true
        });
        const streetLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            noWrap: true
        });
        const labelLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 19,
            noWrap: true,
            opacity: 0.9
        });

        const map = L.map('map', {
            center: [initialLat, initialLng],
            zoom: 18,
            minZoom: 5,
            maxBounds: [
                [-85, -180],
                [85, 180]
            ],
            maxBoundsViscosity: 1.0,
            layers: [satelliteLayer, labelLayer],
            scrollWheelZoom: true,
            attributionControl: false
        });

        const marker = L.marker([initialLat, initialLng], {
            draggable: true,
            title: 'Lokasi'
        }).addTo(map);

        const initialRadius = Number.parseFloat(radiusInput.value) || 100;
        const radiusCircle = L.circle([initialLat, initialLng], {
            radius: initialRadius,
            color: '#059669',
            weight: 2,
            fillColor: '#10b981',
            fillOpacity: 0.18
        }).addTo(map);

        function updateCoordinates(latlng, moveMap = false) {
            const lat = Number(latlng.lat);
            const lng = Number(latlng.lng);
            if (!Number.isFinite(lat) || !Number.isFinite(lng) || Math.abs(lat) > 90 || Math.abs(lng) > 180) return;
            latInput.value = lat.toFixed(7);
            lngInput.value = lng.toFixed(7);
            marker.setLatLng([lat, lng]);
            radiusCircle.setLatLng([lat, lng]);
            if (moveMap) map.setView([lat, lng], Math.max(map.getZoom(), 18));
        }

        function updateRadius() {
            const radius = Number.parseFloat(radiusInput.value);
            if (Number.isFinite(radius) && radius >= 10 && radius <= 5000) radiusCircle.setRadius(radius);
        }
        radiusInput.addEventListener('input', updateRadius);

        map.on('click', function (event) {
            updateCoordinates(event.latlng);
            message.textContent = 'Lokasi diperbarui.';
            message.className = 'text-xs font-semibold text-emerald-700';
        });

        marker.on('dragend', function () {
            updateCoordinates(marker.getLatLng());
            message.textContent = 'Pin dipindahkan.';
            message.className = 'text-xs font-semibold text-emerald-700';
        });

        function syncManualCoordinates() {
            const lat = Number.parseFloat(latInput.value);
            const lng = Number.parseFloat(lngInput.value);
            if (Number.isFinite(lat) && Number.isFinite(lng) && Math.abs(lat) <= 90 && Math.abs(lng) <= 180) {
                updateCoordinates({ lat: lat, lng: lng }, true);
            }
        }
        latInput.addEventListener('change', syncManualCoordinates);
        lngInput.addEventListener('change', syncManualCoordinates);

        document.getElementById('btn_satellite').addEventListener('click', function () {
            if (map.hasLayer(streetLayer)) map.removeLayer(streetLayer);
            if (!map.hasLayer(satelliteLayer)) satelliteLayer.addTo(map);
            if (!map.hasLayer(labelLayer)) labelLayer.addTo(map);
            message.textContent = 'Tampilan satelit aktif.';
            message.className = 'text-xs font-semibold text-emerald-700';
        });

        document.getElementById('btn_street').addEventListener('click', function () {
            if (map.hasLayer(satelliteLayer)) map.removeLayer(satelliteLayer);
            if (map.hasLayer(labelLayer)) map.removeLayer(labelLayer);
            if (!map.hasLayer(streetLayer)) streetLayer.addTo(map);
            message.textContent = 'Tampilan peta jalan aktif.';
            message.className = 'text-xs font-semibold text-emerald-700';
        });

        searchButton.addEventListener('click', function () {
            const lat = Number.parseFloat(latInput.value);
            const lng = Number.parseFloat(lngInput.value);
            if (!Number.isFinite(lat) || !Number.isFinite(lng)) {
                message.textContent = 'Koordinat tidak valid.';
                message.className = 'text-xs font-semibold text-red-600';
                return;
            }
            updateCoordinates({ lat: lat, lng: lng }, true);
            map.setZoom(19);
            message.textContent = 'Peta dipindahkan ke koordinat.';
            message.className = 'text-xs font-semibold text-emerald-700';
        });

        setTimeout(function () {
            map.invalidateSize();
            map.setView([Number.parseFloat(latInput.value), Number.parseFloat(lngInput.value)], 18);
        }, 400);
    });
</script>
@endpush