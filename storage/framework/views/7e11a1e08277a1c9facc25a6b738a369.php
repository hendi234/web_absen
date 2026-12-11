

<?php $__env->startSection('title', 'Tambah Akun Manajemen'); ?>

<?php
$availablePermissions = [
'employees' => 'Manajemen Karyawan',
'master_data' => 'Master Data (Divisi, Cabang, Shift, Libur)',
'absensi' => 'Rekap Absensi',
'requests' => 'Pengajuan Cuti / Izin / Lembur',
'pengumuman' => 'Pengumuman',
'payroll' => 'Modul Payroll & Komponen Gaji',
'system_users' => 'Akun Pejabat & Role Management',
'system_logs' => 'Recycle Bin & Audit Log',
'system_settings' => 'Backup & Restore & Pengaturan',
'scope_non_bd' => 'Akses Data Non-BD (Owner)',
'scope_bd' => 'Akses Data BD (Owner BD)',
];

$managementRoleIds = [];
$rolePermissionMap = [];

foreach ($roles as $r) {
$rName = strtolower(trim($r->name ?? ''));
$rId = (int) ($r->id ?? 0);
$isMgmt = $rId === 5 || str_contains($rName, 'owner') || str_contains($rName, 'management') || str_contains($rName,
'direktur');

if ($isMgmt) {
$managementRoleIds[] = (string) $r->id;
}

if (str_contains($rName, 'super') || $rId === 1) {
$rolePermissionMap[(string) $r->id] = [
'employees', 'master_data', 'absensi', 'requests', 'pengumuman',
'payroll', 'system_users', 'system_logs', 'system_settings',
'scope_non_bd', 'scope_bd',
];
} elseif (str_contains($rName, 'finance') || str_contains($rName, 'keuangan') || $rId === 6) {
$rolePermissionMap[(string) $r->id] = [
'payroll', 'scope_non_bd', 'scope_bd',
];
} elseif ($isMgmt) {
$rolePermissionMap[(string) $r->id] = [
'absensi', 'requests', 'payroll', 'scope_non_bd', 'scope_bd',
];
} else {
$rolePermissionMap[(string) $r->id] = [
'employees', 'master_data', 'absensi', 'requests', 'pengumuman', 'payroll',
];
}
}

$initialRoleId = (string) old('role_id', '');
$oldPerms = old('permissions');
?>

