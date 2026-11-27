<?php

namespace App\Services;

use App\Services\Geo\GeoException;
use App\Support\Geo\Geo;
use App\Support\GeoSettings;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Pencarian tempat, alamat dari koordinat (reverse geocoding), dan rute berkendara.
 * Penyedia: OpenStreetMap (Nominatim + OSRM) atau Google (Places API New, Geocoding, Directions).
 * Hasil dinormalisasi sehingga aplikasi tidak bergantung pada penyedia tertentu.
 *
 * CATATAN: bagian pemanggilan HTTP belum diuji dengan layanan sungguhan di lingkungan
 * pengembangan ini (jaringan keluar dibatasi); tes memakai Http::fake dengan bentuk
 * respons sesuai dokumentasi resmi masing-masing penyedia.
 */
class GeoService
{
    /** @return array<int, array{name: string, address: string, lat: float, lng: float}> */
    public function search(string $query, ?float $nearLat = null, ?float $nearLng = null): array
    {
        $query = trim($query);
        if (mb_strlen($query) < 3) {
            return [];
        }
        $key = 'geo.search.'.GeoSettings::provider().'.'.sha1(mb_strtolower($query).'|'.round((float) $nearLat, 1).'|'.round((float) $nearLng, 1));

        return Cache::remember($key, 600, fn () => GeoSettings::provider() === 'google'
            ? $this->googleSearch($query, $nearLat, $nearLng)
            : $this->osmSearch($query, $nearLat, $nearLng));
    }

    /** @return array{name: string, address: string, lat: float, lng: float} */
    public function reverse(float $lat, float $lng): array
    {
        $this->assertCoordinate($lat, $lng);
        $key = 'geo.rev.'.GeoSettings::provider().'.'.round($lat, 5).','.round($lng, 5);

        return Cache::remember($key, 3600, fn () => GeoSettings::provider() === 'google'
            ? $this->googleReverse($lat, $lng)
            : $this->osmReverse($lat, $lng));
    }

    /** @return array{distance_km: float, duration_min: int, polyline: string, provider: string} */
    public function route(float $fromLat, float $fromLng, float $toLat, float $toLng): array
    {
        $this->assertCoordinate($fromLat, $fromLng);
        $this->assertCoordinate($toLat, $toLng);
        $key = 'geo.route.'.GeoSettings::provider().'.'.round($fromLat, 5).','.round($fromLng, 5).'>'.round($toLat, 5).','.round($toLng, 5);

        return Cache::remember($key, 900, fn () => GeoSettings::provider() === 'google'
            ? $this->googleRoute($fromLat, $fromLng, $toLat, $toLng)
            : $this->osrmRoute($fromLat, $fromLng, $toLat, $toLng));
    }

    /* ---------------------------- OSM ---------------------------- */

    private function osmSearch(string $q, ?float $lat, ?float $lng): array
    {
        $params = ['format' => 'jsonv2', 'q' => $q, 'limit' => 8, 'addressdetails' => 0, 'countrycodes' => 'id', 'accept-language' => 'id'];
        if ($lat !== null && $lng !== null) {
            $d = 1.0; // bias ±1° (≈110 km) di sekitar posisi pengguna; bukan pembatas keras
            $params['viewbox'] = ($lng - $d).','.($lat + $d).','.($lng + $d).','.($lat - $d);
        }
        $rows = $this->osmGet(GeoSettings::nominatimUrl().'/search', $params);

        return collect($rows)->map(fn ($r) => [
            'name' => (string) ($r['name'] ?? '') !== '' ? (string) $r['name'] : explode(',', (string) ($r['display_name'] ?? ''))[0],
            'address' => (string) ($r['display_name'] ?? ''),
            'lat' => (float) $r['lat'],
            'lng' => (float) $r['lon'],
        ])->filter(fn ($p) => Geo::isValidCoordinate($p['lat'], $p['lng']))->values()->all();
    }

    private function osmReverse(float $lat, float $lng): array
    {
        $r = $this->osmGet(GeoSettings::nominatimUrl().'/reverse', ['format' => 'jsonv2', 'lat' => $lat, 'lon' => $lng, 'zoom' => 18, 'accept-language' => 'id']);
        if (! is_array($r) || isset($r['error']) || empty($r['display_name'])) {
            throw new GeoException('Alamat untuk titik ini tidak ditemukan. Geser titik atau cari nama tempatnya.');
        }

        return [
            'name' => (string) ($r['name'] ?? '') !== '' ? (string) $r['name'] : explode(',', (string) $r['display_name'])[0],
            'address' => (string) $r['display_name'],
            'lat' => $lat,
            'lng' => $lng,
        ];
    }

    private function osrmRoute(float $fLat, float $fLng, float $tLat, float $tLng): array
    {
        $url = GeoSettings::osrmUrl()."/route/v1/driving/{$fLng},{$fLat};{$tLng},{$tLat}";
        try {
            $res = $this->http()->get($url, ['overview' => 'full', 'geometries' => 'polyline', 'alternatives' => 'false']);
        } catch (Throwable $e) {
            throw new GeoException('Layanan rute tidak dapat dihubungi. Coba lagi beberapa saat.');
        }
        $json = $res->json();
        if (! $res->ok() || ($json['code'] ?? '') !== 'Ok' || empty($json['routes'][0])) {
            throw new GeoException('Rute berkendara antara kedua titik tidak ditemukan.');
        }
        $r = $json['routes'][0];

        return [
            'distance_km' => round(((float) $r['distance']) / 1000, 2),
            'duration_min' => (int) ceil(((float) $r['duration']) / 60),
            'polyline' => (string) $r['geometry'],
            'provider' => 'osm',
        ];
    }

