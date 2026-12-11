<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\Pengumuman;
use Illuminate\Support\Facades\Auth;

class PengumumanController extends Controller
{
    private function resolveUserRole($user): string
    {
        $rawRole = $user?->role?->name
            ?? (is_string($user?->role) ? $user->role : null)
            ?? $user?->role_name
            ?? 'karyawan';

        return strtolower(trim((string) $rawRole));
    }

    public function index()
    {
        $user = Auth::user();
        $userRole = $this->resolveUserRole($user);
        $userDivisionId = $user?->employe?->division_id ?? null;

        $pengumuman = Pengumuman::query()
            ->where('status_aktif', true)
            ->where(function ($query) {
                $query->whereNull('tanggal_publikasi')
                    ->orWhere('tanggal_publikasi', '<=', now());
            })
            ->where(function ($query) use ($userRole) {
                $query->whereRaw('LOWER(TRIM(target_role)) = ?', ['semua'])
                    ->orWhereRaw('LOWER(TRIM(target_role)) = ?', [$userRole]);
            })
            ->where(function ($query) use ($userDivisionId) {
                $query->whereDoesntHave('divisions');

                if ($userDivisionId) {
                    $query->orWhereHas('divisions', function ($q) use ($userDivisionId) {
                        $q->where('divisions.id', $userDivisionId);
                    });
                }
            })
            ->orderByRaw('COALESCE(tanggal_publikasi, created_at) DESC')
            ->paginate(9);

        return view('shared.pengumuman.index', compact('pengumuman'));
    }

    public function show($id)
    {
        $pengumuman = Pengumuman::with('divisions')->find($id);

        if (! $pengumuman) {
            return redirect()
                ->route('shared.pengumuman.index')
                ->with('error', 'Pengumuman tidak ditemukan.');
        }

        $user = Auth::user();
        $userRole = $this->resolveUserRole($user);
        $userDivisionId = $user?->employe?->division_id ?? null;

        $isPublished = (bool) $pengumuman->status_aktif &&
            (is_null($pengumuman->tanggal_publikasi) || $pengumuman->tanggal_publikasi->lte(now()));

        if (! $isPublished) {
            return redirect()
                ->route('shared.pengumuman.index')
                ->with('error', 'Pengumuman belum dipublikasikan atau sedang tidak aktif.');
        }

        $targetRole = strtolower(trim((string) ($pengumuman->target_role ?? 'semua')));
        $roleAllowed = ($targetRole === 'semua' || $targetRole === $userRole);

        if (! $roleAllowed) {
            return redirect()
                ->route('shared.pengumuman.index')
                ->with('error', 'Anda tidak memiliki akses untuk membuka pengumuman ini.');
        }

        $allowedDivisionIds = $pengumuman->divisions->pluck('id')->toArray();
        if (count($allowedDivisionIds) > 0 && ! in_array($userDivisionId, $allowedDivisionIds)) {
            return redirect()
                ->route('shared.pengumuman.index')
                ->with('error', 'Pengumuman ini ditujukan untuk divisi tertentu.');
        }

        return view('shared.pengumuman.show', compact('pengumuman'));
    }
}
