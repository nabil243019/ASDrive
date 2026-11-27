<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use Carbon\Carbon;
use Carbon\CarbonImmutable;

/**
 * Data untuk Kalender Jadwal admin: jumlah agenda per tanggal dan rincian per tanggal.
 *
 * Peminjaman hanya punya TANGGAL AMBIL. Pesanan tampil pada tanggal ambilnya; kendaraan yang sedang
 * digunakan (belum dikembalikan) tampil di setiap tanggal sejak tanggal ambil sampai hari ini.
 *
 * "Agenda aktif" = pesanan yang masih berjalan sebagai jadwal: menunggu persetujuan, disetujui,
 * dan sedang digunakan. Begitu pesanan selesai, dibatalkan, atau ditolak, ia keluar
 * dari hitungan sehingga angka di kalender berkurang/hilang mengikuti data nyata (termasuk data
 * dari aplikasi teknisi). Pesanan menunggu persetujuan selalu dihitung di sini, terlepas dari
 * pengaturan "menunggu persetujuan memblokir jadwal" (itu hanya mengatur bentrok jadwal).
 */
class BookingCalendarService
{
    /** Status yang dihitung sebagai agenda aktif. */
    public const ACTIVE = [
        BookingStatus::Pending,
        BookingStatus::Approved,
        BookingStatus::InUse,
    ];

    /** Status riwayat yang hanya muncul di rincian tanggal (tidak dihitung di angka). */
    public const HISTORY = [
        BookingStatus::Completed,
        BookingStatus::Cancelled,
        BookingStatus::Rejected,
    ];

    /** Batas baris riwayat per tanggal agar halaman tetap ringan. */
    private const HISTORY_LIMIT = 50;

    /**
     * Rentang tanggal yang ditampilkan kisi bulan (Senin–Minggu), termasuk hari bulan sebelum/sesudahnya.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function gridRange(CarbonImmutable $month): array
    {
        $first = $month->startOfMonth();
        $last = $month->endOfMonth()->startOfDay();

        return [
            $first->startOfWeek(Carbon::MONDAY),
            $last->endOfWeek(Carbon::SUNDAY)->startOfDay(),
        ];
    }

    /**
     * Jumlah agenda aktif per tanggal untuk seluruh kisi bulan.
     *
     * @return array<string, array{total: int, pending: int}> hanya tanggal yang punya agenda
     */
    public function daySummary(CarbonImmutable $month, ?int $vehicleId = null): array
    {
        [$from, $to] = $this->gridRange($month);
        $rangeEnd = $to->addDay(); // eksklusif

        $bookings = $this->activeQuery($vehicleId)
            ->where('pickup_date', '<', $rangeEnd->toDateString())
            ->where(fn ($q) => $q->where('status', BookingStatus::InUse->value)->orWhere('pickup_date', '>=', $from->toDateString()))
            ->get(['id', 'status', 'pickup_date']);

        $days = [];
        foreach ($bookings as $b) {
            $pending = $b->status === BookingStatus::Pending;
            foreach ($this->daysCovered($b, $from, $to) as $key) {
                $days[$key] ??= ['total' => 0, 'pending' => 0];
                $days[$key]['total']++;
                if ($pending) {
                    $days[$key]['pending']++;
                }
            }
        }
        ksort($days);

        return $days;
    }

    /**
     * Rincian satu tanggal: agenda aktif + riwayat (selesai/dibatalkan/ditolak) pada tanggal itu.
     *
     * @return array<string, mixed>
     */
    public function dayDetail(CarbonImmutable $day, ?int $vehicleId = null): array
    {
        $start = $day->startOfDay();
        $end = $start->addDay();

        $active = $this->activeQuery($vehicleId)
            ->with('user:id,name,phone')
            ->where(function ($q) use ($start) {
                $q->whereDate('pickup_date', $start->toDateString());
                // Kendaraan yang belum dikembalikan tampil di setiap hari sejak tanggal ambil sampai hari ini.
                if ($start->lte(CarbonImmutable::today())) {
                    $q->orWhere(fn ($w) => $w->where('status', BookingStatus::InUse->value)->where('pickup_date', '<', $start->toDateString()));
                }
            })
            ->orderBy('pickup_date')->orderBy('id')
            ->get();

        $history = Booking::query()
            ->with('user:id,name,phone')
            ->whereIn('status', array_map(fn (BookingStatus $s) => $s->value, self::HISTORY))
            ->when($vehicleId, fn ($q) => $q->where('vehicle_id', $vehicleId))
            ->whereDate('pickup_date', $start->toDateString())
            ->orderBy('id')
            ->limit(self::HISTORY_LIMIT)
            ->get();

        $pending = $active->where('status', BookingStatus::Pending)->count();

        return [
            'date' => $start->toDateString(),
            'label' => $this->dateLabel($start),
            'total' => $active->count(),
            'pending' => $pending,
            'active' => $active->map(fn (Booking $b) => $this->row($b, $start, $end))->values()->all(),
            'history' => $history->map(fn (Booking $b) => $this->row($b, $start, $end))->values()->all(),
        ];
    }

    private function activeQuery(?int $vehicleId)
    {
        return Booking::query()
            ->whereIn('status', array_map(fn (BookingStatus $s) => $s->value, self::ACTIVE))
            ->when($vehicleId, fn ($q) => $q->where('vehicle_id', $vehicleId));
    }

    /**
     * Tanggal (Y-m-d) yang disentuh pesanan di dalam rentang kisi: tanggal ambil; untuk kendaraan yang
     * sedang digunakan, juga setiap hari sesudahnya sampai hari ini (belum dikembalikan).
     *
     * @return array<int, string>
     */
    private function daysCovered(Booking $b, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $first = CarbonImmutable::instance($b->pickup_date)->startOfDay();
        $last = $b->status === BookingStatus::InUse ? CarbonImmutable::today()->max($first) : $first;
        if ($first->lt($from)) {
            $first = $from;
        }
        if ($last->gt($to)) {
            $last = $to;
        }

        $keys = [];
        for ($d = $first; $d->lte($last); $d = $d->addDay()) {
            $keys[] = $d->toDateString();
        }

        return $keys;
    }

    /** @return array<string, mixed> */
    private function row(Booking $b, CarbonImmutable $dayStart, CarbonImmutable $dayEnd): array
    {
        $pickup = CarbonImmutable::instance($b->pickup_date)->startOfDay();
        $startsToday = $pickup->equalTo($dayStart);

        $role = $startsToday ? 'ambil' : 'berlangsung';

        return [
            'id' => $b->id,
            'status' => $b->status->value,
            'status_label' => $b->status->label(),
            'status_color' => $b->status->color(),
            'plate' => $b->plate_snapshot,
            'vehicle' => $b->vehicle_name_snapshot,
            'user' => $b->user?->name,
            'phone' => $b->contact_phone ?: $b->user?->phone,
            'pickup_date' => $pickup->format('d/m/Y'),
            'role' => $role,
            'role_label' => $role === 'ambil' ? 'Tanggal ambil' : 'Belum dikembalikan (sejak '.$pickup->format('d/m/Y').')',
            'destination' => $b->destination,
            'purpose' => $b->purpose,
            'url' => route('admin.bookings.show', $b),
        ];
    }

    private function dateLabel(CarbonImmutable $d): string
    {
        $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        return $hari[$d->dayOfWeek].', '.$d->day.' '.$bulan[$d->month].' '.$d->year;
    }
}
