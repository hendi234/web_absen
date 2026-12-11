<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Cabang extends Model
{
    use HasFactory;

    protected $table = 'cabangs';

    protected $fillable = [
        'name',
        'address',
        'timezone',
        'latitude',      // Tambahan untuk Geofencing
        'longitude',     // Tambahan untuk Geofencing
        'radius_meter',  // Tambahan untuk Geofencing (default 100 meter)
    ];

    public function getLatAttribute()
    {
        return $this->latitude;
    }

    public function getLngAttribute()
    {
        return $this->longitude;
    }

    public function getRadiusAttribute()
    {
        return $this->radius_meter;
    }

    public function setLatAttribute($value)
    {
        $this->attributes['latitude'] = $value;
    }

    public function setLngAttribute($value)
    {
        $this->attributes['longitude'] = $value;
    }

    public function setRadiusAttribute($value)
    {
        $this->attributes['radius_meter'] = $value;
    }

    public function employes()
    {
        return $this->hasMany(Employe::class, 'cabang_id');
    }
}
