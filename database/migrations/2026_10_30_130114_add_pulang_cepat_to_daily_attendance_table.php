<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::table('daily_attendance', function (Blueprint $table) {
            $table->boolean('is_pulang_cepat')->default(false)->after('menit_terlambat');
            $table->integer('menit_pulang_cepat')->default(0)->after('is_pulang_cepat');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down()
    {
        Schema::table('daily_attendance', function (Blueprint $table) {
            $table->dropColumn(['is_pulang_cepat', 'menit_pulang_cepat']);
        });
    }
};
