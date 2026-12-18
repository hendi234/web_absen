@extends('layouts.app')

@section('title', 'Master Data Shift')

@php
$routePrefix = auth()->user()->id_roles == 1 ? 'superadmin.' : 'admin.';
$totalShift = is_countable($shifts) ? count($shifts) : 0;
$autoOvertimeCount = collect($shifts)->where('is_auto_overtime', true)->count();
@endphp

@section('content')
<div class="w-full space-y-6">

    <!-- HERO BANNER -->
    <div
        class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-emerald-800 via-emerald-700 to-teal-700 p-6 md:p-7 text-white shadow-md">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-start md:items-center gap-4">
                <div
                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/15 backdrop-blur-sm">
                    <span class="material-symbols-outlined text-2xl text-white">schedule</span>
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-xl md:text-2xl font-bold tracking-tight">
                            Master Data Shift
                        </h1>
                        <span
                            class="rounded-full bg-white/20 px-3 py-0.5 text-[11px] font-bold uppercase tracking-wider text-emerald-50 backdrop-blur-sm">
                            JADWAL OPERASIONAL
                        </span>
                    </div>
                    <p class="mt-1 text-sm text-emerald-100">
                        Kelola jadwal jam masuk/pulang, istirahat, pola hari kerja, toleransi, dan lembur otomatis.
                    </p>
                </div>
            </div>

            <div class="shrink-0">
                <a href="{{ route($routePrefix . 'shift.create') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-emerald-800 shadow-sm hover:bg-emerald-50 transition">
                    <span class="material-symbols-outlined text-base">add</span>
                    Tambah Shift
                </a>
            </div>
        </div>
    </div>

    <!-- ALERT SUCCESS -->
    @if(session('success'))
    <div
        class="flex items-center gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800 shadow-sm">
        <span class="material-symbols-outlined text-base text-emerald-600">check_circle</span>
        <span>{{ session('success') }}</span>
    </div>
    @endif

    <!-- SUMMARY CARDS -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div
            class="flex items-center justify-between rounded-2xl border border-emerald-100 bg-emerald-50/40 p-5 shadow-sm">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-500">TOTAL SHIFT TERDAFTAR</p>
                <p class="mt-2 text-3xl font-extrabold text-gray-800">{{ $totalShift }}</p>
                <p class="mt-1 text-xs text-gray-500">Jadwal kerja tersedia</p>
            </div>
            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-700 text-white shadow-sm">
                <span class="material-symbols-outlined text-xl">schedule</span>
            </div>
        </div>

        <div class="flex items-center justify-between rounded-2xl border border-teal-100 bg-teal-50/40 p-5 shadow-sm">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-500">AUTO OVERTIME AKTIF</p>
                <p class="mt-2 text-3xl font-extrabold text-gray-800">{{ $autoOvertimeCount }}</p>
                <p class="mt-1 text-xs text-gray-500">Shift dengan hitung lembur otomatis</p>
            </div>
            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-teal-600 text-white shadow-sm">
                <span class="material-symbols-outlined text-xl">timer</span>
            </div>
        </div>
    </div>

    <!-- SECTION HEADER -->
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2">
            <span class="h-2.5 w-2.5 rounded-full bg-emerald-600"></span>
            <h2 class="text-xs font-extrabold uppercase tracking-wider text-gray-800">DAFTAR SHIFT KERJA</h2>
        </div>
        <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600">
            {{ $totalShift }} data
        </span>
    </div>

    <!-- TABLE CARD -->
    <div class="overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-emerald-800 text-[11px] font-bold uppercase tracking-wider text-white">
                    <tr>
                        <th class="px-5 py-3.5 w-14">NO</th>
                        <th class="px-5 py-3.5">NAMA SHIFT</th>
                        <th class="px-5 py-3.5">JAM KERJA</th>
                        <th class="px-5 py-3.5 hidden md:table-cell">ISTIRAHAT</th>
                        <th class="px-5 py-3.5">POLA KERJA</th>
                        <th class="px-5 py-3.5">TOLERANSI</th>
                        <th class="px-5 py-3.5 text-center w-28">AKSI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($shifts as $index => $s)
                    @php
                        $masukTime = \Carbon\Carbon::parse($s->jam_masuk);
                        $pulangTime = \Carbon\Carbon::parse($s->jam_pulang);
                        $isCrossDayShift = $pulangTime->format('H:i:s') < $masukTime->format('H:i:s');
                        $endCalc = $isCrossDayShift ? $pulangTime->copy()->addDay() : $pulangTime->copy();
                        $durationHours = round($masukTime->diffInMinutes($endCalc) / 60, 1);
                        $durationLabel = fmod($durationHours, 1.0) === 0.0 ? ((int) $durationHours . ' Jam') : ($durationHours . ' Jam');
                    @endphp
                    <tr class="hover:bg-emerald-50/30 transition">
                        <td class="px-5 py-4 font-semibold text-gray-500">{{ $index + 1 }}</td>
                        <td class="px-5 py-4">
                            <div class="font-bold text-gray-800">{{ $s->nama_shift }}</div>
                            <div class="mt-1 flex flex-wrap items-center gap-1">
                                @if($s->is_auto_overtime)
                                <span
                                    class="inline-flex items-center gap-1 rounded-md bg-teal-50 px-2 py-0.5 text-[10px] font-bold text-teal-700 border border-teal-200">
                                    <span class="material-symbols-outlined text-[11px]">timer</span>
                                    Auto Overtime
                                </span>
                                @endif
                                @if(($s->session_mode ?? 'follow_division') !== 'follow_division')
                                <span
                                    class="inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-[10px] font-bold border {{ $s->session_mode === 'multi' ? 'bg-blue-50 text-blue-700 border-blue-200' : 'bg-slate-100 text-slate-700 border-slate-200' }}">
                                    {{ $s->session_mode_label }}
                                </span>
                                @endif
                            </div>
                        </td>
                        <td class="px-5 py-4 font-medium text-gray-700 whitespace-nowrap">
                            <div class="flex flex-col items-start gap-1">
                                <span
                                    class="px-2.5 py-1 bg-emerald-50 text-emerald-800 border border-emerald-200 rounded-lg text-xs font-bold">
                                    {{ $masukTime->format('H:i') }} - {{ $pulangTime->format('H:i') }}
                                </span>
                                @if($isCrossDayShift)
                                <span
                                    class="inline-flex items-center gap-1 rounded-md bg-indigo-50 px-2 py-0.5 text-[10px] font-bold text-indigo-700 border border-indigo-200">
                                    <span class="material-symbols-outlined text-[11px]">dark_mode</span>
                                    Lintas Hari (+1 Hari &bull; {{ $durationLabel }})
                                </span>
                                @endif
                            </div>
                        </td>
                        <td class="px-5 py-4 text-gray-600 hidden md:table-cell whitespace-nowrap text-xs">
                            @if($s->jam_istirahat_mulai)
                            {{ \Carbon\Carbon::parse($s->jam_istirahat_mulai)->format('H:i') }} - {{
                            \Carbon\Carbon::parse($s->jam_istirahat_selesai)->format('H:i') }}
                            @else
                            <span class="text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="px-5 py-4">
                            <div class="flex flex-wrap gap-1">
                                @php
                                $hariKerja = is_array($s->pola_kerja) ? $s->pola_kerja : json_decode($s->pola_kerja,
                                true);
                                @endphp
                                @if($hariKerja)
                                @foreach($hariKerja as $hari)
                                <span
                                    class="px-2 py-0.5 bg-gray-100 text-gray-700 text-[10px] font-semibold rounded-md border border-gray-200">
                                    {{ $hari }}
                                </span>
                                @endforeach
                                @else
                                <span class="text-gray-400">-</span>
                                @endif
                            </div>
                        </td>
                        <td class="px-5 py-4 text-gray-700 font-semibold text-xs whitespace-nowrap">
                            {{ $s->toleransi_menit }} Menit
                        </td>
                        <td class="px-5 py-4">
                            <div class="flex items-center justify-center gap-1.5">
                                <a href="{{ route($routePrefix . 'shift.edit', $s->id) }}"
                                    class="rounded-xl border border-gray-200 bg-white p-1.5 text-amber-600 hover:border-amber-300 hover:bg-amber-50 transition"
                                    title="Edit">
                                    <span class="material-symbols-outlined text-base block">edit</span>
                                </a>
                                <form action="{{ route($routePrefix . 'shift.destroy', $s->id) }}" method="POST"
                                    class="inline" onsubmit="return confirm('Yakin hapus shift ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="rounded-xl border border-red-200 bg-red-50 p-1.5 text-red-600 hover:bg-red-100 transition"
                                        title="Hapus">
                                        <span class="material-symbols-outlined text-base block">delete</span>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-5 py-12 text-center text-gray-400">
                            <span class="material-symbols-outlined text-4xl block mb-2">folder_off</span>
                            <p class="text-sm font-bold text-gray-700">Belum ada data shift</p>
                            <p class="text-xs text-gray-500 mt-1">Klik tombol <strong class="text-emerald-700">+ Tambah
                                    Shift</strong> untuk membuat jadwal kerja baru.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection