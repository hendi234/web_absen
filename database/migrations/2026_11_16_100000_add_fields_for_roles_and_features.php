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
        // 1. Tambah role_id ke tabel users jika belum ada
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'role_id')) {
                    $table->unsignedBigInteger('role_id')->nullable()->after('id_roles');
                }
            });

            // Sinkronisasi data awal id_roles -> role_id
            if (Schema::hasColumn('users', 'id_roles') && Schema::hasColumn('users', 'role_id')) {
                \Illuminate\Support\Facades\DB::statement('UPDATE users SET role_id = id_roles WHERE role_id IS NULL AND id_roles IS NOT NULL');
            }
        }

        // 2. Tambah is_bd ke tabel divisions jika belum ada
        if (Schema::hasTable('divisions')) {
            Schema::table('divisions', function (Blueprint $table) {
                if (!Schema::hasColumn('divisions', 'is_bd')) {
                    $table->boolean('is_bd')->default(false)->after('name');
                }
            });
        }

        // 3. Pastikan kolom geofencing di tabel cabangs
        if (Schema::hasTable('cabangs')) {
            Schema::table('cabangs', function (Blueprint $table) {
                if (!Schema::hasColumn('cabangs', 'latitude')) {
                    $table->decimal('latitude', 10, 7)->nullable()->after('address');
                }
                if (!Schema::hasColumn('cabangs', 'longitude')) {
                    $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
                }
                if (!Schema::hasColumn('cabangs', 'radius_meter')) {
                    $table->integer('radius_meter')->default(100)->after('longitude');
                }
            });
        }

        // 4. Buat tabel holidays jika belum ada
        if (!Schema::hasTable('holidays')) {
            Schema::create('holidays', function (Blueprint $table) {
                $table->id();
                $table->string('nama_hari_libur');
                $table->date('tanggal');
                $table->text('keterangan')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (Schema::hasColumn('users', 'role_id')) {
                    $table->dropColumn('role_id');
                }
            });
        }

        if (Schema::hasTable('divisions')) {
            Schema::table('divisions', function (Blueprint $table) {
                if (Schema::hasColumn('divisions', 'is_bd')) {
                    $table->dropColumn('is_bd');
                }
            });
        }

        if (Schema::hasTable('holidays')) {
            Schema::dropIfExists('holidays');
        }
    }
};

