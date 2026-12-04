#!/bin/sh
set -e

# Folder sampul ada di volume; pastikan bisa ditulis Apache.
mkdir -p /var/www/html/storage/covers
chown -R www-data:www-data /var/www/html/storage

# Buat/perbarui tabel database. Aman dijalankan berulang.
php /var/www/html/bin/setup.php

# Mode demo: isi data contoh sekali saat database masih kosong.
if [ "${PERPUSKU_DEMO_MODE:-false}" = "true" ] && [ -n "${PERPUSKU_DEMO_PASSWORD:-}" ]; then
    php /var/www/html/bin/seed-demo.php --password "$PERPUSKU_DEMO_PASSWORD" --if-empty
fi

exec "$@"
