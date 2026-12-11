<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->addIndexIfMissing('daily_attendance', ['user_id', 'tanggal'], 'daily_att_user_tanggal_idx');
        $this->addIndexIfMissing('daily_attendance', ['tanggal', 'approval_status'], 'daily_att_tanggal_approval_idx');
        $this->addIndexIfMissing('attendance_in', ['user_id', 'time_attendance'], 'att_in_user_time_idx');
        $this->addIndexIfMissing('attendance_out', ['user_id', 'time_attendance'], 'att_out_user_time_idx');
    }

    public function down(): void
    {
        $this->dropIndexIfExists('daily_attendance', 'daily_att_user_tanggal_idx');
        $this->dropIndexIfExists('daily_attendance', 'daily_att_tanggal_approval_idx');
        $this->dropIndexIfExists('attendance_in', 'att_in_user_time_idx');
        $this->dropIndexIfExists('attendance_out', 'att_out_user_time_idx');
    }

    private function addIndexIfMissing(string $tableName, array $columns, string $indexName): void
    {
        if (!Schema::hasTable($tableName)) {
            return;
        }

        $existing = collect(Schema::getIndexes($tableName))->pluck('name')->all();
        if (in_array($indexName, $existing, true)) {
            return;
        }

        Schema::table($tableName, function (Blueprint $table) use ($columns, $indexName) {
            $table->index($columns, $indexName);
        });
    }

    private function dropIndexIfExists(string $tableName, string $indexName): void
    {
        if (!Schema::hasTable($tableName)) {
            return;
        }

        $existing = collect(Schema::getIndexes($tableName))->pluck('name')->all();
        if (!in_array($indexName, $existing, true)) {
            return;
        }

        Schema::table($tableName, function (Blueprint $table) use ($indexName) {
            $table->dropIndex($indexName);
        });
    }
};
