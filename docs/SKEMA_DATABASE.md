# Skema Basis Data

Sumber kebenaran: **migrasi Laravel** (`admin-panel/database/migrations`). `database/asdrive_schema.sql` adalah dump struktur (tanpa data) yang dihasilkan dari basis data **MariaDB 10.11** hasil migrasi; `database/verify-schema.sh` membuktikan keduanya identik (hasil di `tests/reports/verify-schema.txt`). Diagram: `docs/erd/ERD_ASDrive.html` (27 tabel, 42 relasi).

Impor tanpa Laravel (instalasi **baru** saja): `mysql -u USER -p asdrive < database/asdrive_schema.sql`, lalu `php artisan asdrive:buat-admin`. Dump sudah memuat tabel `migrations` terisi. Untuk instalasi **lama** berisi data, jalankan `php artisan migrate --force` (jangan impor dump).

| Tabel | Fungsi |
|---|---|
| users | Admin & karyawan/teknisi; kontak, opt-in WhatsApp, preferensi notifikasi (kolom status verifikasi/persetujuan pendaftaran lama tetap ada tetapi tidak dipakai: tidak ada pendaftaran mandiri) |
| vehicles | Kendaraan (merek, model, plat, status, odometer) |
| bookings | Peminjaman: **`pickup_date`** (tanggal ambil saja), tujuan & koordinat, rute (jarak, durasi, polyline), status, keputusan admin, **`finished_at`** (patokan retensi), **`detail_purged_at`** (foto/jejak sudah dihapus) |
| booking_status_histories | Riwayat perubahan status |
| booking_destination_changes | **Riwayat ganti tujuan**: titik awal (GPS), tujuan lama, tujuan baru, alasan (opsional), jarak rute baru |
| frequent_destinations | **Tujuan yang sering dikunjungi** per pengguna (nama, koordinat, jumlah pakai, terakhir dipakai; unik per pengguna+`place_key`) |
| vehicle_checkouts | Catatan pengambilan (foto odometer; angka odometer opsional diisi admin) |
| vehicle_checkins | Catatan pengembalian: foto odometer, angka akhir, jarak, dan **bukti QR pos satpam** (`qr_verified_at`, `qr_lat`, `qr_lng`, `qr_distance_m`, `qr_location_ok`) |
| vehicle_photos | Foto odometer (berkas privat; dihapus oleh retensi 7 hari) |
| trip_locations | Titik lokasi ponsel peminjam selama peminjaman (dihapus oleh retensi) |
| trip_tracks | Status pelacakan per peminjaman (1:1): menunggu/aktif/lokasi dimatikan/sinyal hilang/tiba/selesai, posisi & kecepatan terakhir, jarak ke tujuan |
| planned_routes / planned_route_points | Rute terencana per peminjaman |
| trip_alerts / trip_alert_events | Peringatan perjalanan (lokasi dimatikan, sinyal hilang, belum menyalakan, pesan admin; satu terbuka per `incident_key`) dan riwayat penanganannya |
| app_notifications | Notifikasi dalam aplikasi |
| notification_deliveries | Pengiriman per kanal (status, percobaan, galat) |
| push_subscriptions | Langganan Web Push peramban (admin dan teknisi) |
| device_tokens | Token FCM (hanya bila klien mobile dipasang) |
| integration_logs | Log panggilan integrasi (rahasia disamarkan) |
| audit_logs | Jejak audit append-only |
| system_settings | Pengaturan operasional (Lokasi Kantor, aturan pelacakan, **token QR pengembalian**, retensi) |
| password_reset_tokens, personal_access_tokens | Reset sandi, token API |
| jobs, failed_jobs, migrations | Infrastruktur Laravel |

**Dihapus pada revisi 21 Nov 2026:** tabel `booking_extensions` (tambah waktu); kolom `pickup_at`, `return_at`, `early_odometer_at` di `bookings`; kolom keterlambatan/pengembalian awal di `vehicle_checkins`.

Kunci asing: seluruh relasi memakai FK. Indeks utama: `bookings` pada `pickup_date`, `(vehicle_id,status)` (juga melayani FK dan pemeriksaan kendaraan terpakai) dan `(user_id,status)`; `trip_locations` per (peminjaman, waktu).
Hapus-lunak tidak dipakai (keputusan): entitas dinonaktifkan, data historis tetap utuh. Retensi: `asdrive:bersihkan-riwayat` (7 hari, foto/jejak) dan `asdrive:purge` (log dan notifikasi lama).
