<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('requests', function (Blueprint $table) {
            // 🔥 Tambahkan kolom owner approval
            $table->enum('owner_status', ['pending', 'approved', 'rejected'])
                  ->nullable()
                  ->default('pending')
                  ->after('hrd_rejected_reason');
            
            $table->unsignedBigInteger('owner_approved_by')
                  ->nullable()
                  ->after('owner_status');
            
            $table->timestamp('owner_approved_at')
                  ->nullable()
                  ->after('owner_approved_by');
            
            $table->text('owner_rejected_reason')
                  ->nullable()
                  ->after('owner_approved_at');

            // Foreign key ke tabel employes
            $table->foreign('owner_approved_by')
                  ->references('id')
                  ->on('employes')
                  ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('requests', function (Blueprint $table) {
            $table->dropForeign(['owner_approved_by']);
            $table->dropColumn([
                'owner_status',
                'owner_approved_by',
                'owner_approved_at',
                'owner_rejected_reason',
            ]);
        });
    }
};