<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Cabang;
use App\Models\Division;
use App\Models\Employe;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class UserController extends Controller
{
    private array $availablePermissionKeys = [
        'employees',
        'master_data',
        'absensi',
        'requests',
        'pengumuman',
        'payroll',
        'system_users',
        'system_logs',
        'system_settings',
        'scope_non_bd',
        'scope_bd',
    ];

    private array $managementRoleNames = [
        'Super Admin',
        'Admin',
        'Finance',
        'Owner',
        'Management',
        'Direktur',
        'superadmin',
        'admin',
        'finance',
        'owner',
        'management',
        'direktur',
    ];

    private function isManagementRole(?Role $role): bool
    {
        if (!$role) {
            return false;
        }
        $rId = (int) ($role->id ?? 0);
        $rName = strtolower(trim($role->name ?? ''));
        return $rId === 5
            || str_contains($rName, 'owner')
            || str_contains($rName, 'management')
            || str_contains($rName, 'direktur');
    }

    private function defaultPermissionsForRole(?Role $role): array
    {
        $base = array_fill_keys($this->availablePermissionKeys, false);
        if (!$role) {
            return $base;
        }

        $rId = (int) ($role->id ?? 0);
        $rName = strtolower(trim($role->name ?? ''));

        if (str_contains($rName, 'super') || $rId === 1) {
            $keys = [
                'employees',
                'master_data',
                'absensi',
                'requests',
                'pengumuman',
                'payroll',
                'system_users',
                'system_logs',
                'system_settings',
                'scope_non_bd',
                'scope_bd',
            ];
        } elseif (str_contains($rName, 'finance') || str_contains($rName, 'keuangan') || $rId === 6) {
            $keys = ['payroll', 'scope_non_bd', 'scope_bd'];
        } elseif ($this->isManagementRole($role)) {
            $keys = ['absensi', 'requests', 'payroll', 'scope_non_bd', 'scope_bd'];
        } else {
            $keys = ['employees', 'master_data', 'absensi', 'requests', 'pengumuman', 'payroll'];
        }

        foreach ($keys as $k) {
            $base[$k] = true;
        }

        return $base;
    }

    private function formatPermissions(Request $request, ?Role $role = null, bool $defaultRolePresetWhenNull = false): array
    {
        $permissionsInput = $request->input('permissions');

        if (is_null($permissionsInput) && $defaultRolePresetWhenNull) {
            return $this->defaultPermissionsForRole($role);
        }

        $permissionsInput = is_array($permissionsInput) ? $permissionsInput : [];
        $formatted = [];

        foreach ($this->availablePermissionKeys as $key) {
            $formatted[$key] = !empty($permissionsInput[$key]);
        }

        return $formatted;
    }

    private function resolveOwnerScopeType(array $formattedPermissions, ?Role $role): ?string
    {
        if (!$this->isManagementRole($role)) {
            return null;
        }

        $hasNonBd = !empty($formattedPermissions['scope_non_bd']);
        $hasBd = !empty($formattedPermissions['scope_bd']);

        if ($hasBd) {
            return 'bd';
        }
        if ($hasNonBd) {
            return 'owner';
        }
        return 'none';
    }

    public function index(Request $request)
    {
        $query = User::with(['role', 'cabang', 'employe.division'])
            ->whereHas('role', function ($q) {
                $q->whereIn('name', $this->managementRoleNames);
            });

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                    ->orWhere('email', 'LIKE', "%{$search}%");
            });
        }

        $users = $query->orderBy('id', 'desc')->paginate(10);
        $users->appends(['search' => $request->search]);

        return view('superadmin.users.index', compact('users'));
    }

    public function create()
    {
        $roles = Role::whereIn('name', $this->managementRoleNames)->get();
        $cabangs = Cabang::all();
        $divisions = Division::all();

        return view('superadmin.users.create', compact('roles', 'cabangs', 'divisions'));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'        => 'required|string|max:255',
            'email'       => 'required|email|max:255|unique:users,email|unique:employes,email',
            'role_id'     => 'required|exists:roles,id',
            'cabang_id'   => 'nullable|exists:cabangs,id',
            'password'    => 'required|string|min:6|confirmed',
            'permissions' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $role = Role::find($request->role_id);
        $formattedPermissions = $this->formatPermissions($request, $role, true);
        $ownerScope = $this->resolveOwnerScopeType($formattedPermissions, $role);

        $division = null;
        if ($ownerScope === 'bd' && Schema::hasTable('divisions') && Schema::hasColumn('divisions', 'is_bd')) {
            $division = Division::where('is_bd', true)->first();
        } elseif ($ownerScope === 'owner' && Schema::hasTable('divisions') && Schema::hasColumn('divisions', 'is_bd')) {
            $division = Division::where('is_bd', false)->first();
        }
        if (!$division) {
            $division = Division::first();
        }
        $divisionId = $request->division_id ?? ($division ? $division->id : 1);

        $employePayload = [
            'name'            => $request->name,
            'nip'             => 'ADM-' . rand(1000, 9999),
            'email'           => $request->email,
            'position'        => $ownerScope === 'bd'
                ? 'Owner BD'
                : ($ownerScope === 'owner' ? 'Owner' : 'Management Staff'),
            'status'          => 'Aktif',
            'education'       => '-',
            'join_date'       => date('Y-m-d'),
            'division_id'     => $divisionId,
            'cabang_id'       => $request->cabang_id ?? 1,
            'is_office_bound' => 1,
            'created_by'      => Auth::id(),
            'updated_by'      => Auth::id(),
        ];

        $employee = Employe::create($employePayload);

        $userPayload = [
            'name'        => $request->name,
            'email'       => $request->email,
            'password'    => Hash::make($request->password),
            'id_roles'    => $request->role_id,
            'role_id'     => $request->role_id,
            'permissions' => $formattedPermissions,
            'cabang_id'   => $request->cabang_id,
            'nip'         => $employee->nip,
            'id_employes' => $employee->id,
            'division_id' => $divisionId,
        ];

        if ($ownerScope && Schema::hasTable('users') && Schema::hasColumn('users', 'owner_type')) {
            $userPayload['owner_type'] = $ownerScope;
        }

        User::create($userPayload);

        return redirect()->route('superadmin.users.index')->with('success', 'Akun manajemen/owner berhasil ditambahkan.');
    }

    public function show(string $id)
    {
        $user = User::with(['role', 'cabang', 'employe.division'])->findOrFail($id);
        return view('superadmin.users.show', compact('user'));
    }

    public function edit(string $id)
    {
        $user = User::findOrFail($id);
        $roles = Role::whereIn('name', $this->managementRoleNames)->get();
        $cabangs = Cabang::all();

        return view('superadmin.users.edit', compact('user', 'roles', 'cabangs'));
    }

    public function update(Request $request, string $id)
    {
        $user = User::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name'        => 'required|string|max:255',
            'email'       => 'required|email|max:255|unique:users,email,' . $user->id,
            'role_id'     => 'required|exists:roles,id',
            'cabang_id'   => 'nullable|exists:cabangs,id',
            'password'    => 'nullable|string|min:6|confirmed',
            'permissions' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $role = Role::find($request->role_id);
        $formattedPermissions = $this->formatPermissions($request, $role, false);
        $ownerScope = $this->resolveOwnerScopeType($formattedPermissions, $role);

        $data = [
            'name'        => $request->name,
            'email'       => $request->email,
            'id_roles'    => $request->role_id,
            'role_id'     => $request->role_id,
            'cabang_id'   => $request->cabang_id,
            'permissions' => $formattedPermissions,
        ];

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'owner_type')) {
            $data['owner_type'] = $ownerScope;
        }

        if ($ownerScope && Schema::hasTable('divisions') && Schema::hasColumn('divisions', 'is_bd')) {
            $targetDiv = null;
            if ($ownerScope === 'bd') {
                $targetDiv = Division::where('is_bd', true)->first();
            } elseif ($ownerScope === 'owner') {
                $targetDiv = Division::where('is_bd', false)->first();
            }
            if ($targetDiv && Schema::hasTable('users') && Schema::hasColumn('users', 'division_id')) {
                $data['division_id'] = $targetDiv->id;
            }
        }

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        if ($user->id_employes) {
            $empUpdate = [
                'name'      => $request->name,
                'email'     => $request->email,
                'cabang_id' => $request->cabang_id ?? 1,
            ];

            if ($ownerScope === 'bd') {
                $empUpdate['position'] = 'Owner BD';
                if (!empty($data['division_id'])) {
                    $empUpdate['division_id'] = $data['division_id'];
                }
            } elseif ($ownerScope === 'owner') {
                $empUpdate['position'] = 'Owner';
                if (!empty($data['division_id'])) {
                    $empUpdate['division_id'] = $data['division_id'];
                }
            }

            Employe::where('id', $user->id_employes)->update($empUpdate);
        }

        return redirect()->route('superadmin.users.index')->with('success', 'Akun manajemen berhasil diperbarui.');
    }

    public function destroy(string $id)
    {
        $user = User::findOrFail($id);

        if ((int) $user->id === (int) Auth::id()) {
            return redirect()->back()->with('error', 'Anda tidak dapat menghapus akun sendiri yang sedang aktif.');
        }

        if ($user->id_employes) {
            Employe::where('id', $user->id_employes)->delete();
        }

        $user->delete();

        return redirect()->route('superadmin.users.index')->with('success', 'Akun manajemen berhasil dihapus.');
    }
}
