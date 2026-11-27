<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckinRequest;
use App\Http\Requests\CheckoutRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Services\InspectionService;
use Illuminate\Http\JsonResponse;

class InspectionController extends Controller
{
    public function __construct(private InspectionService $inspections) {}

    /** POST /api/bookings/{id}/checkout (multipart/form-data) */
    public function checkout(CheckoutRequest $request, Booking $booking): JsonResponse
    {
        $this->authorize('checkout', $booking);

        $this->inspections->checkout($booking, $request->user(), $request->file('odometer_photo'));

        return response()->json([
            'message' => 'Pengambilan kendaraan berhasil dicatat.',
            'booking' => new BookingResource($booking->refresh()->load(['vehicle', 'user', 'checkout', 'checkin', 'photos', 'destinationChanges'])),
        ], 201);
    }

    /** POST /api/bookings/{id}/checkin (multipart/form-data): odometer_photo + qr_token (+ lat, lng) */
    public function checkin(CheckinRequest $request, Booking $booking): JsonResponse
    {
        $this->authorize('checkin', $booking);

        $this->inspections->checkin(
            $booking,
            $request->user(),
            $request->file('odometer_photo'),
            (string) $request->input('qr_token'),
            $request->filled('lat') ? (float) $request->input('lat') : null,
            $request->filled('lng') ? (float) $request->input('lng') : null,
        );

        return response()->json([
            'message' => 'Pengembalian kendaraan berhasil dicatat. QR kantor terverifikasi.',
            'booking' => new BookingResource($booking->refresh()->load(['vehicle', 'user', 'checkout', 'checkin', 'photos', 'destinationChanges'])),
        ], 201);
    }
}
