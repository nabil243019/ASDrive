<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use App\Services\InspectionService;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Pengambilan/pengembalian: hanya FOTO odometer (tanpa bahan bakar/kondisi/foto kondisi). */
class InspectionApiTest extends TestCase
{
    use RefreshDatabase;

    private function approvedNow(User $tech): Booking
    {
        return Booking::factory()->for($tech)->status(BookingStatus::Approved)->on(today()->toDateString())->create();
    }

    private function photo(string $name = 'odo.jpg'): array
    {
        return ['odometer_photo' => UploadedFile::fake()->image($name)];
    }

    public function test_pengambilan_berhasil_hanya_dengan_foto_odometer(): void
    {
        Storage::fake('private');
        $tech = User::factory()->create();
        $b = $this->approvedNow($tech);
        Sanctum::actingAs($tech);

        $this->post("/api/bookings/{$b->id}/checkout", $this->photo(), ['Accept' => 'application/json'])->assertSuccessful();

        $this->assertSame('in_use', $b->fresh()->status->value);
        $this->assertDatabaseHas('vehicle_photos', ['booking_id' => $b->id, 'type' => 'odometer_start']);
        $this->assertSame(1, $b->photos()->count());
        $this->assertNull($b->fresh()->checkout->odometer_start);
    }

    public function test_foto_odometer_wajib(): void
    {
        Storage::fake('private');
        $tech = User::factory()->create();
        $b = $this->approvedNow($tech);
        Sanctum::actingAs($tech);

        $this->post("/api/bookings/{$b->id}/checkout", [], ['Accept' => 'application/json'])
            ->assertStatus(422)->assertJsonValidationErrors('odometer_photo');
        $this->assertSame('approved', $b->fresh()->status->value);
    }

    public function test_input_lama_bahan_bakar_dan_kondisi_diabaikan(): void
    {
        Storage::fake('private');
        $tech = User::factory()->create();
        $b = $this->approvedNow($tech);
        Sanctum::actingAs($tech);

        $this->post("/api/bookings/{$b->id}/checkout", $this->photo() + ['fuel_level' => 'full', 'vehicle_condition' => 'damaged', 'condition_photos' => [UploadedFile::fake()->image('k.jpg')]], ['Accept' => 'application/json'])
            ->assertSuccessful();
        $this->assertSame(1, $b->photos()->count(), 'Foto kondisi tidak lagi disimpan.');
    }

    public function test_pengambilan_oleh_bukan_peminjam_ditolak(): void
    {
        Storage::fake('private');
        $b = $this->approvedNow(User::factory()->create());
        Sanctum::actingAs(User::factory()->create());

        $this->post("/api/bookings/{$b->id}/checkout", $this->photo(), ['Accept' => 'application/json'])->assertStatus(403);
    }

    private const QR_BENAR = 'ASDRIVE-KEMBALI:';

    private function qr(): string
    {
        return self::QR_BENAR.Settings::returnQrToken();
    }

    private function checkoutNow(User $tech): Booking
    {
        $b = $this->approvedNow($tech);
        Sanctum::actingAs($tech);
        $this->post("/api/bookings/{$b->id}/checkout", $this->photo(), ['Accept' => 'application/json'])->assertSuccessful();

        return $b->fresh();
    }

    public function test_pengembalian_selesai_dengan_foto_dan_qr_lalu_angka_diisi_admin_dari_foto(): void
    {
        Storage::fake('private');
        $tech = User::factory()->create();
        $b = $this->checkoutNow($tech);

        $this->post("/api/bookings/{$b->id}/checkin", [], ['Accept' => 'application/json'])
            ->assertStatus(422)->assertJsonValidationErrors(['odometer_photo', 'qr_token']);
        $this->post("/api/bookings/{$b->id}/checkin", $this->photo('o2.jpg') + ['qr_token' => $this->qr()], ['Accept' => 'application/json'])
            ->assertStatus(201)->assertJsonPath('booking.checkin.qr_verified', true)->assertJsonPath('booking.status.value', 'completed');

        $b = $b->fresh();
        $this->assertSame('completed', $b->status->value);
        $this->assertNotNull($b->finished_at);
        $this->assertNotNull($b->checkin->qr_verified_at);
        $this->assertNull($b->checkin->distance_km);

        // Admin membaca angka dari foto lalu mengisinya.
        $admin = User::factory()->admin()->create();
        $svc = app(InspectionService::class);
        $svc->correctOdometer($b, $admin, 'start', 10000, 'Dibaca dari foto');
        $svc->correctOdometer($b->fresh(), $admin, 'end', 10125.5, 'Dibaca dari foto');
        $this->assertEquals(125.5, $b->fresh()->checkin->distance_km);
    }

