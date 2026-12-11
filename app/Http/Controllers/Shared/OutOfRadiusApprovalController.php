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
            'absenMasuk',
            'absenKeluar',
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
            $item->max_radius = $cabang?->radius_meter ?? 100;

            $item->distance_in_meters = null;
            if ($cabang && $cabang->latitude !== null && $cabang->longitude !== null && $item->absenMasuk?->latitude !== null && $item->absenMasuk?->longitude !== null) {
                $item->distance_in_meters = round($this->locationService->calculateDistance(
                    (float) $item->absenMasuk->latitude,
                    (float) $item->absenMasuk->longitude,
                    (float) $cabang->latitude,
                    (float) $cabang->longitude
                ));
            }

            $item->distance_out_meters = null;
            if ($cabang && $cabang->latitude !== null && $cabang->longitude !== null && $item->absenKeluar?->latitude !== null && $item->absenKeluar?->longitude !== null) {
                $item->distance_out_meters = round($this->locationService->calculateDistance(
                    (float) $item->absenKeluar->latitude,
                    (float) $item->absenKeluar->longitude,
                    (float) $cabang->latitude,
                    (float) $cabang->longitude
                ));
            }

            $item->foto_in_url = $item->absenMasuk?->foto ? asset('storage/' . ltrim($item->absenMasuk->foto, '/')) : null;
            $item->foto_out_url = $item->absenKeluar?->foto ? asset('storage/' . ltrim($item->absenKeluar->foto, '/')) : null;

            $item->maps_in_url = ($item->absenMasuk?->latitude && $item->absenMasuk?->longitude)
                ? "https://www.google.com/maps?q={$item->absenMasuk->latitude},{$item->absenMasuk->longitude}"
                : null;
            $item->maps_out_url = ($item->absenKeluar?->latitude && $item->absenKeluar?->longitude)
                ? "https://www.google.com/maps?q={$item->absenKeluar->latitude},{$item->absenKeluar->longitude}"
                : null;

            return $item;
        });

        $routePrefix = $this->resolveRoutePrefix($authUser);

        return view('shared.out-of-radius-approval.index', compact('records', 'status', 'counts', 'routePrefix'));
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

    protected function resolveRoutePrefix(User $user): string
    {
        if ($user->isSuperAdmin()) {
            return 'superadmin.';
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
        if ($authUser->isSuperAdmin() || $authUser->isAdmin()) {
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
        if ($authUser->isSuperAdmin() || $authUser->isAdmin()) {
            return;
        }

        $subordinateUserIds = $this->getSubordinateUserIds($authUser);
        if (!in_array((int) $daily->user_id, array_map('intval', $subordinateUserIds), true)) {
            abort(403, 'Anda tidak berwenang memproses absensi karyawan di luar tim Anda.');
        }
    }
}
