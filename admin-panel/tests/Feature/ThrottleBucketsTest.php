<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Laravel memakai satu "ember" pembatas per pengguna untuk semua rute throttle tanpa nama/awalan.
 * Akibatnya pengiriman lokasi tiap 5 detik bisa menghabiskan jatah tombol "Kirim Pengembalian".
 * Setiap rute ber-throttle wajib punya awalan (ember) sendiri.
 */
class ThrottleBucketsTest extends TestCase
{
    public function test_setiap_rute_throttle_punya_ember_sendiri(): void
    {
        $seen = [];
        foreach (Route::getRoutes() as $route) {
            foreach ($route->middleware() as $mw) {
                if (! is_string($mw) || ! str_starts_with($mw, 'throttle:')) {
                    continue;
                }
                $parts = explode(',', substr($mw, 9));
                if (count($parts) === 1) {
                    continue; // pembatas bernama (RateLimiter::for) punya ember sendiri
                }
                $this->assertGreaterThanOrEqual(3, count($parts), 'Rute '.$route->uri().' memakai throttle tanpa awalan: '.$mw);
                $prefix = $parts[2];
                $this->assertArrayNotHasKey($prefix, $seen, 'Awalan throttle ganda: '.$prefix.' ('.$route->uri().' dan '.($seen[$prefix] ?? '').')');
                $seen[$prefix] = $route->uri();
            }
        }
        $this->assertNotEmpty($seen);
    }
}
