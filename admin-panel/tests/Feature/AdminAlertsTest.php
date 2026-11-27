<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\AppNotification;
use App\Models\Booking;
use App\Models\PushSubscription;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\WebPush\WebPushCrypto as C;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Alarm admin: polling (bunyi/getar di halaman), langganan Web Push, kanal pengiriman. */
class AdminAlertsTest extends TestCase
{
    use RefreshDatabase;

    private function subscription(User $u, string $endpoint = 'https://push.example.test/send/abc'): PushSubscription
    {
        $ua = C::generateKeyPair();

        return PushSubscription::create([
            'user_id' => $u->id, 'endpoint_hash' => PushSubscription::hashEndpoint($endpoint), 'endpoint' => $endpoint,
            'p256dh' => C::b64uEncode($ua['public']), 'auth' => C::b64uEncode(random_bytes(16)),
        ]);
    }

    public function test_pengajuan_booking_membuat_notifikasi_alarm_yang_terbaca_lewat_polling(): void
    {
        $admin = User::factory()->admin()->create();
        $tech = User::factory()->create(['name' => 'Budi']);
        $v = Vehicle::factory()->create();
        Http::fake();
        $this->actingAs($tech, 'sanctum');
        $d = now()->addDay()->format('Y-m-d');
        $this->postJson('/api/bookings', [
            'vehicle_id' => $v->id, 'pickup_date' => $d, 'destination' => 'B', 'purpose' => 'x',
            'dest_lat' => -7.3, 'dest_lng' => 112.8,
        ])->assertCreated();

        $res = $this->actingAs($admin)->getJson('/admin/notifikasi/baru?after=0')->assertOk();
        $item = collect($res->json('items'))->firstWhere('type', 'booking_created');
        $this->assertNotNull($item);
        $this->assertTrue($item['alert']);
        $this->assertStringContainsString('Budi', $item['body']);
        $this->assertSame(1, $res->json('unread'));

        // Polling berikutnya (after = id terakhir) tidak mengulang.
        $this->getJson('/admin/notifikasi/baru?after='.$res->json('latest_id'))->assertOk()->assertJsonCount(0, 'items');
    }

    public function test_polling_hanya_untuk_admin_dan_hanya_milik_sendiri(): void
    {
        $this->getJson('/admin/notifikasi/baru')->assertUnauthorized();
        $tech = User::factory()->create();
        $this->actingAs($tech)->getJson('/admin/notifikasi/baru')->assertStatus(403);

        $a1 = User::factory()->admin()->create();
        $a2 = User::factory()->admin()->create();
        AppNotification::create(['user_id' => $a2->id, 'type' => 'booking_created', 'title' => 'Rahasia admin 2']);
        $this->actingAs($a1)->getJson('/admin/notifikasi/baru?after=0')->assertOk()->assertJsonCount(0, 'items');
    }

    public function test_langganan_push_tersimpan_dan_endpoint_non_https_ditolak(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->postJson('/admin/push/langganan', ['endpoint' => 'http://insecure.test/x', 'keys' => ['p256dh' => 'a', 'auth' => 'b']])->assertStatus(422);

        $this->postJson('/admin/push/langganan', ['endpoint' => 'https://fcm.googleapis.com/fcm/send/xyz', 'keys' => ['p256dh' => 'AAA', 'auth' => 'BBB']])->assertCreated();
        $this->postJson('/admin/push/langganan', ['endpoint' => 'https://fcm.googleapis.com/fcm/send/xyz', 'keys' => ['p256dh' => 'CCC', 'auth' => 'DDD']])->assertCreated();
        $this->assertSame(1, PushSubscription::count(), 'Endpoint yang sama diperbarui, bukan digandakan.');

        $this->deleteJson('/admin/push/langganan', ['endpoint' => 'https://fcm.googleapis.com/fcm/send/xyz'])->assertOk();
        $this->assertSame(0, PushSubscription::count());
    }

    public function test_kunci_vapid_dibuat_otomatis_stabil_dan_privatnya_terenkripsi(): void
    {
        $admin = User::factory()->admin()->create();
        $k1 = $this->actingAs($admin)->getJson('/admin/push/kunci')->assertOk()->json('key');
        $k2 = $this->getJson('/admin/push/kunci')->json('key');
        $this->assertSame($k1, $k2);
        $this->assertSame(65, strlen(C::b64uDecode($k1)));

        $stored = \App\Models\SystemSetting::where('key', 'webpush.vapid_private')->value('value');
        $this->assertNotEmpty($stored);
        $this->assertStringNotContainsString($k1, $stored);
        $this->assertStringStartsWith('eyJ', $stored, 'Berupa payload enkripsi Laravel, bukan kunci mentah.');
    }

