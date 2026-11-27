#!/bin/bash
# HAPUS semua data di DB dev lokal lalu isi fixture UJI (admin uji, teknisi uji, 3 kendaraan uji).
# Hanya untuk lokal/pengujian. Produk sendiri TIDAK membawa data apa pun.
set -e
cd "$(dirname "$0")/../../admin-panel"
: "${UI_ADMIN_PASSWORD:?Isi UI_ADMIN_PASSWORD (sandi uji lokal bebas, jangan dipakai di produksi)}"
php artisan migrate:fresh --force >/dev/null
php artisan tinker --execute="require base_path('../tests/ui/fixtures.php');"
