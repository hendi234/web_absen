<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\AbsensiHarian;
use App\Models\Employe;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\LocationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class OutOfRadiusApprovalController extends Controller
{
    public function __construct(
        protected AttendanceService $attendanceService,
        protected LocationService $locationService
    ) {}

    public function index(Request $request): View
    {
        /** @var User $authUser */
        $authUser = Auth::user();
        $status = $request->get('status', 'pending');
        if (!in_array($status, ['pending', 'approved', 'rejected', 'all'], true)) {
            $status = 'pending';
        }

        $baseQuery = AbsensiHarian::with([
            'user.employe.division',
            'user.employe.cabang',
            'user.employe.shift',
            'absenMasuk',
            'absenKeluar',
            'absenMasuks',
            'absenKeluars',
            'approvedBy',
        ])->where('is_out_of_radius', true);

        $this->applyRoleScope($baseQuery, $authUser);

        $counts = [
            'pending'  => (clone $baseQuery)->where('approval_status', AttendanceService::APPROVAL_PENDING)->count(),
            'approved' => (clone $baseQuery)->where('approval_status', AttendanceService::APPROVAL_APPROVED)->count(),
            'rejected' => (clone $baseQuery)->where('approval_status', AttendanceService::APPROVAL_REJECTED)->count(),
            'all'      => (clone $baseQuery)->count(),
        ];

        $listQuery = clone $baseQuery;
        if ($status !== 'all') {
            $listQuery->where('approval_status', $status);
        }

        if ($request->filled('search')) {
            $search = trim($request->get('search'));
            $listQuery->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                    ->orWhere('nip', 'LIKE', "%{$search}%");
            });
        }

        $records = $listQuery->orderByDesc('tanggal')->orderByDesc('id')->paginate(15)->withQueryString();

        $records->getCollection()->transform(function (AbsensiHarian $item) {
            $cabang = $item->user?->employe?->cabang;
            $timezone = $cabang?->timezone ?? config('app.timezone');
            $item->max_radius = $cabang?->radius_meter ?? 100;

            $item->sessions_list = $this->attendanceService->buildSessionsForDaily(
                $item,
                $timezone,
                $item->user?->employe?->shift,
                $cabang,
                $this->locationService
            );
            $item->session_count = count($item->sessions_list);
            $oorSessions = collect($item->sessions_list)->where('is_out_of_radius', true)->values();
            $item->oor_sessions = $oorSessions->all();
            $item->out_of_radius_sessions_count = $oorSessions->count();
            $item->pending_sessions_count = collect($item->sessions_list)
                ->where('approval_status', AttendanceService::APPROVAL_PENDING)
                ->count();
            $item->has_cross_day = collect($item->sessions_list)->contains('is_cross_day', true);

            // Jam ringkas utama: jangan tampilkan jam Auto-Close sebagai Jam Pulang bila sesi masih aktif / auto-close
            $activeSesi = collect($item->sessions_list)->firstWhere('is_active', true);
            $lastNonAutoOutSesi = collect($item->sessions_list)->reverse()->first(function ($s) {
                return !empty($s['out_id']) && empty($s['is_auto_closed']);
            });

            $item->display_jam_masuk = $activeSesi
                ? $activeSesi['jam_masuk_short']
                : ($item->absenMasuk?->time_attendance
                    ? \Illuminate\Support\Carbon::parse($item->absenMasuk->time_attendance)->timezone($timezone)->format('H:i')
                    : '-');

            if ((bool) $item->status) {
                $item->display_jam_keluar = 'Sedang Bekerja';
            } elseif ($lastNonAutoOutSesi) {
                $item->display_jam_keluar = $lastNonAutoOutSesi['jam_keluar_short'];
            } elseif ($item->absenKeluar?->is_auto_closed) {
                $item->display_jam_keluar = 'Auto-Close';
            } elseif ($item->absenKeluar?->time_attendance) {
                $outC = \Illuminate\Support\Carbon::parse($item->absenKeluar->time_attendance)->timezone($timezone);
                $dailyDateStr = \Illuminate\Support\Carbon::parse($item->tanggal)->format('Y-m-d');
                $item->display_jam_keluar = $outC->format('H:i')
                    . ($outC->format('Y-m-d') !== $dailyDateStr ? ' (' . $outC->locale('id')->translatedFormat('d M') . ')' : '');
            } else {
                $item->display_jam_keluar = '-';
            }

            // Kumpulkan foto & lokasi dari sesi luar radius aktual (fallback ke absenMasuk/absenKeluar)
            $primaryOor = $oorSessions->firstWhere('approval_status', AttendanceService::APPROVAL_PENDING)
                ?? $oorSessions->first();

            $item->distance_in_meters = $primaryOor['in_distance_meters'] ?? null;
            if ($item->distance_in_meters === null && $cabang && $cabang->latitude !== null && $cabang->longitude !== null && $item->absenMasuk?->latitude !== null && $item->absenMasuk?->longitude !== null) {
                $item->distance_in_meters = round($this->locationService->calculateDistance(
                    (float) $item->absenMasuk->latitude,
                    (float) $item->absenMasuk->longitude,
                    (float) $cabang->latitude,
                    (float) $cabang->longitude
                ));
            }

            $item->distance_out_meters = $primaryOor['out_distance_meters'] ?? null;
            if ($item->distance_out_meters === null && !($item->absenKeluar?->is_auto_closed) && $cabang && $cabang->latitude !== null && $cabang->longitude !== null && $item->absenKeluar?->latitude !== null && $item->absenKeluar?->longitude !== null) {
                $item->distance_out_meters = round($this->locationService->calculateDistance(
                    (float) $item->absenKeluar->latitude,
                    (float) $item->absenKeluar->longitude,
                    (float) $cabang->latitude,
                    (float) $cabang->longitude
                ));
            }

            $item->foto_in_url = $primaryOor['in_foto_url']
                ?? ($item->absenMasuk?->foto ? asset('storage/' . ltrim($item->absenMasuk->foto, '/')) : null);
            $item->foto_out_url = $primaryOor['out_foto_url']
                ?? (!$item->absenKeluar?->is_auto_closed && $item->absenKeluar?->foto
                    ? asset('storage/' . ltrim($item->absenKeluar->foto, '/'))
                    : null);

            $item->maps_in_url = $primaryOor['in_maps_url']
                ?? (($item->absenMasuk?->latitude && $item->absenMasuk?->longitude)
                    ? "https://www.google.com/maps?q={$item->absenMasuk->latitude},{$item->absenMasuk->longitude}"
                    : null);
            $item->maps_out_url = $primaryOor['out_maps_url']
                ?? (!$item->absenKeluar?->is_auto_closed && $item->absenKeluar?->latitude && $item->absenKeluar?->longitude
                    ? "https://www.google.com/maps?q={$item->absenKeluar->latitude},{$item->absenKeluar->longitude}"
                    : null);

            return $item;
        });

        $routePrefix = $this->resolveRoutePrefix($authUser);

        return view('shared.out-of-radius-approval.index', compact('records', 'status', 'counts', 'routePrefix'));
    }

    public function show(int $id): View
    {
        /** @var User $authUser */
        $authUser = Auth::user();
        $daily = AbsensiHarian::with([
            'user.employe.division',
            'user.employe.cabang',
            'user.employe.shift',
            'absenMasuk',
            'absenKeluar',
            'absenMasuks',
            'absenKeluars',
            'approvedBy',
        ])->where('is_out_of_radius', true)->findOrFail($id);

        $this->authorizeRecord($daily, $authUser);

        $cabang = $daily->user?->employe?->cabang;
        $timezone = $cabang?->timezone ?? config('app.timezone');
        $maxRadius = $cabang?->radius_meter ?? 100;

        $sessions = $this->attendanceService->buildSessionsForDaily(
            $daily,
            $timezone,
            $daily->user?->employe?->shift,
            $cabang,
            $this->locationService
        );
        $routePrefix = $this->resolveRoutePrefix($authUser);

        return view('shared.out-of-radius-approval.show', compact(
            'daily',
            'sessions',
            'maxRadius',
            'timezone',
            'routePrefix'
        ));
    }

    public function approve(int $id): RedirectResponse
    {
        /** @var User $authUser */
        $authUser = Auth::user();
        $daily = AbsensiHarian::with(['user.employe', 'absenMasuk', 'absenKeluar'])
            ->where('is_out_of_radius', true)
            ->findOrFail($id);

        $this->authorizeRecord($daily, $authUser);

        $this->attendanceService->approveOutOfRadius($daily, $authUser);

        return redirect()
            ->route($this->resolveRoutePrefix($authUser) . 'out-of-radius-approval.index')
            ->with('success', 'Absensi luar radius berhasil disetujui.');
    }

    public function reject(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => 'required|string|min:5|max:500',
        ], [
            'rejection_reason.required' => 'Alasan penolakan wajib diisi.',
            'rejection_reason.min'      => 'Alasan penolakan minimal 5 karakter.',
        ]);

        /** @var User $authUser */
        $authUser = Auth::user();
        $daily = AbsensiHarian::with(['user.employe', 'absenMasuk', 'absenKeluar'])
            ->where('is_out_of_radius', true)
            ->findOrFail($id);

        $this->authorizeRecord($daily, $authUser);

        $this->attendanceService->rejectOutOfRadius($daily, $authUser, $validated['rejection_reason']);

        return redirect()
            ->route($this->resolveRoutePrefix($authUser) . 'out-of-radius-approval.index')
            ->with('success', 'Absensi luar radius telah ditolak.');
    }

    public function approveSession(int $id, int $inId): RedirectResponse
    {
        /** @var User $authUser */
        $authUser = Auth::user();
        $daily = AbsensiHarian::with(['user.employe.cabang', 'user.employe.shift', 'absenMasuk', 'absenKeluar', 'absenMasuks', 'absenKeluars'])
            ->where('is_out_of_radius', true)
            ->findOrFail($id);

        $this->authorizeRecord($daily, $authUser);

        try {
            $updated = $this->attendanceService->approveOutOfRadiusSession($daily, $inId, $authUser);
        } catch (\DomainException $e) {
            return redirect()
                ->route($this->resolveRoutePrefix($authUser) . 'out-of-radius-approval.show', $daily->id)
                ->withErrors(['session' => $e->getMessage()]);
        }

        $msg = $updated->approval_status === AttendanceService::APPROVAL_PENDING
            ? 'Sesi berhasil disetujui. Masih ada sesi lain yang menunggu persetujuan.'
            : 'Sesi berhasil disetujui dan status harian telah diperbarui.';

        return redirect()
            ->route($this->resolveRoutePrefix($authUser) . 'out-of-radius-approval.show', $daily->id)
            ->with('success', $msg);
    }

    public function rejectSession(Request $request, int $id, int $inId): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => 'required|string|min:5|max:500',
        ], [
            'rejection_reason.required' => 'Alasan penolakan wajib diisi.',
            'rejection_reason.min'      => 'Alasan penolakan minimal 5 karakter.',
        ]);

        /** @var User $authUser */
        $authUser = Auth::user();
        $daily = AbsensiHarian::with(['user.employe.cabang', 'user.employe.shift', 'absenMasuk', 'absenKeluar', 'absenMasuks', 'absenKeluars'])
            ->where('is_out_of_radius', true)
            ->findOrFail($id);

        $this->authorizeRecord($daily, $authUser);

        try {
            $updated = $this->attendanceService->rejectOutOfRadiusSession($daily, $inId, $authUser, $validated['rejection_reason']);
        } catch (\DomainException $e) {
            return redirect()
                ->route($this->resolveRoutePrefix($authUser) . 'out-of-radius-approval.show', $daily->id)
                ->withErrors(['session' => $e->getMessage()]);
        }

        $msg = $updated->approval_status === AttendanceService::APPROVAL_PENDING
            ? 'Sesi ditolak. Masih ada sesi lain yang menunggu persetujuan.'
            : 'Sesi ditolak dan status harian telah diperbarui.';

        return redirect()
            ->route($this->resolveRoutePrefix($authUser) . 'out-of-radius-approval.show', $daily->id)
            ->with('success', $msg);
    }

    protected function resolveRoutePrefix(User $user): string
    {
        if ($user->isSuperAdmin()) {
            return 'superadmin.';
        }
        if ($user->isManagement()) {
            return 'management.';
        }
        if ($user->isAtasan()) {
            return 'atasan.';
        }

        return 'admin.';
    }

    protected function getSubordinateUserIds(User $atasan): array
    {
        $atasanEmp = $atasan->employe;
        if (!$atasanEmp) {
            return [];
        }

        $subordinateEmpIds = Employe::where('id', '!=', $atasanEmp->id)
            ->where(function ($q) use ($atasanEmp) {
                $q->where('atasan_id', $atasanEmp->id);
                if ($atasanEmp->division_id) {
                    $q->orWhere('division_id', $atasanEmp->division_id);
                }
            })
            ->pluck('id')
            ->all();

        if (empty($subordinateEmpIds)) {
            return [];
        }

        return User::whereIn('id_employes', $subordinateEmpIds)
            ->where('id', '!=', $atasan->id)
            ->pluck('id')
            ->all();
    }

    protected function applyRoleScope($query, User $authUser): void
    {
        if ($authUser->isSuperAdmin() || $authUser->isAdmin() || $authUser->isManagement()) {
            return;
        }

        $subordinateUserIds = $this->getSubordinateUserIds($authUser);
        if (empty($subordinateUserIds)) {
            $query->whereRaw('1 = 0');
            return;
        }

        $query->whereIn('user_id', $subordinateUserIds);
    }

    protected function authorizeRecord(AbsensiHarian $daily, User $authUser): void
    {
        if ($authUser->isSuperAdmin() || $authUser->isAdmin() || $authUser->isManagement()) {
            return;
        }

        $subordinateUserIds = $this->getSubordinateUserIds($authUser);
        if (!in_array((int) $daily->user_id, array_map('intval', $subordinateUserIds), true)) {
            abort(403, 'Anda tidak berwenang memproses absensi karyawan di luar tim Anda.');
        }
    }
}
