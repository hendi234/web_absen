

<?php $__env->startSection('title', 'Rekap Absensi Harian'); ?>

<?php
/** @var \App\Models\User $authUser */
$authUser = auth()->user();
if ($authUser->isSuperAdmin()) {
$routePrefix = 'superadmin.';
} elseif ($authUser->id_roles == 3) {
$routePrefix = 'management.';
} else {
$routePrefix = 'admin.';
}

$currentQuery = request()->query();
$currentSortBy = $currentQuery['sort_by'] ?? 'nama';
$currentSortOrder = $currentQuery['sort_order'] ?? 'asc';

$sortOrderNama = ($currentSortBy == 'nama' && $currentSortOrder == 'asc') ? 'desc' : 'asc';
$sortOrderCreated = ($currentSortBy == 'created_at' && $currentSortOrder == 'asc') ? 'desc' : 'asc';

$urlSortNama = route($routePrefix . 'absensi.index', array_merge($currentQuery, [
'sort_by' => 'nama',
'sort_order' => $sortOrderNama,
]));
$urlSortTanggal = route($routePrefix . 'absensi.index', array_merge($currentQuery, [
'sort_by' => 'created_at',
'sort_order' => $sortOrderCreated,
]));
?>

<?php $__env->startPush('styles'); ?>
<style>
    .pagination {
        display: flex;
        justify-content: center;
        gap: 0.25rem;
        flex-wrap: wrap;
    }

    .pagination .page-item .page-link {
        padding: 0.375rem 0.75rem;
        border-radius: 0.5rem;
        color: #4b5563;
        transition: all 0.2s;
        font-size: 0.875rem;
    }

    .pagination .page-item.active .page-link {
        background: #047857;
        color: white;
    }

    .pagination .page-item .page-link:hover {
        background: #ecfdf5;
        color: #065f46;
    }

    @media (max-width: 640px) {
        .pagination .page-item .page-link {
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
        }
    }
</style>
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
<input type="hidden" id="session-success" value="<?php echo e(session('success')); ?>">
<input type="hidden" id="session-error" value="<?php echo e(session('error')); ?>">

