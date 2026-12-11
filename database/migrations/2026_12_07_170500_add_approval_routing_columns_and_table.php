<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('employes') && !Schema::hasColumn('employes', 'atasan_id')) {
            Schema::table('employes', function (Blueprint $table) {
                $table->unsignedBigInteger('atasan_id')->nullable()->after('division_id');
                $table->index('atasan_id', 'employes_atasan_id_idx');
                $table->foreign('atasan_id', 'employes_atasan_id_fk')
                    ->references('id')
                    ->on('employes')
                    ->nullOnDelete();
            });
        }

        if (!Schema::hasTable('approval_routes')) {
            Schema::create('approval_routes', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('employe_id')->nullable();
                $table->unsignedBigInteger('division_id')->nullable();
                $table->string('request_type', 50)->default('all'); // all, time_off, overtime, reimbursement, kasbon
                $table->string('target_type', 30)->default('employe'); // employe | management
                $table->unsignedBigInteger('approver_employe_id')->nullable();
                $table->boolean('skip_intermediate')->default(false);
                $table->boolean('is_active')->default(true);
                $table->string('notes', 255)->nullable();
                $table->timestamps();

                $table->index(['employe_id', 'request_type', 'is_active'], 'approval_routes_emp_type_active_idx');
                $table->index(['division_id', 'request_type', 'is_active'], 'approval_routes_div_type_active_idx');

                $table->foreign('employe_id', 'approval_routes_employe_fk')
                    ->references('id')
                    ->on('employes')
                    ->cascadeOnDelete();
                $table->foreign('division_id', 'approval_routes_division_fk')
                    ->references('id')
                    ->on('divisions')
                    ->cascadeOnDelete();
                $table->foreign('approver_employe_id', 'approval_routes_approver_fk')
                    ->references('id')
                    ->on('employes')
                    ->nullOnDelete();
            });
        }

        foreach (['time_off_requests', 'overtime_requests', 'reimbursements', 'kasbons'] as $tableName) {
            if (Schema::hasTable($tableName) && !Schema::hasColumn($tableName, 'current_approver_id')) {
                Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                    $table->unsignedBigInteger('current_approver_id')->nullable();
                    $table->index('current_approver_id', "{$tableName}_current_approver_idx");
                    $table->foreign('current_approver_id', "{$tableName}_current_approver_fk")
                        ->references('id')
                        ->on('employes')
                        ->nullOnDelete();
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['time_off_requests', 'overtime_requests', 'reimbursements', 'kasbons'] as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'current_approver_id')) {
                Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                    $table->dropForeign("{$tableName}_current_approver_fk");
                    $table->dropIndex("{$tableName}_current_approver_idx");
                    $table->dropColumn('current_approver_id');
                });
            }
        }

        Schema::dropIfExists('approval_routes');

        if (Schema::hasTable('employes') && Schema::hasColumn('employes', 'atasan_id')) {
            Schema::table('employes', function (Blueprint $table) {
                $table->dropForeign('employes_atasan_id_fk');
                $table->dropIndex('employes_atasan_id_idx');
                $table->dropColumn('atasan_id');
            });
        }
    }
};
