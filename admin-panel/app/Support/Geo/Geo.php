<?php

namespace App\Support\Geo;

/**
 * Perhitungan geodesi bola (R = 6.371 km). Tanpa ketergantungan framework agar mudah diuji.
 */
final class Geo
{
    public const EARTH_RADIUS_M = 6371008.8;

    public static function isValidCoordinate(float $lat, float $lng): bool
    {
        return is_finite($lat) && is_finite($lng) && $lat >= -90 && $lat <= 90 && $lng >= -180 && $lng <= 180
            // (0,0) hampir selalu berarti "belum ada fix GPS", bukan posisi sebenarnya.
            && ! ($lat == 0.0 && $lng == 0.0);
    }

    /** Jarak lingkaran besar (Haversine) dalam meter. */
    public static function distanceMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $phi1 = deg2rad($lat1);
        $phi2 = deg2rad($lat2);
        $dPhi = $phi2 - $phi1;
        $dLam = deg2rad($lng2 - $lng1);

        $a = sin($dPhi / 2) ** 2 + cos($phi1) * cos($phi2) * sin($dLam / 2) ** 2;

        return 2 * self::EARTH_RADIUS_M * asin(min(1.0, sqrt($a)));
    }

    /** Arah awal (derajat 0-360) dari titik 1 ke titik 2. */
    public static function bearingDegrees(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $phi1 = deg2rad($lat1);
        $phi2 = deg2rad($lat2);
        $dLam = deg2rad($lng2 - $lng1);

        $y = sin($dLam) * cos($phi2);
        $x = cos($phi1) * sin($phi2) - sin($phi1) * cos($phi2) * cos($dLam);

        return fmod(rad2deg(atan2($y, $x)) + 360, 360);
    }

    /**
     * Jarak terpendek dari titik P ke ruas garis A-B (lingkaran besar), dalam meter.
     * Memakai jarak lintas-jalur (cross-track) dan jarak sepanjang-jalur (along-track):
     * bila proyeksi jatuh di luar ruas, jarak dihitung ke ujung ruas terdekat.
     */
    public static function distanceToSegmentMeters(float $pLat, float $pLng, float $aLat, float $aLng, float $bLat, float $bLng): float
    {
        $dAB = self::distanceMeters($aLat, $aLng, $bLat, $bLng);
        if ($dAB < 0.5) { // ruas berupa satu titik
            return self::distanceMeters($pLat, $pLng, $aLat, $aLng);
        }

        $dAP = self::distanceMeters($aLat, $aLng, $pLat, $pLng);
        $dBP = self::distanceMeters($bLat, $bLng, $pLat, $pLng);
        if ($dAP < 0.5 || $dBP < 0.5) {
            return min($dAP, $dBP);
        }

        $delta13 = $dAP / self::EARTH_RADIUS_M;
        $theta13 = deg2rad(self::bearingDegrees($aLat, $aLng, $pLat, $pLng));
        $theta12 = deg2rad(self::bearingDegrees($aLat, $aLng, $bLat, $bLng));

        $sinXt = max(-1.0, min(1.0, sin($delta13) * sin($theta13 - $theta12)));
        $xt = asin($sinXt);                         // sudut lintas-jalur
        $cosXt = cos($xt);
        if (abs($cosXt) < 1e-12) {
            return min($dAP, $dBP);
        }

        $at = acos(max(-1.0, min(1.0, cos($delta13) / $cosXt))); // sudut sepanjang-jalur
        $alongM = $at * self::EARTH_RADIUS_M;

        // Proyeksi harus searah dengan A->B dan tidak melewati B.
        $direction = cos($theta13 - $theta12);
        if ($direction < 0) {
            return $dAP;
        }
        if ($alongM > $dAB) {
            return $dBP;
        }

        return abs($xt) * self::EARTH_RADIUS_M;
    }

    /**
     * Jarak titik ke polyline (daftar [lat, lng]) dalam meter.
     *
     * @param  array<int, array{0: float, 1: float}>  $polyline
     */
    public static function distanceToPolylineMeters(float $lat, float $lng, array $polyline): float
    {
        $n = count($polyline);
        if ($n === 0) {
            return INF;
        }
        if ($n === 1) {
            return self::distanceMeters($lat, $lng, $polyline[0][0], $polyline[0][1]);
        }

        $best = INF;
        for ($i = 0; $i < $n - 1; $i++) {
            $d = self::distanceToSegmentMeters($lat, $lng, $polyline[$i][0], $polyline[$i][1], $polyline[$i + 1][0], $polyline[$i + 1][1]);
            if ($d < $best) {
                $best = $d;
            }
        }

        return $best;
    }
}
