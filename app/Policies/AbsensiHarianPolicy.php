<?php

namespace App\Policies;

use App\Models\AbsensiHarian;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class AbsensiHarianPolicy
{
    // Izinkan semua user yang sudah login untuk melihat daftar absensi
    public function viewAny(User $user): bool
    {
        // Semua user yang login bisa melihat
        return true;
    }

    // Izinkan semua user yang sudah login untuk melihat detail
    public function view(User $user, AbsensiHarian $absensiHarian): bool
    {
        // User bisa melihat absensi mereka sendiri atau user dengan role tertentu
        return $user->id === $absensiHarian->user_id || in_array((int) $user->id_roles, [1, 2]);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        // Hanya user dengan role tertentu yang bisa membuat (misal: role 2, 3, dst)
        // Kecualikan role 1 (admin) dari pembuatan
        return !in_array((int) $user->id_roles, [1, 2]); // Admin tidak bisa membuat
        // Atau jika ingin spesifik: return $user->id_roles === 2 || $user->id_roles === 3;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, AbsensiHarian $absensiHarian): bool
    {
        // Hanya user yang memiliki data absensi tersebut atau user dengan role tertentu
        return $user->id === $absensiHarian->user_id || in_array((int) $user->id_roles, [1, 2]);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, AbsensiHarian $absensiHarian): bool
    {
        // Hanya admin yang bisa menghapus
        return in_array((int) $user->id_roles, [1, 2]);
    }

    /**
     * Determine whether the user can delete any models.
     */
    public function deleteAny(User $user): bool
    {
        return in_array((int) $user->id_roles, [1, 2]);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, AbsensiHarian $absensiHarian): bool
    {
        return in_array((int) $user->id_roles, [1, 2]);
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, AbsensiHarian $absensiHarian): bool
    {
        return in_array((int) $user->id_roles, [1, 2]);
    }
}