<div class="w-full space-y-5">

    
    <div
        class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-emerald-800 via-emerald-700 to-teal-700 p-6 md:p-7 text-white shadow-md">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-start md:items-center gap-4">
                <div
                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/15 backdrop-blur-sm">
                    <span class="material-symbols-outlined text-2xl text-white">fact_check</span>
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-xl md:text-2xl font-bold tracking-tight">Rekap Absensi Harian</h1>
                        <span
                            class="rounded-full bg-white/20 px-3 py-0.5 text-[11px] font-bold uppercase tracking-wider text-emerald-50 backdrop-blur-sm">
                            <?php echo e(number_format($absensis->total())); ?> DATA
                        </span>
                    </div>
                    <p class="mt-1 text-sm text-emerald-100">
                        Menampilkan data kehadiran &amp; Time Off (cuti/izin) karyawan beserta export laporan Excel.
                    </p>
                </div>
            </div>

            <div class="shrink-0 flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                <?php if(\Illuminate\Support\Facades\Route::has($routePrefix . 'absensi.import-fingerspot')): ?>
                <button type="button" onclick="openImportModal()"
                    class="inline-flex items-center gap-2 rounded-xl bg-emerald-950/35 border border-white/25 px-4 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-emerald-950/55 transition cursor-pointer w-full sm:w-auto justify-center backdrop-blur-sm">
                    <span class="material-symbols-outlined text-base">upload_file</span>
                    Import Finger Spot
                </button>
                <?php endif; ?>
                <button type="button" onclick="openExportModal()"
                    class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-emerald-800 shadow-sm hover:bg-emerald-50 transition cursor-pointer w-full sm:w-auto justify-center">
                    <span class="material-symbols-outlined text-base">file_download</span>
                    Export Excel
                </button>
            </div>
        </div>
    </div>

    
    <?php if(session('fingerspot_import_summary')): ?>
    <?php $imp = session('fingerspot_import_summary'); ?>
    <div class="bg-white rounded-2xl p-5 border border-emerald-200 shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2.5">
                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700">
                    <span class="material-symbols-outlined text-xl">fingerprint</span>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-gray-800">Ringkasan Hasil Import Finger Spot</h2>
                    <p class="text-xs text-gray-500">Total <?php echo e($imp['total_rows']); ?> baris data dibaca dari file Excel.</p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            <div class="rounded-xl bg-emerald-50 border border-emerald-100 p-3">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-emerald-700">Berhasil</p>
                <p class="text-xl font-bold text-emerald-800 mt-0.5"><?php echo e($imp['success_total']); ?></p>
                <p class="text-[11px] text-emerald-600"><?php echo e($imp['success_in']); ?> Masuk &bull; <?php echo e($imp['success_out']); ?> Pulang</p>
            </div>
            <div class="rounded-xl bg-amber-50 border border-amber-100 p-3">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-amber-700">Dilewati (Duplikat)</p>
                <p class="text-xl font-bold text-amber-800 mt-0.5"><?php echo e($imp['skipped_duplicate']); ?></p>
                <p class="text-[11px] text-amber-600">Sudah pernah tercatat</p>
            </div>
            <div class="rounded-xl bg-sky-50 border border-sky-100 p-3">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-sky-700">Dilewati (Debounce 5m)</p>
                <p class="text-xl font-bold text-sky-800 mt-0.5"><?php echo e($imp['skipped_debounce']); ?></p>
                <p class="text-[11px] text-sky-600">Scan ganda beruntun</p>
            </div>
            <div class="rounded-xl bg-rose-50 border border-rose-100 p-3">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-rose-700">Gagal</p>
                <p class="text-xl font-bold text-rose-800 mt-0.5"><?php echo e($imp['failed_count']); ?></p>
                <p class="text-[11px] text-rose-600">Perlu dicek ulang</p>
            </div>
        </div>

        <?php if(!empty($imp['failed_rows'])): ?>
        <div class="overflow-x-auto rounded-xl border border-rose-100">
            <table class="min-w-full divide-y divide-rose-100 text-xs">
                <thead class="bg-rose-50/70 text-rose-800">
                    <tr>
                        <th class="px-3 py-2 text-left font-bold">Baris</th>
                        <th class="px-3 py-2 text-left font-bold">PIN / NIP</th>
                        <th class="px-3 py-2 text-left font-bold">Nama di Excel</th>
                        <th class="px-3 py-2 text-left font-bold">Alasan Gagal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    <?php $__currentLoopData = array_slice($imp['failed_rows'], 0, 50); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $fail): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                        <td class="px-3 py-2 font-mono text-gray-600">#<?php echo e($fail['row']); ?></td>
                        <td class="px-3 py-2 font-semibold text-gray-800"><?php echo e($fail['identifier']); ?></td>
                        <td class="px-3 py-2 text-gray-700"><?php echo e($fail['name']); ?></td>
                        <td class="px-3 py-2 text-rose-600"><?php echo e($fail['reason']); ?></td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tbody>
            </table>
            <?php if(count($imp['failed_rows']) > 50): ?>
            <p class="px-3 py-2 text-[11px] text-gray-500 bg-gray-50">Menampilkan 50 dari <?php echo e(count($imp['failed_rows'])); ?> baris gagal.</p>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    
    <div class="bg-white rounded-2xl p-4 md:p-5 border border-gray-200/80 shadow-sm">
        <form action="<?php echo e(route($routePrefix . 'absensi.index')); ?>" method="GET"
            class="flex flex-col sm:flex-row flex-wrap items-end gap-3">
            <input type="hidden" name="sort_by" value="<?php echo e(request('sort_by', 'nama')); ?>">
            <input type="hidden" name="sort_order" value="<?php echo e(request('sort_order', 'asc')); ?>">

            <div class="w-full sm:w-auto">
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1">Dari</label>
                <input type="date" name="from" value="<?php echo e(request('from', $from)); ?>"
                    class="border border-gray-200 rounded-xl px-3 py-2 text-xs sm:text-sm text-gray-700 w-full sm:w-auto focus:border-emerald-500 focus:outline-none">
            </div>

            <div class="w-full sm:w-auto">
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1">Sampai</label>
                <input type="date" name="to" value="<?php echo e(request('to', $to)); ?>"
                    class="border border-gray-200 rounded-xl px-3 py-2 text-xs sm:text-sm text-gray-700 w-full sm:w-auto focus:border-emerald-500 focus:outline-none">
            </div>

            <div class="w-full sm:w-auto">
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1">Jenis</label>
                <select name="jenis"
                    class="border border-gray-200 rounded-xl px-3 py-2 text-xs sm:text-sm text-gray-700 w-full sm:w-auto bg-white focus:border-emerald-500 focus:outline-none">
                    <option value="all" <?php echo e(request('jenis', 'all' )==='all' ? 'selected' : ''); ?>>Semua Data</option>
                    <option value="hadir" <?php echo e(request('jenis')==='hadir' ? 'selected' : ''); ?>>Hadir (Absen)</option>
                    <option value="time_off" <?php echo e(request('jenis')==='time_off' ? 'selected' : ''); ?>>Time Off (Cuti/Izin)
                    </option>
                </select>
            </div>

            <div class="flex-1 w-full sm:w-auto min-w-[160px]">
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1">Cari</label>
                <input type="text" name="search" placeholder="NIP/Nama..." value="<?php echo e(request('search')); ?>"
                    class="border border-gray-200 bg-gray-50/70 rounded-xl px-3.5 py-2 text-xs sm:text-sm text-gray-700 w-full focus:border-emerald-500 focus:bg-white focus:outline-none">
            </div>

            <div class="flex gap-2 w-full sm:w-auto">
                <button type="submit"
                    class="flex-1 sm:flex-none bg-emerald-700 text-white px-5 py-2 rounded-xl hover:bg-emerald-800 transition text-xs sm:text-sm font-bold cursor-pointer">
                    Filter
                </button>
                <a href="<?php echo e(route($routePrefix . 'absensi.index')); ?>"
                    class="flex-1 sm:flex-none bg-white border border-gray-200 text-gray-700 px-4 py-2 rounded-xl hover:bg-gray-50 transition text-xs sm:text-sm font-bold text-center">
                    Reset
                </a>
            </div>
        </form>
    </div>

    
    <div class="bg-white rounded-2xl border border-gray-200/80 shadow-sm overflow-hidden w-full">
        <div class="px-5 py-3.5 border-b border-gray-100 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="h-2.5 w-2.5 rounded-full bg-emerald-600"></span>
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-gray-800">Daftar Rekap Kehadiran</h2>
            </div>
            <span class="text-xs text-gray-500 font-medium">Total: <?php echo e($absensis->total()); ?> data</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs sm:text-sm text-left">
                <thead>
                    <tr class="bg-emerald-800 text-white">
                        <th class="py-3.5 px-3 font-bold text-[11px] uppercase tracking-wider hidden sm:table-cell">#
                        </th>
                        <th class="py-3.5 px-3 font-bold text-[11px] uppercase tracking-wider hidden md:table-cell">NIP
                        </th>
                        <th class="py-3.5 px-3 font-bold text-[11px] uppercase tracking-wider">
                            <a href="<?php echo e($urlSortNama); ?>"
                                class="inline-flex items-center gap-1 hover:text-emerald-200 transition">
                                Nama
                                <?php if($currentSortBy == 'nama'): ?>
                                <span class="material-symbols-outlined text-sm">
                                    <?php echo e($currentSortOrder == 'asc' ? 'arrow_upward' : 'arrow_downward'); ?>

                                </span>
                                <?php else: ?>
                                <span class="material-symbols-outlined text-sm opacity-60">unfold_more</span>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th class="py-3.5 px-3 font-bold text-[11px] uppercase tracking-wider hidden md:table-cell">
                            Jabatan</th>
                        <th class="py-3.5 px-3 font-bold text-[11px] uppercase tracking-wider hidden lg:table-cell">
                            Cabang</th>
                        <th class="py-3.5 px-3 font-bold text-[11px] uppercase tracking-wider hidden xl:table-cell">
                            Shift</th>
                        <th class="py-3.5 px-3 font-bold text-[11px] uppercase tracking-wider">
                            <a href="<?php echo e($urlSortTanggal); ?>"
                                class="inline-flex items-center gap-1 hover:text-emerald-200 transition">
                                Tanggal
                                <?php if($currentSortBy == 'created_at'): ?>
                                <span class="material-symbols-outlined text-sm">
                                    <?php echo e($currentSortOrder == 'asc' ? 'arrow_upward' : 'arrow_downward'); ?>

                                </span>
                                <?php else: ?>
                                <span class="material-symbols-outlined text-sm opacity-60">unfold_more</span>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th class="py-3.5 px-3 font-bold text-[11px] uppercase tracking-wider">Masuk</th>
                        <th class="py-3.5 px-3 font-bold text-[11px] uppercase tracking-wider">Pulang</th>
                        <th class="py-3.5 px-3 font-bold text-[11px] uppercase tracking-wider hidden lg:table-cell">
                            Durasi</th>
                        <th class="py-3.5 px-3 font-bold text-[11px] uppercase tracking-wider">Status</th>
                        <th class="py-3.5 px-3 font-bold text-[11px] uppercase tracking-wider text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    <?php $__empty_1 = true; $__currentLoopData = $absensis; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $absensi): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr
                        class="<?php echo e($absensi->is_full_day_time_off ? 'bg-amber-50/40 hover:bg-amber-50/80' : 'hover:bg-emerald-50/30'); ?> transition-colors">
                        <td class="py-3 px-3 text-gray-500 hidden sm:table-cell"><?php echo e($absensis->firstItem() + $index); ?>

                        </td>
                        <td class="py-3 px-3 font-medium text-gray-800 hidden md:table-cell"><?php echo e($absensi->nip); ?></td>
                        <td class="py-3 px-3 font-bold text-gray-800">
                            <div class="max-w-[150px] sm:max-w-[200px] lg:max-w-[240px] truncate"
                                title="<?php echo e($absensi->nama_karyawan); ?>">
                                <?php echo e($absensi->nama_karyawan); ?>

                            </div>
                        </td>
                        <td class="py-3 px-3 text-gray-600 hidden md:table-cell">
                            <div class="max-w-[100px] lg:max-w-[140px] truncate" title="<?php echo e($absensi->jabatan); ?>">
                                <?php echo e($absensi->jabatan); ?>

                            </div>
                        </td>
                        <td class="py-3 px-3 text-gray-600 hidden lg:table-cell">
                            <div class="max-w-[120px] truncate" title="<?php echo e($absensi->cabang_name); ?>">
                                <?php echo e($absensi->cabang_name); ?>

                            </div>
                        </td>
                        <td class="py-3 px-3 text-gray-600 hidden xl:table-cell">
                            <span
                                class="px-2 py-1 bg-emerald-50 text-emerald-800 text-[10px] font-semibold rounded-lg border border-emerald-200/70 whitespace-nowrap">
                                <?php echo e($absensi->shift_name); ?>

                            </span>
                        </td>
                        <td class="py-3 px-3 text-gray-600 whitespace-nowrap"><?php echo e($absensi->tanggal_absen); ?></td>
                        <td class="py-3 px-3 text-gray-700 font-medium whitespace-nowrap"><?php echo e($absensi->waktu_masuk); ?>

                        </td>
                        <td class="py-3 px-3 text-gray-700 font-medium whitespace-nowrap"><?php echo e($absensi->waktu_keluar); ?>

                        </td>
                        <td class="py-3 px-3 text-gray-600 whitespace-nowrap hidden lg:table-cell"><?php echo e($absensi->durasi_kerja); ?></td>
                        <td class="py-3 px-3 whitespace-nowrap">
                            <?php if($absensi->status_tipe === 'time_off' || $absensi->status_tipe === 'izin'): ?>
                            <span
                                class="inline-flex items-center gap-1 px-2 py-0.5 bg-amber-100 text-amber-800 text-[10px] font-bold rounded-md border border-amber-200">
                                <span class="material-symbols-outlined text-xs">
                                    <?php echo e($absensi->status_tipe === 'time_off' ? 'event_busy' : 'schedule'); ?>

                                </span>
                                <?php echo e($absensi->status_ringkas); ?>

                            </span>
                            <?php elseif($absensi->status_tipe === 'terlambat'): ?>
                            <span
                                class="inline-flex items-center px-2 py-0.5 bg-rose-100 text-rose-700 text-[10px] font-bold rounded-md">
                                <?php echo e($absensi->status_ringkas); ?>

                            </span>
                            <?php elseif($absensi->status_tipe === 'pulang_cepat'): ?>
                            <span
                                class="inline-flex items-center px-2 py-0.5 bg-amber-100 text-amber-800 text-[10px] font-bold rounded-md">
                                <?php echo e($absensi->status_ringkas); ?>

                            </span>
                            <?php elseif($absensi->status_tipe === 'tepat_waktu'): ?>
                            <span
                                class="inline-flex items-center px-2 py-0.5 bg-emerald-100 text-emerald-800 text-[10px] font-bold rounded-md">
                                Tepat Waktu
                            </span>
                            <?php else: ?>
                            <span class="text-xs text-gray-400"><?php echo e($absensi->status_ringkas); ?></span>
                            <?php endif; ?>

                            <?php if($absensi->is_out_of_radius): ?>
                            <div class="mt-1">
                                <?php if($absensi->approval_status === 'pending'): ?>
                                <span class="inline-flex items-center px-2 py-0.5 bg-amber-100 text-amber-800 text-[10px] font-bold rounded-md border border-amber-200">
                                    Menunggu ACC Luar Radius
                                </span>
                                <?php elseif($absensi->approval_status === 'rejected'): ?>
                                <span class="inline-flex items-center px-2 py-0.5 bg-rose-100 text-rose-700 text-[10px] font-bold rounded-md border border-rose-200"
                                    title="<?php echo e($absensi->rejection_reason); ?>">
                                    Luar Radius Ditolak
                                </span>
                                <?php else: ?>
                                <span class="inline-flex items-center px-2 py-0.5 bg-teal-50 text-teal-700 text-[10px] font-bold rounded-md border border-teal-200">
                                    Luar Radius Disetujui
                                </span>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>
                        </td>
                        <td class="py-3 px-3">
                            <div class="flex items-center justify-center gap-1.5">
                                <a href="<?php echo e(route($routePrefix . 'absensi.show', $absensi->id)); ?>"
                                    class="p-1.5 rounded-xl border border-gray-200 bg-white hover:bg-emerald-50 hover:border-emerald-300 text-emerald-700 transition"
                                    title="Detail">
                                    <span class="material-symbols-outlined text-base block">visibility</span>
                                </a>
                                <button type="button"
                                    class="p-1.5 rounded-xl border border-red-200 bg-red-50 hover:bg-red-100 text-red-600 transition cursor-pointer"
                                    title="Hapus" data-id="<?php echo e($absensi->id); ?>" onclick="confirmDelete(this)">
                                    <span class="material-symbols-outlined text-base block">delete</span>
                                </button>
                                <form id="delete-form-<?php echo e($absensi->id); ?>"
                                    action="<?php echo e(route($routePrefix . 'absensi.destroy', $absensi->id)); ?>" method="POST"
                                    class="hidden">
                                    <?php echo csrf_field(); ?>
                                    <?php echo method_field('DELETE'); ?>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="12" class="py-10 text-center text-gray-400">
                            <span class="material-symbols-outlined text-4xl block mb-2">inbox</span>
                            Tidak ada data absensi
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if($absensis->hasPages()): ?>
        <div class="px-5 py-3.5 border-t border-gray-100 bg-gray-50/40">
            <?php echo e($absensis->appends(request()->query())->links()); ?>

        </div>
        <?php endif; ?>
    </div>
