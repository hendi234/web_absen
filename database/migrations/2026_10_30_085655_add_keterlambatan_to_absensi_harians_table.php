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
        Schema::table('daily_attendance', function (Blueprint $table) {
            // Menambahkan kolom baru setelah kolom 'work_time'
            $table->boolean('is_terlambat')->default(false)->after('work_time');
            $table->integer('menit_terlambat')->default(0)->after('is_terlambat');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('daily_attendance', function (Blueprint $table) {
            $table->dropColumn(['is_terlambat', 'menit_terlambat']);
        });
    }
};
