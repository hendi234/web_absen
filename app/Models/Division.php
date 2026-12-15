<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\Cache;

class Division extends Model
{
    use HasFactory;

    protected $table = 'divisions';

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('rekap_division_options'));
        static::deleted(fn () => Cache::forget('rekap_division_options'));
    }

    /**
     * The attributes that are mass assignable.
     * TAMBAHKAN 'is_lapangan' DI SINI
     */
    protected $fillable = [
        'name',
        'is_lapangan',
        'is_bd',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'is_lapangan' => 'boolean',
        'is_bd' => 'boolean',
    ];

    // Relasi ke Employe
    public function employes()
    {
        return $this->hasMany(Employe::class, 'division_id');
    }
}
