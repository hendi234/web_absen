<?php

namespace App\Policies;

use App\Models\Division;
use App\Models\User;

class DivisionPolicy
{
    /**
     * Helper: cek super admin
     */
    protected function isSuperAdmin(User $user): bool
    {
        return $user->id_roles === 1;
    }

    /**
     * Lihat list divisi
     */
    public function viewAny(User $user): bool
    {
        return $this->isSuperAdmin($user);
    }

    /**
     * Lihat detail divisi
     */
    public function view(User $user, Division $division): bool
    {
        return $this->isSuperAdmin($user);
    }

    /**
     * Buat divisi
     */
    public function create(User $user): bool
    {
        return $this->isSuperAdmin($user);
    }

    /**
     * Edit divisi
     */
    public function update(User $user, Division $division): bool
    {
        return $this->isSuperAdmin($user);
    }

    /**
     * Hapus divisi
     */
    public function delete(User $user, Division $division): bool
    {
        return $this->isSuperAdmin($user);
    }

    /**
     * Restore (kalau pakai soft delete)
     */
    public function restore(User $user, Division $division): bool
    {
        return $this->isSuperAdmin($user);
    }

    /**
     * Force delete
     */
    public function forceDelete(User $user, Division $division): bool
    {
        return $this->isSuperAdmin($user);
    }
}
