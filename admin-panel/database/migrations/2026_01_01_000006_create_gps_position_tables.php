<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Posisi terakhir per perangkat (satu baris per perangkat).
        Schema::create('gps_latest_positions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gps_device_id')->unique()->constrained('gps_devices')->cascadeOnDelete();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->decimal('speed_kph', 6, 2)->nullable();
            $table->decimal('heading', 5, 1)->nullable();
            $table->dateTime('recorded_at');
            $table->dateTime('received_at');
            $table->string('source', 30)->default('webhook');
            $table->timestamps();
        });

        // Riwayat posisi (untuk jejak perjalanan).
        Schema::create('gps_position_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gps_device_id')->constrained('gps_devices')->cascadeOnDelete();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->decimal('speed_kph', 6, 2)->nullable();
            $table->decimal('heading', 5, 1)->nullable();
            $table->dateTime('recorded_at');
            $table->dateTime('received_at');
            $table->string('source', 30)->default('webhook');

            $table->unique(['gps_device_id', 'recorded_at'], 'gps_history_device_time_unique');
            $table->index('recorded_at');
        });

        // Area yang diizinkan (geofence lingkaran) untuk peringatan keluar area.
        Schema::create('geofences', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->decimal('center_lat', 10, 7);
            $table->decimal('center_lng', 10, 7);
            $table->unsignedInteger('radius_m');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('geofences');
        Schema::dropIfExists('gps_position_histories');
        Schema::dropIfExists('gps_latest_positions');
    }
};
