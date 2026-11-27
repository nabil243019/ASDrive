<?php

namespace Tests\Feature;

use App\Mail\PasswordResetMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private function tokenFor(User $u): string
    {
        return Password::broker()->createToken($u);
    }

    public function test_respons_sama_untuk_email_terdaftar_dan_tidak_terdaftar(): void
    {
        Mail::fake();
        $u = User::factory()->create(['email' => 'ada@contoh.co.id']);

        $a = $this->postJson('/api/auth/forgot-password', ['email' => 'ada@contoh.co.id']);
        $b = $this->postJson('/api/auth/forgot-password', ['email' => 'tidakada@contoh.co.id']);

        $a->assertOk();
        $b->assertOk();
        $this->assertSame($a->json('message'), $b->json('message'));
        Mail::assertSent(PasswordResetMail::class, 1);
    }

    public function test_akun_nonaktif_tidak_dikirimi_email(): void
    {
        Mail::fake();
        User::factory()->inactive()->create(['email' => 'off@contoh.co.id']);
        $this->postJson('/api/auth/forgot-password', ['email' => 'off@contoh.co.id'])->assertOk();
        Mail::assertNothingSent();
    }

    public function test_email_berisi_tautan_dengan_token_yang_valid_dan_token_di_database_di_hash(): void
    {
        Mail::fake();
        $u = User::factory()->create();
        $this->postJson('/api/auth/forgot-password', ['email' => $u->email])->assertOk();

        Mail::assertSent(PasswordResetMail::class, function ($m) use ($u) {
            preg_match('#/atur-ulang-sandi/([^?]+)\?email=#', $m->tautan, $mm);
            $token = $mm[1] ?? '';
            $stored = DB::table('password_reset_tokens')->where('email', $u->email)->value('token');

            return $token !== '' && $stored !== $token && Password::broker()->tokenExists($u, $token) && $m->menit === 60;
        });
    }

    public function test_reset_via_api_mengubah_sandi_mencabut_token_dan_token_sekali_pakai(): void
    {
        $u = User::factory()->create(['password' => 'SandiLama123']);
        $u->createToken('hp-lama');
        $token = $this->tokenFor($u);

        $this->postJson('/api/auth/reset-password', ['email' => $u->email, 'token' => $token, 'password' => 'SandiBaru456', 'password_confirmation' => 'SandiBaru456'])
            ->assertOk();

        $this->assertSame(0, $u->tokens()->count(), 'Semua sesi API lama harus dicabut');
        $this->postJson('/api/auth/login', ['email' => $u->email, 'password' => 'SandiBaru456'])->assertOk();
        $this->postJson('/api/auth/login', ['email' => $u->email, 'password' => 'SandiLama123'])->assertStatus(422);

        // Token tidak dapat dipakai dua kali.
        $this->postJson('/api/auth/reset-password', ['email' => $u->email, 'token' => $token, 'password' => 'LainLagi789', 'password_confirmation' => 'LainLagi789'])
            ->assertStatus(422);
    }

    public function test_token_salah_atau_kedaluwarsa_ditolak(): void
    {
        $u = User::factory()->create();
        $payload = ['email' => $u->email, 'token' => 'salah', 'password' => 'SandiBaru456', 'password_confirmation' => 'SandiBaru456'];
        $this->postJson('/api/auth/reset-password', $payload)->assertStatus(422);

        $token = $this->tokenFor($u);
        DB::table('password_reset_tokens')->where('email', $u->email)->update(['created_at' => now()->subMinutes(61)]);
        $this->postJson('/api/auth/reset-password', ['token' => $token] + $payload)->assertStatus(422);
    }

    public function test_sandi_lemah_atau_konfirmasi_beda_ditolak(): void
    {
        $u = User::factory()->create();
        $t = $this->tokenFor($u);
        $this->postJson('/api/auth/reset-password', ['email' => $u->email, 'token' => $t, 'password' => 'pendek', 'password_confirmation' => 'pendek'])->assertStatus(422);
        $this->postJson('/api/auth/reset-password', ['email' => $u->email, 'token' => $t, 'password' => 'SandiBaru456', 'password_confirmation' => 'beda1234'])->assertStatus(422);
    }

    public function test_alur_web_halaman_dan_reset(): void
    {
        Mail::fake();
        $u = User::factory()->create();

        $this->get('/lupa-sandi')->assertOk()->assertSee('Lupa Kata Sandi');
        $this->post('/lupa-sandi', ['email' => $u->email])->assertSessionHas('success');

        $token = $this->tokenFor($u);
        $this->get("/atur-ulang-sandi/$token?email=".urlencode($u->email))->assertOk()->assertSee('Simpan Kata Sandi');
        $this->post('/atur-ulang-sandi', ['token' => $token, 'email' => $u->email, 'password' => 'SandiBaru456', 'password_confirmation' => 'SandiBaru456'])
            ->assertRedirect(route('login'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.password_reset']);
    }

    public function test_permintaan_reset_dibatasi_laju(): void
    {
        Mail::fake();
        $codes = [];
        for ($i = 0; $i < 7; $i++) {
            $codes[] = $this->postJson('/api/auth/forgot-password', ['email' => 'x@contoh.co.id'])->status();
        }
        $this->assertContains(429, $codes);
    }

    public function test_ganti_sandi_di_aplikasi_mencabut_sesi_lain(): void
    {
        $u = User::factory()->create(['password' => 'SandiLama123']);
        $other = $u->createToken('lain');
        $cur = $u->createToken('ini')->plainTextToken;

        $this->withToken($cur)->postJson('/api/profile/password', ['current_password' => 'salah', 'password' => 'SandiBaru456', 'password_confirmation' => 'SandiBaru456'])->assertStatus(422);
        $this->withToken($cur)->postJson('/api/profile/password', ['current_password' => 'SandiLama123', 'password' => 'SandiBaru456', 'password_confirmation' => 'SandiBaru456'])->assertOk();
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $other->accessToken->id]);
        $this->assertSame(1, $u->tokens()->count());
    }
}
