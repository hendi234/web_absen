<?php

namespace Tests\Feature;

use App\Models\AbsensiHarian;
use App\Models\Division;
use App\Models\Employe;
use App\Models\LeaveType;
use App\Models\OvertimeRequest;
use App\Models\TimeOffRequest;
use App\Models\User;
use App\Services\AtasanApprovalService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AtasanApprovalServiceTest extends TestCase
{
    use DatabaseTransactions;

    private function createMember(Division $division, int $roleId, string $position = 'Staff', ?int $atasanEmployeId = null): User
    {
        $unique = uniqid('app_', true);
        $nip = substr(preg_replace('/\D/', '', md5($unique)), 0, 12);

        $employe = Employe::create([
            'name'        => 'Emp ' . $unique,
            'nip'         => $nip,
            'email'       => $unique . '@example.test',
            'position'    => $position,
            'education'   => 'S1',
            'join_date'   => '2026-01-01',
            'division_id' => $division->id,
            'atasan_id'   => $atasanEmployeId,
            'status'      => 'Aktif',
            'created_by'  => 1,
            'updated_by'  => 1,
        ]);

        $user = User::create([
            'name'        => 'User ' . $unique,
            'nip'         => $nip,
            'email'       => $unique . '@example.test',
            'password'    => bcrypt('password'),
            'id_roles'    => $roleId,
            'role_id'     => $roleId,
            'id_employes' => $employe->id,
            'division_id' => $division->id,
        ]);

        return $user->load('employe.division');
    }

    public function test_atasan_can_approve_subordinate_time_off_via_dashboard_json_and_service(): void
    {
        $divA = Division::create(['name' => 'Divisi Approval A ' . uniqid(), 'is_lapangan' => false]);
        $divB = Division::create(['name' => 'Divisi Approval B ' . uniqid(), 'is_lapangan' => false]);

        $managerA = $this->createMember($divA, 3, 'Manager');
        $managerB = $this->createMember($divB, 3, 'Manager');
        $staffA = $this->createMember($divA, 4, 'Staff', $managerA->employe->id);

        $leaveType = LeaveType::first() ?? LeaveType::create([
            'name'          => 'Izin Test',
            'code'          => 'IZN' . rand(10, 99),
            'default_quota' => 0,
            'is_deducted'   => false,
        ]);

        $req = TimeOffRequest::create([
            'employes_id'         => $staffA->employe->id,
            'leave_type_id'       => $leaveType->id,
            'start_date'          => '2026-12-20',
            'end_date'            => '2026-12-20',
            'total_days'          => 1,
            'reason'              => 'Keperluan keluarga',
            'status'              => 'pending',
            'manager_status'      => 'pending',
            'current_approver_id' => $managerA->employe->id,
        ]);

        // Manager B (divisi lain) ditolak 403
        $this->actingAs($managerB)
            ->postJson("/atasan/approve/{$req->id}", ['type' => 'time_off'])
            ->assertStatus(403)
            ->assertJson(['success' => false]);

        // Manager A (atasan langsung) menyetujui -> 200 JSON, tanpa bergantung session flash
        $this->actingAs($managerA)
            ->postJson("/atasan/approve/{$req->id}", ['type' => 'time_off'])
            ->assertOk()
            ->assertJson(['success' => true]);

        $req->refresh();
        $this->assertSame('approved', $req->status);
        $this->assertSame($managerA->employe->id, (int) $req->manager_approved_by);

        // Approve ulang harus mengembalikan 422
        $this->actingAs($managerA)
            ->postJson("/atasan/approve/{$req->id}", ['type' => 'time_off'])
            ->assertStatus(422)
            ->assertJson(['success' => false]);
    }

    public function test_atasan_can_reject_subordinate_overtime_via_dashboard_json(): void
    {
        $div = Division::create(['name' => 'Divisi OT ' . uniqid(), 'is_lapangan' => false]);
        $manager = $this->createMember($div, 3, 'Manager');
        $staff = $this->createMember($div, 4, 'Staff', $manager->employe->id);

        $ot = OvertimeRequest::create([
            'employes_id'         => $staff->employe->id,
            'overtime_date'       => '2026-12-20',
            'time_start'          => '18:00:00',
            'time_end'            => '20:00:00',
            'overtime_duration'   => 2,
            'reason'              => 'Menyelesaikan laporan',
            'status'              => 'pending',
            'manager_status'      => 'pending',
            'current_approver_id' => $manager->employe->id,
        ]);

        $this->actingAs($manager)
            ->postJson("/atasan/reject/{$ot->id}", [
                'type'   => 'overtime',
                'reason' => 'Pekerjaan bisa dilanjutkan besok.',
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $ot->refresh();
        $this->assertSame('rejected', $ot->status);
        $this->assertSame('Pekerjaan bisa dilanjutkan besok.', $ot->manager_rejected_reason);
    }

    public function test_absensi_harian_user_accessor_avoids_n_plus_1_when_eager_loaded(): void
    {
        $div = Division::create(['name' => 'Divisi N1 ' . uniqid(), 'is_lapangan' => false]);
        $user = $this->createMember($div, 4, 'Staff');

        $daily = AbsensiHarian::create([
            'user_id' => $user->id,
            'tanggal' => '2026-12-20',
            'status'  => false,
        ]);

        $loaded = AbsensiHarian::with('user')->where('id', $daily->id)->first();

        DB::enableQueryLog();
        DB::flushQueryLog();

        $resolvedUser = $loaded->user;
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertSame($user->id, $resolvedUser->id);
        $this->assertCount(0, $queries, 'Mengakses $absensi->user yang sudah di-eager load tidak boleh memicu query tambahan.');
    }
}
