<?php

namespace Tests\Feature;

use App\Models\TripAlert;
use App\Models\IntegrationLog;
use App\Models\NotificationDelivery;
use App\Models\TripLocation;
use App\Models\User;
use App\Services\IntegrationLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_header_keamanan_ada_di_web_dan_api(): void
    {
        $r = $this->get('/masuk');
        $r->assertOk()->assertHeader('X-Frame-Options', 'DENY')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString("frame-ancestors 'none'", $r->headers->get('Content-Security-Policy'));

        $api = $this->getJson('/api/auth/me');
        $api->assertStatus(401)->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertNull($api->headers->get('Content-Security-Policy'));
    }

    public function test_csp_mengizinkan_ubin_peta_dan_font_ikon_kalender(): void
    {
        $csp = (string) $this->get('/masuk')->headers->get('Content-Security-Policy');
        $this->assertStringContainsString('https://*.tile.openstreetmap.org', $csp);
        $this->assertMatchesRegularExpression("/font-src[^;]*data:/", $csp);
    }

    public function test_logo_baru_tersedia_dan_dipakai_di_halaman_masuk(): void
    {
        foreach (['logo.png', 'logo-96.png', 'logo-192.png', 'favicon.ico', 'favicon-32.png', 'apple-touch-icon.png'] as $f) {
            $this->assertFileExists(public_path('img/'.$f));
        }
        $this->assertFileDoesNotExist(public_path('img/logo.svg'));
        $this->get('/masuk')->assertOk()->assertSee('img/logo.png', false)->assertSee('img/favicon.ico', false);
    }

    public function test_cors_tidak_mengizinkan_origin_sembarang(): void
    {
        $r = $this->call('OPTIONS', '/api/auth/login', [], [], [], ['HTTP_ORIGIN' => 'https://jahat.example', 'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST']);
        $this->assertNull($r->headers->get('Access-Control-Allow-Origin'));
    }

    public function test_login_api_dibatasi_laju(): void
    {
        $codes = [];
        for ($i = 0; $i < 12; $i++) {
            $codes[] = $this->postJson('/api/auth/login', ['email' => 'x@contoh.co.id', 'password' => 'salah'])->status();
        }
        $this->assertContains(429, $codes);
    }

    public function test_login_web_dibatasi_laju(): void
    {
        // Percobaan beruntun pada satu akun dibatasi (anti tebak sandi); pesannya Indonesia, bukan "429" mentah.
        $pesan = [];
        for ($i = 0; $i < 9; $i++) {
            $pesan[] = $this->post('/masuk', ['email' => 'x@contoh.co.id', 'password' => 'salah'])->assertRedirect()->getSession()->get('errors')?->first('email');
        }
        $this->assertTrue(collect($pesan)->contains(fn ($m) => str_contains((string) $m, 'Terlalu banyak')));
        $this->assertStringNotContainsString('Terlalu banyak', (string) $pesan[0]);
    }

    public function test_webhook_whatsapp_menolak_tanpa_rahasia(): void
    {
        config(['notifications.whatsapp.app_secret' => null]);
        $this->postJson('/api/webhooks/whatsapp', [])->assertStatus(503);
        $this->postJson('/api/gps/ingest', [])->assertNotFound(); // pelacak GPS sudah dihapus; posisi hanya dari ponsel peminjam
    }

    public function test_log_integrasi_menyembunyikan_rahasia(): void
    {
        app(IntegrationLogger::class)->record('push', 'send', false, 500, 10, 'gagal', ['access_token' => 'RAHASIA1', 'nested' => ['Authorization' => 'Bearer RAHASIA2', 'ok' => 'boleh']]);
        $json = json_encode(IntegrationLog::first()->context);
        $this->assertStringNotContainsString('RAHASIA', $json);
        $this->assertStringContainsString('boleh', $json);
    }

    public function test_mass_assignment_role_tidak_dapat_diubah_lewat_profil(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u, 'sanctum')->putJson('/api/profile', ['role' => 'admin', 'is_active' => false, 'email' => 'baru@x.com', 'phone' => '0811'])->assertOk();
        $u->refresh();
        $this->assertSame('technician', $u->role->value);
        $this->assertTrue($u->is_active);
        $this->assertNotSame('baru@x.com', $u->email);
    }

    public function test_perintah_retensi_menghapus_data_lama_saja(): void
    {
        $u = User::factory()->create();
        $b = \App\Models\Booking::factory()->create();
        IntegrationLog::create(['channel' => 'push', 'operation' => 'x', 'status' => 'ok', 'created_at' => now()->subDays(100)]);
        IntegrationLog::create(['channel' => 'push', 'operation' => 'y', 'status' => 'ok', 'created_at' => now()]);
        NotificationDelivery::create(['user_id' => $u->id, 'event_type' => 'e', 'channel' => 'email', 'status' => 'sent', 'title' => 't', 'created_at' => now()->subDays(400), 'updated_at' => now()]);
        NotificationDelivery::create(['user_id' => $u->id, 'event_type' => 'e', 'channel' => 'push', 'status' => 'queued', 'title' => 't', 'created_at' => now()->subDays(400), 'updated_at' => now()]);
        TripLocation::create(['booking_id' => $b->id, 'user_id' => $u->id, 'latitude' => -6.2, 'longitude' => 106.8, 'recorded_at' => now()->subDays(200), 'received_at' => now()->subDays(200)]);
        TripAlert::create(['type' => 'long_stop', 'status' => 'open', 'severity' => 'warning', 'vehicle_id' => $b->vehicle_id, 'booking_id' => $b->id, 'incident_key' => 'k1', 'started_at' => now()->subDays(500), 'last_seen_at' => now()->subDays(500)]);

        $this->artisan('asdrive:purge', ['--dry-run' => true])->assertSuccessful();
        $this->assertSame(2, IntegrationLog::count());

        $this->artisan('asdrive:purge')->assertSuccessful();
        $this->assertSame(1, IntegrationLog::count());
        $this->assertSame(1, NotificationDelivery::count(), 'Yang masih antre tidak dihapus');
        $this->assertSame(0, TripLocation::count());
        $this->assertSame(1, TripAlert::count(), 'Peringatan terbuka tidak dihapus');
    }
}
