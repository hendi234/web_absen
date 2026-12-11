<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('time_off_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employes_id')->constrained('employes')->cascadeOnDelete();
            $table->foreignId('leave_type_id')->nullable()->constrained('leave_types')->nullOnDelete();
            $table->string('leave_type', 50)->nullable()->index();

            $table->date('start_date')->index();
            $table->date('end_date')->nullable()->index();
            $table->decimal('total_days', 5, 2)->default(1);
            $table->integer('sisa_cuti')->nullable();
            $table->integer('cuti_bersama')->nullable();
            $table->integer('cuti_tahunan')->nullable();

            $table->json('photos')->nullable();
            $table->text('reason');
            $table->string('status', 20)->default('pending')->index();

            // Manager / Atasan Approval
            $table->string('manager_status', 20)->default('pending');
            $table->unsignedBigInteger('manager_approved_by')->nullable();
            $table->timestamp('manager_approved_at')->nullable();
            $table->text('manager_rejected_reason')->nullable();

            // Admin / HRD Approval (kompatibel dengan kolom hrd_*)
            $table->string('hrd_status', 20)->default('pending');
            $table->unsignedBigInteger('hrd_approved_by')->nullable();
            $table->timestamp('hrd_approved_at')->nullable();
            $table->text('hrd_rejected_reason')->nullable();

            // Owner / Management Approval
            $table->string('owner_status', 20)->default('pending');
            $table->unsignedBigInteger('owner_approved_by')->nullable();
            $table->timestamp('owner_approved_at')->nullable();
            $table->text('owner_rejected_reason')->nullable();

            $table->softDeletes();
            $table->timestamps();

            $table->foreign('manager_approved_by')->references('id')->on('employes')->nullOnDelete();
            $table->foreign('hrd_approved_by')->references('id')->on('employes')->nullOnDelete();
            $table->foreign('owner_approved_by')->references('id')->on('employes')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('time_off_requests');
    }
};
