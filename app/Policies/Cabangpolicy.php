<?php

namespace App\Policies;

use App\Models\Cabang;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class CabangPolicy
{
    /**
     * Lihat list cabang
     */
    public function viewAny(User $user): bool
    {
        return in_array((int) $user->id_roles, [1, 2]);
    }

    /**
     * Lihat detail cabang
     */
    public function view(User $user, Cabang $cabang): bool
    {
        return in_array((int) $user->id_roles, [1, 2]);
    }

    /**
     * Buat cabang
     */
    public function create(User $user): bool
    {
        return in_array((int) $user->id_roles, [1, 2]);
    }

    /**
     * Edit cabang
     */
    public function update(User $user, Cabang $cabang): bool
    {
        return in_array((int) $user->id_roles, [1, 2]);
    }

    /**
     * Hapus cabang
     */
    public function delete(User $user, Cabang $cabang): bool
    {
        return in_array((int) $user->id_roles, [1, 2]);
    }

    /**
     * Restore (kalau pakai soft delete)
     */
    public function restore(User $user, Cabang $cabang): bool
    {
        return in_array((int) $user->id_roles, [1, 2]);
    }

    /**
     * Force delete
     */
    public function forceDelete(User $user, Cabang $cabang): bool
    {
        return in_array((int) $user->id_roles, [1, 2]);
    }
}