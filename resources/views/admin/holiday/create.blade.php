@extends('layouts.app')

@section('title', 'Tambah Hari Libur')

@section('content')
<div class="max-w-2xl mx-auto space-y-6 animate-fade-in">
    <div class="flex items-center gap-3">
        <a href="{{ route('admin.holiday.index') }}" class="p-2 rounded-xl bg-white border border-slate-200 text-slate-600 hover:bg-slate-50 transition">
            <span class="material-symbols-outlined text-lg">arrow_back</span>
        </a>
        <div>
            <h1 class="text-2xl font-black text-slate-800">Tambah Hari Libur</h1>
            <p class="text-slate-500 text-sm mt-0.5">Input hari libur nasional atau cuti perusahaan</p>
        </div>
    </div>

    @if($errors->any())
    <div class="p-4 bg-red-50 border border-red-200 text-red-700 rounded-2xl text-sm">
        <ul class="list-disc list-inside">
            @foreach($errors->all() as $err)
            <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <div class="bg-white rounded-3xl p-6 md:p-8 shadow-sm border border-slate-100">
        <form action="{{ route('admin.holiday.store') }}" method="POST" class="space-y-5">
            @csrf
            <div>
                <label class="block text-sm font-bold text-slate-700 mb-1">Nama Hari Libur <span class="text-red-500">*</span></label>
                <input type="text" name="nama_hari_libur" value="{{ old('nama_hari_libur') }}" required placeholder="Contoh: Tahun Baru Imlek 2026"
                    class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:border-green-600 focus:ring-green-600 outline-none text-sm">
            </div>

            <div>
                <label class="block text-sm font-bold text-slate-700 mb-1">Tanggal <span class="text-red-500">*</span></label>
                <input type="date" name="tanggal" value="{{ old('tanggal') }}" required
                    class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:border-green-600 focus:ring-green-600 outline-none text-sm">
            </div>

            <div>
                <label class="block text-sm font-bold text-slate-700 mb-1">Keterangan (Opsional)</label>
                <textarea name="keterangan" rows="3" placeholder="Keterangan tambahan..."
                    class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:border-green-600 focus:ring-green-600 outline-none text-sm">{{ old('keterangan') }}</textarea>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                <a href="{{ route('admin.holiday.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-600 font-semibold text-sm hover:bg-slate-50 transition">
                    Batal
                </a>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-green-700 text-white font-bold text-sm hover:bg-green-800 transition shadow-md">
                    Simpan Hari Libur
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

