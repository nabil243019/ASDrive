<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\VehicleStatus;
use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\User;
use App\Models\Vehicle;
use App\Support\Settings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Seluruh aturan bisnis peminjaman kendaraan berada di sini sehingga dipakai
 * bersama oleh API (aplikasi mobile) dan dasbor admin.
 *
 * Aturan ASDrive (revisi 21 Nov 2026):
 *  - Peminjam hanya mengisi TANGGAL AMBIL. Tidak ada tanggal/jam kembali.
 *  - Kendaraan dianggap terpakai sejak pesanan diajukan sampai DIKEMBALIKAN (scan QR + foto odometer).
 *  - Satu kendaraan hanya boleh punya satu peminjaman aktif (menunggu/disetujui/sedang digunakan).
 *
 * Pencegahan pemesanan ganda:
 *  1. Pembuatan/persetujuan/penggantian kendaraan berjalan dalam transaksi basis data.
 *  2. Baris kendaraan dikunci (SELECT ... FOR UPDATE) sehingga permintaan bersamaan untuk kendaraan
 *     yang sama diproses satu per satu.
 *  3. Pemeriksaan peminjaman aktif dilakukan SETELAH kunci didapat, sehingga permintaan kedua
 *     selalu melihat hasil permintaan pertama.
 */
class BookingService
{
    public function __construct(
        private AuditLogger $audit,
        private NotificationService $notifications,
        private GeoService $geo,
        private DestinationService $destinations,
    ) {}

    /* ------------------------------------------------------------------ */
    /* Ketersediaan                                                        */
    /* ------------------------------------------------------------------ */

    /** Peminjaman aktif (belum dikembalikan) yang sedang menahan kendaraan, bila ada. */
    public function holdingBooking(int $vehicleId, ?int $ignoreId = null, bool $lock = false): ?Booking
    {
        return Booking::query()
            ->with(['user:id,name', 'checkout'])
            ->where('vehicle_id', $vehicleId)
            ->blocking()
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->orderByRaw("case status when 'in_use' then 0 when 'approved' then 1 else 2 end")
            ->orderBy('id')
            ->when($lock, fn ($q) => $q->lockForUpdate())
            ->first();
    }

    /** Kendaraan yang boleh dipinjam sekarang: beroperasi dan tidak ditahan peminjaman aktif. */
    public function availableVehicles()
    {
        $held = Booking::query()->blocking()->pluck('vehicle_id');

        return Vehicle::query()->bookable()->whereNotIn('id', $held)->orderBy('brand')->orderBy('model')->get();
    }

    /** @return array<string, mixed> */
    public function vehicleSummary(Vehicle $v): array
    {
        return (new \App\Http\Resources\VehicleResource($v))->resolve(request());
    }

    /**
     * Keterangan peminjaman aktif untuk kartu kendaraan: siapa, sejak tanggal berapa, status.
     * Nama peminjam ditampilkan kepada seluruh pengguna terautentikasi (permintaan bisnis).
     *
     * @return array<string, mixed>|null
     */
    public function currentBookingInfo(?Booking $b, ?int $viewerId = null): ?array
    {
        if (! $b) {
            return null;
        }

        $inUse = $b->status === BookingStatus::InUse;
        $since = $inUse && $b->checkout?->picked_up_at ? $b->checkout->picked_up_at : $b->pickup_date;
        $who = $b->user?->name ?? 'pengguna lain';
        $date = $this->formatDate($since);

        $note = match (true) {
            $inUse => "Dipakai {$who} sejak {$date}, belum dikembalikan.",
            $b->status === BookingStatus::Pending => "Diajukan {$who} untuk diambil {$date} (menunggu persetujuan).",
            default => "Dipesan {$who} untuk diambil {$date}.",
        };

        return [
            'booking_id' => $b->id,
            'user' => $who,
            'is_mine' => $viewerId !== null && $b->user_id === $viewerId,
            'status' => $b->status->value,
            'status_label' => $b->status->label(),
            'since_date' => $since->format('Y-m-d'),
            'since_label' => $date,
            'picked_up_at' => $b->checkout?->picked_up_at?->format('Y-m-d H:i:s'),
            'destination' => $b->destination,
            'note' => $note,
        ];
    }