    public function test_pengembalian_tanpa_qr_atau_qr_salah_ditolak_dan_tidak_menyimpan_apa_pun(): void
    {
        Storage::fake('private');
        $tech = User::factory()->create();
        $b = $this->checkoutNow($tech);

        $this->post("/api/bookings/{$b->id}/checkin", $this->photo('o2.jpg'), ['Accept' => 'application/json'])
            ->assertStatus(422)->assertJsonValidationErrors('qr_token');

        foreach (['ASDRIVE-KEMBALI:salah', 'token-ngawur', 'QR-WIFI-KANTOR', self::QR_BENAR] as $salah) {
            $this->post("/api/bookings/{$b->id}/checkin", $this->photo('o2.jpg') + ['qr_token' => $salah], ['Accept' => 'application/json'])
                ->assertStatus(422)->assertJsonValidationErrors('qr_token')
                ->assertJsonFragment(['qr_token' => ['Kode QR tidak dikenali. Pindai QR resmi ASDrive yang ada di pos satpam kantor.']]);
        }

        $this->assertSame('in_use', $b->fresh()->status->value);
        $this->assertDatabaseCount('vehicle_checkins', 0);
        $this->assertSame(1, $b->photos()->count(), 'Hanya foto pengambilan; foto pengembalian yang gagal tidak tersimpan.');
        $this->assertSame(0, \Illuminate\Support\Facades\DB::table('vehicle_photos')->where('type', 'odometer_end')->count());
    }

    public function test_token_polos_tanpa_awalan_juga_diterima_dan_token_baru_membatalkan_cetakan_lama(): void
    {
        Storage::fake('private');
        $tech = User::factory()->create();
        $b = $this->checkoutNow($tech);
        $lama = Settings::returnQrToken();
        $baru = Settings::regenerateReturnQrToken();
        $this->assertNotSame($lama, $baru);

        $this->post("/api/bookings/{$b->id}/checkin", $this->photo('o2.jpg') + ['qr_token' => $lama], ['Accept' => 'application/json'])
            ->assertStatus(422)->assertJsonValidationErrors('qr_token');
        $this->post("/api/bookings/{$b->id}/checkin", $this->photo('o3.jpg') + ['qr_token' => $baru], ['Accept' => 'application/json'])
            ->assertStatus(201);
    }

    public function test_posisi_ponsel_dicatat_dan_di_luar_radius_hanya_diberi_tanda_bawaan(): void
    {
        Storage::fake('private');
        Settings::set('office.lat', '-6.5873');
        Settings::set('office.lng', '106.7985');
        $tech = User::factory()->create();
        $dekat = $this->checkoutNow($tech);

        $this->post("/api/bookings/{$dekat->id}/checkin", $this->photo('o2.jpg') + ['qr_token' => $this->qr(), 'lat' => -6.5874, 'lng' => 106.7986], ['Accept' => 'application/json'])
            ->assertStatus(201)->assertJsonPath('booking.checkin.qr_location_ok', true);
        $this->assertLessThan(100, $dekat->fresh()->checkin->qr_distance_m);

        $jauh = $this->checkoutNow($tech);
        $this->post("/api/bookings/{$jauh->id}/checkin", $this->photo('o3.jpg') + ['qr_token' => $this->qr(), 'lat' => -6.2000, 'lng' => 106.8000], ['Accept' => 'application/json'])
            ->assertStatus(201)->assertJsonPath('booking.checkin.qr_location_ok', false);
        $this->assertGreaterThan(1000, $jauh->fresh()->checkin->qr_distance_m);

        // Tanpa lokasi sama sekali: tetap diterima, hanya tidak ada tanda (null).
        $tanpa = $this->checkoutNow($tech);
        $this->post("/api/bookings/{$tanpa->id}/checkin", $this->photo('o4.jpg') + ['qr_token' => $this->qr()], ['Accept' => 'application/json'])->assertStatus(201);
        $this->assertNull($tanpa->fresh()->checkin->qr_location_ok);
    }

