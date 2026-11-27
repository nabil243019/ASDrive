<?php

namespace App\Services\Tracking\Detectors;

/** Satu titik jejak (netral dari sumber data). Waktu dalam detik UNIX. */
final class TrackPoint
{
    public function __construct(
        public readonly float $lat,
        public readonly float $lng,
        public readonly int $time,
        public readonly ?float $speedKph = null,
        public readonly ?float $accuracyM = null,
    ) {}
}