    /**
     * Semua kendaraan + keterangan ketersediaan (sumber kartu kendaraan berwarna di aplikasi dan formulir admin).
     * is_available: true hanya bila beroperasi dan tidak ditahan peminjaman aktif.
     *
     * @return array<int, array<string, mixed>>
     */
    public function vehicleOverview(?int $viewerId = null): array
    {
        $vehicles = Vehicle::query()->withLiveFlags()
            ->where('status', '!=', VehicleStatus::Inactive->value)
            ->orderBy('brand')->orderBy('model')->get();

        $holding = Booking::query()->with(['user:id,name', 'checkout'])->blocking()
            ->whereIn('vehicle_id', $vehicles->pluck('id'))
            ->orderByRaw("case status when 'in_use' then 0 when 'approved' then 1 else 2 end")
            ->orderBy('id')->get()->groupBy('vehicle_id');

        return $vehicles->map(function (Vehicle $v) use ($holding, $viewerId) {
            $info = $this->currentBookingInfo($holding->get($v->id)?->first(), $viewerId);
            $maintenance = $v->status !== VehicleStatus::Available;

            return $this->vehicleSummary($v) + [
                'is_available' => ! $maintenance && $info === null,
                'unavailable_reason' => $maintenance ? 'maintenance' : ($info ? ($info['status'] === 'in_use' ? 'in_use' : 'reserved') : null),
                'unavailable_note' => $maintenance ? 'Sedang dalam perawatan.' : ($info['note'] ?? null),
                'current_booking' => $info,
            ];
        })->all();
    }

    /* ------------------------------------------------------------------ */
    /* Pembuatan & perubahan                                               */
    /* ------------------------------------------------------------------ */

    public function create(User $requester, array $data): Booking
    {
        $pickup = $this->parsePickupDate($data['pickup_date'] ?? null);
        $this->assertPickupDate($pickup);

        // Titik awal selalu kantor (tidak dapat diubah klien).
        $office = Settings::office();
        unset($data['start_location'], $data['start_lat'], $data['start_lng']);
        $data['start_location'] = $office['address'] !== '' ? $office['address'] : $office['name'];
        if ($office['lat'] !== null && $office['lng'] !== null) {
            $data['start_lat'] = $office['lat'];
            $data['start_lng'] = $office['lng'];
        }

        // Rute dihitung server (bukan angka dari klien) dan di luar transaksi agar kunci tidak menunggu jaringan.
        $data = $this->withRoute($data);

        $booking = DB::transaction(function () use ($requester, $data, $pickup) {
            // Kunci baris kendaraan agar permintaan bersamaan diproses berurutan.
            $vehicle = Vehicle::query()->whereKey($data['vehicle_id'])->lockForUpdate()->first();

            if (! $vehicle) {
                throw new BookingException('Kendaraan yang dipilih tidak terdaftar. Hubungi administrator untuk mendaftarkannya.');
            }

            if ($vehicle->status !== VehicleStatus::Available) {
                throw new BookingException('Kendaraan sedang tidak dapat dipinjam (dalam perawatan atau nonaktif).');
            }

            $this->assertNotHeld($vehicle->id);

            $booking = new Booking(collect($data)->except(['pickup_date'])->all());
            $booking->pickup_date = $pickup;
            // Atribut sensitif ditetapkan di server, tidak pernah dari input pengguna.
            $booking->user_id = $requester->id;
            $booking->vehicle_id = $vehicle->id;
            $booking->status = BookingStatus::Pending;
            $booking->vehicle_name_snapshot = $vehicle->name;
            $booking->plate_snapshot = $vehicle->license_plate;
            $booking->save();

            $this->recordHistory($booking, null, BookingStatus::Pending, $requester, 'Pesanan dibuat.');
            $this->audit->log('booking.created', $booking, null, $this->snapshot($booking), $requester);

            $this->notifications->notifyAdmins(
                'booking_created',
                'Permintaan peminjaman baru',
                "{$requester->name} mengajukan {$vehicle->display_name} untuk diambil {$this->formatDate($pickup)}.",
                ['booking_id' => $booking->id],
            );

            return $booking->load(['vehicle', 'user']);
        }, 3);

        // Dicatat di luar transaksi: kegagalan pencatatan tidak boleh menggagalkan pesanan.
        $this->destinations->remember($requester, (string) $booking->destination, $booking->dest_lat, $booking->dest_lng);

        return $booking;
    }

    /** @param  array<string, mixed>  $data */
    private function withRoute(array $data): array
    {
        unset($data['route_distance_km'], $data['route_duration_min'], $data['route_polyline'], $data['route_provider']);
        $data['round_trip'] = (bool) ($data['round_trip'] ?? false);

        foreach (['start_lat', 'start_lng', 'dest_lat', 'dest_lng'] as $k) {
            if (! isset($data[$k])) {
                return $data;
            }
        }

        try {
            $r = $this->geo->route((float) $data['start_lat'], (float) $data['start_lng'], (float) $data['dest_lat'], (float) $data['dest_lng']);
            $data['route_distance_km'] = $r['distance_km'];
            $data['route_duration_min'] = $r['duration_min'];
            $data['route_polyline'] = $r['polyline'];
            $data['route_provider'] = $r['provider'];
        } catch (\App\Services\Geo\GeoException) {
            // Pesanan tetap dapat dibuat; jarak rute kosong karena layanan rute tak tersedia.
        }

        return $data;
    }

