<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Geo\GeoException;
use App\Services\GeoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Proksi peta untuk aplikasi: kunci/penyedia tetap di server. */
class GeoController extends Controller
{
    public function __construct(private GeoService $geo) {}

    /** GET /api/geo/search?q=...&lat=&lng= */
    public function search(Request $request): JsonResponse
    {
        $d = $request->validate(['q' => ['required', 'string', 'min:3', 'max:120'], 'lat' => ['nullable', 'numeric', 'between:-90,90'], 'lng' => ['nullable', 'numeric', 'between:-180,180']]);

        return $this->guard(fn () => ['data' => $this->geo->search($d['q'], isset($d['lat']) ? (float) $d['lat'] : null, isset($d['lng']) ? (float) $d['lng'] : null)]);
    }

    /** GET /api/geo/reverse?lat=&lng= */
    public function reverse(Request $request): JsonResponse
    {
        $d = $request->validate(['lat' => ['required', 'numeric', 'between:-90,90'], 'lng' => ['required', 'numeric', 'between:-180,180']]);

        return $this->guard(fn () => $this->geo->reverse((float) $d['lat'], (float) $d['lng']));
    }

    /** POST /api/geo/route {from_lat, from_lng, to_lat, to_lng} */
    public function route(Request $request): JsonResponse
    {
        $d = $request->validate([
            'from_lat' => ['required', 'numeric', 'between:-90,90'], 'from_lng' => ['required', 'numeric', 'between:-180,180'],
            'to_lat' => ['required', 'numeric', 'between:-90,90'], 'to_lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        return $this->guard(fn () => $this->geo->route((float) $d['from_lat'], (float) $d['from_lng'], (float) $d['to_lat'], (float) $d['to_lng']));
    }

    private function guard(\Closure $fn): JsonResponse
    {
        try {
            return response()->json($fn());
        } catch (GeoException $e) {
            return response()->json(['message' => $e->getMessage()], 503);
        }
    }

    /** Titik awal tetap semua peminjaman (kantor). Diatur admin di Pengaturan Aplikasi → Lokasi Kantor. */
    public function office(): \Illuminate\Http\JsonResponse
    {
        return response()->json(\App\Support\Settings::office());
    }
}