<?php $__env->startSection('content'); ?>
<div class="w-full space-y-5" x-data="{
        selectedRole: <?php echo \Illuminate\Support\Js::from($initialRoleId)->toHtml() ?>,
        mgmtRoleIds: <?php echo \Illuminate\Support\Js::from($managementRoleIds)->toHtml() ?>,
        allKeys: <?php echo \Illuminate\Support\Js::from(array_keys($availablePermissions))->toHtml() ?>,
        roleMap: <?php echo \Illuminate\Support\Js::from($rolePermissionMap)->toHtml() ?>,
        perms: <?php echo \Illuminate\Support\Js::from(
            is_array($oldPerms)
                ? collect(array_keys($availablePermissions))->mapWithKeys(fn($k) => [$k => !empty($oldPerms[$k])])->all()
                : collect(array_keys($availablePermissions))->mapWithKeys(fn($k) => [$k => false])->all()
        )->toHtml() ?>,
        get isManagementSelected() {
            return this.mgmtRoleIds.includes(String(this.selectedRole));
        },
        get allowedKeys() {
            if (!this.selectedRole) return [];
            const base = this.roleMap[String(this.selectedRole)] ?? ['employees', 'master_data', 'absensi', 'requests', 'pengumuman', 'payroll'];
            return base.filter((k) => {
                if (k === 'scope_non_bd' || k === 'scope_bd') {
                    return this.isManagementSelected;
                }
                return true;
            });
        },
        get activePermCount() {
            return this.allowedKeys.filter((k) => Boolean(this.perms[k])).length;
        },
        onRoleChange() {
            const allowed = this.allowedKeys;
            const next = {};
            this.allKeys.forEach((k) => {
                next[k] = allowed.includes(k);
            });
            this.perms = next;
        },
        applyOwnerScopePreset(mode) {
            this.perms['scope_non_bd'] = (mode === 'owner');
            this.perms['scope_bd'] = (mode === 'bd');
        }
    }">

    
    <div
        class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-emerald-800 via-emerald-700 to-teal-700 p-6 md:p-7 text-white shadow-md">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-start md:items-center gap-4">
                <a href="<?php echo e(route('superadmin.users.index')); ?>"
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/15 text-white backdrop-blur-sm hover:bg-white/25 transition"
                    title="Kembali ke daftar akun">
                    <span class="material-symbols-outlined text-xl">arrow_back</span>
                </a>
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-xl md:text-2xl font-bold tracking-tight">Tambah Akun Manajemen</h1>
                        <span
                            class="rounded-full bg-white/20 px-3 py-0.5 text-[11px] font-bold uppercase tracking-wider text-emerald-50 backdrop-blur-sm">
                            AKUN &amp; ROLE
                        </span>
                    </div>
                    <p class="mt-1 text-sm text-emerald-100">
                        Buat akun akses untuk Super Admin, Admin, Finance, atau Owner / Owner BD.
                    </p>
                </div>
            </div>

            <div class="shrink-0">
                <a href="<?php echo e(route('superadmin.users.index')); ?>"
                    class="inline-flex items-center gap-2 rounded-xl bg-white/15 px-4 py-2.5 text-sm font-semibold text-white backdrop-blur-sm hover:bg-white/25 transition">
                    <span class="material-symbols-outlined text-base">group</span>
                    Daftar Akun
                </a>
            </div>
        </div>
    </div>

    
    <div class="bg-white rounded-2xl p-6 md:p-8 shadow-sm border border-gray-200/80 w-full">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-4 mb-6">
            <div>
                <h2 class="text-base font-bold text-gray-800">Informasi Akun &amp; Hak Akses</h2>
                <p class="text-xs text-gray-500 mt-0.5">Lengkapi data login, pilih role, dan sesuaikan izin modul akun.
                </p>
            </div>
            <span class="rounded-full bg-rose-50 px-3 py-1 text-xs font-semibold text-rose-600 border border-rose-100">
                * Wajib diisi
            </span>
        </div>

        <form action="<?php echo e(route('superadmin.users.store')); ?>" method="POST" class="space-y-6">
            <?php echo csrf_field(); ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                        Nama Lengkap <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="name" value="<?php echo e(old('name')); ?>" required
                        placeholder="Masukkan nama lengkap"
                        class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 transition-all outline-none text-sm text-gray-800">
                    <?php $__errorArgs = ['name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="text-xs text-red-500 mt-1"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                        Email Login <span class="text-rose-500">*</span>
                    </label>
                    <input type="email" name="email" value="<?php echo e(old('email')); ?>" required
                        placeholder="nama@perusahaan.com"
                        class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 transition-all outline-none text-sm text-gray-800">
                    <?php $__errorArgs = ['email'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="text-xs text-red-500 mt-1"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                        Role Akses <span class="text-rose-500">*</span>
                    </label>
                    <select name="role_id" x-model="selectedRole" @change="onRoleChange()" required
                        class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 transition-all outline-none text-sm text-gray-800">
                        <option value="">Pilih Role</option>
                        <?php $__currentLoopData = $roles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $role): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($role->id); ?>"><?php echo e($role->name); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                    <?php $__errorArgs = ['role_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="text-xs text-red-500 mt-1"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                        Cabang <span class="text-gray-400 font-normal normal-case">(Opsional)</span>
                    </label>
                    <select name="cabang_id"
                        class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 transition-all outline-none text-sm text-gray-800">
                        <option value="">Semua Cabang / Pusat</option>
                        <?php $__currentLoopData = $cabangs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cabang): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($cabang->id); ?>" <?php echo e(old('cabang_id')==$cabang->id ? 'selected' : ''); ?>>
                            <?php echo e($cabang->name); ?>

                        </option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                        Password <span class="text-rose-500">*</span>
                    </label>
                    <input type="password" name="password" required
                        class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 transition-all outline-none text-sm text-gray-800">
                    <?php $__errorArgs = ['password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="text-xs text-red-500 mt-1"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                        Konfirmasi Password <span class="text-rose-500">*</span>
                    </label>
                    <input type="password" name="password_confirmation" required
                        class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 transition-all outline-none text-sm text-gray-800">
                </div>

                <div class="md:col-span-2 pt-2" x-show="selectedRole !== ''" x-transition>
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-2">
                        <div class="flex items-center gap-2">
                            <label class="block text-xs font-bold uppercase tracking-wider text-gray-700">
                                Hak Akses Modul (Permissions)
                            </label>
                            <span
                                class="rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 px-2.5 py-0.5 text-[11px] font-bold"
                                x-text="activePermCount + ' aktif'"></span>
                        </div>
                        <div x-show="isManagementSelected" class="flex items-center gap-1.5 flex-wrap">
                            <button type="button" @click="applyOwnerScopePreset('owner')"
                                class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200 hover:bg-emerald-100 transition cursor-pointer">
                                Preset Owner
                            </button>
                            <button type="button" @click="applyOwnerScopePreset('bd')"
                                class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-teal-50 text-teal-800 border border-teal-200 hover:bg-teal-100 transition cursor-pointer">
                                Preset Owner BD
                            </button>
                        </div>
                    </div>
                    <p class="text-xs text-gray-500 mb-3">
                        Daftar hak akses menyesuaikan <strong>Role Akses</strong> yang dipilih. Centang modul dan scope
                        data sesuai kebutuhan akun.
                    </p>
                    <div
                        class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3 p-4 bg-gray-50/80 rounded-2xl border border-gray-200/80">
                        <?php $__currentLoopData = $availablePermissions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <label x-show="allowedKeys.includes('<?php echo e($key); ?>')"
                            class="flex items-center gap-2.5 p-3 bg-white rounded-xl border border-gray-200/80 cursor-pointer hover:border-emerald-400 transition-colors">
                            <input type="checkbox" name="permissions[<?php echo e($key); ?>]" value="1"
                                x-model="perms['<?php echo e($key); ?>']"
                                class="w-4 h-4 rounded border-gray-300 text-emerald-700 focus:ring-emerald-600">
                            <span class="text-xs sm:text-sm font-medium text-gray-700"><?php echo e($label); ?></span>
                        </label>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-3 pt-6 border-t border-gray-100">
                <a href="<?php echo e(route('superadmin.users.index')); ?>"
                    class="px-5 py-2.5 bg-white border border-gray-200 text-gray-700 font-semibold rounded-xl hover:bg-gray-50 text-sm transition">
                    Batal
                </a>
                <button type="submit"
                    class="inline-flex items-center gap-2 px-6 py-2.5 bg-emerald-700 hover:bg-emerald-800 text-white font-bold rounded-xl shadow-sm text-sm transition cursor-pointer">
                    <span class="material-symbols-outlined text-base">person_add</span>
                    Simpan Akun
                </button>
            </div>
        </form>
    </div>
</div>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\hi\web_absen\resources\views/superadmin/users/create.blade.php ENDPATH**/ ?>