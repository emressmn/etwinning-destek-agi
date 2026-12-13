#!/bin/bash
# Yerel deneme ortamını sıfırlar: veritabanı, kurulu kopya, kurulum, sahte GitHub'da 1.1.0 (ya da kaynaktaki sürüm)
# Gerekenler: MariaDB çalışıyor; php -S :8081 (-t /home/claude/build/deploy, router.php, PHP_CLI_SERVER_WORKERS=4); python -m http.server 8090 (/home/claude/build/fakegh)
set -e
SRC=$(cd "$(dirname "$0")/../.." && pwd)
T=${ETD_TEST_ROOT:-/home/claude/build}; DEPLOY=$T/deploy
mysql -uroot -e "DROP DATABASE IF EXISTS etd_test; CREATE DATABASE etd_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE USER IF NOT EXISTS 'etd'@'localhost' IDENTIFIED BY 'etdtest'; GRANT ALL ON etd_test.* TO 'etd'@'localhost'; FLUSH PRIVILEGES;"
rm -rf $DEPLOY/* $DEPLOY/app/.data 2>/dev/null || true
mkdir -p $DEPLOY && rsync -a --delete --exclude app/config.php --exclude app/.data $SRC/www/ $DEPLOY/
python3 $SRC/tools/release.py >/dev/null && cp $SRC/www/app/release.json $DEPLOY/app/release.json
python3 $SRC/tools/test/install.py
sed -i "s#return array (#return array (\n  'update_source' => 'http://localhost:8090/o/r/main/release/latest.json',#" $DEPLOY/app/config.php
$(dirname "$0")/fakegh_publish.sh $SRC r110
echo "Ortam hazır"
