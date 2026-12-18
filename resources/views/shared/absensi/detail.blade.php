@extends('layouts.app')

@section('title', 'Detail Absensi')

@php
$timezone = $timezone ?? (Auth::user()->employe?->cabang?->timezone ?? config('app.timezone'));
@endphp

@section('content')
<div class="max-w-4xl mx-auto px-3 sm:px-4 py-4 sm:py-6">

    {{-- Tombol Kembali --}}
    <div class="transition-colors mb-4 sm:mb-6">
        <a href="{{ route('shared.absensi.history') }}"
            class="group inline-flex items-center gap-2 text-slate-600 dark:text-slate-300 hover:text-green-700 dark:hover:text-emerald-400 transition-colors">
            <span class="material-symbols-outlined text-base group-hover:-translate-x-1 transition-transform">arrow_back</span>
            <span class="text-sm font-medium">Kembali ke Riwayat</span>
        </a>
    </div>

    {{-- Card Utama --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-lg border border-slate-200/80 dark:border-slate-700 overflow-hidden">
        {{-- Header --}}
        <div class="bg-gradient-to-r from-green-700 to-emerald-600 px-4 sm:px-6 py-4 sm:py-5">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h1 class="text-white font-bold text-lg sm:text-xl flex items-center gap-2">
                        <span class="material-symbols-outlined text-base sm:text-xl">event_note</span>
                        Detail Absensi
                    </h1>
                    <p class="text-white/85 text-xs sm:text-sm mt-1">
                        {{ \Carbon\Carbon::parse($absensi->tanggal)->locale('id')->translatedFormat('l, d F Y') }}
                    </p>
                </div>
                <div class="bg-white/20 rounded-full px-3 py-1">
                    <span class="text-white text-xs font-semibold flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full {{ $absensi->status ? 'bg-amber-300' : 'bg-emerald-300' }}"></span>
                        {{ $absensi->status ? 'Sedang Bekerja' : 'Selesai' }}
                    </span>
                </div>
            </div>
        </div>

        {{-- Content --}}
        <div class="p-4 sm:p-6">
            @include('shared.absensi.partials.detail-content', ['absensi' => $absensi, 'timezone' => $timezone])
        </div>
    </div>
</div>

{{-- Modal untuk melihat foto fullscreen --}}
<div id="photoModal" class="fixed inset-0 z-50 hidden bg-black/90">
    <div class="flex flex-col items-center justify-center min-h-screen p-4">
        <div class="relative w-full max-w-4xl">
            <button type="button" onclick="closePhotoModal()"
                class="absolute -top-12 right-0 text-white/80 hover:text-white cursor-pointer">
                <span class="material-symbols-outlined text-3xl">close</span>
            </button>
            <img id="modalPhotoImage" src="" alt=""
                class="w-full h-auto rounded-2xl shadow-2xl max-h-[80vh] object-contain">
            <p id="modalPhotoCaption" class="text-center text-white/85 mt-4 text-sm"></p>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function showPhotoModal(imageUrl, caption) {
        var modal = document.getElementById('photoModal');
        var modalImage = document.getElementById('modalPhotoImage');
        var modalCaption = document.getElementById('modalPhotoCaption');
        if (modal && modalImage && modalCaption) {
            modalImage.src = imageUrl;
            modalCaption.textContent = caption || 'Foto Absensi';
            modal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }
    }

    function closePhotoModal() {
        var modal = document.getElementById('photoModal');
        if (modal) {
            modal.classList.add('hidden');
            document.body.style.overflow = '';
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.photo-trigger').forEach(function (trigger) {
            trigger.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                showPhotoModal(this.getAttribute('data-image'), this.getAttribute('data-caption'));
            });
        });

        var modalElement = document.getElementById('photoModal');
        if (modalElement) {
            modalElement.addEventListener('click', function (e) {
                if (e.target === this) closePhotoModal();
            });
        }

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') closePhotoModal();
        });
    });
</script>
@endpush
@endsection
