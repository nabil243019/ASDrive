<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_login_berhasil_dan_mengembalikan_token(): void
    {
        $user = User::factory()->create(['email' => 'teknisi@example.test', 'password' => 'Rahasia12345']);

        $res = $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'Rahasia12345']);

        $res->assertOk()->assertJsonStructure(['token', 'user' => ['id', 'name', 'role']]);
    }

    public function test_api_login_gagal_dengan_pesan_indonesia(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'salah-total'])
            ->assertStatus(422)
            ->assertJsonPath('errors.email.0', 'Email/ID Karyawan atau kata sandi salah.');
    }

    public function test_akun_nonaktif_tidak_dapat_masuk(): void
    {
        $user = User::factory()->inactive()->create(['password' => 'Rahasia12345']);

        $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'Rahasia12345'])->assertStatus(403);
    }

    public function test_endpoint_terproteksi_menolak_tanpa_token(): void
    {
        $this->getJson('/api/vehicles')->assertStatus(401);
        $this->getJson('/api/bookings')->assertStatus(401);
    }

    public function test_teknisi_tidak_dapat_membuka_dasbor_admin_web(): void
    {
        $tech = User::factory()->create();

        $this->actingAs($tech)->get('/admin')->assertForbidden();
    }

    public function test_tamu_diarahkan_ke_halaman_masuk(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
    }

    public function test_admin_dapat_masuk_web_dan_melihat_dasbor(): void
    {
        $admin = User::factory()->admin()->create(['password' => 'Rahasia12345']);

        $this->post('/masuk', ['email' => $admin->email, 'password' => 'Rahasia12345'])->assertRedirect();
        $this->get('/admin')->assertOk()->assertSee('ASDrive');
    }
}
