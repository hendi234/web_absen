<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('time_off_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('time_off_requests', 'request_type')) {
                $table->string('request_type', 30)->default('full_day')->after('total_days');
            }
            if (!Schema::hasColumn('time_off_requests', 'time_start')) {
                $table->string('time_start', 10)->nullable()->after('request_type');
            }
            if (!Schema::hasColumn('time_off_requests', 'time_end')) {
                $table->string('time_end', 10)->nullable()->after('time_start');
            }
        });
    }

    public function down(): void
    {
        Schema::table('time_off_requests', function (Blueprint $table) {
            $table->dropColumn(['request_type', 'time_start', 'time_end']);
        });
    }
};
