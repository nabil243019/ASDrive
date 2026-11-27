<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Peminjaman lewat API: hanya TANGGAL AMBIL; satu kendaraan hanya punya satu peminjaman aktif sampai dikembalikan. */
class BookingApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake(['*' => Http::response(['code' => 'Ok', 'routes' => [['distance' => 12345.6, 'duration' => 1500, 'geometry' => '_p~iF~ps|U_ulLnnqC_mqNvxq`@']]])]);
    }

    private function payload(Vehicle $v, ?string $date = null): array
    {
        return [
            'vehicle_id' => $v->id, 'pickup_date' => $date ?? today()->addDay()->toDateString(),
            'destination' => 'Pelanggan', 'purpose' => 'Instalasi',
            'dest_lat' => -7.3, 'dest_lng' => 112.8,
        ];
    }

    public function test_teknisi_dapat_mengajukan_peminjaman_dengan_tanggal_saja(): void
    {
        $tech = User::factory()->create();
        $v = Vehicle::factory()->create();
        Sanctum::actingAs($tech);

        $res = $this->postJson('/api/bookings', $this->payload($v));

        $res->assertCreated()
            ->assertJsonPath('data.status.value', 'pending')
            ->assertJsonPath('data.pickup_date', today()->addDay()->toDateString());
        $this->assertDatabaseHas('bookings', ['user_id' => $tech->id, 'vehicle_id' => $v->id]);
        $this->assertArrayNotHasKey('return_at', $res->json('data'));
        $this->assertArrayNotHasKey('pickup_at', $res->json('data'));
    }

    public function test_hari_ini_boleh_dipilih_tetapi_masa_lalu_dan_format_jam_ditolak(): void
    {
        $v = Vehicle::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/bookings', $this->payload($v, today()->subDay()->toDateString()))->assertStatus(422);
        $this->postJson('/api/bookings', $this->payload($v, today()->addDay()->format('Y-m-d 08:00:00')))
            ->assertStatus(422)->assertJsonValidationErrors('pickup_date');
        $this->postJson('/api/bookings', array_diff_key($this->payload($v), ['pickup_date' => 1]))
            ->assertStatus(422)->assertJsonValidationErrors('pickup_date');
        $this->postJson('/api/bookings', $this->payload($v, today()->toDateString()))->assertCreated();
    }

    public function test_tanggal_terlalu_jauh_ke_depan_ditolak_sesuai_pengaturan(): void
    {
        $v = Vehicle::factory()->create();
        Sanctum::actingAs(User::factory()->create());
        $max = (int) config('asdrive.booking.max_advance_days');

        $this->postJson('/api/bookings', $this->payload($v, today()->addDays($max + 1)->toDateString()))->assertStatus(422);
        $this->postJson('/api/bookings', $this->payload($v, today()->addDays($max)->toDateString()))->assertCreated();
    }

    public function test_kendaraan_yang_sudah_diajukan_atau_dipesan_menahan_kendaraan_sampai_dikembalikan(): void
    {
        $v = Vehicle::factory()->create();
        $pemilik = User::factory()->create(['name' => 'Budi Santoso']);
        Booking::factory()->for($v)->for($pemilik)->on(today()->addDays(3)->toDateString())->status(BookingStatus::Approved)->create();

        Sanctum::actingAs(User::factory()->create());

        // Tanggal berapa pun yang dipilih, kendaraan yang masih ditahan tidak bisa dipesan orang lain.
        $tanggalTertahan = today()->addDays(3)->translatedFormat('j M Y');
        foreach ([today()->addDays(3), today()->addDays(10), today()->addDay()] as $d) {
            $this->postJson('/api/bookings', $this->payload($v, $d->toDateString()))
                ->assertStatus(409)->assertJsonPath('code', 'schedule_conflict')
                ->assertJsonFragment(['message' => "Kendaraan sudah dipesan Budi Santoso untuk diambil {$tanggalTertahan}. Pilih kendaraan lain."]);
        }
        $this->assertSame(1, Booking::count());
    }

    public function test_kendaraan_sedang_dipakai_menyebut_pemakai_dan_sejak_kapan(): void
    {
        $v = Vehicle::factory()->create();
        $pemakai = User::factory()->create(['name' => 'Putri Ayu']);
        $b = Booking::factory()->for($v)->for($pemakai)->on(today()->subDays(2)->toDateString())->status(BookingStatus::InUse)->create();
        $b->checkout()->create(['odometer_start' => 1000, 'picked_up_at' => now()->subDays(2), 'performed_by' => $pemakai->id]);

        Sanctum::actingAs(User::factory()->create());

        $res = $this->postJson('/api/bookings', $this->payload($v))->assertStatus(409);
        $this->assertStringContainsString('sedang dipakai Putri Ayu sejak', $res->json('message'));
        $this->assertStringContainsString('belum dikembalikan', $res->json('message'));
    }

    public function test_pesanan_ditolak_dibatalkan_atau_selesai_tidak_menahan_kendaraan(): void
    {
        $v = Vehicle::factory()->create();
        foreach ([BookingStatus::Rejected, BookingStatus::Cancelled, BookingStatus::Completed] as $s) {
            Booking::factory()->for($v)->status($s)->create();
        }

        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/bookings', $this->payload($v))->assertCreated();
    }

    public function test_kendaraan_perawatan_tidak_dapat_dipesan(): void
    {
        $v = Vehicle::factory()->maintenance()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/bookings', $this->payload($v))->assertStatus(422);
    }

    public function test_teknisi_tidak_dapat_melihat_pesanan_teknisi_lain(): void
    {
        $other = Booking::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/bookings/'.$other->id)->assertForbidden();
    }

    public function test_teknisi_tidak_dapat_menyetujui_pesanan(): void
    {
        $tech = User::factory()->create();
        $b = Booking::factory()->for($tech)->create();
        Sanctum::actingAs($tech);

        $this->postJson("/api/bookings/{$b->id}/approve")->assertForbidden();
        $this->assertSame('pending', $b->fresh()->status->value);
    }

    public function test_admin_menyetujui_dan_menolak(): void
    {
        $admin = User::factory()->admin()->create();
        $a = Booking::factory()->create();
        $b = Booking::factory()->create();
        Sanctum::actingAs($admin);

        $this->postJson("/api/bookings/{$a->id}/approve")->assertOk()->assertJsonPath('data.status.value', 'approved');
        $this->postJson("/api/bookings/{$b->id}/reject", ['reason' => 'Kendaraan dibutuhkan operasional'])->assertOk()->assertJsonPath('data.status.value', 'rejected');
        $this->postJson("/api/bookings/{$b->id}/approve")->assertStatus(422);
    }

    public function test_pembatalan_oleh_pemilik_membebaskan_kendaraan(): void
    {
        $tech = User::factory()->create();
        $b = Booking::factory()->for($tech)->create();
        Sanctum::actingAs($tech);

        $this->postJson("/api/bookings/{$b->id}/cancel", ['reason' => 'Batal'])->assertOk()->assertJsonPath('data.status.value', 'cancelled');
        $this->assertNotNull($b->fresh()->finished_at);

        Sanctum::actingAs(User::factory()->create());
        $this->postJson('/api/bookings', $this->payload($b->vehicle))->assertCreated();
    }

    public function test_fitur_tambah_waktu_dan_ketersediaan_berdasarkan_jam_sudah_tidak_ada(): void
    {
        $tech = User::factory()->create();
        $b = Booking::factory()->for($tech)->status(BookingStatus::Approved)->create();
        Sanctum::actingAs($tech);

        $this->postJson("/api/bookings/{$b->id}/extend", ['return_at' => '2030-01-01 10:00:00'])->assertStatus(404);
        $this->postJson("/api/bookings/{$b->id}/extension-requests", [])->assertStatus(404);
        $this->getJson('/api/vehicles/available')->assertStatus(404);
    }

    /** Dasar kartu hijau/merah di aplikasi. */
    public function test_ringkasan_kendaraan_memberi_warna_status_dan_keterangan_peminjam(): void
    {
        $bebas = Vehicle::factory()->create(['brand' => 'Toyota', 'model' => 'Avanza']);
        $dipakai = Vehicle::factory()->create(['brand' => 'Toyota', 'model' => 'Calya']);
        $dipesan = Vehicle::factory()->create(['brand' => 'Suzuki', 'model' => 'APV']);
        $servis = Vehicle::factory()->maintenance()->create();
        Vehicle::factory()->inactive()->create();

        $me = User::factory()->create(['name' => 'Saya Sendiri']);
        $andi = User::factory()->create(['name' => 'Andi Pratama']);
        $b = Booking::factory()->for($dipakai)->for($andi)->on(today()->subDay()->toDateString())->status(BookingStatus::InUse)->create();
        $b->checkout()->create(['odometer_start' => 500, 'picked_up_at' => now()->subDay(), 'performed_by' => $andi->id]);
        Booking::factory()->for($dipesan)->for($me)->on(today()->addDays(2)->toDateString())->status(BookingStatus::Approved)->create();

        Sanctum::actingAs($me);
        $rows = collect($this->getJson('/api/vehicles/overview')->assertOk()->json('data'))->keyBy('id');

        $this->assertCount(4, $rows, 'Kendaraan nonaktif tidak ikut ditampilkan');
        $this->assertTrue($rows[$bebas->id]['is_available']);
        $this->assertNull($rows[$bebas->id]['unavailable_reason']);

        $this->assertFalse($rows[$dipakai->id]['is_available']);
        $this->assertSame('in_use', $rows[$dipakai->id]['unavailable_reason']);
        $this->assertSame('Andi Pratama', $rows[$dipakai->id]['current_booking']['user']);
        $this->assertSame(today()->subDay()->toDateString(), $rows[$dipakai->id]['current_booking']['since_date']);
        $this->assertStringContainsString('Dipakai Andi Pratama sejak', $rows[$dipakai->id]['unavailable_note']);
        $this->assertFalse($rows[$dipakai->id]['current_booking']['is_mine']);

        $this->assertFalse($rows[$dipesan->id]['is_available']);
        $this->assertSame('reserved', $rows[$dipesan->id]['unavailable_reason']);
        $this->assertTrue($rows[$dipesan->id]['current_booking']['is_mine']);

        $this->assertFalse($rows[$servis->id]['is_available']);
        $this->assertSame('maintenance', $rows[$servis->id]['unavailable_reason']);
    }

    public function test_riwayat_aplikasi_hanya_menampilkan_pesanan_milik_sendiri(): void
    {
        $me = User::factory()->create();
        Booking::factory()->for($me)->count(2)->create();
        Booking::factory()->count(3)->create();
        Sanctum::actingAs($me);

        $this->assertCount(2, $this->getJson('/api/bookings')->assertOk()->json('data'));
    }
}
