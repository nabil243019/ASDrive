<?php

namespace App\Http\Controllers\Api;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\Tracking\TripTrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Pelacakan perjalanan lewat ponsel peminjam. Hanya pemilik peminjaman dan hanya saat peminjaman
 * BERJALAN (in_use/late). Posisi kendaraan = posisi ponsel peminjam. Pengiriman idempoten per (peminjaman, waktu).
 */
class TripLocationController extends Controller
{
    public function __construct(private TripTrackingService $tracking) {}

    private function mine(Request $request, Booking $booking): Booking
    {
        abort_unless($booking->user_id === $request->user()->id, 404);

        return $booking;
    }

    private function inactive(): JsonResponse
    {
        return response()->json(['message' => 'Pelacakan hanya berlaku saat peminjaman sedang berjalan.', 'code' => 'booking_not_active'], 409);
    }

    private function active(Booking $booking): bool
    {
        return $booking->status === BookingStatus::InUse;
    }

    /** POST /bookings/{booking}/locations - kirim titik lokasi (berkelompok). */
    public function store(Request $request, Booking $booking): JsonResponse
    {
        $this->mine($request, $booking);
        if (! $this->active($booking)) {
            return $this->inactive();
        }

        $data = $request->validate([
            'points' => ['required', 'array', 'min:1', 'max:'.TripTrackingService::MAX_BATCH],
            'points.*.latitude' => ['required', 'numeric', 'between:-90,90'],
            'points.*.longitude' => ['required', 'numeric', 'between:-180,180'],
            'points.*.recorded_at' => ['required', 'string', 'max:40'],
            'points.*.accuracy_m' => ['nullable', 'numeric', 'between:0,100000'],
            'points.*.speed_kph' => ['nullable', 'numeric', 'between:0,400'],
        ]);

        return response()->json($this->tracking->ingest($booking->loadMissing(['user', 'vehicle']), $data['points']), 202);
    }

    /** GET /bookings/{booking}/tracking - status pelacakan, pengaturan, dan alarm aktif. */
    public function show(Request $request, Booking $booking): JsonResponse
    {
        $this->mine($request, $booking);
        if (! $this->active($booking)) {
            return $this->inactive();
        }
        $track = $this->tracking->open($booking);

        return response()->json([
            'tracking' => $this->tracking->payload($booking, $track),
            'alarms' => $this->tracking->alarmsFor($booking, $track),
        ]);
    }

    /** POST /bookings/{booking}/tracking/start - peminjam sudah menyalakan lokasi dan mulai berbagi posisi. */
    public function start(Request $request, Booking $booking): JsonResponse
    {
        $this->mine($request, $booking);
        if (! $this->active($booking)) {
            return $this->inactive();
        }
        $track = $this->tracking->start($booking->loadMissing(['user', 'vehicle']));

        return response()->json(['tracking' => $this->tracking->payload($booking, $track), 'alarms' => $this->tracking->alarmsFor($booking, $track)]);
    }

    /** POST /bookings/{booking}/tracking/events - lokasi dimatikan/dinyalakan, tiba di tujuan, alarm diakui. */
    public function event(Request $request, Booking $booking): JsonResponse
    {
        $this->mine($request, $booking);
        if (! $this->active($booking)) {
            return $this->inactive();
        }

        $data = $request->validate([
            'type' => ['required', 'in:location_off,location_on,permission_denied,arrived,alarm_ack'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'alert_id' => ['nullable', 'integer'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        return response()->json($this->tracking->event($booking->loadMissing(['user', 'vehicle']), $request->user(), $data));
    }
}
