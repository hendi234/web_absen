<?php

namespace App\Policies;

use App\Models\Division;
use App\Models\User;

class DivisionPolicy
{
    /**
     * Lihat list divisi
     */
    public function viewAny(User $user): bool
    {
        return in_array((int) $user->id_roles, [1, 2]);
    }

    /**
     * Lihat detail divisi
     */
    public function view(User $user, Division $division): bool
    {
        return in_array((int) $user->id_roles, [1, 2]);
    }

    /**
     * Buat divisi
     */
    public function create(User $user): bool
    {
        return in_array((int) $user->id_roles, [1, 2]);
    }

    /**
     * Edit divisi
     */
    public function update(User $user, Division $division): bool
    {
        return in_array((int) $user->id_roles, [1, 2]);
    }

    /**
     * Hapus divisi
     */
    public function delete(User $user, Division $division): bool
    {
        return in_array((int) $user->id_roles, [1, 2]);
    }

    /**
     * Restore (kalau pakai soft delete)
     */
    public function restore(User $user, Division $division): bool
    {
        return in_array((int) $user->id_roles, [1, 2]);
    }

    /**
     * Force delete
     */
    public function forceDelete(User $user, Division $division): bool
    {
        return in_array((int) $user->id_roles, [1, 2]);
    }
}