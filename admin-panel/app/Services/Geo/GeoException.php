<?php

namespace App\Services\Geo;

use RuntimeException;

/** Kegagalan layanan peta/rute; pesannya aman ditampilkan ke pengguna. */
class GeoException extends RuntimeException {}
