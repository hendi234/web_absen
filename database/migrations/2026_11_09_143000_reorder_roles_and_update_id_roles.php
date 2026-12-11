<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Mapping baru:
     * 1 = Super Admin (sebelumnya Owner ID 4)
     * 2 = Admin (sebelumnya Admin ID 1)
     * 3 = Atasan (tetap ID 3)
     * 4 = Karyawan (sebelumnya Karyawan ID 2)
     */
    public function up(): void
    {
        // 1. Nonaktifkan foreign key checks untuk perubahan ID relasi
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        // 2. Petakan ke ID perantara (temporary) untuk menghindari duplikasi primary key
        // 1 (Admin lama) -> 102
        // 2 (Karyawan lama) -> 104
        // 3 (Atasan lama) -> 103
        // 4 (Owner lama) -> 101
        DB::table('roles')->where('id', 1)->update(['id' => 102]);
        DB::table('roles')->where('id', 2)->update(['id' => 104]);
        DB::table('roles')->where('id', 3)->update(['id' => 103]);
        DB::table('roles')->where('id', 4)->update(['id' => 101]);

        DB::table('users')->where('id_roles', 1)->update(['id_roles' => 102]);
        DB::table('users')->where('id_roles', 2)->update(['id_roles' => 104]);
        DB::table('users')->where('id_roles', 3)->update(['id_roles' => 103]);
        DB::table('users')->where('id_roles', 4)->update(['id_roles' => 101]);

        // 3. Petakan kembali ID perantara ke ID baru dan perbarui nama role
        // ID 1: Super Admin (menggantikan Owner)
        if (DB::table('roles')->where('id', 101)->exists()) {
            DB::table('roles')->where('id', 101)->update([
                'id' => 1,
                'name' => 'Super Admin',
                'desc' => 'Super Administrator role',
            ]);
        } else {
            DB::table('roles')->updateOrInsert(['id' => 1], [
                'name' => 'Super Admin',
                'desc' => 'Super Administrator role',
            ]);
        }

        // ID 2: Admin
        if (DB::table('roles')->where('id', 102)->exists()) {
            DB::table('roles')->where('id', 102)->update([
                'id' => 2,
                'name' => 'Admin',
                'desc' => 'Administrator role',
            ]);
        } else {
            DB::table('roles')->updateOrInsert(['id' => 2], [
                'name' => 'Admin',
                'desc' => 'Administrator role',
            ]);
        }

        // ID 3: Atasan
        if (DB::table('roles')->where('id', 103)->exists()) {
            DB::table('roles')->where('id', 103)->update([
                'id' => 3,
                'name' => 'Atasan',
                'desc' => 'Atasan role',
            ]);
        } else {
            DB::table('roles')->updateOrInsert(['id' => 3], [
                'name' => 'Atasan',
                'desc' => 'Atasan role',
            ]);
        }

        // ID 4: Karyawan
        if (DB::table('roles')->where('id', 104)->exists()) {
            DB::table('roles')->where('id', 104)->update([
                'id' => 4,
                'name' => 'Karyawan',
                'desc' => 'Karyawan role',
            ]);
        } else {
            DB::table('roles')->updateOrInsert(['id' => 4], [
                'name' => 'Karyawan',
                'desc' => 'Karyawan role',
            ]);
        }

        // 4. Update tabel users sesuai ID baru
        DB::table('users')->where('id_roles', 101)->update(['id_roles' => 1]);
        DB::table('users')->where('id_roles', 102)->update(['id_roles' => 2]);
        DB::table('users')->where('id_roles', 103)->update(['id_roles' => 3]);
        DB::table('users')->where('id_roles', 104)->update(['id_roles' => 4]);

        // 5. Ubah default kolom id_roles di tabel users menjadi 4 (Karyawan)
        if (Schema::hasColumn('users', 'id_roles')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedBigInteger('id_roles')->default(4)->change();
            });
        }

        // 6. Aktifkan kembali foreign key checks
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        // Kembalikan ke temporary
        DB::table('roles')->where('id', 1)->update(['id' => 101]);
        DB::table('roles')->where('id', 2)->update(['id' => 102]);
        DB::table('roles')->where('id', 3)->update(['id' => 103]);
        DB::table('roles')->where('id', 4)->update(['id' => 104]);

        DB::table('users')->where('id_roles', 1)->update(['id_roles' => 101]);
        DB::table('users')->where('id_roles', 2)->update(['id_roles' => 102]);
        DB::table('users')->where('id_roles', 3)->update(['id_roles' => 103]);
        DB::table('users')->where('id_roles', 4)->update(['id_roles' => 104]);

        // Kembalikan ke mapping lama
        // 102 -> 1 (Admin)
        // 104 -> 2 (Karyawan)
        // 103 -> 3 (Atasan)
        // 101 -> 4 (Owner)
        DB::table('roles')->where('id', 102)->update(['id' => 1, 'name' => 'Admin', 'desc' => 'Administrator role']);
        DB::table('roles')->where('id', 104)->update(['id' => 2, 'name' => 'Karyawan', 'desc' => 'Karyawan role']);
        DB::table('roles')->where('id', 103)->update(['id' => 3, 'name' => 'Atasan', 'desc' => 'Atasan role']);
        DB::table('roles')->where('id', 101)->update(['id' => 4, 'name' => 'Owner', 'desc' => 'Owner role']);

        DB::table('users')->where('id_roles', 102)->update(['id_roles' => 1]);
        DB::table('users')->where('id_roles', 104)->update(['id_roles' => 2]);
        DB::table('users')->where('id_roles', 103)->update(['id_roles' => 3]);
        DB::table('users')->where('id_roles', 101)->update(['id_roles' => 4]);

        if (Schema::hasColumn('users', 'id_roles')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedBigInteger('id_roles')->default(2)->change();
            });
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
    }
};

