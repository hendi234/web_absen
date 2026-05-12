<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
{
    // Cek dulu apakah kolom sudah ada supaya tidak error lagi
    if (!Schema::hasColumn('users', 'id_roles')) {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('id_roles')->default(2)->after('password');
            $table->foreign('id_roles')
                  ->references('id')
                  ->on('roles')
                  ->onDelete("CASCADE")
                  ->onUpdate("CASCADE");
        });
    }
}

public function down(): void
{
    Schema::table('users', function (Blueprint $table) {
        // Cara membatalkan: hapus foreign key dulu, baru hapus kolomnya
        $table->dropForeign(['id_roles']);
        $table->dropColumn('id_roles');
    });
}
};
