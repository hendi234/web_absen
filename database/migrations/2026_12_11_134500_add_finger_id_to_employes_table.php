<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employes', function (Blueprint $table) {
            if (!Schema::hasColumn('employes', 'finger_id')) {
                $table->string('finger_id', 32)->nullable()->unique()->after('nip');
            }
        });
    }

    public function down(): void
    {
        Schema::table('employes', function (Blueprint $table) {
            if (Schema::hasColumn('employes', 'finger_id')) {
                $table->dropUnique(['finger_id']);
                $table->dropColumn('finger_id');
            }
        });
    }
};
