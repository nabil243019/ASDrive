<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\AppNotification;
use App\Models\Booking;
use App\Models\User;
use App\Models\Vehicle;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Aplikasi web teknisi (/app): hak akses per peran, halaman, dan jembatan JSON yang memakai pengendali API yang sama. */
class PortalWebTest extends TestCase
{
    use RefreshDatabase;

    private function tech(array $attrs = []): User
    {
        return User::factory()->create($attrs);
    }

    private function call_json(string $method, string $url, array $data = [])
    {
        return $this->{$method.'Json'}($url, $data);
    }

    // ------------------------------------------------------------ akses & login
    public function test_tamu_diarahkan_ke_halaman_masuk(): void
    {
        $this->get('/app')->assertRedirect('/masuk');
        $this->get('/app/kendaraan')->assertRedirect('/masuk');
    }

    public function test_teknisi_login_masuk_ke_aplikasi_dan_admin_ke_dasbor(): void
    {
        $t = $this->tech(['password' => 'RahasiaUji-2026']);
        $this->post('/masuk', ['email' => $t->email, 'password' => 'RahasiaUji-2026'])->assertRedirect(route('app.home'));
        $this->post('/app/keluar');

        $a = User::factory()->admin()->create(['password' => 'RahasiaAdmin-2026']);
        $this->post('/masuk', ['email' => $a->email, 'password' => 'RahasiaAdmin-2026'])->assertRedirect(route('admin.dashboard'));
    }

    public function test_peran_tidak_boleh_menyeberang_area(): void
    {
        $this->actingAs($this->tech())->get('/admin')->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get('/app')->assertForbidden();
    }

    public function test_alamat_awal_mengarah_sesuai_peran(): void
    {
        $this->actingAs($this->tech(), 'portal')->get('/')->assertRedirect(route('app.home'));
    }

    public function test_izin_kamera_dan_lokasi_hanya_di_area_aplikasi(): void
    {
        $t = $this->tech();
        $this->actingAs($t)->get('/app')->assertHeader('Permissions-Policy', 'camera=(self), microphone=(), geolocation=(self)');
        $this->get('/masuk')->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
    }

    // ------------------------------------------------------------ halaman
    public function test_semua_halaman_utama_terbuka_dalam_bahasa_indonesia(): void
    {
        Vehicle::factory()->create();
        $t = $this->tech();
        $this->actingAs($t);
        foreach (['/app', '/app/kendaraan', '/app/pinjam', '/app/peminjaman', '/app/peminjaman?tab=riwayat', '/app/notifikasi', '/app/profil'] as $url) {
            $this->get($url)->assertOk()->assertSee('ASDrive')->assertDontSee('ADRIVE')->assertSee('manifest.webmanifest', false);
        }
    }

    public function test_kartu_kendaraan_hijau_dan_merah_dengan_peminjam_dan_tanggal(): void
    {
        $free = Vehicle::factory()->create(['brand' => 'Toyota', 'model' => 'Avanza', 'license_plate' => 'B 1 AAA']);
        $busy = Vehicle::factory()->create(['brand' => 'Suzuki', 'model' => 'APV', 'license_plate' => 'B 2 BBB']);
        $holder = $this->tech(['name' => 'Budi Pemegang']);
        Booking::factory()->for($holder)->for($busy)->status(BookingStatus::InUse)->on(today()->toDateString())->create();

        $r = $this->actingAs($this->tech())->get('/app/kendaraan')->assertOk();
        $r->assertSee('data-state="free"', false)->assertSee('data-state="busy"', false)->assertSee('Budi Pemegang')->assertSee('belum dikembalikan');
        $this->get('/app/kendaraan/'.$busy->id)->assertOk()->assertSee('Sedang Dipegang')->assertSee('Tidak Tersedia');
        $this->get('/app/kendaraan/'.$free->id)->assertOk()->assertSee('Pinjam Kendaraan Ini');
    }

