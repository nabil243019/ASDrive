<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\AppNotification;
use App\Models\Booking;
use App\Models\TripAlert;
use App\Models\TripLocation;
use App\Models\TripTrack;
use App\Models\User;
use App\Services\Tracking\TripTrackingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Pelacakan perjalanan lewat lokasi ponsel peminjam: API aplikasi, aturan server, dan halaman admin. */
class TripTrackingTest extends TestCase
{
    use RefreshDatabase;

    private const START = [-6.2000, 106.8000];
    private const DEST = [-6.2000, 106.9000];

    private function trip(?User $owner = null): Booking
    {
        $owner ??= User::factory()->create(['phone' => '081234567890']);

        return Booking::factory()->for($owner)->status(BookingStatus::InUse)->create([
            'start_lat' => self::START[0], 'start_lng' => self::START[1], 'dest_lat' => self::DEST[0], 'dest_lng' => self::DEST[1],
            'destination' => 'Gedung Klien',
        ]);
    }

    /** @return array<string, mixed> */
    private function pt(int $minutesAgo, array $at, ?float $speed = null, float $acc = 8): array
    {
        return ['latitude' => $at[0], 'longitude' => $at[1], 'recorded_at' => now()->subMinutes($minutesAgo)->toIso8601String(), 'accuracy_m' => $acc, 'speed_kph' => $speed];
    }

    private function send(Booking $b, array $points)
    {
        return $this->postJson("/api/bookings/{$b->id}/locations", ['points' => $points]);
    }

    // ------------------------------------------------------------ API aplikasi

    public function test_mulai_melacak_membuat_status_aktif_dan_menutup_peringatan_belum_menyalakan(): void
    {
        $b = $this->trip();
        app(TripTrackingService::class)->open($b);
        $this->assertSame('waiting', $b->track->state);
        TripTrack::query()->update(['opened_at' => now()->subMinutes(10)]);
        app(TripTrackingService::class)->monitor();
        $this->assertDatabaseHas('trip_alerts', ['booking_id' => $b->id, 'type' => 'not_started', 'status' => 'open']);

        Sanctum::actingAs($b->user);
        $this->postJson("/api/bookings/{$b->id}/tracking/start")->assertOk()->assertJsonPath('tracking.state', 'active');
        $this->assertDatabaseHas('trip_alerts', ['booking_id' => $b->id, 'type' => 'not_started', 'status' => 'resolved']);
    }

    public function test_lokasi_masuk_menghitung_kecepatan_jarak_dan_status_bergerak(): void
    {
        $b = $this->trip();
        Sanctum::actingAs($b->user);
        $this->postJson("/api/bookings/{$b->id}/tracking/start")->assertOk();

        $res = $this->send($b, [
            $this->pt(2, [-6.2000, 106.8100], 40), $this->pt(1, [-6.2000, 106.8200], 42), $this->pt(0, [-6.2000, 106.8300], 45),
        ])->assertStatus(202)->assertJsonPath('accepted', 3)->assertJsonPath('tracking.state', 'active')->assertJsonPath('tracking.should_stop', false);

        $t = $b->track()->first();
        $this->assertTrue($t->has_departed);
        $this->assertSame('moving', $t->motion);
        $this->assertEqualsWithDelta(45, $t->last_speed_kph, 0.5);
        $this->assertEqualsWithDelta(7700, $t->distance_to_dest_m, 200);
        $this->assertNotNull($res->json('tracking.config.send_interval_seconds'));
    }

    public function test_tiba_di_tujuan_menghentikan_pelacakan_otomatis_dan_memberi_tahu_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $b = $this->trip();
        Sanctum::actingAs($b->user);
        $this->postJson("/api/bookings/{$b->id}/tracking/start")->assertOk();

        $this->send($b, [$this->pt(1, [-6.2000, 106.8990], 10), $this->pt(0, [-6.2001, 106.8995], 5)])
            ->assertStatus(202)->assertJsonPath('tracking.state', 'arrived')->assertJsonPath('tracking.should_stop', true)->assertJsonPath('tracking.ended_reason', 'arrived');

        $this->assertDatabaseHas('trip_tracks', ['booking_id' => $b->id, 'state' => 'arrived', 'ended_reason' => 'arrived']);
        $this->assertTrue(AppNotification::where('user_id', $admin->id)->where('type', 'trip_arrived')->exists());

