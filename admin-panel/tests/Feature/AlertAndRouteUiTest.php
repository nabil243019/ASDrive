<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\TripLocation;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AlertAndRouteUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_menyimpan_rute_dengan_validasi(): void
    {
        $admin = User::factory()->admin()->create();
        $b = Booking::factory()->status(BookingStatus::Approved)->create();

        $this->actingAs($admin)->get(route('admin.routes.edit', $b))->assertOk();
        $this->actingAs($admin)->post(route('admin.routes.save', $b), ['points' => "-6.2,106.8"])->assertSessionHasErrors('points');
        $this->actingAs($admin)->post(route('admin.routes.save', $b), ['points' => "-6.2,106.8\nabc"])->assertSessionHasErrors('points');
        $this->actingAs($admin)->post(route('admin.routes.save', $b), ['points' => "-6.2,106.8\n95,106.9"])->assertSessionHasErrors('points');

        $this->actingAs($admin)->post(route('admin.routes.save', $b), ['name' => 'Kantor-Klien', 'tolerance_m' => 200, 'points' => "-6.2,106.8\n-6.2,106.85\n-6.21,106.9"])->assertRedirect();
        $this->assertDatabaseCount('planned_route_points', 3);

        // Menyimpan ulang mengganti titik lama.
        $this->actingAs($admin)->post(route('admin.routes.save', $b), ['points' => "-6.2,106.8\n-6.3,106.9"])->assertRedirect();
        $this->assertDatabaseCount('planned_route_points', 2);
        $this->assertDatabaseCount('planned_routes', 1);

        $this->actingAs($admin)->delete(route('admin.routes.destroy', $b))->assertRedirect();
        $this->assertDatabaseCount('planned_routes', 0);
        $this->assertDatabaseCount('planned_route_points', 0);
    }

    public function test_rute_tidak_dapat_diubah_untuk_pesanan_selesai(): void
    {
        $admin = User::factory()->admin()->create();
        $b = Booking::factory()->status(BookingStatus::Completed)->create();
        $this->actingAs($admin)->post(route('admin.routes.save', $b), ['points' => "-6.2,106.8\n-6.3,106.9"])->assertSessionHas('error');
        $this->assertDatabaseCount('planned_routes', 0);
    }

    // --------------------------------------------------------- API lokasi ponsel

    public function test_api_lokasi_ponsel_hanya_pemilik_dan_saat_berjalan_serta_idempoten(): void
    {
        $owner = User::factory()->create();
        $b = Booking::factory()->for($owner)->status(BookingStatus::InUse)->create();
        $t1 = now()->subMinutes(2)->toIso8601String();
        $body = ['points' => [
            ['latitude' => -6.2, 'longitude' => 106.8, 'recorded_at' => $t1, 'accuracy_m' => 12, 'speed_kph' => 30],
            ['latitude' => 0, 'longitude' => 0, 'recorded_at' => now()->subMinute()->toIso8601String()],           // tanpa fix
            ['latitude' => -6.2, 'longitude' => 106.8, 'recorded_at' => now()->addHour()->toIso8601String()],       // masa depan
        ]];

        Sanctum::actingAs($owner);
        $this->postJson("/api/bookings/{$b->id}/locations", $body)->assertStatus(202)->assertJsonPath('accepted', 1)->assertJsonPath('rejected', 2);
        $this->postJson("/api/bookings/{$b->id}/locations", $body)->assertStatus(202)->assertJsonPath('accepted', 0)->assertJsonPath('duplicates', 1);
        $this->assertSame(1, TripLocation::count());

        // Orang lain: 404. Pesanan belum berjalan: 409.
        Sanctum::actingAs(User::factory()->create());
        $this->postJson("/api/bookings/{$b->id}/locations", $body)->assertNotFound();
        $pending = Booking::factory()->for($owner)->create();
        Sanctum::actingAs($owner);
        $this->postJson("/api/bookings/{$pending->id}/locations", $body)->assertStatus(409);
        $this->postJson("/api/bookings/{$b->id}/locations", ['points' => []])->assertStatus(422);
    }
}