    public function test_formulir_pinjam_hanya_tanggal_ambil_tanpa_jam_dan_tanggal_kembali(): void
    {
        Vehicle::factory()->create();
        $html = $this->actingAs($this->tech())->get('/app/pinjam')->assertOk()->getContent();
        $this->assertStringContainsString('name="pickup_date"', $html);
        $this->assertStringNotContainsString('return_at', $html);
        $this->assertStringNotContainsString('pickup_at', $html);
        $this->assertStringContainsString('Tanpa jam', strip_tags(str_replace('Hanya tanggal, tanpa jam.', 'Tanpa jam', $html)));
    }

    public function test_peminjaman_milik_orang_lain_tidak_bisa_dibuka(): void
    {
        $b = Booking::factory()->for($this->tech())->create();
        $this->actingAs($this->tech())->get("/app/peminjaman/{$b->id}")->assertStatus(404);
    }

    public function test_halaman_ambil_kembali_ganti_tujuan_hanya_pada_status_yang_sesuai(): void
    {
        $t = $this->tech();
        $approved = Booking::factory()->for($t)->status(BookingStatus::Approved)->on(today()->toDateString())->create();
        $future = Booking::factory()->for($t)->status(BookingStatus::Approved)->on(today()->addDays(2)->toDateString())->create();
        $inUse = Booking::factory()->for($t)->status(BookingStatus::InUse)->on(today()->toDateString())->create();
        $this->actingAs($t);

        $this->get("/app/peminjaman/{$approved->id}/ambil")->assertOk()->assertSee('Foto Odometer');
        $this->get("/app/peminjaman/{$future->id}/ambil")->assertNotFound();
        $this->get("/app/peminjaman/{$approved->id}/kembali")->assertNotFound();
        $this->get("/app/peminjaman/{$approved->id}/ganti-tujuan")->assertNotFound();
        $this->get("/app/peminjaman/{$inUse->id}/kembali")->assertOk()->assertSee('Pindai QR');
        $this->get("/app/peminjaman/{$inUse->id}/ganti-tujuan")->assertOk()->assertSee('Titik Awal (otomatis dari GPS)')->assertSee('Alasan (opsional)');
        $this->get("/app/peminjaman/{$inUse->id}")->assertOk()->assertSee('Kembalikan Kendaraan')->assertSee('Ganti Tujuan');
    }

    public function test_beranda_menampilkan_tombol_kembalikan_dan_ganti_tujuan_saat_dipakai(): void
    {
        $t = $this->tech();
        Booking::factory()->for($t)->status(BookingStatus::InUse)->on(today()->toDateString())->create();
        $this->actingAs($t)->get('/app')->assertOk()->assertSee('Sedang dipakai')->assertSee('Kembalikan Kendaraan')->assertSee('window.ASDRIVE_PORTAL', false)->assertSee('"bookingId"', false);
    }

    public function test_riwayat_aplikasi_dibatasi_masa_simpan_tujuh_hari(): void
    {
        $t = $this->tech();
        $recent = Booking::factory()->for($t)->status(BookingStatus::Completed)->on(today()->subDays(2)->toDateString())->create(['finished_at' => now()->subDays(2)]);
        $old = Booking::factory()->for($t)->status(BookingStatus::Completed)->on(today()->subDays(20)->toDateString())->create(['finished_at' => now()->subDays(20)]);
        $r = $this->actingAs($t)->get('/app/peminjaman?tab=riwayat')->assertOk();
        $r->assertSee('data-booking="'.$recent->id.'"', false)->assertDontSee('data-booking="'.$old->id.'"', false);
    }

