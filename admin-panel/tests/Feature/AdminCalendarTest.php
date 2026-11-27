<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use App\Models\Vehicle;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Kalender Jadwal admin: angka agenda per tanggal, rincian per tanggal, dan sinkron dengan data aplikasi teknisi. */
class AdminCalendarTest extends TestCase
{
    use RefreshDatabase;

    private const MONTH = '2030-06';

    protected function setUp(): void
    {
        parent::setUp();
        \Illuminate\Support\Facades\Http::fake(['*' => \Illuminate\Support\Facades\Http::response(['code' => 'Ok', 'routes' => [['distance' => 1000, 'duration' => 100, 'geometry' => '_p~iF~ps|U_ulLnnqC_mqNvxq`@']]])]);
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function make(Vehicle $v, string $date, BookingStatus $status = BookingStatus::Approved, ?User $user = null): Booking
    {
        return Booking::factory()->for($v)->for($user ?? User::factory()->create())
            ->on($date)->status($status)->create();
    }

    private function data(array $q = []): \Illuminate\Testing\TestResponse
    {
        return $this->getJson('/admin/peminjaman/kalender/data?'.http_build_query(array_merge(['month' => self::MONTH], $q)));
    }

    public function test_halaman_kalender_tampil_dalam_bahasa_indonesia(): void
    {
        $this->actingAs($this->admin())->get('/admin/peminjaman/kalender')
            ->assertOk()
            ->assertSee('Kalender Jadwal Kendaraan')
            ->assertSee('Kembali ke kalender')
            ->assertSee('js/admin-calendar.js', false);
    }

    public function test_hanya_admin_boleh_membaca_data_kalender(): void
    {
        $this->getJson('/admin/peminjaman/kalender/data?month='.self::MONTH)->assertUnauthorized();
        $this->actingAs(User::factory()->technician()->create())->getJson('/admin/peminjaman/kalender/data?month='.self::MONTH)->assertForbidden();
    }

    public function test_tanggal_kosong_tidak_punya_angka(): void
    {
        $this->actingAs($this->admin());
        $res = $this->data()->assertOk();
        $this->assertSame([], (array) $res->json('days'));
        $this->assertNull($res->json('detail'));
    }

    public function test_angka_per_tanggal_menghitung_semua_agenda_aktif(): void
    {
        $this->actingAs($this->admin());
        $a = Vehicle::factory()->create();
        $b = Vehicle::factory()->create();
        $c = Vehicle::factory()->create();

        $this->make($a, '2030-06-20');
        $this->make($b, '2030-06-20', BookingStatus::Pending);
        $this->make($c, '2030-06-22', BookingStatus::InUse);

        $days = (array) $this->data()->assertOk()->json('days');
        $this->assertSame(['total' => 2, 'pending' => 1], $days['2030-06-20']);
        $this->assertSame(['total' => 1, 'pending' => 0], $days['2030-06-22']);
        $this->assertArrayNotHasKey('2030-06-21', $days);
    }

    public function test_pesanan_hanya_tampil_pada_tanggal_ambil_tanpa_tanggal_kembali(): void
    {
        $this->actingAs($this->admin());
        $this->make(Vehicle::factory()->create(), '2030-06-10');

        $days = (array) $this->data()->json('days');
        $this->assertSame(['2030-06-10'], array_keys($days));
    }

    public function test_kendaraan_yang_belum_dikembalikan_tampil_setiap_hari_sejak_tanggal_ambil_sampai_hari_ini(): void
    {
        $this->actingAs($this->admin());
        $since = today()->subDays(3);
        $this->make(Vehicle::factory()->create(), $since->toDateString(), BookingStatus::InUse);

        foreach ([0, 1, 2, 3] as $i) {
            $d = $since->copy()->addDays($i);
            $detail = $this->data(['month' => $d->format('Y-m'), 'date' => $d->toDateString()])->assertOk()->json('detail');
            $this->assertSame(1, $detail['total'], 'Hari '.$d->toDateString());
            $this->assertSame($i === 0 ? 'ambil' : 'berlangsung', $detail['active'][0]['role']);
        }
        $besok = today()->addDay();
        $this->assertSame(0, $this->data(['month' => $besok->format('Y-m'), 'date' => $besok->toDateString()])->json('detail.total'));
        $sebelum = $since->copy()->subDay();
        $this->assertSame(0, $this->data(['month' => $sebelum->format('Y-m'), 'date' => $sebelum->toDateString()])->json('detail.total'));

        $this->assertSame(1, $this->data(['month' => today()->format('Y-m')])->json('days.'.today()->toDateString().'.total'));
    }

    public function test_selesai_dibatalkan_ditolak_tidak_dihitung(): void
    {
        $this->actingAs($this->admin());
        $v = Vehicle::factory()->create();
        $this->make($v, '2030-06-20', BookingStatus::Completed);
        $this->make($v, '2030-06-20', BookingStatus::Cancelled);
        $this->make($v, '2030-06-20', BookingStatus::Rejected);

        $this->assertSame([], (array) $this->data()->json('days'));
    }

    public function test_pesanan_menunggu_tetap_dihitung_walau_tidak_memblokir_jadwal(): void
    {
        Settings::set('booking.pending_blocks_schedule', false);
        $this->actingAs($this->admin());
        $this->make(Vehicle::factory()->create(), '2030-06-20', BookingStatus::Pending);

        $this->assertSame(['total' => 1, 'pending' => 1], (array) $this->data()->json('days.2030-06-20'));
    }

    public function test_filter_kendaraan(): void
    {
        $this->actingAs($this->admin());
        $a = Vehicle::factory()->create();
        $b = Vehicle::factory()->create();
        $this->make($a, '2030-06-20');
        $this->make($b, '2030-06-20');
        $this->make($b, '2030-06-21');

        $this->assertSame(1, $this->data(['vehicle_id' => $a->id])->json('days.2030-06-20.total'));
        $this->assertArrayNotHasKey('2030-06-21', (array) $this->data(['vehicle_id' => $a->id])->json('days'));
        $this->assertSame(1, $this->data(['vehicle_id' => $b->id])->json('days.2030-06-20.total'));
        $this->assertSame(1, $this->data(['vehicle_id' => $b->id])->json('days.2030-06-21.total'));
        $this->assertSame(2, $this->data()->json('days.2030-06-20.total'));
    }

    public function test_kisi_mencakup_hari_bulan_sebelum_dan_sesudahnya(): void
    {
        $this->actingAs($this->admin());
        // 2030-06: 1 Juni = Sabtu, 30 Juni = Minggu. Kisi: 27 Mei (Senin) s.d. 30 Juni (Minggu).
        $this->make(Vehicle::factory()->create(), '2030-05-28');

        $res = $this->data()->assertOk();
        $this->assertSame('2030-05-27', $res->json('from'));
        $this->assertSame('2030-06-30', $res->json('to'));
        $this->assertSame(1, $res->json('days.2030-05-28.total'));
    }

    public function test_rincian_tanggal_berisi_agenda_dan_riwayat(): void
    {
        $this->actingAs($this->admin());
        $andi = User::factory()->create(['name' => 'Andi Teknisi']);
        $this->make(Vehicle::factory()->create(), '2030-06-20', BookingStatus::Approved, $andi);
        $this->make(Vehicle::factory()->create(), '2030-06-20', BookingStatus::Completed);

        $detail = $this->data(['date' => '2030-06-20'])->assertOk()->json('detail');
        $this->assertSame('2030-06-20', $detail['date']);
        $this->assertSame('Kamis, 20 Juni 2030', $detail['label']);
        $this->assertSame(1, $detail['total']);
        $this->assertCount(1, $detail['active']);
        $this->assertCount(1, $detail['history']);
        $this->assertSame('Andi Teknisi', $detail['active'][0]['user']);
        $this->assertSame('ambil', $detail['active'][0]['role']);
        $this->assertSame('Tanggal ambil', $detail['active'][0]['role_label']);
        $this->assertSame('Disetujui', $detail['active'][0]['status_label']);
        $this->assertSame('Selesai', $detail['history'][0]['status_label']);
        $this->assertStringContainsString('/admin/peminjaman/', $detail['active'][0]['url']);
        $this->assertArrayNotHasKey('return_at', $detail['active'][0]);
    }

    /** Pesanan dari aplikasi disimpan lewat objek tanggal (di SQLite menjadi "Y-m-d 00:00:00"); rincian tetap harus muncul. */
    public function test_rincian_tanggal_tetap_muncul_untuk_pesanan_yang_disimpan_lewat_objek_tanggal(): void
    {
        $this->actingAs($this->admin());
        $v = Vehicle::factory()->create();
        $b = $this->make($v, '2030-06-10');
        \Illuminate\Support\Facades\DB::table('bookings')->where('id', $b->id)->update(['pickup_date' => '2030-06-10 00:00:00']);

        $this->data(['date' => '2030-06-10'])->assertOk()
            ->assertJsonPath('detail.total', 1)
            ->assertJsonPath('days.2030-06-10.total', 1);
    }

    public function test_tanggal_tanpa_data_mengembalikan_rincian_kosong(): void
    {
        $this->actingAs($this->admin());
        $detail = $this->data(['date' => '2030-06-05'])->assertOk()->json('detail');
        $this->assertSame(0, $detail['total']);
        $this->assertSame([], $detail['active']);
        $this->assertSame([], $detail['history']);
    }

    public function test_validasi_parameter_dalam_bahasa_indonesia(): void
    {
        $this->actingAs($this->admin());
        $this->getJson('/admin/peminjaman/kalender/data')->assertStatus(422)->assertJsonValidationErrors('month');
        $this->getJson('/admin/peminjaman/kalender/data?month=2030-13')->assertStatus(422)
            ->assertJsonPath('errors.month.0', 'Format bulan tidak valid (gunakan TTTT-BB, contoh 2026-10).');
        $this->data(['date' => '30/06/2030'])->assertStatus(422)->assertJsonValidationErrors('date');
        $this->data(['vehicle_id' => 999999])->assertStatus(422)->assertJsonValidationErrors('vehicle_id');
    }

    public function test_respons_tidak_di_cache(): void
    {
        $this->actingAs($this->admin());
        $this->assertStringContainsString('no-store', $this->data()->headers->get('Cache-Control'));
    }

    /** Alur nyata: pengajuan dari aplikasi teknisi muncul di kalender, lalu hilang saat ditolak/dibatalkan. */
    public function test_angka_mengikuti_pengajuan_dari_aplikasi_teknisi(): void
    {
        $v = Vehicle::factory()->create();
        $tek = User::factory()->technician()->create();
        $day = now()->addDays(10);
        $month = $day->format('Y-m');
        $date = $day->format('Y-m-d');

        Sanctum::actingAs($tek);
        $id = $this->postJson('/api/bookings', [
            'vehicle_id' => $v->id, 'pickup_date' => $date,
            'destination' => 'B', 'purpose' => 'Uji', 'dest_lat' => -7.3, 'dest_lng' => 112.8,
        ])->assertCreated()->json('data.id');

        $admin = $this->admin();
        $this->app['auth']->forgetGuards();
        $count = fn () => $this->actingAs($admin)->getJson('/admin/peminjaman/kalender/data?month='.$month)->json("days.$date");

        // Pengajuan baru: terhitung dan ditandai menunggu persetujuan.
        $this->assertSame(['total' => 1, 'pending' => 1], $count());

        // Admin menyetujui: tetap terhitung, tidak lagi "menunggu".
        $this->actingAs($admin)->post("/admin/peminjaman/$id/setujui")->assertRedirect();
        $this->assertSame(['total' => 1, 'pending' => 0], $count());

        // Teknisi membatalkan dari aplikasi: angka hilang.
        $this->app['auth']->forgetGuards();
        Sanctum::actingAs($tek);
        $this->postJson("/api/bookings/$id/cancel", ['reason' => 'Batal'])->assertOk();
        $this->app['auth']->forgetGuards();
        $this->assertNull($count());
    }

    public function test_angka_hilang_saat_peminjaman_selesai(): void
    {
        $admin = $this->admin();
        $b = $this->make(Vehicle::factory()->create(), '2030-06-20', BookingStatus::InUse);
        $this->actingAs($admin);
        $this->assertSame(1, $this->data()->json('days.2030-06-20.total'));

        $b->forceFill(['status' => BookingStatus::Completed])->save();

        $this->assertArrayNotHasKey('2030-06-20', (array) $this->data()->json('days'));
        // Rincian tetap menyimpannya sebagai riwayat.
        $this->assertCount(1, $this->data(['date' => '2030-06-20'])->json('detail.history'));
    }
}