</div>


<div id="exportModal"
    class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 backdrop-blur-xs hidden">
    <div class="bg-white rounded-3xl p-5 sm:p-6 lg:p-8 max-w-2xl w-full mx-4 shadow-2xl border border-emerald-100 transform transition-all duration-300 scale-95 opacity-0 max-h-[90vh] overflow-y-auto"
        id="exportModalContent">
        <div class="flex items-center justify-between border-b border-gray-100 pb-4 mb-6">
            <div>
                <h2 class="text-lg sm:text-xl font-black text-gray-800 flex items-center gap-2">
                    <span class="material-symbols-outlined text-emerald-700">table_view</span>
                    Export Excel Rekap Absensi
                </h2>
                <p class="text-xs text-gray-500 mt-0.5">Pilih rentang tanggal, divisi, kolom, dan opsi proteksi file.
                </p>
            </div>
            <button type="button" onclick="closeExportModal()"
                class="p-2 rounded-xl hover:bg-gray-100 text-gray-500 transition cursor-pointer">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <form action="<?php echo e(route($routePrefix . 'absensi.export')); ?>" method="POST" id="exportForm">
            <?php echo csrf_field(); ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">Dari
                        Tanggal</label>
                    <input type="date" name="from_date" value="<?php echo e(request('from', $from)); ?>"
                        class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:border-emerald-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">Sampai
                        Tanggal</label>
                    <input type="date" name="to_date" value="<?php echo e(request('to', $to)); ?>"
                        class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:border-emerald-500 focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">Jenis</label>
                    <select name="jenis" id="exportJenis"
                        class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm bg-white focus:border-emerald-500 focus:outline-none">
                        <option value="all" <?php echo e(request('jenis', $jenis ?? 'all' )==='all' ? 'selected' : ''); ?>>Semua
                            Data</option>
                        <option value="hadir" <?php echo e(request('jenis', $jenis ?? 'all' )==='hadir' ? 'selected' : ''); ?>>Hadir
                            (Absen)</option>
                        <option value="time_off" <?php echo e(request('jenis', $jenis ?? 'all' )==='time_off' ? 'selected' : ''); ?>>Time Off (Cuti/Izin)</option>
                    </select>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <span class="text-xs font-bold uppercase tracking-wider text-gray-700">Divisi (Bisa
                            Beberapa)</span>
                        <div class="flex items-center gap-2 text-xs">
                            <button type="button" onclick="toggleAllDivisions(true)"
                                class="text-emerald-700 hover:underline font-bold cursor-pointer">Pilih Semua</button>
                            <span class="text-gray-300">|</span>
                            <button type="button" onclick="toggleAllDivisions(false)"
                                class="text-gray-500 hover:underline font-semibold cursor-pointer">Reset</button>
                        </div>
                    </div>
                    <div
                        class="border border-gray-200 rounded-xl p-2.5 bg-gray-50/80 max-h-28 overflow-y-auto space-y-1.5">
                        <?php $__empty_1 = true; $__currentLoopData = $divisions ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $div): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <div
                            class="flex items-center gap-2 text-xs sm:text-sm text-gray-700 hover:text-emerald-700 select-none">
                            <input type="checkbox" id="export_div_<?php echo e($div->id); ?>" name="divisions[]"
                                value="<?php echo e($div->id); ?>"
                                class="export-division-checkbox w-4 h-4 rounded border-gray-300 text-emerald-700 focus:ring-emerald-600 cursor-pointer shrink-0">
                            <label for="export_div_<?php echo e($div->id); ?>" class="cursor-pointer flex-1"><?php echo e($div->name); ?></label>
                        </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <p class="text-xs text-gray-400">Data divisi tidak tersedia.</p>
                        <?php endif; ?>
                    </div>
                    <p class="text-[11px] text-gray-500 mt-1">Jika tidak dicentang, semua divisi akan diexport.</p>
                </div>
            </div>

            <div class="mb-6">
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">Pilih Kolom yang
                    Diexport</label>
                <div
                    class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2 bg-gray-50/80 p-4 rounded-xl border border-gray-200 max-h-60 overflow-y-auto">
                    <?php
                    $availableColumns = [
                    'nip' => 'NIP',
                    'nama' => 'Nama Karyawan',
                    'jabatan' => 'Jabatan',
                    'divisi' => 'Divisi',
                    'cabang' => 'Cabang',
                    'shift' => 'Shift Kerja',
                    'tanggal' => 'Tanggal Absen',
                    'waktu_masuk' => 'Waktu Masuk',
                    'is_terlambat' => 'Keterlambatan',
                    'waktu_keluar' => 'Waktu Pulang',
                    'is_pulang_cepat' => 'Pulang Cepat',
                    'foto_masuk' => 'Foto Masuk',
                    'foto_keluar' => 'Foto Pulang',
                    'durasi' => 'Durasi Kerja',
                    'keterangan_masuk' => 'Keterangan Masuk',
                    'keterangan_keluar' => 'Keterangan Pulang',
                    'nama_jalan_masuk' => 'Alamat Masuk',
                    'nama_jalan_keluar' => 'Alamat Pulang',
                    'status' => 'Status',
                    'approve_by' => 'Di Approve Oleh',
                    ];
                    $defaultColumns = [
                    'nip', 'nama', 'jabatan', 'divisi', 'cabang', 'shift', 'tanggal',
                    'waktu_masuk', 'is_terlambat', 'waktu_keluar', 'is_pulang_cepat',
                    'durasi', 'keterangan_masuk', 'keterangan_keluar', 'nama_jalan_masuk',
                    'nama_jalan_keluar',
                    ];
                    ?>
                    <?php $__currentLoopData = $availableColumns; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <label
                        class="flex items-center gap-2 text-xs sm:text-sm text-gray-700 hover:text-emerald-700 cursor-pointer">
                        <input type="checkbox" name="columns[]" value="<?php echo e($key); ?>" <?php echo e(in_array($key, $defaultColumns)
                            ? 'checked' : ''); ?>

                            class="w-4 h-4 rounded border-gray-300 text-emerald-700 focus:ring-emerald-600">
                        <?php echo e($label); ?>

                    </label>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
                <p class="text-xs text-emerald-700 mt-2 font-semibold">
                    Tips: Kolom Foto akan otomatis di-resize jadi thumbnail. Semakin banyak foto = file semakin besar.
                </p>
                <p class="text-xs text-gray-500 mt-1">
                    Kolom Alamat bisa diklik ke Google Maps.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
                <label class="flex items-center gap-2 text-xs sm:text-sm text-gray-700 cursor-pointer">
                    <input type="checkbox" name="protect_sheet" value="1" checked
                        class="w-4 h-4 rounded border-gray-300 text-emerald-700 focus:ring-emerald-600">
                    Proteksi Sheet (Read-Only)
                </label>
                <label class="flex items-center gap-2 text-xs sm:text-sm text-gray-700 cursor-pointer">
                    <input type="checkbox" name="protect_structure" value="1" checked
                        class="w-4 h-4 rounded border-gray-300 text-emerald-700 focus:ring-emerald-600">
                    Proteksi Struktur
                </label>
            </div>

            <div class="flex flex-col sm:flex-row gap-3 pt-4 border-t border-gray-100">
                <button type="submit" id="btnDownloadExcel"
                    class="flex-1 px-6 py-3 bg-emerald-700 hover:bg-emerald-800 text-white font-bold rounded-xl transition flex items-center justify-center gap-2 cursor-pointer">
                    <span class="material-symbols-outlined text-base">file_download</span>
                    Download Excel
                </button>
                <button type="button" onclick="closeExportModal()"
                    class="flex-1 sm:flex-none px-6 py-3 bg-gray-100 text-gray-700 font-bold rounded-xl hover:bg-gray-200 transition cursor-pointer">
                    Batal
                </button>
            </div>
        </form>
    </div>
