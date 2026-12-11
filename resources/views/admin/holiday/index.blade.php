@extends('layouts.app')

@section('title', 'Hari Libur Nasional & Perusahaan')

@section('content')
<div class="space-y-6 animate-fade-in">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl lg:text-3xl font-black text-slate-800">Hari Libur Perusahaan</h1>
            <p class="text-slate-500 text-sm mt-0.5">Kelola tanggal libur nasional dan cuti bersama</p>
        </div>
        <a href="{{ route('admin.holiday.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-gradient-to-r from-green-700 to-emerald-600 text-white font-bold rounded-xl hover:shadow-lg transition text-sm">
            <span class="material-symbols-outlined text-base">add</span>
            Tambah Hari Libur
        </a>
    </div>

    @if(session('success'))
    <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl text-sm flex items-center gap-2">
        <span class="material-symbols-outlined text-lg">check_circle</span>
        <span>{{ session('success') }}</span>
    </div>
    @endif

    <div class="bg-white rounded-3xl p-6 shadow-sm border border-slate-100 overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
            <thead>
                <tr class="border-b border-slate-100 text-slate-400 text-xs font-bold uppercase tracking-wider">
                    <th class="py-3 px-4">#</th>
                    <th class="py-3 px-4">Nama Hari Libur</th>
                    <th class="py-3 px-4">Tanggal</th>
                    <th class="py-3 px-4">Keterangan</th>
                    <th class="py-3 px-4 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50 text-slate-700">
                @forelse($holidays as $index => $item)
                <tr class="hover:bg-slate-50/80 transition">
                    <td class="py-3 px-4 font-semibold text-slate-400">{{ $holidays->firstItem() + $index }}</td>
                    <td class="py-3 px-4 font-bold text-slate-800">{{ $item->nama_hari_libur }}</td>
                    <td class="py-3 px-4">{{ \Carbon\Carbon::parse($item->tanggal)->translatedFormat('d F Y') }}</td>
                    <td class="py-3 px-4 text-slate-500">{{ $item->keterangan ?? '-' }}</td>
                    <td class="py-3 px-4 text-right">
                        <div class="inline-flex items-center gap-1">
                            <a href="{{ route('admin.holiday.edit', $item->id) }}" class="p-1.5 text-slate-500 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition">
                                <span class="material-symbols-outlined text-base">edit</span>
                            </a>
                            <form action="{{ route('admin.holiday.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Hapus hari libur ini?');" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="p-1.5 text-slate-500 hover:text-red-600 hover:bg-red-50 rounded-lg transition">
                                    <span class="material-symbols-outlined text-base">delete</span>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="py-8 text-center text-slate-400">
                        Belum ada data hari libur yang ditambahkan.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>

        <div class="mt-4">
            {{ $holidays->links() }}
        </div>
    </div>
</div>
@endsection

