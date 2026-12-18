<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('employes') && !Schema::hasColumn('employes', 'session_mode')) {
            Schema::table('employes', function (Blueprint $table) {
                $table->string('session_mode', 20)
                    ->default('follow_division')
                    ->after('is_office_bound');
            });
        }

        if (Schema::hasTable('shifts') && !Schema::hasColumn('shifts', 'session_mode')) {
            Schema::table('shifts', function (Blueprint $table) {
                $table->string('session_mode', 20)
                    ->default('follow_division')
                    ->after('is_auto_overtime');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('employes') && Schema::hasColumn('employes', 'session_mode')) {
            Schema::table('employes', function (Blueprint $table) {
                $table->dropColumn('session_mode');
            });
        }

        if (Schema::hasTable('shifts') && Schema::hasColumn('shifts', 'session_mode')) {
            Schema::table('shifts', function (Blueprint $table) {
                $table->dropColumn('session_mode');
            });
        }
    }
};
