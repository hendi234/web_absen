<?php

namespace App\Services;

use App\Models\AbsenKeluar;
use App\Models\AbsenMasuk;
use App\Models\AbsensiHarian;
use App\Models\Employe;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AttendanceService
{
    public const OVERNIGHT_RESET_SHIFT_HOURS = 11;
    public const OVERNIGHT_RESET_LAPANGAN_HOURS = 16;
    public const EARLY_CHECKIN_WINDOW_HOURS = 3;
    public const NEXT_SHIFT_RESET_BUFFER_HOURS = 2;
    public const SHIFTLESS_NIGHT_CONTINUATION_HOURS = 6;

    public const SOURCE_WEB_GPS = 'web_gps';
    public const SOURCE_FINGERSPOT = 'fingerspot';

    public const APPROVAL_APPROVED = 'approved';
    public const APPROVAL_PENDING = 'pending';
    public const APPROVAL_REJECTED = 'rejected';

    /**
     * Tentukan mode sesi efektif karyawan ('single' atau 'multi') dengan urutan prioritas:
     * 1. employes.session_mode (jika bukan 'follow_division')
     * 2. shifts.session_mode (jika karyawan memiliki shift & bukan 'follow_division')
     * 3. Fallback ke divisions.is_lapangan (true -> 'multi', false -> 'single')
     */
    public function resolveSessionMode(?Employe $employe): string
    {
        if (!$employe) {
            return Employe::SESSION_MODE_SINGLE;
        }

        $employeMode = (string) ($employe->session_mode ?? Employe::SESSION_MODE_FOLLOW_DIVISION);
        if (in_array($employeMode, [Employe::SESSION_MODE_SINGLE, Employe::SESSION_MODE_MULTI], true)) {
            return $employeMode;
        }

        $shiftMode = (string) ($employe->shift?->session_mode ?? Employe::SESSION_MODE_FOLLOW_DIVISION);
        if (in_array($shiftMode, [Employe::SESSION_MODE_SINGLE, Employe::SESSION_MODE_MULTI], true)) {
            return $shiftMode;
        }

        return (bool) ($employe->division?->is_lapangan ?? false)
            ? Employe::SESSION_MODE_MULTI
            : Employe::SESSION_MODE_SINGLE;
    }

    /**
     * Helper terpusat: apakah karyawan diizinkan melakukan absensi multi-sesi (berkali-kali dalam sehari).
     */
    public function isMultiSessionAllowed(?Employe $employe): bool
    {
        return $this->resolveSessionMode($employe) === Employe::SESSION_MODE_MULTI;
    }

    /**
     * Backward-compatible alias yang merujuk ke aturan mode sesi terpusat.
     */
    public function isFieldEmployee(User $user): bool
    {
        return $this->isMultiSessionAllowed($user->employe);
    }

    /**
     * Apakah shift merupakan shift lintas hari / malam (jam_pulang < jam_masuk).
     */
    public function isCrossDayShift(?Shift $shift): bool
    {
        if (!$shift || !$shift->jam_masuk || !$shift->jam_pulang) {
            return false;
        }

        $masuk = Carbon::parse($shift->jam_masuk)->format('H:i:s');
        $pulang = Carbon::parse($shift->jam_pulang)->format('H:i:s');

        return $pulang < $masuk;
    }

    /**
     * Apakah waktu tertentu berada pada ekor dini hari shift lintas malam (00:00 s.d. jam_pulang).
     */
    public function isWithinOvernightShiftTail(Carbon $time, ?Shift $shift, string $timezone): bool
    {
        if (!$this->isCrossDayShift($shift)) {
            return false;
        }

        $local = $time->copy()->timezone($timezone);
        $timeStr = $local->format('H:i:s');
        $pulangStr = Carbon::parse($shift->jam_pulang, $timezone)->format('H:i:s');

        return $timeStr >= '00:00:00' && $timeStr <= $pulangStr;
    }

    /**
     * Tentukan tanggal kerja efektif (attendance_date / Y-m-d) saat Check-In:
     * a) Jika karyawan memiliki shift lintas hari (jam_pulang < jam_masuk) dan check-in berada
     *    di pukul 00:00 s.d. jam_pulang -> ikut tanggal kemarin (subDay()), KECUALI jika shift kemarin
     *    sudah selesai di-checkout dan sekarang bukan mode multi-sesi.
     * b) Jika shift === null (tanpa shift / jadwal fleksibel): ikut tanggal kemarin HANYA JIKA
     *    check-in pukul 00:00–03:59 DAN user memiliki sesi pada tanggal kemarin yang masih aktif
     *    atau baru ditutup secara normal (atau baru mulai <= 12 jam) dalam <= 6 jam terakhir.
     *    Jika check-in >= 04:00 (misal masuk pagi 05:30) atau tidak ada sesi malam kemarin -> tanggal hari ini.
     */
    public function resolveEffectiveShiftDate(Carbon $checkInLocal, ?Shift $shift, User $user, ?string $timezone = null): string
    {
        $tz = $timezone ?? ($user->employe?->cabang?->timezone ?? config('app.timezone', 'Asia/Jakarta'));
        $local = $checkInLocal->copy()->timezone($tz);
        $todayStr = $local->format('Y-m-d');
        $yesterdayStr = $local->copy()->subDay()->format('Y-m-d');

        // a) Karyawan dengan shift lintas hari
        if ($shift && $this->isWithinOvernightShiftTail($local, $shift, $tz)) {
            return $yesterdayStr;
        }

        // b) Karyawan tanpa shift (jadwal fleksibel)
        if ($shift === null && $local->hour >= 0 && $local->hour < 4) {
            $yesterdayDaily = AbsensiHarian::where('user_id', $user->id)
                ->whereDate('tanggal', $yesterdayStr)
                ->first();

            $yStart = Carbon::parse($yesterdayStr, $tz)->startOfDay();
            $yEnd = Carbon::parse($yesterdayStr, $tz)->endOfDay();

            $lastInYesterday = AbsenMasuk::where('user_id', $user->id)
                ->where(function ($q) use ($yesterdayDaily, $yStart, $yEnd) {
                    if ($yesterdayDaily) {
                        $q->where('daily_attendance_id', $yesterdayDaily->id)
                            ->orWhereBetween('time_attendance', [$yStart, $yEnd]);
                    } else {
                        $q->whereBetween('time_attendance', [$yStart, $yEnd]);
                    }
                })
                ->latest('time_attendance')
                ->latest('id')
                ->first();

            if ($lastInYesterday && $lastInYesterday->time_attendance) {
                $inCarbon = Carbon::parse($lastInYesterday->time_attendance)->timezone($tz);
                $secondsSinceIn = $inCarbon->diffInSeconds($local, false);

                $lastOutAfter = AbsenKeluar::where('user_id', $user->id)
                    ->where('time_attendance', '>=', $lastInYesterday->time_attendance)
                    ->where('time_attendance', '<=', $local)
                    ->latest('time_attendance')
                    ->latest('id')
                    ->first();

                // Sesi malam kemarin masih aktif (belum lewat batas 16 jam)
                if (!$lastOutAfter && $secondsSinceIn >= 0 && $secondsSinceIn <= (self::OVERNIGHT_RESET_LAPANGAN_HOURS * 3600)) {
                    return $yesterdayStr;
                }

                // Sesi malam kemarin baru ditutup dalam <= 6 jam terakhir (bukan overnight reset pagi kemarin)
                if ($lastOutAfter && $lastOutAfter->time_attendance) {
                    $outCarbon = Carbon::parse($lastOutAfter->time_attendance)->timezone($tz);
                    $secondsSinceOut = $outCarbon->diffInSeconds($local, false);
                    $isRecentNightSession = !($lastOutAfter->is_auto_closed ?? false) || ($secondsSinceIn <= 12 * 3600);

                    if ($isRecentNightSession && $secondsSinceOut >= 0 && $secondsSinceOut <= (self::SHIFTLESS_NIGHT_CONTINUATION_HOURS * 3600)) {
                        return $yesterdayStr;
                    }
                }
            }
        }

        return $todayStr;
    }

    /**
     * Status jendela buka Check-In (Early Check-In Window 3 jam sebelum jam_masuk bagi karyawan bershift).
     *
     * @return array{
     *     is_open: bool,
     *     opens_at: ?Carbon,
     *     opens_at_formatted: ?string,
     *     effective_date: string,
     *     effective_date_formatted: string,
     *     is_cross_day_tail: bool,
     *     message: ?string
     * }
     */
    public function getCheckInWindowStatus(
        Carbon $now,
        ?Shift $shift,
        bool $isMultiSession,
        string $timezone,
        ?User $user = null
    ): array {
        $nowLocal = $now->copy()->timezone($timezone);
        $effectiveDate = $user
            ? $this->resolveEffectiveShiftDate($nowLocal, $shift, $user, $timezone)
            : ($this->isWithinOvernightShiftTail($nowLocal, $shift, $timezone)
                ? $nowLocal->copy()->subDay()->format('Y-m-d')
                : $nowLocal->format('Y-m-d'));

        // Jika pada mode single shift lintas malam kemarin SUDAH selesai (status = false & ada id_attendance_in),
        // maka di pagi hari (mis. 06:30 sebelum jam_pulang 07:00) target jadwal berikutnya adalah hari ini!
        if ($user && $shift && !$isMultiSession && $effectiveDate !== $nowLocal->format('Y-m-d')) {
            $yesterdayDone = AbsensiHarian::where('user_id', $user->id)
                ->whereDate('tanggal', $effectiveDate)
                ->whereNotNull('id_attendance_in')
                ->where('status', false)
                ->exists();

            if ($yesterdayDone) {
                $effectiveDate = $nowLocal->format('Y-m-d');
            }
        }

        $isCrossDayTail = ($effectiveDate !== $nowLocal->format('Y-m-d'));
        $effectiveFormatted = Carbon::parse($effectiveDate, $timezone)->locale('id')->translatedFormat('d M Y');

        if (!$shift || !$shift->jam_masuk || !$shift->jam_pulang) {
            return [
                'is_open'                  => true,
                'opens_at'                 => null,
                'opens_at_formatted'       => null,
                'effective_date'           => $effectiveDate,
                'effective_date_formatted' => $effectiveFormatted,
                'is_cross_day_tail'        => $isCrossDayTail,
                'message'                  => null,
            ];
        }

        $bounds = $this->calculateShiftBounds($nowLocal, $shift, $timezone, $effectiveDate);
        $opensAt = $bounds['shift_start']->copy()->subHours(self::EARLY_CHECKIN_WINDOW_HOURS);
        $opensAtFmt = $opensAt->format('H:i');

        // Mode multi-sesi mengizinkan mulai sesi lapangan lebih awal di hari kerja aktif
        if ($isMultiSession) {
            return [
                'is_open'                  => true,
                'opens_at'                 => $opensAt,
                'opens_at_formatted'       => $opensAtFmt,
                'effective_date'           => $effectiveDate,
                'effective_date_formatted' => $effectiveFormatted,
                'is_cross_day_tail'        => $isCrossDayTail,
                'message'                  => null,
            ];
        }

        $isOpen = $nowLocal->greaterThanOrEqualTo($opensAt);

        return [
            'is_open'                  => $isOpen,
            'opens_at'                 => $opensAt,
            'opens_at_formatted'       => $opensAtFmt,
            'effective_date'           => $effectiveDate,
            'effective_date_formatted' => $effectiveFormatted,
            'is_cross_day_tail'        => $isCrossDayTail,
            'message'                  => $isOpen
                ? null
                : "Absen masuk untuk shift {$shift->nama_shift} baru dibuka pukul {$opensAtFmt} (3 jam sebelum jadwal masuk).",
        ];
    }

    /**
     * Hitung rentang shift (jam mulai & jam pulang) mengacu pada tanggal kerja efektif ($effectiveShiftDate).
     * Jika jam_pulang < jam_masuk (shift malam lintas tengah malam), shift_end maju ke hari berikutnya.
     *
     * @return array{shift_start: Carbon, shift_end: Carbon, shift_date: string}
     */
    public function calculateShiftBounds(Carbon $checkInTime, Shift $shift, string $timezone, ?string $effectiveShiftDate = null): array
    {
        $checkInLocal = $checkInTime->copy()->timezone($timezone);

        if ($effectiveShiftDate !== null) {
            $shiftDate = $effectiveShiftDate;
        } elseif ($this->isWithinOvernightShiftTail($checkInLocal, $shift, $timezone)) {
            $shiftDate = $checkInLocal->copy()->subDay()->format('Y-m-d');
        } else {
            $shiftDate = $checkInLocal->format('Y-m-d');
        }

        $shiftStart = Carbon::parse($shiftDate . ' ' . $shift->jam_masuk, $timezone);
        $shiftEnd = Carbon::parse($shiftDate . ' ' . $shift->jam_pulang, $timezone);

        if ($shiftEnd->lessThan($shiftStart)) {
            $shiftEnd->addDay();
        }

        return [
            'shift_start' => $shiftStart,
            'shift_end'   => $shiftEnd,
            'shift_date'  => $shiftDate,
        ];
    }

    /**
     * Hitung batas waktu Overnight Reset untuk sesi aktif:
     * - Jika memiliki shift: dinamis min(shift_end + 11 jam, next_shift_start - 2 jam),
     *   sehingga shift 14 jam (17:00–07:00 / 15:00–05:00) otomatis ter-reset 2 jam sebelum shift berikutnya,
     *   sementara shift reguler 8 jam tetap 11 jam setelah jam pulang.
     * - Jika tanpa shift (shift === null): 16 jam sejak time_attendance sesi AbsenMasuk aktif terakhir.
     */
    public function calculateOvernightDeadline(
        Carbon $checkInTime,
        ?Shift $shift,
        bool $isMultiSession,
        string $timezone,
        ?string $effectiveShiftDate = null
    ): Carbon {
        $checkInLocal = $checkInTime->copy()->timezone($timezone);

        if (!$shift || !$shift->jam_masuk || !$shift->jam_pulang) {
            return $checkInLocal->copy()->addHours(self::OVERNIGHT_RESET_LAPANGAN_HOURS);
        }

        $bounds = $this->calculateShiftBounds($checkInLocal, $shift, $timezone, $effectiveShiftDate);
        $standardDeadline = $bounds['shift_end']->copy()->addHours(self::OVERNIGHT_RESET_SHIFT_HOURS);
        $nextShiftStart = $bounds['shift_start']->copy()->addDay();
        $dynamicCap = $nextShiftStart->copy()->subHours(self::NEXT_SHIFT_RESET_BUFFER_HOURS);

        if ($dynamicCap->lessThanOrEqualTo($bounds['shift_end'])) {
            return $standardDeadline;
        }

        return $standardDeadline->lessThan($dynamicCap) ? $standardDeadline : $dynamicCap;
    }

    public function isSessionExpired(
        Carbon $checkInTime,
        Carbon $now,
        ?Shift $shift,
        bool $isMultiSession,
        string $timezone,
        ?string $effectiveShiftDate = null
    ): bool {
        $deadline = $this->calculateOvernightDeadline($checkInTime, $shift, $isMultiSession, $timezone, $effectiveShiftDate);

        return $now->copy()->timezone($timezone)->greaterThan($deadline);
    }

    /**
     * Hitung status & menit keterlambatan saat Check-In (mengacu pada effectiveShiftDate).
     *
     * @return array{is_terlambat: bool, menit_terlambat: int}
     */
    public function calculateLateness(
        Carbon $checkInTime,
        ?Shift $shift,
        bool $ignoreShift = false,
        string $timezone = 'Asia/Jakarta',
        ?string $effectiveShiftDate = null
    ): array {
        if ($ignoreShift || !$shift || !$shift->jam_masuk) {
            return ['is_terlambat' => false, 'menit_terlambat' => 0];
        }

        $checkInLocal = $checkInTime->copy()->timezone($timezone);
        $bounds = $this->calculateShiftBounds($checkInLocal, $shift, $timezone, $effectiveShiftDate);
        $shiftStart = $bounds['shift_start'];
        $batasMasuk = $shiftStart->copy()->addMinutes((int) ($shift->toleransi_menit ?? 0));

        if ($checkInLocal->greaterThan($batasMasuk)) {
            return [
                'is_terlambat'    => true,
                'menit_terlambat' => (int) abs($checkInLocal->diffInMinutes($shiftStart)),
            ];
        }

        return ['is_terlambat' => false, 'menit_terlambat' => 0];
    }

    /**
     * Hitung status & menit pulang cepat saat Check-Out (mengacu pada effectiveShiftDate).
     *
     * @return array{is_pulang_cepat: bool, menit_pulang_cepat: int}
     */
    public function calculateEarlyReturn(
        Carbon $checkInTime,
        Carbon $checkOutTime,
        ?Shift $shift,
        bool $ignoreShift = false,
        string $timezone = 'Asia/Jakarta',
        ?string $effectiveShiftDate = null
    ): array {
        if ($ignoreShift || !$shift || !$shift->jam_masuk || !$shift->jam_pulang) {
            return ['is_pulang_cepat' => false, 'menit_pulang_cepat' => 0];
        }

        $bounds = $this->calculateShiftBounds($checkInTime, $shift, $timezone, $effectiveShiftDate);
        $checkOutLocal = $checkOutTime->copy()->timezone($timezone);

        if ($checkOutLocal->lessThan($bounds['shift_end'])) {
            return [
                'is_pulang_cepat'    => true,
                'menit_pulang_cepat' => (int) abs($checkOutLocal->diffInMinutes($bounds['shift_end'])),
            ];
        }

        return ['is_pulang_cepat' => false, 'menit_pulang_cepat' => 0];
    }

    /**
     * Hitung durasi kerja bersih (dalam detik) untuk satu sesi Check-In -> Check-Out,
     * dikurangi irisan jam istirahat shift (mengacu pada effectiveShiftDate).
     */
    public function calculateSessionNetSeconds(
        Carbon $checkInTime,
        Carbon $checkOutTime,
        ?Shift $shift,
        string $timezone,
        ?string $effectiveShiftDate = null
    ): int {
        $inLocal = $checkInTime->copy()->timezone($timezone);
        $outLocal = $checkOutTime->copy()->timezone($timezone);

        $totalSeconds = (int) $inLocal->diffInSeconds($outLocal, false);
        if ($totalSeconds <= 0) {
            return 0;
        }

        if ($shift && $shift->jam_istirahat_mulai && $shift->jam_istirahat_selesai && $shift->jam_masuk) {
            $bounds = $this->calculateShiftBounds($inLocal, $shift, $timezone, $effectiveShiftDate);
            $shiftDate = $bounds['shift_date'];
            $shiftStart = $bounds['shift_start'];
            $breakStart = Carbon::parse($shiftDate . ' ' . $shift->jam_istirahat_mulai, $timezone);
            $breakEnd = Carbon::parse($shiftDate . ' ' . $shift->jam_istirahat_selesai, $timezone);

            if ($breakEnd->lessThan($breakStart)) {
                $breakEnd->addDay();
            }
            if ($breakStart->lessThan($shiftStart)) {
                $breakStart->addDay();
                $breakEnd->addDay();
            }

            $overlapStart = $inLocal->greaterThan($breakStart) ? $inLocal : $breakStart;
            $overlapEnd = $outLocal->lessThan($breakEnd) ? $outLocal : $breakEnd;

            if ($overlapEnd->greaterThan($overlapStart)) {
                $totalSeconds -= (int) $overlapStart->diffInSeconds($overlapEnd);
            }
        }

        return max(0, $totalSeconds);
    }

    public function parseTimeToSeconds(?string $timeStr): int
    {
        if (!$timeStr || !str_contains($timeStr, ':')) {
            return 0;
        }

        $parts = explode(':', trim($timeStr));
        $h = (int) ($parts[0] ?? 0);
        $m = (int) ($parts[1] ?? 0);
        $s = (int) ($parts[2] ?? 0);

        return max(0, ($h * 3600) + ($m * 60) + $s);
    }

    public function formatSecondsToTime(int $seconds): string
    {
        $seconds = max(0, $seconds);
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $secs = $seconds % 60;

        return sprintf('%02d:%02d:%02d', $hours, $minutes, $secs);
    }

    public function accumulateWorkTime(?string $existingWorkTime, int $addedSeconds): string
    {
        $baseSeconds = $this->parseTimeToSeconds($existingWorkTime);

        return $this->formatSecondsToTime($baseSeconds + max(0, $addedSeconds));
    }

    /**
     * Cari sesi aktif milik user; jika sesi terbuka sudah melewati batas Overnight Reset,
     * tutup otomatis (auto-close) di dalam transaksi database.
     *
     * @return array{
     *     active_in: ?AbsenMasuk,
     *     daily: ?AbsensiHarian,
     *     auto_closed: bool,
     *     auto_closed_date: ?string
     * }
     */
    public function resolveActiveSession(User $user, Carbon $now, string $timezone): array
    {
        $lastMasuk = AbsenMasuk::where('user_id', $user->id)
            ->latest('time_attendance')
            ->latest('id')
            ->first();

        if (!$lastMasuk || !$lastMasuk->time_attendance) {
            return [
                'active_in'        => null,
                'daily'            => null,
                'auto_closed'      => false,
                'auto_closed_date' => null,
            ];
        }

        $lastKeluar = AbsenKeluar::where('user_id', $user->id)
            ->latest('time_attendance')
            ->latest('id')
            ->first();

        $checkInTime = Carbon::parse($lastMasuk->time_attendance)->timezone($timezone);

        if ($lastKeluar && $lastKeluar->time_attendance) {
            $checkOutTime = Carbon::parse($lastKeluar->time_attendance)->timezone($timezone);
            if ($checkOutTime->greaterThan($checkInTime)) {
                return [
                    'active_in'        => null,
                    'daily'            => null,
                    'auto_closed'      => false,
                    'auto_closed_date' => null,
                ];
            }

            if ($checkOutTime->equalTo($checkInTime)) {
                // Kasus multi-sesi auto-close pada detik yang sama dengan Check-In baru:
                // sesi tetap dianggap aktif bila jumlah AbsenMasuk > jumlah AbsenKeluar.
                $hasUnmatchedIn = false;
                if ($lastMasuk->daily_attendance_id) {
                    $inCount = AbsenMasuk::where('daily_attendance_id', $lastMasuk->daily_attendance_id)->count();
                    $outCount = AbsenKeluar::where('daily_attendance_id', $lastMasuk->daily_attendance_id)->count();
                    $hasUnmatchedIn = ($inCount > $outCount);
                } elseif ($lastKeluar->is_auto_closed) {
                    $inCount = AbsenMasuk::where('user_id', $user->id)->count();
                    $outCount = AbsenKeluar::where('user_id', $user->id)->count();
                    $hasUnmatchedIn = ($inCount > $outCount);
                }

                if (!$hasUnmatchedIn) {
                    return [
                        'active_in'        => null,
                        'daily'            => null,
                        'auto_closed'      => false,
                        'auto_closed_date' => null,
                    ];
                }
            }
        }

        $shift = $user->employe?->shift;
        $daily = ($lastMasuk->daily_attendance_id ? AbsensiHarian::find($lastMasuk->daily_attendance_id) : null)
            ?? AbsensiHarian::where('id_attendance_in', $lastMasuk->id)->first();

        $shiftDate = $daily?->tanggal
            ? Carbon::parse($daily->tanggal)->format('Y-m-d')
            : ($shift && $this->isWithinOvernightShiftTail($checkInTime, $shift, $timezone)
                ? $checkInTime->copy()->subDay()->format('Y-m-d')
                : $checkInTime->format('Y-m-d'));

        if (!$daily) {
            $daily = AbsensiHarian::where('user_id', $user->id)
                ->whereDate('tanggal', $shiftDate)
                ->first();
        }

        // Jika daily_attendance sudah pernah ditutup (status = false), sesi tidak lagi aktif
        if ($daily && !$daily->status) {
            return [
                'active_in'        => null,
                'daily'            => $daily,
                'auto_closed'      => false,
                'auto_closed_date' => null,
            ];
        }

        $isMultiSession = $this->isMultiSessionAllowed($user->employe);
        $deadline = $this->calculateOvernightDeadline($checkInTime, $shift, $isMultiSession, $timezone, $shiftDate);

        if ($now->copy()->timezone($timezone)->greaterThan($deadline)) {
            $this->autoCloseSession($lastMasuk, $daily, $deadline, $timezone);

            return [
                'active_in'        => null,
                'daily'            => $daily?->fresh(),
                'auto_closed'      => true,
                'auto_closed_date' => $shiftDate,
            ];
        }

        return [
            'active_in'        => $lastMasuk,
            'daily'            => $daily,
            'auto_closed'      => false,
            'auto_closed_date' => null,
        ];
    }

    /**
     * Tutup otomatis sesi terbuka yang sudah melewati batas Overnight Reset.
     * Menyisipkan record AbsenKeluar dengan is_auto_closed = true, time_attendance = $deadline
     * (bukan $now), desc = 'Auto-Close (Melewati Batas Waktu Pulang)', dan durasi 00:00:00.
     */
    public function autoCloseSession(
        AbsenMasuk $absenMasuk,
        ?AbsensiHarian $absensiHarian = null,
        ?Carbon $deadline = null,
        string $timezone = 'Asia/Jakarta'
    ): void {
        DB::transaction(function () use ($absenMasuk, $absensiHarian, $deadline, $timezone) {
            $daily = $absensiHarian
                ?? ($absenMasuk->daily_attendance_id ? AbsensiHarian::find($absenMasuk->daily_attendance_id) : null)
                ?? AbsensiHarian::where('id_attendance_in', $absenMasuk->id)->first();

            $checkInCarbon = Carbon::parse($absenMasuk->time_attendance)->timezone($timezone);
            $closeTime = $deadline
                ? $deadline->copy()->timezone($timezone)
                : $checkInCarbon->copy();

            if ($closeTime->lessThan($checkInCarbon)) {
                $closeTime = $checkInCarbon->copy();
            }

            $hasMatchingOut = AbsenKeluar::where('user_id', $absenMasuk->user_id)
                ->where(function ($q) use ($daily, $absenMasuk) {
                    if ($daily) {
                        $q->where('daily_attendance_id', $daily->id);
                    } else {
                        $q->where('time_attendance', '>=', $absenMasuk->time_attendance);
                    }
                })
                ->where('time_attendance', '>=', $absenMasuk->time_attendance)
                ->exists();

            $autoOut = null;
            if (!$hasMatchingOut) {
                $autoOut = AbsenKeluar::create([
                    'user_id'             => $absenMasuk->user_id,
                    'daily_attendance_id' => $daily?->id ?? $absenMasuk->daily_attendance_id,
                    'branch_id'           => $absenMasuk->branch_id,
                    'latitude'            => null,
                    'longitude'           => null,
                    'location_name'       => null,
                    'foto'                => null,
                    'desc'                => 'Auto-Close (Melewati Batas Waktu Pulang)',
                    'time_attendance'     => $closeTime,
                    'source'              => $absenMasuk->source ?? self::SOURCE_WEB_GPS,
                    'is_out_of_radius'    => false,
                    'approval_status'     => self::APPROVAL_APPROVED,
                    'is_auto_closed'      => true,
                ]);
            }

            if (!$daily) {
                return;
            }

            $updateData = ['status' => false];

            if ($autoOut) {
                $updateData['id_attendance_out'] = $autoOut->id;
            }

            $hasPriorWorkTime = !empty($daily->work_time) && trim((string) $daily->work_time) !== '00:00:00';
            if (!$hasPriorWorkTime) {
                $updateData['work_time'] = '00:00:00';
                $updateData['desc'] = 'Auto-Close (Melewati Batas Waktu Pulang)';
            }

            $daily->update($updateData);
            Log::info("Auto close (overnight reset) untuk user ID: {$absenMasuk->user_id} pada tanggal {$daily->tanggal}");
        });
    }

    /**
     * Catat Check-In + sinkronisasi 1 baris per (user_id, tanggal_shift) di daily_attendance
     * dalam satu DB::transaction().
     *
     * @param  array{
     *     latitude?: float|string|null,
     *     longitude?: float|string|null,
     *     location_name?: ?string,
     *     foto?: ?string,
     *     desc?: ?string,
     *     source?: string,
     *     is_out_of_radius?: bool,
     *     approval_status?: string
     * } $payload
     * @return array{absen_masuk: AbsenMasuk, absensi_harian: AbsensiHarian}
     */
    public function recordCheckIn(User $user, array $payload, Carbon $now, string $timezone): array
    {
        return DB::transaction(function () use ($user, $payload, $now, $timezone) {
            $isMultiSession = $this->isMultiSessionAllowed($user->employe);
            $shift = $user->employe?->shift;
            $cabangId = $this->resolveValidBranchId($user);

            $checkInLocal = $now->copy()->timezone($timezone);
            $source = $payload['source'] ?? self::SOURCE_WEB_GPS;

            $session = $this->resolveActiveSession($user, $now, $timezone);
            // Hitung effectiveShiftDate sebelum auto-close sesi aktif agar sesi aktif kemarin terdeteksi akurat
            $shiftDate = $this->resolveEffectiveShiftDate($checkInLocal, $shift, $user, $timezone);
            $autoClosedPrevious = null;

            if ($session['active_in'] !== null) {
                if (!$isMultiSession) {
                    throw new \DomainException('Anda masih memiliki sesi absen masuk yang aktif. Silakan absen keluar terlebih dahulu.');
                }

                // Mode Multi-Sesi: otomatis tutup sesi gantung sebelumnya (lupa absen pulang) dengan durasi 0 detik
                /** @var AbsenMasuk $prevIn */
                $prevIn = $session['active_in'];
                $prevDaily = $session['daily'];
                if (!$prevDaily && $prevIn->daily_attendance_id) {
                    $prevDaily = AbsensiHarian::lockForUpdate()->find($prevIn->daily_attendance_id);
                }
                if (!$prevDaily) {
                    $prevDate = Carbon::parse($prevIn->time_attendance)->timezone($timezone)->format('Y-m-d');
                    $prevDaily = AbsensiHarian::where('user_id', $user->id)
                        ->whereDate('tanggal', $prevDate)
                        ->lockForUpdate()
                        ->first();
                }

                $autoClosedPrevious = AbsenKeluar::create([
                    'user_id'             => $user->id,
                    'daily_attendance_id' => $prevDaily?->id ?? $prevIn->daily_attendance_id,
                    'branch_id'           => $prevIn->branch_id ?? $cabangId,
                    'latitude'            => null,
                    'longitude'           => null,
                    'location_name'       => null,
                    'foto'                => null,
                    'desc'                => 'Auto-Close (Lupa Absen Pulang)',
                    'time_attendance'     => $checkInLocal,
                    'source'              => $source,
                    'is_out_of_radius'    => false,
                    'approval_status'     => self::APPROVAL_APPROVED,
                    'is_auto_closed'      => true,
                ]);

                if ($prevDaily) {
                    // Sesi auto-close dihitung 0 detik (tidak menambah work_time)
                    $prevDailyUpdate = [
                        'id_attendance_out' => $autoClosedPrevious->id,
                    ];

                    $prevDailyDateStr = Carbon::parse($prevDaily->tanggal)->format('Y-m-d');
                    if ($prevDailyDateStr !== $shiftDate) {
                        $prevDailyUpdate['status'] = false;
                    }

                    $prevDaily->update($prevDailyUpdate);
                }
            }

            if (!$isMultiSession && $source !== self::SOURCE_FINGERSPOT) {
                $alreadyCheckedIn = AbsensiHarian::where('user_id', $user->id)
                    ->whereDate('tanggal', $shiftDate)
                    ->whereNotNull('id_attendance_in')
                    ->exists();

                if ($alreadyCheckedIn) {
                    throw new \DomainException('Anda sudah melakukan absen masuk hari ini.');
                }
            }

            $lateness = $this->calculateLateness($checkInLocal, $shift, false, $timezone, $shiftDate);
            $isOutOfRadius = (bool) ($payload['is_out_of_radius'] ?? false);
            $approvalStatus = $payload['approval_status'] ?? self::APPROVAL_APPROVED;

            $daily = AbsensiHarian::where('user_id', $user->id)
                ->whereDate('tanggal', $shiftDate)
                ->lockForUpdate()
                ->first();

            $absenMasuk = AbsenMasuk::create([
                'user_id'             => $user->id,
                'daily_attendance_id' => $daily?->id,
                'branch_id'           => $cabangId,
                'latitude'            => $payload['latitude'] ?? null,
                'longitude'           => $payload['longitude'] ?? null,
                'location_name'       => $payload['location_name'] ?? null,
                'foto'                => $payload['foto'] ?? null,
                'desc'                => $payload['desc'] ?? null,
                'time_attendance'     => $checkInLocal,
                'source'              => $source,
                'is_out_of_radius'    => $isOutOfRadius,
                'approval_status'     => $approvalStatus,
            ]);

            if (!$daily) {
                $daily = AbsensiHarian::create([
                    'user_id'          => $user->id,
                    'tanggal'          => $shiftDate,
                    'id_attendance_in' => $absenMasuk->id,
                    'branch_id'        => $cabangId,
                    'status'           => true,
                    'desc'             => $payload['desc'] ?? null,
                    'is_terlambat'     => $shift ? $lateness['is_terlambat'] : false,
                    'menit_terlambat'  => $shift ? $lateness['menit_terlambat'] : 0,
                    'is_out_of_radius' => $isOutOfRadius,
                    'approval_status'  => $approvalStatus,
                ]);

                $absenMasuk->update(['daily_attendance_id' => $daily->id]);
            } else {
                // Multi-sesi pada tanggal yang sama: pertahankan id_attendance_in pertama & work_time sebelumnya
                $updateDaily = [
                    'status' => true,
                ];

                if (is_null($daily->id_attendance_in)) {
                    $updateDaily['id_attendance_in'] = $absenMasuk->id;
                }
                if (!$shift) {
                    $updateDaily['is_terlambat'] = false;
                    $updateDaily['menit_terlambat'] = 0;
                    $updateDaily['is_pulang_cepat'] = false;
                    $updateDaily['menit_pulang_cepat'] = 0;
                }
                if (!empty($payload['desc'])) {
                    $updateDaily['desc'] = $payload['desc'];
                }
                if ($isOutOfRadius) {
                    $updateDaily['is_out_of_radius'] = true;
                }
                if ($approvalStatus === self::APPROVAL_PENDING) {
                    $updateDaily['approval_status']  = self::APPROVAL_PENDING;
                    $updateDaily['approved_by']      = null;
                    $updateDaily['approved_at']      = null;
                    $updateDaily['rejection_reason'] = null;
                }

                $daily->update($updateDaily);
            }

            return [
                'absen_masuk'          => $absenMasuk->fresh(),
                'absensi_harian'       => $daily->fresh(),
                'auto_closed_previous' => $autoClosedPrevious,
            ];
        });
    }

    /**
     * Catat Check-Out untuk sesi aktif (mendukung shift malam lintas tanggal & akumulasi durasi multi-sesi)
     * dalam satu DB::transaction().
     *
     * @param  array{
     *     latitude?: float|string|null,
     *     longitude?: float|string|null,
     *     location_name?: ?string,
     *     foto?: ?string,
     *     desc?: ?string,
     *     source?: string,
     *     is_out_of_radius?: bool,
     *     approval_status?: string
     * } $payload
     * @return array{absen_keluar: AbsenKeluar, absensi_harian: ?AbsensiHarian, durasi_kerja: string}
     */
    public function recordCheckOut(User $user, array $payload, Carbon $now, string $timezone): array
    {
        return DB::transaction(function () use ($user, $payload, $now, $timezone) {
            $session = $this->resolveActiveSession($user, $now, $timezone);

            if ($session['auto_closed']) {
                throw new \DomainException('Sesi absen masuk sebelumnya telah melewati batas waktu dan ditutup otomatis oleh sistem.');
            }

            /** @var AbsenMasuk|null $activeIn */
            $activeIn = $session['active_in'];
            if (!$activeIn) {
                throw new \DomainException('Anda belum memiliki sesi absen masuk yang aktif.');
            }

            $shift = $user->employe?->shift;
            $cabangId = $this->resolveValidBranchId($user);

            $checkInLocal = Carbon::parse($activeIn->time_attendance)->timezone($timezone);
            $checkOutLocal = $now->copy()->timezone($timezone);

            $daily = ($activeIn->daily_attendance_id
                ? AbsensiHarian::where('id', $activeIn->daily_attendance_id)->lockForUpdate()->first()
                : null)
                ?? AbsensiHarian::where('id_attendance_in', $activeIn->id)->lockForUpdate()->first();

            $shiftDate = $daily?->tanggal
                ? Carbon::parse($daily->tanggal)->format('Y-m-d')
                : ($shift && $this->isWithinOvernightShiftTail($checkInLocal, $shift, $timezone)
                    ? $checkInLocal->copy()->subDay()->format('Y-m-d')
                    : $checkInLocal->format('Y-m-d'));

            if (!$daily) {
                $daily = AbsensiHarian::where('user_id', $user->id)
                    ->whereDate('tanggal', $shiftDate)
                    ->lockForUpdate()
                    ->first();
            }

            $earlyReturn = $this->calculateEarlyReturn($checkInLocal, $checkOutLocal, $shift, false, $timezone, $shiftDate);
            $isOutOfRadius = (bool) ($payload['is_out_of_radius'] ?? false);
            $approvalStatus = $payload['approval_status'] ?? self::APPROVAL_APPROVED;

            if ($daily && is_null($activeIn->daily_attendance_id)) {
                $activeIn->update(['daily_attendance_id' => $daily->id]);
            }

            $absenKeluar = AbsenKeluar::create([
                'user_id'             => $user->id,
                'daily_attendance_id' => $daily?->id,
                'branch_id'           => $cabangId,
                'latitude'            => $payload['latitude'] ?? null,
                'longitude'           => $payload['longitude'] ?? null,
                'location_name'       => $payload['location_name'] ?? null,
                'foto'                => $payload['foto'] ?? null,
                'desc'                => $payload['desc'] ?? null,
                'time_attendance'     => $checkOutLocal,
                'source'              => $payload['source'] ?? self::SOURCE_WEB_GPS,
                'is_out_of_radius'    => $isOutOfRadius,
                'approval_status'     => $approvalStatus,
                'is_auto_closed'      => false,
            ]);

            $sessionSeconds = $this->calculateSessionNetSeconds($checkInLocal, $checkOutLocal, $shift, $timezone, $shiftDate);
            $durasiFormat = $this->formatSecondsToTime($sessionSeconds);

            if ($daily) {
                $durasiFormat = $this->accumulateWorkTime($daily->work_time, $sessionSeconds);

                $daily->id_attendance_out = $absenKeluar->id;
                $daily->desc = $payload['desc'] ?? $daily->desc;
                $daily->status = false;
                if (!$shift) {
                    $daily->is_terlambat = false;
                    $daily->menit_terlambat = 0;
                    $daily->is_pulang_cepat = false;
                    $daily->menit_pulang_cepat = 0;
                } else {
                    $daily->is_pulang_cepat = $earlyReturn['is_pulang_cepat'];
                    $daily->menit_pulang_cepat = $earlyReturn['menit_pulang_cepat'];
                }
                $daily->work_time = $durasiFormat;

                if ($isOutOfRadius) {
                    $daily->is_out_of_radius = true;
                }
                if ($approvalStatus === self::APPROVAL_PENDING) {
                    $daily->approval_status  = self::APPROVAL_PENDING;
                    $daily->approved_by      = null;
                    $daily->approved_at      = null;
                    $daily->rejection_reason = null;
                }

                $daily->save();
            }

            return [
                'absen_keluar'   => $absenKeluar,
                'absensi_harian' => $daily?->fresh(),
                'durasi_kerja'   => $durasiFormat,
            ];
        });
    }

    /**
     * Setujui pengajuan absensi di luar radius GPS (sinkron ke daily_attendance & seluruh sesi attendance_in/out terkait).
     */
    public function approveOutOfRadius(AbsensiHarian $daily, User $approver): AbsensiHarian
    {
        return DB::transaction(function () use ($daily, $approver) {
            $daily->update([
                'approval_status'  => self::APPROVAL_APPROVED,
                'approved_by'      => $approver->id,
                'approved_at'      => now(),
                'rejection_reason' => null,
            ]);

            AbsenMasuk::where(function ($q) use ($daily) {
                $q->where('daily_attendance_id', $daily->id);
                if ($daily->id_attendance_in) {
                    $q->orWhere('id', $daily->id_attendance_in);
                }
            })->where(function ($q) {
                $q->where('approval_status', self::APPROVAL_PENDING)
                    ->orWhere('is_out_of_radius', true);
            })->update(['approval_status' => self::APPROVAL_APPROVED]);

            AbsenKeluar::where(function ($q) use ($daily) {
                $q->where('daily_attendance_id', $daily->id);
                if ($daily->id_attendance_out) {
                    $q->orWhere('id', $daily->id_attendance_out);
                }
            })->where(function ($q) {
                $q->where('approval_status', self::APPROVAL_PENDING)
                    ->orWhere('is_out_of_radius', true);
            })->update(['approval_status' => self::APPROVAL_APPROVED]);

            return $daily->fresh();
        });
    }

    /**
     * Tolak pengajuan absensi di luar radius GPS dengan alasan penolakan (sinkron ke seluruh sesi terkait).
     */
    public function rejectOutOfRadius(AbsensiHarian $daily, User $approver, string $reason): AbsensiHarian
    {
        return DB::transaction(function () use ($daily, $approver, $reason) {
            $daily->update([
                'approval_status'  => self::APPROVAL_REJECTED,
                'approved_by'      => $approver->id,
                'approved_at'      => now(),
                'rejection_reason' => trim($reason),
            ]);

            AbsenMasuk::where(function ($q) use ($daily) {
                $q->where('daily_attendance_id', $daily->id);
                if ($daily->id_attendance_in) {
                    $q->orWhere('id', $daily->id_attendance_in);
                }
            })->where(function ($q) {
                $q->where('approval_status', self::APPROVAL_PENDING)
                    ->orWhere('is_out_of_radius', true);
            })->update(['approval_status' => self::APPROVAL_REJECTED]);

            AbsenKeluar::where(function ($q) use ($daily) {
                $q->where('daily_attendance_id', $daily->id);
                if ($daily->id_attendance_out) {
                    $q->orWhere('id', $daily->id_attendance_out);
                }
            })->where(function ($q) {
                $q->where('approval_status', self::APPROVAL_PENDING)
                    ->orWhere('is_out_of_radius', true);
            })->update(['approval_status' => self::APPROVAL_REJECTED]);

            return $daily->fresh();
        });
    }

    /**
     * Susun daftar rincian seluruh sesi (Masuk & Pulang) untuk satu record daily_attendance.
     * Memasangkan absenMasuks & absenKeluars secara kronologis, termasuk sesi aktif & sesi Auto-Close.
     *
     * @return array<int, array<string, mixed>>
     */
    public function buildSessionsForDaily(
        AbsensiHarian $daily,
        string $timezone,
        ?Shift $shift = null,
        ?object $cabang = null,
        ?LocationService $locationService = null
    ): array {
        $ins = $daily->relationLoaded('absenMasuks')
            ? $daily->absenMasuks
            : $daily->absenMasuks()->get();

        if ($ins->isEmpty() && $daily->absenMasuk) {
            $ins = collect([$daily->absenMasuk]);
        }

        $outs = $daily->relationLoaded('absenKeluars')
            ? $daily->absenKeluars
            : $daily->absenKeluars()->get();

        if ($outs->isEmpty() && $daily->absenKeluar) {
            $outs = collect([$daily->absenKeluar]);
        }

        $ins = $ins->sortBy(fn ($m) => [
            $m->time_attendance ? Carbon::parse($m->time_attendance)->timestamp : 0,
            (int) $m->id,
        ])->values();

        $outs = $outs->sortBy(fn ($k) => [
            $k->time_attendance ? Carbon::parse($k->time_attendance)->timestamp : 0,
            (int) $k->id,
        ])->values();

        $usedOutIndexes = [];
        $sessions = [];
        $inTotal = $ins->count();

        foreach ($ins as $idx => $in) {
            $inCarbon = $in->time_attendance ? Carbon::parse($in->time_attendance)->timezone($timezone) : null;
            $nextIn = $idx + 1 < $inTotal ? $ins[$idx + 1] : null;
            $nextInCarbon = ($nextIn && $nextIn->time_attendance)
                ? Carbon::parse($nextIn->time_attendance)->timezone($timezone)
                : null;

            $matchedOut = null;
            foreach ($outs as $oIdx => $out) {
                if (isset($usedOutIndexes[$oIdx])) {
                    continue;
                }
                if (!$out->time_attendance || !$inCarbon) {
                    continue;
                }

                $outCarbon = Carbon::parse($out->time_attendance)->timezone($timezone);
                if ($outCarbon->lessThan($inCarbon)) {
                    continue;
                }
                if ($nextInCarbon && $outCarbon->greaterThan($nextInCarbon)) {
                    continue;
                }

                $matchedOut = $out;
                $usedOutIndexes[$oIdx] = true;
                break;
            }

            // Fallback untuk data lama 1-sesi jika timestamp tidak berurutan sempurna
            if (!$matchedOut && $inTotal === 1 && $outs->count() === 1 && !isset($usedOutIndexes[0])) {
                $matchedOut = $outs[0];
                $usedOutIndexes[0] = true;
            }

            $outCarbon = ($matchedOut && $matchedOut->time_attendance)
                ? Carbon::parse($matchedOut->time_attendance)->timezone($timezone)
                : null;

            $isAutoClosed = $matchedOut !== null && (
                (bool) ($matchedOut->is_auto_closed ?? false)
                || str_contains((string) ($matchedOut->foto ?? ''), 'auto_closed')
                || ($matchedOut->desc === 'Belum absen pulang')
                || str_contains((string) ($matchedOut->desc ?? ''), 'Auto-Close')
            );

            $isActive = ($matchedOut === null) && (bool) $daily->status && ($idx === $inTotal - 1);

            $durationSeconds = null;
            $durationFormatted = $isActive ? 'Sedang Bekerja' : '-';
            if ($isAutoClosed) {
                $durationSeconds = 0;
                $durationFormatted = '00:00:00';
            } elseif ($inCarbon && $outCarbon) {
                $durationSeconds = $this->calculateSessionNetSeconds($inCarbon, $outCarbon, $shift, $timezone);
                $durationFormatted = $this->formatSecondsToTime($durationSeconds);
            }

            $inDist = null;
            $outDist = null;
            if ($locationService && $cabang && $cabang->latitude !== null && $cabang->longitude !== null) {
                if ($in->latitude !== null && $in->longitude !== null) {
                    $inDist = (int) round($locationService->calculateDistance(
                        (float) $in->latitude,
                        (float) $in->longitude,
                        (float) $cabang->latitude,
                        (float) $cabang->longitude
                    ));
                }
                if ($matchedOut && !$isAutoClosed && $matchedOut->latitude !== null && $matchedOut->longitude !== null) {
                    $outDist = (int) round($locationService->calculateDistance(
                        (float) $matchedOut->latitude,
                        (float) $matchedOut->longitude,
                        (float) $cabang->latitude,
                        (float) $cabang->longitude
                    ));
                }
            }

            $inOor = (bool) ($in->is_out_of_radius ?? false);
            $outOor = $matchedOut ? (bool) ($matchedOut->is_out_of_radius ?? false) : false;
            $sessionOor = $inOor || $outOor;

            $inApproval = $in->approval_status ?? self::APPROVAL_APPROVED;
            $outApproval = $matchedOut ? ($matchedOut->approval_status ?? self::APPROVAL_APPROVED) : null;
            if ($inApproval === self::APPROVAL_PENDING || $outApproval === self::APPROVAL_PENDING) {
                $sessionApproval = self::APPROVAL_PENDING;
            } elseif ($inApproval === self::APPROVAL_REJECTED || $outApproval === self::APPROVAL_REJECTED) {
                $sessionApproval = self::APPROVAL_REJECTED;
            } else {
                $sessionApproval = self::APPROVAL_APPROVED;
            }

            $dailyDateStr = $daily->tanggal ? Carbon::parse($daily->tanggal)->format('Y-m-d') : null;
            $inDateStr = $inCarbon ? $inCarbon->format('Y-m-d') : null;
            $outDateStr = $outCarbon ? $outCarbon->format('Y-m-d') : null;
            $isCrossDay = !$isAutoClosed && $outCarbon !== null && $dailyDateStr !== null && $outDateStr !== $dailyDateStr;
            $outDateLabel = $isCrossDay ? $outCarbon->copy()->locale('id')->translatedFormat('d M') : null;

            $jamKeluarBase = $isAutoClosed
                ? 'Auto-Close'
                : ($outCarbon ? $outCarbon->format('H:i:s') : ($isActive ? 'Sedang Bekerja' : '-'));
            $jamKeluarShortBase = $isAutoClosed
                ? 'Auto-Close'
                : ($outCarbon ? $outCarbon->format('H:i') : ($isActive ? 'Aktif' : '--:--'));

            $jamKeluarDisplay = ($isCrossDay && $outDateLabel)
                ? "{$jamKeluarBase} ({$outDateLabel})"
                : $jamKeluarBase;
            $jamKeluarShortDisplay = ($isCrossDay && $outDateLabel)
                ? "{$jamKeluarShortBase} ({$outDateLabel})"
                : $jamKeluarShortBase;

            $branchRadius = (int) ($cabang?->radius_meter ?? 100);
            $inAddress = $in->location_name;
            if ($inDist !== null && $cabang && $inDist <= $branchRadius && !empty($cabang->address)) {
                $inAddress = $cabang->address;
            }
            if (!$inAddress && $in->latitude && $in->longitude) {
                $inAddress = "Lat: {$in->latitude}, Long: {$in->longitude}";
            }

            $outAddress = null;
            if ($matchedOut && !$isAutoClosed) {
                $outAddress = $matchedOut->location_name;
                if ($outDist !== null && $cabang && $outDist <= $branchRadius && !empty($cabang->address)) {
                    $outAddress = $cabang->address;
                }
                if (!$outAddress && $matchedOut->latitude && $matchedOut->longitude) {
                    $outAddress = "Lat: {$matchedOut->latitude}, Long: {$matchedOut->longitude}";
                }
            }

            $sessions[] = [
                'sesi_ke'                  => $idx + 1,
                'in_id'                    => $in->id,
                'out_id'                   => $matchedOut?->id,
                'in_date'                  => $inDateStr,
                'out_date'                 => $outDateStr,
                'is_cross_day'             => $isCrossDay,
                'out_date_label'           => $outDateLabel,
                'jam_masuk'                => $inCarbon ? $inCarbon->format('H:i:s') : '-',
                'jam_masuk_short'          => $inCarbon ? $inCarbon->format('H:i') : '-',
                'jam_keluar'               => $jamKeluarDisplay,
                'jam_keluar_short'         => $jamKeluarShortDisplay,
                'jam_keluar_raw'           => $jamKeluarBase,
                'auto_closed_at'           => ($isAutoClosed && $outCarbon) ? $outCarbon->format('H:i') : null,
                'in_desc'                  => $in->desc,
                'out_desc'                 => $matchedOut?->desc,
                'in_foto'                  => $in->foto,
                'out_foto'                 => $isAutoClosed ? null : $matchedOut?->foto,
                'in_foto_exists'           => $in->foto ? is_file(storage_path('app/public/' . ltrim($in->foto, '/'))) : false,
                'out_foto_exists'          => (!$isAutoClosed && $matchedOut?->foto) ? is_file(storage_path('app/public/' . ltrim($matchedOut->foto, '/'))) : false,
                'in_foto_url'              => $in->foto ? asset('storage/' . ltrim($in->foto, '/')) : null,
                'out_foto_url'             => (!$isAutoClosed && $matchedOut?->foto) ? asset('storage/' . ltrim($matchedOut->foto, '/')) : null,
                'in_lat'                   => $in->latitude,
                'in_lng'                   => $in->longitude,
                'out_lat'                  => $isAutoClosed ? null : $matchedOut?->latitude,
                'out_lng'                  => $isAutoClosed ? null : $matchedOut?->longitude,
                'in_location_name'         => $in->location_name,
                'out_location_name'        => $isAutoClosed ? null : $matchedOut?->location_name,
                'in_address'               => $inAddress,
                'out_address'              => $outAddress,
                'in_maps_url'              => ($in->latitude && $in->longitude) ? "https://www.google.com/maps?q={$in->latitude},{$in->longitude}" : null,
                'out_maps_url'             => (!$isAutoClosed && $matchedOut?->latitude && $matchedOut?->longitude) ? "https://www.google.com/maps?q={$matchedOut->latitude},{$matchedOut->longitude}" : null,
                'in_distance_meters'       => $inDist,
                'out_distance_meters'      => $outDist,
                'in_is_out_of_radius'      => $inOor,
                'out_is_out_of_radius'     => $outOor,
                'is_out_of_radius'         => $sessionOor,
                'in_approval_status'       => $inApproval,
                'out_approval_status'      => $outApproval,
                'approval_status'          => $sessionApproval,
                'is_auto_closed'           => $isAutoClosed,
                'is_active'                => $isActive,
                'duration_seconds'         => $durationSeconds,
                'duration_formatted'       => $durationFormatted,
            ];
        }

        return $sessions;
    }

    /**
     * Setujui 1 sesi luar radius secara individu, lalu rekalkulasi status approval daily_attendance.
     */
    public function approveOutOfRadiusSession(AbsensiHarian $daily, int $inId, User $approver): AbsensiHarian
    {
        return DB::transaction(function () use ($daily, $inId, $approver) {
            $tz = $daily->user?->employe?->cabang?->timezone ?? config('app.timezone');
            $daily->load(['absenMasuk', 'absenKeluar', 'absenMasuks', 'absenKeluars']);
            $sessions = $this->buildSessionsForDaily($daily, $tz, $daily->user?->employe?->shift);

            $target = collect($sessions)->firstWhere('in_id', $inId);
            if (!$target) {
                throw new \DomainException('Sesi absensi tidak ditemukan pada data harian ini.');
            }

            if ($target['in_is_out_of_radius'] || $target['in_approval_status'] === self::APPROVAL_PENDING) {
                AbsenMasuk::where('id', $inId)->update(['approval_status' => self::APPROVAL_APPROVED]);
            }
            if (!empty($target['out_id']) && ($target['out_is_out_of_radius'] || $target['out_approval_status'] === self::APPROVAL_PENDING)) {
                AbsenKeluar::where('id', $target['out_id'])->update(['approval_status' => self::APPROVAL_APPROVED]);
            }

            return $this->recalculateDailyApprovalStatus($daily, $approver);
        });
    }

    /**
     * Tolak 1 sesi luar radius secara individu, lalu rekalkulasi status approval daily_attendance.
     */
    public function rejectOutOfRadiusSession(AbsensiHarian $daily, int $inId, User $approver, string $reason): AbsensiHarian
    {
        return DB::transaction(function () use ($daily, $inId, $approver, $reason) {
            $tz = $daily->user?->employe?->cabang?->timezone ?? config('app.timezone');
            $daily->load(['absenMasuk', 'absenKeluar', 'absenMasuks', 'absenKeluars']);
            $sessions = $this->buildSessionsForDaily($daily, $tz, $daily->user?->employe?->shift);

            $target = collect($sessions)->firstWhere('in_id', $inId);
            if (!$target) {
                throw new \DomainException('Sesi absensi tidak ditemukan pada data harian ini.');
            }

            $updatedAny = false;
            if ($target['in_is_out_of_radius'] || $target['in_approval_status'] === self::APPROVAL_PENDING) {
                AbsenMasuk::where('id', $inId)->update(['approval_status' => self::APPROVAL_REJECTED]);
                $updatedAny = true;
            }
            if (!empty($target['out_id']) && ($target['out_is_out_of_radius'] || $target['out_approval_status'] === self::APPROVAL_PENDING)) {
                AbsenKeluar::where('id', $target['out_id'])->update(['approval_status' => self::APPROVAL_REJECTED]);
                $updatedAny = true;
            }
            if (!$updatedAny) {
                AbsenMasuk::where('id', $inId)->update(['approval_status' => self::APPROVAL_REJECTED]);
            }

            return $this->recalculateDailyApprovalStatus($daily, $approver, trim($reason));
        });
    }

    /**
     * Rekalkulasi status approval daily_attendance berdasarkan seluruh sesi di hari tersebut:
     * - 'pending'  : masih ada minimal 1 sesi berstatus pending.
     * - 'approved' : tidak ada pending dan minimal 1 sesi approved (atau berada di dalam radius).
     * - 'rejected' : tidak ada pending dan seluruh sesi luar radius ditolak (tidak ada sesi sah).
     */
    protected function recalculateDailyApprovalStatus(AbsensiHarian $daily, User $approver, ?string $lastRejectReason = null): AbsensiHarian
    {
        $tz = $daily->user?->employe?->cabang?->timezone ?? config('app.timezone');
        $daily->refresh();
        $daily->load(['absenMasuk', 'absenKeluar', 'absenMasuks', 'absenKeluars']);
        $sessions = $this->buildSessionsForDaily($daily, $tz, $daily->user?->employe?->shift);

        $hasPending = collect($sessions)->contains(fn ($s) => $s['approval_status'] === self::APPROVAL_PENDING);
        $hasApprovedOrInRadius = collect($sessions)->contains(function ($s) {
            return !$s['is_out_of_radius'] || $s['approval_status'] === self::APPROVAL_APPROVED;
        });

        if ($hasPending) {
            $daily->update([
                'approval_status'  => self::APPROVAL_PENDING,
                'approved_by'      => null,
                'approved_at'      => null,
                'rejection_reason' => $lastRejectReason ?: $daily->rejection_reason,
            ]);
        } elseif ($hasApprovedOrInRadius) {
            $daily->update([
                'approval_status'  => self::APPROVAL_APPROVED,
                'approved_by'      => $approver->id,
                'approved_at'      => now(),
                'rejection_reason' => null,
            ]);
        } else {
            $daily->update([
                'approval_status'  => self::APPROVAL_REJECTED,
                'approved_by'      => $approver->id,
                'approved_at'      => now(),
                'rejection_reason' => $lastRejectReason ?: ($daily->rejection_reason ?: 'Ditolak oleh atasan/admin.'),
            ]);
        }

        return $daily->fresh();
    }

    /**
     * Pastikan branch_id yang ditulis ke attendance_in/out valid terhadap FK tabel branches (legacy).
     */
    private function resolveValidBranchId(User $user): ?int
    {
        $candidate = $user->employe?->branch_id ?? $user->employe?->cabang_id;
        if (!$candidate) {
            return null;
        }

        return DB::table('branches')->where('id', $candidate)->exists() ? (int) $candidate : null;
    }
}
