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
            'name' => 'admin',
            'address' => 'admin',
        ]);
    }
}