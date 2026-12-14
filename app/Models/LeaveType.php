<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

class LeaveType extends Model
{
    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('leave_type_ct'));
        static::deleted(fn () => Cache::forget('leave_type_ct'));
    }
    protected $fillable = [
        'code',
        'name',
        'category',
        'period_type',
        'default_quota',
        'max_days_per_request',
        'allow_half_day',
        'allow_minus',
        'carry_forward',
        'carry_forward_months',
        'requires_attachment',
        'is_visible',
        'count_dayoff',
        'notes',
    ];

    protected $casts = [
        'allow_half_day' => 'boolean',
        'allow_minus' => 'boolean',
        'carry_forward' => 'boolean',
        'requires_attachment' => 'boolean',
        'is_visible' => 'boolean',
        'count_dayoff' => 'boolean',
    ];

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_visible', true);
    }

    public function usesBalance(): bool
    {
        return $this->category === 'with_balance';
    }
}
