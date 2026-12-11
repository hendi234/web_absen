@extends('layouts.app')

@section('title', 'Edit Akun Manajemen')

@php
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

$initialRoleId = (string) old('role_id', $user->id_roles);

$currentPermissions = old('permissions');
if (is_null($currentPermissions)) {
$rawPerms = $user->permissions;
if (is_string($rawPerms)) {
$rawPerms = json_decode($rawPerms, true);
}

if (!is_array($rawPerms)) {
$currentPermissions = array_fill_keys(array_keys($availablePermissions), 0);
} else {
$currentPermissions = array_merge(
array_fill_keys(array_keys($availablePermissions), 0),
$rawPerms
);
}
}
@endphp

@section('content')
<div class="w-full space-y-5" x-data="{
        selectedRole: @js($initialRoleId),
        mgmtRoleIds: @js($managementRoleIds),
        allKeys: @js(array_keys($availablePermissions)),
        roleMap: @js($rolePermissionMap),
        perms: @js(
            collect(array_keys($availablePermissions))
                ->mapWithKeys(fn($k) => [$k => !empty($currentPermissions[$k])])
                ->all()
        ),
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

    {{-- HERO BANNER --}}
    <div
        class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-emerald-800 via-emerald-700 to-teal-700 p-6 md:p-7 text-white shadow-md">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-start md:items-center gap-4">
                <a href="{{ route('superadmin.users.index') }}"
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/15 text-white backdrop-blur-sm hover:bg-white/25 transition"
                    title="Kembali ke daftar akun">
                    <span class="material-symbols-outlined text-xl">arrow_back</span>
                </a>
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-xl md:text-2xl font-bold tracking-tight">Edit Akun Manajemen</h1>
                        <span
                            class="rounded-full bg-white/20 px-3 py-0.5 text-[11px] font-bold uppercase tracking-wider text-emerald-50 backdrop-blur-sm">
                            PERBARUI AKUN
                        </span>
                    </div>
                    <p class="mt-1 text-sm text-emerald-100">
                        Perbarui profil login, role, cabang, dan hak akses modul untuk <strong
                            class="text-white font-semibold">{{ $user->name }}</strong>.
                    </p>
                </div>
            </div>

            <div class="shrink-0">
                <a href="{{ route('superadmin.users.index') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-white/15 px-4 py-2.5 text-sm font-semibold text-white backdrop-blur-sm hover:bg-white/25 transition">
                    <span class="material-symbols-outlined text-base">group</span>
                    Daftar Akun
                </a>
            </div>
        </div>
    </div>

    {{-- FORM CARD --}}
    <div class="bg-white rounded-2xl p-6 md:p-8 shadow-sm border border-gray-200/80 w-full">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-4 mb-6">
            <div>
                <h2 class="text-base font-bold text-gray-800">Pengaturan Akun &amp; Hak Akses</h2>
                <p class="text-xs text-gray-500 mt-0.5">Kosongkan kolom password jika tidak ingin mengganti kata sandi.
                </p>
            </div>
            <span class="rounded-full bg-rose-50 px-3 py-1 text-xs font-semibold text-rose-600 border border-rose-100">
                * Wajib diisi
            </span>
        </div>

        <form action="{{ route('superadmin.users.update', $user->id) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                        Nama Lengkap <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                        class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 transition-all outline-none text-sm text-gray-800">
                    @error('name') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                        Email Login <span class="text-rose-500">*</span>
                    </label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                        class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 transition-all outline-none text-sm text-gray-800">
                    @error('email') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                        Role Akses <span class="text-rose-500">*</span>
                    </label>
                    <select name="role_id" x-model="selectedRole" @change="onRoleChange()" required
                        class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 transition-all outline-none text-sm text-gray-800">
                        @foreach($roles as $role)
                        <option value="{{ $role->id }}">{{ $role->name }}</option>
                        @endforeach
                    </select>
                    @error('role_id') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                        Cabang <span class="text-gray-400 font-normal normal-case">(Opsional)</span>
                    </label>
                    <select name="cabang_id"
                        class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 transition-all outline-none text-sm text-gray-800">
                        <option value="">Semua Cabang / Pusat</option>
                        @foreach($cabangs as $cabang)
                        <option value="{{ $cabang->id }}" {{ old('cabang_id', $user->cabang_id) == $cabang->id ?
                            'selected' : '' }}>
                            {{ $cabang->name }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                        Password Baru <span class="text-gray-400 font-normal normal-case">(Kosongkan jika tidak
                            diubah)</span>
                    </label>
                    <input type="password" name="password"
                        class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-gray-50/50 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 transition-all outline-none text-sm text-gray-800">
                    @error('password') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                        Konfirmasi Password Baru
                    </label>
                    <input type="password" name="password_confirmation"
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
                        Centang atau hapus centang hak akses modul maupun scope data sesuai kebutuhan akun, lalu klik
                        <strong>Update Akun</strong>.
                    </p>
                    <div
                        class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3 p-4 bg-gray-50/80 rounded-2xl border border-gray-200/80">
                        @foreach($availablePermissions as $key => $label)
                        <label x-show="allowedKeys.includes('{{ $key }}')"
                            class="flex items-center gap-2.5 p-3 bg-white rounded-xl border border-gray-200/80 cursor-pointer hover:border-emerald-400 transition-colors">
                            <input type="checkbox" name="permissions[{{ $key }}]" value="1"
                                x-model="perms['{{ $key }}']"
                                class="w-4 h-4 rounded border-gray-300 text-emerald-700 focus:ring-emerald-600">
                            <span class="text-xs sm:text-sm font-medium text-gray-700">{{ $label }}</span>
                        </label>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-3 pt-6 border-t border-gray-100">
                <a href="{{ route('superadmin.users.index') }}"
                    class="px-5 py-2.5 bg-white border border-gray-200 text-gray-700 font-semibold rounded-xl hover:bg-gray-50 text-sm transition">
                    Batal
                </a>
                <button type="submit"
                    class="inline-flex items-center gap-2 px-6 py-2.5 bg-emerald-700 hover:bg-emerald-800 text-white font-bold rounded-xl shadow-sm text-sm transition cursor-pointer">
                    <span class="material-symbols-outlined text-base">save</span>
                    Update Akun
                </button>
            </div>
        </form>
    </div>
</div>
@endsection