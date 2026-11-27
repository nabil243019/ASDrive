<?php

namespace App\Services\Tracking\Detectors;

use App\Support\Geo\Geo;

/**
 * Membersihkan jejak sebelum dianalisis:
 *  - membuang koordinat/waktu tidak valid,
 *  - mengurutkan ulang berdasarkan waktu (data bisa tiba tidak berurutan),
 *  - menghapus duplikat (waktu sama), titik terakhir yang diterima dipakai,
 *  - membuang titik dengan akurasi buruk (jika vendor menyediakan akurasi).
 */
final class TrackSanitizer
{
    /**
     * @param  array<int, TrackPoint>  $points
     * @return array{points: array<int, TrackPoint>, dropped: array{invalid: int, duplicate: int, inaccurate: int, out_of_order: int}}
     */
    public static function clean(array $points, ?float $maxAccuracyM = null, ?int $notBefore = null, ?int $notAfter = null): array
    {
        $dropped = ['invalid' => 0, 'duplicate' => 0, 'inaccurate' => 0, 'out_of_order' => 0];

        // Hitung titik yang tiba tidak berurutan (hanya untuk pelaporan; hasil tetap diurutkan).
        $prev = null;
        foreach ($points as $p) {
            if ($prev !== null && $p->time < $prev) {
                $dropped['out_of_order']++;
            }
            $prev = $p->time;
        }

        $byTime = [];
        foreach ($points as $p) {
            if (! Geo::isValidCoordinate($p->lat, $p->lng) || $p->time <= 0
                || ($notBefore !== null && $p->time < $notBefore)
                || ($notAfter !== null && $p->time > $notAfter)) {
                $dropped['invalid']++;

                continue;
            }
            if ($maxAccuracyM !== null && $p->accuracyM !== null && $p->accuracyM > $maxAccuracyM) {
                $dropped['inaccurate']++;

                continue;
            }
            if (isset($byTime[$p->time])) {
                $dropped['duplicate']++;
            }
            $byTime[$p->time] = $p;
        }

        ksort($byTime);

        return ['points' => array_values($byTime), 'dropped' => $dropped];
    }
}
