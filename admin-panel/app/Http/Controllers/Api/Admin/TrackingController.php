<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\Tracking\TrackBoardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** API admin: posisi live kendaraan (dari ponsel peminjam) dan peringatan perjalanan. */
class TrackingController extends Controller
{
    public function __construct(private TrackBoardService $board) {}

    public function index(Request $request): JsonResponse
    {
        return response()->json($this->board->board($request->integer('focus') ?: null));
    }

    public function trail(Booking $booking): JsonResponse
    {
        return response()->json($this->board->trail($booking));
    }
}
