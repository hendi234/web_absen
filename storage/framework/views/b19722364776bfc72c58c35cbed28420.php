

<?php $__env->startSection('title', 'Manajemen Divisi'); ?>

<?php
$routePrefix = auth()->user()->id_roles == 1 ? 'superadmin.' : 'admin.';
$totalDivisi = $divisions->total();
$lapanganCount = $divisions->getCollection()->where('is_lapangan', true)->count();
$totalKaryawan = $divisions->getCollection()->sum('employes_count');
?>

<?php $__env->startPush('styles'); ?>
<style>
    .swal2-popup {
        font-family: inherit !important;
        border-radius: 1rem !important;
    }

    .swal2-title {
        font-weight: 800 !important;
        color: #1e293b !important;
    }
</style>
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
<div class="w-full space-y-6">

    <!-- HERO BANNER -->
    <div
        class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-emerald-800 via-emerald-700 to-teal-700 p-6 md:p-7 text-white shadow-md">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-start md:items-center gap-4">
                <div
                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/15 backdrop-blur-sm">
                    <span class="material-symbols-outlined text-2xl text-white">corporate_fare</span>
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-xl md:text-2xl font-bold tracking-tight">
                            Manajemen Divisi
                        </h1>
                        <span
                            class="rounded-full bg-white/20 px-3 py-0.5 text-[11px] font-bold uppercase tracking-wider text-emerald-50 backdrop-blur-sm">
                            MASTER DATA
                        </span>
                    </div>
                    <p class="mt-1 text-sm text-emerald-100">
                        Kelola struktur divisi, aturan absensi lapangan, dan alur persetujuan perusahaan.
                    </p>
                </div>
            </div>

            <div class="shrink-0">
                <a href="<?php echo e(route($routePrefix . 'divisions.create')); ?>"
                    class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-emerald-800 shadow-sm hover:bg-emerald-50 transition">
                    <span class="material-symbols-outlined text-base">add</span>
                    Tambah Divisi
                </a>
            </div>
        </div>
    </div>

    <!-- FLASH MESSAGES -->
    <?php if(session('success')): ?>
    <div
        class="flex items-center gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800 shadow-sm">
        <span class="material-symbols-outlined text-base text-emerald-600">check_circle</span>
        <span><?php echo e(session('success')); ?></span>
    </div>
    <?php endif; ?>

    <?php if(session('error')): ?>
    <div
        class="flex items-center gap-3 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-700 shadow-sm">
        <span class="material-symbols-outlined text-base text-red-600">error</span>
        <span><?php echo e(session('error')); ?></span>
    </div>
    <?php endif; ?>

    <!-- SUMMARY CARDS -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div
            class="flex items-center justify-between rounded-2xl border border-emerald-100 bg-emerald-50/40 p-5 shadow-sm">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-500">TOTAL DIVISI</p>
                <p class="mt-2 text-3xl font-extrabold text-gray-800"><?php echo e($totalDivisi); ?></p>
                <p class="mt-1 text-xs text-gray-500">Divisi terdaftar</p>
            </div>
            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-700 text-white shadow-sm">
                <span class="material-symbols-outlined text-xl">business_center</span>
            </div>
        </div>

        <div class="flex items-center justify-between rounded-2xl border border-teal-100 bg-teal-50/40 p-5 shadow-sm">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-500">DIVISI LAPANGAN</p>
                <p class="mt-2 text-3xl font-extrabold text-gray-800"><?php echo e($lapanganCount); ?></p>
                <p class="mt-1 text-xs text-gray-500">Absen multi-sesi (halaman ini)</p>
            </div>
            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-teal-600 text-white shadow-sm">
                <span class="material-symbols-outlined text-xl">engineering</span>
            </div>
        </div>

        <div class="flex items-center justify-between rounded-2xl border border-blue-100 bg-blue-50/40 p-5 shadow-sm">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-500">KARYAWAN TERDATA</p>
                <p class="mt-2 text-3xl font-extrabold text-gray-800"><?php echo e($totalKaryawan); ?></p>
                <p class="mt-1 text-xs text-gray-500">Total di halaman ini</p>
            </div>
            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-600 text-white shadow-sm">
                <span class="material-symbols-outlined text-xl">groups</span>
            </div>
        </div>
    </div>

    <!-- SECTION HEADER & SEARCH BAR -->
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="h-2.5 w-2.5 rounded-full bg-emerald-600"></span>
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-gray-800">DAFTAR DIVISI</h2>
            </div>
            <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600">
                <?php echo e($totalDivisi); ?> data &bull; Halaman <?php echo e($divisions->currentPage()); ?>

            </span>
        </div>

        <div class="rounded-2xl border border-gray-200/80 bg-white p-3.5 shadow-sm">
            <form id="searchForm" action="<?php echo e(route($routePrefix . 'divisions.index')); ?>" method="GET"
                class="relative w-full">
                <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-gray-400">
                    <span class="material-symbols-outlined text-base">search</span>
                </span>
                <input type="text" id="searchInput" name="search" value="<?php echo e(request('search')); ?>"
                    placeholder="Ketik nama divisi untuk mencari..." autocomplete="off"
                    class="w-full rounded-xl border border-gray-200 bg-gray-50/70 py-2 pl-10 pr-10 text-xs text-gray-700 placeholder-gray-400 focus:border-emerald-500 focus:bg-white focus:outline-none">

                <div id="searchSpinner" class="hidden absolute right-3.5 top-1/2 -translate-y-1/2">
                    <div class="h-4 w-4 animate-spin rounded-full border-2 border-emerald-600 border-t-transparent">
                    </div>
                </div>

                <?php if(request('search')): ?>
                <a href="<?php echo e(route($routePrefix . 'divisions.index')); ?>" id="clearSearchBtn"
                    class="absolute right-3.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-red-500 transition-colors"
                    title="Hapus Pencarian">
                    <span class="material-symbols-outlined text-base block">close</span>
                </a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- TABLE CARD -->
    <div class="overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-emerald-800 text-[11px] font-bold uppercase tracking-wider text-white">
                    <tr>
                        <th class="px-5 py-3.5 w-14">NO</th>
                        <th class="px-5 py-3.5">NAMA DIVISI</th>
                        <th class="px-5 py-3.5">TIPE DIVISI</th>
                        <th class="px-5 py-3.5">JUMLAH KARYAWAN</th>
                        <th class="px-5 py-3.5 text-center w-36">AKSI</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100">
                    <?php $__empty_1 = true; $__currentLoopData = $divisions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $division): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr class="hover:bg-emerald-50/30 transition">
                        <td class="px-5 py-4 font-semibold text-gray-500"><?php echo e($divisions->firstItem() + $index); ?></td>
                        <td class="px-5 py-4 font-bold text-gray-800">
                            <div class="flex flex-wrap items-center gap-2">
                                <span><?php echo e($division->name); ?></span>
                                <?php if($division->is_bd): ?>
                                <span
                                    class="inline-flex items-center rounded-md bg-amber-50 px-2 py-0.5 text-[10px] font-bold text-amber-700 border border-amber-200">
                                    BD
                                </span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="px-5 py-4">
                            <?php if($division->is_lapangan): ?>
                            <span
                                class="inline-flex items-center rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-800">
                                Lapangan
                            </span>
                            <?php else: ?>
                            <span
                                class="inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-xs font-bold text-gray-600">
                                Kantor
                            </span>
                            <?php endif; ?>
                        </td>
                        <td class="px-5 py-4">
                            <span
                                class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-1 text-xs font-bold text-blue-700 border border-blue-200">
                                <?php echo e($division->employes_count); ?> karyawan
                            </span>
                        </td>
                        <td class="px-5 py-4">
                            <div class="flex items-center justify-center gap-1.5">
                                <a href="<?php echo e(route($routePrefix . 'divisions.show', $division->id)); ?>"
                                    class="rounded-xl border border-gray-200 bg-white p-1.5 text-gray-600 hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-700 transition"
                                    title="Detail">
                                    <span class="material-symbols-outlined text-base block">visibility</span>
                                </a>
                                <a href="<?php echo e(route($routePrefix . 'divisions.edit', $division->id)); ?>"
                                    class="rounded-xl border border-gray-200 bg-white p-1.5 text-amber-600 hover:border-amber-300 hover:bg-amber-50 transition"
                                    title="Edit">
                                    <span class="material-symbols-outlined text-base block">edit</span>
                                </a>
                                <form action="<?php echo e(route($routePrefix . 'divisions.destroy', $division->id)); ?>"
                                    method="POST" class="inline form-delete">
                                    <?php echo csrf_field(); ?>
                                    <?php echo method_field('DELETE'); ?>
                                    <button type="button"
                                        class="btn-delete rounded-xl border border-red-200 bg-red-50 p-1.5 text-red-600 hover:bg-red-100 transition"
                                        title="Hapus" data-name="<?php echo e($division->name); ?>"
                                        data-count="<?php echo e($division->employes_count); ?>">
                                        <span class="material-symbols-outlined text-base block">delete</span>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="5" class="px-5 py-12 text-center">
                            <div class="flex flex-col items-center justify-center text-gray-400">
                                <span class="material-symbols-outlined text-4xl mb-2">
                                    <?php echo e(request('search') ? 'search_off' : 'folder_off'); ?>

                                </span>
                                <p class="text-sm font-bold text-gray-700">
                                    <?php echo e(request('search') ? 'Divisi tidak ditemukan' : 'Belum ada data divisi'); ?>

                                </p>
                                <?php if(request('search')): ?>
                                <p class="text-xs text-gray-500 mt-1">
                                    Tidak ada hasil untuk pencarian "<strong class="text-gray-700"><?php echo e(request('search')); ?></strong>"
                                </p>
                                <a href="<?php echo e(route($routePrefix . 'divisions.index')); ?>"
                                    class="mt-3 inline-flex items-center gap-1 text-xs font-bold text-emerald-700 hover:underline">
                                    <span class="material-symbols-outlined text-sm">refresh</span> Tampilkan Semua
                                </a>
                                <?php else: ?>
                                <p class="text-xs text-gray-500 mt-1">Klik tombol <strong class="text-emerald-700">+
                                        Tambah Divisi</strong> untuk membuat divisi baru.</p>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if($divisions->hasPages()): ?>
        <div class="border-t border-gray-100 bg-gray-50/40 px-5 py-3.5">
            <?php echo e($divisions->appends(['search' => request('search')])->links()); ?>

        </div>
        <?php endif; ?>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const searchInput = document.getElementById('searchInput');
        const searchForm = document.getElementById('searchForm');
        const searchSpinner = document.getElementById('searchSpinner');
        const clearSearchBtn = document.getElementById('clearSearchBtn');
        let searchTimeout;

        if (searchInput && searchForm) {
            searchInput.addEventListener('input', function () {
                clearTimeout(searchTimeout);
                if (this.value.length > 0) {
                    if (searchSpinner) searchSpinner.classList.remove('hidden');
                    if (clearSearchBtn) clearSearchBtn.classList.add('hidden');
                } else {
                    if (searchSpinner) searchSpinner.classList.add('hidden');
                }
                searchTimeout = setTimeout(() => {
                    searchForm.submit();
                }, 600);
            });

            searchInput.addEventListener('keypress', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    clearTimeout(searchTimeout);
                    searchForm.submit();
                }
            });
        }

        const deleteButtons = document.querySelectorAll('.btn-delete');
        deleteButtons.forEach(button => {
            button.addEventListener('click', function (e) {
                e.preventDefault();
                const form = this.closest('.form-delete');
                const divisionName = this.getAttribute('data-name');
                const employeeCount = parseInt(this.getAttribute('data-count'), 10) || 0;

                if (employeeCount > 0) {
                    Swal.fire({
                        title: 'Tidak Dapat Dihapus',
                        html: `Divisi <b>"${divisionName}"</b> tidak bisa dihapus karena masih memiliki <b>${employeeCount} karyawan</b>.<br><br>Silakan pindahkan atau perbarui data karyawan terlebih dahulu.`,
                        icon: 'error',
                        confirmButtonColor: '#dc2626',
                        confirmButtonText: 'Mengerti',
                        customClass: {
                            confirmButton: 'px-4 py-2 rounded-xl font-semibold'
                        }
                    });
                } else {
                    Swal.fire({
                        title: 'Apakah Anda yakin?',
                        html: `Anda akan menghapus divisi <b>"${divisionName}"</b>.<br>Tindakan ini tidak dapat dibatalkan.`,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#dc2626',
                        cancelButtonColor: '#64748b',
                        confirmButtonText: 'Ya, Hapus!',
                        cancelButtonText: 'Batal',
                        reverseButtons: true,
                        customClass: {
                            confirmButton: 'px-4 py-2 rounded-xl font-semibold',
                            cancelButton: 'px-4 py-2 rounded-xl font-semibold'
                        }
                    }).then((result) => {
                        if (result.isConfirmed) {
                            Swal.fire({
                                title: 'Menghapus...',
                                text: 'Mohon tunggu sebentar',
                                allowOutsideClick: false,
                                didOpen: () => {
                                    Swal.showLoading();
                                }
                            });
                            form.submit();
                        }
                    });
                }
            });
        });
    });
</script>
<?php $__env->stopPush(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\hi\web_absen\resources\views/admin/divisions/index.blade.php ENDPATH**/ ?>