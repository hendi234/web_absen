@extends('layouts.app')

@section('title', 'ACC Final Lembur')

@section('content')
<div class="max-w-6xl mx-auto px-4 py-6 space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-800">Persetujuan Final Lembur</h1>
        <p class="text-sm text-slate-500 mt-1">Daftar pengajuan lembur yang menunggu persetujuan final.</p>
    </div>

    @if(session('success'))
    <div class="bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 p-4 rounded-xl text-sm">
        {{ session('success') }}
    </div>
    @endif
    @if(session('error'))
    <div class="bg-red-50 border-l-4 border-red-500 text-red-800 p-4 rounded-xl text-sm">
        {{ session('error') }}
    </div>
    @endif

    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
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