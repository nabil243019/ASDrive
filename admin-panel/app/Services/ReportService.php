<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use Closure;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Laporan: riwayat peminjaman, penggunaan kendaraan, verifikasi QR pengembalian,
 * dan pembatalan/penolakan. Seluruhnya dibaca dari baris ringkasan, sehingga tetap lengkap
 * walau foto dan jejak lokasi lama sudah dihapus oleh retensi. Dipakai tampilan web, API, dan ekspor CSV.
 */
class ReportService
{
    public const TYPES = [
        'riwayat' => 'Riwayat Peminjaman',
        'penggunaan' => 'Penggunaan Kendaraan & Jarak Tempuh',
        'pengembalian' => 'Verifikasi Pengembalian (QR Kantor)',
        'pembatalan' => 'Pembatalan & Penolakan',
    ];

    /** @return array<int, string> */
    public function headings(string $type): array
    {
        return match ($type) {
            'penggunaan' => ['Kendaraan', 'Nomor Polisi', 'Jumlah Perjalanan', 'Total Jarak Tempuh (km)'],
            'pembatalan' => ['ID Pesanan', 'Karyawan', 'Kendaraan', 'Nomor Polisi', 'Tanggal Ambil', 'Status', 'Alasan', 'Diproses Pada'],
            'pengembalian' => ['ID Pesanan', 'Karyawan', 'Kendaraan', 'Nomor Polisi', 'Pengambilan Aktual', 'Pengembalian Aktual', 'QR Kantor', 'Waktu Scan QR', 'Jarak Ponsel ke Kantor (m)', 'Lokasi Scan', 'Status'],
            default => ['ID Pesanan', 'Karyawan', 'Kendaraan', 'Nomor Polisi', 'Tujuan', 'Tanggal Ambil', 'Pengambilan Aktual', 'Pengembalian Aktual', 'Odometer Awal (km)', 'Odometer Akhir (km)', 'Jarak Tempuh (km)', 'Jarak Rute (km)', 'Pulang-Pergi', 'Verifikasi QR Kantor', 'Jumlah Ganti Tujuan', 'Status'],
        };
    }

    public function normalizeType(?string $type): string
    {
        return array_key_exists((string) $type, self::TYPES) ? $type : 'riwayat';
    }

    /** @param  array<string, mixed>  $filters */
    public function paginate(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        $type = $this->normalizeType($filters['type'] ?? null);
        $paginator = $this->builder($type, $filters)->paginate($perPage)->withQueryString();
        $map = $this->mapper($type);
        $paginator->setCollection($paginator->getCollection()->map($map));

        return $paginator;
    }

    /**
     * Seluruh baris untuk ekspor (diproses per potongan agar hemat memori).
     *
     * @param  array<string, mixed>  $filters
     * @return \Generator<int, array<int, mixed>>
     */
    public function export(array $filters): \Generator
    {
        $type = $this->normalizeType($filters['type'] ?? null);
        $map = $this->mapper($type);

        foreach ($this->builder($type, $filters)->lazy(500) as $row) {
            yield $map($row);
        }
    }

    /** @param  array<string, mixed>  $filters */
    private function builder(string $type, array $filters): Builder
    {
        if ($type === 'penggunaan') {
            return $this->usageBuilder($filters);
        }

        $query = Booking::query()
            ->with(['user:id,name', 'vehicle:id,brand,model,license_plate', 'checkout', 'checkin'])
            ->withCount('destinationChanges')
            ->orderByDesc('pickup_date')
            ->orderByDesc('id');

        $this->applyCommonFilters($query, $filters);

        match ($type) {
            'pengembalian' => $query->where('status', BookingStatus::Completed->value),
            'pembatalan' => $query->whereIn('status', [BookingStatus::Cancelled->value, BookingStatus::Rejected->value]),
            default => null,
        };

        return $query;
    }

