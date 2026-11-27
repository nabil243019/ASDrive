<?php

use Illuminate\Support\Facades\Schedule;

/*
| Tugas terjadwal. Di server jalankan satu cron:
|   * * * * * cd /path/ke/backend && php artisan schedule:run >> /dev/null 2>&1
*/

// Batalkan otomatis pesanan yang tidak diambil sampai tanggal ambil terlewat (menjaga kendaraan tidak tertahan selamanya).
Schedule::command('bookings:maintain')->everyFiveMinutes()->withoutOverlapping();

// Pemantauan perjalanan (lokasi dimatikan, sinyal lokasi hilang, alarm di ponsel peminjam). Tiap menit.
Schedule::command('trips:monitor')->everyMinute()->withoutOverlapping();

// Pengiriman notifikasi yang macet diantrekan ulang / ditandai gagal.
Schedule::command('notifications:redeliver')->everyTenMinutes()->withoutOverlapping();

// Pekerja antrean (alternatif cron bila tidak memakai supervisor): proses antrean lalu berhenti.
// Di produksi disarankan supervisor: php artisan queue:work --tries=0 --max-time=3600

// Retensi data & pembersihan token.
Schedule::command('asdrive:purge')->dailyAt('02:30');
// Retensi riwayat peminjaman: hapus foto + jejak lokasi setelah 7 hari (ringkasan tetap).
Schedule::command('asdrive:bersihkan-riwayat')->dailyAt('02:45');
Schedule::command('auth:clear-resets')->hourly();
Schedule::command('sanctum:prune-expired --hours=24')->daily();
