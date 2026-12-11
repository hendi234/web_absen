<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\AbsensiHarian;
use App\Models\Employe;
use App\Models\OvertimeRequest;
use App\Models\Request as AttendanceRequest;
use App\Models\TimeOffRequest;
use Carbon\Carbon;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class KalenderController extends Controller
{
    /**
     * Mengambil daftar Hari Libur Nasional Indonesia secara otomatis via API.
     * Data di-cache selama 30 hari agar tidak request API terus-menerus.
     */
    protected function getNationalHolidays(): array
    {
        $currentYear = now()->year;
        $yearsToFetch = [$currentYear - 1, $currentYear, $currentYear + 1];
        $allHolidays = [];

        foreach ($yearsToFetch as $year) {
            $cacheKey = "national_holidays_indonesia_{$year}";

            if (Cache::has($cacheKey)) {
                $yearHolidays = Cache::get($cacheKey, []);
                if (is_array($yearHolidays)) {
                    $allHolidays = array_merge($allHolidays, $yearHolidays);
                }
                continue;
            }

            $holidays = [];
            try {
                $response = Http::timeout(10)->get("https://api-harilibur.pages.dev/api?year={$year}");

                if ($response->successful() && is_array($response->json())) {
                    foreach ($response->json() as $item) {
                        if (!empty($item['is_national_holiday']) && !empty($item['holiday_date']) && !empty($item['holiday_name'])) {
                            $holidays[$item['holiday_date']] = $item['holiday_name'];
                        }
                    }
                }
            } catch (\Throwable $e) {
                $holidays = [];
            }

            // Cache lebih singkat jika kosong agar tidak nyangkut terlalu lama
            $ttl = count($holidays) > 0 ? now()->addDays(30) : now()->addHours(1);
            Cache::put($cacheKey, $holidays, $ttl);

            $allHolidays = array_merge($allHolidays, $holidays);
        }

        return $allHolidays;
    }

    protected function resolveEmploye(?\App\Models\User $user): ?Employe
    {
        if (!$user) {
            return null;
        }

        $employeId = $user->id_employes ?? $user->employe_id ?? null;

        return $user->employe
            ?? ($employeId ? Employe::with(['division', 'cabang'])->find($employeId) : null);
    }

    protected function formatStatusLabel(?string $status): string
    {
        return match (strtolower((string) $status)) {
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            'cancelled', 'canceled' => 'Dibatalkan',
            default => 'Menunggu',
        };
    }

    public function index(HttpRequest $request)
    {
        $user = Auth::user();
        $employe = $this->resolveEmploye($user);
        $roleId = (int) ($user?->id_roles ?? $user?->role_id ?? 4);
        $isManager = in_array($roleId, [1, 2, 3], true);

        $timezone = $employe?->cabang?->timezone ?? config('app.timezone');
        $isLapangan = (bool) ($employe?->division?->is_lapangan ?? false);

        $holidays = $this->getNationalHolidays();

        // 1. Data Absensi Harian User
        $absensiRaw = collect();
        if ($user) {
            $absensiRaw = AbsensiHarian::with(['absenMasuk', 'absenKeluar'])
                ->where(function ($query) use ($user) {
                    $query->whereHas('absenMasuk', function ($q) use ($user) {
                        $q->where('user_id', $user->id);
                    })->orWhereHas('absenKeluar', function ($q) use ($user) {
                        $q->where('user_id', $user->id);
                    });
                })
                ->get();
        }

        $attendanceMap = [];
        foreach ($absensiRaw as $item) {
            $tgl = $item->tanggal ? Carbon::parse($item->tanggal)->format('Y-m-d') : null;
            if (!$tgl && $item->absenMasuk?->time_attendance) {
                $tgl = Carbon::parse($item->absenMasuk->time_attendance)->timezone($timezone)->format('Y-m-d');
            }
            if (!$tgl && $item->created_at) {
                $tgl = Carbon::parse($item->created_at)->timezone($timezone)->format('Y-m-d');
            }
            if (!$tgl) {
                continue;
            }

            $masuk = $item->absenMasuk;
            $keluar = $item->absenKeluar;

            $masukTime = $masuk?->time_attendance ? Carbon::parse($masuk->time_attendance)->timezone($timezone)->format('H:i') : null;
            $masukTimeFull = $masuk?->time_attendance ? Carbon::parse($masuk->time_attendance)->timezone($timezone)->format('H:i:s') : null;
            $keluarTime = $keluar?->time_attendance ? Carbon::parse($keluar->time_attendance)->timezone($timezone)->format('H:i') : null;
            $keluarTimeFull = $keluar?->time_attendance ? Carbon::parse($keluar->time_attendance)->timezone($timezone)->format('H:i:s') : null;

            $workTimeFormatted = null;
            if ($item->work_time) {
                $parts = explode(':', (string) $item->work_time);
                $jam = isset($parts[0]) ? (int) $parts[0] : 0;
                $menit = isset($parts[1]) ? (int) $parts[1] : 0;
                $workTimeFormatted = "{$jam} jam {$menit} menit";
            } elseif ($masuk && $keluar && $masuk->time_attendance && $keluar->time_attendance) {
                $diff = Carbon::parse($masuk->time_attendance)->diff(Carbon::parse($keluar->time_attendance));
                $workTimeFormatted = "{$diff->h} jam {$diff->i} menit";
            }

            $statusLabel = 'Hadir';
            $isSedangBekerja = false;
            if ($masuk && !$keluar) {
                $todayDate = Carbon::now($timezone)->format('Y-m-d');
                if ($tgl === $todayDate) {
                    $statusLabel = 'Sedang Bekerja';
                    $isSedangBekerja = true;
                } else {
                    $statusLabel = 'Belum Absen Pulang';
                }
            } elseif ($masuk && $keluar) {
                $statusLabel = 'Selesai';
            }

            $attendanceMap[$tgl] = [
                'id' => $item->id,
                'tanggal' => $tgl,
                'tanggal_formatted' => Carbon::parse($tgl)->locale('id')->isoFormat('dddd, D MMMM Y'),
                'has_masuk' => (bool) $masuk,
                'masuk_time' => $masukTime,
                'masuk_time_full' => $masukTimeFull,
                'masuk_desc' => $masuk?->desc,
                'masuk_foto' => $masuk?->foto ? asset('storage/' . $masuk->foto) : null,
                'masuk_lat' => $masuk?->latitude,
                'masuk_lng' => $masuk?->longitude,
                'masuk_maps' => ($masuk?->latitude && $masuk?->longitude) ? "https://www.google.com/maps?q={$masuk->latitude},{$masuk->longitude}" : null,
                'masuk_location_name' => $masuk?->location_name,
                'has_keluar' => (bool) $keluar,
                'keluar_time' => $keluarTime,
                'keluar_time_full' => $keluarTimeFull,
                'keluar_desc' => $keluar?->desc,
                'keluar_foto' => $keluar?->foto ? asset('storage/' . $keluar->foto) : null,
                'keluar_lat' => $keluar?->latitude,
                'keluar_lng' => $keluar?->longitude,
                'keluar_maps' => ($keluar?->latitude && $keluar?->longitude) ? "https://www.google.com/maps?q={$keluar->latitude},{$keluar->longitude}" : null,
                'keluar_location_name' => $keluar?->location_name,
                'work_time' => $item->work_time,
                'work_time_formatted' => $workTimeFormatted,
                'status_label' => $statusLabel,
                'is_sedang_bekerja' => $isSedangBekerja,
                'daily_desc' => $item->desc,
            ];
        }

        // 2. Data Time Off (Cuti / Izin / Sakit) & Overtime (Lembur)
        $requestsMap = [];

        if ($employe) {
            // TimeOffRequest (Cuti / Izin)
            $timeOffList = TimeOffRequest::with(['leaveType', 'employes'])
                ->where('employes_id', $employe->id)
                ->whereNotIn('status', ['rejected', 'cancelled', 'canceled'])
                ->get();

            foreach ($timeOffList as $to) {
                $startDate = $to->start_date ? Carbon::parse($to->start_date)->format('Y-m-d') : null;
                $endDate = $to->end_date ? Carbon::parse($to->end_date)->format('Y-m-d') : $startDate;

                if (!$startDate) {
                    continue;
                }

                $leaveName = $to->leaveType?->name ?? ($to->leave_type ?: 'Izin / Cuti');
                $timeInfo = null;
                if ($to->time_start || $to->time_end) {
                    $timeInfo = trim(($to->time_start ?: '') . ($to->time_end ? " - {$to->time_end}" : ''));
                }

                $period = Carbon::parse($startDate)->daysUntil(Carbon::parse($endDate));
                foreach ($period as $date) {
                    $dStr = $date->format('Y-m-d');
                    $requestsMap[$dStr][] = [
                        'id' => $to->id,
                        'type' => 'izin',
                        'is_own' => true,
                        'type_label' => $leaveName,
                        'status' => $to->status ?? 'pending',
                        'status_label' => $this->formatStatusLabel($to->status ?? 'pending'),
                        'reason' => $to->reason,
                        'time_info' => $timeInfo,
                        'duration' => $to->total_days ? "{$to->total_days} hari" : null,
                        'detail_url' => route('shared.time-off.show', $to->id),
                    ];
                }
            }

            // OvertimeRequest (Lembur)
            $overtimeList = OvertimeRequest::with(['shift', 'employes'])
                ->where('employes_id', $employe->id)
                ->whereNotIn('status', ['rejected', 'cancelled', 'canceled'])
                ->get();

            foreach ($overtimeList as $ov) {
                $dStr = $ov->overtime_date ? Carbon::parse($ov->overtime_date)->format('Y-m-d') : null;
                if (!$dStr) {
                    continue;
                }

                $hours = (float) ($ov->calculated_hours ?: $ov->overtime_duration ?: 0);
                $hoursFormatted = $hours > 0 ? rtrim(rtrim(number_format($hours, 2, '.', ''), '0'), '.') . ' jam' : null;
                $typeLabel = 'Lembur' . ($hoursFormatted ? " ({$hoursFormatted})" : '');

                $timeInfo = null;
                if ($ov->time_start || $ov->time_end) {
                    $timeInfo = trim(($ov->time_start ?: '') . ($ov->time_end ? " - {$ov->time_end}" : ''));
                }

                $requestsMap[$dStr][] = [
                    'id' => $ov->id,
                    'type' => 'lembur',
                    'is_own' => true,
                    'type_label' => $typeLabel,
                    'status' => $ov->status ?? 'pending',
                    'status_label' => $this->formatStatusLabel($ov->status ?? 'pending'),
                    'reason' => $ov->reason,
                    'time_info' => $timeInfo,
                    'duration' => $hoursFormatted,
                    'compensation' => $ov->compensation_type === 'leave' ? 'Kompensasi Cuti' : 'Lembur Dibayar',
                    'detail_url' => route('shared.overtime.show', $ov->id),
                ];
            }

            // Fallback dari tabel requests lama jika ada data yang belum masuk ke tabel baru
            $legacyRequests = AttendanceRequest::where('employes_id', $employe->id)
                ->whereNotIn('status', ['rejected', 'cancelled', 'canceled'])
                ->get();

            foreach ($legacyRequests as $req) {
                $startDate = $req->start_date ? Carbon::parse($req->start_date)->format('Y-m-d') : null;
                $endDate = $req->end_date ? Carbon::parse($req->end_date)->format('Y-m-d') : $startDate;

                if ($req->type === 'lembur' && $req->overtime_date) {
                    $startDate = Carbon::parse($req->overtime_date)->format('Y-m-d');
                    $endDate = $startDate;
                }

                if (!$startDate) {
                    continue;
                }

                $mappedType = $req->type === 'lembur' ? 'lembur' : 'izin';
                $typeLabel = $req->type === 'lembur'
                    ? ('Lembur ' . ($req->overtime_duration_formatted ?? ''))
                    : ($req->formatted_leave_type ?? 'Izin / Cuti');

                $period = Carbon::parse($startDate)->daysUntil(Carbon::parse($endDate));
                foreach ($period as $date) {
                    $dStr = $date->format('Y-m-d');
                    $requestsMap[$dStr][] = [
                        'id' => $req->id,
                        'type' => $mappedType,
                        'is_own' => true,
                        'type_label' => trim($typeLabel),
                        'status' => $req->status ?? 'pending',
                        'status_label' => $this->formatStatusLabel($req->status ?? 'pending'),
                        'reason' => $req->reason,
                        'time_info' => null,
                        'duration' => $req->overtime_duration_formatted ?? null,
                        'detail_url' => null,
                    ];
                }
            }
        }

        // 3. Statistik Bulan Ini
        $now = Carbon::now($timezone);
        $currentMonthStr = $now->format('Y-m');
        $hadirBulanIni = 0;
        $totalMenitKerja = 0;
        $cutiIzinBulanIni = 0;
        $lemburJamBulanIni = 0.0;

        foreach ($attendanceMap as $tgl => $data) {
            if (str_starts_with($tgl, $currentMonthStr) && $data['has_masuk']) {
                $hadirBulanIni++;
                if ($data['work_time']) {
                    $p = explode(':', (string) $data['work_time']);
                    $totalMenitKerja += ((int) ($p[0] ?? 0) * 60) + (int) ($p[1] ?? 0);
                }
            }
        }

        foreach ($requestsMap as $tgl => $reqList) {
            if (!str_starts_with($tgl, $currentMonthStr)) {
                continue;
            }
            $hasLeaveOnDay = false;
            foreach ($reqList as $r) {
                if ($r['type'] === 'izin') {
                    $hasLeaveOnDay = true;
                } elseif ($r['type'] === 'lembur' && !empty($r['duration'])) {
                    $lemburJamBulanIni += (float) $r['duration'];
                }
            }
            if ($hasLeaveOnDay) {
                $cutiIzinBulanIni++;
            }
        }

        $totalJamKerjaFormatted = floor($totalMenitKerja / 60) . ' Jam ' . ($totalMenitKerja % 60) . ' Menit';
        $lemburBulanIniFormatted = rtrim(rtrim(number_format($lemburJamBulanIni, 2, '.', ''), '0'), '.') . ' Jam';

        // 4. Agenda & Hari Libur Mendatang
        $upcomingEvents = [];
        $todayStr = $now->format('Y-m-d');

        foreach ($holidays as $hDate => $hName) {
            if ($hDate >= $todayStr) {
                $cDate = Carbon::parse($hDate);
                $diffDays = $now->diffInDays($cDate, false);
                $relText = $diffDays === 0 ? 'Hari Ini' : ($diffDays === 1 ? 'Besok' : "{$diffDays} hari lagi");
                $upcomingEvents[] = [
                    'date' => $hDate,
                    'day_num' => $cDate->format('d'),
                    'month_short' => $cDate->locale('id')->isoFormat('MMM'),
                    'year' => $cDate->format('Y'),
                    'title' => $hName,
                    'type' => 'holiday',
                    'badge' => 'Libur Nasional',
                    'relative' => $relText,
                ];
            }
        }

        foreach ($requestsMap as $rDate => $reqList) {
            if ($rDate >= $todayStr) {
                foreach ($reqList as $r) {
                    $cDate = Carbon::parse($rDate);
                    $upcomingEvents[] = [
                        'date' => $rDate,
                        'day_num' => $cDate->format('d'),
                        'month_short' => $cDate->locale('id')->isoFormat('MMM'),
                        'year' => $cDate->format('Y'),
                        'title' => $r['type_label'] . (!empty($r['time_info']) ? " · {$r['time_info']}" : ''),
                        'type' => $r['type'],
                        'badge' => ($r['type'] === 'lembur' ? 'Lembur · ' : 'Time Off · ') . $r['status_label'],
                        'relative' => $r['status_label'],
                    ];
                }
            }
        }

        usort($upcomingEvents, fn($a, $b) => strcmp($a['date'], $b['date']));
        $upcomingEvents = array_slice($upcomingEvents, 0, 8);

        return view('shared.kalender.index', compact(
            'user',
            'employe',
            'isManager',
            'timezone',
            'isLapangan',
            'holidays',
            'attendanceMap',
            'requestsMap',
            'hadirBulanIni',
            'totalJamKerjaFormatted',
            'cutiIzinBulanIni',
            'lemburBulanIniFormatted',
            'upcomingEvents'
        ));
    }
}
