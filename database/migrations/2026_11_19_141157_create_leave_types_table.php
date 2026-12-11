<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique(); // CT, UL, SDS, CMLKO, dll.
            $table->string('name');
            $table->enum('category', [
                'with_balance',       // Dengan Balance (CT)
                'without_balance',    // Tanpa Balance (UL, SDS, IDT, IPC, CMLKO, dll.)
                'government_special', // Cuti Khusus / Cuti Wajib Pemerintah
            ]);
            $table->string('period_type')->nullable(); // Annually / null
            $table->integer('default_quota')->nullable(); // 12 untuk CT, atau jumlah hari cuti pemerintah
            $table->integer('max_days_per_request')->nullable(); // Misal: 5 (CMLKO), 4 (CMALK), 3 (CKM1LK)
            $table->boolean('allow_half_day')->default(false);
            $table->boolean('allow_minus')->default(false);
            $table->boolean('carry_forward')->default(false);
            $table->integer('carry_forward_months')->default(0); // Misal: 3 bulan (perpanjang s/d 31 Maret)
            $table->boolean('requires_attachment')->default(false); // Attachment Yes/No
            $table->boolean('is_visible')->default(true); // Show / Hide (untuk cuti wajib pemerintah)
            $table->boolean('count_dayoff')->default(false); // Khusus Loading (Load): dayoff dihitung
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_types');
    }
};
