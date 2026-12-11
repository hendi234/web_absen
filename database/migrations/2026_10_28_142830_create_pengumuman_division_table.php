<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Buat tabel pivot
        Schema::create('pengumuman_division', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengumuman_id')->constrained('pengumuman')->cascadeOnDelete();
            $table->foreignId('division_id')->constrained('divisions')->cascadeOnDelete();
            $table->timestamps();
        });

        // 2. Hapus kolom target_division_id (jika masih ada)
        Schema::table('pengumuman', function (Blueprint $table) {
            if (Schema::hasColumn('pengumuman', 'target_division_id')) {
                $table->dropColumn('target_division_id');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengumuman_division');
    }
};
