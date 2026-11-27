<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('vehicle_id')->constrained('vehicles')->restrictOnDelete();

            $table->dateTime('pickup_at');
            $table->dateTime('return_at');

            $table->string('start_location', 200);
            $table->string('destination', 200);
            $table->decimal('start_lat', 10, 7)->nullable();
            $table->decimal('start_lng', 10, 7)->nullable();
            $table->decimal('dest_lat', 10, 7)->nullable();
            $table->decimal('dest_lng', 10, 7)->nullable();
            $table->string('purpose', 255);
            $table->text('notes')->nullable();
            $table->string('contact_phone', 30)->nullable();

            $table->string('status', 20)->default('pending');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('decided_at')->nullable();
            $table->string('rejection_reason', 500)->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->string('cancel_reason', 500)->nullable();

            // Salinan identitas kendaraan saat pemesanan, agar laporan historis tetap akurat
            // walaupun nomor polisi/merek kendaraan kemudian diubah.
            $table->string('vehicle_name_snapshot', 160);
            $table->string('plate_snapshot', 20);

            $table->timestamps();

            $table->index(['vehicle_id', 'status', 'pickup_at', 'return_at'], 'bookings_vehicle_schedule_idx');
            $table->index(['user_id', 'status']);
            $table->index('pickup_at');
            $table->index('return_at');
        });

        Schema::create('booking_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('note', 500)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['booking_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_status_histories');
        Schema::dropIfExists('bookings');
    }
};
