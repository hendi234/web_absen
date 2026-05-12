<?php

namespace Database\Seeders;

use App\Models\Employe;
use Illuminate\Database\Seeder;

class EmployeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Employe::create([
            'id' => 1,
            'nip' => '1234',
            'name' => 'Admin',
            'avatar' => 'default.png', // Sesuaikan dengan nama file default Anda
            'email' => 'admin@gmail.com',
            'position' => 'Administrator',
            'education' => 'S1',
            'join_date' => '2023-01-01',
            'division_id' => 1, 
            'cabang_id' => 1,   // Tambahkan jika kolom ini required di migration
            'created_by' => 1,
        ]);
    }
}