<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\ApprovalRoute;
use App\Models\Division;
use App\Models\Employe;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class ApprovalRouteController extends Controller
{
    public const REQUEST_TYPES = [
        'all' => 'Semua Pengajuan',
        'time_off' => 'Time Off (Cuti / Izin)',
        'overtime' => 'Lembur (Overtime)',
        'reimbursement' => 'Reimbursement',
        'kasbon' => 'Kasbon',
    ];

    public function index(Request $request)
    {
        $query = ApprovalRoute::with(['employe.user', 'employe.division', 'division', 'approver.user']);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('notes', 'LIKE', "%{$search}%")
                    ->orWhereHas('employe', function ($eq) use ($search) {
                        $eq->where('name', 'LIKE', "%{$search}%")
                            ->orWhere('nip', 'LIKE', "%{$search}%")
                            ->orWhereHas('user', fn($uq) => $uq->where('name', 'LIKE', "%{$search}%"));
                    })
                    ->orWhereHas('division', fn($dq) => $dq->where('name', 'LIKE', "%{$search}%"))
                    ->orWhereHas('approver', function ($aq) use ($search) {
                        $aq->where('name', 'LIKE', "%{$search}%")
                            ->orWhere('nip', 'LIKE', "%{$search}%")
                            ->orWhereHas('user', fn($uq) => $uq->where('name', 'LIKE', "%{$search}%"));
                    });
            });
        }

        if ($type = trim((string) $request->input('request_type'))) {
            $query->where('request_type', $type);
        }

        $routes = $query->latest()->paginate(15)->withQueryString();
        $requestTypes = self::REQUEST_TYPES;

        return view('superadmin.approval-routes.index', compact('routes', 'requestTypes'));
    }

    public function create()
    {
        $employes = $this->getEmployesForForm();
        $divisions = Division::orderBy('name')->get();
        $approvers = $this->getApproversForForm();
        $requestTypes = self::REQUEST_TYPES;

        return view('superadmin.approval-routes.create', compact('employes', 'divisions', 'approvers', 'requestTypes'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateRoute($request);

        $route = ApprovalRoute::create($validated);
        $this->recordAuditLog('CREATE_APPROVAL_ROUTE', $route, null, $route->toArray());

        return redirect()
            ->route('superadmin.approval-routes.index')
            ->with('success', 'Custom rute persetujuan berhasil ditambahkan.');
    }

    public function edit(ApprovalRoute $approvalRoute)
    {
        $employes = $this->getEmployesForForm();
        $divisions = Division::orderBy('name')->get();
        $approvers = $this->getApproversForForm();
        $requestTypes = self::REQUEST_TYPES;

        return view('superadmin.approval-routes.edit', compact('approvalRoute', 'employes', 'divisions', 'approvers', 'requestTypes'));
    }

    public function update(Request $request, ApprovalRoute $approvalRoute)
    {
        $validated = $this->validateRoute($request);
        $oldValues = $approvalRoute->toArray();

        $approvalRoute->update($validated);
        $this->recordAuditLog('UPDATE_APPROVAL_ROUTE', $approvalRoute, $oldValues, $approvalRoute->fresh()->toArray());

        return redirect()
            ->route('superadmin.approval-routes.index')
            ->with('success', 'Custom rute persetujuan berhasil diperbarui.');
    }

    public function toggle(ApprovalRoute $approvalRoute)
    {
        $oldValues = ['is_active' => $approvalRoute->is_active];
        $approvalRoute->update(['is_active' => !$approvalRoute->is_active]);

        $this->recordAuditLog('TOGGLE_APPROVAL_ROUTE', $approvalRoute, $oldValues, ['is_active' => $approvalRoute->is_active]);

        return redirect()
            ->route('superadmin.approval-routes.index')
            ->with('success', 'Status rute persetujuan berhasil diubah.');
    }

    public function destroy(ApprovalRoute $approvalRoute)
    {
        $oldValues = $approvalRoute->toArray();
        $approvalRoute->delete();

        $this->recordAuditLog('DELETE_APPROVAL_ROUTE', $approvalRoute, $oldValues, null);

        return redirect()
            ->route('superadmin.approval-routes.index')
            ->with('success', 'Custom rute persetujuan berhasil dihapus.');
    }

    protected function validateRoute(Request $request): array
    {
        $scopeType = $request->input('scope_type', 'employe');
        $targetType = $request->input('target_type', 'employe');

        $validated = $request->validate([
            'scope_type' => ['required', Rule::in(['employe', 'division'])],
            'employe_id' => [
                Rule::requiredIf($scopeType === 'employe'),
                'nullable',
                'exists:employes,id',
            ],
            'division_id' => [
                Rule::requiredIf($scopeType === 'division'),
                'nullable',
                'exists:divisions,id',
            ],
            'request_type' => ['required', Rule::in(array_keys(self::REQUEST_TYPES))],
            'target_type' => ['required', Rule::in(['employe', 'owner_utama', 'owner_bd', 'management'])],
            'approver_employe_id' => [
                Rule::requiredIf($targetType === 'employe'),
                'nullable',
                'exists:employes,id',
            ],
            'skip_intermediate' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'employe_id.required' => 'Silakan pilih atau ketik nama karyawan pengaju.',
            'division_id.required' => 'Silakan pilih divisi pengaju.',
            'approver_employe_id.required' => 'Silakan pilih atau ketik nama approver tujuan.',
        ]);

        if (
            $scopeType === 'employe'
            && $targetType === 'employe'
            && (int) ($validated['employe_id'] ?? 0) === (int) ($validated['approver_employe_id'] ?? 0)
        ) {
            back()
                ->withErrors(['approver_employe_id' => 'Approver tujuan tidak boleh sama dengan karyawan pengaju.'])
                ->withInput()
                ->throwResponse();
        }

        return [
            'employe_id' => $scopeType === 'employe' ? (int) $validated['employe_id'] : null,
            'division_id' => $scopeType === 'division' ? (int) $validated['division_id'] : null,
            'request_type' => $validated['request_type'],
            'target_type' => $targetType,
            'approver_employe_id' => !empty($validated['approver_employe_id'])
                ? (int) $validated['approver_employe_id']
                : null,
            'skip_intermediate' => $request->boolean('skip_intermediate'),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
            'notes' => $validated['notes'] ?? null,
        ];
    }

    protected function getEmployesForForm()
    {
        return Employe::with(['user', 'division'])
            ->orderBy('name')
            ->get();
    }

    protected function getApproversForForm()
    {
        return Employe::with(['user', 'division'])
            ->whereHas('user', fn($q) => $q->whereIn('id_roles', [3, 5]))
            ->orderBy('name')
            ->get();
    }

    protected function recordAuditLog(string $action, ApprovalRoute $route, ?array $oldValues, ?array $newValues): void
    {
        $description = sprintf(
            '%s #%d (employe_id=%s, division_id=%s, request_type=%s, target_type=%s, approver_employe_id=%s)',
            $action,
            $route->id ?? 0,
            $route->employe_id ?? '-',
            $route->division_id ?? '-',
            $route->request_type ?? '-',
            $route->target_type ?? '-',
            $route->approver_employe_id ?? '-'
        );

        Log::info("AUDIT_LOG [{$action}]", [
            'user_id' => Auth::id(),
            'description' => $description,
            'old_values' => $oldValues,
            'new_values' => $newValues,
        ]);

        if (!Schema::hasTable('audit_logs')) {
            return;
        }

        try {
            $columns = Schema::getColumnListing('audit_logs');
            $payload = array_filter([
                'user_id' => Auth::id(),
                'action' => $action,
                'model' => ApprovalRoute::class,
                'auditable_type' => ApprovalRoute::class,
                'model_id' => $route->id,
                'auditable_id' => $route->id,
                'description' => $description,
                'old_values' => $oldValues ? json_encode($oldValues) : null,
                'new_values' => $newValues ? json_encode($newValues) : null,
                'ip_address' => request()->ip(),
                'created_at' => now(),
                'updated_at' => now(),
            ], fn($key) => in_array($key, $columns, true), ARRAY_FILTER_USE_KEY);

            if (!empty($payload)) {
                DB::table('audit_logs')->insert($payload);
            }
        } catch (\Throwable $e) {
            Log::warning('Gagal menulis ke tabel audit_logs: ' . $e->getMessage());
        }
    }
}
