<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Identitas perangkat GPS dipisahkan dari kendaraan agar perangkat dapat
        // diganti tanpa membuat ulang data kendaraan.
        Schema::create('gps_devices', function (Blueprint $table) {
            $table->id();
            // webhook | vendor
            $table->string('provider', 40)->default('webhook');
            $table->string('device_identifier', 80)->unique();
            $table->string('label', 120)->nullable();
            $table->string('sim_number', 40)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gps_devices');
    }
};