    public function approve(Booking $booking, User $admin): Booking
    {
        return DB::transaction(function () use ($booking, $admin) {
            $b = $this->lockBooking($booking);
            $this->assertStatus($b, [BookingStatus::Pending], 'Hanya pesanan "Menunggu Persetujuan" yang dapat disetujui.');

            $vehicle = Vehicle::query()->whereKey($b->vehicle_id)->lockForUpdate()->firstOrFail();

            if ($vehicle->status !== VehicleStatus::Available) {
                throw new BookingException('Kendaraan sedang tidak dapat dipinjam (dalam perawatan atau nonaktif).');
            }

            $this->assertNotHeld($vehicle->id, $b->id);

            $b->status = BookingStatus::Approved;
            $b->approved_by = $admin->id;
            $b->decided_at = now();
            $b->rejection_reason = null;
            $b->save();

            $this->recordHistory($b, BookingStatus::Pending, BookingStatus::Approved, $admin, 'Pesanan disetujui.');
            $this->audit->log('booking.approved', $b, ['status' => 'pending'], ['status' => 'approved'], $admin);
            $this->notifications->notify(
                $b->user_id,
                'booking_approved',
                'Peminjaman disetujui',
                "Peminjaman {$b->vehicle_name_snapshot} ({$b->plate_snapshot}) untuk diambil {$this->formatDate($b->pickup_date)} telah disetujui.",
                ['booking_id' => $b->id],
            );

            return $b->load(['vehicle', 'user']);
        });
    }

    public function reject(Booking $booking, User $admin, string $reason): Booking
    {
        return DB::transaction(function () use ($booking, $admin, $reason) {
            $b = $this->lockBooking($booking);
            $this->assertStatus($b, [BookingStatus::Pending], 'Hanya pesanan "Menunggu Persetujuan" yang dapat ditolak.');

            $b->status = BookingStatus::Rejected;
            $b->approved_by = $admin->id;
            $b->decided_at = now();
            $b->finished_at = now();
            $b->rejection_reason = $reason;
            $b->save();

            $this->recordHistory($b, BookingStatus::Pending, BookingStatus::Rejected, $admin, $reason);
            $this->audit->log('booking.rejected', $b, ['status' => 'pending'], ['status' => 'rejected', 'reason' => $reason], $admin);
            $this->notifications->notify(
                $b->user_id,
                'booking_rejected',
                'Peminjaman ditolak',
                "Peminjaman {$b->vehicle_name_snapshot} ({$b->plate_snapshot}) ditolak. Alasan: {$reason}",
                ['booking_id' => $b->id],
            );

            return $b->load(['vehicle', 'user']);
        });
    }

    public function cancel(Booking $booking, User $actor, ?string $reason = null): Booking
    {
        return DB::transaction(function () use ($booking, $actor, $reason) {
            $b = $this->lockBooking($booking);

            if (! $actor->isAdmin() && $b->user_id !== $actor->id) {
                throw new BookingException('Anda tidak dapat membatalkan pesanan milik pengguna lain.', 'forbidden', 403);
            }

            $this->assertStatus(
                $b,
                [BookingStatus::Pending, BookingStatus::Approved],
                'Pesanan ini tidak dapat dibatalkan karena statusnya "'.$b->status->label().'".'
            );

            $from = $b->status;
            $b->status = BookingStatus::Cancelled;
            $b->cancelled_at = now();
            $b->finished_at = now();
            $b->cancel_reason = $reason;
            $b->save();

            $this->recordHistory($b, $from, BookingStatus::Cancelled, $actor, $reason ?: 'Pesanan dibatalkan.');
            $this->audit->log('booking.cancelled', $b, ['status' => $from->value], ['status' => 'cancelled', 'reason' => $reason], $actor);

            if ($actor->isAdmin() && $b->user_id !== $actor->id) {
                $this->notifications->notify($b->user_id, 'booking_cancelled', 'Peminjaman dibatalkan administrator',
                    "Peminjaman {$b->vehicle_name_snapshot} ({$b->plate_snapshot}) dibatalkan.".($reason ? " Alasan: {$reason}" : ''), ['booking_id' => $b->id]);
            } else {
                $this->notifications->notifyAdmins('booking_cancelled', 'Peminjaman dibatalkan karyawan',
                    "{$b->user->name} membatalkan peminjaman {$b->vehicle_name_snapshot} ({$b->plate_snapshot}).", ['booking_id' => $b->id]);
            }

            return $b->load(['vehicle', 'user']);
        });
    }

