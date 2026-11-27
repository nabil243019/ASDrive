<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vehicle;
use App\Support\GeoSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Proksi peta. Respons palsu mengikuti bentuk dokumentasi resmi Nominatim/OSRM/Google;
 * pemanggilan ke layanan sungguhan TIDAK diuji di sini.
 */
class GeoApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_cari_tempat_osm(): void
    {
        Http::fake(['nominatim.openstreetmap.org/search*' => Http::response([
            ['name' => 'Tunjungan Plaza', 'display_name' => 'Tunjungan Plaza, Surabaya, Jawa Timur', 'lat' => '-7.2620123', 'lon' => '112.7380456'],
            ['display_name' => 'Titik tanpa koordinat valid', 'lat' => '0', 'lon' => '0'],
        ])]);
        Sanctum::actingAs(User::factory()->create());

        $res = $this->getJson('/api/geo/search?q=tunjungan&lat=-7.25&lng=112.75')->assertOk();
        $this->assertCount(1, $res->json('data'));
        $this->assertSame('Tunjungan Plaza', $res->json('data.0.name'));
        $this->assertEquals(-7.2620123, $res->json('data.0.lat'));   // presisi penuh
        $this->assertEquals(112.7380456, $res->json('data.0.lng'));
        Http::assertSent(fn ($r) => str_contains($r->url(), 'countrycodes=id') && str_contains($r->header('User-Agent')[0], 'ASDrive'));
    }

    public function test_alamat_dari_koordinat_osm(): void
    {
        Http::fake(['nominatim.openstreetmap.org/reverse*' => Http::response(['name' => 'Jl. Basuki Rahmat', 'display_name' => 'Jl. Basuki Rahmat 8, Genteng, Surabaya'])]);
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/geo/reverse?lat=-7.2619&lng=112.7399')->assertOk()
            ->assertJsonPath('address', 'Jl. Basuki Rahmat 8, Genteng, Surabaya');
    }

    public function test_alamat_tidak_ditemukan_memberi_pesan_indonesia(): void
    {
        Http::fake(['nominatim.openstreetmap.org/reverse*' => Http::response(['error' => 'Unable to geocode'])]);
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/geo/reverse?lat=-1.1&lng=100.1')->assertStatus(503)
            ->assertJsonFragment(['message' => 'Alamat untuk titik ini tidak ditemukan. Geser titik atau cari nama tempatnya.']);
    }

    public function test_rute_osrm_menghasilkan_km_menit_dan_polyline(): void
    {
        Http::fake(['router.project-osrm.org/*' => Http::response(['code' => 'Ok', 'routes' => [['distance' => 12345.6, 'duration' => 1501, 'geometry' => '_p~iF~ps|U_ulLnnqC_mqNvxq`@']]])]);
        Sanctum::actingAs(User::factory()->create());

        $res = $this->postJson('/api/geo/route', ['from_lat' => -7.25, 'from_lng' => 112.75, 'to_lat' => -7.3, 'to_lng' => 112.8])->assertOk();
        $this->assertEquals(12.35, $res->json('distance_km'));
        $this->assertSame(26, $res->json('duration_min'));
        $this->assertSame('_p~iF~ps|U_ulLnnqC_mqNvxq`@', $res->json('polyline'));
        Http::assertSent(fn ($r) => str_contains($r->url(), '/route/v1/driving/112.75,-7.25;112.8,-7.3'));
    }

    public function test_layanan_gagal_memberi_503_bukan_data_palsu(): void
    {
        Http::fake(['*' => Http::response('error', 500)]);
        Sanctum::actingAs(User::factory()->create());
        $this->postJson('/api/geo/route', ['from_lat' => -7.25, 'from_lng' => 112.75, 'to_lat' => -7.3, 'to_lng' => 112.8])->assertStatus(503);
    }

    public function test_validasi_koordinat_dan_login_wajib(): void
    {
        $this->getJson('/api/geo/reverse?lat=1&lng=1')->assertUnauthorized();
        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/geo/reverse?lat=999&lng=1')->assertStatus(422);
        $this->getJson('/api/geo/search?q=ab')->assertStatus(422);
    }

    public function test_google_tanpa_kunci_memberi_pesan_jelas_dan_dengan_kunci_memakai_places_baru(): void
    {
        GeoSettings::save(['provider' => 'google']);
        Sanctum::actingAs(User::factory()->create());
        Http::fake(['places.googleapis.com/*' => Http::response(['places' => [['displayName' => ['text' => 'Tunjungan Plaza'], 'formattedAddress' => 'Jl. Basuki Rahmat, Surabaya', 'location' => ['latitude' => -7.2619, 'longitude' => 112.7399]]]])]);
        $this->getJson('/api/geo/search?q=tunjungan plaza')->assertStatus(503)->assertJsonFragment(['message' => 'Kunci Google Maps belum diisi. Admin: Pengaturan > Peta & Rute.']);
        Http::assertNothingSent();

        GeoSettings::save(['google_key' => \Illuminate\Support\Facades\Crypt::encryptString('KUNCI-UJI')]);
        $this->getJson('/api/geo/search?q=tunjungan plaza')->assertOk()->assertJsonPath('data.0.name', 'Tunjungan Plaza');
        Http::assertSent(fn ($r) => $r->header('X-Goog-Api-Key')[0] === 'KUNCI-UJI');
    }

    public function test_pesanan_menyimpan_koordinat_rute_dan_jarak_pulang_pergi(): void
    {
        Http::fake(['router.project-osrm.org/*' => Http::response(['code' => 'Ok', 'routes' => [['distance' => 10000, 'duration' => 1200, 'geometry' => '_p~iF~ps|U_ulLnnqC_mqNvxq`@']]])]);
        $v = Vehicle::factory()->create();
        Sanctum::actingAs(User::factory()->create());
        $d = now()->addDays(2)->format('Y-m-d');

        $res = $this->postJson('/api/bookings', [
            'vehicle_id' => $v->id, 'pickup_date' => $d,
            'start_location' => 'Jl. A', 'destination' => 'Jl. B', 'purpose' => 'Survei',
            'start_lat' => -7.2575123, 'start_lng' => 112.7521456, // dari klien: harus diabaikan (titik awal tetap kantor)
            'dest_lat' => -7.3, 'dest_lng' => 112.8, 'round_trip' => true,
            'route_distance_km' => 1, // dari klien: harus diabaikan
        ])->assertCreated();

        $res->assertJsonPath('data.round_trip', true)->assertJsonPath('data.route_distance_km', 10)->assertJsonPath('data.total_distance_km', 20);
        $office = \App\Support\Settings::office();
        $this->assertDatabaseHas('bookings', ['start_lat' => $office['lat'], 'start_lng' => $office['lng'], 'round_trip' => 1]);
        $this->assertDatabaseMissing('bookings', ['start_lat' => -7.2575123]);
    }

    public function test_pesanan_dari_aplikasi_wajib_koordinat(): void
    {
        $v = Vehicle::factory()->create();
        Sanctum::actingAs(User::factory()->create());
        $d = now()->addDays(2)->format('Y-m-d');
        $this->postJson('/api/bookings', [
            'vehicle_id' => $v->id, 'pickup_date' => $d,
            'destination' => 'Diketik manual', 'purpose' => 'x',
        ])->assertStatus(422)->assertJsonValidationErrors(['dest_lat'])->assertJsonMissingValidationErrors(['start_lat', 'start_location']);
    }

    public function test_titik_awal_selalu_kantor_dan_dapat_diatur_admin(): void
    {
        $v = Vehicle::factory()->create();
        Sanctum::actingAs(User::factory()->create());
        $d = now()->addDays(2)->format('Y-m-d');

        $this->getJson('/api/office')->assertOk()->assertJsonPath('name', 'PT Usaha Adi Sanggoro (ASNET)');
        \App\Support\Settings::set('office.lat', '-6.6000');
        \App\Support\Settings::set('office.lng', '106.8000');
        \App\Support\Settings::set('office.address', 'Jl. Kantor Uji No. 1');
        $this->getJson('/api/office')->assertOk()->assertJsonPath('lat', -6.6)->assertJsonPath('address', 'Jl. Kantor Uji No. 1');

        $this->postJson('/api/bookings', [
            'vehicle_id' => $v->id, 'pickup_date' => $d,
            'start_location' => 'Rumah Palsu', 'destination' => 'Jl. B', 'purpose' => 'x',
            'dest_lat' => -7.3, 'dest_lng' => 112.8,
        ])->assertCreated()->assertJsonPath('data.start_location', 'Jl. Kantor Uji No. 1')->assertJsonPath('data.start_lat', -6.6);
    }
}
