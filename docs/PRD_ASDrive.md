# PRD ASDrive

> Sistem Peminjaman Kendaraan dan Pemantauan Perjalanan

**Tanggal dokumen:** 2 Desember 2026  
**Pemilik produk:** PT Usaha Adi Sanggoro (ASNET)  
**Versi paket yang dirujuk:** v22 · Laravel 12

## Daftar Isi

- [1. Ringkasan Eksekutif](#1-ringkasan-eksekutif)
- [2. Latar Belakang dan Masalah](#2-latar-belakang-dan-masalah)
- [3. Tujuan dan Metrik Keberhasilan](#3-tujuan-dan-metrik-keberhasilan)
- [4. Ruang Lingkup](#4-ruang-lingkup)
- [5. Pengguna dan Peran](#5-pengguna-dan-peran)
- [6. Alur Pengguna Utama](#6-alur-pengguna-utama)
- [1. Pilih tanggal ambil, kendaraan hijau, dan tujuan; isi keperluan](#1-pilih-tanggal-ambil-kendaraan-hijau-dan-tujuan-isi-keperluan)
- [2. Setujui atau tolak (alasan wajib bila menolak); boleh memindah tanggal atau mengganti kendaraan](#2-setujui-atau-tolak-alasan-wajib-bila-menolak-boleh-memindah-tanggal-atau-mengganti-kendaraan)
- [3. Ambil kendaraan pada tanggal ambil: foto odometer dari kamera](#3-ambil-kendaraan-pada-tanggal-ambil-foto-odometer-dari-kamera)
- [4. Nyalakan lokasi; lokasi dikirim tiap 5 detik selama halaman terbuka](#4-nyalakan-lokasi-lokasi-dikirim-tiap-5-detik-selama-halaman-terbuka)
- [5. Ganti tujuan bila perlu (titik awal otomatis dari GPS, alasan boleh kosong)](#5-ganti-tujuan-bila-perlu-titik-awal-otomatis-dari-gps-alasan-boleh-kosong)
- [6. Tiba di tujuan (radius 200 m)](#6-tiba-di-tujuan-radius-200-m)
- [7. Kembali: foto odometer dan pindai QR pos satpam (sekali)](#7-kembali-foto-odometer-dan-pindai-qr-pos-satpam-sekali)
- [8. Laporan dan ekspor Excel; 7 hari kemudian foto dan jejak dihapus](#8-laporan-dan-ekspor-excel-7-hari-kemudian-foto-dan-jejak-dihapus)
- [7. Kebutuhan Fungsional](#7-kebutuhan-fungsional)
- [8. Aturan Bisnis](#8-aturan-bisnis)
- [9. Kebutuhan Non-Fungsional](#9-kebutuhan-non-fungsional)
- [10. Arsitektur dan Model Data](#10-arsitektur-dan-model-data)
- [11. Antarmuka API dan Titik Integrasi](#11-antarmuka-api-dan-titik-integrasi)
- [12. Strategi dan Hasil Pengujian](#12-strategi-dan-hasil-pengujian)
- [13. Fase Pengembangan dan Status](#13-fase-pengembangan-dan-status)
- [1. Fondasi](#1-fondasi)
- [2. Ambil dan kembali](#2-ambil-dan-kembali)
- [3. Pelacakan](#3-pelacakan)
- [4. Notifikasi dan keamanan](#4-notifikasi-dan-keamanan)
- [5. Revisi arah](#5-revisi-arah)
- [6. Penyempurnaan](#6-penyempurnaan)
- [7. Uji lapangan dan produksi](#7-uji-lapangan-dan-produksi)
- [8. Integrasi vendor GPS](#8-integrasi-vendor-gps)
- [14. Risiko, Batasan, dan Pertanyaan Terbuka](#14-risiko-batasan-dan-pertanyaan-terbuka)
- [15. Lampiran](#15-lampiran)

---

Dokumen ini mendefinisikan kebutuhan produk ASDrive, sistem peminjaman kendaraan dinas dan pemantauan perjalanan untuk PT Usaha Adi Sanggoro (ASNET), berdasarkan sistem yang sudah dibangun dan diuji (versi paket v22, Laravel 12). Keadaan nyata dan batasan yang belum teruji ditulis apa adanya.  
## 1. Ringkasan Eksekutif

ASDrive menggantikan pencatatan peminjaman kendaraan dinas secara manual dengan satu sistem web yang mencegah bentrok jadwal, mewajibkan bukti foto odometer dan QR pengembalian, serta memantau perjalanan lewat lokasi ponsel peminjam. Sistem ini sudah berjalan lengkap dan lulus pengujian otomatis; yang belum terbukti adalah pemakaian di HP nyata dan domain HTTPS kantor.  

**Aspek**
Keterangan  
Pemilik produk  
PT Usaha Adi Sanggoro (ASNET)  
Pengguna  
3 administrator dan 15 teknisi/karyawan (18 akun awal)  
Bentuk produk  
Satu aplikasi Laravel 12 (PHP 8.3): panel admin /admin, aplikasi web teknisi /app, dan REST API (Sanctum)  
Basis data  
MySQL/MariaDB, 27 tabel, 42 kunci asing  
Bahasa  
Seluruh antarmuka, notifikasi, validasi, dan dokumentasi dalam Bahasa Indonesia  
Perubahan arah terpenting  
Aplikasi Android (Flutter) dihentikan dan digantikan aplikasi web responsif /app yang dapat dipasang ke layar utama HP  
Status  
Fitur lengkap dan teruji otomatis; belum diuji di HP nyata, domain HTTPS, Web Push nyata, maupun audit keamanan independen  
Sistem ini belum boleh disebut 100% siap operasional sampai butir pada bagian 14 diuji di perangkat dan domain nyata.  
## 2. Latar Belakang dan Masalah

Kendaraan dinas ASNET dipakai bergantian oleh teknisi untuk kunjungan lapangan. Tanpa sistem terpusat, kantor sulit mengetahui siapa memakai kendaraan mana, kapan, ke mana, dan apakah sudah kembali.  

**Masalah**
Dampak  
Jawaban ASDrive  
Dua orang memesan kendaraan yang sama  
Jadwal bentrok, kerja teknisi tertunda  
Pemeriksaan ketersediaan di server dengan kunci basis data; satu kendaraan satu peminjam  
Tidak ada bukti kondisi saat ambil dan kembali  
Sengketa jarak tempuh dan kondisi kendaraan  
Foto odometer wajib dari kamera pada pengambilan dan pengembalian  
Pengembalian hanya klaim lisan  
Kendaraan "dianggap kembali" padahal belum  
Wajib memindai QR di pos satpam  
Posisi kendaraan tidak diketahui  
Admin tidak dapat menanggapi masalah di jalan  
Pelacakan lokasi ponsel peminjam, peta langsung, dan peringatan  
Pelaporan manual  
Rekap bulanan lambat dan rawan salah  
Laporan dan ekspor Excel otomatis  
Tidak ada jejak perubahan  
Sulit menelusuri keputusan  
Riwayat status, riwayat ganti tujuan, dan log audit append-only  
Pelacak GPS sudah terpasang di kendaraan, tetapi spesifikasi API vendornya belum tersedia. Karena itu sumber lokasi saat ini adalah ponsel peminjam, dan arsitektur disiapkan agar sumber lain dapat disambungkan kelak.  
## 3. Tujuan dan Metrik Keberhasilan

Tujuan utama: setiap peminjaman kendaraan tercatat, disetujui, terbukti diambil dan dikembalikan, serta dapat ditelusuri tanpa pencatatan manual.  

**ID**
Tujuan  
Metrik keberhasilan  
Cara ukur  
T1  
Tidak ada peminjaman ganda  
0 kendaraan dengan dua peminjaman bertabrakan  
Pemeriksaan basis data dan uji paralel nyata  
T2  
Bukti pengambilan dan pengembalian lengkap  
100% peminjaman selesai memiliki foto odometer dan bukti QR (selama masih dalam masa retensi 7 hari)  
Laporan Excel kolom bukti QR; rincian peminjaman  
T3  
Admin tahu keadaan armada  
Posisi kendaraan berjalan terlihat di peta dan diperbarui tiap 5 detik  
Menu Lacak Kendaraan  
T4  
Masalah di jalan terdeteksi cepat  
Peringatan lokasi dimatikan muncul segera; sinyal hilang ditandai setelah 3 menit  
Peringatan perjalanan di panel  
T5  
Pengajuan hingga persetujuan cepat  
Peminjam dapat mengajukan dalam beberapa ketukan; admin menyetujui dari satu halaman  
Pengamatan uji penerimaan pengguna (belum dilakukan)  
T6  
Rekap tanpa kerja manual  
Laporan periode dapat diekspor ke Excel  
Menu Laporan  
T7  
Seluruh teks berbahasa Indonesia  
0 teks Inggris yang terlihat pengguna  
Penelusuran 74 halaman terang dan gelap  
Target yang bergantung pada pemakaian nyata (T5, serta tingkat adopsi teknisi) belum memiliki angka dasar dan perlu diukur setelah masa percobaan.  
## 4. Ruang Lingkup

### 4.1 Termasuk dalam produk

- Panel admin: dasbor, kendaraan, pengguna, persetujuan, kalender jadwal, Lacak Kendaraan, riwayat perjalanan, peringatan, laporan Excel, QR Pengembalian, pengaturan, log audit, riwayat notifikasi, status integrasi.
- Aplikasi web teknisi: daftar kendaraan hijau/merah, pinjam, ambil, pelacakan, ganti tujuan, kembali, notifikasi, profil.
- REST API bertoken (Sanctum) dan jembatan JSON /app/api/* berbasis sesi untuk aplikasi web.
- Notifikasi dalam aplikasi dan Web Push.
- Retensi data: foto dan jejak lokasi dihapus 7 hari setelah peminjaman berakhir.
- Impor akun karyawan dari CSV dan pembuatan admin lewat perintah artisan.
### 4.2 Dihapus dari rancangan

Fitur  
Alasan  
Aplikasi Android (Flutter)  
Digantikan aplikasi web /app  
Pemberitahuan WhatsApp dan email  
Dihapus pada revisi 27 Nov 2026; email hanya untuk Lupa kata sandi  
Jam ambil/kembali, tanggal kembali, perpanjangan waktu  
Peminjaman hanya memakai tanggal ambil  
Status dan peringatan "terlambat", pengingat perjalanan, peringatan berhenti lama  
Dihapus pada revisi 21 Nov 2026  
Pendaftaran mandiri  
Akun hanya dibuat administrator  
Hapus-lunak (soft delete)  
Data dinonaktifkan, bukan dihapus, demi jejak audit  
### 4.3 Ditunda atau di luar lingkup saat ini

- Integrasi API vendor GPS kendaraan: menunggu spesifikasi vendor; arsitektur sudah memisahkan sumber lokasi.
- Pelacakan saat layar terkunci atau aplikasi ditutup: batas teknologi web; butuh aplikasi asli atau alat GPS kendaraan.
- Pelacakan perjalanan pulang setelah tiba di tujuan, deviasi rute, dan geofence.
- Audit keamanan independen dan uji beban.
## 5. Pengguna dan Peran

Sistem memiliki dua peran. Peran diperiksa di server pada setiap permintaan (middleware EnsureRole dan Policy), bukan hanya disembunyikan di tampilan.  

**Aspek**
Administrator  
Teknisi / Karyawan  
Alamat  
/admin  
/app  
Tujuan  
Mengelola armada dan memantau perjalanan  
Meminjam dan memakai kendaraan  
Jumlah awal  
3 akun  
15 akun  
Login  

**ID Karyawan atau email**

**ID Karyawan atau email**
Dapat  
Kelola kendaraan dan pengguna; setujui/tolak/pindah jadwal/ganti kendaraan; lihat peta langsung dan riwayat; tangani peringatan; laporan Excel; cetak QR; ubah pengaturan; lihat log audit  
Lihat kendaraan hijau/merah; ajukan dan batalkan peminjaman sendiri; ambil dan kembalikan; ganti tujuan; nyalakan pelacakan; baca notifikasi; ganti sandi dan nomor telepon  
Tidak dapat  
Membuka /app  
Membuka /admin; melihat peminjaman atau foto milik orang lain (dijawab 404)  
Admin dan teknisi dapat masuk bersamaan di satu peramban karena memakai dua sesi terpisah (guard web dan portal); keluar dari satu tidak mengeluarkan yang lain. Pihak ketiga yang berkepentingan: satpam pos pengembalian (menjaga QR, tidak memiliki akun) dan vendor GPS (calon penyedia data lokasi).  
## 6. Alur Pengguna Utama

Satu peminjaman bergerak dari Menunggu sampai Selesai; hanya pengajuan yang belum diambil yang dapat ditolak atau dibatalkan.  
Kendaraan dianggap terpakai sampai dikembalikan. Pengajuan yang tidak diambil sampai tanggal ambilnya terlewat dibatalkan otomatis.  

**Langkah**

**Pelaku**

**Hasil**
## 1. Pilih tanggal ambil, kendaraan hijau, dan tujuan; isi keperluan

Teknisi  
Peminjaman berstatus Menunggu; admin dan peminjam diberi notifikasi  
## 2. Setujui atau tolak (alasan wajib bila menolak); boleh memindah tanggal atau mengganti kendaraan

Admin  
Disetujui atau Ditolak  
## 3. Ambil kendaraan pada tanggal ambil: foto odometer dari kamera

Teknisi  
Sedang Digunakan; kendaraan menjadi merah untuk semua orang  
## 4. Nyalakan lokasi; lokasi dikirim tiap 5 detik selama halaman terbuka

Teknisi  
Posisi muncul di peta admin  
## 5. Ganti tujuan bila perlu (titik awal otomatis dari GPS, alasan boleh kosong)

Teknisi  
Riwayat Tujuan bertambah; deteksi tiba dihitung ulang  
## 6. Tiba di tujuan (radius 200 m)

Sistem  
Notifikasi ke peminjam dan admin; pelacakan berhenti  
## 7. Kembali: foto odometer dan pindai QR pos satpam (sekali)

Teknisi  
Selesai; kendaraan hijau lagi; admin melihat "QR pos satpam terpindai"  
## 8. Laporan dan ekspor Excel; 7 hari kemudian foto dan jejak dihapus

Admin, sistem  
Ringkasan tetap tersimpan  
Bila lokasi dimatikan sebelum tiba, ponsel peminjam berbunyi dan admin mendapat peringatan kritis berulang sampai lokasi menyala.  
## 7. Kebutuhan Fungsional

Prioritas: M = wajib (Must), S = penting (Should). Semua kebutuhan di bawah sudah diimplementasikan dan diuji otomatis kecuali bila ditandai lain.  
### 7.1 Autentikasi dan akun (FR-A)


**ID**
Kebutuhan  
Prio  
Kriteria penerimaan  
FR-A1  
Login dengan ID Karyawan atau email dan kata sandi  
M  
Akun valid masuk; admin ke /admin, teknisi ke /app  
FR-A2  
Tidak ada pendaftaran mandiri  
M  
Tidak ada halaman daftar; registration_enabled selalu false  
FR-A3  
Pembatasan percobaan login  
M  
Maks. 6 percobaan/menit per akun+IP dan 60/menit per IP; respons tidak membocorkan keberadaan akun  
FR-A4  
Lupa dan atur ulang kata sandi lewat email  
M  
Token sekali pakai, respons anti-enumerasi, dibatasi laju  
FR-A5  
Ganti kata sandi dan nomor telepon  
M  
Sesi dan token di perangkat lain dicabut saat sandi diganti  
FR-A6  
Akun nonaktif tidak dapat masuk  
M  
Ditolak dengan kode account_inactive  
FR-A7  
Dua sesi bersamaan (admin dan teknisi) di satu peramban  
S  
Keluar dari satu area tidak mengeluarkan area lain  
### 7.2 Kendaraan (FR-V)


**ID**
Kebutuhan  
Prio  
Kriteria penerimaan  
FR-V1  
Admin menambah, mengubah, dan menonaktifkan kendaraan (merek, model, plat, status, odometer)  
M  
Plat unik; data tidak dihapus, hanya dinonaktifkan  
FR-V2  
Dropdown kendaraan berasal dari basis data dan menampilkan merek, model, dan plat  
M  
Tidak ada kendaraan bawaan; basis data awal kosong  
FR-V3  
Daftar kendaraan hijau (tersedia) dan merah (tidak tersedia) dengan nama pemakai dan sejak kapan  
M  
Warna dihitung server (/vehicles/overview)  
FR-V4  
Status perawatan/nonaktif membuat kendaraan tidak dapat dipinjam  
M  
Ditampilkan abu-abu/kuning tanpa tombol Pinjam  
### 7.3 Pengguna (FR-U)


**ID**
Kebutuhan  
Prio  
Kriteria penerimaan  
FR-U1  
Admin menambah, mengubah, dan menonaktifkan pengguna; nomor telepon wajib; kata sandi wajib saat membuat  
M  
Validasi tampil dalam bahasa Indonesia  
FR-U2  
Impor akun dari CSV (asdrive:impor-pengguna) dan pembuatan admin (asdrive:buat-admin, sandi lewat prompt tersembunyi)  
S  
18 akun awal termuat; berkas CSV tidak di-commit  
### 7.4 Peminjaman (FR-B)


**ID**
Kebutuhan  
Prio  
Kriteria penerimaan  
FR-B1  
Peminjam memilih tanggal ambil lewat kalender dropdown; tanpa jam dan tanpa tanggal kembali  
M  
Tanggal minimal hari ini  
FR-B2  
Pemesanan sampai 365 hari ke depan; batas dapat diubah admin (0 = tanpa batas)  
M  
BOOKING_MAX_ADVANCE_DAYS dan Pengaturan > Peminjaman  
FR-B3  
Ketersediaan sadar tanggal: dropdown kendaraan dimuat ulang menurut tanggal terpilih  
M  
Kendaraan yang tertahan tidak dapat dipilih  
FR-B4  
Pencegahan tumpang tindih peminjaman  
M  
409 schedule_conflict; aman terhadap pengajuan serentak (transaksi + lockForUpdate)  
FR-B5  
Tujuan dari riwayat tujuan, pencarian tempat, atau ketuk peta; koordinat wajib dari aplikasi  
M  
Tujuan terpilih masuk riwayat frequent_destinations  
FR-B6  
Admin menyetujui atau menolak (alasan wajib saat menolak)  
M  
Peminjam menerima notifikasi  
FR-B7  
Admin memindah tanggal ambil atau mengganti kendaraan sebelum diambil  
S  
Peminjam diberi tahu  
FR-B8  
Peminjam atau admin membatalkan sebelum diambil  
M  
Status Dibatalkan; kendaraan terbebas  
FR-B9  
Pengajuan yang lewat tanggal ambil dibatalkan otomatis  
S  
bookings:maintain tiap 5 menit  
FR-B10  
Kalender jadwal untuk admin  
S  
Jadwal per kendaraan dan tanggal  
### 7.5 Pengambilan dan pengembalian (FR-C)


**ID**
Kebutuhan  
Prio  
Kriteria penerimaan  
FR-C1  
Ambil kendaraan hanya pada atau setelah tanggal ambil dan status Disetujui  
M  
Sebelum itu 422 "belum dapat diambil"  
FR-C2  
Foto odometer wajib dari kamera saat ambil; peminjam tidak mengetik angka  
M  
Tanpa foto, pengiriman ditolak; cadangan pemilih foto bila kamera tidak tersedia  
FR-C3  
Setelah ambil, status Sedang Digunakan dan kendaraan merah untuk semua orang  
M  
Kendaraan dianggap terpakai sampai dikembalikan  
FR-C4  
Kembali: foto odometer wajib dan pindai QR pos satpam wajib  
M  
Tanpa keduanya tombol kirim nonaktif; QR salah ditolak 422 qr_token  
FR-C5  
QR dipindai sekali; pengembalian kedua ditolak dan bukti pertama tidak ditimpa  
M  
422 pada percobaan kedua  
FR-C6  
Posisi ponsel saat memindai QR dicatat dan ditandai bila lebih dari 500 m dari kantor  
S  
Hanya ditandai, tidak memblokir (dapat diubah)  
FR-C7  
Admin mencetak QR dan membuat ulang kode (QR lama langsung tidak berlaku)  
M  
Menu QR Pengembalian  
FR-C8  
Angka odometer dapat diverifikasi admin dari foto  
S  
Kolom opsional di rincian  
### 7.6 Pelacakan dan perubahan tujuan (FR-T)


**ID**
Kebutuhan  
Prio  
Kriteria penerimaan  
FR-T1  
Peminjam menyalakan pelacakan setelah ambil; lokasi dikirim tiap 5 detik selama halaman terbuka  
M  
Titik disimpan lokal bila offline dan dikirim ulang; idempoten, maks. 100 titik/permintaan  
FR-T2  
Peta langsung untuk admin (Leaflet/OpenStreetMap), diperbarui tiap 5 detik, dengan jejak dan rute terencana  
M  
Menu Lacak Kendaraan  
FR-T3  
Alarm lokasi dimatikan sebelum tiba: layar merah, bunyi, getar di ponsel; peringatan kritis ke admin  
M  
Berulang tiap 45 detik sampai lokasi menyala  
FR-T4  
Notifikasi tiba di tujuan (radius 200 m, 2 titik akurat berurutan, kecepatan sampai 20 km/jam); pelacakan berhenti  
M  
Notifikasi ke peminjam dan admin  
FR-T5  
Sinyal hilang ditandai setelah 3 menit tanpa data; "belum menyalakan lokasi" setelah 5 menit  
M  
trips:monitor tiap menit  
FR-T6  
Mobil sekadar berhenti tidak memicu bunyi atau peringatan  
M  
Hanya label "Berhenti" di peta  
FR-T7  
Ganti tujuan di tengah perjalanan: titik awal otomatis dari GPS, alasan boleh kosong  
M  
Tercatat di booking_destination_changes; deteksi tiba dihitung ulang  
FR-T8  
Riwayat Tujuan tampil sebagai daftar poin, poin terakhir bertanda "Tujuan saat ini"  
S  
Terlihat peminjam dan admin  
FR-T9  
Admin menangani peringatan: telepon, Saya tangani, Selesaikan (catatan wajib), Peringatkan lewat aplikasi, Akhiri pelacakan (alasan wajib)  
M  
Riwayat penanganan tersimpan  
FR-T10  
Sumber lokasi dari alat GPS vendor  
S  
Belum diimplementasikan; menunggu spesifikasi vendor (bagian 11.3)  
### 7.7 Notifikasi (FR-N)


**ID**
Kebutuhan  
Prio  
Kriteria penerimaan  
FR-N1  
Lonceng dalam aplikasi untuk admin dan teknisi  
M  
Diperiksa tiap sekitar 20 detik saat terbuka  
FR-N2  
Web Push untuk admin dan teknisi (HTTPS; iPhone setelah ditambahkan ke Layar Utama)  
S  
Kunci VAPID dibuat otomatis; pengiriman nyata belum diuji  
FR-N3  
Notifikasi keras di panel admin: sirene sekitar 9 detik, getar, toast, judul tab berkedip  
S  
Aktif setelah satu klik tombol suara  
FR-N4  
Log pengiriman per kanal dan halaman Riwayat Notifikasi serta Status Integrasi  
S  
Status: queued, sending, sent, delivered, failed, skipped  
FR-N5  
Seluruh teks notifikasi dalam Bahasa Indonesia  
M  
Diuji otomatis  
### 7.8 Laporan, pengaturan, retensi, dan audit (FR-R)


**ID**
Kebutuhan  
Prio  
Kriteria penerimaan  
FR-R1  
Dasbor ringkasan dan kartu Peringatan Perjalanan  
M  
Kartu "Sedang berhenti" dan "Peringatan terbuka" sudah dihapus  
FR-R2  
Riwayat Perjalanan dan detail peminjaman  
M  
Jejak terlihat 7 hari setelah selesai  
FR-R3  
Laporan dan ekspor Excel (termasuk kolom bukti QR)  
M  
Ekspor anti-injeksi formula  
FR-R4  
Pengaturan operasional: lokasi kantor, aturan pelacakan, penyedia peta, batas pemesanan, retensi  
M  
Dapat diubah admin tanpa ubah kode  
FR-R5  
Retensi: foto dan jejak dihapus 7 hari setelah peminjaman berakhir; ringkasan tetap  
M  
asdrive:bersihkan-riwayat harian 02:45; --dry-run tersedia  
FR-R6  
Log audit append-only  
M  
Tidak dapat diubah dari antarmuka  
FR-R7  
Validasi formulir seragam: kolom wajib merah, pesan "Kolom ini wajib diisi", gulir ke kolom pertama yang salah  
M  
Berlaku di panel, aplikasi web, dan halaman masuk  
FR-R8  
Tema terang dan gelap serta animasi ringan yang menghormati reduced motion  
S  
Disimpan di peramban  
## 8. Aturan Bisnis

Aturan berikut diputuskan server, bukan layar. Nilai bawaan dapat diubah admin di Pengaturan bila tertera.  

**ID**
Aturan  
Nilai bawaan / sumber  
BR-1  
Satu kendaraan hanya punya satu peminjam yang menahannya pada satu waktu, termasuk pengajuan yang belum disetujui  
Diterapkan di server  
BR-2  
Sebuah peminjaman menahan kendaraan untuk tanggal ambil X bila kendaraan sedang dipakai (tanggal apa pun), atau bila peminjaman itu berstatus menunggu/disetujui dengan tanggal ambil sama atau lebih awal dari X  
Ketersediaan sadar tanggal  
BR-3  
Peminjaman yang tanggalnya lebih belakangan tidak menahan kendaraan untuk tanggal yang lebih awal; yang lebih dulu didahulukan  
Asumsi yang perlu dikonfirmasi (bagian 14)  
BR-4  
Kendaraan dianggap terpakai sampai dikembalikan; tidak ada batas jam kembali  
Keputusan revisi 21 Nov 2026  
BR-5  
Batas pemesanan ke depan  
365 hari; 0 = tanpa batas  
BR-6  
Titik awal perjalanan selalu kantor, diatur admin  
Pengaturan > Lokasi Kantor  
BR-7  
Pengembalian sah hanya dengan foto odometer dan QR pos satpam yang benar  
QR berbentuk ASDRIVE-KEMBALI:<token>  
BR-8  
Pemindaian QR di luar radius kantor hanya ditandai  
500 m  
BR-9  
Tiba di tujuan  
Radius 200 m, 2 titik akurat berurutan, kecepatan sampai 20 km/jam  
BR-10  
Sinyal hilang  
3 menit tanpa data  
BR-11  
Belum menyalakan lokasi  
5 menit setelah pengambilan  
BR-12  
Jeda ulang alarm lokasi dimatikan  
45 detik  
BR-13  
Interval kirim lokasi  
5 detik (terendah 5)  
BR-14  
Foto odometer dan jejak lokasi dihapus setelah peminjaman berakhir lebih dari  
7 hari; ringkasan tetap  
BR-15  
Tujuan yang sering dikunjungi tidak ikut dihapus retensi  
Preferensi pengguna  
BR-16  
Riwayat peminjaman di aplikasi teknisi  
7 hari terakhir; panel admin tetap memuat ringkasan  
BR-17  
Akun hanya dibuat administrator; entitas dinonaktifkan, tidak dihapus  
Keputusan desain  
## 9. Kebutuhan Non-Fungsional


**ID**

**Kategori**
Kebutuhan  
Bukti / status  
NFR-1  
Keamanan  
Kata sandi di-hash (bcrypt); kebijakan sandi minimal 10 karakter, huruf besar, huruf kecil, dan angka  
Terimplementasi; lihat pertanyaan terbuka tentang sandi awal 8 karakter (bagian 14)  
NFR-2  
Keamanan  
Sesi + CSRF untuk web (cookie HttpOnly, SameSite; Secure di HTTPS); token Sanctum berkedaluwarsa dan dicabut saat keluar atau sandi diganti  
Diuji otomatis  
NFR-3  
Keamanan  
Otorisasi di server per peminjaman, foto, dan lokasi; akses ke milik orang lain dijawab 404  
PortalWebTest, SecurityTest  
NFR-4  
Keamanan  
Header CSP, HSTS, nosniff, frame-deny; Permissions-Policy hanya mengizinkan kamera dan lokasi di /app; CORS tertutup bawaan  
Diuji otomatis  
NFR-5  
Keamanan  
Pembatas laju per rute dengan ember sendiri-sendiri (login, ambil/kembali 20/menit, kirim lokasi 120/menit)  
ThrottleBucketsTest  
NFR-6  
Keamanan  
Foto privat lewat endpoint terotorisasi (tanpa URL publik); tipe dan ukuran divalidasi  
Diuji otomatis  
NFR-7  
Keamanan  
Rahasia hanya di .env atau terenkripsi dengan APP_KEY di basis data; log integrasi menyamarkan rahasia; tidak ada kredensial di kode  
Tinjauan kode  
NFR-8  
Keamanan  
Ekspor XLSX anti-injeksi formula; log audit append-only  
Diuji otomatis  
NFR-9  
Privasi  
Lokasi dikumpulkan hanya selama peminjaman berjalan dan berhenti saat tiba atau dikembalikan; karyawan diberi tahu bahwa lokasi dipantau  
Retensi 7 hari  
NFR-10  
Keandalan  
Tanpa peminjaman ganda walau pengajuan serentak  
Uji paralel nyata di MariaDB  
NFR-11  
Keandalan  
Titik lokasi idempoten dan disimpan lokal saat offline  
Diuji otomatis  
NFR-12  
Keandalan  
Scheduler (trips:monitor, bookings:maintain, retensi) dan antrean (queue:work) wajib berjalan  
Dokumen DEPLOYMENT  
NFR-13  
Kinerja  
Peta admin diperbarui tiap 5 detik; lokasi dikirim tiap 5 detik; kirim batch maksimal 100 titik  
Belum diuji beban  
NFR-14  
Bahasa  
Seluruh antarmuka, validasi, notifikasi, dan dokumentasi pengguna berbahasa Indonesia  
Penelusuran 74 halaman  
NFR-15  
UX  
Responsif untuk HP, tablet, laptop; tema terang dan gelap; mencegah kirim ganda dengan indikator proses  
Uji browser Chromium  
NFR-16  
Kompatibilitas  
Kamera, GPS, dan Web Push membutuhkan HTTPS (atau localhost)  
Belum diuji di HP nyata  
NFR-17  
Kompatibilitas  
MySQL/MariaDB; SQLite hanya untuk pengujian  
MariaDB 10.11 teruji; MySQL 8 belum  
NFR-18  
Pemeliharaan  
Skema dari migrasi Laravel; dump asdrive_schema.sql identik dengan hasil migrasi; ERD dan dokumentasi tersedia  
verify-schema.sh  
NFR-19  
Pemeliharaan  
Logika bisnis ada di layanan terpisah (peminjaman, pelacakan, peta, notifikasi, retensi); penyedia peta dan kanal notifikasi dapat dipilih lewat pengaturan; kontroler API dipakai bersama oleh aplikasi web  
Arsitektur bagian 10  
## 10. Arsitektur dan Model Data

### 10.1 Arsitektur

Satu kodebasis Laravel melayani panel admin, aplikasi web teknisi, dan REST API. Garis putus-putus menandai bagian yang opsional atau belum tersambung.  
Keputusan arsitektur  
Alasan  
Aplikasi web /app menggantikan aplikasi Android  
Satu kodebasis; dapat dipasang ke layar utama HP; tidak perlu distribusi aplikasi  
Jembatan /app/api/* memakai kontroler yang sama dengan /api/*  
Logika tidak ganda; klien lain dapat ditambahkan tanpa mengubah aturan  
Dua sesi terpisah (guard web dan portal)  
Admin dan teknisi dapat masuk bersamaan di satu peramban  
Aturan dihitung di server (ketersediaan, tiba, sinyal hilang)  
Klien tidak dapat memalsukan keputusan  
Peta dan rute diproksi lewat server  
Kunci penyedia peta tidak pernah sampai ke klien  
Pengaturan operasional di tabel system_settings  
Aturan dapat diubah admin tanpa ubah kode  
### 10.2 Model data

Skema berasal dari migrasi Laravel (27 tabel termasuk migrations, 42 kunci asing); diagram lengkap ada di docs/erd/ERD_ASDrive.html.  

**Kelompok**
Tabel utama  
Fungsi  
Akun  
users, personal_access_tokens, password_reset_tokens  
Admin dan teknisi, token API, reset sandi  
Armada  
vehicles  
Merek, model, plat, status, odometer  
Peminjaman  
bookings, booking_status_histories, booking_destination_changes, frequent_destinations  
Tanggal ambil, tujuan, rute, status, finished_at, detail_purged_at, riwayat status dan tujuan  
Pengambilan dan pengembalian  
vehicle_checkouts, vehicle_checkins, vehicle_photos  
Foto odometer, bukti QR (qr_verified_at, lokasi, jarak)  
Pelacakan  
trip_tracks, trip_locations, trip_alerts, trip_alert_events, planned_routes, planned_route_points  
Status pelacakan, titik lokasi, peringatan dan penanganannya, rute terencana  
Notifikasi  
app_notifications, notification_deliveries, push_subscriptions, device_tokens  
Lonceng, log pengiriman per kanal, langganan push  
Sistem  
system_settings, audit_logs, integration_logs, jobs, failed_jobs, migrations  
Pengaturan, jejak audit append-only, log integrasi, antrean  
Tabel yang dihapus pada revisi: booking_extensions (tambah waktu). Kolom pickup_at, return_at, dan early_odometer_at pada bookings dihapus. Hapus-lunak tidak dipakai.  
## 11. Antarmuka API dan Titik Integrasi

### 11.1 Dua jalur akses ke logika yang sama

Aplikasi web /app memanggil jembatan JSON /app/api/* dengan sesi dan CSRF. Jembatan itu memakai kontroler yang sama dengan REST API bertoken /api/*, sehingga jalur dan isi permintaan identik dan klien lain (mobile atau integrasi) dapat dipasang tanpa mengubah logika. Format galat seragam: { message, errors, code }.  

**Kode**

**Arti**
401 / 403 / 404  
Belum masuk / tidak berwenang / tidak ditemukan atau milik orang lain  
409  
Bentrok jadwal (schedule_conflict) atau peminjaman tidak sedang aktif (booking_not_active)  
422  
Validasi gagal, termasuk QR salah atau belum waktunya diambil  
429  
Terlalu banyak permintaan  
### 11.2 Kelompok endpoint


**Kelompok**
Contoh endpoint  
Catatan  
Autentikasi dan profil  
POST /auth/login, GET /auth/me, POST /auth/forgot-password, PUT /profile, POST /profile/password  
Login dengan email atau ID Karyawan  
Kendaraan  
GET /vehicles, GET /vehicles/overview  
is_available, unavailable_reason, current_booking  
Peminjaman  
GET/POST /bookings, /bookings/{id}/approve, /reject, /cancel  
POST /bookings menerima pickup_date, tujuan, koordinat tujuan  
Ambil dan kembali  
POST /bookings/{id}/checkout, /checkin  
Multipart: odometer_photo; kembali juga qr_token  
Ganti tujuan  
POST /bookings/{id}/destination, GET/DELETE /destinations/frequent  
Titik awal dari GPS terakhir  
Pelacakan  
POST /bookings/{id}/tracking/start, /locations, /tracking/events, GET /bookings/{id}/tracking  
Hanya pemilik peminjaman yang sedang digunakan  
Admin pelacakan  
GET /admin/tracking, GET /admin/tracking/{booking}/trail  
Peta dan jejak  
Peta  
GET /geo/search, GET /geo/reverse, POST /geo/route  
Diproksi lewat server; kunci tidak pernah sampai ke klien  
Foto dan notifikasi  
GET /photos/{id}, GET /notifications, POST /notifications/read-all  
Foto hanya untuk pemilik atau admin  
Referensi lengkap ada di docs/API.md; kontrak diuji di BookingApiTest, InspectionApiTest, TripTrackingTest, dan PortalWebTest.  
### 11.3 Integrasi vendor GPS (belum diimplementasikan)

Pelacak GPS sudah terpasang di kendaraan, tetapi vendor belum memberikan spesifikasi API. Yang sudah tersedia dan yang masih dibutuhkan:  
Sudah tersedia  
Yang dibutuhkan saat spesifikasi vendor ada  
Titik lokasi diterima, divalidasi, disimpan idempoten, dan dianalisis oleh TripTrackingService (tiba, sinyal hilang, peta, jejak)  
Dokumen API vendor: autentikasi, format data, frekuensi, cara memetakan perangkat ke kendaraan  
Layanan pelacakan terpisah dari tampilan, sehingga sumber lokasi baru cukup memanggil layanan yang sama  
Adaptor (tarik berkala atau penerima webhook) yang menerjemahkan data vendor menjadi titik lokasi per kendaraan  
Tabel trip_locations dan trip_tracks per peminjaman  
Kolom atau tabel pemetaan kendaraan ke ID perangkat GPS dan keputusan aturan "lokasi dimatikan" untuk sumber alat  
Log integrasi dengan rahasia disamarkan (integration_logs)  
Pengujian dengan data vendor nyata  
Aturan "lokasi dimatikan" saat ini khas ponsel; dengan alat GPS kendaraan, aturan itu perlu didefinisikan ulang (misalnya alat terlepas atau tidak mengirim data). Pekerjaan ini diperkirakan membutuhkan perubahan terbatas pada lapisan pelacakan, bukan perancangan ulang.  
## 12. Strategi dan Hasil Pengujian

Setiap perubahan perilaku diuji otomatis; pengujian yang menemukan galat diperbaiki dan diberi tes regresi. Angka berikut hasil yang benar-benar dijalankan (rincian di tests/TEST_REPORT.md).  

**Lapisan**
Alat  
Cakupan  

**Hasil**
Backend  
PHPUnit di SQLite  
Fitur API, web, keamanan, notifikasi, retensi  
234 lulus, 3 dilewati, 1.466 asersi  
Backend  
PHPUnit di MariaDB 10.11  
Sama, ditambah uji konkurensi dengan proses paralel nyata  
237 lulus, 1.473 asersi  
Migrasi  
MariaDB nyata  
Instalasi baru, peningkatan dari data lama, rollback  
Lulus; satu galat khusus MariaDB ditemukan dan diperbaiki  
Skema  
verify-schema.sh  
Dump SQL identik dengan hasil migrasi  
Identik  
Browser  
Playwright (Chromium)  
Alur lengkap pinjam, setujui, ambil, lacak, ganti tujuan, lokasi mati, tiba, kembali (foto + QR), bukti di admin; ukuran HP, tablet, laptop  
Rangkaian uji e2e lulus, termasuk validasi kolom wajib (42 pemeriksaan), login bersamaan, sesi dan animasi  
Penelusuran  
Playwright  
74 halaman, tema terang dan gelap  
Tanpa galat JavaScript  
### 12.1 Yang belum teruji

- HP nyata (Chrome Android, Safari iPhone): kamera dan GPS di pengujian adalah tiruan.
- Domain HTTPS kantor; pengiriman Web Push dan FCM nyata; SMTP nyata untuk Lupa kata sandi.
- Pencarian tempat dan rute OpenStreetMap/Google (lingkungan uji tanpa internet umum); hanya diuji dengan penyedia tiruan.
- MySQL 8 (yang diuji MariaDB 10.11).
- Uji beban dan audit keamanan atau penetration test independen.
- Uji penerimaan pengguna (UAT) oleh teknisi dan admin ASNET.
### 12.2 Kriteria lulus sebelum produksi

- [ ] Seluruh alur peminjaman dicoba di HP Android dan iPhone nyata lewat HTTPS.
- [ ] Web Push diterima di perangkat nyata dan terbukti membuka halaman yang benar.
- [ ] Cadangan dan pemulihan basis data dicoba sesuai BACKUP_RESTORE.md.
- [ ] Scheduler dan antrean berjalan di server produksi (supervisor/cron).
- [ ] Berkas CSV akun awal dihapus dari server dan semua kata sandi awal sudah diganti.
- [ ] UAT dengan sedikitnya satu admin dan beberapa teknisi.
- [ ] Tinjauan keamanan independen.
## 13. Fase Pengembangan dan Status

Pengelompokan di bawah ini disusun ulang dari riwayat pengerjaan (bukan jadwal proyek formal).  

**Fase**
Isi  
Status  
## 1. Fondasi

Laravel + MySQL, autentikasi, pengguna, kendaraan, peminjaman, persetujuan, pencegahan bentrok, API Sanctum  
Selesai dan teruji  
## 2. Ambil dan kembali

Foto odometer wajib, riwayat status, kalender jadwal, laporan dan ekspor Excel  
Selesai dan teruji  
## 3. Pelacakan

Pelacakan lokasi ponsel, peta langsung, peringatan, ganti tujuan, tiba di tujuan  
Selesai dan teruji (GPS tiruan)  
## 4. Notifikasi dan keamanan

Notifikasi dalam aplikasi, Web Push, log pengiriman, pembatas laju, header keamanan, audit  
Selesai dan teruji (pengiriman nyata belum)  
## 5. Revisi arah

Aplikasi web /app menggantikan Android; peminjaman tanggal saja; QR pengembalian; retensi 7 hari; penghapusan pengingat, keterlambatan, WhatsApp, dan email  
Selesai (revisi 21 dan 27 Nov 2026)  
## 6. Penyempurnaan

Pemesanan sampai 365 hari dengan ketersediaan sadar tanggal; validasi kolom wajib seragam; riwayat tujuan berupa poin; QR dipindai sekali; peminjaman aktif di beranda  
Selesai; paket v22  
## 7. Uji lapangan dan produksi

HP nyata, HTTPS, Web Push nyata, UAT, tinjauan keamanan  
Belum dimulai  
## 8. Integrasi vendor GPS

Adaptor sumber lokasi alat  
Menunggu spesifikasi vendor  
## 14. Risiko, Batasan, dan Pertanyaan Terbuka

### 14.1 Risiko


**ID**
Risiko  
Dampak  
Kemungkinan  
Mitigasi  
R1  
Pelacakan berhenti saat layar terkunci atau aplikasi ditutup (batas peramban)  
Posisi tidak tercatat; peringatan sinyal hilang  
Tinggi  
Minta layar menyala dan aplikasi di depan; Wake Lock; pasang ke Layar Utama; jangka panjang: alat GPS vendor atau aplikasi asli  
R2  
Kamera, GPS, dan push tidak jalan tanpa HTTPS  
Ambil/kembali dan pelacakan tidak bisa dipakai  
Sedang  
Pasang sertifikat HTTPS sebelum pemakaian (INSTALASI.md)  
R3  
Perilaku iPhone/Safari lebih ketat soal GPS dan push  
Fitur tidak sama dengan Android  
Sedang  
Uji di iPhone nyata; push hanya bila ditambahkan ke Layar Utama (iOS 16.4+)  
R4  
QR pos satpam difoto lalu dipakai dari tempat lain  
Bukti pengembalian palsu  
Sedang  
Posisi saat pindai dicatat dan ditandai; QR dapat dibuat ulang; tempel di pos yang diawasi  
R5  
Berkas CSV kata sandi awal bocor  
Akun dikuasai pihak lain  
Sedang  
Di .gitignore; hapus setelah dipakai; wajibkan ganti sandi  
R6  
Kehilangan APP_KEY  
Rahasia terenkripsi tidak terbaca  
Rendah  
Cadangkan APP_KEY terpisah dari basis data  
R7  
Scheduler atau antrean tidak berjalan  
Sinyal hilang tidak terdeteksi; notifikasi tertahan  
Sedang  
Pantau supervisor/cron; halaman Status Integrasi  
R8  
Lokasi pribadi karyawan dipantau  
Isu privasi dan penerimaan  
Sedang  
Pelacakan hanya selama peminjaman; retensi 7 hari; sosialisasi ke karyawan  
R9  
Spesifikasi vendor GPS tak kunjung ada  
Pelacakan tetap bergantung ponsel  
Sedang  
Tetap pakai ponsel; adaptor dibuat saat spesifikasi tersedia  
R10  
Belum ada uji beban dan audit keamanan  
Kelemahan tak terdeteksi  
Sedang  
Jadwalkan sebelum produksi penuh  
### 14.2 Asumsi yang perlu dikonfirmasi

- Pengajuan yang belum disetujui juga menahan kendaraan.
- Peminjaman dengan tanggal lebih awal didahulukan atas yang lebih belakangan; peminjaman yang tanggalnya lebih belakangan tidak menahan kendaraan untuk tanggal yang lebih awal.
- Batas pemesanan bawaan 365 hari (permintaan awal menyebut jangka lebih pendek, mis. 30 hari); admin dapat menurunkannya.
- QR pos satpam bersifat tetap, bukan berganti tiap hari.
- Pemindaian QR jauh dari kantor hanya diberi tanda, tidak ditolak.
- Sinyal hilang diperlakukan seperti lokasi dimatikan karena di web keduanya tampak sama.
### 14.3 Pertanyaan terbuka


**No**
Pertanyaan  
Pemilik keputusan  
Q1  
Kebijakan sandi minimal 10 karakter dengan huruf besar, kecil, dan angka, sedangkan sebagian akun awal memakai sandi 8 karakter. Apakah sandi awal dipaksa diganti saat login pertama, atau minimal diturunkan menjadi 8?  
ASNET (admin)  
Q2  
Siapa vendor GPS dan kapan dokumentasi API tersedia?  
ASNET  
Q3  
Apakah QR pos satpam cukup tetap, atau perlu berganti berkala?  
ASNET  
Q4  
Apakah pengembalian di luar radius 500 m dari kantor harus ditolak, bukan hanya ditandai?  
ASNET  
Q5  
Berapa lama data ringkasan (tanpa foto dan jejak) disimpan di panel admin?  
ASNET  
Q6  
Domain HTTPS apa yang akan dipakai dan di mana server ditempatkan?  
ASNET (IT)  
Q7  
Apakah karyawan memakai HP pribadi, dan sudah ada kebijakan persetujuan pelacakan lokasi?  
ASNET (HR/IT)  
## 15. Lampiran

### 15.1 Glosarium


**Istilah**

**Arti**
ASDrive  
Nama sistem peminjaman kendaraan dan pemantauan perjalanan ASNET  
Teknisi / karyawan  
Pengguna aplikasi web /app yang meminjam kendaraan  
Tanggal ambil  
Satu-satunya tanggal pada peminjaman; tidak ada jam dan tanggal kembali  
Odometer  
Penunjuk jarak tempuh kendaraan; difoto saat ambil dan kembali  
QR pengembalian  
Kode di pos satpam berisi ASDRIVE-KEMBALI:<token>, wajib dipindai saat mengembalikan  
Retensi  
Aturan penghapusan foto dan jejak lokasi 7 hari setelah peminjaman berakhir  
Sinyal hilang  
Tidak ada kiriman lokasi selama 3 menit  
Web Push  
Notifikasi sistem peramban (butuh HTTPS)  
Sanctum  
Pustaka token API Laravel  
Guard web / portal  
Dua sesi terpisah untuk admin dan teknisi  
ERD  
Diagram relasi basis data (docs/erd/)  
UAT  
Uji penerimaan pengguna  
### 15.2 Dokumen rujukan di repositori


**Dokumen**
Isi  
README.md  
Gambaran proyek dan status kesiapan  
docs/INSTALASI.md, DEPLOYMENT.md, BACKUP_RESTORE.md, DOMAIN.md  
Pemasangan, penerapan, cadangan, domain dan HTTPS  
docs/ALUR_PEMINJAMAN.md, APLIKASI_WEB.md, PELACAKAN_PERJALANAN.md, KALENDER_JADWAL.md  
Alur dan aturan fitur  
docs/API.md, SKEMA_DATABASE.md, docs/erd/  
Kontrak API, skema, dan diagram relasi  
docs/NOTIFIKASI.md, KEAMANAN.md, IMPOR_PENGGUNA.md, TROUBLESHOOTING.md, PANDUAN_DEMO.md  
Notifikasi, keamanan, impor akun, pemecahan masalah, demo  
tests/TEST_REPORT.md  
Hasil pengujian nyata
