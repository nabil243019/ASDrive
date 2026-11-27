<?php

namespace App\Http\Controllers\Api;

use App\Enums\VehicleStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\VehicleResource;
use App\Models\Vehicle;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VehicleController extends Controller
{
    public function __construct(private BookingService $bookings) {}

    /** Daftar kendaraan terdaftar (sumber dropdown "Pilih Kendaraan"). Kendaraan nonaktif tidak ditampilkan. */
    public function index(Request $request)
    {
        $query = Vehicle::query()
            ->withLiveFlags()
            ->where('status', '!=', VehicleStatus::Inactive->value)
            ->when($request->boolean('bookable'), fn ($q) => $q->bookable())
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.$request->string('search')->toString().'%';
                $q->where(fn ($w) => $w->where('brand', 'like', $term)->orWhere('model', 'like', $term)->orWhere('license_plate', 'like', $term));
            })
            ->orderBy('brand')->orderBy('model');

        return VehicleResource::collection($query->get());
    }

    public function show(Vehicle $vehicle): VehicleResource
    {
        abort_if($vehicle->status === VehicleStatus::Inactive, 404);

        return new VehicleResource($vehicle);
    }

    /**
     * Semua kendaraan + ketersediaan + keterangan peminjam aktif (siapa, sejak tanggal berapa).
     * Sumber kartu kendaraan berwarna di aplikasi: hijau = tersedia, merah = tidak tersedia (sedang dipakai/dipesan).
     * GET /api/vehicles/overview
     */
    public function overview(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->bookings->vehicleOverview($request->user()->id),
        ]);
    }
}
