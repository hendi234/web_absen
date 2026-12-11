<?php $__env->startSection('title', 'Custom Rute Approval / Lompat'); ?>

<?php
$routePrefix = (int) (auth()->user()->id_roles ?? 0) === 1 ? 'superadmin.' : 'admin.';
$totalRoutes = method_exists($routes, 'total') ? $routes->total() : $routes->count();
$activeOnPage = $routes->getCollection()->where('is_active', true)->count();
$skipOnPage = $routes->getCollection()->where('skip_intermediate', true)->count();
?>

<?php $__env->startSection('content'); ?>
<div class="w-full space-y-6">

    
    <div
        class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-emerald-800 via-emerald-700 to-teal-700 p-6 md:p-7 text-white shadow-md">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-start md:items-center gap-4">
                <div
                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/15 backdrop-blur-sm">
                    <span class="material-symbols-outlined text-2xl text-white">alt_route</span>
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-xl md:text-2xl font-bold tracking-tight">
                            Custom Rute Approval / Lompat
                        </h1>
                        <span
                            class="rounded-full bg-white/20 px-3 py-0.5 text-[11px] font-bold uppercase tracking-wider text-emerald-50 backdrop-blur-sm">
                            ROUTING APPROVAL
                        </span>
                    </div>
                    <p class="mt-1 text-sm text-emerald-100">
                        Atur jalur persetujuan khusus atau lompat level per karyawan atau per divisi.
                    </p>
                </div>
            </div>

            <div class="shrink-0">
                <a href="<?php echo e(route('superadmin.approval-routes.create')); ?>"
                    class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-emerald-800 shadow-sm hover:bg-emerald-50 transition">
                    <span class="material-symbols-outlined text-base">add</span>
                    Tambah Rute Custom
                </a>
            </div>
        </div>
    </div>

    
    <?php if(session('success')): ?>
    <div
        class="flex items-center gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800 shadow-sm">
        <span class="material-symbols-outlined text-base text-emerald-600">check_circle</span>
        <span><?php echo e(session('success')); ?></span>
    </div>
    <?php endif; ?>

    <?php if(session('error') || $errors->any()): ?>
    <div
        class="flex items-center gap-3 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-700 shadow-sm">
        <span class="material-symbols-outlined text-base text-red-600">error</span>
        <span><?php echo e(session('error') ?? $errors->first()); ?></span>
    </div>
    <?php endif; ?>

    
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div
            class="flex items-center justify-between rounded-2xl border border-emerald-100 bg-emerald-50/40 p-5 shadow-sm">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-500">TOTAL ATURAN</p>
                <p class="mt-2 text-3xl font-extrabold text-gray-800"><?php echo e($totalRoutes); ?></p>
                <p class="mt-1 text-xs text-gray-500">Rute persetujuan terdaftar</p>
            </div>
            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-700 text-white shadow-sm">
                <span class="material-symbols-outlined text-xl">route</span>
            </div>
        </div>

        <div class="flex items-center justify-between rounded-2xl border border-teal-100 bg-teal-50/40 p-5 shadow-sm">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-500">RUTE AKTIF</p>
                <p class="mt-2 text-3xl font-extrabold text-gray-800"><?php echo e($activeOnPage); ?></p>
                <p class="mt-1 text-xs text-gray-500">Sedang berlaku (halaman ini)</p>
            </div>
            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-teal-600 text-white shadow-sm">
                <span class="material-symbols-outlined text-xl">check_circle</span>
            </div>
        </div>

        <div class="flex items-center justify-between rounded-2xl border border-amber-100 bg-amber-50/40 p-5 shadow-sm">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-500">LOMPAT LEVEL</p>
                <p class="mt-2 text-3xl font-extrabold text-gray-800"><?php echo e($skipOnPage); ?></p>
                <p class="mt-1 text-xs text-gray-500">Skip intermediate (halaman ini)</p>
            </div>
            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-600 text-white shadow-sm">
                <span class="material-symbols-outlined text-xl">fast_forward</span>
            </div>
        </div>
    </div>

    
    <div class="rounded-2xl border border-gray-200/80 bg-white p-3.5 shadow-sm">
        <form method="GET" action="<?php echo e(route('superadmin.approval-routes.index')); ?>"
            class="flex flex-col md:flex-row gap-3 items-center">
            <div class="relative flex-1 w-full">
                <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-gray-400">
                    <span class="material-symbols-outlined text-base">search</span>
                </span>
                <input type="text" name="search" value="<?php echo e(request('search')); ?>"
                    placeholder="Cari nama karyawan, NIP, divisi, atau approver..."
                    class="w-full rounded-xl border border-gray-200 bg-gray-50/70 py-2 pl-10 pr-4 text-xs text-gray-700 placeholder-gray-400 focus:border-emerald-500 focus:bg-white focus:outline-none">
            </div>

            <div class="w-full md:w-56">
                <select name="request_type"
                    class="w-full rounded-xl border border-gray-200 bg-gray-50/70 py-2 px-3.5 text-xs font-medium text-gray-700 focus:border-emerald-500 focus:bg-white focus:outline-none">
                    <option value="">Semua Tipe Pengajuan</option>
                    <?php $__currentLoopData = ($requestTypes ?? []); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $typeKey => $typeLabel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($typeKey); ?>" <?php echo e(request('request_type')===$typeKey ? 'selected' : ''); ?>>
                        <?php echo e($typeLabel); ?>

                    </option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>

            <div class="flex gap-2 w-full md:w-auto">
                <button type="submit"
                    class="flex-1 md:flex-none px-4 py-2 bg-emerald-700 text-white font-bold rounded-xl hover:bg-emerald-800 transition text-xs flex items-center justify-center gap-1.5 shadow-2xs cursor-pointer">
                    <span class="material-symbols-outlined text-sm">filter_alt</span> Filter
                </button>
                <?php if(request('search') || request('request_type')): ?>
                <a href="<?php echo e(route('superadmin.approval-routes.index')); ?>"
                    class="flex-1 md:flex-none px-4 py-2 bg-white border border-gray-200 text-gray-700 font-semibold rounded-xl hover:bg-gray-50 transition text-xs flex items-center justify-center gap-1">
                    <span class="material-symbols-outlined text-sm">close</span> Reset
                </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    
    <div class="overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-emerald-800 text-[11px] font-bold uppercase tracking-wider text-white">
                    <tr>
                        <th class="px-5 py-3.5">TARGET PENGAJU</th>
                        <th class="px-5 py-3.5">TIPE PENGAJUAN</th>
                        <th class="px-5 py-3.5">TUJUAN APPROVAL</th>
                        <th class="px-5 py-3.5">MODE LOMPAT</th>
                        <th class="px-5 py-3.5 text-center">STATUS</th>
                        <th class="px-5 py-3.5 text-center w-44">AKSI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php $__empty_1 = true; $__currentLoopData = $routes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $route): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <?php
                    $empName = $route->employe?->user?->name ?? ($route->employe?->name ?? null);
                    $empNip = $route->employe?->nip ?? '-';
                    $empPos = $route->employe?->position ?? '';
                    $divName = $route->division?->name ?? ($route->employe?->division?->name ?? '-');
                    $reqLabel = $requestTypes[$route->request_type] ?? ucfirst((string) $route->request_type);

                    $approverName = $route->approver?->user?->name ?? ($route->approver?->name ?? null);
                    $targetLabel = match($route->target_type) {
                    'owner_bd' => 'Langsung Owner BD',
                    'owner_utama' => 'Langsung Owner Utama',
                    'management' => 'Langsung Owner / Management',
                    default => $approverName ? ('Approver: ' . $approverName) : 'Approver Tertentu',
                    };
                    ?>
                    <tr class="hover:bg-emerald-50/30 transition">
                        <td class="px-5 py-4">
                            <?php if($route->employe_id && $empName): ?>
                            <p class="font-bold text-gray-800 uppercase"><?php echo e($empName); ?></p>
                            <p class="text-[11px] text-gray-500 mt-0.5">
                                NIP: <?php echo e($empNip); ?>

                                <?php if($empPos): ?> &bull; <?php echo e(strtoupper($empPos)); ?> <?php endif; ?>
                                <?php if($route->employe?->division?->name): ?> &bull; <?php echo e($route->employe->division->name); ?>

                                <?php endif; ?>
                            </p>
                            <?php else: ?>
                            <p class="font-bold text-gray-800">Divisi: <?php echo e($divName); ?></p>
                            <p class="text-[11px] text-gray-500 mt-0.5">Berlaku untuk seluruh anggota divisi</p>
                            <?php endif; ?>
                            <?php if($route->notes): ?>
                            <p class="text-[11px] text-slate-400 italic mt-1"><?php echo e($route->notes); ?></p>
                            <?php endif; ?>
                        </td>

                        <td class="px-5 py-4">
                            <span
                                class="inline-flex items-center rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700 border border-slate-200/70">
                                <?php echo e($reqLabel); ?>

                            </span>
                        </td>

                        <td class="px-5 py-4">
                            <?php if(in_array($route->target_type, ['owner_bd', 'owner_utama', 'management'], true)): ?>
                            <span
                                class="inline-flex items-center gap-1 rounded-lg bg-amber-50 px-2.5 py-1 text-xs font-bold text-amber-800 border border-amber-200">
                                <span class="material-symbols-outlined text-sm text-amber-600">verified_user</span>
                                <?php echo e($targetLabel); ?>

                            </span>
                            <?php if($approverName && $route->target_type !== 'employe'): ?>
                            <p class="text-[11px] text-gray-500 mt-1">Penerima: <?php echo e($approverName); ?></p>
                            <?php endif; ?>
                            <?php else: ?>
                            <p class="text-xs font-semibold text-gray-800"><?php echo e($targetLabel); ?></p>
                            <?php if($route->approver?->division?->name): ?>
                            <p class="text-[11px] text-gray-500"><?php echo e($route->approver->division->name); ?></p>
                            <?php endif; ?>
                            <?php endif; ?>
                        </td>

                        <td class="px-5 py-4 text-xs font-medium text-gray-600">
                            <?php if($route->skip_intermediate): ?>
                            <span
                                class="inline-flex items-center gap-1 rounded-lg bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-700 border border-emerald-200">
                                <span class="material-symbols-outlined text-sm">fast_forward</span>
                                Lompat Perantara
                            </span>
                            <?php else: ?>
                            <span>Ikuti Rantai Atas</span>
                            <?php endif; ?>
                        </td>

                        <td class="px-5 py-4 text-center">
                            <?php if($route->is_active): ?>
                            <span
                                class="inline-flex items-center rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-800">
                                Aktif
                            </span>
                            <?php else: ?>
                            <span
                                class="inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-xs font-bold text-gray-600">
                                Nonaktif
                            </span>
                            <?php endif; ?>
                        </td>

                        <td class="px-5 py-4">
                            <div class="flex items-center justify-center gap-2 text-xs font-semibold">
                                <form action="<?php echo e(route('superadmin.approval-routes.toggle', $route)); ?>" method="POST"
                                    class="inline m-0">
                                    <?php echo csrf_field(); ?>
                                    <?php echo method_field('PATCH'); ?>
                                    <button type="submit"
                                        class="text-slate-600 hover:text-emerald-700 transition cursor-pointer"
                                        title="<?php echo e($route->is_active ? 'Nonaktifkan rute' : 'Aktifkan rute'); ?>">
                                        <?php echo e($route->is_active ? 'Nonaktifkan' : 'Aktifkan'); ?>

                                    </button>
                                </form>

                                <span class="text-gray-300">|</span>

                                <a href="<?php echo e(route('superadmin.approval-routes.edit', $route)); ?>"
                                    class="text-emerald-700 hover:underline font-bold">
                                    Edit
                                </a>

                                <span class="text-gray-300">|</span>

                                <form action="<?php echo e(route('superadmin.approval-routes.destroy', $route)); ?>" method="POST"
                                    class="inline m-0"
                                    onsubmit="return confirm('Yakin ingin menghapus rute persetujuan ini?');">
                                    <?php echo csrf_field(); ?>
                                    <?php echo method_field('DELETE'); ?>
                                    <button type="submit"
                                        class="text-rose-600 hover:underline font-bold cursor-pointer">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="6" class="px-5 py-12 text-center text-gray-400">
                            <span class="material-symbols-outlined text-4xl block mb-2">alt_route</span>
                            <p class="text-sm font-bold text-gray-700">Belum ada rute persetujuan custom</p>
                            <p class="text-xs text-gray-500 mt-1">
                                Klik tombol <strong class="text-emerald-700">+ Tambah Rute Custom</strong> untuk
                                mengatur
                                jalur persetujuan khusus atau lompat level.
                            </p>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if(method_exists($routes, 'hasPages') && $routes->hasPages()): ?>
        <div class="border-t border-gray-100 bg-gray-50/40 px-5 py-3.5">
            <?php echo e($routes->onEachSide(1)->links()); ?>

        </div>
        <?php endif; ?>
    </div>
</div>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\hi\web_absen\resources\views/superadmin/approval-routes/index.blade.php ENDPATH**/ ?>