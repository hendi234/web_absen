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
        Schema::create('shifts', function (Blueprint $table) {
            $table->id();

            // KITA TAMBAHKAN ->nullable() DI SEMUA KOLOM
            $table->string('nama_shift')->nullable();

            $table->time('jam_masuk')->nullable();
            $table->time('jam_pulang')->nullable();

            $table->time('jam_istirahat_mulai')->nullable();
            $table->time('jam_istirahat_selesai')->nullable();

            $table->json('pola_kerja')->nullable();

            // Default 0 atau nullable
            $table->integer('toleransi_menit')->nullable()->default(0);
            $table->boolean('is_auto_overtime')->nullable()->default(false);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shifts');
    }
};
