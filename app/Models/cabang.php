<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class cabang extends Model
{
    use HasFactory;

    protected $table = 'cabangs';

    protected $fillable = [
        'name',
    ];


    public function employes()
    {
        return $this->hasMany(Employe::class, 'cabang_id');
    }
}
