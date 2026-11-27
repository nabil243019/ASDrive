<?php

/*
|--------------------------------------------------------------------------
| Notifikasi ASDrive
|--------------------------------------------------------------------------
| Kanal: database (dalam aplikasi/dasbor), email, push (Firebase Cloud Messaging),
| whatsapp (WhatsApp Business Platform / Cloud API).
|
| Semua kredensial dibaca dari .env. Kanal yang belum dikonfigurasi TIDAK dianggap
| berhasil: baris riwayat pengiriman diberi status "skipped" (dilewati) beserta alasannya.
*/

return [
    // Kanal per jenis peristiwa. "database" selalu dianjurkan agar ada jejak di dalam aplikasi.
    'events' => [
        'booking_created' => ['database', 'email', 'webpush'],
        'booking_approved' => ['database', 'webpush', 'email', 'whatsapp'],
        'booking_rejected' => ['database', 'webpush', 'email', 'whatsapp'],
        'booking_cancelled' => ['database', 'webpush', 'email'],
        'booking_vehicle_changed' => ['database', 'webpush', 'email'],
        'booking_rescheduled' => ['database', 'webpush', 'email', 'whatsapp'],
        'vehicle_checkout' => ['database'],
        'vehicle_checkin' => ['database'],
        // Pelacakan perjalanan lewat ponsel peminjam
        'trip_location_off' => ['database', 'webpush'],
        'trip_signal_lost' => ['database', 'webpush'],
        'trip_not_started' => ['database', 'webpush'],
        'trip_ignored' => ['database', 'webpush'],
        'trip_arrived' => ['database', 'webpush'],
        'trip_destination_changed' => ['database', 'webpush'],
        'trip_driver_alarm' => ['database', 'webpush'],
        'user_registered' => ['database', 'email', 'webpush'],
        'account_approved' => ['database', 'email', 'webpush'],
        'account_rejected' => ['email'],
    ],

    // Percobaan ulang pengiriman (antrean). Jumlah percobaan dibatasi; jeda dalam detik.
    'retry' => [
        'tries' => (int) env('NOTIFY_TRIES', 5),
        'backoff' => [30, 120, 600, 1800],
    ],

    'email' => [
        // Email hanya dikirim bila pengaturan MAIL_* valid (MAIL_MAILER bukan "log"/"array" di produksi).
        'enabled' => (bool) env('NOTIFY_EMAIL_ENABLED', true),
    ],

    'push' => [
        'enabled' => (bool) env('FCM_ENABLED', false),
        // Berkas JSON akun layanan Firebase (service account). JANGAN dimasukkan ke repositori.
        'credentials_path' => env('FCM_CREDENTIALS_PATH'),
        'project_id' => env('FCM_PROJECT_ID'),
        'timeout' => (int) env('FCM_TIMEOUT', 10),
        'oauth_token_url' => 'https://oauth2.googleapis.com/token',
        'send_url' => 'https://fcm.googleapis.com/v1/projects/{project}/messages:send',
    ],

    'whatsapp' => [
        'enabled' => (bool) env('WHATSAPP_ENABLED', false),
        'api_version' => env('WHATSAPP_API_VERSION', 'v21.0'),
        'base_url' => env('WHATSAPP_BASE_URL', 'https://graph.facebook.com'),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
        'access_token' => env('WHATSAPP_ACCESS_TOKEN'),
        // Untuk verifikasi webhook (GET) dan tanda tangan X-Hub-Signature-256 (POST).
        'verify_token' => env('WHATSAPP_WEBHOOK_VERIFY_TOKEN'),
        'app_secret' => env('WHATSAPP_APP_SECRET'),
        'timeout' => (int) env('WHATSAPP_TIMEOUT', 10),
        // Hanya pesan TEMPLATE yang disetujui Meta yang dikirim (tidak ada pesan bebas).
        // Nama template harus sama persis dengan yang disetujui di WhatsApp Manager.
        // "params" = urutan data untuk {{1}}, {{2}}, ... pada isi template.
        'templates' => [
            'booking_approved' => ['name' => env('WA_TPL_BOOKING_APPROVED', 'asdrive_booking_approved'), 'language' => 'id', 'params' => ['vehicle', 'pickup']],
            'booking_rejected' => ['name' => env('WA_TPL_BOOKING_REJECTED', 'asdrive_booking_rejected'), 'language' => 'id', 'params' => ['vehicle', 'reason']],
            'booking_rescheduled' => ['name' => env('WA_TPL_BOOKING_RESCHEDULED', 'asdrive_booking_rescheduled'), 'language' => 'id', 'params' => ['vehicle', 'pickup']],
        ],
    ],
];
