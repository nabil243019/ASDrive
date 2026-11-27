<?php

use Illuminate\Support\Carbon;

if (! function_exists('fmt_dt')) {
    /** "15 Okt 2026 08:30" (WIB). */
    function fmt_dt(?Carbon $date, bool $withZone = false): string
    {
        return $date ? $date->translatedFormat('d M Y H:i').($withZone ? ' WIB' : '') : '-';
    }
}

if (! function_exists('fmt_date')) {
    function fmt_date(?Carbon $date): string
    {
        return $date ? $date->translatedFormat('d M Y') : '-';
    }
}

if (! function_exists('fmt_km')) {
    function fmt_km(float|int|null $value): string
    {
        return $value === null ? '-' : number_format((float) $value, 1, ',', '.').' km';
    }
}

if (! function_exists('fmt_duration')) {
    /** Menit -> "2 jam 15 menit". */
    function fmt_duration(int $minutes): string
    {
        if ($minutes < 60) {
            return $minutes.' menit';
        }

        $h = intdiv($minutes, 60);
        $m = $minutes % 60;

        return $h.' jam'.($m ? ' '.$m.' menit' : '');
    }
}
