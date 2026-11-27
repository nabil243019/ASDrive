<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Email boleh kosong: karyawan tanpa email masuk memakai ID Karyawan.
 * Indeks unik tetap ada (beberapa nilai NULL diperbolehkan oleh MySQL/MariaDB maupun SQLite).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email', 150)->nullable()->change();
        });
    }

    public function down(): void
    {
        // Akun tanpa email tidak dapat dikembalikan ke kolom wajib; isi email dulu sebelum membatalkan migrasi ini.
        Schema::table('users', function (Blueprint $table) {
            $table->string('email', 150)->nullable(false)->change();
        });
    }
};
