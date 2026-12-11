<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\Employe;
use App\Models\OvertimeRequest;
use App\Models\Shift;
use App\Services\ApprovalRoutingService;
use App\Services\OvertimeService;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class OvertimeController extends Controller
{
    public function __construct(
        protected OvertimeService $overtimeService,
        protected ?ApprovalRoutingService $routingService = null
    ) {
        $this->routingService = $this->routingService ?? app(ApprovalRoutingService::class);
    }

    public function index(HttpRequest $request)
    {
        $employe = $this->resolveEmploye(Auth::user());

        if (!$employe) {
            return view('shared.overtime.index', [
                'requests' => collect(),
                'overtimes' => collect(),
                'totalApprovedHours' => 0,
            ]);
        }

        $query = OvertimeRequest::with(['employes', 'shift'])
            ->where('employes_id', $employe->id);

        if ($request->filled('start_date')) {
            $query->whereDate('overtime_date', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('overtime_date', '<=', $request->end_date);
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('compensation_type') && $request->compensation_type !== 'all') {
            $query->where('compensation_type', $request->compensation_type);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('reason', 'LIKE', "%{$search}%");
            });
        }

        $requests = $query->latest('overtime_date')->paginate(15);
        $overtimes = $requests;

        $totalApprovedHours = (float) OvertimeRequest::where('employes_id', $employe->id)
            ->where('status', 'approved')
            ->sum(DB::raw('COALESCE(NULLIF(calculated_hours, 0), overtime_duration)'));

        return view('shared.overtime.index', compact(
            'requests',
            'overtimes',
            'totalApprovedHours'
        ));
    }

    public function create()
    {
        $employe = $this->resolveEmploye(Auth::user());
        if (!$employe) {
            return redirect()->route('shared.overtime.index')->with('error', 'Data karyawan tidak ditemukan.');
        }

        $shifts = Shift::orderBy('nama_shift')->get();
        $currentShift = $employe->shift;

        return view('shared.overtime.create', compact('employe', 'shifts', 'currentShift'));
    }

    public function store(HttpRequest $request)
    {
        $user = Auth::user();
        $employe = $this->resolveEmploye($user);

        if (!$employe) {
            return back()->withInput()->with('error', 'Data karyawan tidak ditemukan.');
        }

        $validated = $request->validate([
            'overtime_date' => ['required', 'date'],
            'shift_type' => ['required', 'string', 'in:workday,dayoff'],
            'shift_id' => ['nullable', 'exists:shifts,id'],
            'time_start' => ['nullable', 'required_if:shift_type,dayoff', 'string'],
            'time_end' => ['nullable', 'required_if:shift_type,dayoff', 'string'],
            'break_duration_minutes' => ['nullable', 'integer', 'min:0'],
            'overtime_before_minutes' => ['nullable', 'integer', 'min:0'],
            'overtime_before_break_minutes' => ['nullable', 'integer', 'min:0'],
            'overtime_after_minutes' => ['nullable', 'integer', 'min:0'],
            'overtime_after_break_minutes' => ['nullable', 'integer', 'min:0'],
            'overtime_break_minutes' => ['nullable', 'integer', 'min:0'],
            'compensation_type' => ['required', 'string', 'in:paid,leave'],
            'reason' => ['required', 'string', 'max:200'],
            'attachment_files' => ['nullable', 'array', 'max:5'],
            'attachment_files.*' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf,xlsx,xls,doc,docx,csv,txt,ppt,pptx', 'max:10240'],
        ]);

        // Hitung durasi dan rounding lembur sesuai aturan OvertimeService (mulai 30 menit, pembulatan ke bawah 0.5 jam)
        $calc = $this->overtimeService->calculateOvertimeDuration($validated);

        if (($calc['calculated_hours'] ?? 0) <= 0) {
            return back()
                ->withInput()
                ->with('error', 'Durasi lembur bersih minimal 30 menit (setelah dikurangi waktu istirahat).');
        }

        // Upload lampiran file jika ada
        $attachments = [];
        if ($request->hasFile('attachment_files')) {
            foreach ($request->file('attachment_files') as $file) {
                if ($file && $file->isValid()) {
                    $attachments[] = $file->store('overtime/attachments', 'public');
                }
            }
        }

        // Tentukan rute awal berdasarkan ApprovalRoutingService
        $initialRoute = $this->routingService->resolveInitialApprover($employe, 'overtime');
        $stage = $initialRoute['stage'] ?? 'atasan';
        $approverEmployeId = $initialRoute['approver_employe_id'] ?? null;
        $ownerScope = $initialRoute['owner_scope'] ?? null;

        $roleId = (int) ($user->id_roles ?? $user->role_id ?? 4);
        $isBdDivision = (bool) ($employe->division?->is_bd ?? false);
        $isLeader = in_array($roleId, [1, 2, 3], true);

        $managerStatus = 'pending';
        $managerApprovedAt = null;
        if ($stage === 'management' || $ownerScope === 'bd' || $isBdDivision || ($isLeader && $stage !== 'atasan')) {
            $managerStatus = 'approved';
            $managerApprovedAt = now();
        }

        $data = [
            'employes_id' => $employe->id,
            'shift_id' => $validated['shift_id'] ?? $employe->shift_id,
            'shift_type' => $validated['shift_type'],
            'overtime_date' => $validated['overtime_date'],
            'time_start' => $validated['shift_type'] === 'dayoff' ? ($validated['time_start'] ?? null) : null,
            'time_end' => $validated['shift_type'] === 'dayoff' ? ($validated['time_end'] ?? null) : null,
            'overtime_duration' => $calc['calculated_hours'],
            'calculated_hours' => $calc['calculated_hours'],
            'raw_duration_hours' => $calc['raw_duration_hours'],
            'overtime_before_minutes' => $validated['overtime_before_minutes'] ?? 0,
            'overtime_before_break_minutes' => $validated['overtime_before_break_minutes'] ?? 0,
            'overtime_after_minutes' => $validated['overtime_after_minutes'] ?? 0,
            'overtime_after_break_minutes' => $validated['overtime_after_break_minutes'] ?? 0,
            'overtime_break_minutes' => $validated['overtime_break_minutes'] ?? 0,
            'break_duration_minutes' => $validated['break_duration_minutes'] ?? 0,
            'compensation_type' => $validated['compensation_type'],
            'reason' => $validated['reason'],
            'attachments' => !empty($attachments) ? $attachments : null,
            'status' => 'pending',
            'manager_status' => $managerStatus,
            'manager_approved_at' => $managerApprovedAt,
            'owner_status' => 'pending',
            'hrd_status' => 'pending',
        ];

        if (Schema::hasColumn('overtime_requests', 'current_approver_id')) {
            $data['current_approver_id'] = $approverEmployeId;
        }

        if (Schema::hasColumn('overtime_requests', 'owner_scope') && !empty($ownerScope)) {
            $data['owner_scope'] = $ownerScope;
        }

        OvertimeRequest::create($data);

        return redirect()
            ->route('shared.overtime.index')
            ->with('success', 'Pengajuan lembur berhasil dibuat dan sedang menunggu persetujuan.');
    }

    public function show(int $id)
    {
        $employe = $this->resolveEmploye(Auth::user());
        if (!$employe) {
            abort(404);
        }

        $overtimeRequest = OvertimeRequest::with(['employes.division', 'shift', 'managerApprover', 'ownerApprover'])
            ->where('employes_id', $employe->id)
            ->findOrFail($id);

        return view('shared.overtime.show', compact('overtimeRequest'));
    }

    public function destroy(int $id)
    {
        $employe = $this->resolveEmploye(Auth::user());
        if (!$employe) {
            return back()->with('error', 'Data karyawan tidak ditemukan.');
        }

        $overtimeRequest = OvertimeRequest::where('employes_id', $employe->id)->findOrFail($id);

        if ($overtimeRequest->status !== 'pending') {
            return back()->with('error', 'Pengajuan lembur sudah diproses, tidak dapat dibatalkan.');
        }

        if (is_array($overtimeRequest->attachments)) {
            foreach ($overtimeRequest->attachments as $file) {
                Storage::disk('public')->delete($file);
            }
        }

        $overtimeRequest->delete();

        return redirect()->route('shared.overtime.index')
            ->with('success', 'Pengajuan lembur berhasil dibatalkan.');
    }

    protected function resolveEmploye($user): ?Employe
    {
        if (!$user) {
            return null;
        }

        $employeId = $user->id_employes ?? $user->employe_id ?? null;
        return $user->employe ?? ($employeId ? Employe::with(['division', 'shift'])->find($employeId) : null);
    }
}
