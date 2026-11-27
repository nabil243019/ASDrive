<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\PlannedRoute;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;

/** Rute rencana per peminjaman (garis rute yang dipakai deteksi penyimpangan). */
class PlannedRouteController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function edit(Booking $booking): View
    {
        return view('admin.routes.edit', ['booking' => $booking->load(['plannedRoute.points', 'vehicle', 'user'])]);
    }

    public function save(Request $request, Booking $booking): RedirectResponse
    {
        if (in_array($booking->status, [BookingStatus::Completed, BookingStatus::Cancelled, BookingStatus::Rejected], true)) {
            return back()->with('error', 'Rute tidak dapat diubah untuk pesanan yang sudah selesai, dibatalkan, atau ditolak.');
        }

        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:120'],
            'tolerance_m' => ['nullable', 'integer', 'between:20,5000'],
            'points' => ['required', 'string', 'max:60000'],
        ], ['points.required' => 'Tambahkan minimal 2 titik rute.']);

        $points = $this->parsePoints($data['points']);

        DB::transaction(function () use ($booking, $data, $points, $request) {
            $route = PlannedRoute::updateOrCreate(
                ['booking_id' => $booking->id],
                ['name' => $data['name'] ?? null, 'tolerance_m' => $data['tolerance_m'] ?? null, 'created_by' => $request->user()->id],
            );
            $route->points()->delete();
            $route->points()->insert(array_map(fn ($p, $i) => ['planned_route_id' => $route->id, 'seq' => $i + 1, 'latitude' => $p[0], 'longitude' => $p[1]], $points, array_keys($points)));
        });

        $this->audit->log('planned_route.saved', $booking, null, ['points' => count($points)]);

        return redirect()->route('admin.bookings.show', $booking)->with('success', 'Rute rencana disimpan ('.count($points).' titik).');
    }

    public function destroy(Booking $booking): RedirectResponse
    {
        $booking->plannedRoute?->delete();
        $this->audit->log('planned_route.deleted', $booking);

        return redirect()->route('admin.bookings.show', $booking)->with('success', 'Rute rencana dihapus.');
    }

    /**
     * Format: satu titik per baris "lintang,bujur". @return array<int, array{0: float, 1: float}>
     */
    private function parsePoints(string $text): array
    {
        $points = [];
        foreach (preg_split('/\r\n|\r|\n/', trim($text)) as $n => $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if (! preg_match('/^(-?\d{1,2}(?:\.\d+)?)\s*[,;\s]\s*(-?\d{1,3}(?:\.\d+)?)$/', $line, $m)) {
                throw ValidationException::withMessages(['points' => 'Baris '.($n + 1).' tidak valid. Gunakan format "lintang,bujur", mis. -6.2088,106.8456.']);
            }
            [$lat, $lng] = [(float) $m[1], (float) $m[2]];
            if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180 || ($lat == 0.0 && $lng == 0.0)) {
                throw ValidationException::withMessages(['points' => 'Baris '.($n + 1).': koordinat di luar rentang.']);
            }
            $points[] = [$lat, $lng];
        }

        if (count($points) < 2) {
            throw ValidationException::withMessages(['points' => 'Rute membutuhkan minimal 2 titik.']);
        }
        if (count($points) > 500) {
            throw ValidationException::withMessages(['points' => 'Maksimal 500 titik per rute.']);
        }

        return $points;
    }
}
