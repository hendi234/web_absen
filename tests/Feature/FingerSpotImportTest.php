<?php

namespace Tests\Feature;

use App\Models\AbsenKeluar;
use App\Models\AbsenMasuk;
use App\Models\AbsensiHarian;
use App\Models\Division;
use App\Models\Employe;
use App\Models\Shift;
use App\Models\User;
use App\Services\FingerSpotImportService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class FingerSpotImportTest extends TestCase
{
    use DatabaseTransactions;

    private FingerSpotImportService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(FingerSpotImportService::class);
    }

    private function createTestUser(string $nip, ?string $fingerId = null, bool $isLapangan = false, ?Shift $shift = null): User
    {
        $unique = uniqid('fs_', true);

        $division = Division::create([
            'name'        => 'Divisi FS ' . $unique,
            'is_lapangan' => $isLapangan,
        ]);

        $employe = Employe::create([
            'name'        => 'Karyawan FS ' . $unique,
            'nip'         => $nip,
            'finger_id'   => $fingerId,
            'email'       => $unique . '@example.test',
            'position'    => 'Staff',
            'education'   => 'S1',
            'join_date'   => '2026-01-01',
            'division_id' => $division->id,
            'shift_id'    => $shift?->id,
            'status'      => 'Aktif',
            'created_by'  => 1,
            'updated_by'  => 1,
        ]);

        $user = User::create([
            'name'        => 'User FS ' . $unique,
            'nip'         => $nip,
            'email'       => $unique . '@example.test',
            'password'    => bcrypt('password'),
            'id_roles'    => 4,
            'role_id'     => 4,
            'id_employes' => $employe->id,
            'division_id' => $division->id,
        ]);

        return $user->load('employe.division', 'employe.shift');
    }

    private function createShift(string $masuk, string $pulang, int $toleransi = 15, ?string $istMulai = '12:00:00', ?string $istSelesai = '13:00:00'): Shift
    {
        return Shift::create([
            'nama_shift'            => 'Shift FS ' . uniqid(),
            'jam_masuk'             => $masuk,
            'jam_pulang'            => $pulang,
            'toleransi_menit'       => $toleransi,
            'jam_istirahat_mulai'   => $istMulai,
            'jam_istirahat_selesai' => $istSelesai,
            'pola_kerja'            => ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'],
        ]);
    }

    // ---------------------------------------------------------------- 1. Format B (Rekap Harian) + finger_id & fallback NIP + Shift Malam

    public function test_format_b_rekap_harian_matches_finger_id_and_nip_including_night_shift(): void
    {
        $shiftSiang = $this->createShift('08:00:00', '17:00:00', 15, '12:00:00', '13:00:00');
        $shiftMalam = $this->createShift('22:00:00', '06:00:00', 10, '02:00:00', '03:00:00');

        // User 1 dicocokkan via finger_id (PIN mesin)
        $user1 = $this->createTestUser('99000101', 'FS-8801', false, $shiftSiang);
        // User 2 tidak punya finger_id -> fallback otomatis ke NIP
        $user2 = $this->createTestUser('99000102', null, false, $shiftMalam);

        $summary = $this->service->importRows([
            [
                '_row_number' => 2,
                'PIN'         => 'FS-8801',
                'NIP'         => '',
                'Nama'        => 'Budi',
                'Tanggal'     => '2026-12-10',
                'Jam Masuk'   => '08:20:00',
                'Jam Pulang'  => '17:00:00',
            ],
            [
                '_row_number' => 3,
                'PIN'         => '',
                'NIP'         => '99000102',
                'Nama'        => 'Siti Malam',
                'Tanggal'     => '2026-12-10',
                'Jam Masuk'   => '22:05:00',
                'Jam Pulang'  => '06:05:00',
            ],
            [
                '_row_number' => 4,
                'PIN'         => 'TIDAK-ADA-99999',
                'NIP'         => '999999999999999',
                'Nama'        => 'Hantu',
                'Tanggal'     => '2026-12-10',
                'Jam Masuk'   => '08:00:00',
                'Jam Pulang'  => '17:00:00',
            ],
        ]);

        $this->assertSame(3, $summary['total_rows']);
        $this->assertSame(2, $summary['success_in']);
        $this->assertSame(2, $summary['success_out']);
        $this->assertSame(1, $summary['failed_count']);
        $this->assertSame(4, $summary['failed_rows'][0]['row']);

        // Cek User 1 (siang, terlambat 20 menit, source fingerspot)
        $daily1 = AbsensiHarian::where('user_id', $user1->id)->whereDate('tanggal', '2026-12-10')->first();
        $this->assertNotNull($daily1);
        $this->assertTrue($daily1->is_terlambat);
        $this->assertSame(20, (int) $daily1->menit_terlambat);
        $this->assertSame('07:40:00', $daily1->work_time);
        $this->assertSame('fingerspot', AbsenMasuk::find($daily1->id_attendance_in)->source);
        $this->assertSame('fingerspot', AbsenKeluar::find($daily1->id_attendance_out)->source);

        // Cek User 2 (shift malam lintas tanggal -> tanggal tetap 2026-12-10, tidak pulang cepat, 7 jam bersih)
        $daily2 = AbsensiHarian::where('user_id', $user2->id)->whereDate('tanggal', '2026-12-10')->first();
        $this->assertNotNull($daily2);
        $this->assertFalse($daily2->is_terlambat);
        $this->assertFalse($daily2->is_pulang_cepat);
        $this->assertSame('07:00:00', $daily2->work_time);
    }

    // ---------------------------------------------------------------- 2. Format A (Raw Scan Log) + Debounce 5 Menit + Shift Malam

    public function test_format_a_raw_scan_log_debounce_5_minutes_and_night_shift(): void
    {
        $shiftMalam = $this->createShift('22:00:00', '06:00:00', 15, null, null);
        $user = $this->createTestUser('99000201', '7701', false, $shiftMalam);

        $summary = $this->service->importRows([
            // Scan 1: Check-In jam 22:00
            ['_row_number' => 2, 'PIN' => '7701', 'Tanggal' => '2026-12-10', 'Jam' => '22:00:00', 'Status' => ''],
            // Scan 2: Scan ganda 3 menit kemudian (< 5 menit) -> HARUS DI-SKIP oleh debounce!
            ['_row_number' => 3, 'PIN' => '7701', 'Tanggal' => '2026-12-10', 'Jam' => '22:03:00', 'Status' => ''],
            // Scan 3: Check-Out lintas tengah malam jam 06:00 esoknya
            ['_row_number' => 4, 'PIN' => '7701', 'Tanggal' => '2026-12-11', 'Jam' => '06:00:00', 'Status' => ''],
        ]);

        $this->assertSame(1, $summary['success_in']);
        $this->assertSame(1, $summary['success_out']);
        $this->assertSame(1, $summary['skipped_debounce']);
        $this->assertSame(0, $summary['failed_count']);

        $daily = AbsensiHarian::where('user_id', $user->id)->whereDate('tanggal', '2026-12-10')->first();
        $this->assertNotNull($daily);
        $this->assertFalse($daily->status);
        $this->assertSame('08:00:00', $daily->work_time);
    }

    // ---------------------------------------------------------------- 3. Anti-Duplikasi Saat Upload Ulang (Idempotent)

    public function test_reuploading_same_rows_is_idempotent_and_skips_duplicates(): void
    {
        $shift = $this->createShift('08:00:00', '17:00:00', 15, null, null);
        $user = $this->createTestUser('99000301', '7702', false, $shift);

        $rows = [
            ['_row_number' => 2, 'PIN' => '7702', 'Tanggal' => '2026-12-10', 'Jam Masuk' => '08:00:00', 'Jam Pulang' => '17:00:00'],
        ];

        $first = $this->service->importRows($rows);
        $this->assertSame(2, $first['success_total']);
        $this->assertSame(0, $first['skipped_duplicate']);

        // Upload ulang baris yang persis sama
        $second = $this->service->importRows($rows);
        $this->assertSame(0, $second['success_total']);
        $this->assertSame(2, $second['skipped_duplicate']);
        $this->assertSame(0, $second['failed_count']);

        $this->assertSame(1, AbsenMasuk::where('user_id', $user->id)->count());
        $this->assertSame(1, AbsenKeluar::where('user_id', $user->id)->count());
        $this->assertSame(1, AbsensiHarian::where('user_id', $user->id)->count());
    }

    // ---------------------------------------------------------------- 4. Hak Akses Route Template & Import

    public function test_fingerspot_routes_enforce_absensi_permission(): void
    {
        $adminNoPerm = new User(['name' => 'Admin No Perm', 'id_roles' => 2, 'permissions' => ['absensi' => false]]);
        $adminNoPerm->id = 9951;

        $this->actingAs($adminNoPerm)->get('/admin/rekap-absensi/template-fingerspot')->assertForbidden();
        $this->actingAs($adminNoPerm)->post('/admin/rekap-absensi/import-fingerspot')->assertForbidden();

        $adminWithPerm = new User(['name' => 'Admin Absensi', 'id_roles' => 2, 'permissions' => ['absensi' => true]]);
        $adminWithPerm->id = 9952;

        $response = $this->actingAs($adminWithPerm)->get('/admin/rekap-absensi/template-fingerspot');
        $response->assertOk();
    }
}
