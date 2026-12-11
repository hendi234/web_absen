<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employes_id')->constrained('employes')->cascadeOnDelete();
            $table->foreignId('leave_type_id')->constrained('leave_types')->cascadeOnDelete();
            $table->year('period_year');
            $table->date('emerge_date')->nullable();        // Tanggal timbul cuti
            $table->date('expired_date');                    // Tanggal expired normal (mis. 31 Des)
            $table->date('extended_expired_date')->nullable(); // Perpanjangan 3 bulan (mis. 31 Mar)
            $table->decimal('initial_quota', 5, 2)->default(0);
            $table->decimal('used_days', 5, 2)->default(0);
            $table->decimal('remaining_days', 5, 2)->default(0);
            $table->boolean('is_manual_first_year')->default(false); // Input manual tahun pertama
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_balances');
    }
};
