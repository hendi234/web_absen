<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. attendance_in: tambah source, is_out_of_radius, approval_status
        Schema::table('attendance_in', function (Blueprint $table) {
            if (!Schema::hasColumn('attendance_in', 'source')) {
                $table->string('source', 30)->default('web_gps')->after('time_attendance');
            }
            if (!Schema::hasColumn('attendance_in', 'is_out_of_radius')) {
                $table->boolean('is_out_of_radius')->default(false)->after('source');
            }
            if (!Schema::hasColumn('attendance_in', 'approval_status')) {
                $table->string('approval_status', 20)->default('approved')->after('is_out_of_radius');
            }
        });

        // 2. attendance_out: buat latitude, longitude, foto nullable + tambah source, is_out_of_radius, approval_status
        Schema::table('attendance_out', function (Blueprint $table) {
            $table->string('latitude', 20)->nullable()->change();
            $table->string('longitude', 20)->nullable()->change();
            $table->text('foto')->nullable()->change();

            if (!Schema::hasColumn('attendance_out', 'source')) {
                $table->string('source', 30)->default('web_gps')->after('time_attendance');
            }
            if (!Schema::hasColumn('attendance_out', 'is_out_of_radius')) {
                $table->boolean('is_out_of_radius')->default(false)->after('source');
            }
            if (!Schema::hasColumn('attendance_out', 'approval_status')) {
                $table->string('approval_status', 20)->default('approved')->after('is_out_of_radius');
            }
        });

        // 3. daily_attendance: tambah is_out_of_radius, approval_status
        Schema::table('daily_attendance', function (Blueprint $table) {
            if (!Schema::hasColumn('daily_attendance', 'is_out_of_radius')) {
                $table->boolean('is_out_of_radius')->default(false)->after('status');
            }
            if (!Schema::hasColumn('daily_attendance', 'approval_status')) {
                $table->string('approval_status', 20)->default('approved')->after('is_out_of_radius');
            }
        });
    }

    public function down(): void
    {
        Schema::table('attendance_in', function (Blueprint $table) {
            $cols = array_filter(['source', 'is_out_of_radius', 'approval_status'], fn($c) => Schema::hasColumn('attendance_in', $c));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('attendance_out', function (Blueprint $table) {
            $cols = array_filter(['source', 'is_out_of_radius', 'approval_status'], fn($c) => Schema::hasColumn('attendance_out', $c));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('daily_attendance', function (Blueprint $table) {
            $cols = array_filter(['is_out_of_radius', 'approval_status'], fn($c) => Schema::hasColumn('daily_attendance', $c));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
