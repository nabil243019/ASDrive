<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\PhotoType;
use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\User;
use App\Models\VehicleCheckin;
use App\Models\VehicleCheckout;
use App\Models\VehiclePhoto;
use App\Services\Tracking\TripTrackingService;
use App\Support\Geo\Geo;
use App\Support\Settings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Prosedur pengambilan (check-out) dan pengembalian (check-in) kendaraan.
 *
 * Pengambilan: foto odometer (wajib, harus jernih).
 * Pengembalian (revisi 21 Nov 2026): foto odometer + WAJIB memindai QR di pos satpam kantor. QR membuktikan
 * kendaraan benar-benar sudah dikembalikan di kantor; posisi ponsel saat memindai ikut dicatat untuk admin.
 */
class InspectionService
{
    public function __construct(
        private BookingService $bookings,
        private AuditLogger $audit,
        private NotificationService $notifications,
        private ImageQualityService $quality,
        private TripTrackingService $tracking,
    ) {}

    public function checkout(Booking $booking, User $actor, UploadedFile $odometerPhoto): VehicleCheckout
    {
        $this->quality->assertClear($odometerPhoto, 'Foto odometer');

        $stored = [];
        try {
            return DB::transaction(function () use ($booking, $actor, $odometerPhoto, &$stored) {
                $b = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

                if ($b->status !== BookingStatus::Approved) {
                    throw BookingException::invalidState('Pengambilan hanya dapat dilakukan untuk pesanan berstatus "Disetujui".');
                }
                if ($b->user_id !== $actor->id) {
                    throw new BookingException('Hanya peminjam yang dapat melakukan pengambilan kendaraan.', 'forbidden', 403);
                }
                if ($b->pickup_date->gt(today())) {
                    throw new BookingException('Kendaraan belum dapat diambil. Tanggal ambil Anda: '.$this->bookings->formatDate($b->pickup_date).'.');
                }
                if ($b->checkout()->exists()) {
                    throw BookingException::invalidState('Pengambilan untuk pesanan ini sudah tercatat.');
                }

                // Kendaraan masih dipakai peminjaman lain (mis. belum dikembalikan)?
                $stillOut = Booking::query()
                    ->where('vehicle_id', $b->vehicle_id)
                    ->where('id', '!=', $b->id)
                    ->where('status', BookingStatus::InUse->value)
                    ->exists();
                if ($stillOut) {
                    throw BookingException::conflict('Kendaraan ini belum dikembalikan oleh peminjam sebelumnya. Hubungi administrator.');
                }

                $checkout = VehicleCheckout::create([
                    'booking_id' => $b->id,
                    'performed_by' => $actor->id,
                    'picked_up_at' => now(),
                ]);

                $this->storePhoto($odometerPhoto, $b, 'checkout', PhotoType::OdometerStart, $actor, $checkout->id, null, $stored);

                $b->status = BookingStatus::InUse;
                $b->save();

                // Pelacakan perjalanan dibuka; peminjam diminta menyalakan lokasi di aplikasi.
                $this->tracking->open($b);

                $this->bookings->recordHistory($b, BookingStatus::Approved, BookingStatus::InUse, $actor, 'Kendaraan diambil (foto odometer tercatat).');
                $this->audit->log('vehicle.checkout', $b, null, ['odometer_photo' => true], $actor);

                $this->notifications->notifyAdmins('vehicle_checkout', 'Kendaraan diambil',
                    "{$actor->name} mengambil {$b->vehicle_name_snapshot} ({$b->plate_snapshot}). Foto odometer berangkat sudah diunggah.", ['booking_id' => $b->id]);

                return $checkout->load('photos');
            });
        } catch (Throwable $e) {
            $this->deleteStored($stored);
            throw $e;
        }
    }

