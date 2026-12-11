<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('daily_attendance', function (Blueprint $table) {
            // 1. Tambahkan user_id dan branch_id (jika belum ada)
            if (!Schema::hasColumn('daily_attendance', 'user_id')) {
                $table->unsignedBigInteger('user_id')->nullable()->after('id');
            }
            if (!Schema::hasColumn('daily_attendance', 'branch_id')) {
                $table->unsignedBigInteger('branch_id')->nullable()->after('user_id');
            }
        });

        // 2. Hapus default tanggal aneh (2025-10-27) agar tidak salah input
        DB::statement("ALTER TABLE daily_attendance ALTER COLUMN tanggal DROP DEFAULT;");

        // 3. Isi data user_id untuk data yang sudah ada (Backfill)
        DB::statement("
            UPDATE daily_attendance da
            JOIN attendance_in ai ON ai.id = da.id_attendance_in
            SET da.user_id = ai.user_id
            WHERE da.user_id IS NULL
        ");
    }

    public function down(): void
    {
        Schema::table('daily_attendance', function (Blueprint $table) {
            $table->dropColumn(['user_id', 'branch_id']);
        });
        DB::statement("ALTER TABLE daily_attendance ALTER COLUMN tanggal SET DEFAULT '2025-10-27';");
    }
};
