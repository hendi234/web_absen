<?php

namespace App\Http\Controllers\Management;

use App\Http\Controllers\Controller;
use App\Models\Request as RequestModel;
use App\Services\TimeOffService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ApprovalController extends Controller
{
    protected TimeOffService $timeOffService;

    public function __construct(TimeOffService $timeOffService)
    {
        $this->timeOffService = $timeOffService;
    }

    /**
     * Cek apakah user login adalah Owner BD berdasarkan flag/nama divisi atau tipe owner.
     */
    private function isOwnerBd($user): bool
    {
        $employe = $user->employe ?? null;
        $division = $employe?->division;

        if ($division && isset($division->is_bd)) {
            return (bool) $division->is_bd;
        }

        $divName = strtoupper((string) ($division->name ?? ''));
        $userName = strtoupper((string) ($user->name ?? ''));

        return str_contains($divName, 'BD') || str_contains($userName, 'BD');
    }

    /**
     * Terapkan filter divisi (Owner BD hanya melihat BD; Owner Utama melihat Non-BD).
     */
    private function applyOwnerScope($query, $user)
    {
        $ownerIsBd = $this->isOwnerBd($user);
        $hasIsBdColumn = Schema::hasColumn('divisions', 'is_bd');

        return $query->whereHas('employes.division', function ($q) use ($ownerIsBd, $hasIsBdColumn) {
            if ($ownerIsBd) {
                if ($hasIsBdColumn) {
                    $q->where(function ($sub) {
                        $sub->where('is_bd', true)
                            ->orWhere('name', 'LIKE', '%BD%');
                    });
                } else {
                    $q->where('name', 'LIKE', '%BD%');
                }
            } else {
                if ($hasIsBdColumn) {
                    $q->where(function ($sub) {
                        $sub->where('is_bd', false)
                            ->orWhereNull('is_bd');
                    });
                }
                $q->where(function ($sub) {
                    $sub->whereNull('name')
                        ->orWhere('name', 'NOT LIKE', '%BD%');
                });
            }
        });
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $roleId = (int) ($user->id_roles ?? 0);

        // Role 3 = Management (Owner), Role 1 = SuperAdmin (Read-only monitoring)
        if (!in_array($roleId, [1, 3], true)) {
            abort(403, 'Anda tidak memiliki akses ke halaman approval.');
        }

        $currentStatus = $request->query('status', 'pending');
        $allowedStatuses = ['pending', 'approved', 'rejected', 'all'];
        if (!in_array($currentStatus, $allowedStatuses, true)) {
            $currentStatus = 'pending';
        }

        $query = RequestModel::with([
            'employes.user',
            'employes.division',
            'employes.cabang',
            'leaveType',
            'managerApprover.user',
            'ownerApprover.user',
        ])->whereIn('type', ['izin', 'lembur']);

        // Filter berdasarkan scope Owner Utama vs Owner BD jika login sebagai Role 3
        if ($roleId === 3) {
            $this->applyOwnerScope($query, $user);
        }

        if ($currentStatus !== 'all') {
            $query->where('status', $currentStatus);
        }

        if ($request->filled('type') && $request->type !== 'all') {
            $query->where('type', $request->type);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('employes', function ($emp) use ($search) {
                    $emp->where('name', 'LIKE', "%{$search}%")
                        ->orWhere('nip', 'LIKE', "%{$search}%");
                })->orWhereHas('employes.user', function ($u) use ($search) {
                    $u->where('name', 'LIKE', "%{$search}%");
                });
            });
        }

        $requests = $query->orderBy('created_at', 'desc')->paginate(10);
        $requests->appends($request->query());

        $isReadOnly = ($roleId === 1);

        return view('management.approval.index', compact('requests', 'currentStatus', 'isReadOnly'));
    }

    public function show(Request $request, $id)
    {
        $user = Auth::user();
        $roleId = (int) ($user->id_roles ?? 0);

        if (!in_array($roleId, [1, 3], true)) {
            abort(403, 'Anda tidak memiliki akses ke detail approval.');
        }

        $requestData = RequestModel::with([
            'employes.user',
            'employes.division',
            'employes.cabang',
            'leaveType',
            'managerApprover.user',
            'ownerApprover.user',
        ])->findOrFail($id);

        $isReadOnly = ($roleId === 1);
        $canAction = ($roleId === 3) && ($requestData->status === 'pending');

        return view('management.approval.show', [
            'request' => $requestData,
            'isReadOnly' => $isReadOnly,
            'canApprove' => $canAction,
            'canReject' => $canAction,
        ]);
    }

    public function approve(Request $request, $id)
    {
        $user = Auth::user();
        $roleId = (int) ($user->id_roles ?? 0);

        // Role 1 (SuperAdmin) hanya read-only; hanya Role 3 (Management/Owner) yang bisa ACC
        if ($roleId !== 3) {
            return back()->with('error', 'Anda tidak memiliki izin untuk melakukan persetujuan final.');
        }

        $requestModel = RequestModel::with(['employes.division', 'leaveType'])->findOrFail($id);

        if ($requestModel->status !== 'pending') {
            return back()->with('error', 'Pengajuan ini sudah diproses sebelumnya.');
        }

        try {
            DB::transaction(function () use ($requestModel, $user) {
                $approverEmployeId = $user->employe->id ?? $user->id_employes;

                $requestModel->update([
                    'owner_status' => 'approved',
                    'owner_approved_by' => $approverEmployeId,
                    'owner_approved_at' => now(),
                    'status' => 'approved',
                ]);

                if ($requestModel->type === 'izin') {
                    $requestModel->refresh();
                    $this->timeOffService->applyApprovedTimeOff($requestModel);
                }
            });

            return back()->with('success', 'Pengajuan berhasil disetujui secara final.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal menyetujui pengajuan: ' . $e->getMessage());
        }
    }

    public function reject(Request $request, $id)
    {
        $user = Auth::user();
        $roleId = (int) ($user->id_roles ?? 0);

        if ($roleId !== 3) {
            return back()->with('error', 'Anda tidak memiliki izin untuk menolak pengajuan.');
        }

        $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);

        $requestModel = RequestModel::findOrFail($id);

        if ($requestModel->status !== 'pending') {
            return back()->with('error', 'Pengajuan ini sudah diproses sebelumnya.');
        }

        try {
            DB::transaction(function () use ($request, $requestModel, $user) {
                $approverEmployeId = $user->employe->id ?? $user->id_employes;
                $reason = $request->input('reason', 'Ditolak oleh Owner');

                $requestModel->update([
                    'owner_status' => 'rejected',
                    'owner_rejected_reason' => $reason,
                    'owner_approved_by' => $approverEmployeId,
                    'owner_approved_at' => now(),
                    'status' => 'rejected',
                ]);
            });

            return back()->with('success', 'Pengajuan berhasil ditolak.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal menolak pengajuan: ' . $e->getMessage());
        }
    }

    public function export(Request $request)
    {
        $user = Auth::user();
        $roleId = (int) ($user->id_roles ?? 0);

        if (!in_array($roleId, [1, 3], true)) {
            abort(403);
        }

        $currentStatus = $request->query('status', '');

        $query = RequestModel::with([
            'employes.user',
            'employes.division',
            'employes.cabang',
            'leaveType',
            'managerApprover.user',
            'ownerApprover.user',
        ])->whereIn('type', ['izin', 'lembur']);

        if ($roleId === 3) {
            $this->applyOwnerScope($query, $user);
        }

        if ($currentStatus !== '' && $currentStatus !== 'all') {
            $query->where('status', $currentStatus);
        }

        if ($request->filled('type') && $request->type !== 'all') {
            $query->where('type', $request->type);
        }

        $requests = $query->orderBy('created_at', 'desc')->get();

        $pdf = Pdf::loadView('pdf.requests-pdf', compact('requests', 'currentStatus'));
        return $pdf->stream('Laporan_Approval.pdf');
    }

    public function timeOffIndex()
    {
        return redirect()->route('management.time-off-approval.index');
    }

    public function overtimeIndex()
    {
        return redirect()->route('management.overtime-approval.index');
    }
}
