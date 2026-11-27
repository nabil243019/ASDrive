# Pemecahan Masalah

| Gejala | Penyebab & solusi |
|---|---|
| Notifikasi tetap `queued` | Worker tidak jalan: jalankan `queue:work` (supervisor). |
| Status `skipped` | Kanal belum dikonfigurasi / pengguna belum opt-in / tidak ada token. Lihat kolom alasan di Riwayat Notifikasi. |
| Email tidak terkirim | `MAIL_MAILER=log` hanya menulis log; set `smtp` dan cek Status Integrasi. |
| Kendaraan tidak muncul di Lacak Kendaraan | Peminjaman harus berstatus *sedang dipakai* (pengambilan + foto odometer sudah selesai). Peminjam harus menyalakan lokasi dan **membiarkan halaman ASDrive terbuka**. Cek `schedule:run`/`schedule:work` aktif (`trips:monitor`). Tanpa data nyata peta kosong (tidak ada data simulasi). |
| Peta Lacak Kendaraan abu-abu | Peramban admin tidak dapat memuat tile OpenStreetMap (internet/CSP). Posisi dan jejak tetap tampil di atas latar abu-abu. |
| Alarm admin tidak berbunyi | Klik tombol bunyi (ikon speaker) di bilah atas sekali agar peramban mengizinkan suara; tab harus terbuka. |
| Tombol Telepon: "Nomor belum diisi" | Isi nomor telepon karyawan di Pengguna > Ubah. |
| Kamera/lokasi tidak mau jalan di HP, muncul pesan "butuh HTTPS" | Halaman dibuka lewat `http://192.168...`. Gunakan alamat **https://** dengan sertifikat yang dipercaya HP (lihat `INSTALASI.md` bagian HTTPS). Di komputer yang sama `http://localhost` boleh. |
| Kamera diblokir / "izin ditolak" | Ketuk ikon gembok di bilah alamat → Izin → Kamera/Lokasi: Izinkan, lalu muat ulang. Pastikan izin lokasi tingkat sistem aktif untuk Chrome/Safari. |
| Tombol Kirim Pengembalian tidak aktif | Perlu **dua syarat**: foto odometer dan QR pos satpam terpindai. Bila QR ditolak "tidak sesuai", admin mungkin membuat ulang QR; cetak QR terbaru dari menu QR Pengembalian. |
| QR tidak terbaca | Dekatkan, pastikan terang dan tidak silau; atau pakai **Foto QR** dari galeri. Cetak QR lebih besar. |
| Mobil terlihat merah padahal sudah dikembalikan | Peminjamannya masih berstatus Sedang Digunakan atau Disetujui/Menunggu (tahan kendaraan). Admin dapat membatalkan atau menyelesaikannya di Peminjaman Kendaraan. |
| Foto lama hilang dari riwayat | Normal: foto dan jejak dihapus 7 hari setelah selesai (`RETENTION_DETAIL_DAYS`). Ringkasan tetap ada. |
| Notifikasi push tidak masuk | Aktifkan di Profil (teknisi) / bilah atas (admin); halaman harus HTTPS; izin notifikasi peramban diizinkan; di iPhone aplikasi harus ditambahkan ke Layar Utama (iOS 16.4+); `queue:work` berjalan. |
| Pelacakan lokasi tidak jalan / "sinyal hilang" | Izin lokasi peramban diizinkan, lokasi ponsel aktif, halaman HTTPS, **halaman ASDrive tetap terbuka dan layar menyala** (tab ditutup/layar terkunci menghentikan GPS web); matikan hemat baterai untuk Chrome/Safari. |
| 419 / sesi habis | Cache konfigurasi lama: `php artisan config:clear`; periksa `APP_URL` dan jam server. |
| Upload foto gagal (413) | Naikkan `client_max_body_size` Nginx dan `upload_max_filesize`/`post_max_size` PHP. |
| "Kendaraan sedang dipakai/ditahan" padahal terlihat kosong | Satu kendaraan hanya satu peminjam: pengajuan Menunggu/Disetujui/Sedang Digunakan menahan kendaraan sampai selesai atau dibatalkan. |
| Lupa sandi admin | `php artisan asdrive:buat-admin --email=...` mengatur ulang sandi. |
| Tema gelap/terang tidak berubah | Tombol bulan/matahari di bilah atas panel atau aplikasi web (tersimpan di peramban). |

## Foto odometer ditolak "buram"
Ambil ulang dengan kamera, fokus pada angka. Ambang dapat diturunkan lewat `UPLOAD_MIN_SHARPNESS`.

## "403" di /app atau tidak bisa membuka /app dengan akun admin
`/app` khusus akun teknisi/karyawan dan `/admin` khusus admin (peran diperiksa server). Masuk dengan akun yang sesuai. Admin dan teknisi **boleh login bersamaan di satu browser** (dua sesi terpisah): login yang kedua tidak mengeluarkan yang pertama, dan keluar dari satu tidak mengeluarkan yang lain.

## "419 Page Expired" / "Halaman login sudah kedaluwarsa"
Formulir yang terbuka terlalu lama (di atas `SESSION_LIFETIME`) atau cookie sesi terhapus. Muat ulang halaman lalu kirim lagi; aplikasi mengarahkan kembali dengan pesan Indonesia. Bila terus terjadi: hapus cookie situs, jalankan `php artisan config:clear`, pastikan `SESSION_SECURE_COOKIE=false` bila memakai `http://` (nilai `true` hanya untuk HTTPS), dan folder `storage/framework/sessions` dapat ditulis.

## Galat 429 "Too Many Attempts"
Pembatas laju per rute (tiap rute punya jatah sendiri). Tunggu satu menit. Bila terjadi saat pengembangan karena uji berulang, jalankan `php artisan cache:clear`.

## Alarm/Web Push tidak berbunyi
Klik **Aktifkan alarm** sekali; izinkan notifikasi peramban; Web Push latar belakang butuh HTTPS. Pastikan `queue:work` berjalan.

## Pencarian lokasi/rute gagal (503)
Periksa *Pengaturan → Peta & Rute* (tombol tes), akses keluar server ke penyedia, dan kunci API Google bila dipakai.