    private function process(): void
    {
        $d = app(\App\Services\Notifications\DeliveryDispatcher::class);
        \App\Models\NotificationDelivery::where('channel', 'webpush')->where('status', 'queued')->get()->each(fn ($x) => $d->process($x));
    }

    public function test_pengiriman_push_ke_layanan_dengan_header_vapid_dan_badan_terenkripsi(): void
    {
        Http::fake(['push.example.test/*' => Http::response('', 201)]);
        $admin = User::factory()->admin()->create();
        $this->subscription($admin);

        app(\App\Services\NotificationService::class)->notify($admin, 'booking_created', 'Permintaan peminjaman baru', 'Budi mengajukan Avanza', ['booking_id' => Booking::factory()->create()->id]);
        $this->process();

        Http::assertSent(function ($r) {
            return $r->url() === 'https://push.example.test/send/abc'
                && str_starts_with($r->header('Authorization')[0], 'vapid t=')
                && $r->header('Content-Encoding')[0] === 'aes128gcm'
                && strlen($r->body()) > 86 + 16;
        });
        $this->assertDatabaseHas('notification_deliveries', ['user_id' => $admin->id, 'channel' => 'webpush', 'status' => 'sent']);
    }

    public function test_langganan_kedaluwarsa_410_dihapus_dan_tanpa_langganan_dilewati(): void
    {
        Http::fake(['push.example.test/*' => Http::response('', 410)]);
        $admin = User::factory()->admin()->create();
        $this->subscription($admin);
        $svc = app(\App\Services\NotificationService::class);

        $svc->notify($admin, 'booking_created', 'T', 'B', ['booking_id' => Booking::factory()->create()->id]);
        $this->process();
        $this->assertSame(0, PushSubscription::count());
        $this->assertDatabaseHas('notification_deliveries', ['channel' => 'webpush', 'status' => 'failed']);

        $svc->notify($admin, 'booking_created', 'T2', 'B2', ['booking_id' => Booking::factory()->create()->id]);
        $this->process();
        $this->assertDatabaseHas('notification_deliveries', ['channel' => 'webpush', 'status' => 'skipped']);
    }

    public function test_halaman_peta_rute_dan_detail_pesanan_berpeta_tampil(): void
    {
        $admin = User::factory()->admin()->create();
        $b = Booking::factory()->status(BookingStatus::Approved)->create(['start_lat' => -7.2575, 'start_lng' => 112.7521, 'dest_lat' => -7.3, 'dest_lng' => 112.8, 'route_distance_km' => 12.34, 'route_duration_min' => 25, 'round_trip' => true, 'route_polyline' => '_p~iF~ps|U_ulLnnqC_mqNvxq`@']);

        $this->actingAs($admin)->get("/admin/peminjaman/{$b->id}")->assertOk()
            ->assertSee('Peta Rute Rencana')->assertSee('24,7 km')->assertSee('pulang-pergi');
        $this->get('/admin/pengaturan/peta')->assertOk()->assertSee('Kunci API Google Maps');
        $this->post('/admin/pengaturan/peta', ['provider' => 'google', 'nominatim_url' => 'https://n.test', 'osrm_url' => 'https://o.test'])->assertSessionHasErrors('google_key');
        $this->post('/admin/pengaturan/peta', ['provider' => 'google', 'google_key' => 'RAHASIA-123', 'nominatim_url' => 'https://n.test', 'osrm_url' => 'https://o.test'])->assertSessionHasNoErrors();
        $this->get('/admin/pengaturan/peta')->assertDontSee('RAHASIA-123');
        $this->assertStringNotContainsString('RAHASIA-123', (string) \App\Models\SystemSetting::where('key', 'geoapi.google_key')->value('value'));
    }

    public function test_layout_admin_memuat_tombol_bunyi_dan_skrip_alarm(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('id="alertToggle"', false)->assertSee('js/admin-alerts.js', false)->assertSee('ASDRIVE_ALERTS', false);
        $this->assertFileExists(public_path('admin-sw.js'));
    }
}
