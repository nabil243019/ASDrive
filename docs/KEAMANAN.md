# Catatan Keamanan

- Sandi di-hash (bcrypt); kebijakan sandi min. 10 karakter dengan huruf besar, huruf kecil, dan angka; reset sandi dengan token sekali pakai, respons anti-enumerasi, dibatasi laju.
- API: token Sanctum berkedaluwarsa, dicabut saat keluar/ganti sandi/nonaktif; peran dicek di server (Policy) pada setiap peminjaman & foto.
- Foto privat, disajikan lewat endpoint terotorisasi; tipe/ukuran divalidasi.
- Pencegahan bentrok: transaksi + `lockForUpdate` + query tumpang tindih (diuji dengan proses paralel nyata di MySQL/MariaDB).
- Header keamanan (CSP untuk web, HSTS, nosniff, frame), CORS tertutup bawaan, rate limiting, redaksi rahasia di log integrasi, ekspor XLSX anti-injeksi formula, catatan log append-only.
- Rahasia hanya di `.env`/berkas server; tidak ada kredensial di kode atau ZIP. Data lokasi hanya diterima dari pemilik peminjaman yang sedang berjalan; admin tidak dapat dipalsukan lewat API aplikasi.
- Tidak ada hapus-lunak: data dinonaktifkan, bukan dihapus (jejak audit).
- Tidak ada pendaftaran mandiri: akun hanya dibuat administrator di panel, sehingga orang luar tidak dapat membuat akun. Login dibatasi laju: ketat per akun (6 percobaan/menit per akun+IP, anti tebak sandi) dan longgar per IP (60/menit) supaya banyak karyawan di satu Wi-Fi kantor tidak saling memblokir; respons tidak membocorkan apakah email terdaftar.
- Tidak ada akun/sandi bawaan di kode. Akun awal berasal dari `database/data-awal/karyawan.csv` (kata sandi awal ada di berkas itu dalam teks biasa; di basis data tersimpan sebagai hash). **Berkas ini sensitif**: ada di `.gitignore`, jangan dibagikan, dan hapus dari server setelah akun terbuat dan kata sandi diganti. Admin tambahan dibuat dengan `asdrive:buat-admin` (sandi lewat prompt tersembunyi).
- **Sesi admin dan teknisi terpisah** (guard `web` untuk `/admin`, `guard` `portal` untuk `/app`, dipilih middleware `PilihGuardSesi` menurut alamat). Keduanya bisa aktif bersamaan di satu browser; logout hanya mengakhiri sesinya sendiri (`/keluar` admin, `/app/keluar` teknisi). ID sesi diganti saat login (anti session-fixation); token CSRF tidak diputar saat login lain agar formulir yang terbuka tidak kedaluwarsa. Peran tetap diperiksa server di setiap rute (`role:admin` / `role:technician`).
- Rahasia terenkripsi di basis data (mis. kunci peta) memakai `APP_KEY`. **Cadangkan `APP_KEY`**: tanpa kunci itu rahasia terenkripsi tidak dapat dibaca.
- Lokasi ponsel adalah data pribadi: dikumpulkan hanya selama peminjaman berjalan, berhenti otomatis saat tiba/dikembalikan, dan **jejak serta foto odometer dihapus 7 hari setelah peminjaman selesai** (`RETENTION_DETAIL_DAYS`; `RETENTION_TRIP_LOCATIONS_DAYS` menjadi batas atas cadangan). Beri tahu karyawan bahwa lokasi dipantau selama peminjaman.
- Tema gelap/terang hanya preferensi tampilan (disimpan di peramban/ponsel), tidak menyimpan data sensitif.
- Belum dilakukan: audit keamanan/penetration test independen. Tinjau sebelum produksi.


## Aplikasi web teknisi (`/app`)
- Autentikasi **sesi + CSRF** (cookie `HttpOnly`, `SameSite`; `Secure` bila `SESSION_SECURE_COOKIE=true` di HTTPS), bukan token di peramban. Rute `/app/*` hanya untuk peran `technician`; admin tidak dapat membuka `/app`, teknisi tidak dapat membuka `/admin`. Ganti sandi mencabut sesi di perangkat lain.
- Setiap peminjaman, foto, dan lokasi hanya dapat diakses **pemiliknya**; akses ke milik orang lain dijawab **404** (tidak membocorkan keberadaan). Diuji di `PortalWebTest`.
- Header: CSP, `Permissions-Policy` hanya mengizinkan **kamera dan lokasi untuk halaman `/app`** (selain itu dimatikan), nosniff, frame-deny. Skrip pihak ketiga hanya dari CDN yang diizinkan CSP; pemindai QR (jsQR) disajikan dari server sendiri.
- **QR pengembalian**: berisi token acak rahasia yang disimpan di server dan hanya terlihat admin; server memeriksa token dengan perbandingan aman-waktu. Siapa pun yang memotret QR dapat memakainya, jadi tempel di pos yang diawasi dan buat ulang bila bocor. Posisi ponsel saat memindai dicatat (ditandai bila jauh dari kantor) sebagai bukti tambahan.
- **Pembatas laju** per rute dengan "ember" sendiri-sendiri (sebelumnya satu ember dipakai bersama sehingga pengiriman lokasi tiap 5 detik bisa menghabiskan jatah tombol pengembalian; ditemukan uji browser, diperbaiki, ada tes regresi `ThrottleBucketsTest`).
- Foto odometer dan jejak lokasi disajikan lewat endpoint terotorisasi (tidak ada URL publik) dan dihapus oleh retensi.
- Pelacakan lewat peramban dapat dihentikan pengguna kapan saja (mencabut izin lokasi); itu dicatat sebagai peringatan ke admin selama perjalanan belum tiba.
