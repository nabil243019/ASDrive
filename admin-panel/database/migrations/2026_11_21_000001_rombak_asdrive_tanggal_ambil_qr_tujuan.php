<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Rombak ASDrive (revisi 21 Nov 2026):
 *  - Peminjaman hanya punya TANGGAL AMBIL (pickup_date). Tidak ada tanggal/jam kembali: kendaraan dianggap
 *    terpakai sampai dikembalikan. Kolom pickup_at, return_at, early_odometer_at dihapus.
 *  - Pengembalian wajib memindai QR di pos satpam: kolom bukti QR di vehicle_checkins.
 *  - Ganti tujuan di tengah perjalanan: tabel booking_destination_changes.
 *  - Tujuan yang sering dipakai per pengguna: tabel frequent_destinations.
 *  - Retensi: bookings.finished_at (kapan peminjaman berakhir) dan bookings.detail_purged_at.
 *  - Fitur tambah waktu dan keterlambatan dihapus (tidak ada lagi jadwal kembali).
 *
 * Data lama dikonversi: pickup_date = tanggal dari pickup_at, status "late" menjadi "in_use".
 */
return new class extends Migration
{
    public function up(): void
    {
        // Peringatan "berhenti sebelum tujuan" dihapus dari sistem: yang masih terbuka ditutup agar tidak terus berbunyi.
        if (Schema::hasTable('trip_alerts')) {
            DB::table('trip_alerts')->where('type', 'long_stop')->where('status', '!=', 'resolved')->update([
                'status' => 'resolved', 'resolved_at' => now(), 'resolution' => 'auto', 'phone_alarm_due_at' => null,
            ]);
        }

        // ---- bookings --------------------------------------------------------------------------------------
        Schema::table('bookings', function (Blueprint $table) {
            $table->date('pickup_date')->nullable()->after('vehicle_id');
            $table->dateTime('finished_at')->nullable()->after('cancel_reason');
            $table->dateTime('detail_purged_at')->nullable()->after('finished_at');
        });

        DB::table('bookings')->orderBy('id')->select(['id', 'pickup_at', 'status', 'cancelled_at', 'decided_at', 'updated_at'])->each(function ($b) {
            $finished = in_array($b->status, ['completed', 'rejected', 'cancelled'], true)
                ? (DB::table('vehicle_checkins')->where('booking_id', $b->id)->value('returned_at') ?? $b->cancelled_at ?? $b->decided_at ?? $b->updated_at)
                : null;
            DB::table('bookings')->where('id', $b->id)->update([
                'pickup_date' => substr((string) $b->pickup_at, 0, 10),
                'finished_at' => $finished,
            ]);
        });
        DB::table('bookings')->where('status', 'late')->update(['status' => 'in_use']);

        // MySQL/MariaDB: indeks lama dipakai foreign key vehicle_id, jadi indeks pengganti dibuat DULU
        // (galat 1553 "needed in a foreign key constraint" bila dihapus lebih dulu).
        Schema::table('bookings', function (Blueprint $table) {
            $table->index(['vehicle_id', 'status'], 'bookings_vehicle_status_idx');
        });
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex('bookings_vehicle_schedule_idx');
            $table->dropIndex(['pickup_at']);
            $table->dropIndex(['return_at']);
        });
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['pickup_at', 'return_at', 'early_odometer_at']);
        });
        Schema::table('bookings', function (Blueprint $table) {
            $table->date('pickup_date')->nullable(false)->change();
            $table->index('pickup_date');
            $table->index(['status', 'finished_at'], 'bookings_status_finished_idx');
        });

        // ---- vehicle_checkins: tanpa terlambat/lebih awal; ada bukti QR kantor ------------------------------
        Schema::table('vehicle_checkins', function (Blueprint $table) {
            $table->dropIndex(['is_late']);
        });
        Schema::table('vehicle_checkins', function (Blueprint $table) {
            $table->dropColumn(['is_late', 'late_minutes', 'is_early', 'early_minutes', 'early_reason']);
        });
        Schema::table('vehicle_checkins', function (Blueprint $table) {
            // Waktu QR pos satpam dipindai (null = data lama sebelum ada QR).
            $table->dateTime('qr_verified_at')->nullable()->after('returned_at');
            $table->decimal('qr_lat', 10, 7)->nullable()->after('qr_verified_at');
            $table->decimal('qr_lng', 10, 7)->nullable()->after('qr_lat');
            // Jarak ponsel ke titik kantor saat memindai (meter) dan apakah masih dalam radius kantor.
            $table->unsignedInteger('qr_distance_m')->nullable()->after('qr_lng');
            $table->boolean('qr_location_ok')->nullable()->after('qr_distance_m');
        });

        // ---- tambah waktu: dihapus --------------------------------------------------------------------------
        Schema::dropIfExists('booking_extensions');

        // ---- ganti tujuan di tengah perjalanan ---------------------------------------------------------------
        Schema::create('booking_destination_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            // Titik awal perpindahan: posisi GPS peminjam saat mengganti tujuan.
            $table->string('from_place', 200)->nullable();
            $table->decimal('from_lat', 10, 7)->nullable();
            $table->decimal('from_lng', 10, 7)->nullable();
            $table->string('previous_destination', 200);
            $table->decimal('previous_lat', 10, 7)->nullable();
            $table->decimal('previous_lng', 10, 7)->nullable();
            $table->string('new_destination', 200);
            $table->decimal('new_lat', 10, 7)->nullable();
            $table->decimal('new_lng', 10, 7)->nullable();
            $table->string('reason', 255)->nullable();
            $table->decimal('route_distance_km', 8, 1)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['booking_id', 'created_at']);
        });

        // ---- tujuan yang sering dipakai (per pengguna) -------------------------------------------------------
        Schema::create('frequent_destinations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('name', 200);
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            // Kunci tempat: koordinat dibulatkan ±100 m, agar tempat yang sama tidak tercatat dobel.
            $table->string('place_key', 32);
            $table->unsignedInteger('use_count')->default(1);
            $table->dateTime('last_used_at');
            $table->timestamps();

            $table->unique(['user_id', 'place_key']);
            $table->index(['user_id', 'use_count']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('frequent_destinations');
        Schema::dropIfExists('booking_destination_changes');

        Schema::create('booking_extensions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->dateTime('previous_return_at');
            $table->dateTime('requested_return_at');
            $table->unsignedInteger('extra_minutes');
            $table->string('reason', 500)->nullable();
            $table->string('status', 20)->default('pending');
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('decided_at')->nullable();
            $table->string('decision_note', 500)->nullable();
            $table->timestamps();
        });

        Schema::table('vehicle_checkins', function (Blueprint $table) {
            $table->dropColumn(['qr_verified_at', 'qr_lat', 'qr_lng', 'qr_distance_m', 'qr_location_ok']);
        });
        Schema::table('vehicle_checkins', function (Blueprint $table) {
            $table->boolean('is_late')->default(false);
            $table->unsignedInteger('late_minutes')->default(0);
            $table->boolean('is_early')->default(false);
            $table->unsignedInteger('early_minutes')->default(0);
            $table->string('early_reason', 500)->nullable();
            $table->index('is_late');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->dateTime('pickup_at')->nullable();
            $table->dateTime('return_at')->nullable();
            $table->dateTime('early_odometer_at')->nullable();
            $table->index('pickup_at');
            $table->index('return_at');
        });
        // Jam tidak pernah disimpan di versi baru; dipulihkan sebagai 08:00 (ambil) dan 17:00 (kembali) pada tanggal yang sama.
        DB::table('bookings')->orderBy('id')->select(['id', 'pickup_date'])->each(function ($b) {
            $d = substr((string) $b->pickup_date, 0, 10);
            DB::table('bookings')->where('id', $b->id)->update(['pickup_at' => $d.' 08:00:00', 'return_at' => $d.' 17:00:00']);
        });
        // Indeks lama dibuat lebih dulu: indeks ini juga dipakai foreign key vehicle_id (MySQL galat 1553).
        Schema::table('bookings', function (Blueprint $table) {
            $table->index(['vehicle_id', 'status', 'pickup_at', 'return_at'], 'bookings_vehicle_schedule_idx');
        });
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex('bookings_vehicle_status_idx');
            $table->dropIndex(['pickup_date']);
            $table->dropIndex('bookings_status_finished_idx');
        });
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['pickup_date', 'finished_at', 'detail_purged_at']);
        });
    }
};
