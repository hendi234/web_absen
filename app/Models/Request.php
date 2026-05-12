<?php

namespace App\Models;

use App\Models\Employe;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Request extends Model
{
    use HasFactory;

    /*
    |--------------------------------------------------------------------------
    | TABLE
    |--------------------------------------------------------------------------
    */

    protected $table = 'requests';

    /*
    |--------------------------------------------------------------------------
    | FILLABLE
    |--------------------------------------------------------------------------
    */

    protected $fillable = [

        /*
        |--------------------------------------------------------------------------
        | EMPLOYE
        |--------------------------------------------------------------------------
        */

        'employes_id',

        /*
        |--------------------------------------------------------------------------
        | TYPE
        |--------------------------------------------------------------------------
        */

        'type',

        /*
        |--------------------------------------------------------------------------
        | IZIN
        |--------------------------------------------------------------------------
        */

        'leave_type',

        // TAMBAHAN INI
        'cuti_bersama',
        'cuti_tahunan',
        'sisa_cuti',

        /*
        |--------------------------------------------------------------------------
        | DATE
        |--------------------------------------------------------------------------
        */

        'start_date',
        'end_date',

        /*
        |--------------------------------------------------------------------------
        | TIME
        |--------------------------------------------------------------------------
        */

        'time_start',
        'time_end',

        /*
        |--------------------------------------------------------------------------
        | LEMBUR
        |--------------------------------------------------------------------------
        */

        'overtime_date',
        'overtime_duration',

        /*
        |--------------------------------------------------------------------------
        | KAS
        |--------------------------------------------------------------------------
        */

        'amount',
        'transaction_date',
        'kas_category',

        /*
        |--------------------------------------------------------------------------
        | REASON
        |--------------------------------------------------------------------------
        */

        'reason',

        /*
        |--------------------------------------------------------------------------
        | FINAL STATUS
        |--------------------------------------------------------------------------
        */

        'status',

        /*
        |--------------------------------------------------------------------------
        | MANAGER APPROVAL
        |--------------------------------------------------------------------------
        */

        'manager_status',
        'manager_approved_by',
        'manager_approved_at',
        'manager_rejected_reason',

        /*
        |--------------------------------------------------------------------------
        | HRD APPROVAL
        |--------------------------------------------------------------------------
        */

        'hrd_status',
        'hrd_approved_by',
        'hrd_approved_at',
        'hrd_rejected_reason',
    ];

    /*
    |--------------------------------------------------------------------------
    | CASTS
    |--------------------------------------------------------------------------
    */

    protected $casts = [

        'start_date' => 'date',
        'end_date' => 'date',

        'overtime_date' => 'date',
        'transaction_date' => 'date',

        'manager_approved_at' => 'datetime',
        'hrd_approved_at' => 'datetime',
    ];

    /*
    |--------------------------------------------------------------------------
    | RELATIONS
    |--------------------------------------------------------------------------
    */

    /*
    |--------------------------------------------------------------------------
    | PEMBUAT REQUEST
    |--------------------------------------------------------------------------
    */

    public function employes()
    {
        return $this->belongsTo(Employe::class, 'employes_id');
    }

    /*
    |--------------------------------------------------------------------------
    | APPROVER MANAGER
    |--------------------------------------------------------------------------
    */

    public function managerApprover()
    {
        return $this->belongsTo(
            Employe::class,
            'manager_approved_by'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | APPROVER HRD
    |--------------------------------------------------------------------------
    */

    public function hrdApprover()
    {
        return $this->belongsTo(
            Employe::class,
            'hrd_approved_by'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | SCOPES
    |--------------------------------------------------------------------------
    */

    public function scopeIzin(Builder $query)
    {
        return $query->where('type', 'izin');
    }

    public function scopeLembur(Builder $query)
    {
        return $query->where('type', 'lembur');
    }

    public function scopeKas(Builder $query)
    {
        return $query->where('type', 'kas');
    }

    /*
    |--------------------------------------------------------------------------
    | FINAL STATUS
    |--------------------------------------------------------------------------
    */

    public function scopePending(Builder $query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeApproved(Builder $query)
    {
        return $query->where('status', 'approved');
    }

    public function scopeRejected(Builder $query)
    {
        return $query->where('status', 'rejected');
    }

    /*
    |--------------------------------------------------------------------------
    | MANAGER STATUS
    |--------------------------------------------------------------------------
    */

    public function scopeManagerPending(Builder $query)
    {
        return $query->where('manager_status', 'pending');
    }

    public function scopeManagerApproved(Builder $query)
    {
        return $query->where('manager_status', 'approved');
    }

    public function scopeManagerRejected(Builder $query)
    {
        return $query->where('manager_status', 'rejected');
    }

    /*
    |--------------------------------------------------------------------------
    | HRD STATUS
    |--------------------------------------------------------------------------
    */

    public function scopeHrdPending(Builder $query)
    {
        return $query->where('hrd_status', 'pending');
    }

    public function scopeHrdApproved(Builder $query)
    {
        return $query->where('hrd_status', 'approved');
    }

    public function scopeHrdRejected(Builder $query)
    {
        return $query->where('hrd_status', 'rejected');
    }

    /*
    |--------------------------------------------------------------------------
    | TYPE HELPERS
    |--------------------------------------------------------------------------
    */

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

    /*
    |--------------------------------------------------------------------------
    | FINAL STATUS HELPERS
    |--------------------------------------------------------------------------
    */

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

    /*
    |--------------------------------------------------------------------------
    | MANAGER STATUS HELPERS
    |--------------------------------------------------------------------------
    */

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

    /*
    |--------------------------------------------------------------------------
    | HRD STATUS HELPERS
    |--------------------------------------------------------------------------
    */

    public function isHrdPending(): bool
    {
        return $this->hrd_status === 'pending';
    }

    public function isHrdApproved(): bool
    {
        return $this->hrd_status === 'approved';
    }

    public function isHrdRejected(): bool
    {
        return $this->hrd_status === 'rejected';
    }

    /*
    |--------------------------------------------------------------------------
    | APPROVAL FLOW HELPERS
    |--------------------------------------------------------------------------
    */

    public function canBeApprovedByManager(): bool
    {
        return
            $this->manager_status === 'pending'
            &&
            $this->status === 'pending';
    }

    public function canBeApprovedByHrd(): bool
    {
        return
            $this->manager_status === 'approved'
            &&
            $this->hrd_status === 'pending'
            &&
            $this->status === 'pending';
    }

    /*
    |--------------------------------------------------------------------------
    | STATUS LABELS
    |--------------------------------------------------------------------------
    */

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

    public function getHrdStatusLabelAttribute(): string
    {
        return match ($this->hrd_status) {

            'pending' => '⏳ Pending HRD',
            'approved' => '✅ Approved HRD',
            'rejected' => '❌ Rejected HRD',

            default => '-',
        };
    }
}