</div>

<?php $__env->startPush('scripts'); ?>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    const sessionSuccess = document.getElementById('session-success')?.value;
    const sessionError = document.getElementById('session-error')?.value;

    function confirmDelete(element) {
        const id = element.getAttribute('data-id');

        Swal.fire({
            title: 'Yakin ingin menghapus?',
            text: "Data absensi ini akan dihapus permanen!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Ya, hapus!',
            cancelButtonText: 'Batal',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById(`delete-form-${id}`).submit();
            }
        });
    }

    if (sessionSuccess) {
        Swal.fire({
            icon: 'success',
            title: 'Berhasil!',
            text: sessionSuccess,
            timer: 4000,
            showConfirmButton: false,
            toast: true,
            position: 'top-end',
            background: '#ecfdf5',
            color: '#065f46',
            iconColor: '#059669'
        });
    }

    if (sessionError) {
        Swal.fire({
            icon: 'error',
            title: 'Gagal!',
            text: sessionError,
            timer: 4000,
            showConfirmButton: false,
            toast: true,
            position: 'top-end',
            background: '#fef2f2',
            color: '#991b1b',
            iconColor: '#ef4444'
        });
    }

    function toggleAllDivisions(checked) {
        document.querySelectorAll('.export-division-checkbox').forEach(cb => {
            cb.checked = checked;
        });
    }

    function openExportModal() {
        const modal = document.getElementById('exportModal');
        const content = document.getElementById('exportModalContent');
        modal.classList.remove('hidden');
        setTimeout(() => {
            content.classList.remove('scale-95', 'opacity-0');
            content.classList.add('scale-100', 'opacity-100');
        }, 50);
    }

    function closeExportModal() {
        const modal = document.getElementById('exportModal');
        const content = document.getElementById('exportModalContent');
        content.classList.remove('scale-100', 'opacity-100');
        content.classList.add('scale-95', 'opacity-0');
        setTimeout(() => {
            modal.classList.add('hidden');
        }, 300);
    }

    document.getElementById('exportModal').addEventListener('click', function (e) {
        if (e.target === this) {
            closeExportModal();
        }
    });

    document.getElementById('exportForm').addEventListener('submit', async function (e) {
        e.preventDefault();

        Swal.fire({
            title: 'Sedang Memproses...',
            html: 'Mohon tunggu, file Excel sedang dibuat.<br><small class="text-slate-500">Jika menyertakan foto, proses akan memakan waktu lebih lama.</small>',
            allowOutsideClick: false,
            allowEscapeKey: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        const btn = document.getElementById('btnDownloadExcel');
        const originalHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="material-symbols-outlined text-base animate-spin">refresh</span> Memproses...';
        btn.classList.add('opacity-70', 'cursor-not-allowed');

        try {
            const formData = new FormData(this);
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || formData.get('_token');

            const response = await fetch(this.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken,
                },
            });

            if (response.redirected) {
                throw new Error('Tidak ada data untuk diexport. Coba ubah filter tanggal, jenis, atau divisi.');
            }

            if (!response.ok) {
                throw new Error('Export gagal. Status: ' + response.status);
            }

            const disposition = response.headers.get('content-disposition') || '';
            let filename = 'Absensi_Harian_' + new Date().toISOString().slice(0, 10) + '.xlsx';
            const match = disposition.match(/filename[^;=\n]*=((['"]).*?\2|[^;\n]*)/);
            if (match && match[1]) {
                filename = match[1].replace(/['"]/g, '').trim();
            }

            const blob = await response.blob();

            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = filename;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);

            setTimeout(() => window.URL.revokeObjectURL(url), 1000);

            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: 'File Excel sudah di-download.',
                timer: 2500,
                showConfirmButton: false,
                toast: true,
                position: 'top-end',
                background: '#ecfdf5',
                color: '#065f46',
                iconColor: '#059669'
            });

            setTimeout(() => closeExportModal(), 500);

        } catch (error) {
            Swal.fire({
                icon: 'error',
                title: 'Export Gagal',
                text: error.message || 'Terjadi kesalahan saat export.',
                confirmButtonColor: '#dc2626',
            });
        } finally {
            btn.disabled = false;
            btn.innerHTML = originalHtml;
            btn.classList.remove('opacity-70', 'cursor-not-allowed');
        }
    });

    function openImportModal() {
        const modal = document.getElementById('importFingerSpotModal');
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
    }

    function closeImportModal() {
        const modal = document.getElementById('importFingerSpotModal');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    }
</script>
<?php $__env->stopPush(); ?>


<?php if(\Illuminate\Support\Facades\Route::has($routePrefix . 'absensi.import-fingerspot')): ?>
<div id="importFingerSpotModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg overflow-hidden">
        <div class="bg-gradient-to-r from-emerald-800 to-teal-700 px-6 py-4 flex items-center justify-between text-white">
            <div class="flex items-center gap-2.5">
                <span class="material-symbols-outlined">fingerprint</span>
                <h3 class="text-base font-bold">Import Excel Mesin Finger Spot</h3>
            </div>
            <button type="button" onclick="closeImportModal()" class="text-white/80 hover:text-white cursor-pointer">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <form action="<?php echo e(route($routePrefix . 'absensi.import-fingerspot')); ?>" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
            <?php echo csrf_field(); ?>

            <div class="rounded-xl bg-emerald-50 border border-emerald-100 p-3.5 text-xs text-emerald-800 space-y-1.5">
                <p class="font-bold">Format yang didukung otomatis:</p>
                <ul class="list-disc pl-4 space-y-0.5 text-emerald-700">
                    <li><strong>Rekap Harian</strong>: kolom <code>PIN/NIP</code>, <code>Tanggal</code>, <code>Jam Masuk</code>, <code>Jam Pulang</code>.</li>
                    <li><strong>Raw Scan Log</strong>: kolom <code>PIN/NIP</code>, <code>Tanggal</code>, <code>Jam</code> (atau <code>Waktu Scan</code>), opsional <code>Status (In/Out)</code>.</li>
                    <li>Pencocokan otomatis via <strong>Finger ID</strong> dengan fallback ke <strong>NIP</strong>, mendukung shift malam, debounce 5 menit, dan aman dari duplikasi upload ulang.</li>
                </ul>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                    Pilih File Excel (.xlsx / .xls / .csv) <span class="text-rose-500">*</span>
                </label>
                <input type="file" name="file" accept=".xlsx,.xls,.csv" required
                    class="block w-full text-sm text-gray-700 border border-gray-200 rounded-xl cursor-pointer bg-gray-50 p-2.5 focus:outline-none focus:border-emerald-500">
                <p class="text-[11px] text-gray-400 mt-1">Ukuran maksimal file 10 MB.</p>
            </div>

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-2.5 pt-2 border-t border-gray-100">
                <?php if(\Illuminate\Support\Facades\Route::has($routePrefix . 'absensi.template-fingerspot')): ?>
                <a href="<?php echo e(route($routePrefix . 'absensi.template-fingerspot')); ?>"
                    class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2 text-xs font-bold text-emerald-700 hover:bg-emerald-100 transition">
                    <span class="material-symbols-outlined text-sm">download</span>
                    Download Template .xlsx
                </a>
                <?php endif; ?>

                <div class="flex items-center justify-end gap-2">
                    <button type="button" onclick="closeImportModal()"
                        class="rounded-xl border border-gray-200 px-4 py-2 text-xs font-bold text-gray-600 hover:bg-gray-50 transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-700 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-800 transition cursor-pointer shadow-sm">
                        <span class="material-symbols-outlined text-sm">upload</span>
                        Mulai Import
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\hi\web_absen\resources\views/admin/rekap-absensi/index.blade.php ENDPATH**/ ?>