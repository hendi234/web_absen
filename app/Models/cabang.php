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
        'address', // Tambahkan ini
    ];

    public function employes()
    {
        return $this->hasMany(Employe::class, 'cabang_id');
    }
}