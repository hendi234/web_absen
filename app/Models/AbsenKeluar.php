<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class AbsenKeluar extends Model
{
    use HasFactory;
    protected $table = 'attendance_out';
    protected $guarded = ['id'];

    protected $casts = [
        'is_out_of_radius' => 'boolean',
        'is_auto_closed'   => 'boolean',
    ];

    public $timestamps = false;

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Tambahkan relasi ke Branch
    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function dailyAttendance()
    {
        return $this->belongsTo(AbsensiHarian::class, 'daily_attendance_id');
    }
}