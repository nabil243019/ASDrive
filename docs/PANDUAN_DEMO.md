# Panduan Demo ASDrive (untuk presentasi)

Urutan singkat untuk memperagakan seluruh fitur. Perkiraan waktu: 10-12 menit.

## Persiapan (sekali, sebelum presentasi)
1. Pasang dan jalankan: lihat `INSTALASI.md` (`composer install`, `.env`, `migrate --seed --force`, `php artisan serve`).
   `--seed` memuat 18 akun karyawan dari `database/data-awal/karyawan.csv`.
2. Login admin di `http://localhost:8000/masuk` (ID Karyawan + kata sandi dari berkas data awal, mis. akun Admin).
3. Menu **Kendaraan > Tambah Kendaraan**: isi 2-3 kendaraan (merek, model, nomor polisi, status **Beroperasi**). Database awal tidak berisi kendaraan.
4. Menu **QR Pengembalian**: buka halaman cetak QR (pada demo cukup tampilkan di layar laptop; kamera HP memindainya).
5. Untuk demo di HP: butuh HTTPS (kamera dan GPS). Pakai tunnel HTTPS (mis. Cloudflare Tunnel atau ngrok) ke `localhost:8000`, lalu ubah `APP_URL` di `.env`. Tanpa HTTPS, demo di laptop lewat `http://localhost:8000` tetap bisa (kamera laptop + lokasi dari peramban).
6. Aktifkan **dua sesi bersamaan** di satu browser: admin di satu tab dan teknisi di tab lain (keduanya boleh login sekaligus). Atau teknisi di HP.
7. Jalankan scheduler dan antrean bila ingin menunjukkan notifikasi: `php artisan schedule:work` dan `php artisan queue:work`.

## Alur demo
| # | Siapa | Lakukan | Yang ditunjukkan |
|---|---|---|---|
| 1 | Teknisi (`/app`) | Buka **Kendaraan** | Daftar hijau (tersedia) / merah (dipakai; memuat nama peminjam dan sejak kapan) |
| 2 | Teknisi | **Pinjam**: pilih **tanggal ambil** (tanpa jam), kendaraan dari dropdown, tujuan (pilih dari riwayat, cari, atau ketuk peta), keperluan | Hanya satu tanggal; tujuan yang sering dikunjungi tinggal diketuk |
| 3 | Admin (`/admin`) | **Peminjaman Kendaraan** > setujui | Notifikasi, kalender jadwal, tidak bisa bentrok |
| 4 | Teknisi | **Ambil Kendaraan**: foto odometer (kamera) | Pelacakan dimulai ("Nyalakan Lokasi") |
| 5 | Admin | **Lacak Kendaraan** | Posisi di peta, jarak ke tujuan. Tidak ada kartu "Sedang berhenti"/"Peringatan terbuka" |
| 6 | Teknisi | **Ganti Tujuan** (alasan boleh kosong) | Titik awal otomatis dari GPS, tujuan baru, tercatat di riwayat |
| 7 | Teknisi | Matikan izin lokasi sebelum tiba | Layar alarm merah + bunyi; admin langsung mendapat peringatan |
| 8 | Teknisi | Tiba di tujuan | Notifikasi "sudah tiba" |
| 9 | Teknisi | **Kembalikan**: foto odometer **dan pindai QR** pos satpam | Tidak bisa selesai tanpa QR benar |
| 10 | Admin | Rincian peminjaman | Bukti QR "terverifikasi di kantor", foto odometer |
| 11 | Admin | **Laporan & Ekspor** | Unduh Excel |
| 12 | Keduanya | Pindah halaman, kirim formulir | Animasi tipis dan spinner pada tombol |

## Poin yang perlu disampaikan jujur
- Pelacakan lewat web hanya berjalan selama halaman terbuka dan layar menyala (batas peramban).
- Kamera, GPS, dan notifikasi push butuh HTTPS.
- Setelah 7 hari, foto dan jejak lokasi dihapus otomatis; ringkasan tetap ada (`php artisan asdrive:bersihkan-riwayat`, terjadwal harian).
- Belum diuji di HP asli dan domain produksi, serta belum ada integrasi alat GPS kendaraan (menunggu spesifikasi vendor).

## Bila ada kendala saat demo
`TROUBLESHOOTING.md` (419, 403, 429, kamera, alarm). Kasus paling umum: kamera/GPS tidak jalan karena bukan HTTPS.
