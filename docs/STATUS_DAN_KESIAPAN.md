# Status dan Kesiapan ASDrive

## Gambaran sistem

- **Nama:** ASDrive
- **Pemilik:** PT Usaha Adi Sanggoro (ASNET)
- **Versi rujukan:** paket v22, Laravel 12, PHP 8.3
- **Bentuk:** satu aplikasi Laravel dengan panel admin `/admin`, aplikasi web teknisi `/app`, dan REST API Sanctum
- **Database:** MySQL/MariaDB
- **Pengguna awal:** 3 administrator dan 15 teknisi/karyawan

## Status yang dinyatakan dalam PRD

- Fitur utama telah diimplementasikan dan diuji otomatis.
- Pengujian otomatis backend, migrasi, skema, dan alur browser dinyatakan lulus sesuai angka pada PRD.
- Aplikasi Android Flutter dihentikan; aplikasi web responsif `/app` menjadi jalur pengguna teknisi.
- Pelacakan lokasi saat ini menggunakan ponsel peminjam.
- Integrasi GPS kendaraan dari vendor **belum diimplementasikan** karena dokumentasi API vendor belum tersedia.

## Batasan yang belum tervalidasi

- Pengujian kamera dan GPS pada HP Android/iPhone nyata.
- Domain HTTPS kantor.
- Web Push dan SMTP nyata.
- Pencarian tempat dan rute dengan penyedia peta di lingkungan internet nyata.
- MySQL 8 (yang tercatat diuji adalah MariaDB 10.11).
- Uji beban dan audit keamanan independen.
- Uji penerimaan pengguna (UAT) oleh admin dan teknisi ASNET.

## Catatan kesiapan

Sistem tidak boleh dinyatakan 100% siap operasional sebelum pemeriksaan lapangan dan produksi pada PRD diselesaikan. Rincian lengkap tetap merujuk ke [PRD_ASDrive.md](./PRD_ASDrive.md), khususnya bagian 12–14.
