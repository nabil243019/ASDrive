<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Idempotensi data vendor + atribut tambahan yang didukung vendor.
        Schema::table('gps_position_histories', function (Blueprint $table) {
            $table->string('event_id', 120)->nullable()->after('source');
            $table->json('extra')->nullable()->after('event_id');
            $table->unique(['gps_device_id', 'event_id'], 'gps_history_device_event_unique');
        });

        // lintasan: allowed = area yang diizinkan, rest = lokasi berhenti yang diizinkan (pengecualian berhenti lama)
        Schema::table('geofences', function (Blueprint $table) {
            $table->string('type', 20)->default('allowed')->after('name')->index();
        });

        // Rute rencana per peminjaman (garis rute + titik tujuan ada di bookings.dest_lat/dest_lng).
        Schema::create('planned_routes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained('bookings')->cascadeOnDelete();
            $table->string('name', 120)->nullable();
            // Toleransi khusus rute (meter). Kosong = pakai pengaturan sistem.
            $table->unsignedInteger('tolerance_m')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('planned_route_points', function (Blueprint $table) {
            $table->id();
            $table->foreignId('planned_route_id')->constrained('planned_routes')->cascadeOnDelete();
            $table->unsignedSmallInteger('seq');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);

            $table->unique(['planned_route_id', 'seq']);
        });

        // Peristiwa peringatan (satu baris per insiden).
        Schema::create('gps_alerts', function (Blueprint $table) {
            $table->id();
            // route_deviation | long_stop | device_offline | geofence_exit | unbooked_movement
            $table->string('type', 30);
            // open | acknowledged | resolved
            $table->string('status', 20)->default('open');
            $table->string('severity', 10)->default('warning');
            $table->foreignId('vehicle_id')->constrained('vehicles')->restrictOnDelete();
            $table->foreignId('gps_device_id')->nullable()->constrained('gps_devices')->nullOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            // Kunci insiden yang stabil: mencegah peringatan berulang untuk kejadian yang sama.
            $table->string('incident_key', 150)->unique();
            $table->dateTime('started_at');
            $table->dateTime('last_seen_at');
            $table->dateTime('resolved_at')->nullable();
            // auto (kondisi pulih sendiri) | manual (ditutup admin)
            $table->string('resolution', 10)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->json('details')->nullable();
            $table->dateTime('notified_at')->nullable();
            $table->foreignId('acknowledged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('acknowledged_at')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('handling_note')->nullable();
            $table->timestamps();

            $table->index(['status', 'type']);
            $table->index(['vehicle_id', 'status']);
            $table->index('started_at');
        });

        // Riwayat penanganan peringatan.
        Schema::create('gps_alert_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gps_alert_id')->constrained('gps_alerts')->cascadeOnDelete();
            // opened | updated | acknowledged | resolved | note
            $table->string('action', 20);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('note', 500)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['gps_alert_id', 'created_at']);
        });

        // Posisi ponsel teknisi selama perjalanan (hanya saat peminjaman berjalan dan atas persetujuan pengguna).
        Schema::create('trip_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->decimal('accuracy_m', 7, 1)->nullable();
            $table->decimal('speed_kph', 6, 2)->nullable();
            $table->dateTime('recorded_at');
            $table->dateTime('received_at');

            $table->unique(['booking_id', 'recorded_at']);
            $table->index('recorded_at');
        });

        // Log kegagalan/keberhasilan integrasi eksternal (GPS, email, push, WhatsApp).
        Schema::create('integration_logs', function (Blueprint $table) {
            $table->id();
            $table->string('channel', 20);
            $table->string('operation', 60);
            $table->string('status', 10);
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->string('message', 500)->nullable();
            $table->json('context')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['channel', 'created_at']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_logs');
        Schema::dropIfExists('trip_locations');
        Schema::dropIfExists('gps_alert_events');
        Schema::dropIfExists('gps_alerts');
        Schema::dropIfExists('planned_route_points');
        Schema::dropIfExists('planned_routes');
        Schema::table('geofences', function (Blueprint $table) {
            $table->dropColumn('type');
        });
        Schema::table('gps_position_histories', function (Blueprint $table) {
            $table->dropUnique('gps_history_device_event_unique');
            $table->dropColumn(['event_id', 'extra']);
        });
    }
};
