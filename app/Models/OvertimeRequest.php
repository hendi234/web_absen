<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OvertimeRequest extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'overtime_requests';

    protected $fillable = [
        'employes_id',
        'shift_id',
        'shift_type',
        'overtime_date',
        'time_start',
        'time_end',
        'overtime_duration',
        'overtime_before_minutes',
        'overtime_before_break_minutes',
        'overtime_after_minutes',
        'overtime_after_break_minutes',
        'overtime_break_minutes',
        'break_duration_minutes',
        'raw_duration_hours',
        'calculated_hours',
        'compensation_type',
        'leave_balance_id',
        'photos',
        'attachments',
        'latitude',
        'longitude',
        'location_name',
        'location_address',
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
        'overtime_date' => 'date',
        'overtime_duration' => 'decimal:2',
        'raw_duration_hours' => 'decimal:2',
        'calculated_hours' => 'decimal:2',
        'overtime_before_minutes' => 'integer',
        'overtime_before_break_minutes' => 'integer',
        'overtime_after_minutes' => 'integer',
        'overtime_after_break_minutes' => 'integer',
        'overtime_break_minutes' => 'integer',
        'break_duration_minutes' => 'integer',
        'manager_approved_at' => 'datetime',
        'hrd_approved_at' => 'datetime',
        'owner_approved_at' => 'datetime',
        'photos' => 'array',
        'attachments' => 'array',
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
    ];

    // ========== RELATIONS ==========

    public function shift()
    {
        return $this->belongsTo(Shift::class, 'shift_id');
    }

    public function leaveBalance()
    {
        return $this->belongsTo(LeaveBalance::class, 'leave_balance_id');
    }

    public function employes()
    {
        return $this->belongsTo(Employe::class, 'employes_id');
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

    public function getIsInProgressAttribute(): bool
    {
        return empty($this->time_end);
    }

    public function getCanBeApprovedAttribute(): bool
    {
        return !empty($this->time_end);
    }

    public function getOvertimeDurationFormattedAttribute(): string
    {
        if (empty($this->time_end)) {
            return 'Sedang berjalan';
        }

        $duration = (float) ($this->overtime_duration ?? 0);
        if ($duration <= 0) {
            return '-';
        }

        $totalMinutes = (int) round($duration * 60);
        $hours = intdiv($totalMinutes, 60);
        $minutes = $totalMinutes % 60;

        if ($hours > 0 && $minutes > 0) {
            return "{$hours} jam {$minutes} menit";
        }
        if ($hours > 0) {
            return "{$hours} jam";
        }

        return "{$minutes} menit";
    }

    public function getGoogleMapsLinkAttribute(): ?string
    {
        if ($this->latitude && $this->longitude) {
            return "https://www.google.com/maps?q={$this->latitude},{$this->longitude}";
        }

        return null;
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

    public function getCompensationLabelAttribute(): string
    {
        return ($this->compensation_type === 'leave')
            ? 'Overtime leave (Cuti Pengganti / Ganti Hari)'
            : 'Paid overtime (Dibayar Uang)';
    }

    public function getAttachmentUrlsAttribute(): array
    {
        $all = [];
        if (is_array($this->attachments)) {
            $all = array_merge($all, $this->attachments);
        }
        if (is_array($this->photos)) {
            $all = array_merge($all, $this->photos);
        }

        return array_values(array_unique(array_map(function ($item) {
            if (filter_var($item, FILTER_VALIDATE_URL)) {
                return $item;
            }
            return asset('storage/' . ltrim($item, '/'));
        }, $all)));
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
