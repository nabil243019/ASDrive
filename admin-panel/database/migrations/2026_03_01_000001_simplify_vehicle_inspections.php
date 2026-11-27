<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Revisi: pengambilan/pengembalian kini hanya memakai FOTO odometer.
 * Bahan bakar, kondisi kendaraan, catatan kondisi, dan data kerusakan dihapus.
 * Angka odometer menjadi opsional (dapat diisi/diverifikasi admin dari foto).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicle_checkins', function (Blueprint $table) {
            $table->dropIndex(['has_damage']);
        });

        Schema::table('vehicle_checkouts', function (Blueprint $table) {
            $table->dropColumn(['fuel_level', 'vehicle_condition', 'condition_notes']);
        });
        Schema::table('vehicle_checkouts', function (Blueprint $table) {
            $table->decimal('odometer_start', 10, 1)->nullable()->change();
        });

        Schema::table('vehicle_checkins', function (Blueprint $table) {
            $table->dropColumn(['fuel_level', 'vehicle_condition', 'condition_notes', 'has_damage', 'damage_notes']);
        });
        Schema::table('vehicle_checkins', function (Blueprint $table) {
            $table->decimal('odometer_end', 10, 1)->nullable()->change();
            $table->decimal('distance_km', 10, 1)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('vehicle_checkins', function (Blueprint $table) {
            $table->string('fuel_level', 20)->default('full');
            $table->string('vehicle_condition', 20)->default('good');
            $table->text('condition_notes')->nullable();
            $table->boolean('has_damage')->default(false);
            $table->text('damage_notes')->nullable();
            $table->index('has_damage');
        });
        Schema::table('vehicle_checkouts', function (Blueprint $table) {
            $table->string('fuel_level', 20)->default('full');
            $table->string('vehicle_condition', 20)->default('good');
            $table->text('condition_notes')->nullable();
        });
    }
};
