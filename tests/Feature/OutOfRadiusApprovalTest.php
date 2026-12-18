<?php

namespace Tests\Feature;

use App\Models\AbsenMasuk;
use App\Models\AbsensiHarian;
use App\Models\Cabang;
use App\Models\Division;
use App\Models\Employe;
use App\Models\Shift;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\LocationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class OutOfRadiusApprovalTest extends TestCase
{
    use DatabaseTransactions;

    private LocationService $locationService;
    private AttendanceService $attendanceService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->locationService = app(LocationService::class);
        $this->attendanceService = app(AttendanceService::class);
    }

    private function createBranch(): Cabang
    {
        return Cabang::create([
            'name'         => 'Cabang Test ' . uniqid(),
            'address'      => 'Jl. Test Jakarta',
            'latitude'     => -6.200000,
            'longitude'    => 106.816666,
            'radius_meter' => 100,
            'timezone'     => 'Asia/Jakarta',
        ]);
    }

    private function createEmployeeUser(
        Cabang $cabang,
        Division $division,
        bool $isOfficeBound = true,
        int $roleId = 4,
        ?int $atasanEmployeId = null,
        ?Shift $shift = null,
        ?array $permissions = null
    ): User {
        $unique = uniqid('oor_', true);
        $nip = substr(preg_replace('/\D/', '', md5($unique)), 0, 12);

        $employe = Employe::create([
            'name'            => 'Emp OOR ' . $unique,
            'nip'             => $nip,
            'email'           => $unique . '@example.test',
            'position'        => 'Staff',
            'education'       => 'S1',
            'join_date'       => '2026-01-01',
            'division_id'     => $division->id,
            'cabang_id'       => $cabang->id,
            'shift_id'        => $shift?->id,
            'atasan_id'       => $atasanEmployeId,
            'is_office_bound' => $isOfficeBound,
            'face_descriptor' => '[0.1,0.2,0.3]',
            'status'          => 'Aktif',
            'created_by'      => 1,
            'updated_by'      => 1,
        ]);

        $user = User::create([
            'name'        => 'User OOR ' . $unique,
            'nip'         => $nip,
            'email'       => $unique . '@example.test',
            'password'    => bcrypt('password'),
            'id_roles'    => $roleId,
            'role_id'     => $roleId,
            'permissions' => $permissions,
            'id_employes' => $employe->id,
            'division_id' => $division->id,
            'cabang_id'   => $cabang->id,
        ]);

        return $user->load('employe.division', 'employe.cabang', 'employe.shift');
    }

    private function sampleBase64Png(): string
    {
        // 1x1 pixel valid PNG
        return 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
    }

    // ---------------------------------------------------------------- 1. Radius GPS murni mengikuti is_office_bound

    public function test_non_office_bound_employees_are_never_flagged_out_of_radius_while_office_bound_field_division_is_checked(): void
    {
        $cabang = $this->createBranch();
        $divLapangan = Division::create(['name' => 'Lapangan ' . uniqid(), 'is_lapangan' => true]);
        $divKantor = Division::create(['name' => 'Kantor ' . uniqid(), 'is_lapangan' => false]);

        $lapanganOffLocation = $this->createEmployeeUser($cabang, $divLapangan, false);
        $lapanganOnLocation = $this->createEmployeeUser($cabang, $divLapangan, true);
        $nonBoundKantor = $this->createEmployeeUser($cabang, $divKantor, false);

        // Koordinat sangat jauh (~5 km dari cabang)
        $evalLapanganOff = $this->locationService->evaluateOfficeLocation($lapanganOffLocation, -6.250000, 106.850000);
        $evalLapanganOn = $this->locationService->evaluateOfficeLocation($lapanganOnLocation, -6.250000, 106.850000);
        $evalNonBound = $this->locationService->evaluateOfficeLocation($nonBoundKantor, -6.250000, 106.850000);

        $this->assertFalse($evalLapanganOff['is_out_of_radius']);
        $this->assertTrue($evalLapanganOn['is_out_of_radius']);
        $this->assertFalse($evalNonBound['is_out_of_radius']);
    }

    // ---------------------------------------------------------------- 2. Karyawan Kantor Luar Radius: Wajib Alasan -> Pending & Tidak Dihitung Hadir

    public function test_office_employee_out_of_radius_requires_reason_and_saves_as_pending(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-10 09:00:00', 'Asia/Jakarta'));

        try {
            $cabang = $this->createBranch();
            $divKantor = Division::create(['name' => 'Kantor ' . uniqid(), 'is_lapangan' => false]);
            $shift = Shift::create([
                'nama_shift'      => 'Shift Pagi ' . uniqid(),
                'jam_masuk'       => '08:00:00',
                'jam_pulang'      => '17:00:00',
                'toleransi_menit' => 15,
                'pola_kerja'      => ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'],
            ]);

            $user = $this->createEmployeeUser($cabang, $divKantor, true, 4, null, $shift);

            // Tanpa alasan -> 422
            $this->actingAs($user)
                ->postJson('/absensi/absen-masuk', [
                    'latitude'  => -6.250000,
                    'longitude' => 106.850000,
                    'foto'      => $this->sampleBase64Png(),
                    'desc'      => '',
                ])
                ->assertStatus(422);

            // Dengan alasan dinas luar -> 200 & pending
            $this->actingAs($user)
                ->postJson('/absensi/absen-masuk', [
                    'latitude'  => -6.250000,
                    'longitude' => 106.850000,
                    'foto'      => $this->sampleBase64Png(),
                    'desc'      => 'Kunjungan klien di Bekasi',
                ])
                ->assertOk()
                ->assertJson(['success' => true]);

            $daily = AbsensiHarian::where('user_id', $user->id)->whereDate('tanggal', '2026-12-10')->first();
            $this->assertNotNull($daily);
            $this->assertTrue($daily->is_out_of_radius);
            $this->assertSame('pending', $daily->approval_status);
            $this->assertSame('pending', AbsenMasuk::find($daily->id_attendance_in)->approval_status);

            // Status pending TIDAK boleh masuk hitungan approvedAttendance()
            $this->assertSame(0, AbsensiHarian::approvedAttendance()->where('user_id', $user->id)->count());
        } finally {
            Carbon::setTestNow();
        }
    }

    // ---------------------------------------------------------------- 3. Approve & Reject oleh Atasan Tim + Proteksi Atasan Divisi Lain

    public function test_atasan_can_approve_subordinate_and_other_atasan_is_forbidden(): void
    {
        $cabang = $this->createBranch();
        $divA = Division::create(['name' => 'Divisi A ' . uniqid(), 'is_lapangan' => false]);
        $divB = Division::create(['name' => 'Divisi B ' . uniqid(), 'is_lapangan' => false]);

        $atasanA = $this->createEmployeeUser($cabang, $divA, true, 3);
        $atasanB = $this->createEmployeeUser($cabang, $divB, true, 3);
        $staffA = $this->createEmployeeUser($cabang, $divA, true, 4, $atasanA->employe->id);

        $inRes = $this->attendanceService->recordCheckIn($staffA, [
            'latitude'         => -6.250000,
            'longitude'        => 106.850000,
            'foto'             => 'selfie.jpg',
            'desc'             => 'Dinas luar klien',
            'is_out_of_radius' => true,
            'approval_status'  => AttendanceService::APPROVAL_PENDING,
        ], Carbon::parse('2026-12-10 08:30:00', 'Asia/Jakarta'), 'Asia/Jakarta');

        $daily = $inRes['absensi_harian'];

        // Atasan Divisi B tidak boleh menyetujui staf Divisi A -> 403
        $this->actingAs($atasanB)
            ->post("/atasan/out-of-radius-approval/{$daily->id}/approve")
            ->assertForbidden();

        // Atasan Divisi A menyetujui -> redirect sukses & status berubah menjadi approved
        $this->actingAs($atasanA)
            ->post("/atasan/out-of-radius-approval/{$daily->id}/approve")
            ->assertRedirect();

        $daily->refresh();
        $this->assertSame('approved', $daily->approval_status);
        $this->assertSame($atasanA->id, (int) $daily->approved_by);
        $this->assertNotNull($daily->approved_at);
        $this->assertSame('approved', AbsenMasuk::find($daily->id_attendance_in)->approval_status);
        $this->assertSame(1, AbsensiHarian::approvedAttendance()->where('user_id', $staffA->id)->count());
    }

    public function test_admin_hrd_can_reject_out_of_radius_and_record_stays_excluded_from_approved(): void
    {
        $cabang = $this->createBranch();
        $div = Division::create(['name' => 'Divisi C ' . uniqid(), 'is_lapangan' => false]);

        $admin = $this->createEmployeeUser($cabang, $div, true, 2, null, null, ['absensi' => true]);
        $staff = $this->createEmployeeUser($cabang, $div, true, 4);

        $inRes = $this->attendanceService->recordCheckIn($staff, [
            'latitude'         => -6.250000,
            'longitude'        => 106.850000,
            'foto'             => 'selfie.jpg',
            'desc'             => 'Meeting di luar',
            'is_out_of_radius' => true,
            'approval_status'  => AttendanceService::APPROVAL_PENDING,
        ], Carbon::parse('2026-12-10 08:30:00', 'Asia/Jakarta'), 'Asia/Jakarta');

        $daily = $inRes['absensi_harian'];

        $this->actingAs($admin)
            ->post("/admin/out-of-radius-approval/{$daily->id}/reject", [
                'rejection_reason' => 'Tidak ada surat tugas dinas luar.',
            ])
            ->assertRedirect();

        $daily->refresh();
        $this->assertSame('rejected', $daily->approval_status);
        $this->assertSame('Tidak ada surat tugas dinas luar.', $daily->rejection_reason);
        $this->assertSame($admin->id, (int) $daily->approved_by);
        $this->assertSame('rejected', AbsenMasuk::find($daily->id_attendance_in)->approval_status);
        $this->assertSame(0, AbsensiHarian::approvedAttendance()->where('user_id', $staff->id)->count());
    }
}
