<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private BookingService $svc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->svc = app(BookingService::class);
    }

    /** @return array<string, array{0: BookingStatus, 1: string}> */
    public static function invalidTransitions(): array
    {
        return [
            'setujui yang sudah disetujui' => [BookingStatus::Approved, 'approve'],
            'setujui yang selesai' => [BookingStatus::Completed, 'approve'],
            'tolak yang disetujui' => [BookingStatus::Approved, 'reject'],
            'tolak yang ditolak' => [BookingStatus::Rejected, 'reject'],
            'batalkan yang sedang digunakan' => [BookingStatus::InUse, 'cancel'],
            'batalkan yang selesai' => [BookingStatus::Completed, 'cancel'],
            'batalkan yang sudah dibatalkan' => [BookingStatus::Cancelled, 'cancel'],
            'ganti kendaraan yang sedang digunakan' => [BookingStatus::InUse, 'change'],
            'ubah jadwal yang selesai' => [BookingStatus::Completed, 'reschedule'],
        ];
    }

    /** @dataProvider invalidTransitions */
    public function test_transisi_status_tidak_sah_ditolak(BookingStatus $from, string $action): void
    {
        $admin = User::factory()->admin()->create();
        $other = Vehicle::factory()->create();
        $b = Booking::factory()->status($from)->create();

        $this->expectException(BookingException::class);
        match ($action) {
            'approve' => $this->svc->approve($b, $admin),
            'reject' => $this->svc->reject($b, $admin, 'alasan'),
            'cancel' => $this->svc->cancel($b, $admin),
            'change' => $this->svc->changeVehicle($b, $admin, $other->id),
            'reschedule' => $this->svc->reschedule($b, $admin, now()->addDays(10), now()->addDays(10)->addHours(2)),
        };
    }

    public function test_status_tidak_berubah_setelah_transisi_gagal_dan_riwayat_tidak_bertambah(): void
    {
        $admin = User::factory()->admin()->create();
        $b = Booking::factory()->status(BookingStatus::Completed)->create();
        try {
            $this->svc->approve($b, $admin);
        } catch (BookingException) {
        }
        $this->assertSame(BookingStatus::Completed, $b->fresh()->status);
        $this->assertDatabaseCount('booking_status_histories', 0);
    }

    public function test_teknisi_tidak_dapat_membatalkan_pesanan_orang_lain(): void
    {
        $b = Booking::factory()->create();
        $this->expectException(BookingException::class);
        $this->svc->cancel($b, User::factory()->create());
    }

    public function test_alur_normal_setujui_lalu_batalkan_mencatat_riwayat(): void
    {
        $admin = User::factory()->admin()->create();
        $b = Booking::factory()->create();
        $this->svc->approve($b, $admin);
        $this->svc->cancel($b->fresh(), $admin, 'Rapat dibatalkan');
        $this->assertSame(['pending>approved', 'approved>cancelled'], $b->histories()->get()->map(fn ($h) => (($h->from_status->value ?? $h->from_status).">".($h->to_status->value ?? $h->to_status)))->all());
    }

    // ---------------------------------------------------------------- ganti kendaraan

    public function test_ganti_kendaraan_memperbarui_snapshot_riwayat_audit_dan_notifikasi(): void
    {
        $admin = User::factory()->admin()->create();
        $new = Vehicle::factory()->create(['brand' => 'Toyota', 'model' => 'Innova', 'license_plate' => 'B 7777 ZZZ']);
        $b = Booking::factory()->status(BookingStatus::Approved)->create();

        $r = $this->svc->changeVehicle($b, $admin, $new->id);

        $this->assertSame($new->id, $r->vehicle_id);
        $this->assertSame('B 7777 ZZZ', $r->plate_snapshot);
        $this->assertStringContainsString('Innova', $r->vehicle_name_snapshot);
        $this->assertDatabaseHas('audit_logs', ['action' => 'booking.vehicle_changed']);
        $this->assertDatabaseHas('app_notifications', ['user_id' => $b->user_id, 'type' => 'booking_vehicle_changed']);
        $this->assertStringContainsString('Kendaraan diganti', $b->histories()->get()->last()->note);
    }

    public function test_ganti_kendaraan_ditolak_bila_bentrok_perawatan_atau_sama(): void
    {
        $admin = User::factory()->admin()->create();
        $b = Booking::factory()->status(BookingStatus::Approved)->create();

        $busy = Vehicle::factory()->create();
        Booking::factory()->for($busy)->status(BookingStatus::Approved)->create(); // kendaraan masih ditahan peminjam lain
        $maint = Vehicle::factory()->maintenance()->create();

        foreach ([$busy->id, $maint->id, $b->vehicle_id, 999999] as $vid) {
            try {
                $this->svc->changeVehicle($b->fresh(), $admin, $vid);
                $this->fail("Seharusnya ditolak untuk kendaraan $vid");
            } catch (BookingException) {
                $this->assertTrue(true);
            }
        }
        $this->assertSame($b->vehicle_id, $b->fresh()->vehicle_id);
    }

    public function test_ganti_kendaraan_lewat_halaman_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $new = Vehicle::factory()->create();
        $b = Booking::factory()->status(BookingStatus::Pending)->create();

        $this->actingAs($admin)->get(route('admin.bookings.show', $b))->assertOk()->assertSee('Ganti Kendaraan')->assertSee($new->display_name);
        $this->actingAs($admin)->post(route('admin.bookings.change-vehicle', $b), ['vehicle_id' => $new->id])->assertRedirect();
        $this->assertSame($new->id, $b->fresh()->vehicle_id);
        $this->actingAs(User::factory()->create())->post(route('admin.bookings.change-vehicle', $b), ['vehicle_id' => $new->id])->assertForbidden();
    }

    // ---------------------------------------------------------------- konsistensi laporan

    public function test_angka_dasbor_dan_laporan_konsisten_dengan_basis_data(): void
    {
        $admin = User::factory()->admin()->create();
        Booking::factory()->count(2)->status(BookingStatus::Pending)->create();
        Booking::factory()->count(3)->status(BookingStatus::Cancelled)->create();
        Booking::factory()->status(BookingStatus::InUse)->on(today()->subDays(2)->toDateString())->create();

        $summary = app(\App\Services\DashboardService::class)->summary();
        $this->assertSame(2, $summary['pending_bookings']);
        $this->assertSame(1, $summary['in_use']);
        $this->assertArrayNotHasKey('overdue_returns', $summary);
        $this->assertSame(Vehicle::count(), $summary['total_vehicles']);

        $rows = iterator_to_array(app(\App\Services\ReportService::class)->export(['type' => 'pembatalan']), false);
        $this->assertCount(3, $rows);
        $rows = iterator_to_array(app(\App\Services\ReportService::class)->export(['type' => 'riwayat']), false);
        $this->assertCount(Booking::count(), $rows);
        $this->assertNotNull($admin);
    }
}
