<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalRoute extends Model
{
    use HasFactory;

    protected $table = 'approval_routes';

    protected $guarded = ['id'];

    protected $casts = [
        'skip_intermediate' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function employe(): BelongsTo
    {
        return $this->belongsTo(Employe::class, 'employe_id');
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class, 'division_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(Employe::class, 'approver_employe_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
