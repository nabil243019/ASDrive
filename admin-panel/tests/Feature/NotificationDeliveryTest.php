<?php

namespace Tests\Feature;

use App\Enums\DeliveryStatus;
use App\Mail\NotificationMail;
use App\Models\Booking;
use App\Models\DeviceToken;
use App\Models\NotificationDelivery;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Semua pemanggilan eksternal (FCM, WhatsApp, SMTP) DISIMULASIKAN dengan Http::fake / Mail::fake.
 * Tes ini membuktikan logika status & percobaan ulang, BUKAN keberhasilan pengiriman nyata.
 */
class NotificationDeliveryTest extends TestCase
{
    use RefreshDatabase;

    private string $credFile;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config(['notifications.retry.backoff' => [1, 1, 1]]);
        // Aplikasi teknisi kini berbasis web (Web Push). Kanal FCM tetap didukung bila diaktifkan lewat konfigurasi:
        // pengujian kanal FCM memakai pemetaan khusus ini.
        config([
            'notifications.events.booking_approved' => ['database', 'push', 'email', 'whatsapp'],
            'notifications.events.trip_driver_alarm' => ['database', 'push'],
        ]);
    }

    protected function tearDown(): void
    {
        if (isset($this->credFile) && is_file($this->credFile)) {
            @unlink($this->credFile);
        }
        parent::tearDown();
    }

    private function fcmCredentials(): void
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($key, $pem);
        $this->credFile = tempnam(sys_get_temp_dir(), 'fcm');
        file_put_contents($this->credFile, json_encode([
            'type' => 'service_account', 'project_id' => 'proyek-uji', 'client_email' => 'uji@proyek-uji.iam.gserviceaccount.com',
            'private_key' => $pem, 'token_uri' => 'https://oauth2.googleapis.com/token',
        ]));
        config(['notifications.push.enabled' => true, 'notifications.push.credentials_path' => $this->credFile, 'notifications.push.project_id' => 'proyek-uji']);
    }

    private function deliver(User $u, string $type = 'booking_approved', ?string $dedupe = null, array $data = []): void
    {
        app(NotificationService::class)->notify($u, $type, 'Judul uji', 'Isi uji', $data, $dedupe);
    }

    public function test_tanpa_kredensial_kanal_dilewati_bukan_dianggap_terkirim(): void
    {
        config(['notifications.push.enabled' => false, 'notifications.whatsapp.enabled' => false, 'mail.default' => 'log']);
        $u = User::factory()->create();

        $this->deliver($u);

        $this->assertSame(3, NotificationDelivery::count()); // push, email, whatsapp
        $this->assertSame(0, NotificationDelivery::whereIn('status', ['sent', 'delivered'])->count());
        $this->assertSame(3, NotificationDelivery::where('status', 'skipped')->count());
        $this->assertNotNull(NotificationDelivery::first()->last_error);
        $this->assertDatabaseCount('app_notifications', 1);
    }

    public function test_pengiriman_tidak_dijalankan_sebelum_diantrekan_selesai_status_awal_queued(): void
    {
        Queue::fake();
        $u = User::factory()->create();
        $this->deliver($u);

        $this->assertGreaterThan(0, NotificationDelivery::count());
        $this->assertSame(0, NotificationDelivery::where('status', '!=', 'queued')->count());
    }

    public function test_email_terkirim_lewat_smtp_berstatus_sent_bukan_delivered(): void
    {
        Mail::fake();
        config(['mail.default' => 'smtp', 'notifications.push.enabled' => false]);
        $u = User::factory()->create(['email' => 'budi@contoh.co.id']);

        $this->deliver($u);

        Mail::assertSent(NotificationMail::class, fn ($m) => $m->hasTo('budi@contoh.co.id'));
        $d = NotificationDelivery::where('channel', 'email')->first();
        $this->assertSame(DeliveryStatus::Sent, $d->status);
        $this->assertNull($d->delivered_at);
    }

    public function test_email_dimatikan_pengguna_dilewati(): void
    {
        Mail::fake();
        config(['mail.default' => 'smtp']);
        $u = User::factory()->create(['email_notifications' => false]);

        $this->deliver($u);

        Mail::assertNothingSent();
        $this->assertSame(DeliveryStatus::Skipped, NotificationDelivery::where('channel', 'email')->first()->status);
    }

    public function test_push_fcm_berhasil_dan_token_tidak_valid_dicabut(): void
    {
        $this->fcmCredentials();
        $u = User::factory()->create();
        $good = DeviceToken::create(['user_id' => $u->id, 'token_hash' => DeviceToken::hash('tokenbagus1234567890abc'), 'token' => 'tokenbagus1234567890abc']);
        $bad = DeviceToken::create(['user_id' => $u->id, 'token_hash' => DeviceToken::hash('tokenmati1234567890abcd'), 'token' => 'tokenmati1234567890abcd']);

        Http::fake(function ($request) {
            if (str_contains($request->url(), 'oauth2.googleapis.com')) {
                return Http::response(['access_token' => 'at-uji', 'expires_in' => 3600]);
            }
            if (($request['message']['token'] ?? '') === 'tokenmati1234567890abcd') {
                return Http::response(['error' => ['status' => 'NOT_FOUND', 'details' => [['errorCode' => 'UNREGISTERED']]]], 404);
            }

            return Http::response(['name' => 'projects/proyek-uji/messages/123']);
        });

        $this->deliver($u, 'booking_approved');

        $d = NotificationDelivery::where('channel', 'push')->first();
        $this->assertSame(DeliveryStatus::Sent, $d->status);
        $this->assertNotNull($bad->fresh()->revoked_at, 'Token tidak valid harus dicabut');
        $this->assertNull($good->fresh()->revoked_at);
        // Permintaan FCM memakai token Bearer hasil OAuth dan data bertipe string.
        Http::assertSent(fn ($r) => str_contains($r->url(), 'fcm.googleapis.com/v1/projects/proyek-uji/messages:send')
            && $r->hasHeader('Authorization', 'Bearer at-uji')
            && is_string($r['message']['data']['delivery_id']));
    }

    public function test_push_alarm_berprioritas_tinggi_berbunyi_dan_bertag_kunci_dedupe(): void
    {
        $this->fcmCredentials();
        $u = User::factory()->create();
        DeviceToken::create(['user_id' => $u->id, 'token_hash' => DeviceToken::hash('tokenbagus1234567890abc'), 'token' => 'tokenbagus1234567890abc']);
        Http::fake(function ($request) {
            return str_contains($request->url(), 'oauth2.googleapis.com')
                ? Http::response(['access_token' => 'at-uji', 'expires_in' => 3600])
                : Http::response(['name' => 'projects/proyek-uji/messages/9']);
        });

        $this->deliver($u, 'trip_driver_alarm', 'odo:42:1790000000');

        Http::assertSent(function ($r) {
            if (! str_contains($r->url(), 'messages:send')) {
                return false;
            }
            $a = $r['message']['android'];

            return $a['priority'] === 'HIGH'
                && $a['notification']['channel_id'] === 'adrive_alerts_v2'
                && $a['notification']['sound'] === 'adrive_alarm'
                && $a['notification']['visibility'] === 'PUBLIC'
                && $a['notification']['notification_priority'] === 'PRIORITY_MAX'
                && $a['notification']['tag'] === 'odo:42:1790000000'
                && $r['message']['data']['event'] === 'trip_driver_alarm';
        });
    }

    public function test_push_tanpa_perangkat_terdaftar_dilewati(): void
    {
        $this->fcmCredentials();
        Http::fake();
        $u = User::factory()->create();
        $this->deliver($u);
        $d = NotificationDelivery::where('channel', 'push')->first();
        $this->assertSame(DeliveryStatus::Skipped, $d->status);
        Http::assertNothingSent();
    }

    public function test_push_gagal_sementara_dicoba_ulang_dengan_batas_lalu_gagal(): void
    {
        $this->fcmCredentials();
        $u = User::factory()->create();
        DeviceToken::create(['user_id' => $u->id, 'token_hash' => DeviceToken::hash('tokenbagus1234567890abc'), 'token' => 'tokenbagus1234567890abc']);
        Http::fake(function ($request) {
            if (str_contains($request->url(), 'oauth2')) {
                return Http::response(['access_token' => 'at']);
            }

            return Http::response(['error' => ['status' => 'UNAVAILABLE']], 503);
        });
        config(['notifications.retry.tries' => 3]);

        $this->deliver($u);
        $d = NotificationDelivery::where('channel', 'push')->first();
        // Antrean "sync": percobaan pertama selesai, status kembali antre (menunggu percobaan berikutnya).
        $this->assertSame(DeliveryStatus::Queued, $d->status);
        $this->assertSame(1, $d->attempts);

        $dispatcher = app(\App\Services\Notifications\DeliveryDispatcher::class);
        $this->assertNotNull($dispatcher->process($d->fresh()));   // percobaan 2 -> masih mencoba
        $this->assertNull($dispatcher->process($d->fresh()));      // percobaan 3 -> batas, final
        $d->refresh();
        $this->assertSame(DeliveryStatus::Failed, $d->status);
        $this->assertSame(3, $d->attempts);
        $this->assertNotNull($d->failed_at);
    }

    public function test_dedupe_key_mencegah_pengiriman_ganda(): void
    {
        Mail::fake();
        config(['mail.default' => 'smtp', 'notifications.push.enabled' => false]);
        $u = User::factory()->create();

        $this->deliver($u, 'booking_approved', 'kunci-1');
        $this->deliver($u, 'booking_approved', 'kunci-1');

        Mail::assertSent(NotificationMail::class, 1);
        $this->assertSame(1, NotificationDelivery::where('channel', 'email')->count());
        $this->assertDatabaseCount('app_notifications', 1);
    }

    private function waUser(bool $optIn = true): User
    {
        config(['notifications.whatsapp.enabled' => true, 'notifications.whatsapp.phone_number_id' => '111222', 'notifications.whatsapp.access_token' => 'tok-uji',
            'notifications.push.enabled' => false, 'mail.default' => 'log']);

        return User::factory()->create(['whatsapp_number' => '6281234567890', 'whatsapp_opt_in_at' => $optIn ? now() : null]);
    }

    public function test_whatsapp_tanpa_opt_in_dilewati(): void
    {
        Http::fake();
        $this->deliver($this->waUser(false));
        $this->assertSame(DeliveryStatus::Skipped, NotificationDelivery::where('channel', 'whatsapp')->first()->status);
        Http::assertNothingSent();
    }

    public function test_whatsapp_template_terkirim_status_sent_lalu_delivered_hanya_dari_webhook(): void
    {
        $u = $this->waUser();
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.ABC']]])]);

        $this->deliver($u, 'booking_approved');

        $d = NotificationDelivery::where('channel', 'whatsapp')->first();
        $this->assertSame(DeliveryStatus::Sent, $d->status);
        $this->assertSame('wamid.ABC', $d->provider_reference);
        Http::assertSent(fn ($r) => str_contains($r->url(), '/111222/messages')
            && $r['type'] === 'template' && $r['to'] === '6281234567890' && $r->hasHeader('Authorization', 'Bearer tok-uji'));

        // Webhook tanpa tanda tangan ditolak.
        config(['notifications.whatsapp.app_secret' => 'rahasia-uji']);
        $body = json_encode(['entry' => [['changes' => [['value' => ['statuses' => [['id' => 'wamid.ABC', 'status' => 'delivered', 'timestamp' => (string) time()]]]]]]]]);
        $this->call('POST', '/api/webhooks/whatsapp', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => 'sha256=salah'], $body)->assertStatus(401);
        $this->assertSame(DeliveryStatus::Sent, $d->fresh()->status);

        // Dengan tanda tangan benar: delivered.
        $sig = 'sha256='.hash_hmac('sha256', $body, 'rahasia-uji');
        $this->call('POST', '/api/webhooks/whatsapp', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => $sig], $body)->assertOk();
        $d->refresh();
        $this->assertSame(DeliveryStatus::Delivered, $d->status);
        $this->assertNotNull($d->delivered_at);
    }

    public function test_whatsapp_webhook_status_gagal_dan_verifikasi_langganan(): void
    {
        $u = $this->waUser();
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.XYZ']]])]);
        $this->deliver($u, 'booking_approved');
        config(['notifications.whatsapp.app_secret' => 's', 'notifications.whatsapp.verify_token' => 'vt']);

        $body = json_encode(['entry' => [['changes' => [['value' => ['statuses' => [['id' => 'wamid.XYZ', 'status' => 'failed', 'errors' => [['title' => 'Nomor tidak terdaftar']]]]]]]]]]);
        $sig = 'sha256='.hash_hmac('sha256', $body, 's');
        $this->call('POST', '/api/webhooks/whatsapp', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => $sig], $body)->assertOk();
        $d = NotificationDelivery::where('provider_reference', 'wamid.XYZ')->first();
        $this->assertSame(DeliveryStatus::Failed, $d->status);
        $this->assertSame('Nomor tidak terdaftar', $d->last_error);

        $this->get('/api/webhooks/whatsapp?hub.mode=subscribe&hub.verify_token=vt&hub.challenge=12345')->assertOk()->assertSee('12345', false);
        $this->get('/api/webhooks/whatsapp?hub.mode=subscribe&hub.verify_token=salah&hub.challenge=1')->assertForbidden();
    }

    public function test_whatsapp_kesalahan_penyedia_non_retry_langsung_gagal(): void
    {
        $u = $this->waUser();
        Http::fake(['graph.facebook.com/*' => Http::response(['error' => ['code' => 131030, 'message' => 'Recipient not in allowed list']], 400)]);
        $this->deliver($u, 'booking_approved');
        $d = NotificationDelivery::where('channel', 'whatsapp')->first();
        $this->assertSame(DeliveryStatus::Failed, $d->status);
        $this->assertSame(1, $d->attempts);
    }

    public function test_api_perangkat_profil_dan_opt_in(): void
    {
        $u = User::factory()->create();
        Sanctum::actingAs($u);

        $this->postJson('/api/devices', ['token' => str_repeat('a', 40), 'device_name' => 'Samsung A14'])->assertCreated();
        $this->postJson('/api/devices', ['token' => str_repeat('a', 40)])->assertCreated(); // idempoten
        $this->assertSame(1, DeviceToken::count());

        $this->putJson('/api/profile', ['whatsapp_opt_in' => true])->assertStatus(422);
        $this->putJson('/api/profile', ['whatsapp_number' => '0812-3456-7890', 'whatsapp_opt_in' => true, 'push_notifications' => false])
            ->assertOk()->assertJsonPath('data.whatsapp_number', '6281234567890')->assertJsonPath('data.whatsapp_opt_in', true)->assertJsonPath('data.push_notifications', true); // push wajib: permintaan mematikan diabaikan
        $this->assertTrue((bool) $u->fresh()->push_notifications);
        $this->putJson('/api/profile', ['whatsapp_number' => 'abc'])->assertStatus(422);

        $this->deleteJson('/api/devices', ['token' => str_repeat('a', 40)])->assertOk();
        $this->assertNotNull(DeviceToken::first()->revoked_at);
    }

    public function test_admin_melihat_riwayat_dan_mengulang_pengiriman(): void
    {
        $admin = User::factory()->admin()->create();
        config(['notifications.push.enabled' => false, 'mail.default' => 'log']);
        $u = User::factory()->create();
        $this->deliver($u);

        $this->actingAs($admin)->get(route('admin.deliveries.index'))->assertOk()->assertSee('Dilewati');
        $this->actingAs($admin)->get(route('admin.integrations.index'))->assertOk()->assertSee('Belum dikonfigurasi');

        $d = NotificationDelivery::where('channel', 'email')->first();
        $this->actingAs($admin)->post(route('admin.deliveries.retry', $d))->assertRedirect();
        $this->assertDatabaseHas('audit_logs', ['action' => 'notification.retried']);

        // Teknisi tidak boleh mengakses.
        $this->actingAs($u)->get(route('admin.deliveries.index'))->assertForbidden();
    }
}
