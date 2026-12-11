@extends('layouts.app')

@section('title', 'Approval Karyawan - Management')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-6 space-y-6">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-800 flex items-center gap-2">
                <span class="material-symbols-outlined text-indigo-600 text-3xl">fact_check</span>
                Approval Karyawan
            </h1>
            <p class="text-slate-500 text-sm mt-1">Daftar pengajuan Izin, Cuti, dan Lembur yang membutuhkan persetujuan
                Anda.</p>
        </div>
    </div>

    {{-- Alert Success/Error --}}
    @if(session('success'))
    <div class="bg-green-50 border-l-4 border-green-500 p-4 rounded-r-xl flex items-start gap-3 shadow-sm">
        <span class="material-symbols-outlined text-green-600">check_circle</span>
        <p class="text-sm text-green-700 font-medium">{{ session('success') }}</p>
    </div>
    @endif

    {{-- Filter & Search --}}
    <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200">
        <form action="{{ route('management.approvalskaryawan.index') }}" method="GET"
            class="flex flex-col sm:flex-row gap-3">
            {{-- Search --}}
            <div class="flex-1 relative">
                <span
                    class="material-symbols-outlined absolute left-3 top-1/2 transform -translate-y-1/2 text-slate-400">search</span>
                <input type="text" name="search" value="{{ request('search') }}"
                    placeholder="Cari nama karyawan atau NIP..."
                    class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-all">
            </div>

            {{-- Filter Status --}}
            <div class="w-full sm:w-48">
                <select name="status"
                    class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-all">
                    <option value="">Semua Status</option>
                    <option value="pending" {{ request('status')=='pending' ? 'selected' : '' }}>⏳ Pending</option>
                    <option value="approved" {{ request('status')=='approved' ? 'selected' : '' }}>✅ Disetujui</option>
                    <option value="rejected" {{ request('status')=='rejected' ? 'selected' : '' }}>❌ Ditolak</option>
                </select>
            </div>

            {{-- Tombol Filter --}}
            <button type="submit"
                class="px-6 py-2.5 bg-indigo-600 text-white font-bold rounded-xl hover:bg-indigo-700 transition-colors">
                Terapkan
            </button>
            @if(request()->has('search') || request()->has('status'))
            <a href="{{ route('management.approvalskaryawan.index') }}"
                class="px-4 py-2.5 bg-slate-100 text-slate-600 font-bold rounded-xl hover:bg-slate-200 transition-colors text-center">
                Reset
            </a>
            @endif
        </form>
    </div>

    {{-- Table Data --}}
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr
                        class="bg-slate-50 border-b border-slate-200 text-xs uppercase tracking-wider text-slate-500 font-bold">
                        <th class="px-6 py-4">Karyawan</th>
                        <th class="px-6 py-4">Tipe Pengajuan</th>
                        <th class="px-6 py-4">Tanggal / Waktu</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($requests as $item)
                    <tr class="hover:bg-slate-50 transition-colors group">
                        {{-- Kolom Karyawan --}}
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <div
                                    class="w-10 h-10 rounded-full bg-gradient-to-br from-indigo-100 to-blue-100 flex items-center justify-center text-indigo-700 font-bold border border-indigo-200">
                                    {{ strtoupper(substr($item->employes?->name ?? '-', 0, 1)) }}
                                </div>
                                <div>
                                    <p class="text-sm font-bold text-slate-800">{{ $item->employes?->name ?? '-' }}</p>
                                    <p class="text-xs text-slate-500">{{ $item->employes?->nip ?? '-' }} • {{
                                        $item->employes?->division?->name ?? 'Divisi' }}</p>
                                </div>
                            </div>
                        </td>

                        {{-- Kolom Tipe --}}
                        <td class="px-6 py-4">
                            @if($item->type == 'izin')
                            <span
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-purple-50 text-purple-700 text-xs font-bold border border-purple-100">
                                <span class="material-symbols-outlined text-sm">event_note</span>
                                Izin / Cuti
                            </span>
                            @else
                            <span
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-orange-50 text-orange-700 text-xs font-bold border border-orange-100">
                                <span class="material-symbols-outlined text-sm">schedule</span>
                                Lembur
                            </span>
                            @endif
                        </td>

                        {{-- Kolom Tanggal --}}
                        <td class="px-6 py-4">
                            <p class="text-sm font-semibold text-slate-700">
                                @if($item->type == 'izin')
                                {{ \Carbon\Carbon::parse($item->start_date)->format('d M Y') }}
                                @if($item->end_date != $item->start_date)
                                - {{ \Carbon\Carbon::parse($item->end_date)->format('d M Y') }}
                                @endif
                                @else
                                {{ \Carbon\Carbon::parse($item->overtime_date)->format('d M Y') }}
                                @endif
                            </p>
                            <p class="text-xs text-slate-400 mt-0.5">Diajukan: {{
                                \Carbon\Carbon::parse($item->created_at)->diffForHumans() }}</p>
                        </td>

                        {{-- Kolom Status --}}
                        <td class="px-6 py-4">
                            @if($item->owner_status == 'approved')
                            <span
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-green-100 text-green-700 text-xs font-bold">
                                <span class="w-1.5 h-1.5 rounded-full bg-green-500"></span> Disetujui
                            </span>
                            @elseif($item->owner_status == 'rejected')
                            <span
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-red-100 text-red-700 text-xs font-bold">
                                <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span> Ditolak
                            </span>
                            @else
                            <span
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-yellow-100 text-yellow-700 text-xs font-bold animate-pulse">
                                <span class="w-1.5 h-1.5 rounded-full bg-yellow-500"></span> Pending
                            </span>
                            @endif
                        </td>

                        {{-- Kolom Aksi --}}
                        <td class="px-6 py-4 text-center">
                            <a href="{{ route('management.approvalskaryawan.show', $item->id) }}"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-indigo-50 text-indigo-600 hover:bg-indigo-600 hover:text-white rounded-lg text-xs font-bold transition-all duration-300">
                                <span class="material-symbols-outlined text-base">visibility</span>
                                Detail
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-6 py-12 text-center">
                            <div class="flex flex-col items-center justify-center text-slate-400">
                                <span class="material-symbols-outlined text-6xl mb-3 text-slate-300">inbox</span>
                                <p class="text-base font-medium text-slate-500">Belum Ada Pengajuan</p>
                                <p class="text-sm">Saat ini tidak ada data pengajuan yang perlu ditampilkan.</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($requests->hasPages())
        <div class="px-6 py-4 border-t border-slate-200 bg-slate-50">
            {{ $requests->links() }}
        </div>
        @endif
    </div>
</div>
@endsection