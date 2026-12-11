<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Middleware\CheckModulePermission;
use App\Http\Middleware\RoleMiddleware;
use App\Models\Employe;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/**
 * Test RBAC ini sengaja TIDAK menyentuh database (user & role dibuat in-memory),
 * sehingga aman dijalankan terhadap konfigurasi DB lokal tanpa risiko menghapus data.
 */
class AuthAndRbacTest extends TestCase
{
    private function makeUser(int $roleId, ?array $permissions = null, string $roleName = ''): User
    {
        $user = new User([
            'name' => 'Tester',
            'id_roles' => $roleId,
            'permissions' => $permissions,
        ]);
        $user->id = 9000 + $roleId;
        // Hindari lazy-load ke DB saat middleware membaca $user->role
        $user->setRelation('role', new Role(['name' => $roleName]));

        return $user;
    }

    private function passesRole(User $user, string ...$roles): bool
    {
        Auth::setUser($user);
        try {
            (new RoleMiddleware())->handle(Request::create('/x'), fn () => response('ok'), ...$roles);
            return true;
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
            return false;
        }
    }

    private function passesPermission(User $user, string $module): bool
    {
        Auth::setUser($user);
        try {
            (new CheckModulePermission())->handle(Request::create('/x'), fn () => response('ok'), $module);
            return true;
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
            return false;
        }
    }

    // ---------------------------------------------------------------- Login / dashboard redirect

    public static function dashboardRoleProvider(): array
    {
        return [
            'superadmin' => [1, 'superadmin.dashboard'],
            'superadmin legacy' => [101, 'superadmin.dashboard'],
            'admin' => [2, 'admin.dashboard'],
            'atasan' => [3, 'atasan.dashboard'],
            'karyawan' => [4, 'karyawan.dashboard'],
            'management' => [5, 'management.dashboard'],
            'management legacy' => [105, 'management.dashboard'],
            'finance' => [6, 'finance.dashboard'],
            'finance legacy' => [106, 'finance.dashboard'],
        ];
    }

    /** @dataProvider dashboardRoleProvider */
    public function test_dashboard_route_name_per_role(int $roleId, string $expected): void
    {
        $this->assertSame($expected, $this->makeUser($roleId)->dashboardRouteName());
    }

    public function test_unknown_role_has_no_dashboard_route(): void
    {
        $this->assertNull($this->makeUser(77)->dashboardRouteName());
    }

    /** @dataProvider dashboardRoleProvider */
    public function test_dashboard_url_redirects_by_role_id(int $roleId, string $expected): void
    {
        $response = $this->actingAs($this->makeUser($roleId, null, 'Nama Bebas'))->get('/dashboard');

        $response->assertRedirect(route($expected));
    }

    public function test_dashboard_url_with_unknown_role_goes_to_login(): void
    {
        $this->actingAs($this->makeUser(77))->get('/dashboard')->assertRedirect(route('login'));
    }

    // ---------------------------------------------------------------- hasPermission fail-closed

    public function test_admin_with_null_or_empty_permissions_is_denied_everything(): void
    {
        foreach ([null, []] as $perm) {
            $admin = $this->makeUser(2, $perm);
            foreach (User::MODULE_PERMISSION_KEYS as $key) {
                $this->assertFalse($admin->hasPermission($key), "Admin permissions=" . json_encode($perm) . " tidak boleh punya {$key}");
            }
        }
    }

    public function test_non_super_roles_with_null_permissions_are_denied(): void
    {
        foreach ([3, 4, 5, 6, 105, 106] as $roleId) {
            $this->assertFalse($this->makeUser($roleId)->hasPermission('payroll'), "role {$roleId}");
        }
    }

    public function test_explicit_permission_grants_only_that_module(): void
    {
        $admin = $this->makeUser(2, ['employees' => true, 'payroll' => false]);

        $this->assertTrue($admin->hasPermission('employees'));
        $this->assertFalse($admin->hasPermission('payroll'));
        $this->assertFalse($admin->hasPermission('master_data'));
    }

    public function test_superadmin_keeps_full_access_with_empty_permissions(): void
    {
        foreach ([1, 101] as $roleId) {
            $sa = $this->makeUser($roleId);
            foreach (User::MODULE_PERMISSION_KEYS as $key) {
                $this->assertTrue($sa->hasPermission($key), "role {$roleId} {$key}");
            }
        }
    }

    public function test_superadmin_explicit_override_false_is_respected(): void
    {
        $sa = $this->makeUser(1, ['system_users' => false]);

        $this->assertFalse($sa->hasPermission('system_users'));
        $this->assertTrue($sa->hasPermission('payroll'));
    }

    public function test_default_presets_per_role(): void
    {
        $admin = User::defaultModulePermissionsForRoleId(2);
        $this->assertTrue($admin['employees']);
        $this->assertTrue($admin['payroll']);
        $this->assertFalse($admin['system_users']);

        $finance = User::defaultModulePermissionsForRoleId(6);
        $this->assertTrue($finance['payroll']);
        $this->assertFalse($finance['employees']);

        $mgmt = User::defaultModulePermissionsForRoleId(105);
        $this->assertTrue($mgmt['requests']);
        $this->assertFalse($mgmt['employees']);

        $this->assertSame([], User::defaultModulePermissionsForRoleId(4));
    }