    public function test_pengembalian_ditolak_di_luar_kantor_bila_pengaturan_wajib_lokasi_aktif(): void
    {
        Storage::fake('private');
        Settings::set('office.lat', '-6.5873');
        Settings::set('office.lng', '106.7985');
        Settings::set('return.require_office_location', true);
        $tech = User::factory()->create();
        $b = $this->checkoutNow($tech);

        $this->post("/api/bookings/{$b->id}/checkin", $this->photo('o2.jpg') + ['qr_token' => $this->qr()], ['Accept' => 'application/json'])
            ->assertStatus(422)->assertJsonPath('code', 'location_unavailable');
        $this->post("/api/bookings/{$b->id}/checkin", $this->photo('o2.jpg') + ['qr_token' => $this->qr(), 'lat' => -6.2000, 'lng' => 106.8000], ['Accept' => 'application/json'])
            ->assertStatus(422)->assertJsonPath('code', 'not_at_office');
        $this->assertSame('in_use', $b->fresh()->status->value);

        $this->post("/api/bookings/{$b->id}/checkin", $this->photo('o3.jpg') + ['qr_token' => $this->qr(), 'lat' => -6.5873, 'lng' => 106.7985], ['Accept' => 'application/json'])
            ->assertStatus(201);
    }

    public function test_pengembalian_hanya_oleh_peminjam_dan_hanya_sekali_serta_mengakhiri_pelacakan(): void
    {
        Storage::fake('private');
        $tech = User::factory()->create();
        $b = $this->checkoutNow($tech);
        $this->assertNotNull($b->track);

        Sanctum::actingAs(User::factory()->create());
        $this->post("/api/bookings/{$b->id}/checkin", $this->photo('o2.jpg') + ['qr_token' => $this->qr()], ['Accept' => 'application/json'])->assertStatus(403);

        Sanctum::actingAs($tech);
        $this->post("/api/bookings/{$b->id}/checkin", $this->photo('o2.jpg') + ['qr_token' => $this->qr()], ['Accept' => 'application/json'])->assertStatus(201);
        $this->assertSame('returned', $b->fresh()->track->ended_reason);
        $this->post("/api/bookings/{$b->id}/checkin", $this->photo('o3.jpg') + ['qr_token' => $this->qr()], ['Accept' => 'application/json'])->assertStatus(422);
    }

    public function test_pengambilan_sebelum_tanggal_ambil_ditolak_dan_kendaraan_yang_belum_kembali_tidak_bisa_diambil(): void
    {
        Storage::fake('private');
        $tech = User::factory()->create();
        $besok = Booking::factory()->for($tech)->status(BookingStatus::Approved)->on(today()->addDay()->toDateString())->create();
        Sanctum::actingAs($tech);

        $this->post("/api/bookings/{$besok->id}/checkout", $this->photo(), ['Accept' => 'application/json'])
            ->assertStatus(422)->assertJsonFragment(['message' => 'Kendaraan belum dapat diambil. Tanggal ambil Anda: '.today()->addDay()->translatedFormat('j M Y').'.']);
        $this->assertSame('approved', $besok->fresh()->status->value);

        // Pengembalian terlambat berhari-hari tidak dihukum otomatis: tidak ada status "terlambat".
        $kemarin = Booking::factory()->for($tech)->status(BookingStatus::InUse)->on(today()->subDays(5)->toDateString())->create();
        $kemarin->checkout()->create(['picked_up_at' => now()->subDays(5), 'performed_by' => $tech->id]);
        $this->post("/api/bookings/{$kemarin->id}/checkin", $this->photo('o2.jpg') + ['qr_token' => $this->qr()], ['Accept' => 'application/json'])->assertStatus(201);
        $this->assertSame('completed', $kemarin->fresh()->status->value);
    }

