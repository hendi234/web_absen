<?php

namespace App\Policies;

use App\Models\Request;
use App\Models\User;

class RequestPolicy
{
    /**
     * VIEW ANY
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * VIEW
     */
    public function view(User $user, Request $request): bool
    {
        // ADMIN & MANAGER bisa lihat semua
        if (in_array($user->id_roles, [1, 3])) {
            return true;
        }

        // KARYAWAN hanya lihat miliknya sendiri
        return $request->employes?->user?->id === $user->id;
    }

    /**
     * CREATE
     */
    public function create(User $user): bool
    {
        return in_array($user->id_roles, [1, 2]);
    }

    /**
     * UPDATE
     */
    public function update(User $user, Request $request): bool
    {
        // ADMIN bebas edit
        if ($user->id_roles === 1) {
            return true;
        }

        // KARYAWAN
        if ($user->id_roles === 2) {

            return $request->employes?->user?->id === $user->id

                // BELUM APPROVE MANAGER
                && $request->manager_status === 'pending'

                // BELUM APPROVE HRD
                && $request->hrd_status === 'pending';
        }

        // selain itu tidak boleh
        return false;
    }

    /**
     * DELETE
     */
    public function delete(User $user, Request $request): bool
    {
        // ADMIN
        if ($user->id_roles === 1) {
            return true;
        }

        // KARYAWAN & MANAGER
        if (in_array($user->id_roles, [2, 3])) {

            return $request->employes?->user?->id === $user->id

                // belum di approve manager
                && $request->manager_status === 'pending'

                // belum di approve hrd
                && $request->hrd_status === 'pending';
        }

        return false;
    }

    /**
     * APPROVE MANAGER
     */
    public function approveManager(User $user, Request $request): bool
        {
            return $user->id_roles === 3
                && $request->manager_status === 'pending'

                // tidak boleh approve milik sendiri
                && $request->employes?->user?->id !== $user->id;
        }

    /**
     * APPROVE HRD
     */
    public function approveHrd(User $user, Request $request): bool
    {
        return $user->id_roles === 1
            && $request->manager_status === 'approved'
            && $request->hrd_status === 'pending';
    }

    /**
     * FORCE DELETE
     */
    public function forceDelete(User $user, Request $request): bool
    {
        return $user->id_roles === 1;
    }

    /**
     * RESTORE
     */
    public function restore(User $user, Request $request): bool
    {
        return $user->id_roles === 1;
    }
}