<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Pastikan kolom prodi ada pada tabel users
        if (! Schema::hasColumn('users', 'prodi')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('prodi', 100)->nullable()->after('nama_lengkap');
            });
        }

        // 2. Perbesar ukuran kolom role menjadi varchar(100) agar muat nilai '(mahasiswa, asisten_dosen)'
        $driver = DB::getDriverName();
        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE users ALTER COLUMN role TYPE VARCHAR(100)');
        } elseif ($driver === 'mysql') {
            DB::statement('ALTER TABLE users MODIFY COLUMN role VARCHAR(100) NOT NULL');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('users', 'prodi')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('prodi');
            });
        }

        $driver = DB::getDriverName();
        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE users ALTER COLUMN role TYPE VARCHAR(20)');
        } elseif ($driver === 'mysql') {
            DB::statement('ALTER TABLE users MODIFY COLUMN role VARCHAR(20) NOT NULL');
        }
    }
};
