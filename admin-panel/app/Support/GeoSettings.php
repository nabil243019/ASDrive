<?php

namespace App\Support;

use Illuminate\Support\Facades\Crypt;
use Throwable;

/** Pengaturan penyedia peta/pencarian/rute (tabel system_settings, prefiks "geoapi."). Kunci Google dienkripsi. */
class GeoSettings
{
    public const PREFIX = 'geoapi.';

    public static function get(string $key, ?string $default = null): ?string
    {
        $v = Settings::all()[self::PREFIX.$key] ?? null;

        return ($v === null || $v === '') ? $default : $v;
    }

    public static function provider(): string
    {
        $p = self::get('provider', (string) config('asdrive.geo.provider', 'osm'));

        return in_array($p, ['osm', 'google'], true) ? $p : 'osm';
    }

    public static function googleKey(): ?string
    {
        $enc = self::get('google_key');
        if ($enc) {
            try {
                return Crypt::decryptString($enc);
            } catch (Throwable) {
                return null; // APP_KEY berubah
            }
        }

        return config('asdrive.geo.google_key') ?: null;
    }

    public static function hasGoogleKey(): bool
    {
        return self::googleKey() !== null;
    }

    public static function contactEmail(): string
    {
        return self::get('contact_email', (string) config('asdrive.geo.contact_email', ''));
    }

    public static function nominatimUrl(): string
    {
        return rtrim(self::get('nominatim_url', (string) config('asdrive.geo.nominatim_url')), '/');
    }

    public static function osrmUrl(): string
    {
        return rtrim(self::get('osrm_url', (string) config('asdrive.geo.osrm_url')), '/');
    }

    /** @param  array<string, string|null>  $values */
    public static function save(array $values): void
    {
        foreach ($values as $k => $v) {
            Settings::set(self::PREFIX.$k, $v ?? '');
        }
    }
}
