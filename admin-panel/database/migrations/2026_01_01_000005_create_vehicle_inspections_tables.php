<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pengambilan kendaraan (check-out)
        Schema::create('vehicle_checkouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('performed_by')->constrained('users')->restrictOnDelete();
            $table->dateTime('picked_up_at');
            $table->decimal('odometer_start', 10, 1);
            $table->string('fuel_level', 20);
            $table->string('vehicle_condition', 20)->default('good');
            $table->text('condition_notes')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('verified_at')->nullable();
            $table->foreignId('odometer_corrected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('correction_note', 500)->nullable();
            $table->timestamps();
        });

        // Pengembalian kendaraan (check-in)
        Schema::create('vehicle_checkins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('performed_by')->constrained('users')->restrictOnDelete();
            $table->dateTime('returned_at');
            $table->decimal('odometer_end', 10, 1);
            $table->decimal('distance_km', 10, 1);
            $table->string('fuel_level', 20);
            $table->string('vehicle_condition', 20)->default('good');
            $table->text('condition_notes')->nullable();
            $table->boolean('has_damage')->default(false);
            $table->text('damage_notes')->nullable();
            $table->boolean('is_late')->default(false);
            $table->unsignedInteger('late_minutes')->default(0);
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('verified_at')->nullable();
            $table->foreignId('odometer_corrected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('correction_note', 500)->nullable();
            $table->timestamps();

            $table->index('is_late');
            $table->index('has_damage');
        });

        // Foto: hanya path dan metadata yang disimpan di basis data (bukan biner/base64).
        Schema::create('vehicle_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained('vehicles')->restrictOnDelete();
            $table->foreignId('checkout_id')->nullable()->constrained('vehicle_checkouts')->cascadeOnDelete();
            $table->foreignId('checkin_id')->nullable()->constrained('vehicle_checkins')->cascadeOnDelete();
            $table->string('type', 30);
            $table->string('path', 255);
            $table->string('original_name', 255)->nullable();
            $table->string('mime', 60);
            $table->unsignedInteger('size_bytes');
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['booking_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_photos');
        Schema::dropIfExists('vehicle_checkins');
        Schema::dropIfExists('vehicle_checkouts');
    }
};
