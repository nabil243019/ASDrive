<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;

/** Ekspor dibaca ulang dengan pembaca XLSX independen untuk membuktikan berkasnya valid dan isinya benar. */
class ReportExportTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{sheets: array<string, array<int, array<int, mixed>>>, bytes: string} */
    private function download(string $url, User $admin): array
    {
        $res = $this->actingAs($admin)->get($url);
        $res->assertOk();
        $this->assertSame('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', $res->headers->get('Content-Type'));
        $this->assertStringContainsString('.xlsx', $res->headers->get('Content-Disposition'));

        $path = $res->baseResponse->getFile()->getPathname();
        $bytes = file_get_contents($path);
        $this->assertSame('PK', substr($bytes, 0, 2), 'XLSX adalah arsip ZIP');

        $copy = tempnam(sys_get_temp_dir(), 'rd').'.xlsx';
        copy($path, $copy);
        $reader = new Reader;
        $reader->open($copy);
        $sheets = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            $rows = [];
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = array_map(fn ($c) => $c->getValue(), $row->getCells());
            }
            $sheets[$sheet->getName()] = $rows;
        }
        $reader->close();
        @unlink($copy);

        return ['sheets' => $sheets, 'bytes' => $bytes];
    }

    public function test_ekspor_xlsx_asli_berisi_data_yang_sama_dengan_database(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin Uji']);
        $v = Vehicle::factory()->create(['license_plate' => 'B 1234 XYZ']);
        $u = User::factory()->create(['name' => 'Budi Teknisi']);
        Booking::factory()->for($v)->for($u)->status(BookingStatus::Approved)->create();
        Booking::factory()->for($v)->for($u)->status(BookingStatus::Cancelled)->create(['pickup_date' => today()->addDays(9)->toDateString()]);

        $out = $this->download('/admin/laporan/ekspor?type=riwayat', $admin);

        $this->assertArrayHasKey('Riwayat Peminjaman', $out['sheets']);
        $rows = $out['sheets']['Riwayat Peminjaman'];
        $this->assertSame('ID Pesanan', $rows[0][0]);
        $this->assertCount(3, $rows, 'Judul + 2 pesanan');
        $this->assertSame('Budi Teknisi', $rows[1][1]);
        $this->assertSame('B 1234 XYZ', $rows[1][3]);
        $this->assertArrayHasKey('Ringkasan', $out['sheets']);
        $this->assertSame('Admin Uji', collect($out['sheets']['Ringkasan'])->firstWhere(0, 'Dibuat oleh')[1]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'report.exported']);
    }

    public function test_filter_status_diterapkan_dan_jumlah_baris_cocok_dengan_tampilan(): void
    {
        $admin = User::factory()->admin()->create();
        Booking::factory()->count(3)->status(BookingStatus::Cancelled)->create();
        Booking::factory()->count(2)->status(BookingStatus::Approved)->create();

        $out = $this->download('/admin/laporan/ekspor?type=pembatalan', $admin);
        $this->assertCount(1 + 3, $out['sheets']['Pembatalan & Penolakan']);

        $out = $this->download('/admin/laporan/ekspor?type=riwayat&status=approved', $admin);
        $this->assertCount(1 + 2, $out['sheets']['Riwayat Peminjaman']);
    }

    public function test_teks_berawalan_rumus_tidak_menjadi_rumus(): void
    {
        $admin = User::factory()->admin()->create();
        $u = User::factory()->create(['name' => '=HYPERLINK("http://jahat.example","klik")']);
        Booking::factory()->for($u)->create();

        $out = $this->download('/admin/laporan/ekspor?type=riwayat', $admin);

        $this->assertSame('=HYPERLINK("http://jahat.example","klik")', $out['sheets']['Riwayat Peminjaman'][1][1]);
        // Pastikan di XML tersimpan sebagai string, bukan <f> (formula).
        $tmp = tempnam(sys_get_temp_dir(), 'z').'.xlsx';
        file_put_contents($tmp, $out['bytes']);
        $zip = new \ZipArchive;
        $zip->open($tmp);
        $xml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($tmp);
        $this->assertStringNotContainsString('<f>', $xml);
    }

    public function test_semua_jenis_laporan_dapat_diekspor_dan_teknisi_tidak_boleh(): void
    {
        $admin = User::factory()->admin()->create();
        Booking::factory()->status(BookingStatus::Completed)->create();
        foreach (['riwayat', 'penggunaan', 'pengembalian', 'pembatalan'] as $t) {
            $out = $this->download("/admin/laporan/ekspor?type=$t", $admin);
            $this->assertNotEmpty($out['sheets']);
        }
        $this->actingAs(User::factory()->create())->get('/admin/laporan/ekspor')->assertForbidden();
    }
}
