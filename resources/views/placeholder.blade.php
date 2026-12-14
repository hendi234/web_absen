@extends('layouts.app')

@section('title', 'Fitur dalam Tahap Pengembangan')

@section('content')
<div class="min-h-[72vh] flex items-center justify-center p-4">
    <div class="max-w-md w-full bg-white rounded-3xl shadow-sm border border-slate-200/80 p-8 text-center">
        <div class="w-16 h-16 mx-auto rounded-2xl bg-emerald-50 border border-emerald-200/80 text-[#0F6A3A] flex items-center justify-center mb-5 shadow-xs">
            <span class="material-symbols-outlined text-3xl">construction</span>
        </div>

        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-[11px] font-bold uppercase tracking-wider mb-3">
            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
            Tahap Pengembangan
        </span>

        <h1 class="text-xl font-extrabold text-slate-800 tracking-tight mb-2">
            Fitur dalam Tahap Pengembangan
        </h1>
        <p class="text-slate-500 text-sm leading-relaxed mb-6">
            Modul ini sedang dipersiapkan oleh tim pengembang agar sesuai dengan standar operasional perusahaan. Silakan kembali ke Dashboard untuk mengakses modul lain yang sudah aktif.
        </p>

        <div class="flex flex-col sm:flex-row gap-2.5 justify-center">
            <a href="javascript:history.back()"
                class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-slate-700 font-bold text-xs hover:bg-slate-50 transition-colors">
                <span class="material-symbols-outlined text-base">arrow_back</span>
                <span>Kembali</span>
            </a>
            <a href="{{ route(Auth::user()?->dashboardRouteName() ?? 'dashboard') }}"
                class="inline-flex items-center justify-center gap-1.5 px-5 py-2.5 rounded-xl bg-[#0F6A3A] hover:bg-[#0A4D2A] text-white font-bold text-xs transition-colors shadow-sm">
                <span class="material-symbols-outlined text-base">dashboard</span>
                <span>Kembali ke Dashboard</span>
            </a>
        </div>
    </div>
</div>
@endsection