    /**
     * Pengembalian: foto odometer + QR pos satpam.
     *
     * @param  string  $qrToken  isi QR yang dipindai (token rahasia atau "ASDRIVE-KEMBALI:<token>")
     */
    public function checkin(Booking $booking, User $actor, UploadedFile $odometerPhoto, string $qrToken, ?float $lat = null, ?float $lng = null): VehicleCheckin
    {
        $this->assertQr($qrToken);
        $this->quality->assertClear($odometerPhoto, 'Foto odometer');
        [$distance, $locationOk] = $this->officeDistance($lat, $lng);

        $stored = [];
        try {
            return DB::transaction(function () use ($booking, $actor, $odometerPhoto, $lat, $lng, $distance, $locationOk, &$stored) {
                $b = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

                if ($b->status !== BookingStatus::InUse) {
                    throw BookingException::invalidState('Pengembalian hanya dapat dilakukan untuk kendaraan yang sedang digunakan.');
                }
                if ($b->user_id !== $actor->id) {
                    throw new BookingException('Hanya peminjam yang dapat mengembalikan kendaraan.', 'forbidden', 403);
                }
                if (! $b->checkout) {
                    throw BookingException::invalidState('Data pengambilan kendaraan belum ada.');
                }
                if ($b->checkin()->exists()) {
                    throw BookingException::invalidState('Pengembalian untuk pesanan ini sudah tercatat.');
                }

                $returnedAt = now();
                $checkin = VehicleCheckin::create([
                    'booking_id' => $b->id,
                    'performed_by' => $actor->id,
                    'returned_at' => $returnedAt,
                    'qr_verified_at' => $returnedAt,
                    'qr_lat' => $lat,
                    'qr_lng' => $lng,
                    'qr_distance_m' => $distance,
                    'qr_location_ok' => $locationOk,
                ]);

                $this->storePhoto($odometerPhoto, $b, 'checkin', PhotoType::OdometerEnd, $actor, null, $checkin->id, $stored);

                $b->status = BookingStatus::Completed;
                $b->finished_at = $returnedAt;
                $b->save();

                $this->tracking->end($b, 'returned');

                $warn = $locationOk === false ? " Perhatian: posisi ponsel {$distance} m dari kantor (di luar radius)." : '';
                $this->bookings->recordHistory($b, BookingStatus::InUse, BookingStatus::Completed, $actor, 'Kendaraan dikembalikan di kantor (QR pos satpam terverifikasi).'.$warn);
                $this->audit->log('vehicle.checkin', $b, null, ['odometer_photo' => true, 'qr_verified' => true, 'qr_distance_m' => $distance, 'qr_location_ok' => $locationOk], $actor);

                $this->notifications->notifyAdmins('vehicle_checkin', 'Kendaraan dikembalikan',
                    "{$actor->name} mengembalikan {$b->vehicle_name_snapshot} ({$b->plate_snapshot}). QR pos satpam terverifikasi.".$warn,
                    ['booking_id' => $b->id]);

                return $checkin->load('photos');
            });
        } catch (Throwable $e) {
            $this->deleteStored($stored);
            throw $e;
        }
    }

    /** Memeriksa isi QR. Format dipindai: token polos, atau "ASDRIVE-KEMBALI:<token>". */
    public function assertQr(string $scanned): void
    {
        $token = trim($scanned);
        if (str_contains($token, ':')) {
            [$prefix, $rest] = explode(':', $token, 2);
            if (strtoupper($prefix) === 'ASDRIVE-KEMBALI') {
                $token = trim($rest);
            }
        }

        if ($token === '' || ! hash_equals(Settings::returnQrToken(), $token)) {
            throw ValidationException::withMessages([
                'qr_token' => 'Kode QR tidak dikenali. Pindai QR resmi ASDrive yang ada di pos satpam kantor.',
            ]);
        }
    }

    /**
     * Jarak ponsel ke kantor saat memindai.
     *
     * @return array{0: int|null, 1: bool|null} [jarak meter, apakah dalam radius]; null bila lokasi/kantor tak diketahui
     */
    private function officeDistance(?float $lat, ?float $lng): array
    {
        $require = Settings::bool('return.require_office_location');
        $office = Settings::office();

        if ($lat === null || $lng === null || ! Geo::isValidCoordinate($lat, $lng)) {
            if ($require) {
                throw new BookingException('Lokasi ponsel belum terbaca. Nyalakan lokasi (GPS), tunggu sebentar, lalu pindai QR lagi.', 'location_unavailable', 422);
            }

            return [null, null];
        }
        if ($office['lat'] === null || $office['lng'] === null) {
            return [null, null];
        }

        $d = (int) round(Geo::distanceMeters($lat, $lng, $office['lat'], $office['lng']));
        $ok = $d <= max(50, Settings::int('return.office_radius_m'));

        if (! $ok && $require) {
            throw new BookingException("Anda belum berada di kantor (jarak sekitar {$d} m). Kembalikan kendaraan di kantor lalu pindai QR di pos satpam.", 'not_at_office', 422);
        }

        return [$d, $ok];
    }