    public function test_foto_privat_hanya_untuk_pihak_berwenang(): void
    {
        Storage::fake('private');
        $tech = User::factory()->create();
        $b = $this->approvedNow($tech);
        Sanctum::actingAs($tech);
        $this->post("/api/bookings/{$b->id}/checkout", $this->photo(), ['Accept' => 'application/json'])->assertSuccessful();
        $photo = $b->photos()->firstOrFail();

        $this->getJson("/api/photos/{$photo->id}")->assertOk();

        Sanctum::actingAs(User::factory()->create());
        $this->getJson("/api/photos/{$photo->id}")->assertForbidden();
    }

    /* ---- Kejernihan foto (GD, gambar sungguhan: tajam vs buram) ---- */

    private function jpeg(bool $blurred): UploadedFile
    {
        $img = imagecreatetruecolor(800, 600);
        imagefill($img, 0, 0, imagecolorallocate($img, 240, 240, 240));
        mt_srand(7);
        $black = imagecolorallocate($img, 10, 10, 10);
        for ($i = 0; $i < 60; $i++) { // "angka" berupa garis tebal dan kotak berpola
            imagefilledrectangle($img, mt_rand(0, 760), mt_rand(0, 560), mt_rand(0, 760) + 30, mt_rand(0, 560) + 30, $i % 2 ? $black : imagecolorallocate($img, 200, 30, 30));
        }
        if ($blurred) {
            for ($i = 0; $i < 40; $i++) {
                imagefilter($img, IMG_FILTER_GAUSSIAN_BLUR);
            }
        }
        ob_start();
        imagejpeg($img, null, 90);
        $bytes = ob_get_clean();

        return UploadedFile::fake()->createWithContent($blurred ? 'buram.jpg' : 'tajam.jpg', $bytes);
    }

    public function test_foto_buram_ditolak_dan_foto_tajam_diterima(): void
    {
        config(['asdrive.uploads.min_sharpness' => 25, 'asdrive.uploads.min_side_px' => 480]);
        $fSharp = $this->jpeg(false); // referensi dipegang agar berkas sementara tidak terhapus
        $fBlur = $this->jpeg(true);
        $sharp = app(\App\Services\ImageQualityService::class)->sharpness($fSharp->getRealPath());
        $blur = app(\App\Services\ImageQualityService::class)->sharpness($fBlur->getRealPath());
        $this->assertGreaterThan(25, $sharp);
        $this->assertLessThan(25, $blur);
        $this->assertGreaterThan($blur * 5, $sharp);

        Storage::fake('private');
        $tech = User::factory()->create();
        $b = $this->approvedNow($tech);
        Sanctum::actingAs($tech);

        $this->post("/api/bookings/{$b->id}/checkout", ['odometer_photo' => $this->jpeg(true)], ['Accept' => 'application/json'])
            ->assertStatus(422)->assertJsonFragment(['message' => 'Foto odometer terlihat buram. Tahan HP dengan stabil, pastikan angka odometer fokus, lalu ambil ulang.']);
        $this->assertSame('approved', $b->fresh()->status->value);
        $this->assertSame(0, $b->photos()->count());

        $this->post("/api/bookings/{$b->id}/checkout", ['odometer_photo' => $this->jpeg(false)], ['Accept' => 'application/json'])->assertSuccessful();
    }

    public function test_foto_beresolusi_terlalu_kecil_ditolak(): void
    {
        config(['asdrive.uploads.min_sharpness' => 25, 'asdrive.uploads.min_side_px' => 480]);
        Storage::fake('private');
        $tech = User::factory()->create();
        $b = $this->approvedNow($tech);
        Sanctum::actingAs($tech);

        $this->post("/api/bookings/{$b->id}/checkout", ['odometer_photo' => UploadedFile::fake()->image('kecil.jpg', 100, 80)], ['Accept' => 'application/json'])
            ->assertStatus(422);
    }
}
