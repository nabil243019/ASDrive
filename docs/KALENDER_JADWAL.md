# Kalender Jadwal (admin)

Menu **Kalender Jadwal** menampilkan kalender bulanan yang ringkas: setiap tanggal hanya diberi **angka** jumlah agenda peminjaman yang masih aktif. Rincian baru muncul setelah tanggal diklik, sehingga kalender tetap rapi walau peminjamannya banyak.

## Cara memakai
- **Angka di tanggal** = jumlah agenda aktif pada tanggal itu. Angka **kuning** berarti ada pengajuan yang menunggu persetujuan.
- **Klik tanggal ber-angka**: rincian terbuka di bawah kalender (kendaraan, pemesan, tujuan, status, tombol *Buka detail* / *Tinjau & putuskan*). Tanggal yang dibuka berwarna lebih pekat, angkanya tetap tampil, dan kisi kalender memadat.
- **Klik tanggal kosong**: muncul tulisan "Tidak ada agenda dan data peminjaman di tanggal ini."
- **Kembali ke kalender** (atau tombol `Esc`, atau klik tanggal yang sama lagi): rincian tertutup dan kalender kembali normal; angka tetap ada.
- Warna sel: putih = tidak ada agenda; oranye muda = ada agenda; oranye pekat berbingkai = sedang dibuka.
- Filter **Kendaraan** di kanan atas menampilkan agenda satu kendaraan saja.
- Peminjaman hanya punya **tanggal ambil** (tanpa jam dan tanggal kembali), jadi satu peminjaman ditandai **hanya di tanggal ambilnya**. Kendaraan yang sudah diambil tetap terpakai sampai dikembalikan; statusnya terlihat di daftar Peminjaman dan Kendaraan (merah/hijau).

## Yang dihitung
Dihitung sebagai agenda aktif: **menunggu persetujuan, disetujui, sedang digunakan**. Begitu peminjaman **selesai, dibatalkan, atau ditolak**, ia keluar dari angka (angka berkurang, dan hilang bila tidak ada lagi). Peminjaman itu tetap bisa dilihat di rincian tanggalnya pada bagian *Riwayat tanggal ini* dan di menu Peminjaman Kendaraan.

Pengajuan menunggu persetujuan selalu dihitung di kalender, terlepas dari pengaturan "menunggu persetujuan memblokir jadwal" (pengaturan itu hanya mengatur bentrok jadwal).

## Sinkron dengan aplikasi web teknisi
Kalender membaca basis data yang sama dengan aplikasi web. Halaman menyegarkan diri **tiap 15 detik** (hanya saat tab terlihat) dan langsung saat tab dibuka kembali; waktu pembaruan terakhir tampil di atas kalender, dan tombol *Segarkan* memuat ulang seketika. Jadi pengajuan baru, persetujuan, pembatalan, pengembalian, dan perubahan tanggal dari aplikasi web muncul di kalender tanpa memuat ulang halaman. Bila koneksi terputus, data terakhir tetap tampil dan muncul peringatan.

Sebaliknya, aplikasi web teknisi memeriksa notifikasi baru tiap ±20 detik selama terbuka; daftar kendaraan dan peminjaman dimuat ulang saat halaman dibuka (muat ulang halaman untuk melihat perubahan terbaru).

## Teknis
- Endpoint web (khusus admin): `GET /admin/peminjaman/kalender/data?month=TTTT-BB[&date=TTTT-BB-HH][&vehicle_id=N]` → `{month, from, to, days: {"TTTT-BB-HH": {total, pending}}, generated_at, detail}`. `detail` hanya ada bila `date` diisi.
- Logika: `app/Services/BookingCalendarService.php`; validasi: `app/Http/Requests/Admin/CalendarDataRequest.php`; tampilan: `resources/views/admin/bookings/calendar.blade.php`, `public/js/admin-calendar.js`, gaya di `public/css/asdrive.css`. Tidak memakai pustaka kalender dari CDN lagi.
- Perbandingan tanggal memakai `whereDate` agar benar di MySQL dan SQLite (sempat ditemukan rincian kosong di SQLite oleh uji browser; kini ada tes regresi).
- Tes: `tests/Feature/AdminCalendarTest.php` dan `tests/ui/e2e6.py`.
