<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Foto odometer boleh diunggah lebih awal (saat booking, mobil sedang bebas) atau dilewati
 * lalu ditagih menjelang jadwal ambil. Kolom ini menandai kapan foto awal diunggah.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->timestamp('early_odometer_at')->nullable()->after('route_provider');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('early_odometer_at');
        });
    }
};
