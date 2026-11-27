<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Services\DestinationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DestinationController extends Controller
{
    public function __construct(private DestinationService $destinations) {}

    /** GET /api/destinations/frequent?limit=8 — tujuan yang sering dipakai pengguna ini (tinggal ketuk). */
    public function frequent(Request $request): JsonResponse
    {
        $limit = (int) $request->input('limit', 8);

        return response()->json([
            'data' => $this->destinations->frequent($request->user(), $limit)->map(fn ($d) => [
                'id' => $d->id,
                'name' => $d->name,
                'lat' => $d->lat,
                'lng' => $d->lng,
                'use_count' => $d->use_count,
                'last_used_at' => $d->last_used_at?->format('Y-m-d H:i:s'),
            ])->values(),
        ]);
    }

    /** DELETE /api/destinations/frequent/{id} — hapus satu tujuan dari daftar sering dipakai. */
    public function forget(Request $request, int $id): JsonResponse
    {
        abort_unless($this->destinations->forget($request->user(), $id), 404, 'Tujuan tidak ditemukan.');

        return response()->json(['message' => 'Tujuan dihapus dari daftar.']);
    }

    /**
     * POST /api/bookings/{booking}/destination — ganti tujuan di tengah peminjaman.
     * Titik awal diambil otomatis dari GPS (start_lat/start_lng dari ponsel; bila kosong, titik lokasi terakhir di server).
     */
    public function change(Request $request, Booking $booking): JsonResponse
    {
        $this->authorize('changeDestination', $booking);

        $data = $request->validate([
            'destination' => ['required', 'string', 'max:200'],
            'dest_lat' => ['required', 'numeric', 'between:-90,90'],
            'dest_lng' => ['required', 'numeric', 'between:-180,180'],
            'reason' => ['nullable', 'string', 'max:255'],
            'start_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'start_lng' => ['nullable', 'numeric', 'between:-180,180'],
        ], [
            'destination.required' => 'Tujuan baru wajib dipilih.',
            'dest_lat.required' => 'Tujuan baru wajib dipilih dari peta atau hasil pencarian.',
            'dest_lng.required' => 'Tujuan baru wajib dipilih dari peta atau hasil pencarian.',
            'reason.max' => 'Alasan terlalu panjang (maksimal 255 karakter).',
        ]);

        $this->destinations->change($booking, $request->user(), $data);

        return response()->json([
            'message' => 'Tujuan berhasil diganti.',
            'booking' => new BookingResource($booking->refresh()->load(['vehicle', 'user', 'checkout', 'checkin', 'destinationChanges'])),
        ]);
    }
}