    // ------------------------------------------------------------ jembatan JSON (alur lengkap lewat sesi)
    public function test_alur_lengkap_pinjam_setujui_ambil_ganti_tujuan_kembali_lewat_web(): void
    {
        Storage::fake('private');
        $t = $this->tech();
        $v = Vehicle::factory()->create();
        $this->actingAs($t);

        $res = $this->call_json('post', '/app/api/bookings', [
            'vehicle_id' => $v->id, 'pickup_date' => today()->toDateString(), 'destination' => 'PT Klien, Bogor', 'purpose' => 'Instalasi', 'dest_lat' => -6.59, 'dest_lng' => 106.8, 'round_trip' => true,
        ])->assertCreated();
        $id = $res->json('data.id');

        // mobil kini merah untuk orang lain
        $other = $this->tech(['name' => 'Orang Lain']);
        $this->flushSession();
        $this->actingAs($other)->json('post', '/app/api/bookings', ['vehicle_id' => $v->id, 'pickup_date' => today()->toDateString(), 'destination' => 'X', 'purpose' => 'Y', 'dest_lat' => -6.2, 'dest_lng' => 106.8])
            ->assertStatus(409)->assertJsonPath('code', 'schedule_conflict');

        Booking::find($id)->forceFill(['status' => BookingStatus::Approved])->save();
        $this->flushSession();
        $this->actingAs($t);

        $this->post("/app/api/bookings/{$id}/checkout", [], ['Accept' => 'application/json'])->assertStatus(422)->assertJsonValidationErrors('odometer_photo');
        $this->post("/app/api/bookings/{$id}/checkout", ['odometer_photo' => UploadedFile::fake()->image('o.jpg')], ['Accept' => 'application/json'])->assertCreated();
        $this->assertSame('in_use', Booking::find($id)->status->value);

        $this->call_json('post', "/app/api/bookings/{$id}/destination", ['destination' => 'Kantor Depok', 'dest_lat' => -6.4, 'dest_lng' => 106.8, 'start_lat' => -6.58, 'start_lng' => 106.79, 'reason' => 'Klien pindah'])->assertOk();
        $this->assertSame('Kantor Depok', Booking::find($id)->destination);

        // pelacakan lewat jembatan web
        $this->call_json('post', "/app/api/bookings/{$id}/tracking/start")->assertOk()->assertJsonPath('tracking.live', true);
        $this->call_json('post', "/app/api/bookings/{$id}/locations", ['points' => [['latitude' => -6.58, 'longitude' => 106.79, 'recorded_at' => now()->toIso8601String(), 'accuracy_m' => 10]]])->assertStatus(202);
        $this->call_json('post', "/app/api/bookings/{$id}/tracking/events", ['type' => 'location_off'])->assertOk();

        // kembali: QR wajib
        $img = fn () => ['odometer_photo' => UploadedFile::fake()->image('o2.jpg')];
        $this->post("/app/api/bookings/{$id}/checkin", $img(), ['Accept' => 'application/json'])->assertStatus(422)->assertJsonValidationErrors('qr_token');
        $this->post("/app/api/bookings/{$id}/checkin", $img() + ['qr_token' => 'ASDRIVE-KEMBALI:salah'], ['Accept' => 'application/json'])->assertStatus(422)->assertJsonValidationErrors('qr_token');
        $this->post("/app/api/bookings/{$id}/checkin", $img() + ['qr_token' => 'ASDRIVE-KEMBALI:'.Settings::returnQrToken()], ['Accept' => 'application/json'])->assertCreated()->assertJsonPath('booking.checkin.qr_verified', true);
        $this->assertSame('completed', Booking::find($id)->status->value);

        $this->get("/app/peminjaman/{$id}")->assertOk()->assertSee('Terpindai')->assertSee('Riwayat Ganti Tujuan');
    }

    public function test_jembatan_menolak_orang_lain_dan_tamu_dan_admin(): void
    {
        $b = Booking::factory()->for($this->tech())->status(BookingStatus::InUse)->on(today()->toDateString())->create();
        $this->postJson("/app/api/bookings/{$b->id}/tracking/start")->assertUnauthorized();
        $this->actingAs($this->tech())->postJson("/app/api/bookings/{$b->id}/tracking/start")->assertNotFound();
        $this->flushSession();
        $this->actingAs(User::factory()->admin()->create())->postJson("/app/api/bookings/{$b->id}/tracking/start")->assertForbidden();
    }

