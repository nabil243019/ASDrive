<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminWebTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_admin_menambah_kendaraan_dengan_nomor_polisi_dirapikan(): void
    {
        $this->actingAs($this->admin())->post('/admin/kendaraan', [
            'brand' => 'Toyota', 'model' => 'Avanza', 'license_plate' => 'b1234xyz', 'status' => 'available',
        ])->assertRedirect();

        $this->assertDatabaseHas('vehicles', ['license_plate' => 'B 1234 XYZ']);
    }

    public function test_nomor_polisi_ganda_ditolak(): void
    {
        Vehicle::factory()->create(['license_plate' => 'B 1234 XYZ']);

        $this->actingAs($this->admin())->post('/admin/kendaraan', [
            'brand' => 'Toyota', 'model' => 'Avanza', 'license_plate' => 'b 1234 xyz', 'status' => 'available',
        ])->assertSessionHasErrors('license_plate');
    }

    public function test_semua_halaman_admin_dapat_dibuka(): void
    {
        $admin = $this->admin();
        $b = Booking::factory()->create();

        foreach (['/admin', '/admin/kendaraan', '/admin/kendaraan/buat', '/admin/peminjaman', '/admin/peminjaman/buat',
            '/admin/peminjaman/kalender', "/admin/peminjaman/{$b->id}", '/admin/lacak-kendaraan', '/admin/lacak-kendaraan/riwayat',
            '/admin/laporan', '/admin/pengguna', '/admin/pengguna/buat', '/admin/catatan-log',
            '/admin/pengaturan', '/admin/notifikasi'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_admin_menyetujui_pesanan_lewat_web(): void
    {
        $b = Booking::factory()->create();

        $this->actingAs($this->admin())->post("/admin/peminjaman/{$b->id}/setujui")->assertRedirect();

        $this->assertSame('approved', $b->fresh()->status->value);
        $this->assertDatabaseHas('audit_logs', ['action' => 'booking.approved']);
    }

    public function test_halaman_laporan_tampil(): void
    {
        $this->actingAs($this->admin())->get('/admin/laporan?type=riwayat')->assertOk()->assertSee('Ekspor ke Excel');
    }

    public function test_log_audit_tidak_dapat_diubah(): void
    {
        $log = \App\Models\AuditLog::create(['action' => 'uji']);

        $this->expectException(\LogicException::class);
        $log->update(['action' => 'ubah']);
    }

    public function test_pengguna_nonaktif_ditolak_di_web(): void
    {
        $inactive = User::factory()->admin()->inactive()->create();

        $this->actingAs($inactive)->get('/admin')->assertForbidden();
    }
}
