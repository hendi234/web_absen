<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('overtime_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employes_id')->constrained('employes')->cascadeOnDelete();

            $table->date('overtime_date')->index();
            $table->string('time_start', 10);
            $table->string('time_end', 10);
            $table->decimal('overtime_duration', 6, 2)->default(0);

            $table->json('photos')->nullable();
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
            $table->string('location_name')->nullable();
            $table->text('location_address')->nullable();

            $table->text('reason');
            $table->string('status', 20)->default('pending')->index();

            // Manager / Atasan Approval
            $table->string('manager_status', 20)->default('pending');
            $table->unsignedBigInteger('manager_approved_by')->nullable();
            $table->timestamp('manager_approved_at')->nullable();
            $table->text('manager_rejected_reason')->nullable();

            // Admin / HRD Approval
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
        Schema::dropIfExists('overtime_requests');
    }
};