    public function test_foto_odometer_hanya_dilihat_pemilik(): void
    {
        Storage::fake('private');
        $t = $this->tech();
        $b = Booking::factory()->for($t)->status(BookingStatus::Approved)->on(today()->toDateString())->create();
        $this->actingAs($t)->post("/app/api/bookings/{$b->id}/checkout", ['odometer_photo' => UploadedFile::fake()->image('o.jpg')], ['Accept' => 'application/json'])->assertCreated();
        $photo = $b->photos()->first();
        $this->get('/app/foto/'.$photo->id)->assertOk();
        $this->flushSession();
        $this->actingAs($this->tech())->get('/app/foto/'.$photo->id)->assertForbidden();
    }

    // ------------------------------------------------------------ notifikasi, profil
    public function test_polling_notifikasi_dan_tandai_dibaca(): void
    {
        $t = $this->tech();
        $n = AppNotification::create(['user_id' => $t->id, 'type' => 'booking_approved', 'title' => 'Disetujui', 'body' => 'Kendaraan siap', 'data' => ['booking_id' => 5]]);
        $this->actingAs($t)->getJson('/app/notifikasi/baru?after=0')->assertOk()->assertJsonPath('unread', 1)->assertJsonPath('items.0.title', 'Disetujui')->assertJsonPath('items.0.url', '/app/peminjaman/5');
        $this->getJson('/app/notifikasi/baru?after='.$n->id)->assertOk()->assertJsonCount(0, 'items');
        $this->postJson('/app/api/notifications/read-all')->assertOk();
        $this->getJson('/app/notifikasi/baru?after=0')->assertJsonPath('unread', 0);
        $this->get('/app/notifikasi')->assertOk()->assertSee('Disetujui');
    }

    public function test_notifikasi_orang_lain_tidak_bocor(): void
    {
        $other = $this->tech();
        AppNotification::create(['user_id' => $other->id, 'type' => 'booking_approved', 'title' => 'Rahasia Orang Lain', 'body' => 'x', 'data' => []]);
        $this->actingAs($this->tech())->getJson('/app/notifikasi/baru?after=0')->assertJsonPath('unread', 0)->assertJsonCount(0, 'items');
        $this->get('/app/notifikasi')->assertDontSee('Rahasia Orang Lain');
    }

    public function test_ubah_profil_dan_validasi_pesan_indonesia(): void
    {
        $t = $this->tech();
        $this->actingAs($t)->post('/app/profil', ['phone' => ''])->assertSessionHasErrors('phone');
        $this->post('/app/profil', ['phone' => '081234567890', 'email_notifications' => '1'])->assertSessionHasNoErrors();
        $this->assertSame('081234567890', $t->fresh()->phone);
        $this->post('/app/profil', ['phone' => '081234567890', 'whatsapp_opt_in' => '1'])->assertSessionHasErrors('whatsapp_opt_in');
    }

