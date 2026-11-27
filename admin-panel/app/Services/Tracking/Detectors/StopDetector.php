<?php

namespace App\Services\Tracking\Detectors;

use App\Support\Geo\Geo;

/**
 * Deteksi kendaraan berhenti terlalu lama.
 *
 * Berhenti = titik-titik beruntun yang (a) berada dalam radius kecil dari titik terakhir
 * dan (b) berkecepatan rendah bila kecepatan tersedia. Durasi dihitung dari cap waktu GPS
 * sebenarnya (titik pertama s.d. titik terakhir), BUKAN dari jam server, sehingga data
 * yang terlambat atau terputus tidak membuat durasi membengkak.
 *
 * Jeda data lebih besar dari max_gap_s memutus rangkaian berhenti (kita tidak dapat
 * memastikan kendaraan tidak bergerak selama data hilang).
 */
final class StopDetector
{
    /**
     * @param  array<int, TrackPoint>  $points
     * @param  array{radius_m?: float, stop_speed_kph?: float, max_gap_s?: int, max_age_s?: int, max_accuracy_m?: ?float, now?: int}  $o
     * @return array<string, mixed>
     */
    public static function evaluate(array $points, array $o): array
    {
        $radius = (float) ($o['radius_m'] ?? 50);
        $stopSpeed = (float) ($o['stop_speed_kph'] ?? 3);
        $maxGap = (int) ($o['max_gap_s'] ?? 900);
        $maxAge = (int) ($o['max_age_s'] ?? 600);
        $now = (int) ($o['now'] ?? time());

        $clean = TrackSanitizer::clean($points, $o['max_accuracy_m'] ?? null, null, $now + 300);
        $pts = $clean['points'];
        $base = ['dropped' => $clean['dropped'], 'points_used' => count($pts)];

        $n = count($pts);
        if ($n === 0) {
            return ['status' => 'insufficient', 'reason' => 'no_points'] + $base;
        }

        $last = $pts[$n - 1];
        if ($now - $last->time > $maxAge) {
            return ['status' => 'stale', 'last_point_at' => $last->time, 'age_s' => $now - $last->time] + $base;
        }

        $base['lat'] = $last->lat;
        $base['lng'] = $last->lng;
        $base['last_point_at'] = $last->time;

        // Titik terakhir sendiri harus "pelan"; bila cepat, kendaraan jelas bergerak.
        if (self::fast($last, $stopSpeed)) {
            return ['status' => 'moving'] + $base;
        }

        $start = $n - 1;
        for ($i = $n - 2; $i >= 0; $i--) {
            $p = $pts[$i];
            if ($pts[$i + 1]->time - $p->time > $maxGap) {
                break; // data terputus
            }
            if (self::fast($p, $stopSpeed) || Geo::distanceMeters($p->lat, $p->lng, $last->lat, $last->lng) > $radius) {
                break;
            }
            $start = $i;
        }

        $segment = $n - $start;
        if ($segment < 2) {
            return ['status' => $n >= 2 && Geo::distanceMeters($pts[$n - 2]->lat, $pts[$n - 2]->lng, $last->lat, $last->lng) > $radius ? 'moving' : 'insufficient', 'reason' => 'single_point'] + $base;
        }

        return [
            'status' => 'stopped',
            'since' => $pts[$start]->time,
            'duration_s' => $last->time - $pts[$start]->time,
            'points_in_stop' => $segment,
            'stop_lat' => round(array_sum(array_map(fn (TrackPoint $p) => $p->lat, array_slice($pts, $start))) / $segment, 7),
            'stop_lng' => round(array_sum(array_map(fn (TrackPoint $p) => $p->lng, array_slice($pts, $start))) / $segment, 7),
        ] + $base;
    }

    private static function fast(TrackPoint $p, float $stopSpeed): bool
    {
        return $p->speedKph !== null && $p->speedKph > $stopSpeed;
    }
}
