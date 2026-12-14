<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Pengumuman extends Model
{
    protected $table = 'pengumuman';

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('dashboard_pengumuman_aktif'));
        static::deleted(fn () => Cache::forget('dashboard_pengumuman_aktif'));
    }

    protected $fillable = [
        'judul',
        'kategori',
        'isi',
        'target_role',
        // 'target_division_id', // DIHAPUS karena sudah pakai tabel pivot
        'gambar',
        'link_video',
        'file_pdf',
        'status_aktif',
        'tanggal_publikasi',
    ];

    protected function casts(): array
    {
        return [
            'status_aktif' => 'boolean',
            'tanggal_publikasi' => 'datetime',
        ];
    }

    // Relasi Many-to-Many ke Divisi
    public function divisions()
    {
        return $this->belongsToMany(Division::class, 'pengumuman_division', 'pengumuman_id', 'division_id');
    }
}
