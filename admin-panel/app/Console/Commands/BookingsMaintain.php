<?php

namespace App\Console\Commands;

use App\Services\BookingService;
use Illuminate\Console\Command;

class BookingsMaintain extends Command
{
    protected $signature = 'bookings:maintain';

    protected $description = 'Batalkan otomatis pesanan yang tidak diambil sampai tanggal ambilnya terlewat';

    public function handle(BookingService $bookings): int
    {
        $expired = $bookings->expireNoShows();

        $this->info("Pesanan dibatalkan otomatis (tidak diambil): {$expired}.");

        return self::SUCCESS;
    }
}
