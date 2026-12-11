<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApprovalRoute;
use App\Models\Cabang;
use App\Models\Division;
use App\Models\Employe;
use App\Models\Role;
use App\Models\Shift;
use App\Models\User;
use App\Services\ApprovalRoutingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        $query = Employe::with(['user.role', 'user.cabang', 'division', 'cabang', 'shift', 'atasan']);

        $query->whereHas('user.role', function ($q) {
            $q->whereIn('id', [3, 4])
                ->orWhere(function ($sub) {
                    $sub->where('name', 'NOT LIKE', '%admin%')
                        ->where('name', 'NOT LIKE', '%super%')
                        ->where('name', 'NOT LIKE', '%management%')
                        ->where('name', 'NOT LIKE', '%owner%')
                        ->where('name', 'NOT LIKE', '%finance%')
                        ->where('name', 'NOT LIKE', '%keuangan%');
                });
        });

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                    ->orWhere('nip', 'LIKE', "%{$search}%")
                    ->orWhere('position', 'LIKE', "%{$search}%")
                    ->orWhereHas('division', function ($divQuery) use ($search) {
                        $divQuery->where('name', 'LIKE', "%{$search}%");
                    })
                    ->orWhereHas('cabang', function ($cabQuery) use ($search) {
                        $cabQuery->where('name', 'LIKE', "%{$search}%");
                    })
                    ->orWhereHas('user.cabang', function ($userCabQuery) use ($search) {
                        $userCabQuery->where('name', 'LIKE', "%{$search}%");
                    });
            });
        }

        $employees = $query->orderBy('id', 'desc')->paginate(10);
        $employees->appends(['search' => $request->search]);

        return view('admin.employees.index', compact('employees'));
    }

    public function create()
    {
        $divisions = Cache::remember('master_divisions', 300, fn () => Division::all());
        $cabangs = Cache::remember('master_cabangs', 300, fn () => Cabang::all());
        $shifts = Cache::remember('master_shifts', 300, fn () => Shift::all());
        $atasans = $this->getAtasanOptions();
        $roles = $this->getAllowedRoles();

        $warningCtx = $this->getRoutingWarningContext();

        return view('admin.employees.create', array_merge(
            compact('divisions', 'cabangs', 'roles', 'shifts', 'atasans'),
            $warningCtx
        ));
    }

    public function store(Request $request)
    {
        $this->assertRoleAssignable((int) $request->role_id);

        $allowedRoleIds = $this->getAllowedRoleIds();

        if (!in_array((int) $request->role_id, $allowedRoleIds, true)) {
            return redirect()
                ->back()
                ->withErrors(['role_id' => 'Menu Karyawan hanya diizinkan untuk membuat akun dengan role Karyawan atau Atasan.'])
                ->withInput();
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'nip' => 'required|string|max:16|unique:employes,nip',
            'finger_id' => 'nullable|string|max:32|unique:employes,finger_id',
            'email' => 'required|email|max:255|unique:users,email',
            'division_id' => 'required|exists:divisions,id',
            'cabang_id' => 'required|exists:cabangs,id',
            'atasan_id' => 'nullable|exists:employes,id',
            'position' => 'nullable|string|max:255',
            'shift_id' => 'nullable|exists:shifts,id',
            'is_office_bound' => 'nullable|in:0,1',
            'join_date' => 'nullable|date',
            'education' => 'nullable|string|max:255',
            'role_id' => 'required|exists:roles,id',
            'status' => 'required|in:Aktif,Resign',
            'password' => 'required|string|min:6|confirmed',
            'avatar_url' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'face_descriptor' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $routingService = app(ApprovalRoutingService::class);
        $candidateAtasanId = $request->filled('atasan_id') ? (int) $request->atasan_id : null;
        if ($candidateAtasanId && Schema::hasColumn('employes', 'atasan_id')) {
            if ($routingService->wouldCreateCycle(new Employe(), $candidateAtasanId)) {
                return redirect()
                    ->back()
                    ->withErrors(['atasan_id' => 'Atasan langsung tidak valid karena membentuk siklus hierarki.'])
                    ->withInput();
            }
        }

        DB::beginTransaction();
        try {
            $avatarName = null;
            if ($request->hasFile('avatar_url')) {
                $file = $request->file('avatar_url');
                $avatarName = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->storeAs('public/karyawan', $avatarName);
            }

            $employeData = [
                'name' => $request->name,
                'nip' => $request->nip,
                'finger_id' => $request->filled('finger_id') ? trim($request->finger_id) : null,
                'email' => $request->email,
                'position' => $request->position ?? '',
                'status' => $request->status,
                'division_id' => (int) $request->division_id,
                'cabang_id' => (int) $request->cabang_id,
                'shift_id' => $request->filled('shift_id') ? (int) $request->shift_id : null,
                'is_office_bound' => isset($request->is_office_bound) ? (int) $request->is_office_bound : 1,
                'education' => $request->education ?? '',
                'join_date' => $request->join_date,
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ];

            if (Schema::hasColumn('employes', 'atasan_id')) {
                $employeData['atasan_id'] = $candidateAtasanId;
            }

            $employee = Employe::create($employeData);

            User::create([
                'name' => $request->name,
                'nip' => $request->nip,
                'finger_id' => $request->filled('finger_id') ? trim($request->finger_id) : null,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'id_roles' => (int) $request->role_id,
                'role_id' => (int) $request->role_id,
                'division_id' => (int) $request->division_id,
                'cabang_id' => (int) $request->cabang_id,
                'id_employes' => $employee->id,
                'permissions' => User::defaultModulePermissionsForRoleId((int) $request->role_id),
                'avatar_url' => $avatarName,
                'face_descriptor' => $request->face_descriptor,
            ]);

            DB::commit();

            /** @var \App\Models\User|null $user */
            $user = Auth::user();
            $routePrefix = $user?->isSuperAdmin() ? 'superadmin.' : 'admin.';
            return redirect()
                ->route($routePrefix . 'employees.index')
                ->with('success', 'Data berhasil ditambahkan.');
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()
                ->back()
                ->withErrors(['general' => 'Gagal menyimpan data: ' . $e->getMessage()])
                ->withInput();
        }
    }

    public function show(Employe $employee)
    {
        $employee->load(['user.role', 'user.cabang', 'division', 'cabang', 'shift', 'atasan']);
        return view('admin.employees.show', compact('employee'));
    }

    public function edit(Employe $employee)
    {
        $this->authorizeTargetEmployee($employee);

        $divisions = Cache::remember('master_divisions', 300, fn () => Division::all());
        $cabangs = Cache::remember('master_cabangs', 300, fn () => Cabang::all());
        $shifts = Cache::remember('master_shifts', 300, fn () => Shift::all());
        $atasans = $this->getAtasanOptions($employee->id);
        $roles = $this->getAllowedRoles();

        $warningCtx = $this->getRoutingWarningContext($employee->id);

        return view('admin.employees.edit', array_merge(
            compact('employee', 'divisions', 'cabangs', 'roles', 'shifts', 'atasans'),
            $warningCtx
        ));
    }

    public function update(Request $request, Employe $employee)
    {
        $this->authorizeTargetEmployee($employee);
        $this->assertRoleAssignable((int) $request->role_id);

        $allowedRoleIds = $this->getAllowedRoleIds();

        if (!in_array((int) $request->role_id, $allowedRoleIds, true)) {
            return redirect()
                ->back()
                ->withErrors(['role_id' => 'Menu Karyawan hanya diizinkan untuk role Karyawan atau Atasan.'])
                ->withInput();
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'nip' => 'required|string|max:16|unique:employes,nip,' . $employee->id,
            'finger_id' => 'nullable|string|max:32|unique:employes,finger_id,' . $employee->id,
            'email' => 'required|email|max:255|unique:users,email,' . ($employee->user->id ?? 'null'),
            'division_id' => 'required|exists:divisions,id',
            'cabang_id' => 'required|exists:cabangs,id',
            'atasan_id' => 'nullable|exists:employes,id',
            'position' => 'nullable|string|max:255',
            'shift_id' => 'nullable|exists:shifts,id',
            'is_office_bound' => 'nullable|in:0,1',
            'join_date' => 'nullable|date',
            'education' => 'nullable|string|max:255',
            'role_id' => 'required|exists:roles,id',
            'status' => 'required|in:Aktif,Resign',
            'password' => 'nullable|string|min:6|confirmed',
            'avatar_url' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'face_descriptor' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $routingService = app(ApprovalRoutingService::class);
        $candidateAtasanId = $request->filled('atasan_id') ? (int) $request->atasan_id : null;
        if ($candidateAtasanId && Schema::hasColumn('employes', 'atasan_id')) {
            if ($routingService->wouldCreateCycle($employee, $candidateAtasanId)) {
                return redirect()
                    ->back()
                    ->withErrors(['atasan_id' => 'Atasan langsung tidak valid karena memilih diri sendiri atau membentuk siklus hierarki.'])
                    ->withInput();
            }
        }

        DB::beginTransaction();
        try {
            $avatarName = $employee->user->avatar_url ?? null;
            if ($request->hasFile('avatar_url')) {
                if ($avatarName && Storage::exists('public/karyawan/' . $avatarName)) {
                    Storage::delete('public/karyawan/' . $avatarName);
                }
                $file = $request->file('avatar_url');
                $avatarName = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->storeAs('public/karyawan', $avatarName);
            }

            $employeUpdate = [
                'name' => $request->name,
                'nip' => $request->nip,
                'finger_id' => $request->filled('finger_id') ? trim($request->finger_id) : null,
                'email' => $request->email,
                'position' => $request->position ?? ($employee->position ?? ''),
                'status' => $request->status,
                'division_id' => (int) $request->division_id,
                'cabang_id' => (int) $request->cabang_id,
                'shift_id' => $request->filled('shift_id') ? (int) $request->shift_id : null,
                'is_office_bound' => isset($request->is_office_bound) ? (int) $request->is_office_bound : 1,
                'education' => $request->education ?? '',
                'join_date' => $request->join_date,
                'updated_by' => Auth::id(),
            ];

            if (Schema::hasColumn('employes', 'atasan_id')) {
                $employeUpdate['atasan_id'] = $candidateAtasanId;
            }

            $employee->update($employeUpdate);

            $userData = [
                'name' => $request->name,
                'nip' => $request->nip,
                'finger_id' => $request->filled('finger_id') ? trim($request->finger_id) : null,
                'email' => $request->email,
                'id_roles' => (int) $request->role_id,
                'role_id' => (int) $request->role_id,
                'division_id' => (int) $request->division_id,
                'cabang_id' => (int) $request->cabang_id,
                'avatar_url' => $avatarName,
            ];

            if ($request->filled('password')) {
                $userData['password'] = Hash::make($request->password);
            }

            if ($request->filled('face_descriptor')) {
                $userData['face_descriptor'] = $request->face_descriptor;
            }

            if ($employee->user) {
                // Fail-closed: user tanpa permissions diberi preset sesuai role barunya
                if ($employee->user->hasEmptyPermissions()) {
                    $userData['permissions'] = User::defaultModulePermissionsForRoleId((int) $request->role_id);
                }
                $employee->user->update($userData);
            } else {
                $userData['id_employes'] = $employee->id;
                $userData['permissions'] = User::defaultModulePermissionsForRoleId((int) $request->role_id);
                $userData['password'] = Hash::make($request->password ?? 'password123');
                User::create($userData);
            }

            DB::commit();

            /** @var \App\Models\User|null $user */
            $user = Auth::user();
            $routePrefix = $user?->isSuperAdmin() ? 'superadmin.' : 'admin.';
            return redirect()
                ->route($routePrefix . 'employees.index')
                ->with('success', 'Data berhasil diperbarui.');
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()
                ->back()
                ->withErrors(['general' => 'Gagal memperbarui data: ' . $e->getMessage()])
                ->withInput();
        }
    }

    public function destroy(Employe $employee)
    {
        $this->authorizeTargetEmployee($employee);

        $name = $employee->name;

        DB::beginTransaction();
        try {
            if ($employee->user) {
                if ($employee->user->avatar_url && Storage::exists('public/karyawan/' . $employee->user->avatar_url)) {
                    Storage::delete('public/karyawan/' . $employee->user->avatar_url);
                }
                $employee->user->delete();
            }
            $employee->delete();

            DB::commit();

            /** @var \App\Models\User|null $user */
            $user = Auth::user();
            $routePrefix = $user?->isSuperAdmin() ? 'superadmin.' : 'admin.';
            return redirect()
                ->route($routePrefix . 'employees.index')
                ->with('success', 'Data "' . $name . '" berhasil dihapus.');
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()
                ->back()
                ->withErrors(['general' => 'Gagal menghapus data: ' . $e->getMessage()]);
        }
    }

    protected function isPrivilegedRoleId(int $roleId): bool
    {
        return in_array($roleId, array_merge(User::ROLE_SUPERADMIN_IDS, User::ROLE_MANAGEMENT_IDS), true);
    }

    protected function assertRoleAssignable(int $roleId): void
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        if (!$user?->isSuperAdmin() && $this->isPrivilegedRoleId($roleId)) {
            abort(403, 'Admin HRD tidak diizinkan menetapkan role Super Admin maupun Management/Owner.');
        }
    }

    protected function authorizeTargetEmployee(Employe $employee): void
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        if ($user?->isSuperAdmin()) {
            return;
        }

        $targetUser = $employee->user;
        if ($targetUser && ($targetUser->isSuperAdmin() || $targetUser->isManagement())) {
            abort(403, 'Admin HRD tidak diizinkan mengubah atau menghapus akun Super Admin maupun Management/Owner.');
        }
    }

    protected function getAllowedRoles()
    {
        $roles = Role::whereIn('id', [3, 4])->get();
        if ($roles->isEmpty()) {
            $roles = Role::where(function ($q) {
                $q->where('name', 'LIKE', '%karyawan%')
                    ->orWhere('name', 'LIKE', '%atasan%')
                    ->orWhere('name', 'LIKE', '%spv%');
            })->get();
        }

        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        if (!$user?->isSuperAdmin()) {
            $roles = $roles->reject(fn(Role $role) => $this->isPrivilegedRoleId((int) $role->id))->values();
        }

        return $roles;
    }

    protected function getAllowedRoleIds(): array
    {
        return $this->getAllowedRoles()->pluck('id')->map(fn($id) => (int) $id)->all();
    }

    protected function getRoutingWarningContext(?int $employeeId = null): array
    {
        $routingService = app(ApprovalRoutingService::class);

        $divisionsWithManagerIds = Employe::with('user')
            ->whereNotNull('division_id')
            ->when($employeeId, fn($q) => $q->where('id', '!=', $employeeId))
            ->where(function ($q) {
                $q->whereNull('status')->orWhere('status', 'Aktif');
            })
            ->whereHas('user', function ($q) {
                $q->where(function ($roleQ) {
                    $roleQ->where('id_roles', ApprovalRoutingService::ROLE_ATASAN)
                        ->orWhere('role_id', ApprovalRoutingService::ROLE_ATASAN);
                });
            })
            ->get()
            ->filter(fn(Employe $emp) => $routingService->resolvePositionLevel($emp) >= ApprovalRoutingService::LEVEL_MANAGER)
            ->pluck('division_id')
            ->map(fn($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $customRouteEmployeIds = [];
        $customRouteDivisionIds = [];

        if (Schema::hasTable('approval_routes')) {
            $activeRoutes = ApprovalRoute::active()->get();
            $customRouteEmployeIds = $activeRoutes
                ->whereNotNull('employe_id')
                ->pluck('employe_id')
                ->map(fn($id) => (int) $id)
                ->unique()
                ->values()
                ->all();

            $customRouteDivisionIds = $activeRoutes
                ->whereNull('employe_id')
                ->whereNotNull('division_id')
                ->pluck('division_id')
                ->map(fn($id) => (int) $id)
                ->unique()
                ->values()
                ->all();
        }

        return compact('divisionsWithManagerIds', 'customRouteEmployeIds', 'customRouteDivisionIds');
    }

    protected function getAtasanOptions(?int $excludeEmployeId = null)
    {
        return Employe::with(['user', 'division'])
            ->when($excludeEmployeId, fn($q) => $q->where('id', '!=', $excludeEmployeId))
            ->whereHas('user', fn($q) => $q->whereIn('id_roles', [3, 5]))
            ->orderBy('name')
            ->get();
    }
}