        // Titik sesudahnya tidak mengubah apa pun dan aplikasi diminta tetap berhenti.
        $this->send($b, [$this->pt(0, [-6.2, 106.9], 0)])->assertJsonPath('tracking.should_stop', true);
    }

    public function test_melewati_tujuan_dengan_cepat_belum_dianggap_tiba(): void
    {
        $b = $this->trip();
        Sanctum::actingAs($b->user);
        $this->postJson("/api/bookings/{$b->id}/tracking/start")->assertOk();
        $this->send($b, [$this->pt(1, [-6.2000, 106.8995], 60), $this->pt(0, [-6.2000, 106.9000], 60)])->assertJsonPath('tracking.state', 'active');
    }

    /** Revisi: mobil yang sekadar berhenti (macet, makan, parkir) TIDAK boleh membunyikan alarm atau membuat peringatan. */
    public function test_berhenti_lama_sebelum_tujuan_tidak_membuat_peringatan_atau_alarm(): void
    {
        $admin = User::factory()->admin()->create();
        $b = $this->trip();
        Sanctum::actingAs($b->user);
        $this->postJson("/api/bookings/{$b->id}/tracking/start")->assertOk();

        $stop = [-6.2000, 106.8200];
        $pts = [];
        for ($m = 29; $m >= 0; $m--) {
            $pts[] = $this->pt($m, $stop, 0);
        }
        $this->send($b, $pts)->assertStatus(202)->assertJsonPath('tracking.state', 'active');

        $this->assertSame(0, TripAlert::where('booking_id', $b->id)->count(), 'Tidak ada peringatan sama sekali');
        $this->assertFalse(AppNotification::where('user_id', $admin->id)->whereIn('type', ['trip_long_stop', 'trip_ignored'])->exists());

        $this->artisan('trips:monitor')->assertSuccessful();
        $this->assertFalse(AppNotification::where('user_id', $b->user_id)->where('type', 'trip_driver_alarm')->exists());
        $this->assertSame([], $this->send($b, [$this->pt(0, $stop, 0)])->json('alarms'));
        $this->assertNotSame('stopped', $b->track()->first()->display_key ?? null);
    }

    public function test_kembali_bergerak_setelah_berhenti_tetap_tanpa_peringatan(): void
    {
        $b = $this->trip();
        Sanctum::actingAs($b->user);
        $this->postJson("/api/bookings/{$b->id}/tracking/start")->assertOk();
        $pts = [];
        for ($m = 12; $m >= 3; $m--) {
            $pts[] = $this->pt($m, [-6.2, 106.82], 0);
        }
        $this->send($b, $pts);
        $this->send($b, [$this->pt(2, [-6.2, 106.8230], 35), $this->pt(1, [-6.2, 106.8260], 38), $this->pt(0, [-6.2, 106.8290], 40)])->assertStatus(202);
        $this->assertSame(0, TripAlert::where('booking_id', $b->id)->count());
        $this->assertSame('moving', $b->track()->first()->motion);
    }

    public function test_lokasi_dimatikan_langsung_membuat_peringatan_kritis_dan_menyala_kembali_menutupnya(): void
    {
        $admin = User::factory()->admin()->create();
        $b = $this->trip();
        Sanctum::actingAs($b->user);
        $this->postJson("/api/bookings/{$b->id}/tracking/start")->assertOk();
        $this->send($b, [$this->pt(0, [-6.2, 106.82], 40)]);

        $this->postJson("/api/bookings/{$b->id}/tracking/events", ['type' => 'location_off'])->assertOk()->assertJsonPath('tracking.state', 'location_off');
        $a = TripAlert::where('booking_id', $b->id)->where('type', 'location_off')->firstOrFail();
        $this->assertSame('critical', $a->severity);
        $this->assertTrue(AppNotification::where('user_id', $admin->id)->where('type', 'trip_location_off')->exists());

        // Ulangi laporan yang sama: tidak membuat peringatan ganda.
        $this->postJson("/api/bookings/{$b->id}/tracking/events", ['type' => 'location_off'])->assertOk();
        $this->assertSame(1, TripAlert::where('type', 'location_off')->count());

        $this->postJson("/api/bookings/{$b->id}/tracking/events", ['type' => 'location_on'])->assertOk()->assertJsonPath('tracking.state', 'active');
        $this->assertSame('resolved', $a->fresh()->status);
    }

    public function test_izin_lokasi_dicabut_diperlakukan_seperti_lokasi_mati(): void
    {
        $b = $this->trip();
        Sanctum::actingAs($b->user);
        $this->postJson("/api/bookings/{$b->id}/tracking/start")->assertOk();
        $this->postJson("/api/bookings/{$b->id}/tracking/events", ['type' => 'permission_denied'])->assertOk()->assertJsonPath('tracking.state', 'location_off');
        $this->assertDatabaseHas('trip_alerts', ['booking_id' => $b->id, 'type' => 'location_off']);
    }

    public function test_sinyal_hilang_terdeteksi_pemantau_lalu_pulih_saat_data_masuk(): void
    {
        $b = $this->trip();
        Sanctum::actingAs($b->user);
        $this->postJson("/api/bookings/{$b->id}/tracking/start")->assertOk();
        $this->send($b, [$this->pt(0, [-6.2, 106.82], 40)]);
        TripTrack::query()->update(['last_seen_at' => now()->subMinutes(6)]);

        $this->artisan('trips:monitor')->assertSuccessful();
        $this->assertDatabaseHas('trip_tracks', ['booking_id' => $b->id, 'state' => 'signal_lost']);
        $this->assertDatabaseHas('trip_alerts', ['booking_id' => $b->id, 'type' => 'signal_lost', 'status' => 'open']);

        $this->send($b, [$this->pt(0, [-6.2, 106.825], 40)])->assertJsonPath('tracking.state', 'active');
        $this->assertDatabaseHas('trip_alerts', ['booking_id' => $b->id, 'type' => 'signal_lost', 'status' => 'resolved']);
    }

    public function test_alarm_lokasi_mati_diulang_dan_peringatan_yang_diabaikan_dieskalasi(): void
    {
        config(['asdrive.tracking.location_off_max_repeats' => 4]);
        $admin = User::factory()->admin()->create();
        $b = $this->trip();
        Sanctum::actingAs($b->user);
        $this->postJson("/api/bookings/{$b->id}/tracking/start")->assertOk();
        $this->send($b, [$this->pt(1, [-6.2, 106.82], 40), $this->pt(0, [-6.2, 106.825], 40)]);
        $this->postJson("/api/bookings/{$b->id}/tracking/events", ['type' => 'location_off'])->assertOk();

        $a = TripAlert::where('booking_id', $b->id)->where('type', 'location_off')->firstOrFail();
        $max = 4;
        for ($i = 0; $i < $max + 3 && $a->refresh()->phone_alarm_due_at !== null; $i++) {
            $a->update(['phone_alarm_due_at' => now()->subSecond()]);
            app(TripTrackingService::class)->processAlarms();
        }
        $a->refresh();
        $this->assertSame($max, $a->phone_alarm_count);
        $this->assertSame('critical', $a->severity);
        $this->assertNull($a->phone_alarm_due_at);
        $this->assertTrue(AppNotification::where('user_id', $admin->id)->where('type', 'trip_ignored')->exists());
    }

    public function test_aplikasi_melapor_tiba_diverifikasi_jaraknya(): void
    {
        $b = $this->trip();
        Sanctum::actingAs($b->user);
        $this->postJson("/api/bookings/{$b->id}/tracking/start")->assertOk();

        // Klaim palsu dari jauh ditolak.
        $this->postJson("/api/bookings/{$b->id}/tracking/events", ['type' => 'arrived', 'latitude' => -6.2, 'longitude' => 106.82])->assertOk()->assertJsonPath('tracking.state', 'active');
        // Klaim dari sekitar tujuan diterima.
        $this->postJson("/api/bookings/{$b->id}/tracking/events", ['type' => 'arrived', 'latitude' => -6.2002, 'longitude' => 106.8995])->assertOk()->assertJsonPath('tracking.state', 'arrived');
    }

    public function test_kepemilikan_dan_status_peminjaman_ditegakkan_di_api(): void
    {
        $b = $this->trip();
        Sanctum::actingAs(User::factory()->create());
        $this->postJson("/api/bookings/{$b->id}/tracking/start")->assertNotFound();
        $this->postJson("/api/bookings/{$b->id}/tracking/events", ['type' => 'location_off'])->assertNotFound();
        $this->getJson("/api/bookings/{$b->id}/tracking")->assertNotFound();

        Sanctum::actingAs($b->user);
        $this->postJson("/api/bookings/{$b->id}/tracking/events", ['type' => 'bukan_jenis'])->assertStatus(422);
        $done = Booking::factory()->for($b->user)->status(BookingStatus::Completed)->create();
        $this->postJson("/api/bookings/{$done->id}/tracking/start")->assertStatus(409);
        $this->getJson("/api/bookings/{$b->id}/tracking")->assertOk()->assertJsonStructure(['tracking' => ['state', 'live', 'should_stop'], 'alarms']);
    }

    public function test_pengembalian_kendaraan_mengakhiri_pelacakan(): void
    {
        $b = $this->trip();
        app(TripTrackingService::class)->start($b);
        Booking::whereKey($b->id)->update(['status' => BookingStatus::Completed->value]);
        $b = $b->fresh();
        app(TripTrackingService::class)->monitor();
        $this->assertDatabaseHas('trip_tracks', ['booking_id' => $b->id, 'state' => 'ended', 'ended_reason' => 'returned']);
    }

    // ------------------------------------------------------------ admin

    public function test_admin_melihat_papan_track_dan_menangani_peringatan(): void
    {
        $admin = User::factory()->admin()->create();
        $b = $this->trip();
        Sanctum::actingAs($b->user);
        $this->postJson("/api/bookings/{$b->id}/tracking/start")->assertOk();
        $this->send($b, [$this->pt(0, [-6.2, 106.82], 41)]);
        $this->postJson("/api/bookings/{$b->id}/tracking/events", ['type' => 'location_off'])->assertOk();

        $this->actingAs($admin, 'web');
        $d = $this->getJson('/admin/lacak-kendaraan/data')->assertOk()->json();
        $this->assertSame(1, $d['counts']['live']);
        $this->assertSame(1, $d['counts']['critical']);
        $row = $d['tracks'][0];
        $this->assertSame('Lokasi dimatikan', $row['state']['label']);
        $this->assertSame('tel:081234567890', $row['driver']['tel']);
        $this->assertSame('tel:081234567890', $d['alerts'][0]['tel']);

        $alert = TripAlert::firstOrFail();
        $this->postJson("/admin/lacak-kendaraan/peringatan/{$alert->id}", ['action' => 'resolve'])->assertStatus(422);
        $this->postJson("/admin/lacak-kendaraan/peringatan/{$alert->id}", ['action' => 'acknowledge'])->assertOk()->assertJsonPath('ok', true);
        $this->assertSame('acknowledged', $alert->fresh()->status);
        $this->postJson("/admin/lacak-kendaraan/peringatan/{$alert->id}", ['action' => 'resolve', 'note' => 'Sudah dihubungi'])->assertOk()->assertJsonPath('ok', true);
        $this->assertSame('resolved', $alert->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'trip_alert.resolved']);
    }

    public function test_admin_memperingatkan_peminjam_dan_mengakhiri_pelacakan(): void
    {
        $admin = User::factory()->admin()->create();
        $b = $this->trip();
        app(TripTrackingService::class)->start($b);

        $this->actingAs($admin);
        $this->postJson("/admin/lacak-kendaraan/{$b->id}/peringatkan", ['message' => 'Mohon telepon kantor'])->assertOk()->assertJsonPath('ok', true);
        $this->assertDatabaseHas('trip_alerts', ['booking_id' => $b->id, 'type' => 'admin_ping', 'status' => 'open']);

        // Aplikasi peminjam menerima alarm dan menjawabnya.
        TripAlert::query()->update(['phone_alarm_due_at' => now()->subSecond()]);
        app(TripTrackingService::class)->processAlarms();
        Sanctum::actingAs($b->user);
        $alarms = $this->getJson("/api/bookings/{$b->id}/tracking")->json('alarms');
        $this->assertSame('admin_ping', $alarms[0]['type']);
        $this->postJson("/api/bookings/{$b->id}/tracking/events", ['type' => 'alarm_ack', 'alert_id' => $alarms[0]['id']])->assertOk();
        $this->assertDatabaseHas('trip_alerts', ['type' => 'admin_ping', 'status' => 'resolved']);

        $this->actingAs($admin, 'web');
        $this->postJson("/admin/lacak-kendaraan/{$b->id}/akhiri", [])->assertStatus(422);
        $this->postJson("/admin/lacak-kendaraan/{$b->id}/akhiri", ['note' => 'Aplikasi bermasalah'])->assertOk()->assertJsonPath('ok', true);
        $this->assertDatabaseHas('trip_tracks', ['booking_id' => $b->id, 'state' => 'ended', 'ended_reason' => 'manual']);
        $this->post("/admin/lacak-kendaraan/{$b->id}/akhiri", ['note' => 'lagi'])->assertSessionHas('error');
    }

    public function test_halaman_track_riwayat_dan_jejak_dapat_dibuka(): void
    {
        $admin = User::factory()->admin()->create();
        $b = $this->trip();
        app(TripTrackingService::class)->start($b);
        Sanctum::actingAs($b->user);
        $this->send($b, [$this->pt(1, [-6.2000, 106.8990], 10), $this->pt(0, [-6.2001, 106.8995], 5)]);

        $this->actingAs($admin, 'web');
        $this->get('/admin/lacak-kendaraan')->assertOk()->assertSee('Lacak Kendaraan')->assertSee('trkMap', false);
        $this->get("/admin/lacak-kendaraan?booking={$b->id}")->assertOk();
        $this->get(route('admin.bookings.show', $b))->assertOk()->assertSee('Pelacakan Perjalanan')->assertSee('Lihat di Lacak Kendaraan');
        $this->get('/admin/lacak-kendaraan/riwayat')->assertOk()->assertSee('Tiba di tujuan')->assertSee($b->plate_snapshot);
        $this->assertSame(1, $this->get('/admin/lacak-kendaraan/riwayat?hasil=arrived')->assertOk()->viewData('tracks')->total());
        $this->assertSame(0, $this->get('/admin/lacak-kendaraan/riwayat?hasil=ended')->assertOk()->viewData('tracks')->total());
        $trail = $this->getJson("/admin/lacak-kendaraan/{$b->id}/jejak")->assertOk()->json();
        $this->assertCount(2, $trail['points']);
        $this->assertEqualsWithDelta(self::DEST[1], $trail['dest']['lng'], 0.0001);
    }

    public function test_karyawan_tidak_boleh_membuka_track_admin(): void
    {
        $emp = User::factory()->create();
        $this->actingAs($emp, 'web');
        foreach (['/admin/lacak-kendaraan', '/admin/lacak-kendaraan/data', '/admin/lacak-kendaraan/riwayat'] as $u) {
            $this->assertContains($this->get($u)->status(), [302, 403], $u);
        }
        Sanctum::actingAs($emp);
        $this->getJson('/api/admin/tracking')->assertForbidden();
    }

    public function test_menu_samping_hanya_track_kendaraan_tanpa_sisa_pelacak_gps(): void
    {
        $admin = User::factory()->admin()->create();
        $html = $this->actingAs($admin)->get('/admin')->assertOk()->getContent();
        $this->assertStringContainsString('Lacak Kendaraan', $html);
        foreach (['Perangkat GPS', 'Koneksi GPS', 'Peta GPS'] as $gone) {
            $this->assertStringNotContainsString($gone, $html);
        }
        foreach (['/admin/gps', '/admin/gps/perangkat', '/admin/gps/koneksi', '/admin/gps/peta'] as $u) {
            $this->actingAs($admin)->get($u)->assertNotFound();
        }
        $this->actingAs($admin)->get('/admin/kendaraan/buat')->assertOk()->assertDontSee('Perangkat GPS')->assertDontSee('gps_device');
        $this->actingAs($admin)->get('/admin/pengaturan')->assertOk()->assertSee('Pelacakan Perjalanan')->assertDontSee('Pelacak GPS');
    }

    public function test_titik_lokasi_buruk_ditolak_dan_duplikat_diabaikan(): void
    {
        $b = $this->trip();
        Sanctum::actingAs($b->user);
        $p = $this->pt(0, [-6.2, 106.82], 30);
        $this->send($b, [$p, ['latitude' => 0, 'longitude' => 0, 'recorded_at' => now()->toIso8601String()]])->assertJsonPath('accepted', 1)->assertJsonPath('rejected', 1);
        $this->send($b, [$p])->assertJsonPath('accepted', 0)->assertJsonPath('duplicates', 1);
        $this->assertSame(1, TripLocation::count());
    }

    public function test_nomor_telepon_karyawan_wajib_agar_admin_bisa_menelepon(): void
    {
        $admin = User::factory()->admin()->create();
        $base = ['name' => 'Budi', 'email' => 'budi@contoh.co.id', 'role' => 'technician', 'is_active' => 1, 'password' => 'Rahasia#12345', 'password_confirmation' => 'Rahasia#12345'];

        $this->actingAs($admin)->post('/admin/pengguna', $base)->assertSessionHasErrors('phone');
        $this->actingAs($admin)->post('/admin/pengguna', $base + ['phone' => 'abc'])->assertSessionHasErrors('phone');
        $this->actingAs($admin)->post('/admin/pengguna', $base + ['phone' => '0812-3456-7890'])->assertSessionDoesntHaveErrors();
        $this->assertDatabaseHas('users', ['email' => 'budi@contoh.co.id', 'phone' => '0812-3456-7890']);
    }
}
