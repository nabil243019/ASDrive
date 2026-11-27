# ASDrive: Peminjaman Kendaraan & Pelacakan Perjalanan
PT Usaha Adi Sanggoro (ASNET). Seluruh antarmuka, notifikasi, validasi, dan dokumentasi berbahasa Indonesia.

ASDrive terdiri dari **satu aplikasi Laravel** yang melayani dua tampilan web responsif (HP, tablet, laptop):

| Alamat | Untuk siapa | Isi |
|---|---|---|
| `/admin` | Administrator | Panel admin: dasbor, kendaraan, pengguna, persetujuan, kalender, **Lacak Kendaraan**, laporan Excel, **QR Pengembalian**, pengaturan |
| `/app` | Karyawan/teknisi | **Aplikasi web** peminjaman: daftar kendaraan hijau/merah, pinjam, ambil, pelacakan, ganti tujuan, kembali (foto + QR), notifikasi |

Aplikasi Android (Flutter) **sudah tidak dipakai**: digantikan aplikasi web `/app` (bisa dipasang ke layar utama HP seperti aplikasi). Folder `technician-app/` tidak lagi menjadi bagian paket.

## Isi paket
| Folder | Keterangan |
|---|---|
| `admin-panel/` | Laravel 12 (PHP 8.3): panel admin + aplikasi web teknisi + REST API (Sanctum) + MySQL/MariaDB |
| `database/` | `asdrive_schema.sql` (struktur MySQL/MariaDB, **tanpa data**) dan `verify-schema.sh` |
| `docs/` | Panduan (lihat daftar di bawah), ERD (`docs/erd/ERD_ASDrive.html`), tangkapan layar panel |
| `tests/` | `TEST_REPORT.md` (hasil uji nyata), keluaran uji di `tests/reports/`, skrip uji browser di `tests/ui/` |
| `.env.example` | Contoh konfigurasi server (tanpa rahasia). Salinan identik ada di `admin-panel/` |

## Alur utama (hasil revisi)
1. **Pinjam**: pilih **tanggal ambil saja** (tanpa jam, tanpa tanggal kembali) dan kendaraan, pilih tujuan (**riwayat tujuan yang sering dikunjungi** bisa diketuk, atau cari/ketuk peta), isi keperluan. Admin menyetujui. Satu kendaraan hanya untuk satu peminjam; kendaraan **dianggap terpakai sampai dikembalikan**.
2. **Daftar kendaraan berwarna**: **hijau = tersedia**, **merah = tidak tersedia**; di bawah mobil merah tertera **siapa yang memakai dan sejak kapan**.
3. **Ambil**: foto odometer dari kamera, lalu "Nyalakan Lokasi". Pelacakan berjalan selama halaman aplikasi terbuka.
4. **Ganti tujuan** di tengah perjalanan: titik awal **otomatis dari GPS**, pilih tujuan baru, alasan boleh dikosongkan. Tercatat di riwayat dan terlihat admin.
5. **Pelacakan**: hanya dua peringatan: **lokasi dimatikan sebelum sampai tujuan** (alarm + peringatan ke admin) dan **tiba di tujuan** (notifikasi). **Mobil sekadar berhenti tidak memicu bunyi atau peringatan.** Tidak ada pengingat perjalanan. Kartu "Sedang berhenti" dan "Peringatan terbuka" sudah dihapus dari dasbor.
6. **Kembali**: foto odometer **dan wajib memindai QR di pos satpam**. Admin mencetak QR dari menu **QR Pengembalian** dan melihat di rincian peminjaman bahwa pengembalian sudah diverifikasi di kantor.
7. **Retensi 7 hari**: foto dan jejak lokasi dihapus 7 hari setelah peminjaman berakhir; baris ringkasan (siapa, kendaraan, tanggal, tujuan, odometer, bukti QR) tetap ada untuk laporan.

Rincian: `docs/ALUR_PEMINJAMAN.md` dan `docs/APLIKASI_WEB.md`.

## Prinsip data
- **Tidak ada data contoh dan tidak ada kendaraan bawaan.** Setelah `migrate`, basis data kosong. Satu-satunya data awal adalah **akun karyawan** di `admin-panel/database/data-awal/karyawan.csv` (18 akun: 3 Admin, 15 User), yang dimuat dengan `php artisan migrate --seed --force` (atau `db:seed --force`). Berkas ini memuat kata sandi awal: jangan di-commit (sudah di `.gitignore`) dan hapus dari server setelah dipakai.
- Admin tambahan juga dapat dibuat dengan `php artisan asdrive:buat-admin` (sandi lewat prompt tersembunyi). Kendaraan dimasukkan administrator lewat panel.
- **Admin dan teknisi dapat login bersamaan di satu browser** (dua sesi terpisah: `/admin` dan `/app`); keluar dari satu tidak mengeluarkan yang lain.
- **Tidak ada pendaftaran mandiri.** Semua akun dibuat administrator (Pengguna > Tambah Pengguna).
- Tidak ada kredensial sistem (kunci, token, sandi basis data) di kode; semua rahasia diisi di server Anda. Pengecualian yang disengaja: kata sandi awal akun karyawan di `database/data-awal/karyawan.csv`.

