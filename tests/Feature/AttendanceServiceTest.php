<?php

namespace Tests\Feature;

use App\Models\AbsenKeluar;
use App\Models\AbsenMasuk;
use App\Models\AbsensiHarian;
use App\Models\Division;
use App\Models\Employe;
use App\Models\Shift;
use App\Models\User;
use App\Services\AttendanceService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AttendanceServiceTest extends TestCase
{
    use DatabaseTransactions;

    private AttendanceService $service;
    private string $tz = 'Asia/Jakarta';

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(AttendanceService::class);
    }

    private function createTestUser(bool $isLapangan = false, ?Shift $shift = null): User
    {
        $unique = uniqid('tst_', true);

        $division = Division::create([
            'name'        => 'Divisi Test ' . $unique,
            'is_lapangan' => $isLapangan,
        ]);

        $employe = Employe::create([
            'name'        => 'Karyawan Test ' . $unique,
            'nip'         => substr(preg_replace('/\D/', '', md5($unique)), 0, 12),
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
            'name'        => 'User Test ' . $unique,
            'nip'         => $employe->nip,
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
            'nama_shift'            => 'Shift Test ' . uniqid(),
            'jam_masuk'             => $masuk,
            'jam_pulang'            => $pulang,
            'toleransi_menit'       => $toleransi,
            'jam_istirahat_mulai'   => $istMulai,
            'jam_istirahat_selesai' => $istSelesai,
            'pola_kerja'            => ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'],
        ]);
    }

    // ---------------------------------------------------------------- 1. Absen Normal (Terlambat & Pulang Cepat)

    public function test_normal_attendance_lateness_early_return_and_net_work_time(): void
    {
        $shift = $this->createShift('08:00:00', '17:00:00', 15, '12:00:00', '13:00:00');
        $user = $this->createTestUser(false, $shift);

        // Masuk jam 08:25 (lewat toleransi 08:15 -> terlambat 25 menit dari 08:00)
        $checkInTime = Carbon::parse('2026-12-10 08:25:00', $this->tz);
        $inRes = $this->service->recordCheckIn($user, [
            'latitude'  => '-6.200000',
            'longitude' => '106.816666',
            'foto'      => 'masuk.jpg',
        ], $checkInTime, $this->tz);

        $daily = $inRes['absensi_harian'];
        $this->assertSame('2026-12-10', Carbon::parse($daily->tanggal)->format('Y-m-d'));
        $this->assertTrue($daily->status);
        $this->assertTrue($daily->is_terlambat);
        $this->assertSame(25, (int) $daily->menit_terlambat);
        $this->assertSame('web_gps', $inRes['absen_masuk']->source);
        $this->assertSame('approved', $daily->approval_status);

        // Pulang jam 16:30 (pulang cepat 30 menit dari 17:00; durasi 08:05 - 1j istirahat = 07:05:00)
        $checkOutTime = Carbon::parse('2026-12-10 16:30:00', $this->tz);
        $outRes = $this->service->recordCheckOut($user, [
            'latitude'  => '-6.200000',
            'longitude' => '106.816666',
            'foto'      => 'keluar.jpg',
        ], $checkOutTime, $this->tz);

        $dailyAfter = $outRes['absensi_harian'];
        $this->assertFalse($dailyAfter->status);
        $this->assertTrue($dailyAfter->is_pulang_cepat);
        $this->assertSame(30, (int) $dailyAfter->menit_pulang_cepat);
        $this->assertSame('07:05:00', $dailyAfter->work_time);
        $this->assertSame($inRes['absen_masuk']->id, $dailyAfter->id_attendance_in);
        $this->assertSame($outRes['absen_keluar']->id, $dailyAfter->id_attendance_out);
    }

    // ---------------------------------------------------------------- 2. Shift Malam Lintas Tanggal

    public function test_night_shift_cross_midnight_checkout_and_shift_date(): void
    {
        $shift = $this->createShift('22:00:00', '06:00:00', 10, '02:00:00', '03:00:00');
        $user = $this->createTestUser(false, $shift);

        // Check-In jam 22:05 Hari 1 (dalam toleransi 22:10 -> tepat waktu)
        $checkInTime = Carbon::parse('2026-12-10 22:05:00', $this->tz);
        $inRes = $this->service->recordCheckIn($user, [
            'latitude'  => '-6.200000',
            'longitude' => '106.816666',
            'foto'      => 'masuk_malam.jpg',
        ], $checkInTime, $this->tz);

        $this->assertFalse($inRes['absensi_harian']->is_terlambat);
        $this->assertSame('2026-12-10', Carbon::parse($inRes['absensi_harian']->tanggal)->format('Y-m-d'));

        // Check-Out jam 06:05 Hari 2 (lintas tengah malam -> tidak pulang cepat, durasi 8j - 1j istirahat = 07:00:00)
        $checkOutTime = Carbon::parse('2026-12-11 06:05:00', $this->tz);
        $outRes = $this->service->recordCheckOut($user, [
            'latitude'  => '-6.200000',
            'longitude' => '106.816666',
            'foto'      => 'keluar_malam.jpg',
        ], $checkOutTime, $this->tz);

        $daily = $outRes['absensi_harian'];
        $this->assertSame('2026-12-10', Carbon::parse($daily->tanggal)->format('Y-m-d'));
        $this->assertFalse($daily->status);
        $this->assertFalse($daily->is_pulang_cepat);
        $this->assertSame('07:00:00', $daily->work_time);
    }

    // ---------------------------------------------------------------- 3. Karyawan Lapangan Masuk 21:00 -> Pulang 09:00 Esoknya

    public function test_field_employee_overnight_21_to_09_checkout_succeeds(): void
    {
        $user = $this->createTestUser(true, null);

        $checkInTime = Carbon::parse('2026-12-10 21:00:00', $this->tz);
        $inRes = $this->service->recordCheckIn($user, [
            'latitude'  => '-6.200000',
            'longitude' => '106.816666',
            'foto'      => 'lapangan_in.jpg',
        ], $checkInTime, $this->tz);

        // Jam 09:00 pagi esoknya (12 jam sejak masuk <= batas 18 jam) -> harus tetap aktif & bisa pulang normal
        $checkOutTime = Carbon::parse('2026-12-11 09:00:00', $this->tz);
        $session = $this->service->resolveActiveSession($user, $checkOutTime, $this->tz);
        $this->assertNotNull($session['active_in']);
        $this->assertFalse($session['auto_closed']);

        $outRes = $this->service->recordCheckOut($user, [
            'latitude'  => '-6.210000',
            'longitude' => '106.820000',
            'foto'      => 'lapangan_out.jpg',
        ], $checkOutTime, $this->tz);

        $daily = $outRes['absensi_harian'];
        $this->assertSame('2026-12-10', Carbon::parse($daily->tanggal)->format('Y-m-d'));
        $this->assertFalse($daily->status);
        $this->assertSame('12:00:00', $daily->work_time);
        $this->assertSame($inRes['absen_masuk']->id, $daily->id_attendance_in);
    }

    // ---------------------------------------------------------------- 4. Overnight Reset (Non-Lapangan 11j & Lapangan 18j)

    public function test_overnight_reset_non_lapangan_after_11_hours_from_shift_end(): void
    {
        $shift = $this->createShift('08:00:00', '17:00:00', 15, null, null);
        $user = $this->createTestUser(false, $shift);

        $checkInTime = Carbon::parse('2026-12-10 08:00:00', $this->tz);
        $this->service->recordCheckIn($user, ['foto' => 'in.jpg'], $checkInTime, $this->tz);

        // 10 jam 59 menit setelah jam pulang 17:00 (03:59 esoknya) -> masih aktif
        $beforeDeadline = Carbon::parse('2026-12-11 03:59:00', $this->tz);
        $sessionBefore = $this->service->resolveActiveSession($user, $beforeDeadline, $this->tz);
        $this->assertNotNull($sessionBefore['active_in']);
        $this->assertFalse($sessionBefore['auto_closed']);

        // 11 jam 1 menit setelah jam pulang 17:00 (04:01 esoknya) -> auto-close dengan AbsenKeluar timestamp = deadline (04:00)
        $afterDeadline = Carbon::parse('2026-12-11 04:01:00', $this->tz);
        $sessionAfter = $this->service->resolveActiveSession($user, $afterDeadline, $this->tz);
        $this->assertNull($sessionAfter['active_in']);
        $this->assertTrue($sessionAfter['auto_closed']);
        $this->assertFalse($sessionAfter['daily']->status);
        $this->assertNotNull($sessionAfter['daily']->id_attendance_out);
        $this->assertSame('00:00:00', $sessionAfter['daily']->work_time);

        $autoOut = AbsenKeluar::find($sessionAfter['daily']->id_attendance_out);
        $this->assertNotNull($autoOut);
        $this->assertTrue((bool) $autoOut->is_auto_closed);
        $this->assertSame('Auto-Close (Melewati Batas Waktu Pulang)', $autoOut->desc);
        $this->assertSame(
            '2026-12-11 04:00:00',
            Carbon::parse($autoOut->time_attendance)->timezone($this->tz)->format('Y-m-d H:i:s'),
            'Timestamp auto-close harus menggunakan $deadline (04:00:00), bukan $now (04:01:00).'
        );
    }

    public function test_overnight_reset_field_employee_after_16_hours_from_check_in(): void
    {
        $user = $this->createTestUser(true, null);

        $checkInTime = Carbon::parse('2026-12-10 21:00:00', $this->tz);
        $this->service->recordCheckIn($user, ['foto' => 'in.jpg'], $checkInTime, $this->tz);

        // 15 jam 59 menit sejak masuk (12:59 esoknya) -> masih aktif
        $beforeDeadline = Carbon::parse('2026-12-11 12:59:00', $this->tz);
        $sessionBefore = $this->service->resolveActiveSession($user, $beforeDeadline, $this->tz);
        $this->assertNotNull($sessionBefore['active_in']);
        $this->assertFalse($sessionBefore['auto_closed']);

        // 16 jam 1 menit sejak masuk (13:01 esoknya) -> auto-close pada deadline 13:00:00
        $afterDeadline = Carbon::parse('2026-12-11 13:01:00', $this->tz);
        $sessionAfter = $this->service->resolveActiveSession($user, $afterDeadline, $this->tz);
        $this->assertNull($sessionAfter['active_in']);
        $this->assertTrue($sessionAfter['auto_closed']);
        $this->assertFalse($sessionAfter['daily']->status);
        $this->assertSame('00:00:00', $sessionAfter['daily']->work_time);

        $autoOut = AbsenKeluar::find($sessionAfter['daily']->id_attendance_out);
        $this->assertNotNull($autoOut);
        $this->assertTrue((bool) $autoOut->is_auto_closed);
        $this->assertSame(
            '2026-12-11 13:00:00',
            Carbon::parse($autoOut->time_attendance)->timezone($this->tz)->format('Y-m-d H:i:s')
        );
    }

    // ---------------------------------------------------------------- 5. Multi-Sesi Dalam Sehari & Single-Mode Block

    public function test_multiple_sessions_same_day_accumulate_single_daily_row_and_single_mode_blocks_open_checkin(): void
    {
        // A. Mode single: mencoba Check-In kedua saat sesi masih aktif HARUS ditolak
        $shift = $this->createShift('08:00:00', '17:00:00', 15, '12:00:00', '13:00:00');
        $singleUser = $this->createTestUser(false, $shift);
        $this->service->recordCheckIn($singleUser, ['foto' => 's_in1.jpg'], Carbon::parse('2026-12-10 08:00:00', $this->tz), $this->tz);

        $blocked = false;
        try {
            $this->service->recordCheckIn($singleUser, ['foto' => 's_in2.jpg'], Carbon::parse('2026-12-10 09:00:00', $this->tz), $this->tz);
        } catch (\DomainException $e) {
            $blocked = true;
        }
        $this->assertTrue($blocked, 'Mode single: check-in kedua saat sesi masih aktif harus ditolak.');

        // B. Mode multi: 2 sesi normal dalam sehari terakumulasi dalam 1 baris daily_attendance & terikat daily_attendance_id
        $user = $this->createTestUser(true, null);

        // Sesi 1: Masuk 08:00 -> Pulang 10:00 (2 jam)
        $in1 = $this->service->recordCheckIn($user, ['foto' => 'in1.jpg'], Carbon::parse('2026-12-10 08:00:00', $this->tz), $this->tz);
        $this->service->recordCheckOut($user, ['foto' => 'out1.jpg'], Carbon::parse('2026-12-10 10:00:00', $this->tz), $this->tz);

        // Sesi 2: Masuk 13:00 -> Pulang 16:30 (3 jam 30 menit)
        $in2 = $this->service->recordCheckIn($user, ['foto' => 'in2.jpg'], Carbon::parse('2026-12-10 13:00:00', $this->tz), $this->tz);
        $out2 = $this->service->recordCheckOut($user, ['foto' => 'out2.jpg'], Carbon::parse('2026-12-10 16:30:00', $this->tz), $this->tz);

        // Pastikan hanya 1 baris di daily_attendance untuk (user_id, 2026-12-10)
        $rows = AbsensiHarian::where('user_id', $user->id)->whereDate('tanggal', '2026-12-10')->get();
        $this->assertCount(1, $rows);

        $daily = $rows->first();
        $this->assertSame($in1['absen_masuk']->id, $daily->id_attendance_in, 'id_attendance_in harus tetap sesi pertama');
        $this->assertSame($out2['absen_keluar']->id, $daily->id_attendance_out, 'id_attendance_out harus sesi terakhir');
        $this->assertSame('05:30:00', $daily->work_time, 'work_time harus terakumulasi 02:00:00 + 03:30:00');
        $this->assertFalse($daily->status);

        // Pastikan relasi daily_attendance_id terisi untuk seluruh sesi
        $this->assertSame($daily->id, $in1['absen_masuk']->daily_attendance_id);
        $this->assertSame($daily->id, $in2['absen_masuk']->daily_attendance_id);
        $this->assertSame($daily->id, $out2['absen_keluar']->daily_attendance_id);
        $this->assertCount(2, $daily->absenMasuks);
        $this->assertCount(2, $daily->absenKeluars);
    }

    // ---------------------------------------------------------------- 6. Kesiapan Finger Spot (Nullable GPS/Foto pada attendance_out)

    public function test_fingerspot_source_allows_null_gps_and_foto_on_checkout(): void
    {
        $user = $this->createTestUser(true, null);

        $this->service->recordCheckIn($user, [
            'latitude'  => null,
            'longitude' => null,
            'foto'      => null,
            'source'    => AttendanceService::SOURCE_FINGERSPOT,
        ], Carbon::parse('2026-12-10 08:00:00', $this->tz), $this->tz);

        $outRes = $this->service->recordCheckOut($user, [
            'latitude'  => null,
            'longitude' => null,
            'foto'      => null,
            'source'    => AttendanceService::SOURCE_FINGERSPOT,
        ], Carbon::parse('2026-12-10 17:00:00', $this->tz), $this->tz);

        $this->assertSame('fingerspot', $outRes['absen_keluar']->source);
        $this->assertNull($outRes['absen_keluar']->latitude);
        $this->assertNull($outRes['absen_keluar']->foto);
        $this->assertSame('09:00:00', $outRes['durasi_kerja']);
    }
}
