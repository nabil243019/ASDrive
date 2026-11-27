<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Revisi ASDrive: nama & logo ASNET, menu samping, fitur yang dihapus, tanpa pendaftaran mandiri. */
class RevisiPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_menu_samping_tanpa_peringatan_area_dan_riwayat_notifikasi_dengan_pengaturan_aplikasi(): void
    {
        $admin = User::factory()->admin()->create();
        $html = $this->actingAs($admin)->get('/admin')->assertOk()->getContent();

        foreach (['Peringatan GPS', 'Area yang Diizinkan', 'Riwayat Notifikasi'] as $gone) {
            $this->assertStringNotContainsString($gone, $html, "Menu '$gone' harus hilang dari sidebar.");
        }
        $this->assertStringContainsString('Pengaturan Aplikasi', $html);
        $this->assertStringContainsString('Lihat riwayat notifikasi', $html, 'Riwayat dibuka lewat ikon lonceng.');
        $this->assertStringContainsString('Logo ASNET', $html);
        $this->assertStringContainsString('AS<span>Drive</span>', $html);
        foreach (['ADRIVE', 'ADrive', 'Adi Drive', 'AdiDrive'] as $old) {
            $this->assertStringNotContainsString($old, $html, "Nama lama '$old' tidak boleh muncul.");
        }
        $this->assertStringNotContainsString('Peringatan GPS Belum Selesai', $html);
    }

    public function test_halaman_dan_rute_fitur_yang_dihapus_tidak_ada(): void
    {
        $admin = User::factory()->admin()->create();
        foreach (['/admin/peringatan-gps', '/admin/gps-area'] as $url) {
            $this->actingAs($admin)->get($url)->assertNotFound();
        }
        $this->actingAs($admin)->get('/admin/notifikasi')->assertOk()->assertSee('Riwayat Notifikasi');
        $this->actingAs($admin)->get('/admin/pengaturan')->assertOk()->assertSee('Pengaturan Aplikasi')->assertSee('Lokasi Kantor');
    }

    public function test_tidak_ada_pendaftaran_mandiri_di_api_maupun_admin(): void
    {
        $this->postJson('/api/auth/register', ['name' => 'X', 'email' => 'x@example.com', 'password' => 'Rahasia#12345'])->assertStatus(404);
        $this->get('/daftar')->assertNotFound();
        $this->getJson('/api/auth/config')->assertOk()->assertJsonPath('registration_enabled', false);
        $this->get('/masuk')->assertOk()->assertDontSee('Daftar')->assertSee('ASDrive')->assertSee('Logo ASNET', false);
    }

    public function test_formulir_peminjaman_admin_memakai_titik_awal_tetap_dan_placeholder_baru(): void
    {
        $admin = User::factory()->admin()->create();
        $html = $this->actingAs($admin)->get('/admin/peminjaman/buat')->assertOk()->getContent();
        $this->assertStringNotContainsString('name="start_location"', $html);
        $this->assertStringContainsString('Jalan Doktor Sumeru No. 23 E', $html);
        $this->assertStringContainsString('placeholder="Nama peminjam, Contoh: Rendi"', $html);
    }

    public function test_lokasi_kantor_divalidasi_di_pengaturan(): void
    {
        $admin = User::factory()->admin()->create();
        $payload = [];
        foreach (Settings::definitions() as $k => $d) {
            if ($d['group'] === 'Pemantauan Perjalanan') {
                continue;
            }
            $v = Settings::get($k);
            $payload[str_replace('.', '__', $k)] = is_bool($v) ? ($v ? 1 : 0) : $v;
        }
        $payload['office__lat'] = 'bukan-angka';
        $this->actingAs($admin)->post('/admin/pengaturan', $payload)->assertSessionHasErrors('office__lat');
        $payload['office__lat'] = '-6.6001';
        $payload['office__lng'] = '106.8002';
        $this->actingAs($admin)->post('/admin/pengaturan', $payload)->assertSessionHasNoErrors();
        $this->assertSame(-6.6001, Settings::office()['lat']);
    }

    public function test_berkas_logo_asnet_tersedia(): void
    {
        foreach (['logo.png', 'logo-horizontal.png', 'favicon.ico', 'apple-touch-icon.png', 'logo-192.png'] as $f) {
            $this->assertFileExists(public_path("img/$f"));
        }
    }

    public function test_dasbor_tertata_dalam_bagian_dan_memuat_aset_animasi(): void
    {
        $admin = User::factory()->admin()->create();
        $html = $this->actingAs($admin)->get('/admin')->assertOk()->getContent();
        $this->assertLessThan(strpos($html, 'Status Kendaraan'), strpos($html, 'Perlu Perhatian'));
        $this->assertLessThan(strpos($html, 'Aktivitas</div>'), strpos($html, 'Status Kendaraan'));
        $this->assertStringContainsString('css/asdrive-motion.css', $html);
        $this->assertStringContainsString('js/admin-motion.js', $html);
        $this->assertStringContainsString('id="ad-progress"', $html);
        $this->assertFileExists(public_path('css/asdrive-motion.css'));
        $this->assertFileExists(public_path('js/admin-motion.js'));
    }

    public function test_laporan_dengan_rentang_tanggal_terbalik_tidak_memutar_ulang_dan_ekspor_memberi_galat_json(): void
    {
        $admin = User::factory()->admin()->create();
        $q = '?type=riwayat&date_from=2026-12-01&date_to=2026-11-01';
        $this->actingAs($admin)->get('/admin/laporan'.$q)->assertOk()->assertSee('Tanggal akhir tidak boleh lebih awal');
        $this->actingAs($admin)->getJson('/admin/laporan/ekspor'.$q)->assertStatus(422)->assertJsonValidationErrors('date_to');
        $this->actingAs($admin)->get('/admin/laporan/ekspor?type=riwayat')->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }
}
