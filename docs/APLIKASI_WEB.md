# Aplikasi Web Teknisi ASDrive (`/app`)

Pengganti aplikasi Android. Ditulis dengan Laravel Blade + JavaScript biasa (tanpa build), **responsif** untuk HP, tablet, dan laptop, dan dapat **dipasang ke Layar Utama** (PWA: `manifest.webmanifest`, ikon, mode layar penuh). Semua teks berbahasa Indonesia. Tangkapan layar (data uji): `docs/tampilan/app-*.png`.

## Masuk, keluar, dan sesi
Satu halaman masuk (`/masuk`) untuk semua. **Admin masuk ke `/admin`, teknisi ke `/app`.** Keduanya dapat login bersamaan di satu browser: sesinya terpisah, jadi masuk sebagai teknisi tidak mengeluarkan admin dan sebaliknya. Keluar: `POST /keluar` (admin) dan `POST /app/keluar` (teknisi) hanya mengakhiri sesi masing-masing. Halaman masuk menampilkan akun yang sedang aktif di browser itu.

## Animasi dan tampilan memuat
Seragam di halaman masuk, panel admin, dan aplikasi teknisi, dan tetap tipis: bilah kemajuan di tepi atas saat berpindah halaman/kirim formulir, isi halaman muncul lembut dan memudar sesaat saat berpindah, tombol kirim menampilkan spinner dan **klik ganda dicegah** (satu formulir tidak terkirim dua kali). Pengguna dengan pengaturan "kurangi gerakan" di perangkatnya tidak melihat animasi.

## Halaman
| Alamat | Isi |
|---|---|
| `/app` | Beranda: sapaan, ringkasan kendaraan tersedia, peminjaman berjalan, jalan pintas |
| `/app/kendaraan` | Daftar kendaraan **hijau (tersedia) / merah (tidak tersedia)** dengan pencarian; merah memuat nama peminjam dan "dipakai sejak ..." |
| `/app/pinjam` | Formulir pinjam: tanggal ambil (kalender), kendaraan (pilihan dari basis data: merek, model, plat; yang merah tak bisa dipilih), tujuan (riwayat, cari, ketuk peta), keperluan |
| `/app/peminjaman` | Daftar peminjaman (aktif dan riwayat 7 hari) |
| `/app/peminjaman/{id}` | Rincian dan tombol sesuai status: **Ambil Kendaraan**, **Ganti Tujuan**, **Kembalikan**, **Batalkan** |
| `/app/peminjaman/{id}/ambil` | Foto odometer dari kamera → "Nyalakan Lokasi" |
| `/app/peminjaman/{id}/ganti-tujuan` | Titik awal otomatis dari GPS, tujuan baru, alasan opsional |
| `/app/peminjaman/{id}/kembali` | Foto odometer + **pindai QR pos satpam** |
| `/app/notifikasi`, `/app/profil` | Notifikasi; profil, ganti sandi, aktifkan notifikasi push, bunyi |

## Tata letak responsif
- **HP dan tablet (<992 px):** bilah atas + **menu bawah** (Beranda, Kendaraan, **Pinjam** di tengah, Peminjaman, Profil). Tombol besar; peta dan kartu melebar mengikuti layar.
- **Laptop (≥992 px):** **sidebar** kiri, konten lebar.
- Diuji di Chromium pada 390×844, 820×1180, dan 1440×900: tidak ada geser horizontal di semua halaman utama.
- Tema terang/gelap mengikuti pilihan pengguna (tombol di bilah atas).

## Kamera dan pindai QR
- **Foto odometer:** kamera peramban (`getUserMedia`) dengan bingkai bidik; hasil diperkecil (maks. 1920 px, JPEG) di peramban sebelum diunggah. Bila kamera langsung tidak tersedia (HTTP biasa atau izin ditolak), cadangannya pemilih foto yang di HP membuka kamera. Cadangan ini **tidak dapat memaksa kamera saja** (pengguna bisa memilih dari galeri); batas teknologi web.
- **QR pos satpam:** dibaca dari kamera secara langsung (pustaka jsQR lokal); cadangan "Foto QR" dari galeri. Isi yang valid: `ASDRIVE-KEMBALI:<token>`. Tombol kirim pengembalian baru aktif bila foto **dan** QR sudah ada. Server memeriksa ulang token (tidak percaya klien).
- Semua ini butuh **HTTPS** (atau `localhost`).

## Pelacakan dan alarm
Berjalan di halaman (`portal-tracker.js`): `watchPosition` + detak berkala, antrean lokal bila offline, deteksi lokasi dimatikan (galat izin/GPS dan perubahan izin), deteksi tiba (dua titik akurat berurutan di radius), *Wake Lock* agar layar tidak mati, overlay alarm + bunyi + getar. **Hanya berjalan selama halaman terbuka** (lihat `PELACAKAN_PERJALANAN.md`).

## Notifikasi
Lonceng di bilah atas (diperiksa tiap ±20 detik), halaman Notifikasi, dan **Web Push** bila diaktifkan di Profil (HTTPS; iPhone setelah ditambahkan ke Layar Utama).

## Berkas
- Tampilan: `resources/views/layouts/portal.blade.php`, `resources/views/portal/*.blade.php`
- Kontroler: `app/Http/Controllers/Portal/*` (halaman) dan kontroler API yang sama untuk aksi (lewat jembatan `/app/api/*`)
- JS: `public/js/portal.js`, `portal-place.js` (pemilih tempat), `portal-inspect.js` (foto + QR), `portal-tracker.js`; CSS: `public/css/portal.css`
- Service worker: `public/portal-sw.js` (cakupan `/app/`, untuk push; tidak menyimpan data pribadi di cache)

## Pengujian
- `tests/Feature/PortalWebTest.php` (22 tes: akses peran, header, halaman, warna hijau/merah, formulir tanggal-saja, kepemilikan 404, alur lengkap lewat `/app/api` termasuk QR/ganti tujuan/pelacakan, retensi riwayat, notifikasi, profil, push, manifest).
- `tests/ui/e2e_portal.py`: Chromium dengan **kamera palsu** (video berisi QR asli dari panel admin) dan **GPS palsu**; 50 pemeriksaan pada HP, tablet, laptop. Hasil di `tests/TEST_REPORT.md`.
- **Belum diuji di HP nyata** (Chrome Android, Safari iPhone) maupun lewat domain HTTPS Anda.
