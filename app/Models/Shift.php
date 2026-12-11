<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Shift extends Model
{
    use HasFactory;

    protected $table = 'shifts';

    protected $fillable = [
        'nama_shift',
        'jam_masuk',
        'jam_pulang',
        'jam_istirahat_mulai',
        'jam_istirahat_selesai',
        'pola_kerja',
        'toleransi_menit',
        'is_auto_overtime',
    ];

    // INI PENTING: Agar JSON hari kerja otomatis jadi array PHP
    protected $casts = [
        'pola_kerja' => 'array',
        'is_auto_overtime' => 'boolean',
        'toleransi_menit' => 'integer',
    ];
}
