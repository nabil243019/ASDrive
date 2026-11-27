<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use App\Models\Vehicle;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * Konkurensi NYATA: banyak proses PHP terpisah memesan kendaraan yang sama pada saat bersamaan.
 * Hanya berjalan pada MySQL/MariaDB (SQLite mengabaikan kunci baris), yaitu bila
 * DB_CONNECTION=mysql dan DB_DATABASE=<basis data uji kosong> diset saat menjalankan PHPUnit.
 *
 * Aturan ASDrive: satu kendaraan hanya boleh punya SATU peminjaman aktif, apa pun tanggal ambilnya.
 */
class BookingConcurrencyTest extends TestCase
{
    protected function setUp(): void
    {
        if (! in_array(env('DB_CONNECTION'), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('Tes konkurensi memerlukan MySQL/MariaDB (set DB_CONNECTION=mysql).');
        }
        parent::setUp();
        $this->artisan('migrate:fresh', ['--force' => true]);
    }

    protected function tearDown(): void
    {
        if (in_array(env('DB_CONNECTION'), ['mysql', 'mariadb'], true)) {
            $this->artisan('migrate:fresh', ['--force' => true]);
        }
        parent::tearDown();
    }

    /** @param  array<int, string>  $dates tanggal ambil, satu proses per tanggal
     *  @return array<int, array<string, mixed>> */
    private function race(int $vehicleId, array $dates, array $userIds): array
    {
        $start = microtime(true) + 3.0;
        $procs = [];
        foreach ($dates as $i => $date) {
            $p = new Process([PHP_BINARY, base_path('tests/Support/book_worker.php'), (string) $userIds[$i % count($userIds)], (string) $vehicleId, $date, (string) $start], base_path(), [
                'DB_CONNECTION' => env('DB_CONNECTION'), 'DB_HOST' => env('DB_HOST'), 'DB_PORT' => env('DB_PORT'),
                'DB_DATABASE' => env('DB_DATABASE'), 'DB_USERNAME' => env('DB_USERNAME'), 'DB_PASSWORD' => env('DB_PASSWORD'),
                'APP_ENV' => 'testing', 'APP_KEY' => env('APP_KEY'), 'APP_TIMEZONE' => 'Asia/Jakarta', 'CACHE_STORE' => 'array',
                'QUEUE_CONNECTION' => 'sync', 'MAIL_MAILER' => 'array', 'SESSION_DRIVER' => 'array',
            ]);
            $p->setTimeout(60);
            $p->start();
            $procs[] = $p;
        }

        $out = [];
        foreach ($procs as $p) {
            $p->wait();
            $line = trim($p->getOutput());
            $out[] = json_decode(collect(explode("\n", $line))->last() ?: '{}', true) ?: ['ok' => false, 'error' => 'tanpa keluaran: '.$p->getErrorOutput()];
        }

        return $out;
    }

    public function test_dua_belas_proses_memesan_kendaraan_yang_sama_hanya_satu_berhasil(): void
    {
        $vehicle = Vehicle::factory()->create();
        $users = User::factory()->count(6)->create()->pluck('id')->all();
        $d = now()->addDays(5)->format('Y-m-d');

        $results = $this->race($vehicle->id, array_fill(0, 12, $d), $users);

        $this->assertSame(1, collect($results)->where('ok', true)->count(), 'Tepat satu pemesanan boleh berhasil. Hasil: '.json_encode($results));
        $this->assertSame(1, Booking::where('vehicle_id', $vehicle->id)->count());
        $this->assertSame(11, collect($results)->where('class', 'BookingException')->count(), 'Sisanya ditolak dengan pesan kendaraan terpakai (bukan galat basis data): '.json_encode($results));
    }

    public function test_tanggal_ambil_berbeda_tetap_hanya_satu_peminjaman_aktif(): void
    {
        $vehicle = Vehicle::factory()->create();
        $users = User::factory()->count(4)->create()->pluck('id')->all();
        $dates = [now()->addDays(2)->format('Y-m-d'), now()->addDays(3)->format('Y-m-d'), now()->addDays(4)->format('Y-m-d'), now()->addDays(5)->format('Y-m-d')];

        $results = $this->race($vehicle->id, $dates, $users);

        $this->assertEmpty(collect($results)->where('ok', false)->whereNotIn('class', ['BookingException'])->all(), json_encode($results));
        $this->assertSame(1, Booking::where('vehicle_id', $vehicle->id)->count(), 'Tanpa tanggal kembali, kendaraan hanya boleh punya satu peminjaman aktif.');
    }

    public function test_kendaraan_berbeda_tidak_saling_memblokir(): void
    {
        $v1 = Vehicle::factory()->create();
        $v2 = Vehicle::factory()->create();
        $users = User::factory()->count(2)->create()->pluck('id')->all();
        $d = now()->addDays(7)->format('Y-m-d');

        $a = $this->race($v1->id, [$d], [$users[0]]);
        $b = $this->race($v2->id, [$d], [$users[1]]);

        $this->assertTrue($a[0]['ok'] && $b[0]['ok']);
    }
}
