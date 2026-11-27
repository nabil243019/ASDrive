# Panduan Instalasi (Pengembangan & Produksi)

ASDrive adalah **satu aplikasi Laravel**: panel admin (`/admin`) dan aplikasi web teknisi (`/app`) berjalan dari server yang sama. Tidak ada aplikasi Android atau Flutter yang perlu dibangun.

## Kebutuhan
PHP 8.3 (ekstensi: mbstring, xml, curl, zip, gd, pdo_mysql, openssl, intl), Composer 2, MySQL 8.0+ atau MariaDB 10.6+. Node.js **tidak** diperlukan. Pemindai QR (jsQR) disertakan di `public/vendor/`; **Bootstrap, ikon, flatpickr, dan Leaflet dimuat dari CDN (jsDelivr)**, jadi HP dan komputer pengguna perlu akses internet ke CDN tersebut (peta OpenStreetMap juga butuh internet).

## 1. Panel admin, aplikasi web, dan API
```bash
cd admin-panel
composer install
cp .env.example .env
php artisan key:generate
```
Buat basis data & pengguna (isi sandi Anda sendiri; nama bebas, contoh di bawah):
```sql
CREATE DATABASE asdrive CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'asdrive_user'@'127.0.0.1' IDENTIFIED BY '<sandi-kuat>';
GRANT ALL PRIVILEGES ON asdrive.* TO 'asdrive_user'@'127.0.0.1';
```
(Instalasi lama yang memakai nama basis data lain, mis. `adidrive_schema`, **tidak perlu diganti**; cukup samakan `DB_DATABASE` di `.env`.)

Sesuaikan `DB_*` di `.env`, lalu:
```bash
php artisan migrate --force          # atau impor database/asdrive_schema.sql (lihat SKEMA_DATABASE.md)
php artisan asdrive:buat-admin       # administrator pertama; sandi diminta lewat prompt tersembunyi
php artisan serve                    # hanya pengembangan
```
**Data awal akun karyawan.** Migrasi saja menghasilkan basis data kosong. Untuk memuat 18 akun karyawan (3 Admin, 15 User) dari `database/data-awal/karyawan.csv`:
```bash
php artisan migrate --seed --force     # atau, bila migrasi sudah jalan: php artisan db:seed --force
```
Aman diulang (akun yang sudah ada dilewati). Login memakai **ID Karyawan** dan kata sandi di berkas itu; kata sandi awal sebaiknya diganti, dan berkas CSV dihapus dari server setelah dipakai (lihat `docs/IMPOR_PENGGUNA.md`). **Tidak ada data kendaraan**: administrator memasukkannya lewat panel (menu Kendaraan). Admin tambahan/lupa sandi admin: `php artisan asdrive:buat-admin`. Tidak ada `.env` atau sandi sistem di paket ini.

Panel admin: `http://localhost:8000/masuk`. **Teknisi masuk di alamat yang sama**; setelah login ia otomatis diarahkan ke `/app` (administrator ke `/admin`).

## 2. Antrean & jadwal (wajib agar notifikasi dan pelacakan berjalan)
```bash
php artisan queue:work --tries=3        # proses notifikasi (lihat DEPLOYMENT.md untuk supervisor)
* * * * * cd /path/admin-panel && php artisan schedule:run >> /dev/null 2>&1   # cron
```
Jadwal: `bookings:maintain` (5 mnt: batalkan otomatis pesanan yang tidak diambil), `trips:monitor` (1 mnt: sinyal hilang, alarm lokasi dimatikan berulang), `notifications:redeliver` (10 mnt), `asdrive:purge` (harian 02:30), **`asdrive:bersihkan-riwayat` (harian 02:45: retensi 7 hari)**, pembersihan token. Di Laragon/Windows: pakai Task Scheduler untuk `schedule:run` tiap menit, atau `php artisan schedule:work` di terminal terpisah saat pengembangan.