    /** Admin mengubah tanggal ambil pesanan yang belum berjalan. */
    public function reschedule(Booking $booking, User $admin, Carbon $pickupDate): Booking
    {
        $pickupDate = $pickupDate->copy()->startOfDay();

        return DB::transaction(function () use ($booking, $admin, $pickupDate) {
            $b = $this->lockBooking($booking);
            $this->assertStatus($b, [BookingStatus::Pending, BookingStatus::Approved], 'Hanya pesanan yang belum berjalan yang dapat diubah tanggalnya.');
            $this->assertPickupDate($pickupDate);

            $old = $b->pickup_date->format('Y-m-d');
            $b->pickup_date = $pickupDate;
            $b->save();

            $this->recordHistory($b, $b->status, $b->status, $admin, 'Tanggal ambil diubah administrator dari '.$this->formatDate(Carbon::parse($old)).' menjadi '.$this->formatDate($pickupDate).'.');
            $this->audit->log('booking.rescheduled', $b, ['pickup_date' => $old], ['pickup_date' => $pickupDate->format('Y-m-d')], $admin);
            $this->notifications->notify($b->user_id, 'booking_rescheduled', 'Tanggal ambil diubah',
                'Tanggal ambil peminjaman Anda diubah menjadi '.$this->formatDate($pickupDate).'.', ['booking_id' => $b->id]);

            return $b->load(['vehicle', 'user']);
        });
    }

    /** Admin mengganti kendaraan pada pesanan yang belum berjalan (mis. kendaraan rusak/perawatan). */
    public function changeVehicle(Booking $booking, User $admin, int $newVehicleId): Booking
    {
        return DB::transaction(function () use ($booking, $admin, $newVehicleId) {
            $b = $this->lockBooking($booking);
            $this->assertStatus($b, [BookingStatus::Pending, BookingStatus::Approved], 'Kendaraan hanya dapat diganti pada pesanan yang belum berjalan.');

            if ($newVehicleId === $b->vehicle_id) {
                throw new BookingException('Pilih kendaraan yang berbeda dari kendaraan saat ini.');
            }

            // Kunci kedua kendaraan dengan urutan id tetap agar tidak terjadi deadlock antar-proses.
            $locked = Vehicle::query()->whereIn('id', [$b->vehicle_id, $newVehicleId])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $new = $locked->get($newVehicleId);
            if (! $new) {
                throw new BookingException('Kendaraan pengganti tidak terdaftar.');
            }
            if ($new->status !== VehicleStatus::Available) {
                throw new BookingException('Kendaraan pengganti sedang tidak dapat dipinjam (dalam perawatan atau nonaktif).');
            }
            $this->assertNotHeld($new->id, $b->id);

            $old = ['vehicle_id' => $b->vehicle_id, 'vehicle' => $b->vehicle_name_snapshot, 'plate' => $b->plate_snapshot];
            $b->vehicle_id = $new->id;
            $b->vehicle_name_snapshot = $new->name;
            $b->plate_snapshot = $new->license_plate;
            $b->save();

            $this->recordHistory($b, $b->status, $b->status, $admin, "Kendaraan diganti dari {$old['vehicle']} ({$old['plate']}) menjadi {$new->name} ({$new->license_plate}).");
            $this->audit->log('booking.vehicle_changed', $b, $old, ['vehicle_id' => $new->id, 'vehicle' => $new->name, 'plate' => $new->license_plate], $admin);
            $this->notifications->notify($b->user_id, 'booking_vehicle_changed', 'Kendaraan peminjaman diganti',
                "Kendaraan peminjaman Anda diganti menjadi {$new->name} ({$new->license_plate}) untuk diambil {$this->formatDate($b->pickup_date)}.", ['booking_id' => $b->id]);

            return $b->load(['vehicle', 'user']);
        }, 3);
    }

    /* ------------------------------------------------------------------ */
    /* Tugas terjadwal                                                     */
    /* ------------------------------------------------------------------ */

