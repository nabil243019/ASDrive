<?php

/*
|--------------------------------------------------------------------------
| Konfigurasi ASDrive
|--------------------------------------------------------------------------
| Nilai di bawah ini adalah DEFAULT. Sebagian besar dapat diubah administrator
| melalui menu Pengaturan (tabel system_settings) tanpa mengubah kode.
| Lihat App\Support\Settings untuk daftar pengaturan yang dapat diubah.
*/

return [
    'name' => 'ASDrive',
    'company' => 'PT Usaha Adi Sanggoro (ASNET)',

    // Titik awal TETAP semua peminjaman (kantor). Dapat diubah di Pengaturan Aplikasi → Lokasi Kantor.
    // Koordinat bawaan hanya perkiraan sekitar Jl. Dr. Sumeru, Bogor; admin harus memeriksanya di peta.
    'office' => [
        'name' => env('OFFICE_NAME', 'PT Usaha Adi Sanggoro (ASNET)'),
        'address' => env('OFFICE_ADDRESS', 'Jalan Doktor Sumeru No. 23 E Kebon Kelapa, RT.02/RW.01, Menteng, Kecamatan Bogor Tengah, Kota Bogor, Jawa Barat 16111'),
        'lat' => env('OFFICE_LAT', '-6.5873'),
        'lng' => env('OFFICE_LNG', '106.7985'),
    ],

    'booking' => [
        // Peminjam hanya memilih TANGGAL AMBIL (tanpa tanggal/jam kembali). Kendaraan dianggap terpakai sampai dikembalikan.
        // Tanggal ambil paling jauh N hari dari hari ini (0 = tanpa batas).
        'max_advance_days' => 90,
        // Pesanan "Menunggu Persetujuan" ikut menahan kendaraan (orang lain tidak bisa memilihnya).
        'pending_blocks_schedule' => true,
    ],

    // Pengembalian wajib memindai QR di pos satpam (bukti kendaraan sudah kembali di kantor).
    'return' => [
        // Posisi ponsel saat memindai dibandingkan dengan titik kantor; di luar radius ini diberi tanda peringatan.
        'office_radius_m' => 500,
        // true = pengembalian ditolak bila ponsel di luar radius. false = tetap diterima, hanya diberi tanda.
        'require_office_location' => false,
    ],

    // Pelacakan perjalanan memakai lokasi ponsel karyawan yang meminjam (bukan alat pelacak di kendaraan).
    // Yang dipantau hanya: lokasi dimatikan sebelum tiba, dan tiba di tujuan. Berhenti di jalan tidak memicu peringatan.
    'tracking' => [
        'arrival_radius_m' => 200,
        'arrival_confirm_points' => 2,
        'arrival_max_speed_kph' => 20,
        // Hanya untuk label "Bergerak/Berhenti" di peta Lacak Kendaraan.
        'idle_radius_m' => 60,
        'idle_speed_kph' => 3,
        'silence_minutes' => 3,
        'start_wait_minutes' => 5,
        'location_off_repeat_seconds' => 45,
        'location_off_max_repeats' => 30,
        'send_interval_seconds' => 5,
        'departure_distance_m' => 150,
        'max_accuracy_m' => 100,
    ],

    // Retensi data (hari). Dijalankan oleh perintah asdrive:purge dan asdrive:bersihkan-riwayat (terjadwal harian).
    'retention' => [
        // Foto odometer + jejak lokasi peminjaman yang sudah berakhir dihapus setelah N hari; ringkasan tetap (0 = tidak dihapus).
        'detail_days' => (int) env('RETENTION_DETAIL_DAYS', 7),
        'trip_locations_days' => (int) env('RETENTION_TRIP_LOCATIONS_DAYS', 90),
        'integration_logs_days' => (int) env('RETENTION_INTEGRATION_LOGS_DAYS', 60),
        'notification_deliveries_days' => (int) env('RETENTION_NOTIFICATION_DELIVERIES_DAYS', 180),
        'app_notifications_days' => (int) env('RETENTION_APP_NOTIFICATIONS_DAYS', 180),
        'resolved_alerts_days' => (int) env('RETENTION_RESOLVED_ALERTS_DAYS', 365),
        // Log audit TIDAK dihapus otomatis (append-only); arsipkan lewat prosedur backup.
    ],

    // Pencarian tempat, geocoding terbalik, dan rute (diproksi lewat server; kunci tidak pernah ke aplikasi).
    // 'osm' = Nominatim + OSRM (gratis, kebijakan penggunaan wajar; untuk produksi berat gunakan server sendiri
    // atau 'google'). Dapat diubah dari dasbor: Pengaturan > Peta & Rute.
    'geo' => [
        'provider' => env('GEO_PROVIDER', 'osm'),
        'google_key' => env('GOOGLE_MAPS_API_KEY'),
        'nominatim_url' => env('NOMINATIM_URL', 'https://nominatim.openstreetmap.org'),
        'osrm_url' => env('OSRM_URL', 'https://router.project-osrm.org'),
        'contact_email' => env('GEO_CONTACT_EMAIL', ''),
        'timeout' => (int) env('GEO_TIMEOUT', 10),
    ],

    'uploads' => [
        'disk' => 'private',
        'max_kb' => 5120,
        'mimes' => ['jpg', 'jpeg', 'png', 'webp'],
        // Pemeriksaan kejernihan foto odometer di server (varians Laplacian). 0 = nonaktif.
        // Nilai awal sengaja longgar; sesuaikan setelah mencoba dengan kamera HP sebenarnya.
        'min_sharpness' => (float) env('UPLOAD_MIN_SHARPNESS', 25),
        'min_side_px' => (int) env('UPLOAD_MIN_SIDE_PX', 480),
    ],

];
