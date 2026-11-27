<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Vehicle;
use App\Services\Tracking\TrackBoardService;

/** Ringkasan dasbor administrator. Seluruh angka berasal dari kueri basis data. */
class DashboardService
{
    public function __construct(private TrackBoardService $track) {}

    /** @return array<string, mixed> */
    public function summary(): array
    {
        $vehicles = Vehicle::query()->withLiveFlags()->get();
        $live = $vehicles->map(fn (Vehicle $v) => $v->liveStatus()['key']);

        $recent = Booking::query()
            ->with(['user:id,name', 'vehicle:id,brand,model,license_plate'])
            ->latest('created_at')
            ->limit(8)
            ->get();

        $since = now()->subDays(13)->startOfDay();
        $perDay = Booking::query()
            ->where('created_at', '>=', $since)
            ->get(['created_at'])
            ->groupBy(fn ($b) => $b->created_at->format('Y-m-d'))
            ->map->count();

        $chart = [];
        for ($i = 0; $i < 14; $i++) {
            $day = $since->copy()->addDays($i);
            $chart[] = ['date' => $day->translatedFormat('d M'), 'total' => (int) ($perDay[$day->format('Y-m-d')] ?? 0)];
        }

        return [
            'total_vehicles' => $vehicles->count(),
            'in_use' => $live->filter(fn ($k) => $k === 'in_use')->count(),
            'available' => $live->filter(fn ($k) => $k === 'available')->count(),
            'reserved' => $live->filter(fn ($k) => $k === 'reserved')->count(),
            'inactive' => $live->filter(fn ($k) => $k === 'inactive')->count(),
            'maintenance' => $live->filter(fn ($k) => $k === 'maintenance')->count(),
            'pending_bookings' => Booking::where('status', BookingStatus::Pending->value)->count(),
            'trip' => $this->track->summary(),
            'recent_bookings' => $recent,
            'chart' => $chart,
        ];
    }
}