    private function usageBuilder(array $filters): Builder
    {
        $query = Booking::query()
            ->join('vehicles', 'vehicles.id', '=', 'bookings.vehicle_id')
            ->leftJoin('vehicle_checkins as ci', 'ci.booking_id', '=', 'bookings.id')
            ->where('bookings.status', BookingStatus::Completed->value)
            ->groupBy('vehicles.id', 'vehicles.brand', 'vehicles.model', 'vehicles.license_plate')
            ->selectRaw('vehicles.brand as v_brand, vehicles.model as v_model, vehicles.license_plate as v_plate,'
                .' COUNT(bookings.id) as total_trips,'
                .' COALESCE(SUM(ci.distance_km), 0) as total_km')
            ->orderByDesc('total_km');

        if (! empty($filters['vehicle_id'])) {
            $query->where('bookings.vehicle_id', $filters['vehicle_id']);
        }
        if (! empty($filters['user_id'])) {
            $query->where('bookings.user_id', $filters['user_id']);
        }
        $this->applyDates($query, $filters, 'bookings.pickup_date');

        return $query;
    }

    private function applyCommonFilters(Builder $query, array $filters): void
    {
        if (! empty($filters['vehicle_id'])) {
            $query->where('vehicle_id', $filters['vehicle_id']);
        }
        if (! empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }
        if (! empty($filters['status']) && BookingStatus::tryFrom($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        $this->applyDates($query, $filters, 'pickup_date');
    }

    private function applyDates(Builder $query, array $filters, string $column): void
    {
        if (! empty($filters['date_from'])) {
            $query->whereDate($column, '>=', Carbon::parse($filters['date_from'])->toDateString());
        }
        if (! empty($filters['date_to'])) {
            $query->whereDate($column, '<=', Carbon::parse($filters['date_to'])->toDateString());
        }
    }

    private function mapper(string $type): Closure
    {
        $fmt = fn ($d) => $d ? $d->format('d/m/Y H:i') : '';
        $day = fn ($d) => $d ? $d->format('d/m/Y') : '';
        $qr = fn (Booking $b) => $b->checkin === null ? '' : ($b->checkin->qr_verified_at ? 'Terverifikasi' : 'Tidak ada (data sebelum fitur QR)');

        return match ($type) {
            'penggunaan' => fn ($r) => [
                trim($r->v_brand.' '.$r->v_model),
                $r->v_plate,
                (int) $r->total_trips,
                round((float) $r->total_km, 1),
            ],
            'pembatalan' => fn (Booking $b) => [
                $b->id, $b->user?->name, $b->vehicle_name_snapshot, $b->plate_snapshot,
                $day($b->pickup_date), $b->status->label(),
                $b->status === BookingStatus::Rejected ? $b->rejection_reason : $b->cancel_reason,
                $fmt($b->status === BookingStatus::Rejected ? $b->decided_at : $b->cancelled_at),
            ],
            'pengembalian' => fn (Booking $b) => [
                $b->id, $b->user?->name, $b->vehicle_name_snapshot, $b->plate_snapshot,
                $fmt($b->checkout?->picked_up_at), $fmt($b->checkin?->returned_at),
                $qr($b), $fmt($b->checkin?->qr_verified_at),
                $b->checkin?->qr_distance_m ?? '',
                $b->checkin === null || $b->checkin->qr_location_ok === null ? '' : ($b->checkin->qr_location_ok ? 'Di kantor' : 'Di luar radius kantor'),
                $b->status->label(),
            ],
            default => fn (Booking $b) => [
                $b->id, $b->user?->name, $b->vehicle_name_snapshot, $b->plate_snapshot,
                $b->destination, $day($b->pickup_date),
                $fmt($b->checkout?->picked_up_at), $fmt($b->checkin?->returned_at),
                $b->checkout?->odometer_start, $b->checkin?->odometer_end, $b->checkin?->distance_km,
                $b->route_distance_km === null ? '' : round((float) $b->route_distance_km * ($b->round_trip ? 2 : 1), 1),
                $b->round_trip ? 'Ya' : 'Tidak',
                $qr($b),
                (int) ($b->destination_changes_count ?? 0),
                $b->status->label(),
            ],
        };
    }
}
