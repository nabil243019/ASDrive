<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Titik awal/tujuan kini dipilih dari peta (koordinat presisi penuh) dan jarak rute
 * dihitung server. Kolom koordinat sudah ada; ditambah data rute.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->boolean('round_trip')->default(false)->after('dest_lng');
            $table->decimal('route_distance_km', 9, 2)->nullable()->after('round_trip');
            $table->unsignedInteger('route_duration_min')->nullable()->after('route_distance_km');
            $table->mediumText('route_polyline')->nullable()->after('route_duration_min');
            $table->string('route_provider', 20)->nullable()->after('route_polyline');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['round_trip', 'route_distance_km', 'route_duration_min', 'route_polyline', 'route_provider']);
        });
    }
};
