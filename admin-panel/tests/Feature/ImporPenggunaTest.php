<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ImporPenggunaTest extends TestCase
{
    use RefreshDatabase;

    private string $csv = '';

    protected function tearDown(): void
    {
        if ($this->csv !== '' && is_file($this->csv)) {
            @unlink($this->csv);
        }
        parent::tearDown();
    }

    private function csv(string $body): string
    {
        $this->csv = tempnam(sys_get_temp_dir(), 'impor-').'.csv';
        file_put_contents($this->csv, $body);

        return $this->csv;
    }

    private const VALID = "nama,telepon,id_karyawan,peran,kata_sandi,email\n"
        ."Admin Uji,(+62)812-3456-7890,UJI-001,Admin,Sandi-Uji-A1,\n"
        ."Karyawan Uji,081200000002,UJI-002,User,Sandi-Uji-B2,\n";

    public function test_ganti_semua_menghapus_akun_lama_dan_membuat_akun_dari_csv(): void
    {
        $old = User::factory()->count(2)->create();
        $vehicle = Vehicle::factory()->create();
        $this->assertDatabaseCount('users', 2);

        $this->artisan('asdrive:impor-pengguna', ['berkas' => $this->csv(self::VALID), '--ganti-semua' => true, '--ya' => true])->assertSuccessful();

        $this->assertDatabaseCount('users', 2);
        $this->assertDatabaseMissing('users', ['id' => $old[0]->id]);
        $this->assertDatabaseHas('vehicles', ['id' => $vehicle->id]);
        $putri = User::where('employee_id', 'UJI-001')->firstOrFail();
        $this->assertNull($putri->email);
        $this->assertSame('081234567890', $putri->phone);
        $this->assertSame('admin', $putri->role->value);
        $this->assertTrue(Hash::check('Sandi-Uji-A1', $putri->password));
        $this->assertTrue(Hash::check('Sandi-Uji-B2', User::where('employee_id', 'UJI-002')->firstOrFail()->password));
        $this->assertSame('technician', User::where('employee_id', 'UJI-002')->firstOrFail()->role->value);
    }

    public function test_mode_uji_tidak_mengubah_apa_pun(): void
    {
        User::factory()->count(2)->create();

        $this->artisan('asdrive:impor-pengguna', ['berkas' => $this->csv(self::VALID), '--ganti-semua' => true, '--uji' => true])->assertSuccessful();

        $this->assertDatabaseCount('users', 2);
        $this->assertDatabaseMissing('users', ['employee_id' => 'UJI-001']);
    }

    public function test_csv_salah_membatalkan_semuanya_tanpa_menghapus_akun_lama(): void
    {
        User::factory()->count(2)->create();
        $bad = "nama,telepon,id_karyawan,peran,kata_sandi,email\n"
            ."Putri,081234567890,UAS-1,Admin,Rahasia123,\n"
            ."Dua,081234567891,UAS-1,User,Rahasia123,\n"      // ID kembar
            .",081234567892,UAS-3,User,Rahasia123,\n"          // nama kosong
            ."Empat,081234567893,UAS-4,Bos,Rahasia123,\n";     // peran tidak dikenal

        $this->artisan('asdrive:impor-pengguna', ['berkas' => $this->csv($bad), '--ganti-semua' => true, '--ya' => true])->assertFailed();

        $this->assertDatabaseCount('users', 2);
    }

    public function test_ganti_semua_ditolak_bila_csv_tanpa_admin(): void
    {
        User::factory()->admin()->create();
        $noAdmin = "nama,telepon,id_karyawan,peran,kata_sandi\nBudi,081234567890,UAS-9,User,Rahasia123\n";

        $this->artisan('asdrive:impor-pengguna', ['berkas' => $this->csv($noAdmin), '--ganti-semua' => true, '--ya' => true])->assertFailed();

        $this->assertSame(1, User::where('role', 'admin')->count());
    }

    public function test_pemisah_titik_koma_dan_mode_tambah_melewati_yang_sudah_ada(): void
    {
        $semi = "nama;telepon;id_karyawan;peran;kata_sandi\nPutri;081234567890;UAS-1;Admin;Rahasia123\nBudi;081234567891;UAS-2;User;Rahasia123\n";
        $this->artisan('asdrive:impor-pengguna', ['berkas' => $this->csv($semi)])->assertSuccessful();
        $this->assertDatabaseCount('users', 2);

        $this->artisan('asdrive:impor-pengguna', ['berkas' => $this->csv($semi)])->assertSuccessful();
        $this->assertDatabaseCount('users', 2);
    }
}
