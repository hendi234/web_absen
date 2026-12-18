<?php

namespace Tests\Feature;

use App\Models\AbsenKeluar;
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
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AttendanceRuleSeparationTest extends TestCase
{
    use DatabaseTransactions;

    private AttendanceService $attendanceService;
    private LocationService $locationService;

    /** @var array<int, string> */
    private array $createdFotoPaths = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->attendanceService = app(AttendanceService::class);
        $this->locationService = app(LocationService::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        if (!empty($this->createdFotoPaths)) {
            Storage::disk('public')->delete(array_unique($this->createdFotoPaths));
            $this->createdFotoPaths = [];
        }

        parent::tearDown();
    }

    private function sampleBase64Png(): string
    {
        return 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
    }

    private function createBranch(): Cabang
    {
        return Cabang::create([
            'name'         => 'Cabang SepRule ' . uniqid(),
            'address'      => 'Jl. Pemisahan Aturan No. 1',
            'latitude'     => -6.200000,
            'longitude'    => 106.816666,
            'radius_meter' => 100,
            'timezone'     => 'Asia/Jakarta',
        ]);
    }

    private function createShift(
        string $name = 'Reguler (08:00 - 17:00)',
        array $polaKerja = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'],
        string $sessionMode = Employe::SESSION_MODE_FOLLOW_DIVISION,
        string $jamMasuk = '08:00:00',
        string $jamPulang = '17:00:00'
    ): Shift {
        return Shift::create([
            'nama_shift'            => $name,
            'jam_masuk'             => $jamMasuk,
            'jam_pulang'            => $jamPulang,
            'toleransi_menit'       => 10,
            'jam_istirahat_mulai'   => '12:00:00',
            'jam_istirahat_selesai' => '13:00:00',
            'pola_kerja'            => $polaKerja,
            'session_mode'          => $sessionMode,
        ]);
    }

    private function createEmployeeUser(
        Cabang $cabang,
        Division $division,
        ?Shift $shift = null,
        bool $isOfficeBound = true,
        string $sessionMode = Employe::SESSION_MODE_FOLLOW_DIVISION,
        int $roleId = 4
    ): User {
        $unique = uniqid('sep_', true);
        $nip = substr(preg_replace('/\D/', '', md5($unique)), 0, 12);

        $employe = Employe::create([
            'name'            => 'Emp Sep ' . $unique,
            'nip'             => $nip,
            'email'           => $unique . '@example.test',
            'position'        => $roleId === 3 ? 'Supervisor' : 'Staff',
            'education'       => 'S1',
            'join_date'       => '2026-01-01',
            'division_id'     => $division->id,
            'cabang_id'       => $cabang->id,
            'shift_id'        => $shift?->id,
            'is_office_bound' => $isOfficeBound,
            'session_mode'    => $sessionMode,
            'face_descriptor' => json_encode(array_fill(0, 128, 0.1)),
            'status'          => 'Aktif',
            'created_by'      => 1,
            'updated_by'      => 1,
        ]);

        $user = User::create([
            'name'        => 'User Sep ' . $unique,
            'nip'         => $nip,
            'email'       => $unique . '@example.test',
            'password'    => bcrypt('password'),
            'id_roles'    => $roleId,
            'role_id'     => $roleId,
            'id_employes' => $employe->id,
            'division_id' => $division->id,
            'cabang_id'   => $cabang->id,
        ]);

        return $user->load('employe.division', 'employe.cabang', 'employe.shift');
    }

    private function trackUserFotos(int $userId): void
    {
        foreach (AbsenMasuk::where('user_id', $userId)->pluck('foto') as $p) {
            if ($p) {
                $this->createdFotoPaths[] = $p;
            }
        }
        foreach (AbsenKeluar::where('user_id', $userId)->pluck('foto') as $p) {
            if ($p) {
                $this->createdFotoPaths[] = $p;
            }
        }
    }

    /**
     * 1. Atasan/Karyawan di Divisi Lapangan (is_lapangan = true) dengan override
     *    session_mode = 'single' & is_office_bound = true:
     *    - Wajib radius kantor (di luar radius tanpa alasan -> 422, dengan alasan -> pending)
     *    - Keterlambatan tetap dihitung saat memiliki shift
     *    - Diblokir jika absen masuk kedua kali pada hari yang sama (termasuk Role Atasan, tanpa bypass)
     */
    public function test_field_division_atasan_with_single_session_and_office_bound_enforces_radius_and_blocks_second_checkin(): void
    {
        $cabang = $this->createBranch();
        $divLapangan = Division::create(['name' => 'Lapangan Ops ' . uniqid(), 'is_lapangan' => true]);
        $shift = $this->createShift('Reguler (08:00 - 17:00)');

        // Role ID 3 (Atasan), Divisi Lapangan, override session_mode = single, is_office_bound = true
        $atasan = $this->createEmployeeUser($cabang, $divLapangan, $shift, true, Employe::SESSION_MODE_SINGLE, 3);

        $this->assertFalse($this->attendanceService->isMultiSessionAllowed($atasan->employe));

        // 08:25 WIB (terlambat 25 menit dari 08:00, toleransi 10 menit)
        Carbon::setTestNow(Carbon::parse('2026-12-10 08:25:00', 'Asia/Jakarta'));

        // A. Di luar radius tanpa alasan -> WAJIB ditolak 422 (meskipun Divisi Lapangan & Role Atasan)
        $this->actingAs($atasan)
            ->postJson('/absensi/absen-masuk', [
                'latitude'  => -6.250000,
                'longitude' => 106.850000,
                'foto'      => $this->sampleBase64Png(),
                'desc'      => '',
            ])
            ->assertStatus(422);

        // B. Di dalam radius kantor -> sukses (approved) & keterlambatan shift tetap dihitung
        $this->actingAs($atasan)
            ->postJson('/absensi/absen-masuk', [
                'latitude'  => -6.200000,
                'longitude' => 106.816666,
                'foto'      => $this->sampleBase64Png(),
                'desc'      => 'Masuk kantor',
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $daily = AbsensiHarian::where('user_id', $atasan->id)->whereDate('tanggal', '2026-12-10')->first();
        $this->assertNotNull($daily);
        $this->assertFalse($daily->is_out_of_radius);
        $this->assertSame('approved', $daily->approval_status);
        $this->assertTrue($daily->is_terlambat, 'Karyawan divisi lapangan yang punya shift wajib dihitung telatnya');
        $this->assertSame(25, (int) $daily->menit_terlambat);

        // C. Absen keluar pukul 17:05 di dalam radius
        Carbon::setTestNow(Carbon::parse('2026-12-10 17:05:00', 'Asia/Jakarta'));
        $this->actingAs($atasan)
            ->postJson('/absensi/absen-keluar', [
                'latitude'  => -6.200000,
                'longitude' => 106.816666,
                'foto'      => $this->sampleBase64Png(),
                'desc'      => 'Pulang kantor',
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        // D. Mencoba Check-In kedua kali di hari yang sama -> WAJIB diblokir karena session_mode = single
        Carbon::setTestNow(Carbon::parse('2026-12-10 18:00:00', 'Asia/Jakarta'));
        $this->actingAs($atasan)
            ->postJson('/absensi/absen-masuk', [
                'latitude'  => -6.200000,
                'longitude' => 106.816666,
                'foto'      => $this->sampleBase64Png(),
                'desc'      => 'Coba sesi kedua',
            ])
            ->assertStatus(422)
            ->assertJsonFragment(['message' => 'Anda sudah melakukan absen masuk hari ini.']);

        $this->actingAs($atasan)
            ->get('/absensi/form-masuk')
            ->assertRedirect(route('shared.absensi.index'))
            ->assertSessionHas('error', 'Anda sudah melakukan absen masuk hari ini.');

        $this->trackUserFotos($atasan->id);
    }

    /**
     * 2. Karyawan dengan override session_mode = 'multi' dan is_office_bound = true
     *    (baik di divisi kantor is_lapangan = false maupun divisi lapangan is_lapangan = true):
     *    - Boleh absen berkali-kali setelah check-out & durasi terakumulasi
     *    - Namun tetap kena status pending & wajib alasan saat absen di luar radius kantor
     */
    public function test_multi_session_override_with_office_bound_allows_multiple_sessions_but_enforces_gps_radius(): void
    {
        $cabang = $this->createBranch();
        $divKantor = Division::create(['name' => 'Divisi Non-Lapangan ' . uniqid(), 'is_lapangan' => false]);
        $shift = $this->createShift('Reguler (08:00 - 17:00)');

        $user = $this->createEmployeeUser($cabang, $divKantor, $shift, true, Employe::SESSION_MODE_MULTI, 4);

        $this->assertTrue($this->attendanceService->isMultiSessionAllowed($user->employe));

        // Sesi 1: Masuk 08:00 di dalam radius -> approved
        Carbon::setTestNow(Carbon::parse('2026-12-10 08:00:00', 'Asia/Jakarta'));
        $this->actingAs($user)
            ->postJson('/absensi/absen-masuk', [
                'latitude'  => -6.200000,
                'longitude' => 106.816666,
                'foto'      => $this->sampleBase64Png(),
            ])
            ->assertOk();

        // Sesi 1: Pulang 10:00 di dalam radius (2 jam)
        Carbon::setTestNow(Carbon::parse('2026-12-10 10:00:00', 'Asia/Jakarta'));
        $this->actingAs($user)
            ->postJson('/absensi/absen-keluar', [
                'latitude'  => -6.200000,
                'longitude' => 106.816666,
                'foto'      => $this->sampleBase64Png(),
            ])
            ->assertOk();

        // Sesi 2: Masuk 14:00 DI LUAR RADIUS tanpa alasan -> 422
        Carbon::setTestNow(Carbon::parse('2026-12-10 14:00:00', 'Asia/Jakarta'));
        $this->actingAs($user)
            ->postJson('/absensi/absen-masuk', [
                'latitude'  => -6.250000,
                'longitude' => 106.850000,
                'foto'      => $this->sampleBase64Png(),
                'desc'      => '',
            ])
            ->assertStatus(422);

        // Sesi 2: Masuk 14:00 DI LUAR RADIUS dengan alasan -> 200 & status pending
        $this->actingAs($user)
            ->postJson('/absensi/absen-masuk', [
                'latitude'  => -6.250000,
                'longitude' => 106.850000,
                'foto'      => $this->sampleBase64Png(),
                'desc'      => 'Instalasi perangkat di lokasi klien',
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        // Sesi 2: Pulang 16:30 di dalam radius (2 jam 30 menit -> total 04:30:00)
        Carbon::setTestNow(Carbon::parse('2026-12-10 16:30:00', 'Asia/Jakarta'));
        $this->actingAs($user)
            ->postJson('/absensi/absen-keluar', [
                'latitude'  => -6.200000,
                'longitude' => 106.816666,
                'foto'      => $this->sampleBase64Png(),
            ])
            ->assertOk();

        $daily = AbsensiHarian::where('user_id', $user->id)->whereDate('tanggal', '2026-12-10')->first();
        $this->assertNotNull($daily);
        $this->assertTrue($daily->is_out_of_radius);
        $this->assertSame('pending', $daily->approval_status);
        $this->assertSame('04:30:00', $daily->work_time);
        $this->assertSame(2, AbsenMasuk::where('user_id', $user->id)->count());
        $this->assertSame(2, AbsenKeluar::where('user_id', $user->id)->count());

        $this->trackUserFotos($user->id);
    }

    /**
     * 3. Prioritas session_mode: employe.session_mode -> shift.session_mode -> division.is_lapangan
     */
    public function test_session_mode_priority_and_follow_division_behavior(): void
    {
        $cabang = $this->createBranch();
        $divLapangan = Division::create(['name' => 'Div Lap ' . uniqid(), 'is_lapangan' => true]);
        $divKantor = Division::create(['name' => 'Div Kan ' . uniqid(), 'is_lapangan' => false]);

        $shiftFollow = $this->createShift('Shift Follow', ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'], Employe::SESSION_MODE_FOLLOW_DIVISION);
        $shiftMulti = $this->createShift('Shift Multi', ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'], Employe::SESSION_MODE_MULTI);
        $shiftSingle = $this->createShift('Shift Single', ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'], Employe::SESSION_MODE_SINGLE);

        // follow_division + shift follow_division -> fallback ke division.is_lapangan
        $uLapFollow = $this->createEmployeeUser($cabang, $divLapangan, $shiftFollow, false, Employe::SESSION_MODE_FOLLOW_DIVISION);
        $uKanFollow = $this->createEmployeeUser($cabang, $divKantor, $shiftFollow, true, Employe::SESSION_MODE_FOLLOW_DIVISION);
        $this->assertTrue($this->attendanceService->isMultiSessionAllowed($uLapFollow->employe));
        $this->assertFalse($this->attendanceService->isMultiSessionAllowed($uKanFollow->employe));

        // follow_division + shift multi di divisi kantor -> ikut shift (multi)
        $uShiftMulti = $this->createEmployeeUser($cabang, $divKantor, $shiftMulti, true, Employe::SESSION_MODE_FOLLOW_DIVISION);
        $this->assertTrue($this->attendanceService->isMultiSessionAllowed($uShiftMulti->employe));

        // follow_division + shift single di divisi lapangan -> ikut shift (single)
        $uShiftSingle = $this->createEmployeeUser($cabang, $divLapangan, $shiftSingle, false, Employe::SESSION_MODE_FOLLOW_DIVISION);
        $this->assertFalse($this->attendanceService->isMultiSessionAllowed($uShiftSingle->employe));

        // employe single override mengalahkan shift multi & divisi lapangan
        $uEmpSingleWins = $this->createEmployeeUser($cabang, $divLapangan, $shiftMulti, false, Employe::SESSION_MODE_SINGLE);
        $this->assertFalse($this->attendanceService->isMultiSessionAllowed($uEmpSingleWins->employe));

        // employe multi override mengalahkan shift single & divisi kantor
        $uEmpMultiWins = $this->createEmployeeUser($cabang, $divKantor, $shiftSingle, true, Employe::SESSION_MODE_MULTI);
        $this->assertTrue($this->attendanceService->isMultiSessionAllowed($uEmpMultiWins->employe));
    }

    /**
     * 4. Karyawan Divisi Lapangan yang memiliki shift_id tetap divalidasi pola_kerja (hari libur ditolak)
     *    dan blokir 00:00-04:00 hanya berlaku pada mode sesi 'single'.
     */
    public function test_shift_pola_kerja_enforced_for_field_employee_with_shift_and_midnight_block_only_for_single_mode(): void
    {
        $cabang = $this->createBranch();
        $divLapangan = Division::create(['name' => 'Div Lap Shift ' . uniqid(), 'is_lapangan' => true]);

        // Shift hanya Senin - Jumat (2026-12-13 adalah Minggu)
        $shiftWeekday = $this->createShift('Reguler (08:00 - 17:00)', ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat']);
        $userLapWithShift = $this->createEmployeeUser($cabang, $divLapangan, $shiftWeekday, false, Employe::SESSION_MODE_FOLLOW_DIVISION);

        Carbon::setTestNow(Carbon::parse('2026-12-13 09:00:00', 'Asia/Jakarta')); // Minggu
        $this->actingAs($userLapWithShift)
            ->postJson('/absensi/absen-masuk', [
                'latitude'  => -6.250000,
                'longitude' => 106.850000,
                'foto'      => $this->sampleBase64Png(),
            ])
            ->assertStatus(422)
            ->assertJsonFragment(['message' => 'Hari ini (Minggu) bukan jadwal kerja Anda.']);

        // Jam 01:30 pada hari kerja (Kamis, 2026-12-10):
        // - mode 'single' -> diblokir BLOKIR_ABSEN_TENGAH_MALAM
        // - mode 'multi'  -> diizinkan
        Carbon::setTestNow(Carbon::parse('2026-12-10 01:30:00', 'Asia/Jakarta'));
        $userSingle = $this->createEmployeeUser($cabang, $divLapangan, $shiftWeekday, false, Employe::SESSION_MODE_SINGLE);

        $this->actingAs($userSingle)
            ->postJson('/absensi/absen-masuk', [
                'latitude'  => -6.200000,
                'longitude' => 106.816666,
                'foto'      => $this->sampleBase64Png(),
            ])
            ->assertStatus(422)
            ->assertJsonFragment(['message' => 'Absen masuk tidak diizinkan antara jam 00:00 - 04:00.']);

        $this->actingAs($userLapWithShift)
            ->postJson('/absensi/absen-masuk', [
                'latitude'  => -6.250000,
                'longitude' => 106.850000,
                'foto'      => $this->sampleBase64Png(),
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->trackUserFotos($userLapWithShift->id);
    }
}
