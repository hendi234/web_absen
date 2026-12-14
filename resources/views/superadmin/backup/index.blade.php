@extends('layouts.app')

@section('title', 'Backup & Manajemen Storage')

@section('content')
<div class="w-full max-w-7xl mx-auto space-y-6 pb-8">

    {{-- Header --}}
    <div class="rounded-2xl bg-gradient-to-r from-[#0F6A3A] via-emerald-700 to-teal-700 text-white p-5 sm:p-6 shadow-md flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-white/15 border border-white/20 text-[10px] font-bold uppercase tracking-wider mb-2">
                <span class="material-symbols-outlined text-sm">hard_drive</span>
                <span>SuperAdmin Storage Control</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight">Manajemen Storage &amp; Pembersihan Manual</h1>
            <p class="text-xs sm:text-sm text-emerald-50/90 mt-1">
                Pantau kapasitas disk server, unduh arsip foto absensi (.zip), dan bersihkan foto lama secara manual dengan perlindungan password.
            </p>
        </div>
        <a href="{{ route('superadmin.dashboard') }}"
            class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-xs font-bold transition-colors shrink-0">
            <span class="material-symbols-outlined text-base">arrow_back</span>
            <span>Kembali ke Dashboard</span>
        </a>
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium flex items-center gap-2.5">
        <span class="material-symbols-outlined text-emerald-600">check_circle</span>
        <span>{{ session('success') }}</span>
    </div>
    @endif
    @if(session('warning'))
    <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-sm font-medium flex items-center gap-2.5">
        <span class="material-symbols-outlined text-amber-600">warning</span>
        <span>{{ session('warning') }}</span>
    </div>
    @endif
    @if(session('error'))
    <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm font-medium flex items-center gap-2.5">
        <span class="material-symbols-outlined text-rose-600">error</span>
        <span>{{ session('error') }}</span>
    </div>
    @endif

    {{-- Ringkasan Kapasitas Disk Server --}}
    @php
        $barColor = $disk['status'] === 'critical' ? 'bg-rose-500' : ($disk['status'] === 'warning' ? 'bg-amber-400' : 'bg-emerald-600');
        $textColor = $disk['status'] === 'critical' ? 'text-rose-600' : ($disk['status'] === 'warning' ? 'text-amber-600' : 'text-emerald-700');
    @endphp
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
            <div>
                <h2 class="text-base font-bold text-slate-800 flex items-center gap-2">
                    <span class="material-symbols-outlined text-emerald-700">storage</span>
                    <span>Kapasitas Disk Server</span>
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">Partisi penyimpanan tempat folder <code class="bg-slate-100 px-1.5 py-0.5 rounded">storage/</code> berada.</p>
            </div>
            <span class="text-sm font-extrabold {{ $textColor }}">
                {{ $disk['used_percent'] }}% Terpakai ({{ $disk['free_gb'] }} GB Tersisa)
            </span>
        </div>

        <div class="w-full h-3 bg-slate-100 rounded-full overflow-hidden mb-4">
            <div class="h-full {{ $barColor }} rounded-full" style="width: {{ $disk['used_percent'] }}%"></div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-center sm:text-left">
            <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3.5">
                <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Total Kapasitas</p>
                <p class="text-xl font-extrabold text-slate-800 mt-1">{{ $disk['total_gb'] }} GB</p>
            </div>
            <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3.5">
                <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Ruang Terpakai</p>
                <p class="text-xl font-extrabold {{ $textColor }} mt-1">{{ $disk['used_gb'] }} GB</p>
            </div>
            <div class="rounded-xl bg-emerald-50/70 border border-emerald-200/70 p-3.5">
                <p class="text-[11px] font-semibold text-emerald-700 uppercase tracking-wider">Ruang Tersisa</p>
                <p class="text-xl font-extrabold text-emerald-700 mt-1">{{ $disk['free_gb'] }} GB</p>
            </div>
        </div>
    </div>

    {{-- Rincian Kategori Folder --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @foreach($categories as $cat)
        <div class="bg-white rounded-2xl border {{ $cat['protected'] ? 'border-emerald-200 bg-emerald-50/20' : 'border-slate-200/80' }} shadow-sm p-5 flex flex-col justify-between">
            <div>
                <div class="flex items-start justify-between gap-2 mb-2">
                    <h3 class="text-sm font-bold text-slate-800">{{ $cat['label'] }}</h3>
                    @if($cat['protected'])
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200 shrink-0">
                        <span class="material-symbols-outlined text-[12px]">lock</span>
                        Protected
                    </span>
                    @endif
                </div>
                <p class="text-[11px] text-slate-400 font-mono truncate">{{ $cat['paths'] }}</p>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 flex items-end justify-between">
                <div>
                    <p class="text-[10px] font-semibold text-slate-400 uppercase">Ukuran</p>
                    <p class="text-lg font-extrabold text-slate-800">{{ $cat['size_human'] }}</p>
                </div>
                <div class="text-right">
                    <p class="text-[10px] font-semibold text-slate-400 uppercase">Jumlah File</p>
                    <p class="text-sm font-bold text-slate-600">{{ number_format($cat['files']) }} file</p>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    {{-- Panel Pembersihan Manual Foto Absensi + Pembersihan Temp/Log --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Pembersihan Foto Absensi --}}
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6 space-y-5">
            <div>
                <h2 class="text-base font-bold text-slate-800 flex items-center gap-2">
                    <span class="material-symbols-outlined text-emerald-700">photo_library</span>
                    <span>Pembersihan Manual Foto Absensi (<code class="text-xs bg-slate-100 px-1.5 py-0.5 rounded">absensi_images/</code>)</span>
                </h2>
                <p class="text-xs text-slate-500 mt-1">
                    Hanya menghapus file foto fisik berdasarkan rentang bulan yang dipilih. Data riwayat absensi di database &amp; foto profil/wajah karyawan tetap 100% aman.
                </p>
            </div>

            {{-- Filter Preset & Rentang Bulan --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1.5">Mode Pilihan</label>
                    <select id="cleanupPreset" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                        <option value="custom">Pilih Rentang Bulan (Custom)</option>
                        <option value="6m">Lebih lama dari 6 Bulan</option>
                        <option value="12m">Lebih lama dari 1 Tahun</option>
                    </select>
                </div>
                <div id="fromMonthWrapper">
                    <label class="block text-xs font-semibold text-slate-600 mb-1.5">Dari Bulan (YYYY-MM)</label>
                    <select id="cleanupFromMonth" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                        <option value="">-- Pilih Bulan --</option>
                        @foreach($availableMonths as $ym)
                        <option value="{{ $ym }}">{{ $ym }}</option>
                        @endforeach
                    </select>
                </div>
                <div id="toMonthWrapper">
                    <label class="block text-xs font-semibold text-slate-600 mb-1.5">Sampai Bulan (YYYY-MM)</label>
                    <select id="cleanupToMonth" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                        <option value="">-- Pilih Bulan --</option>
                        @foreach($availableMonths as $ym)
                        <option value="{{ $ym }}">{{ $ym }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Tombol Aksi --}}
            <div class="flex flex-wrap items-center gap-2.5">
                <button type="button" id="btnPreviewCleanup"
                    class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold transition-colors">
                    <span class="material-symbols-outlined text-base">search</span>
                    <span>Cek Estimasi (Preview)</span>
                </button>
                <a id="btnDownloadZip" href="#"
                    class="hidden inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition-colors">
                    <span class="material-symbols-outlined text-base">folder_zip</span>
                    <span>Unduh Arsip (.zip)</span>
                </a>
                <button type="button" id="btnOpenDeleteModal"
                    class="hidden inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition-colors">
                    <span class="material-symbols-outlined text-base">delete_forever</span>
                    <span>Hapus Permanen</span>
                </button>
            </div>

            {{-- Kotak Hasil Preview --}}
            <div id="previewResultBox" class="hidden rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-700">Hasil Estimasi Pembersihan</span>
                    <span id="previewRangeBadge" class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800"></span>
                </div>
                <div class="grid grid-cols-3 gap-3 pt-2">
                    <div class="bg-white rounded-lg p-3 border border-slate-200/70">
                        <p class="text-[10px] font-semibold text-slate-400 uppercase">Folder Tanggal</p>
                        <p id="previewFolders" class="text-base font-extrabold text-slate-800 mt-0.5">0</p>
                    </div>
                    <div class="bg-white rounded-lg p-3 border border-slate-200/70">
                        <p class="text-[10px] font-semibold text-slate-400 uppercase">Jumlah Foto</p>
                        <p id="previewFiles" class="text-base font-extrabold text-slate-800 mt-0.5">0</p>
                    </div>
                    <div class="bg-white rounded-lg p-3 border border-slate-200/70">
                        <p class="text-[10px] font-semibold text-slate-400 uppercase">Ruang Dibebaskan</p>
                        <p id="previewSize" class="text-base font-extrabold text-rose-600 mt-0.5">0 B</p>
                    </div>
                </div>
                <p id="previewEmptyHint" class="hidden text-xs text-amber-700 font-medium pt-1">
                    Tidak ada folder foto absensi yang cocok dengan rentang bulan tersebut.
                </p>
            </div>
        </div>

        {{-- Panel Bersihkan Temp & Laravel Log --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6 flex flex-col justify-between space-y-4">
            <div>
                <h2 class="text-base font-bold text-slate-800 flex items-center gap-2">
                    <span class="material-symbols-outlined text-amber-600">cleaning_services</span>
                    <span>File Sementara &amp; Log</span>
                </h2>
                <p class="text-xs text-slate-500 mt-1">
                    Bersihkan sisa file export lama (<code class="bg-slate-100 px-1 rounded">filament_exports</code>, <code class="bg-slate-100 px-1 rounded">livewire-tmp</code>, <code class="bg-slate-100 px-1 rounded">temp</code>) serta kosongkan <code class="bg-slate-100 px-1 rounded">storage/logs/laravel.log</code>.
                </p>
            </div>

            <div class="rounded-xl bg-amber-50/70 border border-amber-200/80 p-3.5 text-xs text-amber-900 space-y-1">
                <p class="font-bold">Aman dibersihkan kapan saja</p>
                <p>Tidak memengaruhi data karyawan, absensi, cuti, maupun lampiran pengajuan.</p>
            </div>

            <button type="button" id="btnOpenTempModal"
                class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold transition-colors">
                <span class="material-symbols-outlined text-base">mop</span>
                <span>Bersihkan Temp &amp; Log</span>
            </button>
        </div>
    </div>

    {{-- Tabel Pertumbuhan Foto Absensi per Bulan --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h2 class="text-base font-bold text-slate-800">Rincian Foto Absensi per Bulan (YYYY-MM)</h2>
                <p class="text-xs text-slate-500 mt-0.5">Klik tombol <em>Pilih</em> pada baris bulan untuk langsung memuat estimasinya.</p>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-500 text-[11px] font-bold uppercase tracking-wider border-b border-slate-200/80">
                    <tr>
                        <th class="px-5 py-3">Bulan</th>
                        <th class="px-5 py-3 text-right">Folder Tanggal</th>
                        <th class="px-5 py-3 text-right">Jumlah Foto</th>
                        <th class="px-5 py-3 text-right">Ukuran</th>
                        <th class="px-5 py-3 text-center">Aksi Cepat</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($monthlyAttendance as $row)
                    <tr class="hover:bg-slate-50/80">
                        <td class="px-5 py-3 font-bold text-slate-800 font-mono">{{ $row['month'] }}</td>
                        <td class="px-5 py-3 text-right text-slate-600">{{ number_format($row['folders']) }} hari</td>
                        <td class="px-5 py-3 text-right text-slate-600">{{ number_format($row['files']) }} file</td>
                        <td class="px-5 py-3 text-right font-bold text-slate-800">{{ $row['size_human'] }}</td>
                        <td class="px-5 py-3 text-center">
                            <button type="button" onclick="selectSingleMonth('{{ $row['month'] }}')"
                                class="inline-flex items-center gap-1 px-3 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-bold transition-colors">
                                <span>Pilih</span>
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-5 py-8 text-center text-slate-400 text-xs italic">
                            Belum ada folder foto absensi di <code>storage/app/public/absensi_images/</code>.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Modal Konfirmasi Hapus Foto Absensi --}}
<div id="deleteAttendanceModal" class="fixed inset-0 z-[120] hidden items-center justify-center bg-slate-900/60 p-4">
    <div class="bg-white rounded-2xl max-w-md w-full shadow-2xl border border-slate-200 overflow-hidden">
        <div class="bg-rose-600 text-white px-5 py-4 flex items-center justify-between">
            <h3 class="font-bold text-sm flex items-center gap-2">
                <span class="material-symbols-outlined text-lg">warning</span>
                <span>Konfirmasi Hapus Permanen Foto</span>
            </h3>
            <button type="button" onclick="closeModal('deleteAttendanceModal')" class="text-white/80 hover:text-white">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>
        <form method="POST" action="{{ route('superadmin.backup.cleanup-attendance') }}" class="p-5 space-y-4">
            @csrf
            <input type="hidden" name="preset" id="modalPreset">
            <input type="hidden" name="from_month" id="modalFromMonth">
            <input type="hidden" name="to_month" id="modalToMonth">

            <div class="rounded-xl bg-rose-50 border border-rose-200 p-3.5 text-xs text-rose-800 space-y-1">
                <p class="font-bold">Tindakan ini tidak dapat dibatalkan!</p>
                <p id="modalDeleteSummary">Foto absensi pada rentang yang dipilih akan dihapus permanen.</p>
                <p class="text-rose-700">Disarankan mengunduh arsip <strong>.zip</strong> terlebih dahulu sebelum menghapus.</p>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Password Akun SuperAdmin</label>
                <input type="password" name="password" required autocomplete="current-password"
                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-rose-500 focus:border-rose-500"
                    placeholder="Masukkan password Anda...">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Ketik <code class="bg-rose-100 text-rose-700 px-1.5 py-0.5 rounded">HAPUS</code> untuk konfirmasi</label>
                <input type="text" name="confirm_word" required
                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm uppercase focus:ring-2 focus:ring-rose-500 focus:border-rose-500"
                    placeholder="HAPUS">
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('deleteAttendanceModal')"
                    class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold">Batal</button>
                <button type="submit"
                    class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold">Ya, Hapus Permanen</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Konfirmasi Bersihkan Temp & Log --}}
<div id="deleteTempModal" class="fixed inset-0 z-[120] hidden items-center justify-center bg-slate-900/60 p-4">
    <div class="bg-white rounded-2xl max-w-md w-full shadow-2xl border border-slate-200 overflow-hidden">
        <div class="bg-amber-600 text-white px-5 py-4 flex items-center justify-between">
            <h3 class="font-bold text-sm flex items-center gap-2">
                <span class="material-symbols-outlined text-lg">cleaning_services</span>
                <span>Konfirmasi Bersihkan Temp &amp; Log</span>
            </h3>
            <button type="button" onclick="closeModal('deleteTempModal')" class="text-white/80 hover:text-white">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>
        <form method="POST" action="{{ route('superadmin.backup.cleanup-temp') }}" class="p-5 space-y-4">
            @csrf
            <label class="flex items-center gap-2 text-xs font-semibold text-slate-700">
                <input type="checkbox" name="clear_laravel_log" value="1" checked class="rounded border-slate-300 text-amber-600">
                <span>Kosongkan juga file <code>storage/logs/laravel.log</code></span>
            </label>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Password Akun SuperAdmin</label>
                <input type="password" name="password" required autocomplete="current-password"
                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-amber-500 focus:border-amber-500"
                    placeholder="Masukkan password Anda...">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Ketik <code class="bg-amber-100 text-amber-800 px-1.5 py-0.5 rounded">HAPUS</code> untuk konfirmasi</label>
                <input type="text" name="confirm_word" required
                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm uppercase focus:ring-2 focus:ring-amber-500 focus:border-amber-500"
                    placeholder="HAPUS">
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('deleteTempModal')"
                    class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold">Batal</button>
                <button type="submit"
                    class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold">Bersihkan Sekarang</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    const previewUrl = '{{ route("superadmin.backup.preview") }}';
    const archiveBaseUrl = '{{ route("superadmin.backup.archive") }}';
    const csrfToken = '{{ csrf_token() }}';

    const presetEl = document.getElementById('cleanupPreset');
    const fromEl = document.getElementById('cleanupFromMonth');
    const toEl = document.getElementById('cleanupToMonth');
    const fromWrap = document.getElementById('fromMonthWrapper');
    const toWrap = document.getElementById('toMonthWrapper');
    const previewBox = document.getElementById('previewResultBox');
    const btnZip = document.getElementById('btnDownloadZip');
    const btnDel = document.getElementById('btnOpenDeleteModal');

    let lastPreviewData = null;

    function toggleCustomInputs() {
        const isCustom = presetEl.value === 'custom';
        fromWrap.classList.toggle('opacity-50', !isCustom);
        toWrap.classList.toggle('opacity-50', !isCustom);
        fromEl.disabled = !isCustom;
        toEl.disabled = !isCustom;
    }
    presetEl.addEventListener('change', toggleCustomInputs);
    toggleCustomInputs();

    window.openModal = function (id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.remove('hidden');
        el.classList.add('flex');
    };
    window.closeModal = function (id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.add('hidden');
        el.classList.remove('flex');
    };

    async function runPreview() {
        const payload = {
            preset: presetEl.value,
            from_month: presetEl.value === 'custom' ? (fromEl.value || null) : null,
            to_month: presetEl.value === 'custom' ? (toEl.value || null) : null
        };

        const btn = document.getElementById('btnPreviewCleanup');
        btn.disabled = true;
        try {
            const res = await fetch(previewUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.message || 'Gagal menghitung estimasi.');

            lastPreviewData = { payload, data };
            previewBox.classList.remove('hidden');
            document.getElementById('previewRangeBadge').textContent = data.range.label;
            document.getElementById('previewFolders').textContent = data.preview.folders_count + ' folder';
            document.getElementById('previewFiles').textContent = data.preview.files_count.toLocaleString('id-ID') + ' file';
            document.getElementById('previewSize').textContent = data.preview.size_human;

            const hasFiles = data.preview.files_count > 0;
            document.getElementById('previewEmptyHint').classList.toggle('hidden', hasFiles);
            btnZip.classList.toggle('hidden', !hasFiles);
            btnDel.classList.toggle('hidden', !hasFiles);

            if (hasFiles) {
                const params = new URLSearchParams();
                params.set('preset', payload.preset);
                if (payload.from_month) params.set('from_month', payload.from_month);
                if (payload.to_month) params.set('to_month', payload.to_month);
                btnZip.href = `${archiveBaseUrl}?${params.toString()}`;
            }
        } catch (err) {
            if (typeof showToast === 'function') showToast(err.message, 'error');
        } finally {
            btn.disabled = false;
        }
    }

    document.getElementById('btnPreviewCleanup').addEventListener('click', runPreview);

    window.selectSingleMonth = function (ym) {
        presetEl.value = 'custom';
        toggleCustomInputs();
        fromEl.value = ym;
        toEl.value = ym;
        runPreview();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    };

    btnDel.addEventListener('click', function () {
        if (!lastPreviewData) return;
        const { payload, data } = lastPreviewData;
        document.getElementById('modalPreset').value = payload.preset || 'custom';
        document.getElementById('modalFromMonth').value = payload.from_month || '';
        document.getElementById('modalToMonth').value = payload.to_month || '';
        document.getElementById('modalDeleteSummary').textContent =
            `Rentang ${data.range.label}: ${data.preview.files_count.toLocaleString('id-ID')} foto (${data.preview.folders_count} folder tanggal, ${data.preview.size_human}) akan dihapus permanen.`;
        openModal('deleteAttendanceModal');
    });

    document.getElementById('btnOpenTempModal').addEventListener('click', function () {
        openModal('deleteTempModal');
    });
</script>
@endpush
@endsection
