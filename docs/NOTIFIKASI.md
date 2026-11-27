# Notifikasi (Dalam Aplikasi, Web Push, Email, WhatsApp)

Alur: peristiwa → `app_notifications` (dalam aplikasi) + satu baris `notification_deliveries` per kanal eksternal → antrean `SendNotificationDelivery`.
Status pengiriman: `queued`, `sending`, `sent` (diterima penyedia), `delivered` (**hanya** dari webhook WhatsApp), `failed`, `skipped` (kanal belum dikonfigurasi/tidak ada penerima). Antre ≠ terkirim. Percobaan ulang terbatas (`NOTIFY_TRIES`). Riwayat: menu **Riwayat Notifikasi**; status kanal: **Status Integrasi**. Kanal per peristiwa: `config/notifications.php`.

## Kanal
| Kanal | Untuk | Catatan |
|---|---|---|
| Dalam aplikasi (`database`) | Admin dan teknisi | Lonceng di panel dan di aplikasi web `/app`; aplikasi memeriksa notifikasi baru tiap ±20 detik saat terbuka |
| **Web Push** (`webpush`) | Admin (panel) dan **teknisi (aplikasi web)** | Notifikasi sistem saat tab/aplikasi tidak di depan. **Hanya HTTPS** (atau `localhost`); iPhone hanya bila aplikasi sudah ditambahkan ke Layar Utama (iOS 16.4+) |
| Email | Sesuai peristiwa | Butuh SMTP |
| WhatsApp | Persetujuan/penolakan/pindah tanggal | Butuh template Meta; hanya pengguna opt-in |
| FCM (`push`) | Hanya bila klien mobile dipasang | **Bukan lagi saluran bawaan** (aplikasi Android dihentikan); kode dan konfigurasi tetap ada |

## Peristiwa
- Peminjaman: `booking_created`, `booking_approved`, `booking_rejected`, `booking_cancelled`, `booking_vehicle_changed`, `booking_rescheduled` (tanggal ambil dipindah admin), `vehicle_checkout`, `vehicle_checkin`.
- Perjalanan: `trip_location_off` (admin), `trip_signal_lost` (admin), `trip_not_started` (admin), `trip_arrived` ("sudah tiba"), `trip_destination_changed` (ganti tujuan), `trip_driver_alarm` (alarm ke peminjam), `trip_ignored`.
- Akun: `user_registered`, `account_approved`, `account_rejected`.
**Dihapus pada revisi 21 Nov 2026:** semua pengingat (jadwal ambil/kembali, foto odometer), tambah waktu, keterlambatan, dan peringatan "berhenti terlalu lama". Mobil yang sekadar berhenti tidak menghasilkan notifikasi.

## Notifikasi keras
**Panel admin:** untuk notifikasi penting panel membunyikan sirene ±9 detik, getar, toast, dan judul tab berkedip. Peramban hanya mengizinkan bunyi setelah satu klik: tekan ikon pengeras suara di bilah atas (disimpan).
**Aplikasi web teknisi:** alarm **lokasi dimatikan** berbentuk layar merah penuh dengan bunyi (WebAudio) dan getar; berulang sampai lokasi menyala. Ini bergantung pada halaman yang terbuka, bukan push (lihat `PELACAKAN_PERJALANAN.md`). Notifikasi sistem (Web Push) hanya menampilkan pemberitahuan, tidak menjamin bunyi alarm.

## Web Push (VAPID)
Kunci VAPID **dibuat otomatis** saat pertama dibutuhkan dan disimpan terenkripsi di `system_settings`. Pengguna mengaktifkan lewat tombol di panel (admin) atau di **Profil** aplikasi web (teknisi); peramban meminta izin. Langganan disimpan di `push_subscriptions`; langganan kedaluwarsa dihapus otomatis. Mengetuk notifikasi membuka halaman yang sesuai (`/admin/peminjaman/{id}` atau `/app/peminjaman/{id}`).

## Antrean
`QUEUE_CONNECTION=database`; jalankan `php artisan queue:work --tries=3` (supervisor, lihat DEPLOYMENT.md). Tanpa worker, notifikasi tetap `queued`.

## Email (SMTP)
Isi `MAIL_MAILER=smtp`, `MAIL_HOST/PORT/USERNAME/PASSWORD/SCHEME`, `MAIL_FROM_*`. `MAIL_MAILER=log` tidak mengirim apa pun. Uji: buat peminjaman → setujui, cek `Riwayat Notifikasi` berstatus `sent` dan kotak masuk.

## WhatsApp (Cloud API)
Hanya **template yang disetujui Meta**, dan hanya pengguna yang **opt-in** (di Profil). Isi `WHATSAPP_ENABLED=true`, `WHATSAPP_PHONE_NUMBER_ID`, `WHATSAPP_ACCESS_TOKEN`, `WHATSAPP_APP_SECRET`, `WHATSAPP_WEBHOOK_VERIFY_TOKEN`, nama template `WA_TPL_BOOKING_APPROVED`, `WA_TPL_BOOKING_REJECTED`, `WA_TPL_BOOKING_RESCHEDULED`. Daftarkan webhook `https://domain/api/webhooks/whatsapp` di Meta; tanda tangan HMAC diverifikasi.

## FCM (hanya bila klien mobile dipasang kelak)
`FCM_ENABLED=true`, `FCM_PROJECT_ID`, `FCM_CREDENTIALS_PATH` (JSON akun layanan **di luar repositori**), lalu tambahkan `push` ke kanal peristiwa di `config/notifications.php`. Token didaftarkan via `POST /api/devices`.

## Status pengujian
Semua kanal diuji otomatis dengan penyedia tiruan (HTTP fake). **Pengiriman nyata (SMTP, Web Push ke peramban sungguhan, WhatsApp, FCM) belum diuji** karena butuh kredensial dan domain HTTPS Anda.
