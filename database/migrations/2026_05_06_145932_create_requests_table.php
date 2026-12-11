<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('requests', function (Blueprint $table) {

            $table->id();

            /*
            |--------------------------------------------------------------------------
            | EMPLOYEE
            |--------------------------------------------------------------------------
            */

            $table->foreignId('employes_id')
                ->constrained('employes')
                ->cascadeOnDelete();

            /*
            |--------------------------------------------------------------------------
            | TYPE
            |--------------------------------------------------------------------------
            */

            $table->enum('type', [
                'izin',
                'lembur',
                'kas'
            ]);

            /*
            |--------------------------------------------------------------------------
            | IZIN
            |--------------------------------------------------------------------------
            */

            $table->enum('leave_type', [
                'tidak_masuk',
                'off_bulanan',
                'cuti_tahunan',
                'cuti_bersama',
                'dinas',
                'pribadi',
                'pulang_cepat',
                'terlambat',
                'lain_lain',
                'sakit'
            ])->nullable();

            /*
            |--------------------------------------------------------------------------
            | DATA HRD CUTI
            |--------------------------------------------------------------------------
            */

            $table->integer('cuti_bersama')
                ->default(0);

            $table->integer('cuti_tahunan')
                ->default(0);

            $table->integer('sisa_cuti')
                ->default(0);

            /*
            |--------------------------------------------------------------------------
            | DATE
            |--------------------------------------------------------------------------
            */

            $table->date('start_date')->nullable();

            $table->date('end_date')->nullable();

            /*
            |--------------------------------------------------------------------------
            | TIME
            |--------------------------------------------------------------------------
            */

            $table->time('time_start')->nullable();

            $table->time('time_end')->nullable();

            /*
            |--------------------------------------------------------------------------
            | LEMBUR
            |--------------------------------------------------------------------------
            */

            $table->date('overtime_date')->nullable();

            $table->decimal('overtime_duration', 5, 1)
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | FOTO & LOKASI (BARU)
            |--------------------------------------------------------------------------
            */

            // Foto (multiple, simpan sebagai JSON)
            $table->json('photos')->nullable();

            // Lokasi GPS
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
            
            // Nama lokasi (alamat dari GPS)
            $table->string('location_name')->nullable();

            // Alamat manual (opsional)
            $table->text('location_address')->nullable();

            /*
            |--------------------------------------------------------------------------
            | KAS / REIMBURSEMENT
            |--------------------------------------------------------------------------
            */

            $table->decimal('amount', 15, 2)
                ->nullable();

            $table->date('transaction_date')
                ->nullable();

            $table->string('kas_category')
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | REASON
            |--------------------------------------------------------------------------
            */

            $table->text('reason');

            /*
            |--------------------------------------------------------------------------
            | FINAL STATUS
            |--------------------------------------------------------------------------
            */

            $table->enum('status', [
                'pending',
                'approved',
                'rejected'
            ])->default('pending');

            /*
            |--------------------------------------------------------------------------
            | MANAGER APPROVAL
            |--------------------------------------------------------------------------
            */

            $table->enum('manager_status', [
                'pending',
                'approved',
                'rejected'
            ])->default('pending');

            $table->foreignId('manager_approved_by')
                ->nullable()
                ->constrained('employes')
                ->nullOnDelete();

            $table->timestamp('manager_approved_at')
                ->nullable();

            $table->text('manager_rejected_reason')
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | HRD APPROVAL
            |--------------------------------------------------------------------------
            */

            $table->enum('hrd_status', [
                'pending',
                'approved',
                'rejected'
            ])->default('pending');

            $table->foreignId('hrd_approved_by')
                ->nullable()
                ->constrained('employes')
                ->nullOnDelete();

            $table->timestamp('hrd_approved_at')
                ->nullable();

            $table->text('hrd_rejected_reason')
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | TIMESTAMPS
            |--------------------------------------------------------------------------
            */

            $table->timestamps();

            /*
            |--------------------------------------------------------------------------
            | INDEX
            |--------------------------------------------------------------------------
            */

            $table->index([
                'employes_id',
                'type',
                'status'
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('requests');
    }
};