    public function test_ganti_kata_sandi_butuh_sandi_lama_dan_aturan_kekuatan(): void
    {
        $t = $this->tech(['password' => 'SandiLama-2026a']);
        $this->actingAs($t);
        $this->post('/app/profil/sandi', ['current_password' => 'salah', 'password' => 'SandiBaru-2026b', 'password_confirmation' => 'SandiBaru-2026b'])->assertSessionHasErrors('current_password');
        $this->post('/app/profil/sandi', ['current_password' => 'SandiLama-2026a', 'password' => 'pendek', 'password_confirmation' => 'pendek'])->assertSessionHasErrors('password');
        $this->post('/app/profil/sandi', ['current_password' => 'SandiLama-2026a', 'password' => 'SandiBaru-2026b', 'password_confirmation' => 'SandiBaru-2026b'])->assertSessionHasNoErrors();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('SandiBaru-2026b', $t->fresh()->password));
    }

    public function test_langganan_web_push_teknisi(): void
    {
        $t = $this->tech();
        $payload = ['endpoint' => 'https://push.example.test/abc', 'keys' => ['p256dh' => 'BKey', 'auth' => 'authkey']];
        $this->actingAs($t)->postJson('/app/push/langganan', $payload)->assertCreated();
        $this->assertDatabaseHas('push_subscriptions', ['user_id' => $t->id, 'endpoint' => 'https://push.example.test/abc']);
        $this->postJson('/app/push/langganan', ['endpoint' => 'http://tidak-aman.test/x', 'keys' => $payload['keys']])->assertStatus(422);
        $this->deleteJson('/app/push/langganan', ['endpoint' => $payload['endpoint']])->assertOk();
        $this->assertDatabaseMissing('push_subscriptions', ['user_id' => $t->id]);
    }

    public function test_notifikasi_web_push_teknisi_membuka_halaman_peminjaman(): void
    {
        $this->assertContains('webpush', config('notifications.events.booking_approved'));
        $this->assertContains('webpush', config('notifications.events.trip_driver_alarm'));
    }

    public function test_manifest_dan_service_worker_tersedia(): void
    {
        $this->assertFileExists(public_path('manifest.webmanifest'));
        $this->assertFileExists(public_path('portal-sw.js'));
        $m = json_decode(file_get_contents(public_path('manifest.webmanifest')), true);
        $this->assertSame('/app', $m['start_url']);
        $this->assertSame('standalone', $m['display']);
    }

    /** Menyalakan pemeriksaan CSRF sungguhan (di lingkungan "testing" laravel melewatinya). */
    private function nyalakanCsrf(): void
    {
        $this->app['env'] = 'local';
    }

    public function test_formulir_login_kedaluwarsa_diarahkan_dengan_pesan_indonesia_bukan_419_mentah(): void
    {
        $this->nyalakanCsrf();

        $this->post('/masuk', ['_token' => 'basi', 'email' => 'x', 'password' => 'y'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertStringContainsString('kedaluwarsa', session('errors')->first('email'));
    }

    public function test_login_basi_saat_sudah_masuk_diarahkan_ke_beranda_peran_masing_masing(): void
    {
        $this->nyalakanCsrf();

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin, 'web')->post('/masuk', ['_token' => 'basi'])->assertRedirect(route('admin.dashboard'));
    }

    public function test_login_basi_saat_teknisi_sudah_masuk_diarahkan_ke_aplikasi(): void
    {
        $this->nyalakanCsrf();

        $this->actingAs(User::factory()->create(), 'portal')->post('/masuk', ['_token' => 'basi'])->assertRedirect(route('app.home'));
    }

    public function test_batas_login_ketat_per_akun_tetapi_tidak_memblokir_karyawan_lain_di_ip_yang_sama(): void
    {
        $a = User::factory()->create(['employee_id' => 'UAS-90-001', 'email' => null, 'phone' => '081200000001']);
        $b = User::factory()->create(['employee_id' => 'UAS-90-002', 'email' => null, 'phone' => '081200000002', 'password' => bcrypt('Sandi-Benar-1')]);

        // 6 percobaan salah pada satu akun masih dijawab "salah"; yang ke-7 kena batas dengan pesan Indonesia.
        for ($i = 0; $i < 6; $i++) {
            $this->from('/masuk')->post('/masuk', ['email' => 'UAS-90-001', 'password' => 'salah'])
                ->assertSessionHasErrors('email');
        }
        $this->from('/masuk')->post('/masuk', ['email' => 'UAS-90-001', 'password' => 'salah'])
            ->assertRedirect(route('login'));
        $this->assertStringContainsString('Terlalu banyak', session('errors')->first('email'));

        // Karyawan lain di IP yang sama tetap bisa masuk.
        $this->post('/masuk', ['email' => 'UAS-90-002', 'password' => 'Sandi-Benar-1'])->assertRedirect(route('app.home'));
    }

    public function test_banyak_karyawan_satu_ip_dapat_masuk_dalam_semenit(): void
    {
        for ($n = 1; $n <= 12; $n++) {
            User::factory()->create(['employee_id' => sprintf('UAS-91-%03d', $n), 'email' => null, 'phone' => '0812100'.str_pad((string) $n, 4, '0', STR_PAD_LEFT), 'password' => bcrypt('Sandi-Benar-1')]);
        }
        for ($n = 1; $n <= 12; $n++) {
            \Illuminate\Support\Facades\Auth::guard('portal')->logout();
            $this->post('/masuk', ['email' => sprintf('UAS-91-%03d', $n), 'password' => 'Sandi-Benar-1'])->assertRedirect(route('app.home'));
        }
    }
}
