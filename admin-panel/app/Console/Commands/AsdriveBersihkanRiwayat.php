<?php

namespace App\Console\Commands;

use App\Services\RetentionService;
use Illuminate\Console\Command;

class AsdriveBersihkanRiwayat extends Command
{
    protected $signature = 'asdrive:bersihkan-riwayat {--dry-run : Hanya hitung, jangan hapus}';

    protected $description = 'Hapus detail (foto odometer, jejak lokasi) peminjaman yang sudah berakhir lebih dari batas retensi (bawaan 7 hari). Ringkasan tetap.';

    public function handle(RetentionService $retention): int
    {
        $dry = (bool) $this->option('dry-run');
        $r = $retention->purgeBookingDetails($dry);

        $this->line(($dry ? '[uji] ' : '')."Peminjaman diproses: {$r['bookings']}, foto: {$r['photos']}, titik lokasi: {$r['locations']}, peringatan: {$r['alerts']}".($dry ? ' (akan dihapus)' : ' (dihapus)'));

        return self::SUCCESS;
    }
}
