<?php
namespace Database\Seeders;
use App\Models\Cabang;
use Illuminate\Database\Seeder;

class CabangSeeder extends Seeder
{
    public function run(): void
    {
        Cabang::create([
            'id' => 1,
            'name' => 'SMA Harapan Jaya - Cengkareng',
            'address' => 'Jl. Daan Mogot KM. 13, Jakarta Barat',
        ]);
    }
}