# Laporan Pengujian ASDrive

Hanya perintah yang benar-benar dijalankan. Keluaran mentah ada di `tests/reports/`. Dijalankan ulang 24 November 2026, setelah revisi besar (tanggal ambil saja, QR pengembalian, ganti tujuan, retensi 7 hari, dan perombakan aplikasi Android menjadi **aplikasi web responsif** di `/app`).

| Perintah | Hasil | Berkas |
|---|---|---|
| `php artisan test` (SQLite memori) | 233 lulus, 3 dilewati (hanya berlaku di MySQL/MariaDB), 1419 assertion | `phpunit-sqlite.txt` |
| `php artisan test` (MariaDB 10.11, basis data uji terpisah) | 236 lulus, 1425 assertion (termasuk bentrok jadwal dengan proses paralel nyata) | `phpunit-mariadb.txt` |
| UI `e2e.py` (peminjaman, kendaraan, pengguna, pengaturan, ekspor) | 26/26 lulus | `ui-e2e.txt` |
| UI `e2e3.py` (tema, akun dibuat admin) | 12/12 lulus | `ui-e2e3.txt` |
| UI `e2e6.py` (Kalender Jadwal admin) | 34/34 lulus | `ui-e2e6.txt` |
| UI `e2e7.py` (tata letak dasbor, unduhan Excel) | 55/55 lulus | `ui-e2e7.txt` |
| UI `e2e8.py` (dialog konfirmasi, menu bunyi) | 13/13 lulus | `ui-e2e8.txt` |
| UI `e2e9.py` (Lacak Kendaraan, peringatan, tiba di tujuan) | 28/28 lulus | `ui-e2e9.txt` |
| UI/API `e2e_asdrive.py` (API ↔ panel admin: tanggal ambil, QR, ganti tujuan, tujuan sering, daftar hijau/merah, retensi) | 46/46 lulus | `ui-e2e-api-admin.txt` |
| **UI `e2e_login_bersamaan.py`** (satu browser memegang login admin DAN teknisi; logout terpisah; token CSRF tidak berputar) | 16/16 lulus | `ui-login-bersamaan.txt` |
| **UI `e2e_sesi_animasi.py`** (peramban sungguhan: login bersamaan di satu konteks, animasi/loading di halaman masuk, admin, portal) | 14/14 lulus | `ui-sesi-animasi.txt` |
| **UI `e2e_portal.py` (aplikasi web `/app`: HP, tablet, laptop; kamera, QR, dan GPS tiruan)** | 50/50 lulus | `ui-e2e-portal.txt` |
| Penelusuran semua halaman admin, terang dan gelap (`crawl.py`) | masing-masing 73 halaman, 0 halaman 4xx/5xx, 0 galat JS | `ui-crawl-light.txt`, `ui-crawl-dark.txt` |
| `database/verify-schema.sh` (dump SQL vs hasil migrasi MariaDB) | identik | `verify-schema.txt` |
| Migrasi MariaDB: instalasi baru, **peningkatan dari data lama**, dan *rollback* | berhasil (dijalankan manual, tidak ada berkas keluaran) | — |

## Yang dibuktikan oleh `e2e_portal.py`
Satu perjalanan penuh lewat peramban sungguhan (Chromium): pinjam kendaraan (hanya tanggal ambil, tujuan dari riwayat/peta) → admin menyetujui → ambil dengan foto odometer dari kamera → pelacakan dimulai → **ganti tujuan** (titik awal dari GPS, alasan opsional) → **lokasi dimatikan sebelum tiba** (layar alarm) → tiba di tujuan → **kembali dengan foto odometer + pindai QR pos satpam dari kamera** → admin melihat bukti QR → notifikasi dan profil → pemeriksaan tata letak tablet dan laptop (sidebar). Kamera dan GPS adalah **tiruan** (video QR palsu, geolokasi Playwright), bukan perangkat nyata.

