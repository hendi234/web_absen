<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * 1 = Super Admin, 2 = Admin, 3 = Atasan, 4 = Karyawan
     */
    public function run(): void
    {
        DB::table('roles')->upsert([
            ['id' => 1, 'name' => 'Super Admin', 'desc' => 'Super Administrator role'],
            ['id' => 2, 'name' => 'Admin', 'desc' => 'Administrator role'],
            ['id' => 3, 'name' => 'Atasan', 'desc' => 'Atasan role'],
            ['id' => 4, 'name' => 'Karyawan', 'desc' => 'Karyawan role'],
        ], ['id'], ['name', 'desc']);
    }
}
