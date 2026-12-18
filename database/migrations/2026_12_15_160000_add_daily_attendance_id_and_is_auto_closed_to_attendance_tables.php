<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('attendance_in') && !Schema::hasColumn('attendance_in', 'daily_attendance_id')) {
            Schema::table('attendance_in', function (Blueprint $table) {
                $table->foreignId('daily_attendance_id')
                    ->nullable()
                    ->after('user_id')
                    ->constrained('daily_attendance')
                    ->nullOnDelete();
            });
        }

        if (Schema::hasTable('attendance_out')) {
            Schema::table('attendance_out', function (Blueprint $table) {
                if (!Schema::hasColumn('attendance_out', 'daily_attendance_id')) {
                    $table->foreignId('daily_attendance_id')
                        ->nullable()
                        ->after('user_id')
                        ->constrained('daily_attendance')
                        ->nullOnDelete();
                }

                if (!Schema::hasColumn('attendance_out', 'is_auto_closed')) {
                    $table->boolean('is_auto_closed')
                        ->default(false)
                        ->after('approval_status');
                }
            });
        }

        // Backfill data lama:
        // 1. Cocokkan langsung melalui pointer daily_attendance.id_attendance_in & id_attendance_out (akurat untuk shift lintas hari)
        if (Schema::hasTable('daily_attendance') && Schema::hasTable('attendance_in') && Schema::hasColumn('attendance_in', 'daily_attendance_id')) {
            DB::statement("
                UPDATE attendance_in
                SET daily_attendance_id = (
                    SELECT d.id
                    FROM daily_attendance d
                    WHERE d.id_attendance_in = attendance_in.id
                    ORDER BY d.id ASC
                    LIMIT 1
                )
                WHERE daily_attendance_id IS NULL
                  AND EXISTS (
                    SELECT 1 FROM daily_attendance d WHERE d.id_attendance_in = attendance_in.id
                  )
            ");

            // 2. Backfill sisa attendance_in (multi-sesi lama) berdasarkan kecocokan user_id + tanggal
            DB::statement("
                UPDATE attendance_in
                SET daily_attendance_id = (
                    SELECT d.id
                    FROM daily_attendance d
                    WHERE d.user_id = attendance_in.user_id
                      AND DATE(d.tanggal) = DATE(attendance_in.time_attendance)
                    ORDER BY d.id ASC
                    LIMIT 1
                )
                WHERE daily_attendance_id IS NULL
                  AND time_attendance IS NOT NULL
                  AND EXISTS (
                    SELECT 1 FROM daily_attendance d
                    WHERE d.user_id = attendance_in.user_id
                      AND DATE(d.tanggal) = DATE(attendance_in.time_attendance)
                  )
            ");
        }

        if (Schema::hasTable('daily_attendance') && Schema::hasTable('attendance_out') && Schema::hasColumn('attendance_out', 'daily_attendance_id')) {
            DB::statement("
                UPDATE attendance_out
                SET daily_attendance_id = (
                    SELECT d.id
                    FROM daily_attendance d
                    WHERE d.id_attendance_out = attendance_out.id
                    ORDER BY d.id ASC
                    LIMIT 1
                )
                WHERE daily_attendance_id IS NULL
                  AND EXISTS (
                    SELECT 1 FROM daily_attendance d WHERE d.id_attendance_out = attendance_out.id
                  )
            ");

            DB::statement("
                UPDATE attendance_out
                SET daily_attendance_id = (
                    SELECT d.id
                    FROM daily_attendance d
                    WHERE d.user_id = attendance_out.user_id
                      AND DATE(d.tanggal) = DATE(attendance_out.time_attendance)
                    ORDER BY d.id ASC
                    LIMIT 1
                )
                WHERE daily_attendance_id IS NULL
                  AND time_attendance IS NOT NULL
                  AND EXISTS (
                    SELECT 1 FROM daily_attendance d
                    WHERE d.user_id = attendance_out.user_id
                      AND DATE(d.tanggal) = DATE(attendance_out.time_attendance)
                  )
            ");

            if (Schema::hasColumn('attendance_out', 'is_auto_closed')) {
                DB::table('attendance_out')
                    ->where('is_auto_closed', false)
                    ->where(function ($q) {
                        $q->where('foto', 'LIKE', '%auto_closed%')
                            ->orWhere('desc', 'Belum absen pulang')
                            ->orWhere('desc', 'LIKE', '%Auto-Close%');
                    })
                    ->update(['is_auto_closed' => true]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('attendance_in') && Schema::hasColumn('attendance_in', 'daily_attendance_id')) {
            Schema::table('attendance_in', function (Blueprint $table) {
                $table->dropConstrainedForeignId('daily_attendance_id');
            });
        }

        if (Schema::hasTable('attendance_out')) {
            Schema::table('attendance_out', function (Blueprint $table) {
                if (Schema::hasColumn('attendance_out', 'daily_attendance_id')) {
                    $table->dropConstrainedForeignId('daily_attendance_id');
                }
                if (Schema::hasColumn('attendance_out', 'is_auto_closed')) {
                    $table->dropColumn('is_auto_closed');
                }
            });
        }
    }
};
