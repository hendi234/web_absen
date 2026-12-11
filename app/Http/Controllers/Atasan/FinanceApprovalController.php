<?php

namespace App\Http\Controllers\Atasan;

use App\Http\Controllers\Controller;
use App\Models\Request as RequestModel;
use App\Models\Employe;
use App\Models\User;
use App\Services\ApprovalRoutingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class FinanceApprovalController extends Controller
{
    public function __construct(protected ApprovalRoutingService $routingService) {}
    /**
     * Ambil ID divisi atasan
     */
    private function getAtasanDivisionId($user)
    {
        $employe = Employe::find($user->id_employes);
        if (!$employe || !$employe->division) {
            return null;
        }
        return $employe->division->id;
    }

    /**
     * Ambil ID karyawan yang berada di divisi yang sama dengan atasan
     */
    private function getBawahanEmployeIds($atasanDivisionId, $atasanEmployeId)
    {
        $query = Employe::where('id', '!=', $atasanEmployeId);

        $query->where(function ($q) use ($atasanDivisionId, $atasanEmployeId) {
            if (Schema::hasColumn('employes', 'atasan_id')) {
                $q->orWhere('atasan_id', $atasanEmployeId);
            }

            if ($atasanDivisionId) {
                $q->orWhere(function ($divQ) use ($atasanDivisionId) {
                    $divQ->where('division_id', $atasanDivisionId)
                        ->whereHas('user', fn($uq) => $uq->where('id_roles', ApprovalRoutingService::ROLE_KARYAWAN));
                });
            }
        });

        $employeeEmployeIds = $query->pluck('id')->toArray();

        return empty($employeeEmployeIds) ? [0] : $employeeEmployeIds;
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $atasan = Employe::find($user->id_employes);

        if (!$atasan) {
            return redirect()->route('atasan.dashboard')->with('error', 'Data karyawan tidak ditemukan.');
        }

        $atasanDivisionId = $this->getAtasanDivisionId($user);
        $atasanEmployeId = $user->id_employes;

        $bawahanEmployeIds = $this->getBawahanEmployeIds($atasanDivisionId, $atasanEmployeId);

        $type = $request->get('type', 'all');
        $status = $request->get('status', 'pending');
        $search = $request->get('search', '');

        // ⭐ QUERY KHUSUS KEUANGAN (KASBON / REMBES)
        $hasCurrentApproverCol = Schema::hasColumn('requests', 'current_approver_id');
        $query = RequestModel::with(['employes'])
            ->whereIn('type', ['kas', 'reimburse']); // Tipe Keuangan

        if ($hasCurrentApproverCol) {
            $query->where(function ($q) use ($atasanEmployeId, $bawahanEmployeIds) {
                $q->where('current_approver_id', $atasanEmployeId)
                    ->orWhere(function ($legacy) use ($bawahanEmployeIds) {
                        $legacy->whereNull('current_approver_id')
                            ->whereIn('employes_id', $bawahanEmployeIds);
                    });
            });
        } else {
            $query->whereIn('employes_id', $bawahanEmployeIds);
        }

        if ($status !== 'all') {
            $query->where('manager_status', $status);
        }

        if ($type !== 'all') {
            $query->where('type', $type);
        }

        if (!empty($search)) {
            $query->whereHas('employes', function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%');
            });
        }

        $requests = $query->orderBy('created_at', 'desc')->paginate(10);

        // Hitung statistik
        $totalPending = RequestModel::where('manager_status', 'pending')->whereIn('type', ['kas', 'reimburse'])->whereIn('employes_id', $bawahanEmployeIds)->count();
        $totalApproved = RequestModel::where('manager_status', 'approved')->whereIn('type', ['kas', 'reimburse'])->whereIn('employes_id', $bawahanEmployeIds)->count();
        $totalRejected = RequestModel::where('manager_status', 'rejected')->whereIn('type', ['kas', 'reimburse'])->whereIn('employes_id', $bawahanEmployeIds)->count();
        $totalAll = $totalPending + $totalApproved + $totalRejected;

        return view('atasan.finance-approval.index', compact(
            'requests',
            'type',
            'status',
            'search',
            'totalPending',
            'totalApproved',
            'totalRejected',
            'totalAll'
        ));
    }

    public function show($id)
    {
        $user = Auth::user();
        $requestModel = RequestModel::with(['employes'])->findOrFail($id);

        // Cek akses
        $atasanDivisionId = $this->getAtasanDivisionId($user);
        $bawahanEmployeIds = $this->getBawahanEmployeIds($atasanDivisionId, $user->id_employes);

        if (!in_array($requestModel->employes_id, $bawahanEmployeIds)) {
            return redirect()->route('atasan.finance-approval.index')->with('error', 'Anda tidak memiliki akses.');
        }

        return view('atasan.finance-approval.show', compact('requestModel'));
    }

    // ⭐ APPROVE KEUANGAN (LEVEL 1)
    public function approveAjax(Request $request, $id)
    {
        try {
            $user = Auth::user();
            $atasan = Employe::with(['division', 'user'])->find($user->id_employes);
            $requestModel = RequestModel::with(['employes.division', 'employes.user'])->findOrFail($id);
            $hasCurrentApproverCol = Schema::hasColumn('requests', 'current_approver_id');

            // Cek akses
            if ($hasCurrentApproverCol && $requestModel->current_approver_id) {
                if ((int) $requestModel->current_approver_id !== (int) $user->id_employes) {
                    return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
                }
            } else {
                $atasanDivisionId = $this->getAtasanDivisionId($user);
                $bawahanEmployeIds = $this->getBawahanEmployeIds($atasanDivisionId, $user->id_employes);

                if (!in_array($requestModel->employes_id, $bawahanEmployeIds)) {
                    return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
                }
            }

            if ($requestModel->manager_status !== 'pending') {
                return response()->json(['success' => false, 'message' => 'Pengajuan sudah diproses sebelumnya.']);
            }

            $reqType = $requestModel->type === 'kas' ? 'kasbon' : 'reimbursement';
            $next = ($requestModel->employes && $atasan)
                ? $this->routingService->resolveNextApprover($requestModel->employes, $atasan, $reqType)
                : ['stage' => 'management', 'approver_employe_id' => null];

            DB::beginTransaction();

            if ($next['stage'] === 'atasan' && !empty($next['approver_employe_id'])) {
                $updateData = [
                    'manager_status' => 'pending',
                    'manager_approved_by' => $user->id_employes,
                    'manager_approved_at' => now(),
                ];
                if ($hasCurrentApproverCol) {
                    $updateData['current_approver_id'] = $next['approver_employe_id'];
                }
                $requestModel->update($updateData);
                DB::commit();

                return response()->json(['success' => true, 'message' => 'Pengajuan keuangan disetujui dan diteruskan ke atasan berikutnya.']);
            }

            // Set manager (atasan) approved, TAPI status keseluruhan TETAP PENDING
            // Karena harus masuk ke Owner dulu (ACC Final)
            $updateData = [
                'manager_status' => 'approved',
                'manager_approved_by' => $user->id_employes,
                'manager_approved_at' => now(),
            ];
            if ($hasCurrentApproverCol) {
                $updateData['current_approver_id'] = $next['approver_employe_id'] ?? null;
            }
            $requestModel->update($updateData);

            DB::commit();

            return response()->json(['success' => true, 'message' => 'Pengajuan keuangan disetujui, menunggu ACC Owner.']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    }

    // ⭐ REJECT KEUANGAN
    public function rejectAjax(Request $request, $id)
    {
        try {
            $user = Auth::user();
            $request->validate(['rejected_reason' => 'required|string|min:5']);

            $requestModel = RequestModel::findOrFail($id);

            // (Tambahkan pengecekan akses bawahan di sini jika perlu)

            DB::beginTransaction();

            $rejectData = [
                'manager_status' => 'rejected',
                'manager_rejected_reason' => $request->rejected_reason,
                'status' => 'rejected', // Jika Atasan menolak, langsung final ditolak
            ];
            if (Schema::hasColumn('requests', 'current_approver_id')) {
                $rejectData['current_approver_id'] = null;
            }
            $requestModel->update($rejectData);

            DB::commit();

            return response()->json(['success' => true, 'message' => 'Pengajuan keuangan ditolak!']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    }
}
