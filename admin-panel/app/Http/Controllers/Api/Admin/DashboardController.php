<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function __invoke(DashboardService $dashboard): JsonResponse
    {
        $summary = $dashboard->summary();
        $summary['recent_bookings'] = BookingResource::collection($summary['recent_bookings'])->resolve();

        return response()->json(['data' => $summary]);
    }
}