## Mulai cepat
Lihat `docs/INSTALASI.md`. Ringkas (pengembangan lokal):
```bash
cd admin-panel && composer install && cp .env.example .env && php artisan key:generate
# isi DB_* di .env, lalu:
php artisan migrate --force && php artisan asdrive:buat-admin && php artisan serve
```
Panel admin: `http://localhost:8000/masuk`. Teknisi memakai alamat yang sama; setelah masuk ia otomatis diarahkan ke `/app`.
**Kamera, GPS, dan notifikasi push di HP hanya bekerja lewat HTTPS** (atau `localhost`); lihat bagian HTTPS di `docs/INSTALASI.md`.

**Memperbarui instalasi lama:** cukup `php artisan migrate --force` (data lama dikonversi; lihat `docs/INSTALASI.md`). Lalu buka **QR Pengembalian** di panel admin dan cetak QR untuk ditempel di pos satpam.

## Dokumen
`docs/INSTALASI.md` · `docs/ALUR_PEMINJAMAN.md` · `docs/APLIKASI_WEB.md` · `docs/PELACAKAN_PERJALANAN.md` · `docs/KALENDER_JADWAL.md` · `docs/API.md` · `docs/SKEMA_DATABASE.md` · `docs/erd/` · `docs/NOTIFIKASI.md` · `docs/DEPLOYMENT.md` · `docs/BACKUP_RESTORE.md` · `docs/KEAMANAN.md` · `docs/TROUBLESHOOTING.md` · `docs/DOMAIN.md` · `docs/IMPOR_PENGGUNA.md`

## Tampilan
Logo resmi **ASNET** dan nama **ASDrive** di panel dan aplikasi web; tema warna **oranye** (`#FC5F00`); tema gelap dan terang. Tangkapan layar panel (basis data kosong) ada di `docs/tampilan/`. Gaya aplikasi web di `admin-panel/public/css/portal.css`, panel di `admin-panel/public/css/asdrive.css`.

## Status kesiapan (jujur)
Hasil lengkap dan angka nyata: `tests/TEST_REPORT.md`.

**Teruji otomatis dan benar-benar dijalankan:**
- Backend: 227 tes PHPUnit lulus di **MariaDB 10.11** (termasuk 3 uji konkurensi nyata) dan 224 lulus + 3 dilewati di SQLite.
- Migrasi dicoba nyata di MariaDB: instalasi baru, **upgrade dari data lama**, dan rollback. (Pengujian ini menemukan dan memperbaiki satu galat migrasi khusus MySQL/MariaDB.)
- Aplikasi web teknisi diuji di browser Chromium pada ukuran **HP, tablet, dan laptop**: alur lengkap pinjam → setujui → ambil (kamera) → pelacakan → ganti tujuan → lokasi dimatikan → tiba → kembali (foto + scan QR) → bukti di panel admin, tanpa galat JavaScript.
- Panel admin: uji browser (siklus peminjaman, kalender, dasbor, laporan Excel, Lacak Kendaraan) dan penelusuran 71 halaman tanpa galat.

**Belum teruji / batasan yang harus Anda ketahui:**
- **Pelacakan dari aplikasi web hanya berjalan selama halaman ASDrive terbuka dan layar menyala.** Peramban HP menghentikan GPS saat tab ditutup atau layar terkunci lama (tidak bisa seperti aplikasi Android dengan layanan latar). Bila berhenti, server menandai **sinyal hilang** dan admin diberi peringatan. Ini batas teknologi web, bukan galat. Rincian dan saran di `docs/PELACAKAN_PERJALANAN.md`.
- **HTTPS wajib** untuk kamera, GPS, dan Web Push di HP. Di sandbox pengujian dipakai `localhost`, kamera dan GPS **tiruan**; **belum diuji di HP nyata** (Chrome Android, Safari iPhone) dan belum diuji dengan domain HTTPS Anda.
- Pencarian tempat dan rute (OpenStreetMap/Google) **tidak dapat diuji langsung** dari lingkungan pembuatan (tanpa akses internet umum); pemilihan tujuan lewat ketuk peta diuji, pencarian nama tempat hanya diuji dengan penyedia tiruan.
- Pengiriman nyata email (SMTP), Web Push, dan WhatsApp belum diuji: butuh kredensial/HTTPS Anda (`docs/NOTIFIKASI.md`).
- Pemindaian QR memakai kamera peramban (pustaka jsQR). Pada HP yang kameranya tidak dapat dibuka, tersedia cadangan **foto QR** lewat pemilih foto; cadangan itu tidak dapat memaksa kamera saja.
- Belum ada audit keamanan independen dan uji beban.
Karena itu proyek ini **belum boleh disebut 100% siap operasional** sebelum butir di atas diuji di perangkat dan domain nyata.
