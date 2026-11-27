<?php

/*
| Proses pekerja untuk tes konkurensi. Dijalankan sebagai proses PHP TERPISAH:
|   php tests/Support/book_worker.php <user_id> <vehicle_id> <pickup_date> <start_at_microtime>
| Mencetak satu baris JSON: {"ok":true} atau {"ok":false,"code":...,"error":...}
*/

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

[$script, $userId, $vehicleId, $pickup, $startAt] = $argv;

// Barrier: semua pekerja menunggu waktu mulai yang sama agar benar-benar serentak.
while (microtime(true) < (float) $startAt) {
    usleep(200);
}

try {
    $user = App\Models\User::findOrFail($userId);
    app(App\Services\BookingService::class)->create($user, [
        'vehicle_id' => (int) $vehicleId, 'pickup_date' => $pickup,
        'start_location' => 'Kantor', 'destination' => 'Klien', 'purpose' => 'Uji konkurensi',
    ]);
    echo json_encode(['ok' => true]), "\n";
} catch (Throwable $e) {
    echo json_encode(['ok' => false, 'class' => class_basename($e), 'error' => mb_substr($e->getMessage(), 0, 200)]), "\n";
}
