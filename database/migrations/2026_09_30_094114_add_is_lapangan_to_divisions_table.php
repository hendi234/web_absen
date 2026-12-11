<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tambahkan pengecekan ini
        if (!Schema::hasColumn('divisions', 'is_lapangan')) {
            Schema::table('divisions', function (Blueprint $table) {
                $table->boolean('is_lapangan')->default(false)->after('name');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('divisions', 'is_lapangan')) {
            Schema::table('divisions', function (Blueprint $table) {
                $table->dropColumn('is_lapangan');
            });
        }
    }
};
