<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TimeOffRequest extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'time_off_requests';

    protected $fillable = [
        'employes_id',
        'leave_type_id',
        'leave_type',
        'start_date',
        'end_date',
        'total_days',
        'request_type',
        'time_start',
        'time_end',
        'sisa_cuti',
        'cuti_bersama',
        'cuti_tahunan',
        'photos',
        'reason',
        'status',
        'manager_status',
        'manager_approved_by',
        'manager_approved_at',
        'manager_rejected_reason',
        'hrd_status',
        'hrd_approved_by',
        'hrd_approved_at',
        'hrd_rejected_reason',
        'owner_status',
        'owner_approved_by',
        'owner_approved_at',
        'owner_rejected_reason',
        'current_approver_id',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'total_days' => 'decimal:2',
        'manager_approved_at' => 'datetime',
        'hrd_approved_at' => 'datetime',
        'owner_approved_at' => 'datetime',
        'photos' => 'array',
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

    public function adminApprover()
    {
        return $this->belongsTo(Employe::class, 'hrd_approved_by');
    }

    public function ownerApprover()
    {
        return $this->belongsTo(Employe::class, 'owner_approved_by');
    }

    public function currentApprover()
    {
        return $this->belongsTo(Employe::class, 'current_approver_id');
    }

    // ========== ACCESSORS & MUTATORS ADMIN (HRD) ==========

    public function getAdminStatusAttribute(): string
    {
        return $this->attributes['hrd_status'] ?? 'pending';
    }

    public function setAdminStatusAttribute($value): void
    {
        $this->attributes['hrd_status'] = $value;
    }

    public function getHrdStatusAttribute(): string
    {
        return $this->admin_status;
    }

    // ========== SCOPES ==========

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

    // ========== HELPERS ==========

    public function getRequestTypeLabelAttribute(): string
    {
        if ($this->request_type === 'half_day_before_break') {
            return 'Half Day - Before Break (0.5 hari)';
        }

        if ($this->request_type === 'half_day_after_break') {
            return 'Half Day - After Break (0.5 hari)';
        }

        if ($this->request_type === 'hourly') {
            $code = strtoupper((string) ($this->leave_type ?? optional($this->leaveType)->code ?? ''));
            if ($code === 'IDT' && !empty($this->time_start)) {
                return 'Jam Tertentu (Masuk ' . $this->time_start . ')';
            }
            if ($code === 'IPC' && !empty($this->time_end)) {
                return 'Jam Tertentu (Pulang ' . $this->time_end . ')';
            }
            if (!empty($this->time_start) && !empty($this->time_end)) {
                return 'Berdasarkan Jam (' . $this->time_start . ' - ' . $this->time_end . ')';
            }
            if (!empty($this->time_start)) {
                return 'Berdasarkan Jam (Mulai ' . $this->time_start . ')';
            }
            if (!empty($this->time_end)) {
                return 'Berdasarkan Jam (Selesai ' . $this->time_end . ')';
            }

            return 'Jam Tertentu (Izin Jam)';
        }

        return 'Full Day (1 Hari Penuh)';
    }

    public function isAnnualLeave(): bool
    {
        if ($this->leaveType) {
            return $this->leaveType->category === 'with_balance';
        }

        return in_array($this->leave_type, ['CT', 'cuti_tahunan'], true);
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
            return asset('storage/' . ltrim($photo, '/'));
        }, $this->photos);
    }

    protected static function booted(): void
    {
        static::creating(function ($model) {
            $model->status = $model->status ?? 'pending';
            $model->manager_status = $model->manager_status ?? 'pending';
            $model->hrd_status = $model->hrd_status ?? 'pending';
            $model->owner_status = $model->owner_status ?? 'pending';
        });
    }
}