## 3. HTTPS (WAJIB untuk kamera, GPS, dan notifikasi di HP)
Peramban hanya mengizinkan **kamera, GPS, dan Web Push** pada halaman **HTTPS** atau `localhost`. Akibatnya:
- Komputer yang sama: `http://localhost:8000` sudah cukup untuk mencoba.
- **HP/tablet teknisi:** alamat `http://192.168.x.x` **tidak akan** mengizinkan kamera dan GPS. Gunakan alamat **HTTPS** yang sertifikatnya dipercaya HP, yaitu:
  1. **Produksi (disarankan):** domain/subdomain dengan sertifikat sah (mis. Let's Encrypt lewat Nginx/Apache atau reverse proxy kantor). Lihat `DEPLOYMENT.md`. Setelah itu isi `APP_URL=https://...` dan `SESSION_SECURE_COOKIE=true` di `.env`.
  2. **Uji dari HP saat pengembangan:** terowongan HTTPS seperti Cloudflare Tunnel atau ngrok yang mengarah ke `localhost:8000`, atau virtual host Laragon dengan SSL yang sertifikat akarnya dipasang manual di HP (lebih rumit).
- Sertifikat swatandatangani (self-signed) yang belum dipercaya HP membuat peramban menolak kamera/GPS atau menampilkan peringatan.
Bila halaman dibuka lewat HTTP biasa, aplikasi menampilkan pesan jelas ("Kamera/lokasi membutuhkan HTTPS") dan menyediakan cadangan pilih foto/foto QR dari galeri; **pelacakan lokasi tidak dapat dijalankan tanpa HTTPS**.

**Kunci notifikasi push (VAPID)** dibuat otomatis oleh server saat pertama dibutuhkan dan disimpan terenkripsi di basis data; tidak perlu diisi manual. Pengiriman push nyata belum diuji ke peramban/HP sungguhan (butuh HTTPS Anda).

## 4. Menyiapkan aplikasi untuk teknisi
1. Pastikan server berjalan di alamat HTTPS (bagian 3).
2. Berikan tautan `https://alamat-anda/` ke teknisi beserta email dan sandi akun mereka.
3. Di HP: buka tautan lewat Chrome (Android) atau Safari (iPhone), masuk, lalu **"Tambahkan ke Layar Utama"** agar terbuka layar penuh seperti aplikasi.
4. Saat pertama kali, izinkan **Kamera**, **Lokasi**, dan (opsional) **Notifikasi**. Di iPhone, notifikasi push web hanya tersedia setelah aplikasi ditambahkan ke Layar Utama (iOS 16.4+).
5. Cetak **QR Pengembalian** (panel admin > menu QR Pengembalian) dan tempel di pos satpam.

## 5. Email (untuk lupa sandi dan notifikasi email)
Isi `MAIL_MAILER=smtp` dan `MAIL_*` di `.env` (lihat `docs/NOTIFIKASI.md`). Dengan `MAIL_MAILER=log` email **tidak** terkirim; isinya hanya masuk ke `storage/logs`.

## 6. Akun karyawan (dibuat admin; tidak ada pendaftaran mandiri)
Tidak ada halaman daftar dan tidak ada API pendaftaran.
1. Administrator pertama: `php artisan asdrive:buat-admin` (sandi ≥ 12 karakter).
2. Karyawan/teknisi: panel > **Pengguna > Tambah Pengguna**: nama, email, sandi (≥ 10 karakter, huruf dan angka), nomor telepon, peran. Akun langsung aktif.
3. Berikan email dan sandi itu ke karyawan; sandi bisa diganti sendiri di **Profil** atau lewat "Lupa kata sandi".
4. Karyawan yang keluar: nonaktifkan akunnya (Pengguna > Nonaktifkan); sesinya langsung tidak berlaku.
5. Banyak akun sekaligus: impor CSV (`docs/IMPOR_PENGGUNA.md`).

## 7. Lokasi kantor (titik awal tetap)
Semua peminjaman berangkat dari kantor. Atur di **Pengaturan Aplikasi > Lokasi Kantor**: nama, alamat, lintang, bujur. **Koordinat bawaan hanya perkiraan sekitar Jl. Dr. Sumeru, Bogor**; buka Google Maps, klik kanan titik kantor, salin koordinatnya. Koordinat ini juga dipakai untuk memeriksa posisi saat memindai QR pengembalian.

## 8. Pelacakan perjalanan
Tidak perlu alat GPS atau koneksi vendor. Posisi berasal dari ponsel peminjam yang membuka halaman ASDrive. Isi **nomor telepon** setiap karyawan agar admin dapat menelepon dari **Lacak Kendaraan**. Aturan (radius tiba, ulang alarm, interval kirim) ada di **Pengaturan Aplikasi > Pelacakan Perjalanan**; nilai bawaan di `config/asdrive.php`. Batasan penting (halaman harus terbuka): `docs/PELACAKAN_PERJALANAN.md`.

## 9. Pengujian
```bash
php artisan test                      # SQLite memori (3 tes konkurensi dilewati)
DB_CONNECTION=mysql DB_DATABASE=asdrive_test DB_USERNAME=... DB_PASSWORD=... php artisan test   # termasuk konkurensi nyata
```
Uji browser (Playwright, opsional): `tests/ui/` (lihat `tests/TEST_REPORT.md`).

## Memperbarui instalasi lama (dari versi Android / sebelum revisi 21 Nov 2026)
1. Cadangkan basis data dan folder `storage/` (`docs/BACKUP_RESTORE.md`).
2. Ambil kode baru, `composer install --no-dev`, lalu `php artisan migrate --force`.
3. Yang dilakukan migrasi `2026_11_21_*` terhadap **data lama**:
   - `pickup_at` dipotong menjadi **tanggal ambil** (`pickup_date`); jam, tanggal kembali, perpanjangan waktu, dan jejak pengembalian awal dihapus.
   - Status `late` (terlambat) menjadi `in_use`; peringatan `long_stop` yang terbuka ditutup.
   - `finished_at` diisi dari waktu pengembalian/pembatalan/keputusan agar retensi 7 hari berjalan.
   - **Peminjaman lama yang sudah selesai lebih dari 7 hari akan dibersihkan (foto dan jejak lokasi) pada pembersihan harian pertama.** Bila Anda ingin menahannya, set `RETENTION_DETAIL_DAYS=0` dulu.
   - Pengembalian lama tidak punya bukti QR (kolom kosong, ditampilkan sebagai "sebelum ada QR").
4. Buka **QR Pengembalian** di panel admin dan cetak untuk pos satpam. Tanpa QR tercetak, teknisi tidak bisa menyelesaikan pengembalian.
5. Aplikasi Android lama berhenti dipakai: token API lama masih berlaku sampai kedaluwarsa, tetapi teknisi sebaiknya memakai aplikasi web. Notifikasi FCM tidak lagi menjadi saluran bawaan (jadi Web Push).
6. Dicoba nyata di MariaDB 10.11: instalasi baru, upgrade dari data lama, dan rollback (lihat `tests/TEST_REPORT.md`).

## Mengatasi masalah umum
**Ekspor Excel gagal dengan pesan `Class "ZipArchive" not found`:** ekstensi PHP `zip` belum aktif. Di Laragon: klik kanan ikon Laragon → PHP → Ekstensi → centang `zip`, atau hapus `;` pada baris `;extension=zip` di `php.ini`, mulai ulang server, lalu cek `php -m`. PHP web dan PHP terminal bisa memakai `php.ini` berbeda.
Masalah lain: `docs/TROUBLESHOOTING.md`.
