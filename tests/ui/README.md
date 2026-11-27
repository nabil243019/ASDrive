# Uji UI (Playwright, Chromium headless)

Skrip ini dipakai untuk menguji panel admin lewat browser sungguhan (bukan bagian PHPUnit). Akun admin dev dibuat oleh `reset_dev.sh` dari variabel lingkungan `UI_ADMIN_PASSWORD` (dan opsional `UI_ADMIN_EMAIL`); isi sandi lokal bebas, jangan pakai di produksi.

- `reset_dev.sh`: migrate:fresh + fixture UJI (admin uji, teknisi uji, kendaraan uji; bukan data produk) (menghapus semua data di DB dev!).
- `e2e3.py`: tema gelap/terang, akun dibuat admin (tanpa pendaftaran). `shots.py`: tangkapan layar dokumentasi (jalankan pada basis data bersih berisi admin saja).
- `e2e.py`: alur peminjaman, kendaraan, pengguna, pengaturan, ekspor xlsx.
- `e2e_asdrive.py`: API ↔ panel admin untuk revisi ASDrive (tanggal ambil, QR, ganti tujuan, tujuan sering, daftar hijau/merah, retensi 7 hari).
- `e2e_login_bersamaan.py` dan `e2e_sesi_animasi.py`: admin dan teknisi login bersamaan di satu browser; animasi dan loading.
- `e2e_portal.py`: **aplikasi web teknisi `/app`** di HP, tablet, dan laptop, dengan kamera palsu (QR) dan GPS palsu. **Sebelum menjalankannya, setelah `reset_dev.sh`, jalankan `python3 mkqr.py`** (butuh `ffmpeg` dan `Pillow`) agar video kamera palsu memuat token QR yang berlaku saat itu; variabel `QR_TMP` (bawaan `/tmp/asdrive-uji`) menentukan lokasi berkasnya.
- `e2e6.py`: revisi 6 (Kalender Jadwal admin: angka per tanggal, rincian saat diklik, pesan tanggal kosong, tombol kembali, angka berkurang otomatis saat teknisi membatalkan dari API, filter kendaraan, layar HP, tema gelap). Skrip memakai pengecekan dari sisi Python karena CSP halaman melarang `eval`.
- `e2e7.py`: animasi, tata letak dasbor, dan unduhan Excel (4 jenis laporan, filter, galat; berkas dibuka dengan openpyxl, `pip install openpyxl`).
- `e2e9.py`: Lacak Kendaraan (pelacakan dari lokasi ponsel): peta live, peringatan lokasi mati, alarm admin, tangani/selesaikan, peringatkan peminjam, tiba di tujuan otomatis, riwayat, tema gelap & layar HP.
- `crawl.py` (`UI_THEME=light|dark`): membuka semua halaman admin dan memastikan tidak ada 4xx/5xx atau galat JS.
- `harness.py`: memetakan CDN (jsDelivr) ke paket npm lokal karena lingkungan uji tidak dapat mengakses CDN. Di komputer dengan internet, hapus `route()` dan pakai CDN langsung.

Butuh: `pip install playwright`, Chromium, server `php artisan serve` di 127.0.0.1:8000.

Variabel lingkungan: `UI_ADMIN_PASSWORD` (wajib), `UI_ADMIN_EMAIL` (opsional), `UI_CDN_DIR` (opsional, folder `node_modules` berisi bootstrap, bootstrap-icons, flatpickr, chart.js, leaflet bila CDN tidak terjangkau). Login admin dibatasi 6 percobaan/menit: beri jeda antar skrip. Jalankan dari folder `tests/ui` dengan `mkdir -p shots`.
