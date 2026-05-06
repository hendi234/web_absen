<?php

namespace App\Models;

use App\Models\Role;
use App\Models\Employe;
use App\Models\Division;
use Illuminate\Support\Facades\Storage;
use Filament\Models\Contracts\HasAvatar;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable implements HasAvatar
{
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'nip',
        'id_employes',
        'id_roles',
        'avatar_url',
        'division_id',
        'cabang_id'
    ];

    /**
     * The attributes that should be hidden.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function role()
    {
        return $this->belongsTo(Role::class, 'id_roles');
    }

    public function employe()
    {
        return $this->belongsTo(Employe::class, 'id_employes');
    }

    public function division()
    {
        return $this->belongsTo(Division::class, 'division_id');
    }

    public function cabang()
    {
        return $this->belongsTo(cabang::class, 'cabang_id');
    }

    /*
    |--------------------------------------------------------------------------
    | Filament Avatar
    |--------------------------------------------------------------------------
    */

    public function getFilamentAvatarUrl(): ?string
    {
        $avatarColumn = config('filament-edit-profile.avatar_column', 'avatar_url');

        if (! $this->$avatarColumn) {
            return null;
        }

        // 🔥 FIX Intelephense: pakai helper asset()
        return asset('storage/karyawan/' . $this->$avatarColumn);
    }

    /*
    |--------------------------------------------------------------------------
    | Role Helpers
    |--------------------------------------------------------------------------
    */

    public function isAdmin(): bool
    {
        return (int) $this->id_roles === 1;
    }

    public function isHRD(): bool
    {
        return (int) $this->id_roles === 3;
    }

    public function hasRole(string $roleName): bool
    {
        return $this->role?->name === $roleName;
    }
}
