<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengumuman', function (Blueprint $table) {
            // Cek apakah target_role sudah ada
            if (!Schema::hasColumn('pengumuman', 'target_role')) {
                $table->string('target_role')->default('semua')->after('isi');
            }

            // Cek apakah target_division_id sudah ada, perbaiki 'divisis' -> 'divisions'
            if (!Schema::hasColumn('pengumuman', 'target_division_id')) {
                $table->foreignId('target_division_id')->nullable()->constrained('divisions')->nullOnDelete()->after('target_role');
            }

            // Cek apakah file_pdf sudah ada
            if (!Schema::hasColumn('pengumuman', 'file_pdf')) {
                $table->string('file_pdf')->nullable()->after('link_video');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pengumuman', function (Blueprint $table) {
            $table->dropForeign(['target_division_id']);
            $table->dropColumn(['target_role', 'target_division_id', 'file_pdf']);
        });
    }
};
