<?php

namespace App\Models;

use App\Models\Employe;
use App\Models\LeaveType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Request extends Model
{
    use HasFactory;

    protected $table = 'requests';

    protected $fillable = [
        'employes_id',
        'type',
        'leave_type',
        'leave_type_id',
        'cuti_bersama',
        'cuti_tahunan',
        'sisa_cuti',
        'start_date',
        'end_date',
        'time_start',
        'time_end',
        'overtime_date',
        'overtime_duration',
        'photos',
        'latitude',
        'longitude',
        'location_name',
        'location_address',
        'amount',
        'transaction_date',
        'kas_category',
        'reason',
        'status',
        // Manager Approval
        'manager_status',
        'manager_approved_by',
        'manager_approved_at',
        'manager_rejected_reason',
        // ⭐ ADMIN = HRD (tetap pakai kolom hrd_* di database)
        'hrd_status',        // ini akan kita akses sebagai admin_status
        'hrd_approved_by',   // ini akan kita akses sebagai admin_approved_by
        'hrd_approved_at',   // ini akan kita akses sebagai admin_approved_at
        'hrd_rejected_reason', // ini akan kita akses sebagai admin_rejected_reason
        // Owner Approval
        'owner_status',
        'owner_approved_by',
        'owner_approved_at',
        'owner_rejected_reason',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'overtime_date' => 'date',
        'transaction_date' => 'date',
        'manager_approved_at' => 'datetime',
        'hrd_approved_at' => 'datetime',  // tetap hrd_approved_at
        'owner_approved_at' => 'datetime',
        'photos' => 'array',
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
    ];

    // ========== RELATIONS ==========

    public function employes()
    {
        return $this->belongsTo(Employe::class, 'employes_id');
    }

    public function leaveType()
    {
        return $this->belongsTo(LeaveType::class, 'leave_type_id');
    }

    public function managerApprover()
    {
        return $this->belongsTo(Employe::class, 'manager_approved_by');
    }

    // ⭐ ADMIN APPROVER = pakai hrd_approved_by di database
    public function adminApprover()
    {
        return $this->belongsTo(Employe::class, 'hrd_approved_by');
    }

    public function ownerApprover()
    {
        return $this->belongsTo(Employe::class, 'owner_approved_by');
    }

    // ========== ACCESSORS ==========

    // ⭐ Ambil status admin dari kolom hrd_status
    public function getAdminStatusAttribute()
    {
        return $this->attributes['hrd_status'] ?? 'pending';
    }

    public function getAdminApprovedByAttribute()
    {
        return $this->attributes['hrd_approved_by'] ?? null;
    }

    public function getAdminApprovedAtAttribute()
    {
        return $this->attributes['hrd_approved_at'] ?? null;
    }

    public function getAdminRejectedReasonAttribute()
    {
        return $this->attributes['hrd_rejected_reason'] ?? null;
    }

    // ========== MUTATORS ==========

    // ⭐ Set status admin ke kolom hrd_status
    public function setAdminStatusAttribute($value)
    {
        $this->attributes['hrd_status'] = $value;
    }

    public function setAdminApprovedByAttribute($value)
    {
        $this->attributes['hrd_approved_by'] = $value;
    }

    public function setAdminApprovedAtAttribute($value)
    {
        $this->attributes['hrd_approved_at'] = $value;
    }

    public function setAdminRejectedReasonAttribute($value)
    {
        $this->attributes['hrd_rejected_reason'] = $value;
    }

    // ========== SCOPES ==========

    public function scopeIzin(Builder $query): Builder
    {
        return $query->where('type', 'izin');
    }

    public function scopeLembur(Builder $query): Builder
    {
        return $query->where('type', 'lembur');
    }

    public function scopeKas(Builder $query): Builder
    {
        return $query->where('type', 'kas');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', 'approved');
    }

    public function scopeRejected(Builder $query): Builder
    {
        return $query->where('status', 'rejected');
    }

    public function scopeManagerPending(Builder $query): Builder
    {
        return $query->where('manager_status', 'pending');
    }

    public function scopeManagerApproved(Builder $query): Builder
    {
        return $query->where('manager_status', 'approved');
    }

    public function scopeManagerRejected(Builder $query): Builder
    {
        return $query->where('manager_status', 'rejected');
    }

    // ⭐ ADMIN = pakai kolom hrd_status di database
    public function scopeAdminPending(Builder $query): Builder
    {
        return $query->where('hrd_status', 'pending');
    }

    public function scopeAdminApproved(Builder $query): Builder
    {
        return $query->where('hrd_status', 'approved');
    }

    public function scopeAdminRejected(Builder $query): Builder
    {
        return $query->where('hrd_status', 'rejected');
    }

    public function scopeOwnerPending(Builder $query): Builder
    {
        return $query->where('owner_status', 'pending');
    }

    public function scopeOwnerApproved(Builder $query): Builder
    {
        return $query->where('owner_status', 'approved');
    }

    public function scopeOwnerRejected(Builder $query): Builder
    {
        return $query->where('owner_status', 'rejected');
    }

    // ========== TYPE HELPERS ==========

    public function isIzin(): bool
    {
        return $this->type === 'izin';
    }

    public function isLembur(): bool
    {
        return $this->type === 'lembur';
    }

    public function isKas(): bool
    {
        return $this->type === 'kas';
    }

    public function isAnnualLeave(): bool
    {
        if ($this->leaveType) {
            return $this->leaveType->category === 'with_balance';
        }

        return in_array($this->leave_type, ['CT', 'cuti_tahunan'], true);
    }

    public function isWithoutBalanceLeave(): bool
    {
        if ($this->leaveType) {
            return in_array($this->leaveType->category, ['without_balance', 'government_special'], true);
        }

        return in_array($this->leave_type, [
            'UL',
            'SDS',
            'IDT',
            'IPC',
            'CMLKO',
            'CMALK',
            'CKALK',
            'CBALK',
            'CKMLK',
            'CKM1LK',
            'CIKMLK',
            'Load',
        ], true);
    }

    // ========== STATUS HELPERS ==========

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    // ========== MANAGER STATUS HELPERS ==========

    public function isManagerPending(): bool
    {
        return $this->manager_status === 'pending';
    }

    public function isManagerApproved(): bool
    {
        return $this->manager_status === 'approved';
    }

    public function isManagerRejected(): bool
    {
        return $this->manager_status === 'rejected';
    }

    // ========== ADMIN (HRD) STATUS HELPERS ==========
    // ⭐ ADMIN = pakai kolom hrd_status

    public function isAdminPending(): bool
    {
        return $this->hrd_status === 'pending';
    }

    public function isAdminApproved(): bool
    {
        return $this->hrd_status === 'approved';
    }

    public function isAdminRejected(): bool
    {
        return $this->hrd_status === 'rejected';
    }

    // ========== HRD STATUS HELPERS (ALIAS) ==========
    // Tambahan method dengan nama hrd untuk kompatibilitas dengan template PDF

    public function isHrdPending(): bool
    {
        return $this->isAdminPending();
    }

    public function isHrdApproved(): bool
    {
        return $this->isAdminApproved();
    }

    public function isHrdRejected(): bool
    {
        return $this->isAdminRejected();
    }

    public function getHrdStatusAttribute()
    {
        return $this->admin_status;
    }

    // ========== OWNER STATUS HELPERS ==========

    public function isOwnerPending(): bool
    {
        return $this->owner_status === 'pending' || $this->owner_status === null;
    }

    public function isOwnerApproved(): bool
    {
        return $this->owner_status === 'approved';
    }

    public function isOwnerRejected(): bool
    {
        return $this->owner_status === 'rejected';
    }

    // ========== APPROVAL CHECKS ==========

    public function canBeApprovedByManager(): bool
    {
        return $this->manager_status === 'pending' && $this->status === 'pending';
    }

    // ⭐ ADMIN = pakai kolom hrd_status
    public function canBeApprovedByAdmin(): bool
    {
        return $this->manager_status === 'approved' && $this->hrd_status === 'pending' && $this->status === 'pending';
    }

    public function canBeApprovedByOwner(): bool
    {
        return $this->hrd_status === 'approved' && $this->isOwnerPending();
    }

    // ========== STATUS LABELS ==========

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'pending' => '⏳ Pending',
            'approved' => '✅ Approved',
            'rejected' => '❌ Rejected',
            default => '-',
        };
    }

    public function getManagerStatusLabelAttribute(): string
    {
        return match ($this->manager_status) {
            'pending' => '⏳ Pending Manager',
            'approved' => '✅ Approved Manager',
            'rejected' => '❌ Rejected Manager',
            default => '-',
        };
    }

    // ⭐ ADMIN = pakai kolom hrd_status
    public function getAdminStatusLabelAttribute(): string
    {
        return match ($this->hrd_status) {
            'pending' => '⏳ Pending Admin',
            'approved' => '✅ Disetujui Admin',
            'rejected' => '❌ Ditolak Admin',
            default => '-',
        };
    }

    public function getOwnerStatusLabelAttribute(): string
    {
        return match ($this->owner_status) {
            'approved' => '✅ Disetujui Owner',
            'rejected' => '❌ Ditolak Owner',
            default    => '⏳ Pending Owner',
        };
    }

    public function getOwnerStatusColorAttribute(): string
    {
        return match ($this->owner_status) {
            'approved' => 'indigo',
            'rejected' => 'rose',
            default    => 'purple',
        };
    }

    public function getOwnerStatusBadgeAttribute(): string
    {
        return match ($this->owner_status) {
            'approved' => 'bg-indigo-100 text-indigo-700',
            'rejected' => 'bg-rose-100 text-rose-700',
            default    => 'bg-purple-100 text-purple-700',
        };
    }

    public function getOwnerStatusIconAttribute(): string
    {
        return match ($this->owner_status) {
            'approved' => 'verified',
            'rejected' => 'block',
            default    => 'hourglass_top',
        };
    }

    // ========== PHOTO HELPERS ==========

    public function getFirstPhotoUrlAttribute(): ?string
    {
        if (!$this->photos || !is_array($this->photos) || empty($this->photos)) {
            return null;
        }

        $firstPhoto = $this->photos[0] ?? null;

        if ($firstPhoto && filter_var($firstPhoto, FILTER_VALIDATE_URL)) {
            return $firstPhoto;
        }

        return $firstPhoto ? asset('storage/' . $firstPhoto) : null;
    }

    public function getPhotoUrlsAttribute(): array
    {
        if (!$this->photos || !is_array($this->photos)) {
            return [];
        }

        return array_map(function ($photo) {
            if (filter_var($photo, FILTER_VALIDATE_URL)) {
                return $photo;
            }
            return asset('storage/' . $photo);
        }, $this->photos);
    }

    public function hasPhotos(): bool
    {
        return !empty($this->photos) && is_array($this->photos) && count($this->photos) > 0;
    }

    public function getPhotosCountAttribute(): int
    {
        return $this->hasPhotos() ? count($this->photos) : 0;
    }

    // ========== LOCATION HELPERS ==========

    public function getGoogleMapsLinkAttribute(): ?string
    {
        if ($this->latitude && $this->longitude) {
            return "https://www.google.com/maps?q={$this->latitude},{$this->longitude}";
        }
        return null;
    }

    public function getLocationDisplayAttribute(): string
    {
        if ($this->location_name) {
            return $this->location_name;
        }

        if ($this->location_address) {
            return $this->location_address;
        }

        if ($this->latitude && $this->longitude) {
            return "{$this->latitude}, {$this->longitude}";
        }

        return '-';
    }

    public function hasLocation(): bool
    {
        return !empty($this->latitude) && !empty($this->longitude);
    }

    public function getFormattedLeaveTypeAttribute(): string
    {
        if ($this->leaveType) {
            return "{$this->leaveType->name} ({$this->leaveType->code})";
        }

        if (!$this->leave_type) return '-';

        $mapping = [
            'CT' => 'Cuti Tahunan (CT)',
            'UL' => 'Unpaid Leave (UL)',
            'SDS' => 'Sakit dengan Surat Dokter (SDS)',
            'IDT' => 'Izin Datang Terlambat (IDT)',
            'IPC' => 'Izin Pulang Cepat (IPC)',
            'CMLKO' => 'Cuti Menikah Luar Kota (CMLKO)',
            'CMALK' => 'Cuti Menikahkan Anak Luar Kota (CMALK)',
            'CKALK' => 'Cuti Khitanan Anak Luar Kota (CKALK)',
            'CBALK' => 'Cuti Baptis Anak Luar Kota (CBALK)',
            'CKMLK' => 'Cuti Keluarga Meninggal Luar Kota (CKMLK)',
            'CKM1LK' => 'Cuti Keluarga Meninggal dalam 1 Rumah Luar Kota (CKM1LK)',
            'CIKMLK' => 'Cuti Istri Melahirkan / Keguguran Luar Kota (CIKMLK)',
            'Load' => 'Loading (Load)',
            'cuti_tahunan' => 'Cuti Tahunan',
            'cuti_bersama' => 'Cuti Bersama',
            'sakit' => 'Sakit',
            'tidak_masuk' => 'Tidak Masuk Kantor',
            'dinas' => 'Dinas',
            'pulang_cepat' => 'Pulang Cepat',
            'terlambat' => 'Terlambat',
            'off_bulanan' => 'Off Bulanan',
            'lain_lain' => 'Lain-lain',
        ];

        return $mapping[$this->leave_type] ?? ucwords(str_replace('_', ' ', $this->leave_type));
    }

    // ========== ADDITIONAL HELPER FOR OVERTIME ==========

    public function getOvertimeDurationFormattedAttribute(): string
    {
        if (!$this->overtime_duration) return '-';

        $hours = floor($this->overtime_duration);
        $minutes = round(($this->overtime_duration - $hours) * 60);

        if ($hours > 0 && $minutes > 0) {
            return "{$hours} jam {$minutes} menit";
        } elseif ($hours > 0) {
            return "{$hours} jam";
        } else {
            return "{$minutes} menit";
        }
    }

    public function getOvertimeDateFormattedAttribute(): string
    {
        if (!$this->overtime_date) return '-';
        return $this->overtime_date->translatedFormat('d F Y');
    }

    // =========================================================
    // 🔥 BOOTED - Set default status
    // =========================================================
    protected static function booted()
    {
        static::creating(function ($request) {
            $request->manager_status = $request->manager_status ?? 'pending';
            $request->hrd_status     = $request->hrd_status ?? 'pending'; // tetap hrd_status
            $request->owner_status   = $request->owner_status ?? 'pending';
            $request->status         = $request->status ?? 'pending';
        });
    }
}