## Masalah yang ditemukan lewat pengujian dan sudah diperbaiki
- **Ember pembatas laju dipakai bersama:** rute `throttle:X,Y` tanpa nama berbagi satu ember per pengguna, sehingga memanggil beberapa rute berbeda memunculkan 429 "Terlalu banyak permintaan" palsu. Kini setiap rute punya awalan unik; `ThrottleBucketsTest` menjaganya.
- **Rincian kalender kosong di SQLite:** kolom tanggal yang disimpan lewat objek tanggal memuat "00:00:00", sehingga pembandingan `=`/`<=` gagal. Kini memakai `whereDate` (kalender, daftar peminjaman, laporan); ada tes regresi.
- **Migrasi MariaDB galat 1553:** indeks lama dibutuhkan kunci asing. Indeks pengganti kini dibuat sebelum yang lama dihapus; `down()` diperbaiki; peningkatan dari data lama dan *rollback* diuji.
- **Halaman "419 PAGE EXPIRED" mentah (ditemukan saat dipakai):** mengirim formulir login lama setelah login/logout di tab lain menghasilkan 419 berbahasa Inggris. Kini diarahkan kembali dengan pesan Indonesia (atau ke beranda bila sudah masuk); 2 tes ditambahkan di `PortalWebTest`. Perilaku 419 itu sendiri (CSRF) tetap berlaku demi keamanan.
- **Token QR berbeda antara halaman cetak dan pemeriksaan server (akar masalah ditemukan):** `Settings::all()` menyimpan seluruh pengaturan di cache 60 detik. Bila basis data direset/dipulihkan dalam 60 detik sesudah cache terisi, halaman QR menampilkan token lama dari cache tanpa menulisnya ke basis data; begitu cache habis, server membuat token baru dan QR yang sudah dicetak tidak cocok. Token kini dibaca **langsung dari basis data**, tanpa cache. Kondisi itu direproduksi dengan sengaja (cache basi dipasang sebelum QR dibuat) dan e2e portal lulus 50/50; tes regresi `test_token_qr_tidak_dibaca_dari_cache_basi` dan `test_token_qr_pengembalian_tetap_sama_setelah_cache_dibersihkan` ditambahkan. (Dampak nyata kecil: hanya terjadi bila basis data direset/dipulihkan.)
- **Batas login 6/menit per IP memblokir karyawan kantor (ditemukan saat memverifikasi 18 akun):** semua karyawan satu Wi-Fi berbagi satu IP, sehingga orang ketujuh yang login dalam semenit ditolak. Kini ketat per akun (6/menit per akun+IP, anti tebak sandi) dan longgar per IP (60/menit), dengan pesan Indonesia; 2 tes baru (`PortalWebTest`) dan tes lama `SecurityTest` disesuaikan.
- **Admin dan teknisi tidak bisa login bersamaan di satu browser (ditemukan saat dipakai):** keduanya berbagi satu sesi. Kini dua guard (`web` untuk `/admin`, `portal` untuk `/app`) di cookie yang sama; logout terpisah (`/keluar`, `/app/keluar`); token CSRF tidak diputar saat login lain. Diuji lewat `e2e_login_bersamaan.py` dan `e2e_sesi_animasi.py`.

## Data awal
`php artisan db:seed` memuat 18 akun karyawan dari `database/data-awal/karyawan.csv` (tes `NoDemoDataTest`: tepat 18 akun, 3 admin + 15 teknisi, kata sandi tersimpan sebagai hash, aman diulang, tanpa kendaraan atau data lain). Alur instalasi sungguhan diuji di MariaDB kosong terpisah (`migrate --seed --force`, lalu login ke **semua 18 akun** lewat server: 18/18 berhasil, admin ke `/admin`, karyawan ke `/app`; `verifikasi-data-awal.txt`), bukan di basis data Anda.

## Cara menjalankan ulang uji UI
`tests/ui/README.md`. Catatan penting: video kamera palsu berisi QR sesuai token **saat itu**, jadi setelah `reset_dev.sh` jalankan `python3 tests/ui/mkqr.py` lagi sebelum `e2e_portal.py`.

## TIDAK diuji (jujur)
- **Perangkat nyata:** belum dicoba di HP/tablet sungguhan (Android Chrome, iPhone Safari) atau di domain HTTPS sungguhan. Kamera, GPS, dan izin lokasi hanya diuji dengan tiruan di Chromium.
- **Pelacakan lewat web hanya berjalan saat halaman terbuka** (batas peramban, bukan bug); perilaku saat layar terkunci/aplikasi ditutup tidak dapat diuji di sini. Server menandainya "sinyal hilang".
- Pengiriman nyata SMTP, Web Push ke peramban/layanan push sungguhan, WhatsApp, FCM; pencarian lokasi dan rute OSM/Google (jaringan keluar tidak tersedia; HTTP di-fake di tes).
- Peta memakai salinan paket lokal dan tanpa ubin OpenStreetMap saat uji (CDN tidak terjangkau), sehingga peta tampak abu-abu di tangkapan layar uji.
- MySQL 8.0 (hanya MariaDB 10.11 dan SQLite yang dijalankan).
- Uji beban dan audit keamanan independen.
- Aplikasi Flutter lama **tidak lagi bagian proyek** (dihentikan, digantikan aplikasi web) dan tidak diuji.
