<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('overtime_requests', function (Blueprint $table) {
            // Nullable time_start untuk mengakomodasi lembur hari kerja berbasis durasi sebelum/sesudah shift
            if (Schema::hasColumn('overtime_requests', 'time_start')) {
                $table->string('time_start', 10)->nullable()->change();
            }

            if (!Schema::hasColumn('overtime_requests', 'shift_id')) {
                $table->foreignId('shift_id')->nullable()->after('employes_id')->constrained('shifts')->nullOnDelete();
            }

            if (!Schema::hasColumn('overtime_requests', 'shift_type')) {
                $table->string('shift_type', 20)->default('workday')->after('shift_id')->index(); // 'workday' atau 'dayoff'
            }

            // Kolom lembur hari kerja (Workday)
            if (!Schema::hasColumn('overtime_requests', 'overtime_before_minutes')) {
                $table->integer('overtime_before_minutes')->default(0)->after('overtime_duration');
            }
            if (!Schema::hasColumn('overtime_requests', 'overtime_before_break_minutes')) {
                $table->integer('overtime_before_break_minutes')->default(0)->after('overtime_before_minutes');
            }
            if (!Schema::hasColumn('overtime_requests', 'overtime_after_minutes')) {
                $table->integer('overtime_after_minutes')->default(0)->after('overtime_before_break_minutes');
            }
            if (!Schema::hasColumn('overtime_requests', 'overtime_after_break_minutes')) {
                $table->integer('overtime_after_break_minutes')->default(0)->after('overtime_after_minutes');
            }
            if (!Schema::hasColumn('overtime_requests', 'overtime_break_minutes')) {
                $table->integer('overtime_break_minutes')->default(0)->after('overtime_after_break_minutes');
            }

            // Kolom lembur hari libur (Dayoff)
            if (!Schema::hasColumn('overtime_requests', 'break_duration_minutes')) {
                $table->integer('break_duration_minutes')->default(0)->after('overtime_break_minutes');
            }

            // Durasi mentah vs durasi yang dihitung setelah rounding 30 menit & minimal 30 menit
            if (!Schema::hasColumn('overtime_requests', 'raw_duration_hours')) {
                $table->decimal('raw_duration_hours', 6, 2)->default(0)->after('break_duration_minutes');
            }
            if (!Schema::hasColumn('overtime_requests', 'calculated_hours')) {
                $table->decimal('calculated_hours', 6, 2)->default(0)->after('raw_duration_hours');
            }

            // Kompensasi: 'paid' (dibayar uang) atau 'leave' (cuti pengganti GH)
            if (!Schema::hasColumn('overtime_requests', 'compensation_type')) {
                $table->string('compensation_type', 20)->default('paid')->after('calculated_hours')->index();
            }

            // Link ke saldo cuti GH jika dikonversi
            if (!Schema::hasColumn('overtime_requests', 'leave_balance_id')) {
                $table->foreignId('leave_balance_id')->nullable()->after('compensation_type')->constrained('leave_balances')->nullOnDelete();
            }

            // File lampiran (array dokumen / bukti)
            if (!Schema::hasColumn('overtime_requests', 'attachments')) {
                $table->json('attachments')->nullable()->after('photos');
            }
        });
    }

    public function down(): void
    {
        Schema::table('overtime_requests', function (Blueprint $table) {
            $table->dropForeign(['shift_id']);
            $table->dropForeign(['leave_balance_id']);
            $table->dropColumn([
                'shift_id',
                'shift_type',
                'overtime_before_minutes',
                'overtime_before_break_minutes',
                'overtime_after_minutes',
                'overtime_after_break_minutes',
                'overtime_break_minutes',
                'break_duration_minutes',
                'raw_duration_hours',
                'calculated_hours',
                'compensation_type',
                'leave_balance_id',
                'attachments',
            ]);
        });
    }
};
