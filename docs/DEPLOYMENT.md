# Deployment Produksi

1. `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://...`, `TRUSTED_PROXIES` sesuai proxy, kredensial hanya di server.
2. `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force`, `php artisan config:cache route:cache view:cache`.
3. Nginx: root ke `admin-panel/public`, `try_files $uri /index.php?$query_string;`, PHP-FPM 8.3, **HTTPS wajib** (tanpa HTTPS kamera, GPS, dan Web Push di HP tidak berfungsi; HSTS dikirim aplikasi saat HTTPS), `client_max_body_size 20m` (foto). Isi juga `SESSION_SECURE_COOKIE=true`. Jangan menyimpan `public/sw.js`/`portal-sw.js` di cache proxy terlalu lama.
4. Izin: `storage/` dan `bootstrap/cache/` dapat ditulis `www-data`; foto privat di `storage/app/private` (tidak diekspos).
5. Cron: `* * * * * cd /var/www/asdrive/admin-panel && php artisan schedule:run >> /dev/null 2>&1`
6. Supervisor:
```
[program:asdrive-queue]
command=php /var/www/asdrive/admin-panel/artisan queue:work --tries=3 --sleep=3 --max-time=3600
user=www-data
autostart=true
autorestart=true
stopwaitsecs=3600
```
7. Setelah rilis: `php artisan queue:restart`.
8. MySQL: pengguna khusus dengan hak hanya pada basis data ini; aktifkan backup (BACKUP_RESTORE.md); `innodb_lock_wait_timeout` default sudah memadai untuk kunci pemesanan.
9. Tidak ada APK atau build aplikasi: teknisi membuka `https://domain-anda/` di HP dan menambahkannya ke Layar Utama. Setelah `migrate`, cetak **QR Pengembalian** dari panel admin untuk pos satpam.
10. Cron yang sama menjalankan `asdrive:bersihkan-riwayat` (02:45) untuk retensi 7 hari; pantau log bila ada kegagalan hapus berkas.
11. Pelacakan lewat web hanya aktif saat halaman terbuka: sampaikan ke teknisi (lihat `PELACAKAN_PERJALANAN.md`).
