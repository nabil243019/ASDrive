<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Preferensi & persetujuan (consent) penerima notifikasi.
        Schema::table('users', function (Blueprint $table) {
            $table->string('whatsapp_number', 20)->nullable()->after('phone');
            // WhatsApp hanya dikirim jika pengguna memberi persetujuan (opt-in).
            $table->timestamp('whatsapp_opt_in_at')->nullable()->after('whatsapp_number');
            $table->boolean('email_notifications')->default(true)->after('whatsapp_opt_in_at');
            $table->boolean('push_notifications')->default(true)->after('email_notifications');
        });

        // Token perangkat untuk push notification (FCM).
        Schema::create('device_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->char('token_hash', 64)->unique();
            $table->text('token');
            $table->string('platform', 20)->default('android');
            $table->string('device_name', 80)->nullable();
            $table->timestamp('last_seen_at')->nullable();
            // Diisi saat penyedia menyatakan token tidak valid; token tidak dipakai lagi.
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'revoked_at']);
        });

        // Riwayat pengiriman: satu baris per (penerima x kanal x peristiwa).
        Schema::create('notification_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event_type', 60);
            // database (dalam aplikasi) | email | push | whatsapp
            $table->string('channel', 20);
            // queued | sending | sent | delivered | failed | skipped
            $table->string('status', 20)->default('queued');
            // Tujuan ditampilkan tersamarkan (mis. a***@contoh.co.id) agar aman di log/UI.
            $table->string('recipient', 190)->nullable();
            $table->string('title', 200);
            $table->text('body')->nullable();
            $table->json('payload')->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->string('provider_reference', 190)->nullable()->index();
            $table->json('provider_response')->nullable();
            $table->string('dedupe_key', 150)->nullable();
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'channel', 'dedupe_key'], 'notif_delivery_dedupe_unique');
            $table->index(['status', 'created_at']);
            $table->index(['user_id', 'created_at']);
            $table->index(['channel', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_deliveries');
        Schema::dropIfExists('device_tokens');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['whatsapp_number', 'whatsapp_opt_in_at', 'email_notifications', 'push_notifications']);
        });
    }
};
