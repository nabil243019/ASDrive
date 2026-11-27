# Alur Peminjaman ASDrive

Dokumen ini menjelaskan alur kerja hasil revisi dan di mana tiap aturan dijalankan. Tampilan teknisi ada di `/app` (lihat `APLIKASI_WEB.md`), tampilan admin di `/admin`.

## 1. Status peminjaman
`Menunggu` → `Disetujui` → `Sedang Digunakan` → `Selesai`. Cabang: `Ditolak` (oleh admin), `Dibatalkan` (oleh peminjam, admin, atau otomatis).
Status lama "Terlambat" **sudah dihapus** (kendaraan tidak lagi punya batas jam kembali); data lama berstatus itu dikonversi menjadi `Sedang Digunakan`.

## 2. Mengajukan peminjaman (hanya tanggal ambil)
- Peminjam memilih **tanggal ambil** lewat kalender dropdown. **Tidak ada jam dan tidak ada tanggal kembali.**
- Tanggal ambil minimal hari ini, paling jauh **30 hari** ke depan (`config/asdrive.php` → `booking.max_advance_days`).
- Daftar kendaraan berasal dari basis data (merek, model, plat). Titik awal selalu **kantor** (diatur admin di Pengaturan).
- Tujuan dipilih dari **riwayat tujuan yang sering dikunjungi** (ketuk), pencarian tempat, atau ketuk peta. Dari aplikasi, koordinat tujuan wajib ada (tidak boleh hanya diketik).
- **Satu kendaraan hanya punya satu peminjaman aktif** (status Menunggu, Disetujui, atau Sedang Digunakan). Pengajuan mobil yang sudah dipegang orang lain ditolak server dengan pesan jelas (HTTP 409 `schedule_conflict`). Pemeriksaan ini aman terhadap pengajuan serentak (kunci basis data; diuji di MariaDB).
- Pengajuan yang tidak diambil sampai tanggal ambilnya terlewat **dibatalkan otomatis** oleh `bookings:maintain` (tiap 5 menit) agar kendaraan tidak tertahan.

## 3. Daftar kendaraan hijau/merah
Halaman **Kendaraan** (`/app/kendaraan`) menampilkan semua kendaraan aktif:
- **Hijau**: tersedia untuk dipinjam. Ada tombol **Pinjam**.
- **Merah**: tidak tersedia. Di bawah kartu tertera **nama peminjam dan sejak kapan** ("Dipakai sejak 24 Nov 2026, belum dikembalikan", atau "Pengajuan menunggu persetujuan" bila belum diambil).
- **Abu-abu/kuning**: kendaraan dalam perawatan atau nonaktif; tidak bisa dipinjam.
Warna dihitung server (`GET /api/vehicles/overview`), bukan ditebak di layar; pencegahan dobel tetap dijaga server.

## 4. Persetujuan admin
Admin menyetujui/menolak di **Peminjaman** (atau Kalender Jadwal). Peminjam mendapat notifikasi (dalam aplikasi, Web Push, email bila diatur). Admin boleh mengganti kendaraan atau memindah tanggal ambil sebelum diambil; peminjam diberi tahu.

## 5. Mengambil kendaraan
- Tombol **Ambil Kendaraan** hanya aktif pada **tanggal ambil** (sebelum itu ditolak dengan pesan "belum dapat diambil").
- Wajib **foto odometer dari kamera** (kamera langsung; bila kamera peramban tidak tersedia, cadangannya pemilih foto). Peminjam **tidak mengetik angka**; angka odometer opsional diisi/diverifikasi admin dari foto. Foto tersimpan privat (tidak dapat dibuka lewat URL publik).
- Setelah terkirim, status **Sedang Digunakan**, lalu peminjam menekan **Nyalakan Lokasi** untuk memulai pelacakan.

## 6. Pelacakan (singkat)
Hanya dua kejadian yang diperlakukan istimewa; selebihnya tidak ada bunyi atau peringatan.
| Kejadian | Hasil |
|---|---|
| Lokasi dimatikan / izin dicabut **sebelum tiba** | Alarm di ponsel peminjam (suara + getar + tampilan merah), peringatan ke admin; berulang sampai lokasi menyala |
| Tiba di radius tujuan (200 m, 2 titik akurat berurutan) | Notifikasi "tiba" ke peminjam dan admin; pelacakan berhenti |
| Mobil berhenti di jalan | **Tidak ada apa-apa** (hanya label "Berhenti" di peta admin) |
| Tidak ada pengingat perjalanan | Fitur pengingat dihapus |
Rincian dan batas teknis: `PELACAKAN_PERJALANAN.md`.

