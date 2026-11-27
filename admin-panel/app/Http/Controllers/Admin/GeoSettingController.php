<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\Geo\GeoException;
use App\Services\GeoService;
use App\Support\GeoSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\View\View;

/** Pengaturan penyedia peta/pencarian/rute untuk aplikasi karyawan. Kunci Google dienkripsi, tidak pernah ditampilkan ulang. */
class GeoSettingController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function edit(): View
    {
        return view('admin.settings.geo', [
            'provider' => GeoSettings::provider(),
            'hasKey' => GeoSettings::hasGoogleKey(),
            'nominatim' => GeoSettings::nominatimUrl(),
            'osrm' => GeoSettings::osrmUrl(),
            'contact' => GeoSettings::contactEmail(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'provider' => ['required', 'in:osm,google'],
            'google_key' => ['nullable', 'string', 'max:200'],
            'nominatim_url' => ['required', 'url', 'max:200'],
            'osrm_url' => ['required', 'url', 'max:200'],
            'contact_email' => ['nullable', 'email', 'max:150'],
        ], [
            'provider.in' => 'Penyedia peta tidak dikenal.',
            'nominatim_url.url' => 'Alamat Nominatim harus berupa URL yang valid.',
            'osrm_url.url' => 'Alamat OSRM harus berupa URL yang valid.',
        ]);

        if ($d['provider'] === 'google' && empty($d['google_key']) && ! GeoSettings::hasGoogleKey()) {
            return back()->withInput()->withErrors(['google_key' => 'Kunci API Google wajib diisi untuk memakai Google Maps.']);
        }

        $values = [
            'provider' => $d['provider'],
            'nominatim_url' => rtrim($d['nominatim_url'], '/'),
            'osrm_url' => rtrim($d['osrm_url'], '/'),
            'contact_email' => $d['contact_email'] ?? '',
        ];
        if (! empty($d['google_key'])) {
            $values['google_key'] = Crypt::encryptString(trim($d['google_key']));
        }
        GeoSettings::save($values);
        $this->audit->log('settings.geo_updated', null, null, ['provider' => $d['provider'], 'google_key_changed' => ! empty($d['google_key'])]);

        return back()->with('success', 'Pengaturan peta disimpan.');
    }

    /** Uji nyata: cari tempat, alamat dari koordinat, dan rute. Hasilnya apa adanya dari penyedia. */
    public function test(GeoService $geo): RedirectResponse
    {
        try {
            $places = $geo->search('Tunjungan Plaza Surabaya');
            $rev = $geo->reverse(-7.2575, 112.7521);
            $route = $geo->route(-7.2575, 112.7521, -7.2910, 112.7340);
        } catch (GeoException $e) {
            return back()->with('error', 'Tes gagal: '.$e->getMessage());
        }

        return back()->with('success', sprintf(
            'Tes berhasil (%s): pencarian %d hasil; alamat titik uji "%s"; rute uji %.1f km, %d menit.',
            GeoSettings::provider(), count($places), mb_substr($rev['address'], 0, 80), $route['distance_km'], $route['duration_min']
        ));
    }
}
