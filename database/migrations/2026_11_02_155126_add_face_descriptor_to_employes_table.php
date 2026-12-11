<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::table('employes', function (Blueprint $table) {
            // Tipe data LONGTEXT karena isinya berupa deretan angka yang panjang
            $table->longText('face_descriptor')->nullable()->after('avatar');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down()
    {
        Schema::table('employes', function (Blueprint $table) {
            $table->dropColumn('face_descriptor');
        });
    }
};
