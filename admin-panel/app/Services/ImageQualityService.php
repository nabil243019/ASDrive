<?php

namespace App\Services;

use App\Exceptions\BookingException;
use Illuminate\Http\UploadedFile;

/**
 * Pemeriksaan sederhana kejernihan foto (deteksi foto buram) di sisi server.
 *
 * Metode: varians Laplacian pada citra keabuan yang diperkecil. Foto tajam punya
 * banyak tepi sehingga variansnya besar; foto buram variansnya kecil. Ambang dapat
 * diatur di config/asdrive.php (uploads.min_sharpness; 0 = nonaktif). Ini heuristik
 * — bukan jaminan terbaca — sehingga ambangnya sengaja longgar.
 */
class ImageQualityService
{
    private const MAX_SIDE = 640;

    /** @throws BookingException bila foto terlalu kecil atau buram */
    public function assertClear(UploadedFile $file, string $label = 'Foto odometer'): void
    {
        $threshold = (float) config('asdrive.uploads.min_sharpness', 0);
        $minSide = (int) config('asdrive.uploads.min_side_px', 0);
        if ($threshold <= 0 && $minSide <= 0) {
            return;
        }
        if (! function_exists('imagecreatefromstring')) {
            return; // Ekstensi GD tidak ada: pemeriksaan dilewati (didokumentasikan).
        }

        $info = @getimagesize($file->getRealPath());
        if ($info === false) {
            throw new BookingException("{$label} tidak dapat dibaca sebagai gambar. Ambil ulang fotonya.");
        }
        if ($minSide > 0 && min($info[0], $info[1]) < $minSide) {
            throw new BookingException("{$label} resolusinya terlalu kecil. Ambil ulang dengan kamera, dekatkan ke odometer.");
        }
        if ($threshold <= 0) {
            return;
        }

        $score = $this->sharpness($file->getRealPath());
        if ($score !== null && $score < $threshold) {
            throw new BookingException("{$label} terlihat buram. Tahan HP dengan stabil, pastikan angka odometer fokus, lalu ambil ulang.");
        }
    }

    /** Varians Laplacian (semakin besar semakin tajam); null bila gambar tak dapat diproses. */
    public function sharpness(string $path): ?float
    {
        $data = @file_get_contents($path);
        $img = $data === false ? false : @imagecreatefromstring($data);
        if (! $img) {
            return null;
        }

        $w = imagesx($img);
        $h = imagesy($img);
        $scale = min(1.0, self::MAX_SIDE / max($w, $h));
        if ($scale < 1.0) {
            $small = imagescale($img, max(3, (int) round($w * $scale)), max(3, (int) round($h * $scale)));
            if ($small) {
                $img = $small;
                $w = imagesx($img);
                $h = imagesy($img);
            }
        }
        if ($w < 3 || $h < 3) {
            return null;
        }

        // Matriks keabuan.
        $g = [];
        for ($y = 0; $y < $h; $y++) {
            $row = [];
            for ($x = 0; $x < $w; $x++) {
                $c = imagecolorat($img, $x, $y);
                $row[$x] = (int) round(0.299 * (($c >> 16) & 255) + 0.587 * (($c >> 8) & 255) + 0.114 * ($c & 255));
            }
            $g[$y] = $row;
        }

        $n = 0;
        $sum = 0.0;
        $sumSq = 0.0;
        for ($y = 1; $y < $h - 1; $y++) {
            for ($x = 1; $x < $w - 1; $x++) {
                $lap = -4 * $g[$y][$x] + $g[$y - 1][$x] + $g[$y + 1][$x] + $g[$y][$x - 1] + $g[$y][$x + 1];
                $sum += $lap;
                $sumSq += $lap * $lap;
                $n++;
            }
        }
        if ($n === 0) {
            return null;
        }
        $mean = $sum / $n;

        return round($sumSq / $n - $mean * $mean, 2);
    }
}
