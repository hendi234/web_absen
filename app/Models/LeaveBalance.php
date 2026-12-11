<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaveBalance extends Model
{
    protected $fillable = [
        'employes_id',
        'leave_type_id',
        'period_year',
        'emerge_date',
        'expired_date',
        'extended_expired_date',
        'initial_quota',
        'used_days',
        'remaining_days',
        'is_manual_first_year',
        'notes',
    ];

    protected $casts = [
        'emerge_date' => 'date',
        'expired_date' => 'date',
        'extended_expired_date' => 'date',
        'is_manual_first_year' => 'boolean',
    ];

    public function employe()
    {
        return $this->belongsTo(Employe::class, 'employes_id');
    }

    public function leaveType()
    {
        return $this->belongsTo(LeaveType::class, 'leave_type_id');
    }
}
