<?php

namespace App\Console\Commands;

use App\Services\Tracking\TripTrackingService;
use Illuminate\Console\Command;

class TripsMonitor extends Command
{
    protected $signature = 'trips:monitor';

    protected $description = 'Memantau perjalanan berjalan: sinyal hilang, lokasi belum dinyalakan, dan alarm di ponsel peminjam.';

    public function handle(TripTrackingService $tracking): int
    {
        $r = $tracking->monitor();
        $this->info('Pemantauan perjalanan selesai: '.collect($r)->map(fn ($v, $k) => "$k=$v")->implode(', '));

        return self::SUCCESS;
    }
}