    /** @return mixed */
    private function osmGet(string $url, array $params)
    {
        // Kebijakan Nominatim: maksimum 1 permintaan/detik per pemanggil.
        $last = (float) Cache::get('geo.osm.last', 0);
        $wait = 1.0 - (microtime(true) - $last);
        if ($wait > 0 && $wait <= 1.0) {
            usleep((int) ($wait * 1_000_000));
        }
        Cache::put('geo.osm.last', microtime(true), 10);

        try {
            $res = $this->http()->get($url, $params);
        } catch (Throwable) {
            throw new GeoException('Layanan peta tidak dapat dihubungi. Periksa koneksi server lalu coba lagi.');
        }
        if (! $res->ok()) {
            throw new GeoException('Layanan peta menolak permintaan (kode '.$res->status().'). Coba lagi nanti.');
        }

        return $res->json();
    }

    /* --------------------------- Google --------------------------- */

    private function googleSearch(string $q, ?float $lat, ?float $lng): array
    {
        $body = ['textQuery' => $q, 'languageCode' => 'id', 'regionCode' => 'ID', 'pageSize' => 8];
        if ($lat !== null && $lng !== null) {
            $body['locationBias'] = ['circle' => ['center' => ['latitude' => $lat, 'longitude' => $lng], 'radius' => 50000.0]];
        }
        $key = $this->googleKey();
        try {
            $res = $this->http()->withHeaders([
                'X-Goog-Api-Key' => $key,
                'X-Goog-FieldMask' => 'places.displayName,places.formattedAddress,places.location',
            ])->post('https://places.googleapis.com/v1/places:searchText', $body);
        } catch (Throwable) {
            throw new GeoException('Layanan Google Maps tidak dapat dihubungi.');
        }
        if (! $res->ok()) {
            throw new GeoException('Google Maps menolak permintaan pencarian: '.($res->json('error.message') ?: 'kode '.$res->status()));
        }

        return collect($res->json('places', []))->map(fn ($p) => [
            'name' => (string) ($p['displayName']['text'] ?? ''),
            'address' => (string) ($p['formattedAddress'] ?? ''),
            'lat' => (float) ($p['location']['latitude'] ?? 0),
            'lng' => (float) ($p['location']['longitude'] ?? 0),
        ])->filter(fn ($p) => Geo::isValidCoordinate($p['lat'], $p['lng']))->values()->all();
    }

    private function googleReverse(float $lat, float $lng): array
    {
        $key = $this->googleKey();
        try {
            $res = $this->http()->get('https://maps.googleapis.com/maps/api/geocode/json', [
                'latlng' => "{$lat},{$lng}", 'language' => 'id', 'key' => $key,
            ]);
        } catch (Throwable) {
            throw new GeoException('Layanan Google Maps tidak dapat dihubungi.');
        }
        $json = $res->json();
        if (($json['status'] ?? '') !== 'OK' || empty($json['results'][0])) {
            throw new GeoException('Alamat untuk titik ini tidak ditemukan ('.($json['status'] ?? 'tanpa status').').');
        }
        $addr = (string) $json['results'][0]['formatted_address'];

        return ['name' => explode(',', $addr)[0], 'address' => $addr, 'lat' => $lat, 'lng' => $lng];
    }

    private function googleRoute(float $fLat, float $fLng, float $tLat, float $tLng): array
    {
        $key = $this->googleKey();
        try {
            $res = $this->http()->get('https://maps.googleapis.com/maps/api/directions/json', [
                'origin' => "{$fLat},{$fLng}", 'destination' => "{$tLat},{$tLng}", 'mode' => 'driving', 'language' => 'id', 'key' => $key,
            ]);
        } catch (Throwable) {
            throw new GeoException('Layanan Google Maps tidak dapat dihubungi.');
        }
        $json = $res->json();
        if (($json['status'] ?? '') !== 'OK' || empty($json['routes'][0]['legs'][0])) {
            throw new GeoException('Rute berkendara tidak ditemukan ('.($json['status'] ?? 'tanpa status').').');
        }
        $leg = $json['routes'][0]['legs'][0];

        return [
            'distance_km' => round(((float) $leg['distance']['value']) / 1000, 2),
            'duration_min' => (int) ceil(((float) $leg['duration']['value']) / 60),
            'polyline' => (string) $json['routes'][0]['overview_polyline']['points'],
            'provider' => 'google',
        ];
    }

    /* --------------------------- umum ---------------------------- */

    private function googleKey(): string
    {
        $key = GeoSettings::googleKey();
        if (! $key) {
            throw new GeoException('Kunci Google Maps belum diisi. Admin: Pengaturan > Peta & Rute.');
        }

        return $key;
    }

    private function http(): PendingRequest
    {
        $contact = GeoSettings::contactEmail();

        return Http::timeout((int) config('asdrive.geo.timeout', 10))->retry(1, 300, throw: false)
            ->withUserAgent('ASDrive/1.0 (PT Usaha Adi Sanggoro'.($contact ? '; '.$contact : '').')')
            ->acceptJson();
    }

    private function assertCoordinate(float $lat, float $lng): void
    {
        if (! Geo::isValidCoordinate($lat, $lng)) {
            throw new GeoException('Koordinat tidak valid.');
        }
    }
}
