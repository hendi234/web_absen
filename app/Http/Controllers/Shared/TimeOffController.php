<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\Employe;
use App\Models\LeaveType;
use App\Models\TimeOffRequest;
use App\Services\ApprovalRoutingService;
use App\Services\TimeOffService;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class TimeOffController extends Controller
{
    public function __construct(
        protected TimeOffService $timeOffService,
        protected ?ApprovalRoutingService $routingService = null
    ) {
        $this->routingService = $this->routingService ?? app(ApprovalRoutingService::class);
    }

    public function index(HttpRequest $request)
    {
        $employe = $this->resolveEmploye(Auth::user());

        if (!$employe) {
            return view('shared.time-off.index', [
                'requests' => collect(),
                'annualBalance' => null,
                'sisaCuti' => 0,
            ]);
        }

        $query = TimeOffRequest::with(['employes', 'leaveType'])
            ->where('employes_id', $employe->id);

        if ($request->filled('start_date')) {
            $query->whereDate('start_date', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('end_date', '<=', $request->end_date);
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('reason', 'LIKE', "%{$search}%")
                    ->orWhere('leave_type', 'LIKE', "%{$search}%")
                    ->orWhereHas('leaveType', function ($lt) use ($search) {
                        $lt->where('name', 'LIKE', "%{$search}%")
                            ->orWhere('code', 'LIKE', "%{$search}%");
                    });
            });
        }

        $requests = $query->latest()->paginate(15);

        $ctType = LeaveType::where('code', 'CT')->first();
        $annualBalance = $ctType ? $this->timeOffService->getActiveBalance($employe, $ctType) : null;
        $sisaCuti = $annualBalance ? (int) floor($annualBalance->remaining_days) : 0;

        return view('shared.time-off.index', compact('requests', 'annualBalance', 'sisaCuti'));
    }

    public function create()
    {
        $employe = $this->resolveEmploye(Auth::user());
        $groupedLeaveTypes = $this->timeOffService->getAvailableTypesForUser($employe);

        $annualBalance = null;
        $sisaCuti = 0;

        if ($employe) {
            $ctType = LeaveType::where('code', 'CT')->first();
            if ($ctType) {
                $annualBalance = $this->timeOffService->getActiveBalance($employe, $ctType);
                $sisaCuti = $annualBalance ? (int) floor($annualBalance->remaining_days) : 0;
            }
        }

        return view('shared.time-off.create', compact('groupedLeaveTypes', 'annualBalance', 'sisaCuti'));
    }

    public function store(HttpRequest $request)
    {
        $user = Auth::user();
        $employe = $this->resolveEmploye($user);

        if (!$employe) {
            return back()->withInput()->with('error', 'Data karyawan tidak ditemukan.');
        }

        $validated = $request->validate([
            'leave_type_id' => ['required', 'exists:leave_types,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'request_type' => ['nullable', 'string', 'in:full_day,half_day_before_break,half_day_after_break,hourly'],
            'time_start' => ['nullable', 'string'],
            'time_end' => ['nullable', 'string'],
            'reason' => ['required', 'string'],
            'photos' => ['nullable'],
            'attachment_files.*' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf,webp', 'max:10240'],
        ]);

        $leaveType = LeaveType::findOrFail($validated['leave_type_id']);
        $code = strtoupper((string) ($leaveType->code ?? ''));

        if ($code === 'IDT' && empty(trim((string) $request->input('time_start')))) {
            throw ValidationException::withMessages([
                'time_start' => ['Jam masuk kerja wajib diisi untuk Izin Datang Terlambat (IDT).'],
            ]);
        }

        if ($code === 'IPC' && empty(trim((string) $request->input('time_end')))) {
            throw ValidationException::withMessages([
                'time_end' => ['Jam pulang kerja wajib diisi untuk Izin Pulang Cepat (IPC).'],
            ]);
        }

        $requestType = $validated['request_type'] ?? 'full_day';
        if (in_array($code, ['IDT', 'IPC'], true) && $requestType === 'full_day') {
            $requestType = 'hourly';
        }

        if ($requestType !== 'full_day' || empty($validated['end_date'])) {
            $validated['end_date'] = $validated['start_date'];
        }

        [$timeStart, $timeEnd] = $this->normalizeHourlyTimes(
            $code,
            $request->input('time_start'),
            $request->input('time_end')
        );

        $photos = $this->collectPhotos($request);

        try {
            $check = $this->timeOffService->validateRequest(
                $employe,
                $leaveType,
                $validated['start_date'],
                $validated['end_date'],
                !empty($photos),
                $requestType
            );
        } catch (ValidationException $e) {
            $this->deleteStoredPhotos($photos);
            throw $e;
        } catch (\Throwable $e) {
            $this->deleteStoredPhotos($photos);
            return back()->withInput()->with('error', $e->getMessage());
        }

        $totalDays = $check['total_days'] ?? $this->timeOffService->calculateDays(
            $validated['start_date'],
            $validated['end_date'],
            $leaveType,
            $requestType
        );

        $sisaCutiSnapshot = null;
        if ($leaveType->category === 'with_balance') {
            $sisaCutiSnapshot = isset($check['available_days'])
                ? (int) floor((float) $check['available_days'])
                : ($check['balance'] ? (int) floor((float) $check['balance']->remaining_days) : 0);
        }

        $initialRoute = $this->routingService->resolveInitialApprover($employe, 'time_off');

        $data = [
            'employes_id' => $employe->id,
            'leave_type_id' => $leaveType->id,
            'leave_type' => $leaveType->code,
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'total_days' => $totalDays,
            'request_type' => $requestType,
            'time_start' => $timeStart,
            'time_end' => $timeEnd,
            'sisa_cuti' => $sisaCutiSnapshot,
            'photos' => !empty($photos) ? $photos : null,
            'reason' => $validated['reason'],
            'status' => 'pending',
            'manager_status' => 'pending',
            'hrd_status' => 'pending',
            'owner_status' => 'pending',
        ];

        if (Schema::hasColumn('time_off_requests', 'current_approver_id')) {
            $data['current_approver_id'] = $initialRoute['approver_employe_id'] ?? null;
        }

        if (Schema::hasColumn('time_off_requests', 'owner_scope') && !empty($initialRoute['owner_scope'])) {
            $data['owner_scope'] = $initialRoute['owner_scope'];
        }

        TimeOffRequest::create($data);

        return redirect()
            ->route('shared.time-off.index')
            ->with('success', 'Pengajuan Time Off berhasil dikirim!');
    }

    public function show(int $id)
    {
        $employe = $this->resolveEmploye(Auth::user());
        if (!$employe) {
            abort(404);
        }

        $timeOffRequest = TimeOffRequest::with(['employes', 'leaveType'])
            ->where('employes_id', $employe->id)
            ->findOrFail($id);

        return view('shared.time-off.show', compact('timeOffRequest'));
    }

    public function edit(int $id)
    {
        $employe = $this->resolveEmploye(Auth::user());
        if (!$employe) {
            return redirect()->route('shared.time-off.index')->with('error', 'Data karyawan tidak ditemukan.');
        }

        $timeOffRequest = TimeOffRequest::with('leaveType')
            ->where('employes_id', $employe->id)
            ->findOrFail($id);

        if ($timeOffRequest->status !== 'pending') {
            return redirect()->route('shared.time-off.index')
                ->with('error', 'Pengajuan sudah diproses, tidak dapat diedit.');
        }

        $groupedLeaveTypes = $this->timeOffService->getAvailableTypesForUser($employe);
        $ctType = LeaveType::where('code', 'CT')->first();
        $annualBalance = $ctType ? $this->timeOffService->getActiveBalance($employe, $ctType) : null;
        $sisaCuti = $annualBalance ? (int) floor($annualBalance->remaining_days) : 0;

        return view('shared.time-off.edit', compact(
            'timeOffRequest',
            'groupedLeaveTypes',
            'annualBalance',
            'sisaCuti'
        ));
    }

    public function update(HttpRequest $request, int $id)
    {
        $employe = $this->resolveEmploye(Auth::user());
        if (!$employe) {
            return back()->withInput()->with('error', 'Data karyawan tidak ditemukan.');
        }

        $timeOffRequest = TimeOffRequest::where('employes_id', $employe->id)->findOrFail($id);

        if ($timeOffRequest->status !== 'pending') {
            return back()->with('error', 'Pengajuan sudah diproses, tidak dapat diedit.');
        }

        $validated = $request->validate([
            'leave_type_id' => ['required', 'exists:leave_types,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'request_type' => ['nullable', 'string', 'in:full_day,half_day_before_break,half_day_after_break,hourly'],
            'time_start' => ['nullable', 'string'],
            'time_end' => ['nullable', 'string'],
            'reason' => ['required', 'string'],
            'delete_photos' => ['nullable', 'string'],
            'photos' => ['nullable'],
            'attachment_files.*' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf,webp', 'max:10240'],
        ]);

        $leaveType = LeaveType::findOrFail($validated['leave_type_id']);
        $code = strtoupper((string) ($leaveType->code ?? ''));

        if ($code === 'IDT' && empty(trim((string) $request->input('time_start')))) {
            throw ValidationException::withMessages([
                'time_start' => ['Jam masuk kerja wajib diisi untuk Izin Datang Terlambat (IDT).'],
            ]);
        }

        if ($code === 'IPC' && empty(trim((string) $request->input('time_end')))) {
            throw ValidationException::withMessages([
                'time_end' => ['Jam pulang kerja wajib diisi untuk Izin Pulang Cepat (IPC).'],
            ]);
        }

        $requestType = $validated['request_type'] ?? ($timeOffRequest->request_type ?? 'full_day');
        if (in_array($code, ['IDT', 'IPC'], true) && $requestType === 'full_day') {
            $requestType = 'hourly';
        }

        if ($requestType !== 'full_day' || empty($validated['end_date'])) {
            $validated['end_date'] = $validated['start_date'];
        }

        [$timeStart, $timeEnd] = $this->normalizeHourlyTimes(
            $code,
            $request->input('time_start'),
            $request->input('time_end')
        );

        $currentPhotos = is_array($timeOffRequest->photos) ? $timeOffRequest->photos : [];
        $photosToDeleteLater = [];

        if ($request->filled('delete_photos')) {
            $deleteIndexes = json_decode($request->delete_photos, true);
            if (is_array($deleteIndexes)) {
                foreach ($deleteIndexes as $index) {
                    if (is_int($index) || (is_string($index) && ctype_digit($index))) {
                        $idx = (int) $index;
                        if (isset($currentPhotos[$idx])) {
                            $photosToDeleteLater[] = $currentPhotos[$idx];
                            unset($currentPhotos[$idx]);
                        }
                    }
                }
                $currentPhotos = array_values($currentPhotos);
            }
        }

        $newPhotos = $this->collectPhotos($request);
        $mergedPhotos = !empty($newPhotos) ? array_merge($currentPhotos, $newPhotos) : $currentPhotos;

        try {
            $check = $this->timeOffService->validateRequest(
                $employe,
                $leaveType,
                $validated['start_date'],
                $validated['end_date'],
                !empty($mergedPhotos),
                $requestType
            );
        } catch (ValidationException $e) {
            $this->deleteStoredPhotos($newPhotos);
            throw $e;
        } catch (\Throwable $e) {
            $this->deleteStoredPhotos($newPhotos);
            return back()->withInput()->with('error', $e->getMessage());
        }

        $this->deleteStoredPhotos($photosToDeleteLater);

        $totalDays = $check['total_days'] ?? $this->timeOffService->calculateDays(
            $validated['start_date'],
            $validated['end_date'],
            $leaveType,
            $requestType
        );

        $sisaCutiSnapshot = null;
        if ($leaveType->category === 'with_balance') {
            $sisaCutiSnapshot = isset($check['available_days'])
                ? (int) floor((float) $check['available_days'])
                : ($check['balance'] ? (int) floor((float) $check['balance']->remaining_days) : 0);
        }

        $initialRoute = $this->routingService->resolveInitialApprover($employe, 'time_off');

        $updatePayload = [
            'leave_type_id' => $leaveType->id,
            'leave_type' => $leaveType->code,
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'total_days' => $totalDays,
            'request_type' => $requestType,
            'time_start' => $timeStart,
            'time_end' => $timeEnd,
            'sisa_cuti' => $sisaCutiSnapshot,
            'photos' => !empty($mergedPhotos) ? $mergedPhotos : null,
            'reason' => $validated['reason'],
        ];

        if (Schema::hasColumn('time_off_requests', 'current_approver_id')) {
            $updatePayload['current_approver_id'] = $initialRoute['approver_employe_id'] ?? null;
        }

        $timeOffRequest->update($updatePayload);

        return redirect()
            ->route('shared.time-off.index')
            ->with('success', 'Pengajuan Time Off berhasil diperbarui!');
    }

    public function destroy(int $id)
    {
        $employe = $this->resolveEmploye(Auth::user());
        if (!$employe) {
            return back()->with('error', 'Data karyawan tidak ditemukan.');
        }

        $timeOffRequest = TimeOffRequest::where('employes_id', $employe->id)->findOrFail($id);

        if ($timeOffRequest->status !== 'pending') {
            return back()->with('error', 'Pengajuan sudah diproses, tidak dapat dihapus.');
        }

        if (is_array($timeOffRequest->photos)) {
            $this->deleteStoredPhotos($timeOffRequest->photos);
        }

        $timeOffRequest->delete();

        return redirect()
            ->route('shared.time-off.index')
            ->with('success', 'Pengajuan Time Off berhasil dihapus!');
    }

    /**
     * IDT cukup menyimpan time_start (jam masuk kerja),
     * IPC cukup menyimpan time_end (jam pulang kerja).
     */
    protected function normalizeHourlyTimes(string $code, mixed $rawStart, mixed $rawEnd): array
    {
        $start = is_string($rawStart) && trim($rawStart) !== '' ? trim($rawStart) : null;
        $end = is_string($rawEnd) && trim($rawEnd) !== '' ? trim($rawEnd) : null;

        if ($code === 'IDT') {
            return [$start, null];
        }

        if ($code === 'IPC') {
            return [null, $end];
        }

        return [null, null];
    }

    protected function collectPhotos(HttpRequest $request): array
    {
        $photos = [];

        if ($request->filled('photos')) {
            $rawPhotos = $request->input('photos');
            $jsonString = is_array($rawPhotos) ? json_encode($rawPhotos) : (string) $rawPhotos;

            if ($jsonString !== '' && $jsonString !== '[]' && $jsonString !== 'null') {
                $photos = array_merge($photos, $this->processBase64Photos($jsonString));
            }
        }

        if ($request->hasFile('attachment_files')) {
            foreach ($request->file('attachment_files') as $file) {
                if ($file && $file->isValid()) {
                    $photos[] = $file->store('requests/time-off', 'public');
                }
            }
        }

        return $photos;
    }

    protected function deleteStoredPhotos(array $paths): void
    {
        foreach ($paths as $path) {
            if (is_string($path) && trim($path) !== '') {
                Storage::disk('public')->delete(ltrim($path, '/'));
            }
        }
    }

    protected function processBase64Photos(string $photosInput): array
    {
        $photosArray = json_decode($photosInput, true);
        $savedPhotos = [];

        if (!empty($photosArray) && is_array($photosArray)) {
            foreach ($photosArray as $base64Photo) {
                if (!is_string($base64Photo)) {
                    continue;
                }

                if (preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,/i', $base64Photo, $matches)) {
                    $ext = strtolower($matches[1]) === 'jpeg' ? 'jpg' : strtolower($matches[1]);
                    $payload = preg_replace('/^data:image\/[a-zA-Z0-9+.-]+;base64,/i', '', $base64Photo);
                    $imageData = base64_decode($payload, true);

                    if ($imageData !== false && strlen($imageData) > 0) {
                        $fileName = 'request_photos/' . uniqid('req_', true) . '.' . $ext;
                        Storage::disk('public')->put($fileName, $imageData);
                        $savedPhotos[] = $fileName;
                    }
                }
            }
        }

        return $savedPhotos;
    }

    protected function resolveEmploye(?\App\Models\User $user): ?Employe
    {
        if (!$user) {
            return null;
        }

        return $user->employe ?? Employe::with('division')->find($user->id_employes);
    }
}
