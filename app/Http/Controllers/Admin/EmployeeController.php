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
use Illuminate\Http\UploadedFile;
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

        $employees = $query->orderBy('id', 'desc')->paginate(15);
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
            'session_mode' => 'nullable|in:follow_division,single,multi',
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

        $descriptorCheck = $this->normalizeFaceDescriptor($request->input('face_descriptor'));
        if (!$descriptorCheck['valid']) {
            return redirect()
                ->back()
                ->withErrors(['face_descriptor' => 'Data descriptor wajah tidak valid. Silakan unggah ulang foto wajah yang jelas.'])
                ->withInput();
        }
        $normalizedDescriptor = $descriptorCheck['value'];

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

        $uploadedPaths = [];
        $publicDisk = Storage::disk('public');

        DB::beginTransaction();
        try {
            $avatarName = null;
            $facePath = null;
            if ($request->hasFile('avatar_url')) {
                $stored = $this->storeEmployeePhoto($request->file('avatar_url'));
                $avatarName = $stored['avatar_name'];
                $facePath = $stored['face_path'];
                $uploadedPaths = $stored['uploaded_paths'];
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
                'session_mode' => $request->input('session_mode') ?: Employe::SESSION_MODE_FOLLOW_DIVISION,
                'education' => $request->education ?? '',
                'join_date' => $request->join_date,
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ];

            if ($facePath !== null) {
                $employeData['avatar'] = $facePath;
            }

            if ($normalizedDescriptor !== null) {
                $employeData['face_descriptor'] = $normalizedDescriptor;
            }

            if (Schema::hasColumn('employes', 'atasan_id')) {
                $employeData['atasan_id'] = $candidateAtasanId;
            }

            $employee = Employe::create($employeData);

            User::create([
                'name' => $request->name,
                'nip' => $request->nip,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'id_roles' => (int) $request->role_id,
                'role_id' => (int) $request->role_id,
                'division_id' => (int) $request->division_id,
                'cabang_id' => (int) $request->cabang_id,
                'id_employes' => $employee->id,
                'permissions' => User::defaultModulePermissionsForRoleId((int) $request->role_id),
                'avatar_url' => $avatarName,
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
            if (!empty($uploadedPaths)) {
                $publicDisk->delete($uploadedPaths);
            }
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
            'session_mode' => 'nullable|in:follow_division,single,multi',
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

        $descriptorCheck = $this->normalizeFaceDescriptor($request->input('face_descriptor'));
        if (!$descriptorCheck['valid']) {
            return redirect()
                ->back()
                ->withErrors(['face_descriptor' => 'Data descriptor wajah tidak valid. Silakan unggah ulang foto wajah yang jelas.'])
                ->withInput();
        }
        $normalizedDescriptor = $descriptorCheck['value'];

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

        $oldAvatarName = $employee->user?->avatar_url;
        $oldFacePath = $employee->avatar;
        $uploadedPaths = [];
        $publicDisk = Storage::disk('public');

        DB::beginTransaction();
        try {
            $newAvatarName = null;
            $newFacePath = null;
            if ($request->hasFile('avatar_url')) {
                $stored = $this->storeEmployeePhoto($request->file('avatar_url'));
                $newAvatarName = $stored['avatar_name'];
                $newFacePath = $stored['face_path'];
                $uploadedPaths = $stored['uploaded_paths'];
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
                'session_mode' => $request->input('session_mode') ?: Employe::SESSION_MODE_FOLLOW_DIVISION,
                'education' => $request->education ?? '',
                'join_date' => $request->join_date,
                'updated_by' => Auth::id(),
            ];

            if ($newFacePath !== null) {
                $employeUpdate['avatar'] = $newFacePath;
            }

            if ($normalizedDescriptor !== null) {
                $employeUpdate['face_descriptor'] = $normalizedDescriptor;
            }

            if (Schema::hasColumn('employes', 'atasan_id')) {
                $employeUpdate['atasan_id'] = $candidateAtasanId;
            }

            $employee->update($employeUpdate);

            $userData = [
                'name' => $request->name,
                'nip' => $request->nip,
                'email' => $request->email,
                'id_roles' => (int) $request->role_id,
                'role_id' => (int) $request->role_id,
                'division_id' => (int) $request->division_id,
                'cabang_id' => (int) $request->cabang_id,
            ];

            if ($newAvatarName !== null) {
                $userData['avatar_url'] = $newAvatarName;
            }

            if ($request->filled('password')) {
                $userData['password'] = Hash::make($request->password);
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

            // Hapus file foto lama hanya setelah transaksi database sukses di-commit
            if ($newAvatarName !== null && $oldAvatarName && $oldAvatarName !== $newAvatarName && $publicDisk->exists('karyawan/' . $oldAvatarName)) {
                $publicDisk->delete('karyawan/' . $oldAvatarName);
            }
            if ($newFacePath !== null && $oldFacePath && $oldFacePath !== $newFacePath && $publicDisk->exists($oldFacePath)) {
                $publicDisk->delete($oldFacePath);
            }

            /** @var \App\Models\User|null $user */
            $user = Auth::user();
            $routePrefix = $user?->isSuperAdmin() ? 'superadmin.' : 'admin.';
            return redirect()
                ->route($routePrefix . 'employees.index')
                ->with('success', 'Data berhasil diperbarui.');
        } catch (\Throwable $e) {
            DB::rollBack();
            if (!empty($uploadedPaths)) {
                $publicDisk->delete($uploadedPaths);
            }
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
        $oldAvatarName = $employee->user?->avatar_url;
        $oldFacePath = $employee->avatar;
        $publicDisk = Storage::disk('public');

        DB::beginTransaction();
        try {
            if ($employee->user) {
                $employee->user->delete();
            }
            $employee->delete();

            DB::commit();

            if ($oldAvatarName && $publicDisk->exists('karyawan/' . $oldAvatarName)) {
                $publicDisk->delete('karyawan/' . $oldAvatarName);
            }
            if ($oldFacePath && $publicDisk->exists($oldFacePath)) {
                $publicDisk->delete($oldFacePath);
            }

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

    /**
     * Validasi dan normalisasi descriptor wajah (wajib array JSON 128 angka float jika diisi).
     *
     * @return array{valid: bool, value: ?string}
     */
    protected function normalizeFaceDescriptor(?string $raw): array
    {
        if ($raw === null || trim($raw) === '') {
            return ['valid' => true, 'value' => null];
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded) || count($decoded) !== 128) {
            return ['valid' => false, 'value' => null];
        }

        $normalized = [];
        foreach ($decoded as $val) {
            if ((!is_int($val) && !is_float($val) && !is_numeric($val)) || !is_finite((float) $val)) {
                return ['valid' => false, 'value' => null];
            }
            $normalized[] = (float) $val;
        }

        return ['valid' => true, 'value' => json_encode($normalized)];
    }

    /**
     * Simpan foto profil ke disk public (karyawan/) dan salinan referensi wajah (faces/).
     *
     * @return array{avatar_name: string, face_path: ?string, uploaded_paths: array<int, string>}
     */
    protected function storeEmployeePhoto(UploadedFile $file): array
    {
        $publicDisk = Storage::disk('public');
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'jpg');
        $uniqueBase = time() . '_' . uniqid();
        $avatarName = $uniqueBase . '.' . $ext;

        $storedProfilePath = $file->storeAs('karyawan', $avatarName, 'public');
        if ($storedProfilePath === false) {
            throw new \RuntimeException('Gagal menyimpan file foto profil.');
        }

        $uploadedPaths = [$storedProfilePath];
        $facePath = 'faces/' . $uniqueBase . '.' . $ext;
        if ($publicDisk->copy($storedProfilePath, $facePath)) {
            $uploadedPaths[] = $facePath;
        } else {
            $facePath = null;
        }

        return [
            'avatar_name' => $avatarName,
            'face_path' => $facePath,
            'uploaded_paths' => $uploadedPaths,
        ];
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
