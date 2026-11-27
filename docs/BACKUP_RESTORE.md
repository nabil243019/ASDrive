# Backup & Pemulihan

Backup harian (cron), simpan di luar server aplikasi dan enkripsi:
```bash
mysqldump --single-transaction --routines --no-tablespaces -u asdrive_user -p asdrive | gzip > asdrive-$(date +%F).sql.gz
tar czf foto-$(date +%F).tgz -C admin-panel/storage/app private
```
Foto odometer/kondisi adalah bukti: backup basis data **dan** folder `storage/app/private` harus berpasangan.

Pulihkan:
```bash
gunzip -c asdrive-TANGGAL.sql.gz | mysql -u asdrive_user -p asdrive
tar xzf foto-TANGGAL.tgz -C admin-panel/storage/app
php artisan migrate --force     # bila ada migrasi lebih baru
```
Uji pemulihan ke basis data terpisah secara berkala. Retensi data otomatis: `RETENTION_*` + `asdrive:purge`.
