#!/usr/bin/env bash
# Membuktikan bahwa asdrive_schema.sql identik dengan hasil `php artisan migrate`.
# Pemakaian: DB_USER=root DB_PASS=... ./verify-schema.sh   (butuh mysql, mysqldump, php, composer install)
set -euo pipefail
HOST="${DB_HOST:-127.0.0.1}"; PORT="${DB_PORT:-3306}"; USER="${DB_USER:-root}"; PASS="${DB_PASS:-}"
A="asdrive_verify_migrate"; B="asdrive_verify_dump"
M=(mysql -h"$HOST" -P"$PORT" -u"$USER" ${PASS:+-p"$PASS"})
D=(mysqldump -h"$HOST" -P"$PORT" -u"$USER" ${PASS:+-p"$PASS"} --no-data --skip-comments --no-tablespaces)
for db in "$A" "$B"; do "${M[@]}" -e "DROP DATABASE IF EXISTS $db; CREATE DATABASE $db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"; done
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
( cd "$ROOT/admin-panel" && DB_CONNECTION=mysql DB_HOST="$HOST" DB_PORT="$PORT" DB_DATABASE="$A" DB_USERNAME="$USER" DB_PASSWORD="$PASS" php artisan migrate --force >/dev/null )
"${M[@]}" "$B" < "$ROOT/database/asdrive_schema.sql"
norm() { "${D[@]}" "$1" | sed -E 's/ AUTO_INCREMENT=[0-9]+//; s/CHARACTER SET utf8mb4 //'; }
if diff <(norm "$A") <(norm "$B") >/dev/null; then echo "OK: dump identik dengan hasil migrasi"; else echo "BEDA: lihat diff"; diff <(norm "$A") <(norm "$B") | head -40; exit 1; fi
"${M[@]}" -e "DROP DATABASE $A; DROP DATABASE $B"
