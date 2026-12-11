<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('overtime_requests', function (Blueprint $table) {
            $table->time('time_end')->nullable()->change();
            $table->decimal('overtime_duration', 5, 2)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('overtime_requests', function (Blueprint $table) {
            $table->time('time_end')->nullable(false)->change();
            $table->decimal('overtime_duration', 5, 2)->nullable(false)->change();
        });
    }
};
