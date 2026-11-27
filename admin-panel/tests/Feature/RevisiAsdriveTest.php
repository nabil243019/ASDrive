<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\AppNotification;
use App\Models\Booking;
use App\Models\FrequentDestination;
use App\Models\TripAlert;
use App\Models\TripLocation;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehiclePhoto;
use App\Services\BookingService;
use App\Services\Tracking\TripTrackingService;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Revisi ASDrive (21 Nov 2026): tujuan sering, ganti tujuan, retensi 7 hari, no-show, QR admin, tampilan admin. */
class RevisiAsdriveTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake(['*' => Http::response(['code' => 'Ok', 'routes' => [['distance' => 8200.0, 'duration' => 900, 'geometry' => '_p~iF~ps|U_ulLnnqC_mqNvxq`@']]])]);
    }

    private function inUse(?User $user = null, array $attrs = []): Booking
    {
        $user ??= User::factory()->create();
        $b = Booking::factory()->for($user)->status(BookingStatus::InUse)->on(today()->toDateString())->create($attrs + [
            'start_lat' => -6.2000, 'start_lng' => 106.8000, 'dest_lat' => -6.2000, 'dest_lng' => 106.9000, 'destination' => 'Gedung Klien',
        ]);
        $b->checkout()->create(['picked_up_at' => now(), 'performed_by' => $user->id]);
        app(TripTrackingService::class)->open($b);

        return $b->fresh();
    }

    private function payload(Vehicle $v, string $name, float $lat, float $lng, ?string $date = null): array
    {
        return ['vehicle_id' => $v->id, 'pickup_date' => $date ?? today()->addDay()->toDateString(), 'destination' => $name, 'purpose' => 'Uji', 'dest_lat' => $lat, 'dest_lng' => $lng];
    }

    /* ---------------------------------------------------------------- tujuan yang sering dipakai */

    public function test_tujuan_dicatat_per_pengguna_dan_diurutkan_dari_yang_paling_sering(): void
    {
        $me = User::factory()->create();
        $other = User::factory()->create();
        Sanctum::actingAs($me);

        // Tiga kali ke "Gudang Cikarang", sekali ke "Kantor Klien" (nama berbeda untuk titik yang sama dipakai nama terbaru).
        foreach ([1, 2, 3] as $i) {
            $v = Vehicle::factory()->create();
            $this->postJson('/api/bookings', $this->payload($v, $i === 3 ? 'Gudang Cikarang' : 'Gudang', -6.3000, 107.1500))->assertCreated();
        }
        $this->postJson('/api/bookings', $this->payload(Vehicle::factory()->create(), 'Kantor Klien', -6.9000, 107.6000))->assertCreated();

        $rows = $this->getJson('/api/destinations/frequent')->assertOk()->json('data');
        $this->assertCount(2, $rows, 'Titik yang sama (±100 m) tidak tercatat dobel');
        $this->assertSame('Gudang Cikarang', $rows[0]['name']);
        $this->assertSame(3, $rows[0]['use_count']);
        $this->assertSame('Kantor Klien', $rows[1]['name']);

        // Daftar milik pengguna lain tidak bocor.
        Sanctum::actingAs($other);
        $this->assertSame([], $this->getJson('/api/destinations/frequent')->json('data'));
    }

    public function test_pengajuan_yang_gagal_tidak_mencatat_tujuan_dan_tujuan_dapat_dihapus_hanya_oleh_pemilik(): void
    {
        $me = User::factory()->create();
        $held = Vehicle::factory()->create();
        Booking::factory()->for($held)->status(BookingStatus::Approved)->create();
        Sanctum::actingAs($me);

        $this->postJson('/api/bookings', $this->payload($held, 'Tempat Gagal', -6.5, 107.0))->assertStatus(409);
        $this->assertSame(0, FrequentDestination::count());

        $this->postJson('/api/bookings', $this->payload(Vehicle::factory()->create(), 'Tempat Baik', -6.5, 107.0))->assertCreated();
        $id = FrequentDestination::firstOrFail()->id;

        Sanctum::actingAs(User::factory()->create());
        $this->deleteJson("/api/destinations/frequent/{$id}")->assertNotFound();
        $this->assertSame(1, FrequentDestination::count());

        Sanctum::actingAs($me);
        $this->deleteJson("/api/destinations/frequent/{$id}")->assertOk();
        $this->assertSame(0, FrequentDestination::count());
    }

    /* ---------------------------------------------------------------- ganti tujuan */

    public function test_ganti_tujuan_memakai_titik_awal_gps_dan_alasan_opsional(): void
    {
        $admin = User::factory()->admin()->create();
        $b = $this->inUse();
        Sanctum::actingAs($b->user);

        $res = $this->postJson("/api/bookings/{$b->id}/destination", [
            'destination' => 'Pabrik Baru', 'dest_lat' => -6.2500, 'dest_lng' => 106.9500,
            'start_lat' => -6.2010, 'start_lng' => 106.8400, 'reason' => 'Klien pindah lokasi',
        ])->assertOk();

        $res->assertJsonPath('booking.destination', 'Pabrik Baru');
        $c = $b->fresh()->destinationChanges()->firstOrFail();
        $this->assertSame('Gedung Klien', $c->previous_destination);
        $this->assertSame('Pabrik Baru', $c->new_destination);
        $this->assertEqualsWithDelta(-6.2010, (float) $c->from_lat, 0.0001);
        $this->assertSame('Klien pindah lokasi', $c->reason);
        $this->assertEquals(8.2, (float) $c->route_distance_km);
        $this->assertEqualsWithDelta(-6.25, (float) $b->fresh()->dest_lat, 0.0001);
        $this->assertCount(1, $res->json('booking.destination_changes'));

        $this->assertTrue(AppNotification::where('user_id', $admin->id)->where('type', 'trip_destination_changed')->exists());
        $this->assertDatabaseHas('audit_logs', ['action' => 'booking.destination_changed']);
        $this->assertSame(1, FrequentDestination::where('user_id', $b->user_id)->count(), 'Tujuan baru ikut masuk daftar sering');
    }

    public function test_ganti_tujuan_tanpa_alasan_dan_titik_awal_diambil_dari_lokasi_terakhir_server(): void
    {
        $b = $this->inUse();
        Sanctum::actingAs($b->user);
        TripLocation::create(['booking_id' => $b->id, 'user_id' => $b->user_id, 'latitude' => -6.2100, 'longitude' => 106.8600, 'recorded_at' => now(), 'received_at' => now()]);
        $b->track()->update(['last_lat' => -6.2100, 'last_lng' => 106.8600]);

        $this->postJson("/api/bookings/{$b->id}/destination", ['destination' => 'Lokasi C', 'dest_lat' => -6.2, 'dest_lng' => 106.95])->assertOk();

        $c = $b->fresh()->destinationChanges()->firstOrFail();
        $this->assertNull($c->reason);
        $this->assertEqualsWithDelta(-6.21, (float) $c->from_lat, 0.0001);
    }

    public function test_ganti_tujuan_ditolak_tanpa_posisi_gps_bukan_pemilik_atau_bukan_sedang_dipakai(): void
    {
        $b = $this->inUse();
        $body = ['destination' => 'X', 'dest_lat' => -6.2, 'dest_lng' => 106.95];

        Sanctum::actingAs($b->user);
        $this->postJson("/api/bookings/{$b->id}/destination", $body)->assertStatus(422)->assertJsonPath('code', 'location_unavailable');
        $this->postJson("/api/bookings/{$b->id}/destination", ['destination' => 'X'])->assertStatus(422)->assertJsonValidationErrors('dest_lat');
        $this->postJson("/api/bookings/{$b->id}/destination", $body + ['start_lat' => -6.2, 'start_lng' => 106.8, 'reason' => str_repeat('a', 256)])
            ->assertStatus(422)->assertJsonValidationErrors('reason');

        Sanctum::actingAs(User::factory()->create());
        $this->postJson("/api/bookings/{$b->id}/destination", $body + ['start_lat' => -6.2, 'start_lng' => 106.8])->assertForbidden();

        $approved = Booking::factory()->for($b->user)->status(BookingStatus::Approved)->create();
        Sanctum::actingAs($b->user);
        $this->postJson("/api/bookings/{$approved->id}/destination", $body + ['start_lat' => -6.2, 'start_lng' => 106.8])->assertStatus(422);
        $this->assertSame(0, \App\Models\BookingDestinationChange::count());
    }

    public function test_setelah_tiba_ganti_tujuan_membuka_kembali_pelacakan_ke_tujuan_baru(): void
    {
        $b = $this->inUse();
        Sanctum::actingAs($b->user);
        $this->postJson("/api/bookings/{$b->id}/tracking/start")->assertOk();
        $this->postJson("/api/bookings/{$b->id}/locations", ['points' => [
            ['latitude' => -6.2000, 'longitude' => 106.8990, 'recorded_at' => now()->subMinute()->toIso8601String(), 'accuracy_m' => 8, 'speed_kph' => 10],
            ['latitude' => -6.2001, 'longitude' => 106.8995, 'recorded_at' => now()->toIso8601String(), 'accuracy_m' => 8, 'speed_kph' => 5],
        ]])->assertStatus(202)->assertJsonPath('tracking.state', 'arrived');

        $this->postJson("/api/bookings/{$b->id}/destination", ['destination' => 'Tujuan Lanjutan', 'dest_lat' => -6.3, 'dest_lng' => 107.0, 'start_lat' => -6.2001, 'start_lng' => 106.8995])->assertOk();

        $this->assertSame('active', $b->fresh()->track->state, 'Pelacakan aktif lagi menuju tujuan baru');
        $this->getJson("/api/bookings/{$b->id}/tracking")->assertOk()->assertJsonPath('tracking.should_stop', false);
    }

    /* ---------------------------------------------------------------- pelacakan: hanya lokasi mati + tiba */

    public function test_peringatan_berhenti_lama_dihapus_dan_migrasi_menutup_yang_lama(): void
    {
        $this->assertArrayNotHasKey('trip_long_stop', config('notifications.events'));
        $this->assertArrayNotHasKey('idle_minutes', config('asdrive.tracking'));
        $this->assertNull(Settings::definitions()['tracking.idle_minutes'] ?? null);
    }

    /* ---------------------------------------------------------------- batal otomatis bila tidak diambil */

    public function test_pesanan_yang_tidak_diambil_dibatalkan_otomatis_setelah_tanggal_ambil_lewat(): void
    {
        $v = Vehicle::factory()->create();
        $kemarin = Booking::factory()->for($v)->status(BookingStatus::Approved)->on(today()->subDay()->toDateString())->create();
        $kemarinPending = Booking::factory()->status(BookingStatus::Pending)->on(today()->subDays(3)->toDateString())->create();
        $hariIni = Booking::factory()->status(BookingStatus::Approved)->on(today()->toDateString())->create();
        $dipakai = $this->inUse(null, ['pickup_date' => today()->subDays(5)->toDateString()]);

        $this->artisan('bookings:maintain')->assertSuccessful();

        $this->assertSame('cancelled', $kemarin->fresh()->status->value);
        $this->assertNotNull($kemarin->fresh()->finished_at);
        $this->assertSame('cancelled', $kemarinPending->fresh()->status->value);
        $this->assertSame('approved', $hariIni->fresh()->status->value);
        $this->assertSame('in_use', $dipakai->fresh()->status->value, 'Kendaraan yang sudah diambil tidak dibatalkan walau tanggal ambil lewat');
        $this->assertDatabaseHas('audit_logs', ['action' => 'booking.expired']);
        $this->assertTrue(AppNotification::where('user_id', $kemarin->user_id)->where('type', 'booking_cancelled')->exists());

        // Kendaraannya bebas lagi.
        Sanctum::actingAs(User::factory()->create());
        $this->postJson('/api/bookings', $this->payload($v, 'Tempat', -6.5, 107.0))->assertCreated();
    }

    /* ---------------------------------------------------------------- retensi 7 hari */

    private function finishedWithDetail(int $daysAgo, BookingStatus $status = BookingStatus::Completed): Booking
    {
        Storage::fake('private');
        $b = Booking::factory()->status($status)->create(['finished_at' => now()->subDays($daysAgo), 'route_polyline' => 'abc']);
        $path = "bookings/{$b->id}/checkout/foto.jpg";
        Storage::disk(config('asdrive.uploads.disk'))->put($path, 'x');
        VehiclePhoto::create(['booking_id' => $b->id, 'vehicle_id' => $b->vehicle_id, 'type' => 'odometer_start', 'path' => $path, 'original_name' => 'f.jpg', 'mime' => 'image/jpeg', 'size_bytes' => 1, 'uploaded_by' => $b->user_id]);
        TripLocation::create(['booking_id' => $b->id, 'user_id' => $b->user_id, 'latitude' => -6.2, 'longitude' => 106.8, 'recorded_at' => now()->subDays($daysAgo), 'received_at' => now()->subDays($daysAgo)]);
        TripAlert::create(['type' => 'location_off', 'status' => 'resolved', 'severity' => 'critical', 'booking_id' => $b->id, 'vehicle_id' => $b->vehicle_id, 'user_id' => $b->user_id, 'started_at' => now()->subDays($daysAgo), 'last_seen_at' => now()->subDays($daysAgo), 'incident_key' => 'k'.$b->id]);

        return $b;
    }

    public function test_detail_dihapus_setelah_7_hari_tetapi_ringkasan_tetap(): void
    {
        $lama = $this->finishedWithDetail(8);
        $baru = $this->finishedWithDetail(3);
        $batalLama = $this->finishedWithDetail(10, BookingStatus::Cancelled);
        $dipakai = $this->inUse();
        $lama->checkin()->create(['returned_at' => now()->subDays(8), 'performed_by' => $lama->user_id, 'qr_verified_at' => now()->subDays(8), 'odometer_end' => 120.5]);

        $this->artisan('asdrive:bersihkan-riwayat --dry-run')->assertSuccessful();
        $this->assertSame(1, VehiclePhoto::where('booking_id', $lama->id)->count(), 'Uji kering tidak menghapus apa pun');

        $this->artisan('asdrive:bersihkan-riwayat')->assertSuccessful();

        foreach ([$lama, $batalLama] as $b) {
            $this->assertSame(0, VehiclePhoto::where('booking_id', $b->id)->count());
            $this->assertSame(0, TripLocation::where('booking_id', $b->id)->count());
            $this->assertSame(0, TripAlert::where('booking_id', $b->id)->count());
            Storage::disk(config('asdrive.uploads.disk'))->assertMissing("bookings/{$b->id}/checkout/foto.jpg");
            $this->assertNotNull($b->fresh()->detail_purged_at);
            $this->assertNull($b->fresh()->route_polyline);
        }
        // Ringkasan tetap.
        $this->assertNotNull(Booking::find($lama->id));
        $this->assertSame(120.5, (float) $lama->fresh()->checkin->odometer_end);
        $this->assertNotNull($lama->fresh()->checkin->qr_verified_at);

        // Masih dalam 7 hari / masih berjalan: utuh.
        $this->assertSame(1, VehiclePhoto::where('booking_id', $baru->id)->count());
        $this->assertSame(1, TripLocation::where('booking_id', $baru->id)->count());
        $this->assertNull($baru->fresh()->detail_purged_at);
        $this->assertNull($dipakai->fresh()->detail_purged_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'retention.purged']);

        // Aman dijalankan ulang.
        $this->artisan('asdrive:bersihkan-riwayat')->assertSuccessful();
    }

    public function test_batas_retensi_dapat_diatur_dan_nol_berarti_tidak_pernah_dihapus(): void
    {
        $b = $this->finishedWithDetail(30);
        Settings::set('retention.detail_days', 0);
        $this->artisan('asdrive:bersihkan-riwayat')->assertSuccessful();
        $this->assertSame(1, VehiclePhoto::where('booking_id', $b->id)->count());

        Settings::set('retention.detail_days', 60);
        $this->artisan('asdrive:bersihkan-riwayat')->assertSuccessful();
        $this->assertSame(1, VehiclePhoto::where('booking_id', $b->id)->count(), '30 hari masih di bawah batas 60 hari');

        Settings::set('retention.detail_days', 7);
        $this->artisan('asdrive:bersihkan-riwayat')->assertSuccessful();
        $this->assertSame(0, VehiclePhoto::where('booking_id', $b->id)->count());
    }

    public function test_riwayat_aplikasi_dibatasi_masa_simpan_tetapi_admin_dan_laporan_tetap_lengkap(): void
    {
        $me = User::factory()->create();
        $lama = Booking::factory()->for($me)->status(BookingStatus::Completed)->create(['finished_at' => now()->subDays(20), 'detail_purged_at' => now()->subDays(12)]);
        $baru = Booking::factory()->for($me)->status(BookingStatus::Completed)->create(['finished_at' => now()->subDays(2)]);
        $aktif = Booking::factory()->for($me)->status(BookingStatus::Approved)->create();

        Sanctum::actingAs($me);
        $ids = collect($this->getJson('/api/bookings?scope=history')->assertOk()->json('data'))->pluck('id')->all();
        $this->assertContains($baru->id, $ids);
        $this->assertNotContains($lama->id, $ids, 'Riwayat lebih dari 7 hari tidak tampil di aplikasi');
        $aktifIds = collect($this->getJson('/api/bookings?scope=active')->json('data'))->pluck('id')->all();
        $this->assertContains($aktif->id, $aktifIds);

        $admin = User::factory()->admin()->create();
        $rows = iterator_to_array(app(\App\Services\ReportService::class)->export(['type' => 'riwayat']), false);
        $this->assertCount(3, $rows, 'Laporan admin tetap memuat ringkasan lama');
        $this->actingAs($admin)->get(route('admin.bookings.show', $lama))->assertOk()->assertSee('Detail lama sudah dihapus');
    }

    /* ---------------------------------------------------------------- panel admin */

    public function test_halaman_qr_pengembalian_memuat_qr_dan_dapat_dibuat_ulang(): void
    {
        $admin = User::factory()->admin()->create();
        $token = Settings::returnQrToken();

        $this->actingAs($admin)->get('/admin/qr-pengembalian')->assertOk()
            ->assertSee('ASDRIVE-KEMBALI:'.$token, false)->assertSee('QR Pengembalian')->assertSee('vendor/qrcode.js', false);
        $this->assertFileExists(public_path('vendor/qrcode.js'));

        $this->actingAs($admin)->post('/admin/qr-pengembalian/buat-ulang')->assertRedirect('/admin/qr-pengembalian');
        $this->assertNotSame($token, Settings::returnQrToken());
        $this->assertDatabaseHas('audit_logs', ['action' => 'settings.qr_regenerated']);

        $this->actingAs(User::factory()->technician()->create())->get('/admin/qr-pengembalian')->assertForbidden();
        $this->actingAs(User::factory()->technician()->create())->post('/admin/qr-pengembalian/buat-ulang')->assertForbidden();
    }

    public function test_halaman_lacak_kendaraan_tanpa_kartu_berhenti_dan_peringatan_terbuka(): void
    {
        $admin = User::factory()->admin()->create();
        $html = $this->actingAs($admin)->get('/admin/lacak-kendaraan')->assertOk()->getContent();

        $this->assertStringNotContainsString('Sedang berhenti', $html);
        $this->assertStringNotContainsString('Peringatan terbuka', $html);
        $this->assertStringContainsString('ASDRIVE_TRACK', $html);
        $data = $this->getJson('/admin/lacak-kendaraan/data')->assertOk()->json();
        $this->assertArrayNotHasKey('stopped', $data['summary'] ?? []);
    }

    public function test_dasbor_tanpa_kartu_terlambat_dan_formulir_peminjaman_admin_hanya_tanggal(): void
    {
        $admin = User::factory()->admin()->create();
        $free = Vehicle::factory()->create(['brand' => 'Toyota', 'model' => 'Avanza', 'license_plate' => 'B 1111 AAA']);
        $busy = Vehicle::factory()->create(['brand' => 'Toyota', 'model' => 'Calya', 'license_plate' => 'B 2222 BBB']);
        $budi = User::factory()->create(['name' => 'Budi Peminjam']);
        $b = Booking::factory()->for($busy)->for($budi)->status(BookingStatus::InUse)->on(today()->subDay()->toDateString())->create();
        $b->checkout()->create(['picked_up_at' => now()->subDay(), 'performed_by' => $budi->id]);

        $dash = $this->actingAs($admin)->get('/admin')->assertOk()->getContent();
        $this->assertStringNotContainsString('Terlambat', $dash);

        $form = $this->actingAs($admin)->get('/admin/peminjaman/buat')->assertOk()->getContent();
        $this->assertStringContainsString('Tanggal Ambil', $form);
        $this->assertStringNotContainsString('Tanggal Kembali', $form);
        $this->assertStringNotContainsString('name="return_at"', $form);
        $this->assertStringContainsString('B 1111 AAA', $form);
        $this->assertStringContainsString('B 2222 BBB', $form);
        $this->assertStringContainsString('Budi Peminjam', $form, 'Kendaraan yang dipakai menampilkan siapa peminjamnya');
    }

    public function test_detail_peminjaman_admin_menampilkan_bukti_qr_dan_riwayat_ganti_tujuan(): void
    {
        Storage::fake('private');
        Settings::set('office.lat', '-6.5873');
        Settings::set('office.lng', '106.7985');
        $admin = User::factory()->admin()->create();
        $b = $this->inUse();
        Sanctum::actingAs($b->user);

        $this->postJson("/api/bookings/{$b->id}/destination", ['destination' => 'Pabrik Baru', 'dest_lat' => -6.25, 'dest_lng' => 106.95, 'start_lat' => -6.2, 'start_lng' => 106.8, 'reason' => 'Klien pindah'])->assertOk();
        $this->post("/api/bookings/{$b->id}/checkin", [
            'odometer_photo' => \Illuminate\Http\UploadedFile::fake()->image('o.jpg'), 'qr_token' => 'ASDRIVE-KEMBALI:'.Settings::returnQrToken(), 'lat' => -6.2000, 'lng' => 106.8000,
        ], ['Accept' => 'application/json'])->assertStatus(201);

        $this->app['auth']->forgetGuards();
        $this->actingAs($admin)->get(route('admin.bookings.show', $b))->assertOk()
            ->assertSee('Verifikasi QR Kantor')->assertSee('QR pos satpam terpindai')
            ->assertSee('Pabrik Baru')->assertSee('Klien pindah');
        $this->get(route('admin.bookings.index'))->assertOk()->assertSee('Tanggal Ambil');
    }

    /* ---------------------------------------------------------------- laporan dan penamaan */

    public function test_laporan_memuat_kolom_verifikasi_qr_dan_jumlah_ganti_tujuan_serta_tanpa_kolom_terlambat(): void
    {
        $svc = app(\App\Services\ReportService::class);
        $b = Booking::factory()->status(BookingStatus::Completed)->create(['finished_at' => now()]);
        $b->checkout()->create(['picked_up_at' => now()->subHour(), 'performed_by' => $b->user_id]);
        $b->checkin()->create(['returned_at' => now(), 'performed_by' => $b->user_id, 'qr_verified_at' => now(), 'qr_location_ok' => true, 'qr_distance_m' => 40]);

        foreach (['riwayat', 'penggunaan', 'pengembalian', 'pembatalan'] as $type) {
            $this->assertNotEmpty($svc->headings($type), $type);
        }
        $head = $svc->headings('riwayat');
        $this->assertContains('Verifikasi QR Kantor', $head);
        $this->assertContains('Jumlah Ganti Tujuan', $head);
        $this->assertContains('Tanggal Ambil', $head);
        $this->assertNotContains('Tanggal Kembali', $head);
        $this->assertSame('riwayat', $svc->normalizeType('keterlambatan'), 'Jenis laporan lama dialihkan ke bawaan');

        $row = iterator_to_array($svc->export(['type' => 'riwayat']), false)[0];
        $this->assertCount(count($head), $row);
        $this->assertCount(1, iterator_to_array($svc->export(['type' => 'pengembalian']), false));
        $this->assertCount(0, iterator_to_array($svc->export(['type' => 'pembatalan']), false));
    }

    public function test_perintah_artisan_baru_dan_alias_lama_tersedia(): void
    {
        $names = array_keys(Artisan::all());
        foreach (['asdrive:buat-admin', 'asdrive:impor-pengguna', 'asdrive:purge', 'asdrive:bersihkan-riwayat', 'bookings:maintain', 'trips:monitor'] as $c) {
            $this->assertContains($c, $names);
        }
        foreach (['adidrive:buat-admin', 'adidrive:impor-pengguna', 'adidrive:purge'] as $alias) {
            $this->assertContains($alias, $names, "Alias lama {$alias} tetap berjalan");
        }
        $this->assertSame('ASDrive', config('asdrive.name'));
        $this->assertNull(config('adidrive'));
        $this->assertFileExists(public_path('css/asdrive.css'));
        $this->assertFileExists(public_path('js/asdrive.js'));
        $this->assertFileDoesNotExist(public_path('css/adrive.css'));
    }

    public function test_jadwal_terjadwal_hanya_memuat_tugas_yang_masih_dipakai(): void
    {
        $out = \Illuminate\Support\Facades\Artisan::call('schedule:list');
        $text = \Illuminate\Support\Facades\Artisan::output();
        $this->assertSame(0, $out);
        $this->assertStringContainsString('bookings:maintain', $text);
        $this->assertStringContainsString('asdrive:bersihkan-riwayat', $text);
        $this->assertStringContainsString('trips:monitor', $text);
        $this->assertStringNotContainsString('mark-late', $text);
        $this->assertStringNotContainsString('reminder', strtolower($text));
    }

    public function test_token_qr_pengembalian_tetap_sama_setelah_cache_dibersihkan(): void
    {
        $token = Settings::returnQrToken();
        $this->assertSame(32, strlen($token));

        \Illuminate\Support\Facades\Cache::flush();
        $this->assertSame($token, Settings::returnQrToken());

        Artisan::call('cache:clear');
        $this->assertSame($token, Settings::returnQrToken());
        $this->assertSame($token, \App\Models\SystemSetting::where('key', 'return.qr_token')->value('value'));
    }

    public function test_token_qr_tidak_dibaca_dari_cache_basi(): void
    {
        // Cache pengaturan basi memuat token lama, sementara basis data belum punya token (mis. sesudah direset/dipulihkan).
        $basi = str_repeat('a', 32);
        \Illuminate\Support\Facades\Cache::put('asdrive.settings', ['return.qr_token' => $basi], 60);

        $token = Settings::returnQrToken();

        $this->assertNotSame($basi, $token);
        $this->assertSame($token, \App\Models\SystemSetting::where('key', 'return.qr_token')->value('value'));
        $this->assertSame($token, Settings::returnQrToken(), 'token harus stabil pada pemanggilan berikutnya');
    }
}
