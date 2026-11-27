<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Akun tanpa email masuk memakai ID Karyawan (web dan API). */
class LoginIdKaryawanTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_login_dengan_id_karyawan_tanpa_email(): void
    {
        User::factory()->create(['email' => null, 'employee_id' => 'UJI-002', 'password' => 'Sandi-Uji-B2']);

        $this->postJson('/api/auth/login', ['email' => 'UJI-002', 'password' => 'Sandi-Uji-B2'])
            ->assertOk()
            ->assertJsonPath('user.email', null)
            ->assertJsonPath('user.employee_id', 'UJI-002');
    }

    public function test_api_login_id_karyawan_salah_sandi_atau_tidak_terdaftar(): void
    {
        User::factory()->create(['email' => null, 'employee_id' => 'UJI-002', 'password' => 'Sandi-Uji-B2']);

        foreach (['UJI-002' => 'salah-total', 'UJI-999' => 'Sandi-Uji-B2'] as $id => $pw) {
            $this->postJson('/api/auth/login', ['email' => $id, 'password' => $pw])
                ->assertStatus(422)
                ->assertJsonPath('errors.email.0', 'Email/ID Karyawan atau kata sandi salah.');
        }
    }

    public function test_api_login_email_tetap_berfungsi_dan_id_tidak_dipakai_sebagai_email(): void
    {
        User::factory()->create(['email' => 'a@example.test', 'employee_id' => 'EMP-1', 'password' => 'Rahasia12345']);

        $this->postJson('/api/auth/login', ['email' => 'a@example.test', 'password' => 'Rahasia12345'])->assertOk();
        $this->postJson('/api/auth/login', ['email' => 'EMP-1', 'password' => 'Rahasia12345'])->assertOk();
    }

    public function test_akun_nonaktif_dengan_id_karyawan_ditolak(): void
    {
        User::factory()->inactive()->create(['email' => null, 'employee_id' => 'UJI-003', 'password' => 'Rahasia12345']);

        $this->postJson('/api/auth/login', ['email' => 'UJI-003', 'password' => 'Rahasia12345'])->assertStatus(403);
    }

    public function test_admin_masuk_ke_dasbor_dengan_id_karyawan(): void
    {
        User::factory()->admin()->create(['email' => null, 'employee_id' => 'UJI-001', 'password' => 'Sandi-Uji-A1']);

        $this->post('/masuk', ['email' => 'UJI-001', 'password' => 'Sandi-Uji-A1'])->assertRedirect('/admin');
        $this->get('/admin/pengguna')->assertOk()->assertSee('UJI-001');
    }

    public function test_web_menolak_sandi_salah_dengan_pesan_indonesia(): void
    {
        User::factory()->admin()->create(['email' => null, 'employee_id' => 'UJI-001', 'password' => 'Sandi-Uji-A1']);

        $this->from('/masuk')->post('/masuk', ['email' => 'UJI-001', 'password' => 'salah'])
            ->assertRedirect('/masuk')
            ->assertSessionHasErrors(['email' => 'Email/ID Karyawan atau kata sandi salah, atau akun dinonaktifkan.']);
        $this->assertGuest();
    }

    public function test_admin_membuat_akun_tanpa_email_asal_id_karyawan_terisi(): void
    {
        $admin = User::factory()->admin()->create();

        $payload = ['name' => 'Karyawan Baru', 'phone' => '081234567890', 'role' => 'technician', 'is_active' => 1, 'password' => 'KataSandi12345', 'password_confirmation' => 'KataSandi12345'];

        $this->actingAs($admin)->post('/admin/pengguna', $payload + ['employee_id' => 'UJI-200'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['employee_id' => 'UJI-200', 'email' => null]);

        // Dua akun tanpa email tidak bentrok pada indeks unik.
        $this->actingAs($admin)->post('/admin/pengguna', array_replace($payload, ['name' => 'Karyawan Dua']) + ['employee_id' => 'UJI-201'])->assertSessionHasNoErrors();
        $this->assertSame(2, User::whereNull('email')->count());

        // Email dan ID sama-sama kosong ditolak.
        $this->actingAs($admin)->post('/admin/pengguna', $payload)->assertSessionHasErrors(['email', 'employee_id']);
        // ID Karyawan tidak boleh berisi @ (agar tidak ambigu dengan email).
        $this->actingAs($admin)->post('/admin/pengguna', $payload + ['employee_id' => 'a@b'])->assertSessionHasErrors('employee_id');
    }
}