    public function verifyCheckout(Booking $booking, User $admin): VehicleCheckout
    {
        $checkout = $booking->checkout ?? throw BookingException::invalidState('Data pengambilan belum ada.');
        $checkout->verified_by = $admin->id;
        $checkout->verified_at = now();
        $checkout->save();

        $this->audit->log('vehicle.checkout_verified', $booking, null, ['verified_by' => $admin->id], $admin);

        return $checkout;
    }

    public function verifyCheckin(Booking $booking, User $admin): VehicleCheckin
    {
        $checkin = $booking->checkin ?? throw BookingException::invalidState('Data pengembalian belum ada.');
        $checkin->verified_by = $admin->id;
        $checkin->verified_at = now();
        $checkin->save();

        $this->audit->log('vehicle.checkin_verified', $booking, null, ['verified_by' => $admin->id], $admin);

        return $checkin;
    }

    /**
     * Koreksi odometer oleh administrator (satu-satunya jalur untuk mengubah
     * pembacaan odometer setelah dikirim). Selalu tercatat di catatan log.
     *
     * @param  'start'|'end'  $field
     */
    public function correctOdometer(Booking $booking, User $admin, string $field, float $value, string $note): void
    {
        DB::transaction(function () use ($booking, $admin, $field, $value, $note) {
            $checkout = $booking->checkout;
            $checkin = $booking->checkin;
            $value = round($value, 1);

            if ($field === 'start') {
                if (! $checkout) {
                    throw BookingException::invalidState('Data pengambilan belum ada.');
                }
                if ($checkin && $checkin->odometer_end !== null && $checkin->odometer_end < $value) {
                    throw new BookingException('Odometer awal baru tidak boleh lebih besar dari odometer akhir.');
                }
                $old = $checkout->odometer_start;
                $checkout->odometer_start = $value;
                $checkout->odometer_corrected_by = $admin->id;
                $checkout->correction_note = $note;
                $checkout->save();

                if ($checkin && $checkin->odometer_end !== null) {
                    $checkin->distance_km = round($checkin->odometer_end - $value, 1);
                    $checkin->save();
                }
            } else {
                if (! $checkin) {
                    throw BookingException::invalidState('Data pengembalian belum ada.');
                }
                if ($checkout && $checkout->odometer_start !== null && $value < $checkout->odometer_start) {
                    throw new BookingException('Odometer akhir baru tidak boleh lebih kecil dari odometer awal.');
                }
                $old = $checkin->odometer_end;
                $checkin->odometer_end = $value;
                $checkin->distance_km = $checkout?->odometer_start !== null ? round($value - $checkout->odometer_start, 1) : null;
                $checkin->odometer_corrected_by = $admin->id;
                $checkin->correction_note = $note;
                $checkin->save();
            }

            $this->audit->log('odometer.corrected', $booking, ["odometer_{$field}" => $old], ["odometer_{$field}" => $value, 'note' => $note], $admin);
        });
    }

    /* ------------------------------------------------------------------ */

    /** @param  array<int, string>  $stored  daftar path untuk dibersihkan bila transaksi gagal */
    private function storePhoto(UploadedFile $file, Booking $booking, string $folder, PhotoType $type, User $by, ?int $checkoutId, ?int $checkinId, array &$stored): VehiclePhoto
    {
        $disk = config('asdrive.uploads.disk');
        $extension = $file->guessExtension() ?: 'jpg';
        $path = $file->storeAs("bookings/{$booking->id}/{$folder}", Str::uuid().'.'.$extension, $disk);
        $stored[] = $path;

        return VehiclePhoto::create([
            'booking_id' => $booking->id,
            'vehicle_id' => $booking->vehicle_id,
            'checkout_id' => $checkoutId,
            'checkin_id' => $checkinId,
            'type' => $type->value,
            'path' => $path,
            'original_name' => Str::limit((string) $file->getClientOriginalName(), 200, ''),
            'mime' => $file->getMimeType() ?: 'image/jpeg',
            'size_bytes' => (int) $file->getSize(),
            'uploaded_by' => $by->id,
        ]);
    }

    /** @param  array<int, string>  $paths */
    private function deleteStored(array $paths): void
    {
        foreach ($paths as $path) {
            Storage::disk(config('asdrive.uploads.disk'))->delete($path);
        }
    }
}
