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
use App\Services\AbsensiExportService;
use App\Services\AbsensiReportService;
use App\Services\AttendanceService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class MultiSessionAttendanceTest extends TestCase
{
    use DatabaseTransactions;

    private AttendanceService $attendanceService;
    private AbsensiReportService $reportService;
    private string $tz = 'Asia/Jakarta';

    /** @var array<int, string> */
    private array $createdFotoPaths = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->attendanceService = app(AttendanceService::class);
        $this->reportService = app(AbsensiReportService::class);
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
            'name'         => 'Cabang Multi ' . uniqid(),
            'address'      => 'Jl. Multi Sesi No. 10',
            'latitude'     => -6.200000,
            'longitude'    => 106.816666,
            'radius_meter' => 100,
            'timezone'     => $this->tz,
        ]);
    }

    private function createShift(string $name = 'Shift Reguler'): Shift
    {
        return Shift::create([
            'nama_shift'            => $name . ' ' . uniqid(),
            'jam_masuk'             => '08:00:00',
            'jam_pulang'            => '17:00:00',
            'toleransi_menit'       => 10,
            'jam_istirahat_mulai'   => '12:00:00',
            'jam_istirahat_selesai' => '13:00:00',
            'pola_kerja'            => ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'],
            'session_mode'          => Employe::SESSION_MODE_FOLLOW_DIVISION,
        ]);
    }

    private function createEmployeeUser(
        Cabang $cabang,
        Division $division,
        ?Shift $shift = null,
        bool $isOfficeBound = true,
        string $sessionMode = Employe::SESSION_MODE_FOLLOW_DIVISION,
        int $roleId = 4,
        ?int $atasanEmployeId = null,
        ?array $permissions = null
    ): User {
        $unique = uniqid('ms_', true);
        $nip = substr(preg_replace('/\D/', '', md5($unique)), 0, 12);

        $employe = Employe::create([
            'name'            => 'Emp Multi ' . $unique,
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
            'session_mode'    => $sessionMode,
            'face_descriptor' => json_encode(array_fill(0, 128, 0.1)),
            'status'          => 'Aktif',
            'created_by'      => 1,
            'updated_by'      => 1,
        ]);

        $user = User::create([
            'name'        => 'User Multi ' . $unique,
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
     * 1. Relasi daily_attendance_id pada multi-sesi, cascade delete, & daftar seluruh sesi
     *    tampil akurat di Dashboard Karyawan, Riwayat AJAX, & halaman Detail (serta tanpa shift
     *    menyembunyikan TL/PC dan menampilkan teks Jadwal Fleksibel).
     */
    public function test_multi_session_daily_attendance_id_relation_and_dashboard_history_detail_views(): void
    {
        $cabang = $this->createBranch();
        $div = Division::create(['name' => 'Div Multi ' . uniqid(), 'is_lapangan' => false]);
        // Tanpa shift, mode multi, off-location
        $user = $this->createEmployeeUser($cabang, $div, null, false, Employe::SESSION_MODE_MULTI, 4);

        // Sesi 1: 08:00 - 10:00 (2 jam)
        $in1 = $this->attendanceService->recordCheckIn($user, ['foto' => 'm1.jpg', 'desc' => 'Sesi 1 masuk'], Carbon::parse('2026-12-10 08:00:00', $this->tz), $this->tz);
        $out1 = $this->attendanceService->recordCheckOut($user, ['foto' => 'k1.jpg', 'desc' => 'Sesi 1 pulang'], Carbon::parse('2026-12-10 10:00:00', $this->tz), $this->tz);

        // Sesi 2: 11:00 - 12:30 (1 jam 30 menit -> total 03:30:00)
        $in2 = $this->attendanceService->recordCheckIn($user, ['foto' => 'm2.jpg', 'desc' => 'Sesi 2 masuk'], Carbon::parse('2026-12-10 11:00:00', $this->tz), $this->tz);
        $out2 = $this->attendanceService->recordCheckOut($user, ['foto' => 'k2.jpg', 'desc' => 'Sesi 2 pulang'], Carbon::parse('2026-12-10 12:30:00', $this->tz), $this->tz);

        // Sesi 3: 14:00 masih aktif (belum pulang -> status = true)
        $in3 = $this->attendanceService->recordCheckIn($user, ['foto' => 'm3.jpg', 'desc' => 'Sesi 3 masuk'], Carbon::parse('2026-12-10 14:00:00', $this->tz), $this->tz);

        $daily = $in3['absensi_harian']->fresh(['absenMasuks', 'absenKeluars']);
        $this->assertTrue($daily->status);
        $this->assertSame('03:30:00', $daily->work_time);
        $this->assertCount(3, $daily->absenMasuks);
        $this->assertCount(2, $daily->absenKeluars);
        $this->assertSame($daily->id, $in1['absen_masuk']->dailyAttendance->id);
        $this->assertSame($daily->id, $out1['absen_keluar']->dailyAttendance->id);
        $this->assertSame($daily->id, $in2['absen_masuk']->dailyAttendance->id);
        $this->assertSame($daily->id, $out2['absen_keluar']->dailyAttendance->id);
        $this->assertSame($daily->id, $in3['absen_masuk']->dailyAttendance->id);

        // Simulasikan data lama is_terlambat stale pada hari berjalan untuk user Tanpa Shift
        $daily->update(['is_terlambat' => true, 'menit_terlambat' => 45]);

        Carbon::setTestNow(Carbon::parse('2026-12-10 14:30:00', $this->tz));

        // Dashboard Karyawan: status harus Sedang Bekerja (bukan Selesai), tampil "3 Sesi", tidak ada TL, dan stale TL ter-reset
        $dashResp = $this->actingAs($user)->get('/karyawan/dashboard');
        $dashResp->assertOk();
        $dashResp->assertSee('3 Sesi');
        $dashResp->assertSee('Sedang Bekerja');
        $dashResp->assertDontSee('TL (45m)');

        $daily->refresh();
        $this->assertFalse($daily->is_terlambat);
        $this->assertSame(0, (int) $daily->menit_terlambat);

        // Form Absen Masuk untuk Tanpa Shift menampilkan 'Jadwal Fleksibel (Tanpa Shift)' (bukan Office Hour)
        $formResp = $this->actingAs($user)->get('/absensi/form-masuk');
        $formResp->assertOk();
        $formResp->assertSee('Jadwal Fleksibel (Tanpa Shift)');
        $formResp->assertDontSee('Office Hour');

        // Riwayat Absensi AJAX mengembalikan 3 sesi & prioritas durasi work_time + keterangan sesi aktif
        $histResp = $this->actingAs($user)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson('/absensi/history?start_date=2026-12-01&end_date=2026-12-31');
        $histResp->assertOk();
        $histData = $histResp->json('data.0');
        $this->assertSame(3, $histData['session_count']);
        $this->assertCount(3, $histData['sessions']);
        $this->assertSame('03:30:00 (Sesi aktif)', $histData['durasi_kerja_teks']);
        $this->assertFalse($histData['has_shift']);
        $this->assertTrue($histData['sessions'][2]['is_active']);

        // Detail Absensi menampilkan rincian seluruh 3 sesi
        $detailResp = $this->actingAs($user)->get("/absensi/detail/{$daily->id}");
        $detailResp->assertOk();
        $detailResp->assertSee('3 Sesi');
        $detailResp->assertSee('Sesi 1');
        $detailResp->assertSee('Sesi 2');
        $detailResp->assertSee('Sesi 3');

        // Cascade delete menghapus seluruh absenMasuks & absenKeluars terkait
        $dailyId = $daily->id;
        $daily->delete();
        $this->assertSame(0, AbsenMasuk::where('daily_attendance_id', $dailyId)->count());
        $this->assertSame(0, AbsenKeluar::where('daily_attendance_id', $dailyId)->count());
    }

    /**
     * 2. Auto-close sesi gantung saat lupa absen pulang pada mode multi (durasi 0 detik, sesi baru aktif normal)
     *    vs mode single tetap terblokir.
     */
    public function test_multi_session_auto_closes_forgotten_checkout_with_zero_duration_while_single_remains_blocked(): void
    {
        $cabang = $this->createBranch();
        $div = Division::create(['name' => 'Div Ops ' . uniqid(), 'is_lapangan' => false]);
        $shift = $this->createShift();

        $multiUser = $this->createEmployeeUser($cabang, $div, null, false, Employe::SESSION_MODE_MULTI, 4);
        $singleUser = $this->createEmployeeUser($cabang, $div, $shift, false, Employe::SESSION_MODE_SINGLE, 4);

        // --- A. MODE MULTI ---
        // Sesi 1: Masuk 08:00, LUPA absen pulang
        Carbon::setTestNow(Carbon::parse('2026-12-10 08:00:00', $this->tz));
        $this->actingAs($multiUser)
            ->postJson('/absensi/absen-masuk', [
                'latitude'  => -6.200000,
                'longitude' => 106.816666,
                'foto'      => $this->sampleBase64Png(),
                'desc'      => 'Sesi 1 lupa pulang',
            ])
            ->assertOk();

        // Pukul 13:00: Buka form-masuk TIDAK diblokir, submit absen-masuk otomatis menutup sesi 1 (is_auto_closed = true, durasi 0 detik)
        Carbon::setTestNow(Carbon::parse('2026-12-10 13:00:00', $this->tz));
        $this->actingAs($multiUser)
            ->get('/absensi/form-masuk')
            ->assertOk()
            ->assertSee('Auto-Close (Lupa Pulang)');

        $this->actingAs($multiUser)
            ->postJson('/absensi/absen-masuk', [
                'latitude'  => -6.200000,
                'longitude' => 106.816666,
                'foto'      => $this->sampleBase64Png(),
                'desc'      => 'Sesi 2 baru',
            ])
            ->assertOk()
            ->assertJson([
                'success'              => true,
                'auto_closed_previous' => true,
            ]);

        // Pastikan sesi baru (Sesi 2) terdeteksi AKTIF oleh resolveActiveSession meskipun timestamp auto-close = timestamp masuk baru!
        $sessionCheck = $this->attendanceService->resolveActiveSession($multiUser, Carbon::parse('2026-12-10 13:00:00', $this->tz), $this->tz);
        $this->assertNotNull($sessionCheck['active_in'], 'Sesi baru setelah auto-close wajib tetap aktif');

        $dailyMulti = AbsensiHarian::where('user_id', $multiUser->id)->whereDate('tanggal', '2026-12-10')->first();
        $this->assertNotNull($dailyMulti);
        $this->assertTrue($dailyMulti->status);
        $this->assertNull($dailyMulti->work_time, 'Sesi auto-close tidak boleh menambah durasi kerja fiktif');

        $autoClosedOut = AbsenKeluar::where('daily_attendance_id', $dailyMulti->id)->where('is_auto_closed', true)->first();
        $this->assertNotNull($autoClosedOut);
        $this->assertSame('Auto-Close (Lupa Absen Pulang)', $autoClosedOut->desc);

        // Sesi 2 pulang pukul 15:00 -> durasi kerja total HARUS tepat 02:00:00 (0 detik dari Sesi 1 + 2 jam dari Sesi 2)
        Carbon::setTestNow(Carbon::parse('2026-12-10 15:00:00', $this->tz));
        $this->actingAs($multiUser)
            ->postJson('/absensi/absen-keluar', [
                'latitude'  => -6.200000,
                'longitude' => 106.816666,
                'foto'      => $this->sampleBase64Png(),
                'desc'      => 'Sesi 2 pulang',
            ])
            ->assertOk()
            ->assertJsonPath('data.durasi_kerja', '02:00:00');

        $dailyMulti->refresh();
        $this->assertFalse($dailyMulti->status);
        $this->assertSame('02:00:00', $dailyMulti->work_time);

        $sessions = $this->attendanceService->buildSessionsForDaily($dailyMulti->load(['absenMasuks', 'absenKeluars']), $this->tz);
        $this->assertCount(2, $sessions);
        $this->assertTrue($sessions[0]['is_auto_closed']);
        $this->assertSame('00:00:00', $sessions[0]['duration_formatted']);
        $this->assertFalse($sessions[1]['is_auto_closed']);
        $this->assertSame('02:00:00', $sessions[1]['duration_formatted']);

        // --- B. MODE SINGLE ---
        Carbon::setTestNow(Carbon::parse('2026-12-10 08:00:00', $this->tz));
        $this->actingAs($singleUser)
            ->postJson('/absensi/absen-masuk', [
                'latitude'  => -6.200000,
                'longitude' => 106.816666,
                'foto'      => $this->sampleBase64Png(),
            ])
            ->assertOk();

        Carbon::setTestNow(Carbon::parse('2026-12-10 10:00:00', $this->tz));
        $this->actingAs($singleUser)
            ->get('/absensi/form-masuk')
            ->assertRedirect(route('shared.absensi.index'));

        $this->actingAs($singleUser)
            ->postJson('/absensi/absen-masuk', [
                'latitude'  => -6.200000,
                'longitude' => 106.816666,
                'foto'      => $this->sampleBase64Png(),
            ])
            ->assertStatus(422)
            ->assertJsonFragment(['message' => 'Anda masih memiliki sesi absen masuk yang aktif. Silakan absen keluar terlebih dahulu.']);

        $this->trackUserFotos($multiUser->id);
        $this->trackUserFotos($singleUser->id);
    }

    /**
     * 3. Reset approved_by/approved_at/rejection_reason saat sesi baru pending & sinkronisasi
     *    approve/reject seluruh sesi yang memiliki daily_attendance_id yang sama + halaman detail approval.
     */
    public function test_out_of_radius_reset_on_new_pending_session_and_sync_all_sessions_on_approve_and_reject(): void
    {
        $cabang = $this->createBranch();
        $div = Division::create(['name' => 'Div OOR Multi ' . uniqid(), 'is_lapangan' => false]);

        $atasan = $this->createEmployeeUser($cabang, $div, null, true, Employe::SESSION_MODE_SINGLE, 3);
        $staff = $this->createEmployeeUser($cabang, $div, null, true, Employe::SESSION_MODE_MULTI, 4, $atasan->employe->id);

        // Sesi 1: Luar radius -> pending -> di-approve Atasan
        $in1 = $this->attendanceService->recordCheckIn($staff, [
            'latitude'         => -6.250000,
            'longitude'        => 106.850000,
            'foto'             => 's1_in.jpg',
            'desc'             => 'Kunjungan Klien 1',
            'is_out_of_radius' => true,
            'approval_status'  => AttendanceService::APPROVAL_PENDING,
        ], Carbon::parse('2026-12-10 08:00:00', $this->tz), $this->tz);
        $out1 = $this->attendanceService->recordCheckOut($staff, [
            'latitude'         => -6.250000,
            'longitude'        => 106.850000,
            'foto'             => 's1_out.jpg',
            'desc'             => 'Selesai Klien 1',
            'is_out_of_radius' => true,
            'approval_status'  => AttendanceService::APPROVAL_PENDING,
        ], Carbon::parse('2026-12-10 09:30:00', $this->tz), $this->tz);

        $daily = $in1['absensi_harian']->fresh();
        $this->attendanceService->approveOutOfRadius($daily, $atasan);
        $daily->refresh();
        $this->assertSame('approved', $daily->approval_status);
        $this->assertSame($atasan->id, (int) $daily->approved_by);
        $this->assertNotNull($daily->approved_at);

        // Sesi 2 (tengah): Luar radius -> pending -> HARUS mereset approved_by, approved_at, rejection_reason ke null!
        $in2 = $this->attendanceService->recordCheckIn($staff, [
            'latitude'         => -6.260000,
            'longitude'        => 106.860000,
            'foto'             => 's2_in.jpg',
            'desc'             => 'Kunjungan Klien 2',
            'is_out_of_radius' => true,
            'approval_status'  => AttendanceService::APPROVAL_PENDING,
        ], Carbon::parse('2026-12-10 11:00:00', $this->tz), $this->tz);
        $out2 = $this->attendanceService->recordCheckOut($staff, [
            'latitude'         => -6.260000,
            'longitude'        => 106.860000,
            'foto'             => 's2_out.jpg',
            'desc'             => 'Selesai Klien 2',
            'is_out_of_radius' => true,
            'approval_status'  => AttendanceService::APPROVAL_PENDING,
        ], Carbon::parse('2026-12-10 12:00:00', $this->tz), $this->tz);

        // Sesi 3 (akhir): Luar radius -> pending
        $in3 = $this->attendanceService->recordCheckIn($staff, [
            'latitude'         => -6.270000,
            'longitude'        => 106.870000,
            'foto'             => 's3_in.jpg',
            'desc'             => 'Kunjungan Klien 3',
            'is_out_of_radius' => true,
            'approval_status'  => AttendanceService::APPROVAL_PENDING,
        ], Carbon::parse('2026-12-10 14:00:00', $this->tz), $this->tz);
        $out3 = $this->attendanceService->recordCheckOut($staff, [
            'latitude'         => -6.270000,
            'longitude'        => 106.870000,
            'foto'             => 's3_out.jpg',
            'desc'             => 'Selesai Klien 3',
            'is_out_of_radius' => true,
            'approval_status'  => AttendanceService::APPROVAL_PENDING,
        ], Carbon::parse('2026-12-10 15:00:00', $this->tz), $this->tz);

        $daily->refresh();
        $this->assertSame('pending', $daily->approval_status);
        $this->assertNull($daily->approved_by, 'approved_by harus di-reset ke null saat sesi baru pending');
        $this->assertNull($daily->approved_at, 'approved_at harus di-reset ke null saat sesi baru pending');
        $this->assertNull($daily->rejection_reason);

        // Halaman detail approval menampilkan seluruh 3 sesi & status radius
        $showResp = $this->actingAs($atasan)->get("/atasan/out-of-radius-approval/{$daily->id}");
        $showResp->assertOk();
        $showResp->assertSee('3 Sesi');
        $showResp->assertSee('Kunjungan Klien 1');
        $showResp->assertSee('Kunjungan Klien 2');
        $showResp->assertSee('Kunjungan Klien 3');
        $showResp->assertSee('Luar Radius');

        // Approve lewat controller -> SELURUH 3 sesi masuk & 3 sesi keluar (termasuk Sesi 2 tengah!) harus approved
        $this->actingAs($atasan)
            ->post("/atasan/out-of-radius-approval/{$daily->id}/approve")
            ->assertRedirect();

        $this->assertSame('approved', $in1['absen_masuk']->fresh()->approval_status);
        $this->assertSame('approved', $in2['absen_masuk']->fresh()->approval_status);
        $this->assertSame('approved', $in3['absen_masuk']->fresh()->approval_status);
        $this->assertSame('approved', $out1['absen_keluar']->fresh()->approval_status);
        $this->assertSame('approved', $out2['absen_keluar']->fresh()->approval_status);
        $this->assertSame('approved', $out3['absen_keluar']->fresh()->approval_status);

        // Reject via service -> seluruh sesi luar radius ikut rejected
        $this->attendanceService->rejectOutOfRadius($daily->fresh(), $atasan, 'Tidak ada izin dinas luar.');
        $this->assertSame('rejected', $in2['absen_masuk']->fresh()->approval_status);
        $this->assertSame('rejected', $out2['absen_keluar']->fresh()->approval_status);
        $this->assertSame('rejected', $in3['absen_masuk']->fresh()->approval_status);
        $this->assertSame('rejected', $out3['absen_keluar']->fresh()->approval_status);
    }

    /**
     * 4. Prioritas work_time pada AbsensiReportService, Riwayat Karyawan, Rekap Admin HRD, & Export Excel.
     */
    public function test_work_time_is_prioritized_in_report_service_rekap_admin_and_excel_export(): void
    {
        $cabang = $this->createBranch();
        $div = Division::create(['name' => 'Div Rekap ' . uniqid(), 'is_lapangan' => true]);
        $admin = $this->createEmployeeUser($cabang, $div, null, true, Employe::SESSION_MODE_SINGLE, 2, null, ['absensi' => true]);
        $staff = $this->createEmployeeUser($cabang, $div, null, false, Employe::SESSION_MODE_MULTI, 4);

        // Sesi 1: 08:00 - 09:00 (1 jam)
        $this->attendanceService->recordCheckIn($staff, ['foto' => 'r1.jpg'], Carbon::parse('2026-12-10 08:00:00', $this->tz), $this->tz);
        $this->attendanceService->recordCheckOut($staff, ['foto' => 'r2.jpg'], Carbon::parse('2026-12-10 09:00:00', $this->tz), $this->tz);

        // Sesi 2: 15:00 - 16:30 (1 jam 30 menit -> total work_time = 02:30:00, sedangkan selisih 16:30 - 08:00 = 08:30:00!)
        $this->attendanceService->recordCheckIn($staff, ['foto' => 'r3.jpg'], Carbon::parse('2026-12-10 15:00:00', $this->tz), $this->tz);
        $this->attendanceService->recordCheckOut($staff, ['foto' => 'r4.jpg'], Carbon::parse('2026-12-10 16:30:00', $this->tz), $this->tz);

        $daily = AbsensiHarian::with(['absenMasuk', 'absenKeluar', 'absenMasuks', 'absenKeluars'])
            ->where('user_id', $staff->id)
            ->whereDate('tanggal', '2026-12-10')
            ->firstOrFail();

        $this->assertSame('02:30:00', $daily->work_time);

        // 1. AbsensiReportService::calculateWorkDuration() wajib mengembalikan 02:30:00 (bukan 08:30:00)
        $this->assertSame('02:30:00', $this->reportService->calculateWorkDuration($daily, $staff, $this->tz));

        // 2. Rekap Admin HRD index & show wajib menampilkan 02:30:00 dan badge 2 Sesi
        $rekapResp = $this->actingAs($admin)->get('/admin/rekap-absensi?from=2026-12-10&to=2026-12-10&search=' . $staff->nip);
        $rekapResp->assertOk();
        $rekapResp->assertSee('02:30:00');
        $rekapResp->assertSee('2 Sesi');
        $rekapResp->assertDontSee('08:30:00');

        $rekapShowResp = $this->actingAs($admin)->get("/admin/rekap-absensi/{$daily->id}");
        $rekapShowResp->assertOk();
        $rekapShowResp->assertSee('02:30:00');
        $rekapShowResp->assertSee('Rincian Sesi Absensi');

        // 3. Export Excel (AbsensiExportService) wajib menulis 02:30:00 pada kolom durasi
        /** @var AbsensiExportService $exportService */
        $exportService = app(AbsensiExportService::class);
        $tempFile = $exportService->generate($admin, [
            'from_date' => '2026-12-10',
            'to_date'   => '2026-12-10',
            'divisions' => [$div->id],
            'columns'   => ['nip', 'nama', 'durasi'],
        ]);

        try {
            $spreadsheet = IOFactory::load($tempFile);
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray();
            $flattened = json_encode($rows);
            $this->assertStringContainsString('02:30:00', (string) $flattened);
            $this->assertStringNotContainsString('08:30:00', (string) $flattened);
        } finally {
            if (is_file($tempFile)) {
                @unlink($tempFile);
            }
        }
    }

    /**
     * 5. Dashboard Atasan: menampilkan 2 Sesi, Sedang Bekerja (bukan Selesai), Menunggu ACC Luar Radius,
     *    dan menyembunyikan badge TL/PC stale bagi bawahan Tanpa Shift.
     */
    public function test_atasan_dashboard_renders_multi_session_active_pending_and_hides_stale_tl_for_shiftless(): void
    {
        $cabang = $this->createBranch();
        $div = Division::create(['name' => 'Div Atasan Multi ' . uniqid(), 'is_lapangan' => false]);

        $atasan = $this->createEmployeeUser($cabang, $div, null, true, Employe::SESSION_MODE_SINGLE, 3);
        $staff = $this->createEmployeeUser($cabang, $div, null, true, Employe::SESSION_MODE_MULTI, 4, $atasan->employe->id);

        // Sesi 1 lupa pulang (luar radius pending), lalu Sesi 2 mulai (Auto-Close Sesi 1, Sesi 2 aktif pending)
        $this->attendanceService->recordCheckIn($staff, [
            'latitude'         => -6.250000,
            'longitude'        => 106.850000,
            'foto'             => 'a1.jpg',
            'desc'             => 'Dinas luar sesi 1',
            'is_out_of_radius' => true,
            'approval_status'  => AttendanceService::APPROVAL_PENDING,
        ], Carbon::parse('2026-12-15 09:00:00', $this->tz), $this->tz);

        $in2 = $this->attendanceService->recordCheckIn($staff, [
            'latitude'         => -6.260000,
            'longitude'        => 106.860000,
            'foto'             => 'a2.jpg',
            'desc'             => 'Dinas luar sesi 2',
            'is_out_of_radius' => true,
            'approval_status'  => AttendanceService::APPROVAL_PENDING,
        ], Carbon::parse('2026-12-15 14:00:00', $this->tz), $this->tz);

        // Simulasikan stale TL/PC di database untuk karyawan tanpa shift
        $in2['absensi_harian']->update([
            'is_terlambat'        => true,
            'menit_terlambat'     => 125,
            'is_pulang_cepat'     => true,
            'menit_pulang_cepat'  => 30,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-12-15 15:00:00', $this->tz));

        $resp = $this->actingAs($atasan)->get('/atasan/dashboard');
        $resp->assertOk();
        $resp->assertSee('2 Sesi');
        $resp->assertSee('Sedang Bekerja');
        $resp->assertSee('Menunggu ACC Luar Radius');
        $resp->assertSee('Auto-Close');
        $resp->assertDontSee('TL (2j 5m)');
        $resp->assertDontSee('PC (30m)');
    }

    /**
     * 6. Skenario Lintas Hari (Masuk 15 Des 21:00 -> Pulang 16 Des 08:00):
     *    - Home & cekStatusAbsen pada 16 Des tidak salah membaca pulang lintas hari sebagai pulang hari baru.
     *    - Rekap Admin filter 16 Des tetap menampilkan baris shift 15 Des + badge Lintas Hari + jam pulang (16 Des).
     *    - Endpoint /absensi/detail/{id}?modal=1 mengembalikan partial bersih tanpa layout penuh / tombol Kembali.
     */
    public function test_cross_day_checkout_home_rekap_filter_and_modal_detail(): void
    {
        $cabang = $this->createBranch();
        $div = Division::create(['name' => 'Div Malam ' . uniqid(), 'is_lapangan' => false]);
        $admin = $this->createEmployeeUser($cabang, $div, null, true, Employe::SESSION_MODE_SINGLE, 2, null, ['absensi' => true]);
        $staff = $this->createEmployeeUser($cabang, $div, null, false, Employe::SESSION_MODE_SINGLE, 4);

        // Masuk 15 Des 21:00, Pulang 16 Des 08:00 (Lintas Hari, 11 jam)
        $in = $this->attendanceService->recordCheckIn($staff, [
            'foto' => 'night_in.jpg',
            'desc' => 'Masuk shift malam',
        ], Carbon::parse('2026-12-15 21:00:00', $this->tz), $this->tz);

        $this->attendanceService->recordCheckOut($staff, [
            'foto' => 'night_out.jpg',
            'desc' => 'Pulang pagi besoknya',
        ], Carbon::parse('2026-12-16 08:00:00', $this->tz), $this->tz);

        $daily = $in['absensi_harian']->fresh();
        $this->assertSame('2026-12-15', Carbon::parse($daily->tanggal)->format('Y-m-d'));
        $this->assertSame('11:00:00', $daily->work_time);

        // Pada 16 Des pukul 10:00: status hari ini di Presensi & Home HARUS belum absen (bukan Sudah Pulang!)
        Carbon::setTestNow(Carbon::parse('2026-12-16 10:00:00', $this->tz));

        $presensiResp = $this->actingAs($staff)->get('/absensi');
        $presensiResp->assertOk();
        $presensiResp->assertDontSee('Sudah Pulang: 08:00');

        $homeResp = $this->actingAs($staff)->get('/karyawan/dashboard');
        $homeResp->assertOk();
        $homeResp->assertSee('Belum absen masuk');
        $homeResp->assertDontSee('Sudah Pulang');
        $homeResp->assertSee('Lintas Hari');
        $homeResp->assertSee('16 Des');

        // Rekap Admin filter tanggal 16 Des saja HARUS menyertakan record lintas hari ini
        $rekapResp = $this->actingAs($admin)->get('/admin/rekap-absensi?from=2026-12-16&to=2026-12-16&search=' . $staff->nip);
        $rekapResp->assertOk();
        $rekapResp->assertSee($staff->name);
        $rekapResp->assertSee('Lintas Hari');
        $rekapResp->assertSee('08:00:00 (16 Des)');

        // Modal detail partial (?modal=1) rapi tanpa layout/header besar/tombol Kembali ke Riwayat
        $modalResp = $this->actingAs($staff)->get("/absensi/detail/{$daily->id}?modal=1");
        $modalResp->assertOk();
        $modalResp->assertSee('08:00:00 (16 Des)');
        $modalResp->assertSee('Lintas Hari');
        $modalResp->assertDontSee('Kembali ke Riwayat');
        $modalResp->assertDontSee('<!DOCTYPE html>');
    }

    /**
     * 7. Export Excel 2 Sheet (Sheet 1: Rekap Harian + Sheet 2: Detail Sesi + Sheet 3: Info)
     *    termasuk skenario Multi-Sesi Auto-Close dan Lintas Hari.
     */
    public function test_two_sheet_excel_export_contains_rekap_harian_and_detail_sesi(): void
    {
        $cabang = $this->createBranch();
        $div = Division::create(['name' => 'Div Export2 ' . uniqid(), 'is_lapangan' => false]);
        $admin = $this->createEmployeeUser($cabang, $div, null, true, Employe::SESSION_MODE_SINGLE, 2, null, ['absensi' => true]);
        $staff = $this->createEmployeeUser($cabang, $div, null, true, Employe::SESSION_MODE_MULTI, 4);

        // Sesi 1 (15 Des 09:00): lupa pulang (auto-closed) luar radius pending
        $this->attendanceService->recordCheckIn($staff, [
            'latitude'         => -6.250000,
            'longitude'        => 106.850000,
            'foto'             => 'ex_in1.jpg',
            'desc'             => 'Tugas klien pagi',
            'is_out_of_radius' => true,
            'approval_status'  => AttendanceService::APPROVAL_PENDING,
        ], Carbon::parse('2026-12-15 09:00:00', $this->tz), $this->tz);

        // Sesi 2 (15 Des 21:00 -> pulang 16 Des 07:00 lintas hari) dalam radius
        $this->attendanceService->recordCheckIn($staff, [
            'latitude'         => -6.200000,
            'longitude'        => 106.816666,
            'foto'             => 'ex_in2.jpg',
            'desc'             => 'Shift malam pabrik',
            'is_out_of_radius' => false,
            'approval_status'  => AttendanceService::APPROVAL_APPROVED,
        ], Carbon::parse('2026-12-15 21:00:00', $this->tz), $this->tz);

        $this->attendanceService->recordCheckOut($staff, [
            'latitude'         => -6.200000,
            'longitude'        => 106.816666,
            'foto'             => 'ex_out2.jpg',
            'desc'             => 'Selesai shift malam',
            'is_out_of_radius' => false,
            'approval_status'  => AttendanceService::APPROVAL_APPROVED,
        ], Carbon::parse('2026-12-16 07:00:00', $this->tz), $this->tz);

        /** @var AbsensiExportService $exportService */
        $exportService = app(AbsensiExportService::class);
        $tempFile = $exportService->generate($admin, [
            'from_date' => '2026-12-15',
            'to_date'   => '2026-12-15',
            'divisions' => [$div->id],
        ]);

        try {
            $spreadsheet = IOFactory::load($tempFile);
            $sheetNames = $spreadsheet->getSheetNames();
            $this->assertSame(['Data Absensi', 'Rekap Harian', 'Info'], $sheetNames);

            // Sheet 1: Data Absensi (1 baris per sesi: Sesi 1 Auto-Close & Sesi 2 Lintas Hari)
            $dataAbsensiSheet = $spreadsheet->getSheetByName('Data Absensi');
            $this->assertSame('Data Absensi', $spreadsheet->getActiveSheet()->getTitle());
            $detailRows = $dataAbsensiSheet->toArray();
            $detailJson = (string) json_encode($detailRows);
            $this->assertStringContainsString('Sesi 1', $detailJson);
            $this->assertStringContainsString('Sesi 2', $detailJson);
            $this->assertStringContainsString('Total Durasi Hari', $detailJson);
            $this->assertStringContainsString('Auto-Close (Lupa Pulang)', $detailJson);
            $this->assertStringContainsString('Selesai (Lintas Hari)', $detailJson);
            $this->assertStringContainsString('07:00:00 (16 Des)', $detailJson);
            $this->assertStringContainsString('10:00:00', $detailJson);
            $this->assertStringContainsString('Tugas klien pagi', $detailJson);
            $this->assertStringContainsString('Shift malam pabrik', $detailJson);
            $this->assertStringContainsString('Luar Radius (Menunggu ACC)', $detailJson);

            // Sheet 2: Rekap Harian (ringkasan 1 baris/karyawan/hari)
            $rekapRows = $spreadsheet->getSheetByName('Rekap Harian')->toArray();
            $rekapJson = (string) json_encode($rekapRows);
            $this->assertStringContainsString('Jumlah Sesi', $rekapJson);
            $this->assertStringContainsString('Rincian Sesi', $rekapJson);
            $this->assertStringContainsString('10:00:00', $rekapJson);
            $this->assertStringContainsString('07:00:00 (16 Des)', $rekapJson);
            $this->assertStringContainsString('Menunggu ACC Luar Radius', $rekapJson);
        } finally {
            if (is_file($tempFile)) {
                @unlink($tempFile);
            }
        }
    }

    /**
     * 8. Approval Luar Radius Per-Sesi + rekalkulasi otomatis daily_attendance.approval_status:
     *    - Approve Sesi 1 saat Sesi 2 masih pending -> daily tetap pending.
     *    - Reject Sesi 2 setelah Sesi 1 approved -> daily menjadi approved (karena ada sesi valid).
     *    - Reject SEMUA sesi luar radius (tanpa sesi valid) -> daily menjadi rejected.
     */
    public function test_per_session_out_of_radius_approval_and_daily_status_recalculation(): void
    {
        $cabang = $this->createBranch();
        $div = Division::create(['name' => 'Div PerSesi ' . uniqid(), 'is_lapangan' => false]);

        $atasan = $this->createEmployeeUser($cabang, $div, null, true, Employe::SESSION_MODE_SINGLE, 3);
        $staffA = $this->createEmployeeUser($cabang, $div, null, true, Employe::SESSION_MODE_MULTI, 4, $atasan->employe->id);
        $staffB = $this->createEmployeeUser($cabang, $div, null, true, Employe::SESSION_MODE_MULTI, 4, $atasan->employe->id);

        // --- Staff A: 2 sesi luar radius pending ---
        $aIn1 = $this->attendanceService->recordCheckIn($staffA, [
            'latitude'         => -6.250000,
            'longitude'        => 106.850000,
            'foto'             => 'pa1_in.jpg',
            'desc'             => 'Kunjungan valid',
            'is_out_of_radius' => true,
            'approval_status'  => AttendanceService::APPROVAL_PENDING,
        ], Carbon::parse('2026-12-15 08:00:00', $this->tz), $this->tz);
        $aOut1 = $this->attendanceService->recordCheckOut($staffA, [
            'latitude'         => -6.250000,
            'longitude'        => 106.850000,
            'foto'             => 'pa1_out.jpg',
            'desc'             => 'Selesai kunjungan valid',
            'is_out_of_radius' => true,
            'approval_status'  => AttendanceService::APPROVAL_PENDING,
        ], Carbon::parse('2026-12-15 10:00:00', $this->tz), $this->tz);

        $aIn2 = $this->attendanceService->recordCheckIn($staffA, [
            'latitude'         => -6.280000,
            'longitude'        => 106.880000,
            'foto'             => 'pa2_in.jpg',
            'desc'             => 'Sesi 2 tidak valid',
            'is_out_of_radius' => true,
            'approval_status'  => AttendanceService::APPROVAL_PENDING,
        ], Carbon::parse('2026-12-15 13:00:00', $this->tz), $this->tz);
        $aOut2 = $this->attendanceService->recordCheckOut($staffA, [
            'latitude'         => -6.280000,
            'longitude'        => 106.880000,
            'foto'             => 'pa2_out.jpg',
            'desc'             => 'Pulang sesi 2',
            'is_out_of_radius' => true,
            'approval_status'  => AttendanceService::APPROVAL_PENDING,
        ], Carbon::parse('2026-12-15 14:00:00', $this->tz), $this->tz);

        $dailyA = $aIn1['absensi_harian']->fresh();
        $this->assertSame('pending', $dailyA->approval_status);

        // Approve Sesi 1 saja -> dailyA HARUS tetap pending karena Sesi 2 masih pending
        $this->actingAs($atasan)
            ->post("/atasan/out-of-radius-approval/{$dailyA->id}/sessions/{$aIn1['absen_masuk']->id}/approve")
            ->assertRedirect();

        $this->assertSame('approved', $aIn1['absen_masuk']->fresh()->approval_status);
        $this->assertSame('approved', $aOut1['absen_keluar']->fresh()->approval_status);
        $this->assertSame('pending', $aIn2['absen_masuk']->fresh()->approval_status);
        $this->assertSame('pending', $dailyA->fresh()->approval_status);

        // Reject Sesi 2 saja -> tidak ada sesi pending lagi & Sesi 1 approved -> dailyA otomatis menjadi approved
        $this->actingAs($atasan)
            ->post("/atasan/out-of-radius-approval/{$dailyA->id}/sessions/{$aIn2['absen_masuk']->id}/reject", [
                'rejection_reason' => 'Bukti lokasi Sesi 2 tidak sesuai.',
            ])
            ->assertRedirect();

        $this->assertSame('rejected', $aIn2['absen_masuk']->fresh()->approval_status);
        $this->assertSame('rejected', $aOut2['absen_keluar']->fresh()->approval_status);
        $this->assertSame('approved', $dailyA->fresh()->approval_status);

        // --- Staff B: 2 sesi luar radius pending, keduanya ditolak -> dailyB menjadi rejected ---
        $bIn1 = $this->attendanceService->recordCheckIn($staffB, [
            'latitude'         => -6.290000,
            'longitude'        => 106.890000,
            'foto'             => 'pb1_in.jpg',
            'desc'             => 'Luar radius B1',
            'is_out_of_radius' => true,
            'approval_status'  => AttendanceService::APPROVAL_PENDING,
        ], Carbon::parse('2026-12-15 08:30:00', $this->tz), $this->tz);

        $bIn2 = $this->attendanceService->recordCheckIn($staffB, [
            'latitude'         => -6.295000,
            'longitude'        => 106.895000,
            'foto'             => 'pb2_in.jpg',
            'desc'             => 'Luar radius B2',
            'is_out_of_radius' => true,
            'approval_status'  => AttendanceService::APPROVAL_PENDING,
        ], Carbon::parse('2026-12-15 11:00:00', $this->tz), $this->tz);

        $dailyB = $bIn1['absensi_harian']->fresh();

        $this->actingAs($atasan)
            ->post("/atasan/out-of-radius-approval/{$dailyB->id}/sessions/{$bIn1['absen_masuk']->id}/reject", [
                'rejection_reason' => 'Sesi 1 tidak sah.',
            ])
            ->assertRedirect();
        $this->assertSame('pending', $dailyB->fresh()->approval_status);

        $this->actingAs($atasan)
            ->post("/atasan/out-of-radius-approval/{$dailyB->id}/sessions/{$bIn2['absen_masuk']->id}/reject", [
                'rejection_reason' => 'Sesi 2 tidak sah.',
            ])
            ->assertRedirect();
        $this->assertSame('rejected', $dailyB->fresh()->approval_status);
    }

    /**
     * 9. Shift Lintas Hari 14 jam (17:00–07:00 & 15:00–05:00):
     *    - Dynamic overnight reset = min(shift_end + 11j, next_shift_start - 2j) -> 15:00 & 13:00.
     *    - Early check-in window = jam_masuk - 3j (14:00 & 12:00) mengunci tombol masuk pagi setelah pulang.
     *    - Check-in dini hari (00:30) otomatis mengacu ke tanggal kemarin (subDay) + hitung terlambat akurat.
     *    - Record auto-close tidak pernah ditandai pulang cepat (PC).
     */
    public function test_overnight_14h_shifts_17_07_and_15_05_dynamic_reset_early_window_and_early_morning_checkin(): void
    {
        $cabang = $this->createBranch();
        $div = Division::create(['name' => 'Div Shift Malam ' . uniqid(), 'is_lapangan' => false]);

        $shift1707 = Shift::create([
            'nama_shift'            => 'Malam 17-07 ' . uniqid(),
            'jam_masuk'             => '17:00:00',
            'jam_pulang'            => '07:00:00',
            'toleransi_menit'       => 10,
            'jam_istirahat_mulai'   => '00:00:00',
            'jam_istirahat_selesai' => '01:00:00',
            'pola_kerja'            => ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'],
            'session_mode'          => Employe::SESSION_MODE_SINGLE,
        ]);

        $shift1505 = Shift::create([
            'nama_shift'            => 'Malam 15-05 ' . uniqid(),
            'jam_masuk'             => '15:00:00',
            'jam_pulang'            => '05:00:00',
            'toleransi_menit'       => 10,
            'jam_istirahat_mulai'   => null,
            'jam_istirahat_selesai' => null,
            'pola_kerja'            => ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'],
            'session_mode'          => Employe::SESSION_MODE_SINGLE,
        ]);

        // --- A. Shift 17:00 - 07:00 (Normal Checkout + Early Check-In Window) ---
        $userA = $this->createEmployeeUser($cabang, $div, $shift1707, false, Employe::SESSION_MODE_SINGLE, 4);

        $inA = $this->attendanceService->recordCheckIn($userA, ['foto' => 'm17_in.jpg'], Carbon::parse('2026-12-15 17:05:00', $this->tz), $this->tz);
        $this->assertSame('2026-12-15', Carbon::parse($inA['absensi_harian']->tanggal)->format('Y-m-d'));
        $this->assertFalse($inA['absensi_harian']->is_terlambat);

        $outA = $this->attendanceService->recordCheckOut($userA, ['foto' => 'm17_out.jpg'], Carbon::parse('2026-12-16 07:00:00', $this->tz), $this->tz);
        $this->assertFalse($outA['absensi_harian']->is_pulang_cepat);
        $this->assertSame('12:55:00', $outA['absensi_harian']->work_time);

        // Pukul 07:30 pagi esoknya: jendela masuk untuk shift 17:00 BELUM dibuka (baru buka 14:00)
        Carbon::setTestNow(Carbon::parse('2026-12-16 07:30:00', $this->tz));
        $this->actingAs($userA)->get('/karyawan/dashboard')->assertOk()->assertSee('Dibuka Pukul 14:00');
        $this->actingAs($userA)->get('/absensi')->assertOk()->assertSee('Absen Masuk Dibuka Pukul 14:00');
        $this->actingAs($userA)
            ->postJson('/absensi/absen-masuk', [
                'latitude'  => -6.200000,
                'longitude' => 106.816666,
                'foto'      => $this->sampleBase64Png(),
            ])
            ->assertStatus(422)
            ->assertJsonFragment(['success' => false]);

        // Pukul 14:00 sore: jendela masuk sudah terbuka -> check-in berhasil untuk tanggal 2026-12-16
        Carbon::setTestNow(Carbon::parse('2026-12-16 14:00:00', $this->tz));
        $this->actingAs($userA)
            ->postJson('/absensi/absen-masuk', [
                'latitude'  => -6.200000,
                'longitude' => 106.816666,
                'foto'      => $this->sampleBase64Png(),
            ])
            ->assertOk();
        $this->assertTrue(AbsensiHarian::where('user_id', $userA->id)->whereDate('tanggal', '2026-12-16')->exists());

        // --- B. Shift 17:00 - 07:00 Dynamic Reset (15:00 = next_shift_start - 2 jam) ---
        $userA2 = $this->createEmployeeUser($cabang, $div, $shift1707, false, Employe::SESSION_MODE_SINGLE, 4);
        $this->attendanceService->recordCheckIn($userA2, ['foto' => 'm17_f.jpg'], Carbon::parse('2026-12-15 17:00:00', $this->tz), $this->tz);

        // 16 Des 14:59 -> masih aktif
        $beforeReset = $this->attendanceService->resolveActiveSession($userA2, Carbon::parse('2026-12-16 14:59:00', $this->tz), $this->tz);
        $this->assertNotNull($beforeReset['active_in']);
        $this->assertFalse($beforeReset['auto_closed']);

        // 16 Des 15:01 -> auto-closed dengan timestamp = deadline (15:00:00) & TIDAK terdeteksi pulang cepat
        $afterReset = $this->attendanceService->resolveActiveSession($userA2, Carbon::parse('2026-12-16 15:01:00', $this->tz), $this->tz);
        $this->assertNull($afterReset['active_in']);
        $this->assertTrue($afterReset['auto_closed']);
        $autoOutA2 = AbsenKeluar::find($afterReset['daily']->id_attendance_out);
        $this->assertNotNull($autoOutA2);
        $this->assertTrue((bool) $autoOutA2->is_auto_closed);
        $this->assertSame('2026-12-16 15:00:00', Carbon::parse($autoOutA2->time_attendance)->timezone($this->tz)->format('Y-m-d H:i:s'));

        $earlyCheck = $this->reportService->getEarlyReturnData($afterReset['daily']->fresh(['absenMasuk', 'absenKeluar']), $userA2, $this->tz);
        $this->assertFalse($earlyCheck['is_pulang_cepat'], 'Auto-close tidak boleh memicu badge Pulang Cepat (PC).');

        // Pukul 17:00 hari berikutnya: bisa langsung absen masuk normal tanpa bentrok sesi kemarin!
        $inNextDay = $this->attendanceService->recordCheckIn($userA2, ['foto' => 'm17_next.jpg'], Carbon::parse('2026-12-16 17:00:00', $this->tz), $this->tz);
        $this->assertSame('2026-12-16', Carbon::parse($inNextDay['absensi_harian']->tanggal)->format('Y-m-d'));

        // --- C. Shift 15:00 - 05:00 Dynamic Reset (13:00) & Telat Masuk Dini Hari 00:30 ---
        $userB = $this->createEmployeeUser($cabang, $div, $shift1505, false, Employe::SESSION_MODE_SINGLE, 4);
        $this->attendanceService->recordCheckIn($userB, ['foto' => 'm15_f.jpg'], Carbon::parse('2026-12-15 15:00:00', $this->tz), $this->tz);

        $beforeResetB = $this->attendanceService->resolveActiveSession($userB, Carbon::parse('2026-12-16 12:59:00', $this->tz), $this->tz);
        $this->assertNotNull($beforeResetB['active_in']);
        $afterResetB = $this->attendanceService->resolveActiveSession($userB, Carbon::parse('2026-12-16 13:01:00', $this->tz), $this->tz);
        $this->assertTrue($afterResetB['auto_closed']);
        $this->assertSame(
            '2026-12-16 13:00:00',
            Carbon::parse(AbsenKeluar::find($afterResetB['daily']->id_attendance_out)->time_attendance)->timezone($this->tz)->format('Y-m-d H:i:s')
        );

        // User B2 telat datang dini hari 16 Des 00:30 (masih dalam tail 00:00 - 05:00) -> tanggal kerja efektif = 15 Des!
        $userB2 = $this->createEmployeeUser($cabang, $div, $shift1505, false, Employe::SESSION_MODE_SINGLE, 4);
        Carbon::setTestNow(Carbon::parse('2026-12-16 00:30:00', $this->tz));
        $this->actingAs($userB2)
            ->get('/absensi/form-masuk')
            ->assertOk()
            ->assertSee('Dicatat untuk Tanggal Kerja:');

        $inB2 = $this->attendanceService->recordCheckIn($userB2, ['foto' => 'm15_late.jpg'], Carbon::parse('2026-12-16 00:30:00', $this->tz), $this->tz);
        $dailyB2 = $inB2['absensi_harian']->fresh(['absenMasuk']);
        $this->assertSame('2026-12-15', Carbon::parse($dailyB2->tanggal)->format('Y-m-d'));
        $this->assertTrue($dailyB2->is_terlambat);
        $this->assertSame(570, (int) $dailyB2->menit_terlambat);

        $latenessReport = $this->reportService->getLatenessData($dailyB2, $userB2);
        $this->assertTrue($latenessReport['is_terlambat']);
        $this->assertSame('TERLAMBAT (9 Jam 30 Menit)', $latenessReport['teks']);

        $this->trackUserFotos($userA->id);
    }

    /**
     * 10. Operator Tanpa Shift (shift_id = null, session_mode = multi, is_office_bound = false):
     *     - Masuk 17:00 -> pulang 07:00 besok (14 jam, form-keluar menampilkan banner sesi kemarin).
     *     - Sambung sesi dini hari 00:30 setelah sesi malam 19:00–23:30 -> tetap tercatat tanggal kemarin.
     *     - Masuk pagi 05:30 tanpa shift -> TETAP tercatat tanggal hari ini (tidak mundur ke kemarin).
     *     - Lupa pulang melewati 16 jam -> auto-close dengan timestamp = checkIn + 16 jam (bukan $now).
     *     - Dashboard karyawan tanpa shift tetap merender kartu absen + badge Jadwal Fleksibel (Tanpa Shift).
     */
    public function test_shiftless_operator_overnight_17_07_night_continuation_0030_morning_0530_and_16h_reset(): void
    {
        $cabang = $this->createBranch();
        $div = Division::create(['name' => 'Div Operator ' . uniqid(), 'is_lapangan' => true]);

        // (a) Masuk 17:00 -> Pulang 07:00 besok (14 jam)
        $op1 = $this->createEmployeeUser($cabang, $div, null, false, Employe::SESSION_MODE_MULTI, 4);
        $this->attendanceService->recordCheckIn($op1, ['foto' => 'op1_in.jpg'], Carbon::parse('2026-12-15 17:00:00', $this->tz), $this->tz);

        Carbon::setTestNow(Carbon::parse('2026-12-16 07:00:00', $this->tz));
        $this->actingAs($op1)
            ->get('/absensi/form-keluar')
            ->assertOk()
            ->assertSee('Menutup Sesi Aktif dari Kemarin')
            ->assertSee('Jadwal Fleksibel (Tanpa Shift)');

        $outOp1 = $this->attendanceService->recordCheckOut($op1, ['foto' => 'op1_out.jpg'], Carbon::parse('2026-12-16 07:00:00', $this->tz), $this->tz);
        $this->assertSame('2026-12-15', Carbon::parse($outOp1['absensi_harian']->tanggal)->format('Y-m-d'));
        $this->assertSame('14:00:00', $outOp1['absensi_harian']->work_time);
        $this->assertFalse($outOp1['absensi_harian']->is_terlambat);
        $this->assertFalse($outOp1['absensi_harian']->is_pulang_cepat);

        // (b) Sambung sesi dini hari 00:30 setelah sesi malam 19:00 - 23:30 kemarin -> tetap tanggal kemarin!
        $op2 = $this->createEmployeeUser($cabang, $div, null, false, Employe::SESSION_MODE_MULTI, 4);
        $this->attendanceService->recordCheckIn($op2, ['foto' => 'op2_in1.jpg'], Carbon::parse('2026-12-15 19:00:00', $this->tz), $this->tz);
        $this->attendanceService->recordCheckOut($op2, ['foto' => 'op2_out1.jpg'], Carbon::parse('2026-12-15 23:30:00', $this->tz), $this->tz);

        $inOp2Cont = $this->attendanceService->recordCheckIn($op2, ['foto' => 'op2_in2.jpg'], Carbon::parse('2026-12-16 00:30:00', $this->tz), $this->tz);
        $this->assertSame('2026-12-15', Carbon::parse($inOp2Cont['absensi_harian']->tanggal)->format('Y-m-d'));

        // (c) Masuk pagi 05:30 tanpa shift -> TETAP tanggal hari ini (2026-12-16), tidak mundur ke kemarin
        $op3 = $this->createEmployeeUser($cabang, $div, null, false, Employe::SESSION_MODE_MULTI, 4);
        $inOp3Morning = $this->attendanceService->recordCheckIn($op3, ['foto' => 'op3_in.jpg'], Carbon::parse('2026-12-16 05:30:00', $this->tz), $this->tz);
        $this->assertSame('2026-12-16', Carbon::parse($inOp3Morning['absensi_harian']->tanggal)->format('Y-m-d'));

        // (d) Lupa pulang melewati 16 jam (masuk 15 Des 17:00 -> 16 Des 08:59 aktif, 09:01 auto-close pada 09:00:00)
        $op4 = $this->createEmployeeUser($cabang, $div, null, false, Employe::SESSION_MODE_MULTI, 4);
        $this->attendanceService->recordCheckIn($op4, ['foto' => 'op4_in.jpg'], Carbon::parse('2026-12-15 17:00:00', $this->tz), $this->tz);

        $stillActive = $this->attendanceService->resolveActiveSession($op4, Carbon::parse('2026-12-16 08:59:00', $this->tz), $this->tz);
        $this->assertNotNull($stillActive['active_in']);

        $expired = $this->attendanceService->resolveActiveSession($op4, Carbon::parse('2026-12-16 09:01:00', $this->tz), $this->tz);
        $this->assertNull($expired['active_in']);
        $this->assertTrue($expired['auto_closed']);
        $this->assertSame('00:00:00', $expired['daily']->work_time);
        $autoOutOp4 = AbsenKeluar::find($expired['daily']->id_attendance_out);
        $this->assertTrue((bool) $autoOutOp4->is_auto_closed);
        $this->assertSame('2026-12-16 09:00:00', Carbon::parse($autoOutOp4->time_attendance)->timezone($this->tz)->format('Y-m-d H:i:s'));

        // (e) Dashboard karyawan tanpa shift menampilkan badge Jadwal Fleksibel (Tanpa Shift)
        Carbon::setTestNow(Carbon::parse('2026-12-16 10:00:00', $this->tz));
        $this->actingAs($op1)
            ->get('/karyawan/dashboard')
            ->assertOk()
            ->assertSee('Jadwal Fleksibel (Tanpa Shift)');
    }

    /**
     * 11. Karyawan Gudang Tanpa Shift (shift_id = null, session_mode = single, divisi non-lapangan):
     *     - Diizinkan absen masuk (termasuk dini hari 01:30, tidak lagi ditolak "Shift kerja Anda belum diatur").
     *     - Tetap dibatasi maksimal 1x masuk-pulang pada tanggal kerja efektif.
     */
    public function test_shiftless_gudang_single_mode_allowed_checkin_and_limited_to_once_per_day(): void
    {
        $cabang = $this->createBranch();
        $div = Division::create(['name' => 'Gudang ' . uniqid(), 'is_lapangan' => false]);
        $gudang = $this->createEmployeeUser($cabang, $div, null, true, Employe::SESSION_MODE_SINGLE, 4);

        Carbon::setTestNow(Carbon::parse('2026-12-15 01:30:00', $this->tz));
        $this->actingAs($gudang)
            ->get('/absensi/form-masuk')
            ->assertOk()
            ->assertSee('Jadwal Fleksibel (Tanpa Shift)');

        $this->actingAs($gudang)
            ->postJson('/absensi/absen-masuk', [
                'latitude'  => -6.200000,
                'longitude' => 106.816666,
                'foto'      => $this->sampleBase64Png(),
                'desc'      => 'Masuk bongkar muat gudang',
            ])
            ->assertOk();

        Carbon::setTestNow(Carbon::parse('2026-12-15 09:00:00', $this->tz));
        $this->actingAs($gudang)
            ->postJson('/absensi/absen-keluar', [
                'latitude'  => -6.200000,
                'longitude' => 106.816666,
                'foto'      => $this->sampleBase64Png(),
                'desc'      => 'Selesai gudang',
            ])
            ->assertOk()
            ->assertJsonPath('data.durasi_kerja', '07:30:00');

        // Mencoba masuk kedua kalinya di hari yang sama -> HARUS ditolak karena session_mode = single
        Carbon::setTestNow(Carbon::parse('2026-12-15 14:00:00', $this->tz));
        $this->actingAs($gudang)
            ->postJson('/absensi/absen-masuk', [
                'latitude'  => -6.200000,
                'longitude' => 106.816666,
                'foto'      => $this->sampleBase64Png(),
            ])
            ->assertStatus(422)
            ->assertJsonFragment(['message' => 'Anda sudah melakukan absen masuk hari ini.']);

        $this->trackUserFotos($gudang->id);
    }

    /**
     * 12. Multi-sesi dengan sesi pertama selesai (04:00:00) dan sesi terakhir auto-close lewat batas 16 jam:
     *     - work_time tetap 04:00:00 (tidak di-reset ke 00:00:00).
     *     - Export Excel dan Rekap Admin menampilkan status "Auto-Close (Sesi Terakhir)" dengan durasi 04:00:00.
     */
    public function test_auto_close_after_completed_session_preserves_work_time_and_displays_sesi_terakhir_in_rekap_and_export(): void
    {
        $cabang = $this->createBranch();
        $div = Division::create(['name' => 'Div Multi AC ' . uniqid(), 'is_lapangan' => true]);
        $admin = $this->createEmployeeUser($cabang, $div, null, true, Employe::SESSION_MODE_SINGLE, 2, null, ['absensi' => true]);
        $staff = $this->createEmployeeUser($cabang, $div, null, false, Employe::SESSION_MODE_MULTI, 4);

        // Sesi 1: 08:00 - 12:00 (04:00:00)
        $this->attendanceService->recordCheckIn($staff, ['foto' => 'ac1_in.jpg'], Carbon::parse('2026-12-15 08:00:00', $this->tz), $this->tz);
        $this->attendanceService->recordCheckOut($staff, ['foto' => 'ac1_out.jpg'], Carbon::parse('2026-12-15 12:00:00', $this->tz), $this->tz);

        // Sesi 2: 13:00 lupa pulang -> lewat 16 jam pada 16 Des 05:01 -> auto-close pada 05:00:00
        $this->attendanceService->recordCheckIn($staff, ['foto' => 'ac2_in.jpg'], Carbon::parse('2026-12-15 13:00:00', $this->tz), $this->tz);
        $res = $this->attendanceService->resolveActiveSession($staff, Carbon::parse('2026-12-16 05:01:00', $this->tz), $this->tz);

        $this->assertTrue($res['auto_closed']);
        $this->assertSame('04:00:00', $res['daily']->work_time, 'Durasi Sesi 1 (04:00:00) tidak boleh hilang saat Sesi 2 auto-close.');

        $rekapResp = $this->actingAs($admin)->get('/admin/rekap-absensi?from=2026-12-15&to=2026-12-15&search=' . $staff->nip);
        $rekapResp->assertOk();
        $rekapResp->assertSee('04:00:00');
        $rekapResp->assertSee('Auto-Close (Sesi Terakhir)');

        /** @var AbsensiExportService $exportService */
        $exportService = app(AbsensiExportService::class);
        $tempFile = $exportService->generate($admin, [
            'from_date' => '2026-12-15',
            'to_date'   => '2026-12-15',
            'divisions' => [$div->id],
        ]);

        try {
            $spreadsheet = IOFactory::load($tempFile);
            $this->assertSame(['Data Absensi', 'Rekap Harian', 'Info'], $spreadsheet->getSheetNames());

            $dataAbsensiJson = (string) json_encode($spreadsheet->getSheetByName('Data Absensi')->toArray());
            $this->assertStringContainsString('Sesi 1', $dataAbsensiJson);
            $this->assertStringContainsString('Sesi 2', $dataAbsensiJson);
            $this->assertStringContainsString('04:00:00', $dataAbsensiJson);
            $this->assertStringContainsString('Auto-Close (Lupa Pulang)', $dataAbsensiJson);

            $rekapJson = (string) json_encode($spreadsheet->getSheetByName('Rekap Harian')->toArray());
            $this->assertStringContainsString('04:00:00', $rekapJson);
            $this->assertStringContainsString('Auto-Close (Sesi Terakhir)', $rekapJson);
        } finally {
            if (is_file($tempFile)) {
                @unlink($tempFile);
            }
        }
    }

    /**
     * 13. Rekap Absensi Harian, Detail Absensi (SuperAdmin, Admin, Karyawan), & Export Excel
     *     memisahkan setiap sesi (Sesi 1 & Sesi 2) per baris/kartu beserta foto Masuk & Pulang masing-masing sesi.
     */
    public function test_rekap_detail_and_excel_separate_each_session_with_photos_and_total_day_duration(): void
    {
        $cabang = $this->createBranch();
        $div = Division::create(['name' => 'Div PerSesi Foto ' . uniqid(), 'is_lapangan' => true]);
        $superadmin = $this->createEmployeeUser($cabang, $div, null, true, Employe::SESSION_MODE_SINGLE, 1);
        $admin = $this->createEmployeeUser($cabang, $div, null, true, Employe::SESSION_MODE_SINGLE, 2, null, ['absensi' => true]);
        $staff = $this->createEmployeeUser($cabang, $div, null, false, Employe::SESSION_MODE_MULTI, 4);

        $pngBinary = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $uid = uniqid('ps_');
        $fotoS1In  = "absensi_images/2026-12/test_{$uid}_s1_in.png";
        $fotoS1Out = "absensi_images/2026-12/test_{$uid}_s1_out.png";
        $fotoS2In  = "absensi_images/2026-12/test_{$uid}_s2_in.png";
        $fotoS2Out = "absensi_images/2026-12/test_{$uid}_s2_out.png";

        foreach ([$fotoS1In, $fotoS1Out, $fotoS2In, $fotoS2Out] as $p) {
            Storage::disk('public')->put($p, $pngBinary);
            $this->createdFotoPaths[] = $p;
        }

        // Sesi 1: 09:06:37 - 09:07:04 (00:00:27)
        $this->attendanceService->recordCheckIn($staff, [
            'latitude'      => -6.200000,
            'longitude'     => 106.816666,
            'location_name' => 'Lokasi Masuk Sesi 1',
            'foto'          => $fotoS1In,
            'desc'          => 'Catatan masuk sesi 1',
        ], Carbon::parse('2026-12-15 09:06:37', $this->tz), $this->tz);
        $this->attendanceService->recordCheckOut($staff, [
            'latitude'      => -6.200000,
            'longitude'     => 106.816666,
            'location_name' => 'Lokasi Pulang Sesi 1',
            'foto'          => $fotoS1Out,
            'desc'          => 'Catatan pulang sesi 1',
        ], Carbon::parse('2026-12-15 09:07:04', $this->tz), $this->tz);

        // Sesi 2: 09:08:01 - 09:08:20 (00:00:19) -> Total Hari = 00:00:46
        $in2 = $this->attendanceService->recordCheckIn($staff, [
            'latitude'      => -6.200000,
            'longitude'     => 106.816666,
            'location_name' => 'Lokasi Masuk Sesi 2',
            'foto'          => $fotoS2In,
            'desc'          => 'Catatan masuk sesi 2',
        ], Carbon::parse('2026-12-15 09:08:01', $this->tz), $this->tz);
        $this->attendanceService->recordCheckOut($staff, [
            'latitude'      => -6.200000,
            'longitude'     => 106.816666,
            'location_name' => 'Lokasi Pulang Sesi 2',
            'foto'          => $fotoS2Out,
            'desc'          => 'Catatan pulang sesi 2',
        ], Carbon::parse('2026-12-15 09:08:20', $this->tz), $this->tz);

        $daily = $in2['absensi_harian']->fresh();
        $this->assertSame('00:00:46', $daily->work_time);

        // 1. Rekap Absensi (Admin & SuperAdmin): 2 baris sesi terpisah + Total Hari + 4 thumbnail foto sesi
        foreach ([[$admin, '/admin/rekap-absensi'], [$superadmin, '/superadmin/absensi']] as [$actor, $baseUrl]) {
            $rekapResp = $this->actingAs($actor)->get("{$baseUrl}?from=2026-12-15&to=2026-12-15&search={$staff->nip}");
            $rekapResp->assertOk();
            $rekapResp->assertSee('Sesi 1');
            $rekapResp->assertSee('Sesi 2');
            $rekapResp->assertSee('09:06:37');
            $rekapResp->assertSee('09:07:04');
            $rekapResp->assertSee('00:00:27');
            $rekapResp->assertSee('09:08:01');
            $rekapResp->assertSee('09:08:20');
            $rekapResp->assertSee('00:00:19');
            $rekapResp->assertSee('Total Hari: 00:00:46');
            $rekapResp->assertSee($fotoS1In);
            $rekapResp->assertSee($fotoS1Out);
            $rekapResp->assertSee($fotoS2In);
            $rekapResp->assertSee($fotoS2Out);
        }

        // 2. Detail Absensi (SuperAdmin /superadmin/absensi/{id} & Karyawan /absensi/detail/{id}):
        //    ringkasan hari + Rincian Sesi Absensi 2 kolom lengkap dengan foto masing-masing sesi
        foreach ([[$superadmin, "/superadmin/absensi/{$daily->id}"], [$staff, "/absensi/detail/{$daily->id}"]] as [$actor, $detailUrl]) {
            $detailResp = $this->actingAs($actor)->get($detailUrl);
            $detailResp->assertOk();
            $detailResp->assertSee('Rincian Sesi Absensi');
            $detailResp->assertSee('Sesi 1');
            $detailResp->assertSee('Sesi 2');
            $detailResp->assertSee('00:00:27');
            $detailResp->assertSee('00:00:19');
            $detailResp->assertSee('00:00:46');
            $detailResp->assertSee($fotoS1In);
            $detailResp->assertSee($fotoS1Out);
            $detailResp->assertSee($fotoS2In);
            $detailResp->assertSee($fotoS2Out);
            $detailResp->assertSee('Catatan masuk sesi 1');
            $detailResp->assertSee('Catatan pulang sesi 2');
        }

        // 3. Export Excel: Sheet 1 "Data Absensi" (2 baris sesi + hyperlink foto masing-masing) & Sheet 2 "Rekap Harian"
        /** @var AbsensiExportService $exportService */
        $exportService = app(AbsensiExportService::class);
        $tempFile = $exportService->generate($superadmin, [
            'from_date' => '2026-12-15',
            'to_date'   => '2026-12-15',
            'divisions' => [$div->id],
        ]);

        try {
            $spreadsheet = IOFactory::load($tempFile);
            $this->assertSame(['Data Absensi', 'Rekap Harian', 'Info'], $spreadsheet->getSheetNames());

            $sheet1 = $spreadsheet->getSheetByName('Data Absensi');
            $rows1 = $sheet1->toArray();
            // Header di baris 5, Sesi 1 di baris 6, Sesi 2 di baris 7
            $this->assertSame('Sesi 1', $sheet1->getCell('G6')->getValue());
            $this->assertSame('09:06:37', $sheet1->getCell('I6')->getValue());
            $this->assertSame('09:07:04', $sheet1->getCell('J6')->getValue());
            $this->assertSame('00:00:27', $sheet1->getCell('K6')->getValue());
            $this->assertSame('00:00:46', $sheet1->getCell('L6')->getValue());
            $this->assertStringContainsString($fotoS1In, $sheet1->getCell('R6')->getHyperlink()->getUrl());
            $this->assertStringContainsString($fotoS1Out, $sheet1->getCell('S6')->getHyperlink()->getUrl());

            $this->assertSame('Sesi 2', $sheet1->getCell('G7')->getValue());
            $this->assertSame('09:08:01', $sheet1->getCell('I7')->getValue());
            $this->assertSame('09:08:20', $sheet1->getCell('J7')->getValue());
            $this->assertSame('00:00:19', $sheet1->getCell('K7')->getValue());
            $this->assertSame('00:00:46', $sheet1->getCell('L7')->getValue());
            $this->assertStringContainsString($fotoS2In, $sheet1->getCell('R7')->getHyperlink()->getUrl());
            $this->assertStringContainsString($fotoS2Out, $sheet1->getCell('S7')->getHyperlink()->getUrl());

            $sheet2Json = (string) json_encode($spreadsheet->getSheetByName('Rekap Harian')->toArray());
            $this->assertStringContainsString('00:00:46', $sheet2Json);
        } finally {
            if (is_file($tempFile)) {
                @unlink($tempFile);
            }
        }
    }

    /**
     * 14. Khusus Divisi Lapangan (Mode HP):
     *     - Home menyembunyikan card "Absen Hari Ini" dengan header hijau ringkas (logo + profil saja) langsung ke Menu Utama.
     *     - Bottom nav menampilkan tombol tengah ABSEN mengarah ke /absensi (baik punya shift maupun tanpa shift).
     *     - Saat membuka /absensi (halaman absen terpisah dengan jam besar & riwayat absensi), bottom nav Home & Akun
     *       tetap tampil dan HANYA tombol tengah ABSEN (FAB) yang disembunyikan; di /absensi/history tombol ABSEN tampil lagi.
     *     - Divisi non-lapangan tetap menampilkan card "Absen Hari Ini" di Home dan perilaku bottom nav tidak berubah.
     */
    public function test_divisi_lapangan_mobile_home_hides_card_and_absensi_page_hides_bottom_nav(): void
    {
        $cabang = $this->createBranch();
        $shift  = $this->createShift('08:00:00', '17:00:00');
        $divLap = Division::create(['name' => 'Div Lapangan UI ' . uniqid(), 'is_lapangan' => true]);
        $divReg = Division::create(['name' => 'Div Kantor UI ' . uniqid(), 'is_lapangan' => false]);

        // Karyawan Divisi Lapangan (bahkan jika punya shift) -> Home sembunyikan card absen & tampilkan FAB ABSEN
        $lapanganKaryawan = $this->createEmployeeUser($cabang, $divLap, $shift, false, Employe::SESSION_MODE_FOLLOW_DIVISION, 4);
        $homeLap = $this->actingAs($lapanganKaryawan)->get('/karyawan/dashboard');
        $homeLap->assertOk();
        $homeLap->assertDontSee('Absen Hari Ini');
        $homeLap->assertDontSee('Divisi Lapangan');
        $homeLap->assertSee('Menu Utama');
        $homeLap->assertSee('mobile-nav-container');
        $homeLap->assertSee('data-bottom-nav-absen-btn', false);
        $homeLap->assertSee('ABSEN');
        $homeLap->assertSee(route('shared.absensi.index'), false);

        // Di halaman /absensi: bottom nav (Home & Akun) TETAP tampil, HANYA tombol tengah ABSEN (FAB) yang disembunyikan
        $absenLap = $this->actingAs($lapanganKaryawan)->get('/absensi');
        $absenLap->assertOk();
        $absenLap->assertSee('id="clock-mobile"', false);
        $absenLap->assertSee('Riwayat Absensi');
        $absenLap->assertSee('aria-label="Kembali ke Home"', false);
        $absenLap->assertSee('mobile-nav-container');
        $absenLap->assertSee('Home');
        $absenLap->assertSee('Akun');
        $absenLap->assertDontSee('data-bottom-nav-absen-btn', false);

        // Di halaman /absensi/history: bottom nav & tombol ABSEN tetap tampil
        $histLap = $this->actingAs($lapanganKaryawan)->get('/absensi/history');
        $histLap->assertOk();
        $histLap->assertSee('mobile-nav-container');
        $histLap->assertSee('data-bottom-nav-absen-btn', false);

        // Atasan Divisi Lapangan -> perilaku sama pada Home & /absensi
        $lapanganAtasan = $this->createEmployeeUser($cabang, $divLap, $shift, false, Employe::SESSION_MODE_FOLLOW_DIVISION, 3);
        $homeAtasan = $this->actingAs($lapanganAtasan)->get('/atasan/dashboard');
        $homeAtasan->assertOk();
        $homeAtasan->assertDontSee('Absen Hari Ini');
        $homeAtasan->assertDontSee('Divisi Lapangan');
        $homeAtasan->assertSee('Menu Utama');
        $homeAtasan->assertSee('mobile-nav-container');
        $homeAtasan->assertSee('data-bottom-nav-absen-btn', false);
        $homeAtasan->assertSee('ABSEN');

        $absenAtasan = $this->actingAs($lapanganAtasan)->get('/absensi');
        $absenAtasan->assertOk();
        $absenAtasan->assertSee('mobile-nav-container');
        $absenAtasan->assertSee('Home');
        $absenAtasan->assertSee('Akun');
        $absenAtasan->assertDontSee('data-bottom-nav-absen-btn', false);
        $absenAtasan->assertSee('aria-label="Kembali ke Home"', false);

        // Karyawan Non-Lapangan -> Home tetap menampilkan card "Absen Hari Ini" & /absensi tetap menampilkan bottom nav
        $kantorKaryawan = $this->createEmployeeUser($cabang, $divReg, $shift, true, Employe::SESSION_MODE_SINGLE, 4);
        $homeReg = $this->actingAs($kantorKaryawan)->get('/karyawan/dashboard');
        $homeReg->assertOk();
        $homeReg->assertSee('Absen Hari Ini');
        $homeReg->assertSee('mobile-nav-container');

        $absenReg = $this->actingAs($kantorKaryawan)->get('/absensi');
        $absenReg->assertOk();
        $absenReg->assertSee('mobile-nav-container');
        $absenReg->assertDontSee('aria-label="Kembali ke Home"', false);
    }
}
