<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Shift extends Model
{
    use HasFactory;

    public const SESSION_MODE_FOLLOW_DIVISION = Employe::SESSION_MODE_FOLLOW_DIVISION;
    public const SESSION_MODE_SINGLE = Employe::SESSION_MODE_SINGLE;
    public const SESSION_MODE_MULTI = Employe::SESSION_MODE_MULTI;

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
        'session_mode',
    ];

    // INI PENTING: Agar JSON hari kerja otomatis jadi array PHP
    protected $casts = [
        'pola_kerja' => 'array',
        'is_auto_overtime' => 'boolean',
        'toleransi_menit' => 'integer',
    ];

    public function getSessionModeLabelAttribute(): string
    {
        return Employe::sessionModeOptions()[$this->session_mode ?? Employe::SESSION_MODE_FOLLOW_DIVISION]
            ?? 'Ikuti Aturan Divisi';
    }
}
