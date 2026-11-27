<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengembalian sebelum jadwal selesai: dicatat apakah lebih awal, berapa menit, dan alasan dari peminjam.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicle_checkins', function (Blueprint $table) {
            $table->boolean('is_early')->default(false)->after('late_minutes');
            $table->unsignedInteger('early_minutes')->default(0)->after('is_early');
            $table->string('early_reason', 500)->nullable()->after('early_minutes');
        });
    }

    public function down(): void
    {
        Schema::table('vehicle_checkins', function (Blueprint $table) {
            $table->dropColumn(['is_early', 'early_minutes', 'early_reason']);
        });
    }
};
