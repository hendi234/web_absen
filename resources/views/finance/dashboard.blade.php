@extends('layouts.app')

@section('title', 'Dashboard Finance')

@section('content')
<div class="space-y-6 animate-fade-in">

    {{-- Header Banner --}}
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-blue-900 via-indigo-900 to-slate-900 text-white p-6 md:p-8 shadow-xl">
        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-blue-500/20 text-blue-200 text-xs font-bold uppercase tracking-wider mb-2 border border-blue-400/30">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    Finance Panel
                </span>
                <h1 class="text-2xl md:text-3xl font-black">
                    Halo, {{ auth()->user()->name }} 👋
                </h1>
                <p class="text-blue-100/80 text-sm mt-1 max-w-xl">
                    Selamat datang di Panel Keuangan PT Arthur Teknik. Pantau arus kas, eksekusi pembayaran payroll yang sudah disetujui, dan kelola laporan pajak.
                </p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('finance.payroll.index') }}"
                    class="inline-flex items-center gap-2 px-4 py-2.5 bg-blue-600 hover:bg-blue-500 text-white font-bold rounded-xl text-sm transition shadow-lg shadow-blue-900/40">
                    <span class="material-symbols-outlined text-lg">payments</span>
                    Eksekusi Payroll
                </a>
            </div>
        </div>
        <div class="absolute -right-10 -bottom-10 w-48 h-48 bg-blue-500/10 rounded-full blur-3xl pointer-events-none"></div>
    </div>

    {{-- Stat Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-100 hover:shadow-md transition">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Payroll Disetujui</span>
                <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                    <span class="material-symbols-outlined text-xl">account_balance</span>
                </div>
            </div>
            <div class="text-2xl font-black text-slate-800">Siap Ditransfer</div>
            <p class="text-xs text-slate-400 mt-1">Menunggu eksekusi batch transfer</p>
        </div>

        <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-100 hover:shadow-md transition">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Reimbursement</span>
                <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <span class="material-symbols-outlined text-xl">receipt_long</span>
                </div>
            </div>
            <div class="text-2xl font-black text-slate-800">ACC Owner</div>
            <p class="text-xs text-slate-400 mt-1">Siap diproses pembayarannya</p>
        </div>

        <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-100 hover:shadow-md transition">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Kasbon Aktif</span>
                <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center">
                    <span class="material-symbols-outlined text-xl">account_balance_wallet</span>
                </div>
            </div>
            <div class="text-2xl font-black text-slate-800">Auto-Potong</div>
            <p class="text-xs text-slate-400 mt-1">Tercatat di siklus payroll</p>
        </div>

        <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-100 hover:shadow-md transition">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Laporan Pajak</span>
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <span class="material-symbols-outlined text-xl">description</span>
                </div>
            </div>
            <div class="text-2xl font-black text-slate-800">PPh21 & BPJS</div>
            <p class="text-xs text-slate-400 mt-1">Format ekspor KPP & BPJS</p>
        </div>
    </div>

    {{-- Menu Pintas --}}
    <div class="bg-white rounded-3xl p-6 shadow-sm border border-slate-100">
        <h2 class="text-lg font-black text-slate-800 mb-4">Akses Cepat Modul Keuangan</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <a href="{{ route('finance.payroll.index') }}" class="group p-4 rounded-2xl border border-slate-100 hover:border-blue-200 hover:bg-blue-50/50 transition">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center group-hover:scale-105 transition">
                        <span class="material-symbols-outlined text-2xl">payments</span>
                    </div>
                    <div>
                        <h3 class="font-bold text-slate-800 text-sm">Eksekusi Payroll</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Transfer gaji yang telah di-ACC Owner</p>
                    </div>
                </div>
            </a>

            <a href="{{ route('finance.reimbursement.index') }}" class="group p-4 rounded-2xl border border-slate-100 hover:border-blue-200 hover:bg-blue-50/50 transition">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center group-hover:scale-105 transition">
                        <span class="material-symbols-outlined text-2xl">receipt_long</span>
                    </div>
                    <div>
                        <h3 class="font-bold text-slate-800 text-sm">Bayar Reimbursement</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Upload bukti transfer klaim karyawan</p>
                    </div>
                </div>
            </a>

            <a href="{{ route('finance.kasbon.index') }}" class="group p-4 rounded-2xl border border-slate-100 hover:border-blue-200 hover:bg-blue-50/50 transition">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 rounded-xl bg-purple-100 text-purple-700 flex items-center justify-center group-hover:scale-105 transition">
                        <span class="material-symbols-outlined text-2xl">account_balance_wallet</span>
                    </div>
                    <div>
                        <h3 class="font-bold text-slate-800 text-sm">Register Kasbon</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Catat cicilan pinjaman karyawan</p>
                    </div>
                </div>
            </a>

            <a href="{{ route('finance.pajak.pph21') }}" class="group p-4 rounded-2xl border border-slate-100 hover:border-blue-200 hover:bg-blue-50/50 transition">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center group-hover:scale-105 transition">
                        <span class="material-symbols-outlined text-2xl">description</span>
                    </div>
                    <div>
                        <h3 class="font-bold text-slate-800 text-sm">Laporan PPh21</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Rekapitulasi pajak penghasilan karyawan</p>
                    </div>
                </div>
            </a>

            <a href="{{ route('finance.pajak.bpjs') }}" class="group p-4 rounded-2xl border border-slate-100 hover:border-blue-200 hover:bg-blue-50/50 transition">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 rounded-xl bg-teal-100 text-teal-700 flex items-center justify-center group-hover:scale-105 transition">
                        <span class="material-symbols-outlined text-2xl">health_and_safety</span>
                    </div>
                    <div>
                        <h3 class="font-bold text-slate-800 text-sm">Laporan BPJS</h3>
                        <p class="text-xs text-slate-500 mt-0.5">BPJS Kesehatan & Ketenagakerjaan</p>
                    </div>
                </div>
            </a>

            <a href="{{ route('finance.laporan.keuangan') }}" class="group p-4 rounded-2xl border border-slate-100 hover:border-blue-200 hover:bg-blue-50/50 transition">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 rounded-xl bg-indigo-100 text-indigo-700 flex items-center justify-center group-hover:scale-105 transition">
                        <span class="material-symbols-outlined text-2xl">monitoring</span>
                    </div>
                    <div>
                        <h3 class="font-bold text-slate-800 text-sm">Laporan Keuangan</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Tren biaya SDM per divisi & cabang</p>
                    </div>
                </div>
            </a>
        </div>
    </div>

</div>
@endsection