## 7. Ganti tujuan di tengah perjalanan
Tombol **Ganti Tujuan** pada peminjaman berstatus Sedang Digunakan:
1. **Titik awal otomatis** dari posisi GPS terakhir yang terbaca (tidak diketik).
2. Pilih tujuan baru (riwayat, pencarian, atau peta).
3. **Alasan boleh dikosongkan.**
Server mencatat titik awal, tujuan lama/baru, alasan, dan jarak rute baru di **Riwayat Ganti Tujuan** (terlihat peminjam dan admin), menghitung ulang rute, dan memulai ulang deteksi tiba untuk tujuan baru. Tujuan baru ikut masuk riwayat tujuan peminjam.

## 8. Mengembalikan kendaraan: foto odometer + QR pos satpam
Tombol **Kembalikan** menampilkan dua syarat wajib; tombol kirim baru aktif setelah keduanya terpenuhi:
1. **Foto odometer** dari kamera.
2. **Pindai QR di pos satpam.** Isi QR: `ASDRIVE-KEMBALI:<token rahasia>`. Token disimpan di server dan hanya diketahui admin; tanpa pindai yang benar, server menolak (`422`, pesan "Kode QR pos satpam tidak sesuai"). Posisi ponsel saat memindai dibandingkan dengan titik kantor; di luar radius **500 m** hanya diberi tanda peringatan di admin (bawaan tidak memblokir; dapat diubah `return.require_office_location`).
Admin membuka menu **QR Pengembalian** untuk **mencetak QR** berukuran besar dan, bila perlu, **membuat ulang** kode (QR lama langsung tidak berlaku; cetak lagi).
Di rincian peminjaman admin tampil **"QR pos satpam terpindai"** lengkap waktu, posisi, dan jarak ke kantor; di laporan Excel ada kolomnya.
Setelah pengembalian, kendaraan langsung **hijau** lagi untuk semua orang.

## 9. Retensi 7 hari
Setiap hari 02:45 `asdrive:bersihkan-riwayat` memproses peminjaman yang **sudah berakhir lebih dari 7 hari** (`RETENTION_DETAIL_DAYS`, 0 = nonaktif):
| Dihapus | Tetap disimpan (ringkasan) |
|---|---|
| Foto odometer (berkas dan barisnya), jejak lokasi, peringatan perjalanan dan riwayat penanganannya, rute rencana, garis rute | Peminjam, kendaraan, tanggal ambil, tujuan, status, angka odometer (bila sudah diisi admin), jarak tempuh, hasil verifikasi QR, riwayat ganti tujuan |
Peminjaman yang dibersihkan ditandai `detail_purged_at`; di admin tampil "Foto dan jejak sudah dihapus (lebih dari 7 hari)". Riwayat di aplikasi teknisi menampilkan 7 hari terakhir. Tujuan yang sering dikunjungi **tidak** ikut dihapus (itu preferensi pengguna, bukan jejak perjalanan). Percobaan tanpa menghapus: `php artisan asdrive:bersihkan-riwayat --dry-run`.
Pembersihan lain (log integrasi, notifikasi lama, dsb.) oleh `asdrive:purge`.

## 10. Yang dihapus pada revisi ini
Jam ambil/kembali dan tanggal kembali, perpanjangan waktu, pengingat perjalanan (jam kembali), status/peringatan "terlambat", pengembalian lebih awal, kartu dasbor "Sedang berhenti" dan "Peringatan terbuka", peringatan berhenti lama (`long_stop`). Peringatan lama `long_stop` yang masih terbuka ditutup otomatis oleh migrasi.

## 11. Asumsi yang saya ambil (silakan koreksi)
- "Satu kendaraan satu peminjam" juga berlaku untuk pengajuan yang belum disetujui (agar tidak dobel).
- QR pos satpam bersifat tetap (bukan berganti tiap hari); admin dapat membuat ulang kapan saja.
- Posisi di luar kantor saat memindai QR hanya ditandai, tidak ditolak.
- Riwayat teknisi di aplikasi 7 hari; panel admin tetap memuat ringkasan lama.
- Sinyal hilang (tidak ada kiriman lokasi) diperlakukan seperti lokasi dimatikan karena di web keduanya tampak sama.
