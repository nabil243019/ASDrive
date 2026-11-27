<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('brand', 60);
            $table->string('model', 80);
            // Nomor polisi disimpan dalam format baku "B 1234 XYZ" (huruf besar) dan unik.
            $table->string('license_plate', 20)->unique();
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('color', 40)->nullable();
            $table->unsignedTinyInteger('seats')->nullable();
            $table->string('fuel_type', 30)->nullable();
            $table->text('description')->nullable();
            // Status operasional manual: available | maintenance | inactive.
            // Status "Dipesan"/"Sedang Digunakan" dihitung dari jadwal peminjaman.
            $table->string('status', 20)->default('available')->index();
            $table->foreignId('gps_device_id')->nullable()->unique()
                ->constrained('gps_devices')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
