<?php

namespace App\Models;

use App\Traits\AuditedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Employe extends Model
{
    use HasFactory, AuditedBy, SoftDeletes;

    public const SESSION_MODE_FOLLOW_DIVISION = 'follow_division';
    public const SESSION_MODE_SINGLE = 'single';
    public const SESSION_MODE_MULTI = 'multi';

    public const SESSION_MODES = [
        self::SESSION_MODE_FOLLOW_DIVISION,
        self::SESSION_MODE_SINGLE,
        self::SESSION_MODE_MULTI,
    ];

    protected $table = 'employes';

    // Karena pakai guarded id, semua kolom lain (termasuk shift_id, session_mode & face_descriptor)
    // otomatis bisa diisi (mass assignable) tanpa perlu $fillable.
    protected $guarded = ['id'];

    // Memastikan tipe data dibaca sebagai boolean
    protected $casts = [
        'is_office_bound' => 'boolean',
    ];

    public static function sessionModeOptions(): array
    {
        return [
            self::SESSION_MODE_FOLLOW_DIVISION => 'Ikuti Aturan Divisi',
            self::SESSION_MODE_SINGLE          => '1x Masuk - Pulang (Reguler)',
            self::SESSION_MODE_MULTI           => 'Multi-Sesi / Berkali-kali',
        ];
    }

    public function getSessionModeLabelAttribute(): string
    {
        return self::sessionModeOptions()[$this->session_mode ?? self::SESSION_MODE_FOLLOW_DIVISION]
            ?? 'Ikuti Aturan Divisi';
    }

    public function user()
    {
        return $this->hasOne(User::class, 'id_employes');
    }

    public function division()
    {
        return $this->belongsTo(Division::class, 'division_id');
    }

    public function cabang()
    {
        return $this->belongsTo(Cabang::class, 'cabang_id');
    }

    /**
     * TAMBAHAN BARU: Relasi ke tabel Shift
     * Karyawan Lapangan boleh saja shift_id-nya null (kosong)
     */
    public function shift()
    {
        return $this->belongsTo(Shift::class, 'shift_id');
    }

    public function leaveBalances()
    {
        return $this->hasMany(LeaveBalance::class, 'employes_id');
    }

    public function atasan()
    {
        return $this->belongsTo(Employe::class, 'atasan_id');
    }

    public function bawahan()
    {
        return $this->hasMany(Employe::class, 'atasan_id');
    }

    public function approvalRoutes()
    {
        return $this->hasMany(ApprovalRoute::class, 'employe_id');
    }
}
