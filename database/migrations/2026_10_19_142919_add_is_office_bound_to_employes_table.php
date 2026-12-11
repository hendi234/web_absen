<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employes', function (Blueprint $table) {
            // true = Wajib absen di kantor (meskipun divisi lapangan)
            // false = Bebas absen di mana saja (jika divisi lapangan)
            $table->boolean('is_office_bound')->default(false)->after('cabang_id');
        });
    }

    public function down(): void
    {
        Schema::table('employes', function (Blueprint $table) {
            $table->dropColumn('is_office_bound');
        });
    }
};
