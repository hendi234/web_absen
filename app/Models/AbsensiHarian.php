<?php

namespace App\Models;

use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Branch;

class AbsensiHarian extends Model
{
    use HasFactory;

    protected $table = 'daily_attendance';

    protected $fillable = [
        'user_id',
        'branch_id',
        'tanggal',
        'id_attendance_in',
        'id_attendance_out',
        'work_time',
        'desc',
        'status',
        'is_out_of_radius',
        'approval_status',
        'approved_by',
        'approved_at',
        'rejection_reason',
        'updated_by',
        'is_terlambat',
        'menit_terlambat',
        'is_pulang_cepat',
        'menit_pulang_cepat',
    ];

    protected $casts = [
        'status' => 'boolean',
        'is_terlambat' => 'boolean',
        'is_pulang_cepat' => 'boolean',
        'is_out_of_radius' => 'boolean',
        'approved_at' => 'datetime',
    ];

    protected static function booted()
    {
        static::updating(function ($model) {
            $user = Auth::user();
            if ($user && in_array((int) $user->id_roles, [1, 2])) {
                $model->updated_by = $user->id;
            }
        });

        static::deleting(function ($absensi) {
            $absensi->absenMasuks()->delete();
            $absensi->absenKeluars()->delete();

            if ($absensi->id_attendance_in) {
                AbsenMasuk::where('id', $absensi->id_attendance_in)->delete();
            }
            if ($absensi->id_attendance_out) {
                AbsenKeluar::where('id', $absensi->id_attendance_out)->delete();
            }
        });
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function getUpdatedNameAttribute()
    {
        return $this->updatedBy?->name ?? '-';
    }

    // Relasi absen masuk
    public function absenMasuk()
    {
        return $this->belongsTo(AbsenMasuk::class, 'id_attendance_in');
    }

    // Relasi absen keluar
    public function absenKeluar()
    {
        return $this->belongsTo(AbsenKeluar::class, 'id_attendance_out');
    }

    // Relasi seluruh sesi absen masuk pada hari ini (multi-sesi)
    public function absenMasuks(): HasMany
    {
        return $this->hasMany(AbsenMasuk::class, 'daily_attendance_id')
            ->orderBy('time_attendance')
            ->orderBy('id');
    }

    // Relasi seluruh sesi absen keluar pada hari ini (multi-sesi)
    public function absenKeluars(): HasMany
    {
        return $this->hasMany(AbsenKeluar::class, 'daily_attendance_id')
            ->orderBy('time_attendance')
            ->orderBy('id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class, 'branch_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Scope kehadiran sah: hanya absensi berstatus approved (atau null untuk data lama).
     * Status pending & rejected tidak dihitung hadir di Dashboard.
     */
    public function scopeApprovedAttendance($query)
    {
        return $query->where(function ($q) {
            $q->where('approval_status', 'approved')
                ->orWhereNull('approval_status');
        });
    }

    public function getUserAttribute()
    {
        $directUser = $this->getRelationValue('user');
        if ($directUser) {
            return $directUser;
        }

        if ($this->relationLoaded('absenMasuk') && $this->getRelation('absenMasuk')) {
            $inUser = $this->getRelation('absenMasuk')->getRelationValue('user');
            if ($inUser) {
                return $inUser;
            }
        }

        if ($this->relationLoaded('absenKeluar') && $this->getRelation('absenKeluar')) {
            return $this->getRelation('absenKeluar')->getRelationValue('user');
        }

        return $this->absenMasuk?->user ?? $this->absenKeluar?->user;
    }
}
