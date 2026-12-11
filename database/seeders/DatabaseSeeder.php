<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Division;
use App\Models\Role;
use App\Models\Employe;
use App\Models\Cabang; // Tambahkan Cabang kalau ada

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Jalankan Master Data Seeder dulu
        $this->call([
            RoleSeeder::class,
            DivisionSeeder::class,
            CabangSeeder::class, // Panggil seeder cabang jika ada
            EmployeSeeder::class,
            LeaveTypeSeeder::class,
        ]);

        // 2. Ambil data pendukung untuk User Admin
        $roleAdmin = Role::where('id', 2)->orWhere('name', 'Admin')->orWhere('name', 'admin')->first();
        $division  = Division::first();
        $employe   = Employe::first();
        $cabang    = Cabang::first();

        // 3. Buat User Admin
        User::create([
            'name' => 'Admin',
            'nip' => '1234',
            'email' => 'admin@gmail.com',
            'password' => Hash::make('12345678'),
            // 'role' => 'admin',  <-- HAPUS baris ini, sudah tidak ada di migration
            'division_id' => $division?->id,
            'id_employes' => $employe?->id,
            'id_roles'    => $roleAdmin?->id ?? 2, // ID 2 untuk Admin
            'cabang_id'   => $cabang?->id,
            'avatar_url'  => 'default.png',
        ]);
    }
}