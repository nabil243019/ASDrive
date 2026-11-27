# Referensi REST API ASDrive

Basis: `{APP_URL}/api`. JSON. **Tanggal ambil** berformat `Y-m-d` (zona Asia/Jakarta); peminjaman tidak punya jam maupun tanggal kembali.
Autentikasi: `Authorization: Bearer <token Sanctum>` (kecuali config, login, lupa/atur ulang sandi, webhook).
Galat: `{ "message": "...", "errors": { "kolom": ["..."] }, "code": "schedule_conflict" }`.
Status: 401 belum masuk, 403 tidak berwenang, 404, 409 bentrok/tidak aktif, 422 validasi, 429 terlalu banyak permintaan.

> **Aplikasi web teknisi (`/app`) tidak memakai token.** Ia memanggil jembatan JSON `/app/api/*` dengan **sesi + CSRF**; jembatan itu memakai **kontroler yang sama** dengan API di bawah (jalur dan isi permintaan/jawaban identik, mis. `/app/api/bookings/{id}/checkin`). Ada di `routes/web.php`. API bertoken tetap tersedia untuk klien lain (mobile, integrasi).

## Autentikasi & profil
| Metode | Path | Keterangan |
|---|---|---|
| GET | `/office` | Titik awal tetap (kantor): `name, address, lat, lng` |
| GET | `/auth/config` | `registration_enabled` (selalu false: akun hanya dibuat admin) dan nama perusahaan |
| POST | `/auth/login` | `email` (email **atau ID Karyawan**), `password`, `device_name?` → `{token, expires_at, user}`. Ditolak: 403 dengan `code` `account_inactive` dll. |
| POST | `/auth/logout`, GET `/auth/me` | Cabut token; profil |
| POST | `/auth/forgot-password`, `/auth/reset-password` | Respons anti-enumerasi; dibatasi laju |
| GET/PUT | `/profile` | PUT: `phone, email_notifications` |
| POST | `/profile/password` | `current_password, password, password_confirmation` (min. 10 karakter, huruf dan angka); token/sesi lain dicabut |
| POST/DELETE | `/devices` | Daftarkan/lepas token FCM (hanya bila klien mobile dipasang) |

## Kendaraan
- `GET /vehicles` (`bookable=1`, `search`), `GET /vehicles/{id}`.
- **`GET /vehicles/overview`**: semua kendaraan aktif untuk daftar hijau/merah. Tiap item: `id, brand, model, license_plate, label`, **`is_available`** (true = hijau), **`unavailable_reason`** (`in_use`, `reserved`, `maintenance`) dan, bila ditahan peminjaman, **`current_booking`**: `{ id, user: {id, name}, is_mine, status, since_date, since_label, ... }`. `since_label` contoh "Dipakai sejak 24 Nov 2026, belum dikembalikan". Untuk kendaraan milik pengguna lain hanya nama dan tanggal yang dikirim (tanpa tujuan/keperluan).

## Peminjaman
| Metode | Path | Keterangan |
|---|---|---|
| GET | `/bookings?scope=active\|history&status=&per_page=` | Teknisi: miliknya; admin: semua. Riwayat teknisi dibatasi 7 hari terakhir di aplikasi web |
| POST | `/bookings` | `vehicle_id`, **`pickup_date`** (`Y-m-d`), `destination`, `purpose`, `dest_lat`, `dest_lng` (wajib dari aplikasi), `notes?`, `contact_phone?`, `round_trip?` → 201. Titik awal selalu kantor (diisi server). **409 `schedule_conflict`** bila kendaraan sudah ditahan peminjaman lain |
| GET | `/bookings/{id}` | Detail, foto (selama belum dihapus retensi), riwayat status, **riwayat ganti tujuan**, bukti QR |
| POST | `/bookings/{id}/approve`, `/reject` | Admin. `reject`: `reason` |
| POST | `/bookings/{id}/cancel` | Peminjam (sebelum diambil) atau admin; `reason` |
| POST | `/bookings/{id}/checkout` | Multipart: **`odometer_photo`** (wajib). Hanya pada/setelah tanggal ambil, status Disetujui; 422 bila belum waktunya |
| POST | `/bookings/{id}/checkin` | Multipart: **`odometer_photo`** (wajib), **`qr_token`** (wajib; isi QR pos satpam `ASDRIVE-KEMBALI:<token>`), `lat?`, `lng?` (posisi saat memindai). **422** `errors.qr_token` bila QR salah |
| POST | `/bookings/{id}/destination` | **Ganti tujuan**: `destination, dest_lat, dest_lng` (wajib), `reason?` (opsional). Titik awal diambil server dari posisi GPS terakhir pelacak; 409/422 bila belum ada posisi atau peminjaman tidak sedang digunakan |
| GET | `/destinations/frequent` | Tujuan yang sering dikunjungi pengguna ini (urut terbanyak/terbaru) |
| DELETE | `/destinations/frequent/{id}` | Hapus satu tujuan dari riwayat pengguna ini |
Tujuan yang dipilih/dipakai otomatis masuk riwayat (`frequent_destinations`).

## Pelacakan (hanya pemilik peminjaman yang sedang digunakan)
| Metode | Path | Keterangan |
|---|---|---|
| POST | `/bookings/{id}/tracking/start` | Mulai; jawaban memuat `tracking.config` dan `should_stop` |
| POST | `/bookings/{id}/locations` | `points[]` (latitude, longitude, recorded_at, accuracy_m, speed_kph), maks. 100, idempoten |
| GET | `/bookings/{id}/tracking` | Status dan alarm menunggu |
| POST | `/bookings/{id}/tracking/events` | `type`: `location_off`, `location_on`, `permission_denied`, `arrived`, `alarm_ack` |
Rincian: `PELACAKAN_PERJALANAN.md`. Admin: `GET /admin/tracking`, `GET /admin/tracking/{booking}/trail`.

## Peta
`GET /geo/search?q=`, `GET /geo/reverse?lat=&lng=`, `POST /geo/route` (diproksi lewat server; kunci tidak pernah ke klien). Penyedia: OSM (Nominatim/OSRM) atau Google, diatur di Pengaturan > Peta & Rute.

## Foto dan notifikasi
- `GET /photos/{id}`: berkas foto odometer; hanya pemilik peminjaman atau admin (selain itu 404). Foto yang sudah dihapus retensi 7 hari menghasilkan 404.
- `GET /notifications`, `POST /notifications/read-all`, `POST /notifications/{id}/read`.

## Admin
`GET /admin/dashboard`, `GET /admin/reports`, serta seluruh panel `/admin/*` (web). Ekspor Excel: menu **Laporan**.

## Webhook
`GET|POST /webhooks/whatsapp` (verifikasi + tanda tangan HMAC).

## Batas laju
Tiap rute punya "ember" pembatas sendiri (mis. ambil/kembali 20/menit, kirim lokasi 120/menit, login 10/menit). Daftar lengkap ada di `routes/api.php` dan `routes/web.php`.

## Catatan
- Parameter dan jawaban lama untuk `pickup_at`, `return_at`, `start_location`, tambah waktu (`extensions`), dan `/vehicles/available|check|availability` **sudah dihapus**.
- Kontrak ini diuji otomatis: `tests/Feature/BookingApiTest.php`, `InspectionApiTest.php`, `TripTrackingTest.php`, `PortalWebTest.php` (jembatan `/app/api`).
