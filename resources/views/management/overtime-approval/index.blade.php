@extends('layouts.app')

@section('title', 'ACC Final Lembur')

@section('content')
<div class="max-w-6xl mx-auto px-4 py-6 space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-800">Persetujuan Final Lembur</h1>
        <p class="text-sm text-slate-500 mt-1">Daftar pengajuan lembur yang menunggu persetujuan final.</p>
    </div>

    @if(session('success'))
    <div class="bg-emerald-50 border border-emerald-200 dark:border-emerald-800 border-l-4 border-l-emerald-500 text-emerald-800 px-3.5 py-2.5 sm:p-4 rounded-xl text-xs sm:text-sm flex items-center gap-2.5">
        <span class="material-symbols-outlined text-emerald-600 text-[18px] shrink-0">check_circle</span>
        <span class="flex-1 min-w-0 leading-snug">{{ session('success') }}</span>
        <button type="button" onclick="this.parentElement.remove()"
            class="shrink-0 p-0.5 rounded-lg opacity-65 hover:opacity-100 cursor-pointer"
            aria-label="Tutup notifikasi">
            <span class="material-symbols-outlined text-[16px]">close</span>
        </button>
    </div>
    @endif
    @if(session('error'))
    <div class="bg-red-50 border border-red-200 dark:border-red-800 border-l-4 border-l-red-500 text-red-800 px-3.5 py-2.5 sm:p-4 rounded-xl text-xs sm:text-sm flex items-center gap-2.5">
        <span class="material-symbols-outlined text-red-600 text-[18px] shrink-0">error</span>
        <span class="flex-1 min-w-0 leading-snug">{{ session('error') }}</span>
        <button type="button" onclick="this.parentElement.remove()"
            class="shrink-0 p-0.5 rounded-lg opacity-65 hover:opacity-100 cursor-pointer"
            aria-label="Tutup notifikasi">
            <span class="material-symbols-outlined text-[16px]">close</span>
        </button>
    </div>
    @endif

    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-700 shadow-sm overflow-hidden">
        {{-- MOBILE CARD LIST (< 768px) --}}
        <div class="block md:hidden space-y-3 p-3">
            @forelse($requests as $item)
            @php
            $mTgl = $item->overtime_date ? \Carbon\Carbon::parse($item->overtime_date)->translatedFormat('d M Y') : '-';
            $mJam = substr($item->time_start ?? '-', 0, 5) . ' - ' . ($item->time_end ? substr($item->time_end, 0, 5) : 'Berjalan');
            @endphp
            <div class="rounded-2xl border border-slate-200/80 dark:border-slate-700 bg-white dark:bg-slate-800 p-3.5 shadow-sm space-y-2.5 text-slate-800 dark:text-slate-100">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-xs font-extrabold text-slate-900 dark:text-slate-100 truncate">{{ $item->employes->name ?? '-' }}</p>
                        <p class="text-[10.5px] text-slate-500 dark:text-slate-400 mt-0.5 truncate">{{ $item->employes->division->name ?? '-' }}</p>
                    </div>
                    <span class="px-2 py-0.5 rounded-full text-[9.5px] font-bold bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-200 border border-amber-200 dark:border-amber-700 shrink-0">
                        Menunggu Final
                    </span>
                </div>
                <div class="rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-100 dark:border-slate-700/80 p-2.5 space-y-1 text-[11px]">
                    <p class="font-bold text-slate-800 dark:text-slate-100">{{ $mTgl }} &bull; <span class="text-emerald-700 dark:text-emerald-400">{{ $mJam }}</span></p>
                    <p class="text-slate-600 dark:text-slate-300 font-semibold">Durasi: {{ $item->overtime_duration_formatted }}</p>
                    <p class="text-slate-500 dark:text-slate-400 line-clamp-2">{{ $item->reason ?: '-' }}</p>
                </div>
                <div class="flex justify-end">
                    <a href="{{ route('management.overtime-approval.show', $item->id) }}"
                        class="inline-flex items-center gap-1 px-3.5 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition">
                        <span class="material-symbols-outlined text-[15px]">visibility</span>
                        Review Final
                    </a>
                </div>
            </div>
            @empty
            <div class="px-4 py-8 text-center text-xs text-slate-400 dark:text-slate-500">
                Tidak ada pengajuan lembur menunggu ACC final.
            </div>
            @endforelse
        </div>

        {{-- DESKTOP TABLE (>= 768px) --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-bold text-slate-500 uppercase">Karyawan</th>
                        <th class="px-4 py-3 text-left text-xs font-bold text-slate-500 uppercase">Tanggal Lembur</th>
                        <th class="px-4 py-3 text-left text-xs font-bold text-slate-500 uppercase">Jam & Durasi</th>
                        <th class="px-4 py-3 text-left text-xs font-bold text-slate-500 uppercase">Pekerjaan</th>
                        <th class="px-4 py-3 text-center text-xs font-bold text-slate-500 uppercase">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($requests as $item)
                    @php
                    $tgl = $item->overtime_date ? \Carbon\Carbon::parse($item->overtime_date)->translatedFormat('d M Y')
                    : '-';
                    $jam = substr($item->time_start ?? '-', 0, 5) . ' - ' . substr($item->time_end ?? '-', 0, 5);
                    @endphp
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 text-xs font-semibold text-slate-800">{{ $item->employes->name ?? '-' }}
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-700 whitespace-nowrap">{{ $tgl }}</td>
                        <td class="px-4 py-3 text-xs text-slate-600 whitespace-nowrap">
                            {{ $jam }} ({{ $item->overtime_duration_formatted }})
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-600 max-w-xs truncate">{{ $item->reason }}</td>
                        <td class="px-4 py-3 text-xs text-center">
                            <a href="{{ route('management.overtime-approval.show', $item->id) }}"
                                class="px-3 py-1 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold">
                                Review Final
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-slate-400">Tidak ada pengajuan lembur menunggu
                            ACC final.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if(method_exists($requests, 'hasPages') && $requests->hasPages())
        <div class="px-4 py-3 border-t border-slate-100">{{ $requests->links() }}</div>
        @endif
    </div>
</div>
@endsection