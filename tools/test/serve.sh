#!/bin/bash
# Yerel deneme sunucularını başlatır (arka planda): MariaDB, PHP (4 işçi), sahte GitHub (8090)
T=${ETD_TEST_ROOT:-/home/claude/build}
mkdir -p $T/deploy $T/fakegh/o/r/main/release
(pgrep -x mariadbd || pgrep -x mysqld) >/dev/null || (mysqld_safe --user=mysql > $T/mysqld.log 2>&1 &)
PHP=${PHP:-$(command -v php81 || command -v php)}  # sunucuyla aynı sürüm (php81) varsa onunla
curl -s -o /dev/null --max-time 2 http://localhost:8081/ || (PHP_CLI_SERVER_WORKERS=4 nohup $PHP -S localhost:8081 -t $T/deploy "$(dirname "$0")/router.php" > $T/server.log 2>&1 &)
pgrep -f "http.server 8090" >/dev/null || (nohup python3 -m http.server 8090 --bind 127.0.0.1 --directory $T/fakegh > $T/fakegh.log 2>&1 &)
sleep 4; echo "Sunucular hazır: http://localhost:8081 · sahte GitHub http://127.0.0.1:8090"
