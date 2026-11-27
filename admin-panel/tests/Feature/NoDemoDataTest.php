<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

/** Jaminan: instalasi baru tanpa kendaraan/data contoh; satu-satunya data awal adalah akun karyawan dari CSV. */
class NoDemoDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_migrasi_saja_membuat_basis_data_kosong(): void
    {
        foreach (['users', 'vehicles', 'bookings', 'trip_tracks', 'trip_alerts'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
    }

    public function test_seeder_hanya_memuat_akun_karyawan_dari_csv_tanpa_data_lain(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 18);
        $this->assertSame(3, User::where('role', 'admin')->count());
        $this->assertSame(15, User::where('role', 'technician')->count());
        foreach (['vehicles', 'bookings', 'trip_tracks', 'trip_alerts', 'booking_status_histories'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }

        $putri = User::where('employee_id', 'UAS-26-037')->firstOrFail();
        $this->assertSame('Putri Aulia Rahma', $putri->name);
        $this->assertSame('0895411085522', $putri->phone);
        $this->assertTrue($putri->isAdmin());
        $this->assertTrue($putri->is_active);
        $this->assertNull($putri->email);

        // Kata sandi dibaca dari CSV (bukan ditulis di tes) dan harus tersimpan sebagai hash.
        $baris = collect(file(database_path(DatabaseSeeder::BERKAS), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES))
            ->map(fn ($l) => str_getcsv($l))->first(fn ($r) => ($r[2] ?? '') === 'UAS-26-037');
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check($baris[4], $putri->password));
        $this->assertNotSame($baris[4], $putri->password);
        $this->assertSame('technician', User::where('employee_id', 'UAS-26-000')->first()->role->value);
    }

    public function test_seeder_dapat_diulang_tanpa_menggandakan_akun(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 18);
    }

    public function test_tidak_ada_seeder_atau_perintah_demo(): void
    {
        $this->assertFileDoesNotExist(database_path('seeders/DemoSeeder.php'));
        $this->assertFileDoesNotExist(database_path('seeders/AdminUserSeeder.php'));
        $this->assertArrayNotHasKey('gps:mock-setup', Artisan::all());
        $this->assertArrayHasKey('asdrive:buat-admin', Artisan::all());
    }

    public function test_buat_admin_lewat_perintah_dengan_sandi_kuat(): void
    {
        $this->artisan('asdrive:buat-admin', ['--nama' => 'Admin Utama', '--email' => 'admin@asnet.co.id'])
            ->expectsQuestion('Kata sandi (min. 12 karakter, huruf besar+kecil, angka, simbol)', 'Sandi!Kuat#2026')
            ->expectsQuestion('Ulangi kata sandi', 'Sandi!Kuat#2026')
            ->assertSuccessful();

        $u = User::where('email', 'admin@asnet.co.id')->firstOrFail();
        $this->assertTrue($u->isAdmin());
        $this->assertTrue($u->is_active);
        $this->assertSame('approved', $u->approval_status);
        $this->assertNotNull($u->email_verified_at);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('Sandi!Kuat#2026', $u->password));
    }

    public function test_buat_admin_menolak_sandi_lemah(): void
    {
        $this->artisan('asdrive:buat-admin', ['--nama' => 'Admin Utama', '--email' => 'admin@asnet.co.id'])
            ->expectsQuestion('Kata sandi (min. 12 karakter, huruf besar+kecil, angka, simbol)', 'lemah123')
            ->expectsQuestion('Ulangi kata sandi', 'lemah123')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }
}