    public function test_has_empty_permissions(): void
    {
        $this->assertTrue($this->makeUser(2, null)->hasEmptyPermissions());
        $this->assertTrue($this->makeUser(2, [])->hasEmptyPermissions());
        $this->assertFalse($this->makeUser(2, ['employees' => false])->hasEmptyPermissions());
    }

    // ---------------------------------------------------------------- Route-level (403 sebelum controller/DB)

    public function test_admin_without_permissions_gets_403_on_protected_admin_routes(): void
    {
        $admin = $this->makeUser(2, null, 'Admin');

        $this->actingAs($admin)->get('/admin/employees')->assertForbidden();
        $this->actingAs($admin)->get('/admin/divisions')->assertForbidden();
        $this->actingAs($admin)->get('/admin/payroll')->assertForbidden();
    }

    public function test_admin_with_only_employees_permission_is_denied_payroll(): void
    {
        $admin = $this->makeUser(2, ['employees' => true], 'Admin');

        $this->actingAs($admin)->get('/admin/payroll')->assertForbidden();
    }

    public function test_finance_and_management_without_permissions_get_403_on_payroll(): void
    {
        $this->actingAs($this->makeUser(6, null, 'Finance'))->get('/finance/payroll')->assertForbidden();
        $this->actingAs($this->makeUser(5, null, 'Management'))->get('/management/payroll')->assertForbidden();
    }

    public function test_karyawan_cannot_reach_admin_or_superadmin_routes(): void
    {
        $karyawan = $this->makeUser(4, null, 'Karyawan');

        $this->actingAs($karyawan)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($karyawan)->get('/superadmin/dashboard')->assertForbidden();
    }

    // ---------------------------------------------------------------- Middleware langsung

    public function test_module_permission_middleware_allows_permitted_and_superadmin(): void
    {
        $this->assertTrue($this->passesPermission($this->makeUser(2, ['payroll' => true]), 'payroll'));
        $this->assertFalse($this->passesPermission($this->makeUser(2, null), 'payroll'));
        $this->assertTrue($this->passesPermission($this->makeUser(101, null), 'payroll'));
    }

    public function test_role_middleware_matches_numeric_ids(): void
    {
        $this->assertTrue($this->passesRole($this->makeUser(106, null, 'Finance'), '6,106,finance,keuangan'));
        $this->assertTrue($this->passesRole($this->makeUser(101, null, 'Super Admin'), '1', '101'));
        $this->assertFalse($this->passesRole($this->makeUser(4, null, 'Karyawan'), '1', '101'));
    }

    public function test_role_middleware_name_match_is_exact_not_substring(): void
    {
        // Nama mirip tidak boleh lolos
        $this->assertFalse($this->passesRole($this->makeUser(4, null, 'Staff Finance'), '6,106,finance,keuangan'));
        $this->assertFalse($this->passesRole($this->makeUser(4, null, 'Admin Keuangan'), '6,106,finance,keuangan'));
        $this->assertFalse($this->passesRole($this->makeUser(4, null, 'Sub Management'), '5,105,management,owner'));

        // Nama persis tetap lolos
        $this->assertTrue($this->passesRole($this->makeUser(99, null, 'Finance'), '6,106,finance,keuangan'));
        $this->assertTrue($this->passesRole($this->makeUser(99, null, 'Owner'), '5,105,management,owner'));
    }

    // ---------------------------------------------------------------- Eskalasi hak akses di EmployeeController

    public function test_admin_hrd_cannot_store_superadmin_or_management_role(): void
    {
        $admin = $this->makeUser(2, ['employees' => true], 'Admin');

        foreach ([1, 101, 5, 105] as $privilegedRoleId) {
            $this->actingAs($admin)
                ->post('/admin/employees', ['role_id' => $privilegedRoleId])
                ->assertForbidden();
        }
    }

    public function test_admin_hrd_cannot_edit_update_or_destroy_privileged_employee(): void
    {
        $admin = $this->makeUser(2, ['employees' => true], 'Admin');
        Auth::setUser($admin);

        $controller = new EmployeeController();

        foreach ([1, 101, 5, 105] as $privilegedRoleId) {
            $targetEmployee = new Employe(['name' => 'Pejabat']);
            $targetEmployee->id = 8000 + $privilegedRoleId;
            $targetEmployee->setRelation('user', $this->makeUser($privilegedRoleId));

            foreach (['edit', 'update', 'destroy'] as $action) {
                $status = null;
                try {
                    if ($action === 'update') {
                        $controller->update(Request::create('/admin/employees/' . $targetEmployee->id, 'PUT', ['role_id' => 4]), $targetEmployee);
                    } else {
                        $controller->{$action}($targetEmployee);
                    }
                } catch (HttpException $e) {
                    $status = $e->getStatusCode();
                }

                $this->assertSame(403, $status, "Admin HRD harus ditolak 403 saat {$action} akun role {$privilegedRoleId}");
            }
        }
    }
}