    /**
     * Pesanan yang tidak diambil sampai tanggal ambilnya lewat dibatalkan otomatis, agar kendaraan
     * tidak tertahan selamanya oleh pesanan yang ditinggalkan.
     */
    public function expireNoShows(): int
    {
        $count = 0;

        Booking::query()
            ->whereIn('status', [BookingStatus::Pending->value, BookingStatus::Approved->value])
            ->whereDate('pickup_date', '<', today())
            ->whereDoesntHave('checkout')
            ->get()
            ->each(function (Booking $b) use (&$count) {
                DB::transaction(function () use ($b, &$count) {
                    $locked = $this->lockBooking($b);
                    if (! in_array($locked->status, [BookingStatus::Pending, BookingStatus::Approved], true)) {
                        return;
                    }
                    $from = $locked->status;
                    $reason = $from === BookingStatus::Pending
                        ? 'Tidak disetujui sampai tanggal ambil terlewat (dibatalkan otomatis).'
                        : 'Kendaraan tidak diambil sampai tanggal ambil terlewat (dibatalkan otomatis).';
                    $locked->status = BookingStatus::Cancelled;
                    $locked->cancelled_at = now();
                    $locked->finished_at = now();
                    $locked->cancel_reason = $reason;
                    $locked->save();

                    $this->recordHistory($locked, $from, BookingStatus::Cancelled, null, $reason);
                    $this->audit->log('booking.expired', $locked, ['status' => $from->value], ['status' => 'cancelled', 'reason' => $reason], null);
                    $this->notifications->notify($locked->user_id, 'booking_cancelled', 'Peminjaman dibatalkan otomatis',
                        "Peminjaman {$locked->vehicle_name_snapshot} ({$locked->plate_snapshot}) dibatalkan karena {$reason}", ['booking_id' => $locked->id], "expired:{$locked->id}");
                    $count++;
                });
            });

        return $count;
    }

    /* ------------------------------------------------------------------ */
    /* Utilitas                                                            */
    /* ------------------------------------------------------------------ */

    public function recordHistory(Booking $booking, ?BookingStatus $from, BookingStatus $to, ?User $by, ?string $note = null): void
    {
        BookingStatusHistory::create([
            'booking_id' => $booking->id,
            'from_status' => $from?->value,
            'to_status' => $to->value,
            'changed_by' => $by?->id,
            'note' => $note,
        ]);
    }

    private function parsePickupDate(mixed $value): Carbon
    {
        try {
            return Carbon::createFromFormat('Y-m-d', substr((string) $value, 0, 10))->startOfDay();
        } catch (\Throwable) {
            throw new BookingException('Tanggal ambil tidak valid.');
        }
    }

    public function assertPickupDate(Carbon $pickup): void
    {
        if ($pickup->lt(today())) {
            throw new BookingException('Tanggal ambil tidak boleh di masa lalu.');
        }

        $max = Settings::int('booking.max_advance_days');
        if ($max > 0 && $pickup->gt(today()->addDays($max))) {
            throw new BookingException("Tanggal ambil paling jauh {$max} hari dari hari ini.");
        }
    }

    /** Dipanggil di dalam transaksi setelah baris kendaraan dikunci. */
    private function assertNotHeld(int $vehicleId, ?int $ignoreId = null): void
    {
        $held = $this->holdingBooking($vehicleId, $ignoreId, lock: true);
        if (! $held) {
            return;
        }

        $who = $held->user?->name ?? 'pengguna lain';
        $msg = match ($held->status) {
            BookingStatus::InUse => "Kendaraan sedang dipakai {$who} sejak ".$this->formatDate($held->checkout?->picked_up_at ?? $held->pickup_date).' dan belum dikembalikan. Pilih kendaraan lain.',
            BookingStatus::Pending => "Kendaraan sudah diajukan {$who} untuk diambil ".$this->formatDate($held->pickup_date).' (menunggu persetujuan). Pilih kendaraan lain.',
            default => "Kendaraan sudah dipesan {$who} untuk diambil ".$this->formatDate($held->pickup_date).'. Pilih kendaraan lain.',
        };

        throw BookingException::conflict($msg);
    }

    private function lockBooking(Booking $booking): Booking
    {
        return Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
    }

    /** @param  array<int, BookingStatus>  $allowed */
    private function assertStatus(Booking $booking, array $allowed, string $message): void
    {
        if (! in_array($booking->status, $allowed, true)) {
            throw BookingException::invalidState($message);
        }
    }

    private function snapshot(Booking $b): array
    {
        return [
            'vehicle_id' => $b->vehicle_id,
            'user_id' => $b->user_id,
            'pickup_date' => $b->pickup_date->format('Y-m-d'),
            'status' => $b->status->value,
        ];
    }

    public function formatDate(Carbon $date): string
    {
        return $date->translatedFormat('j M Y');
    }
}
