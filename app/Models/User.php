<?php

namespace App\Models;

use App\Models\Role;
use App\Models\Employe;
use App\Models\Division;
use App\Models\Cabang;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /*
    |--------------------------------------------------------------------------
    | ROLE ID GROUPS (Single Source of Truth)
    |--------------------------------------------------------------------------
    | ID 101/105/106 adalah ID legacy yang masih diterima agar kompatibel.
    */
    public const ROLE_SUPERADMIN_IDS = [1, 101];
    public const ROLE_ADMIN_IDS      = [2];
    public const ROLE_ATASAN_IDS     = [3];
    public const ROLE_KARYAWAN_IDS   = [4];
    public const ROLE_MANAGEMENT_IDS = [5, 105];
    public const ROLE_FINANCE_IDS    = [6, 106];

    /**
     * Key permission modul yang dipakai oleh middleware `permission:*`.
     */
    public const MODULE_PERMISSION_KEYS = [
        'employees', 'master_data', 'absensi', 'requests', 'pengumuman', 'payroll',
        'system_users', 'system_logs', 'system_settings',
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'nip',
        'id_employes',
        'id_roles',
        'role_id',
        'permissions',
        'avatar_url',
        'division_id',
        'cabang_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'permissions'       => 'array',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | RELATIONSHIPS
    |--------------------------------------------------------------------------
    */

    public function role()
    {
        return $this->belongsTo(Role::class, 'id_roles');
    }

    public function getRoleIdAttribute()
    {
        return $this->id_roles ?? ($this->attributes['role_id'] ?? null);
    }

    public function setRoleIdAttribute($value)
    {
        $this->attributes['id_roles'] = $value;
        $this->attributes['role_id'] = $value;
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
        return $this->belongsTo(Cabang::class, 'cabang_id');
    }

    /*
    |--------------------------------------------------------------------------
    | PERMISSION HELPER
    |--------------------------------------------------------------------------
    */

    /**
     * Fail-closed: akses hanya diberikan jika key permission diset true secara eksplisit.
     * Pengecualian: Super Admin punya akses penuh kecuali key tersebut di-override false.
     */
    public function hasPermission(string $permissionKey): bool
    {
        $permissions = $this->permissions;
        if (is_string($permissions)) {
            $permissions = json_decode($permissions, true);
        }

        if (is_array($permissions) && array_key_exists($permissionKey, $permissions)) {
            return !empty($permissions[$permissionKey]);
        }

        return $this->isSuperAdmin();
    }

    /**
     * Preset permission modul default per role ID (tanpa key scope_*).
     * Dipakai saat membuat user baru & backfill data lama.
     * Role tanpa modul ber-permission (Atasan/Karyawan/Super Admin) menghasilkan array kosong.
     */
    public static function defaultModulePermissionsForRoleId(int $roleId): array
    {
        $keys = match (true) {
            in_array($roleId, self::ROLE_ADMIN_IDS, true)      => ['employees', 'master_data', 'absensi', 'requests', 'pengumuman', 'payroll'],
            in_array($roleId, self::ROLE_MANAGEMENT_IDS, true) => ['absensi', 'requests', 'payroll'],
            in_array($roleId, self::ROLE_FINANCE_IDS, true)    => ['payroll'],
            default => [],
        };

        if (empty($keys)) {
            return [];
        }

        $result = array_fill_keys(self::MODULE_PERMISSION_KEYS, false);
        foreach ($keys as $key) {
            $result[$key] = true;
        }

        return $result;
    }

    public function hasEmptyPermissions(): bool
    {
        $permissions = $this->permissions;
        if (is_string($permissions)) {
            $permissions = json_decode($permissions, true);
        }

        return !is_array($permissions) || empty($permissions);
    }

    /*
    |--------------------------------------------------------------------------
    | ROLE HELPERS
    |--------------------------------------------------------------------------
    */

    public function roleId(): int
    {
        return (int) ($this->id_roles ?? $this->attributes['role_id'] ?? 0);
    }

    public function hasRoleId(array $ids): bool
    {
        return in_array($this->roleId(), $ids, true);
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRoleId(self::ROLE_SUPERADMIN_IDS);
    }

    public function isAdmin(): bool
    {
        return $this->hasRoleId(self::ROLE_ADMIN_IDS);
    }

    public function isAtasan(): bool
    {
        return $this->hasRoleId(self::ROLE_ATASAN_IDS);
    }

    public function isKaryawan(): bool
    {
        return $this->hasRoleId(self::ROLE_KARYAWAN_IDS);
    }

    public function isManagement(): bool
    {
        return $this->hasRoleId(self::ROLE_MANAGEMENT_IDS);
    }

    /**
     * Nama route dashboard sesuai role (berbasis ID role). Null jika role tidak dikenal.
     */
    public function dashboardRouteName(): ?string
    {
        return match (true) {
            $this->isSuperAdmin() => 'superadmin.dashboard',
            $this->isAdmin()      => 'admin.dashboard',
            $this->isAtasan()     => 'atasan.dashboard',
            $this->isKaryawan()   => 'karyawan.dashboard',
            $this->isManagement() => 'management.dashboard',
            $this->isFinance()    => 'finance.dashboard',
            default               => null,
        };
    }

    public function isOwner(): bool
    {
        return $this->isManagement();
    }

    public function isFinance(): bool
    {
        return $this->hasRoleId(self::ROLE_FINANCE_IDS);
    }

    /*
    |--------------------------------------------------------------------------
    | AVATAR HELPER
    |--------------------------------------------------------------------------
    */
    public function getAvatarUrlAttribute($value): ?string
    {
        if ($value === null || $value === '' || $value === '0') {
            return null;
        }

        $clean = preg_replace('#^(?:storage/|karyawan/)+#', '', ltrim((string) $value, '/'));
        if ($clean === '' || !is_file(storage_path('app/public/karyawan/' . $clean))) {
            return null;
        }

        return $clean;
    }

    public function getAvatarUrl(): ?string
    {
        $clean = $this->avatar_url;
        if (empty($clean)) {
            return null;
        }

        return asset('storage/karyawan/' . $clean);
    }
}
