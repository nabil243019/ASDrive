<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pelacak GPS kendaraan dibatalkan; posisi kendaraan kini berasal dari ponsel karyawan yang meminjam.
 *
 *  - Menghapus semua tabel pelacak lama (perangkat, posisi, area, peringatan lama) dan kolom vehicles.gps_device_id.
 *  - Membuat trip_tracks (status pelacakan live per peminjaman), trip_alerts (peringatan perjalanan)
 *    dan trip_alert_events (riwayat penanganan).
 *  - Tabel trip_locations (titik lokasi dari ponsel) tetap dipakai.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('vehicles', 'gps_device_id')) {
            if (DB::getDriverName() === 'sqlite') {
                // SQLite menolak menghapus kolom yang masih punya indeks unik.
                Schema::table('vehicles', fn (Blueprint $table) => $table->dropUnique(['gps_device_id']));
                Schema::table('vehicles', fn (Blueprint $table) => $table->dropForeign(['gps_device_id']));
                Schema::table('vehicles', fn (Blueprint $table) => $table->dropColumn('gps_device_id'));
            } else {
                Schema::table('vehicles', function (Blueprint $table) {
                    $table->dropConstrainedForeignId('gps_device_id');
                });
            }
        }

        // Urutan: anak dulu, induk belakangan.
        foreach (['gps_alert_events', 'gps_alerts', 'gps_position_histories', 'gps_latest_positions', 'geofences', 'gps_devices'] as $t) {
            Schema::dropIfExists($t);
        }

        DB::table('system_settings')->where(function ($q) {
            $q->where('key', 'like', 'gps.%')->orWhere('key', 'like', 'gpsconn.%')->orWhere('key', 'like', 'monitoring.%');
        })->delete();

        Schema::create('trip_tracks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('vehicle_id')->constrained('vehicles')->restrictOnDelete();
            // waiting (belum menyalakan lokasi) | active | location_off | signal_lost | arrived | ended
            $table->string('state', 20)->default('waiting');
            // moving | stopped | null (belum diketahui)
            $table->string('motion', 10)->nullable();
            $table->boolean('has_departed')->default(false);
            $table->dateTime('opened_at');
            $table->dateTime('started_at')->nullable();
            $table->dateTime('last_point_at')->nullable();
            $table->dateTime('last_seen_at')->nullable();
            $table->decimal('last_lat', 10, 7)->nullable();
            $table->decimal('last_lng', 10, 7)->nullable();
            $table->decimal('last_speed_kph', 6, 2)->nullable();
            $table->decimal('last_accuracy_m', 7, 1)->nullable();
            $table->unsignedInteger('distance_to_dest_m')->nullable();
            $table->dateTime('stopped_since')->nullable();
            $table->dateTime('location_off_since')->nullable();
            $table->dateTime('ended_at')->nullable();
            // arrived | returned | manual
            $table->string('ended_reason', 20)->nullable();
            $table->timestamps();

            $table->index('state');
        });

        Schema::create('trip_alerts', function (Blueprint $table) {
            $table->id();
            // location_off | signal_lost | long_stop | not_started | admin_ping
            $table->string('type', 30);
            // open | acknowledged | resolved
            $table->string('status', 20)->default('open');
            // info | warning | critical
            $table->string('severity', 10)->default('warning');
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained('vehicles')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('incident_key', 150)->unique();
            $table->dateTime('started_at');
            $table->dateTime('last_seen_at');
            $table->dateTime('resolved_at')->nullable();
            // auto | manual | driver
            $table->string('resolution', 10)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->json('details')->nullable();
            // Alarm di ponsel peminjam: kapan berbunyi berikutnya, berapa kali sudah, kapan dibisukan peminjam.
            $table->dateTime('phone_alarm_due_at')->nullable();
            $table->unsignedSmallInteger('phone_alarm_count')->default(0);
            $table->dateTime('driver_ack_at')->nullable();
            $table->string('driver_note', 255)->nullable();
            $table->dateTime('snoozed_until')->nullable();
            $table->dateTime('notified_at')->nullable();
            $table->foreignId('acknowledged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('acknowledged_at')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('handling_note')->nullable();
            $table->timestamps();

            $table->index(['status', 'type']);
            $table->index(['booking_id', 'status']);
            $table->index('started_at');
        });

        Schema::create('trip_alert_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_alert_id')->constrained('trip_alerts')->cascadeOnDelete();
            // opened | updated | acknowledged | resolved | note | phone_alarm | driver_ack
            $table->string('action', 20);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('note', 500)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['trip_alert_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trip_alert_events');
        Schema::dropIfExists('trip_alerts');
        Schema::dropIfExists('trip_tracks');
        // Tabel pelacak lama sengaja tidak dibuat ulang (fitur dibatalkan).
    }
};
