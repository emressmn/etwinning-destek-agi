#!/bin/bash
# Yerel sahte GitHub: kaynak ağacını (www) /o/r/<ref>/www altına kopyalar, latest.json'u main'e yazar
set -e
SRC=$1; REF=$2
ROOT=${ETD_TEST_ROOT:-/home/claude/build}/fakegh/o/r
rm -rf $ROOT/$REF && mkdir -p $ROOT/$REF && rsync -a --exclude app/config.php --exclude app/.data $SRC/www/ $ROOT/$REF/www/
# Gerçek release/latest.json bozulmasın diye yedeklenip geri konur
[ -f $SRC/release/latest.json ] && cp $SRC/release/latest.json /tmp/etd-latest.keep || rm -f /tmp/etd-latest.keep
cd $SRC && python3 tools/release.py --base "http://localhost:8090/o/r/$REF/www/" >/dev/null
cp $SRC/release/latest.json $ROOT/main/release/latest.json
if [ -f /tmp/etd-latest.keep ]; then mv /tmp/etd-latest.keep $SRC/release/latest.json; else rm -f $SRC/release/latest.json; fi
cp $SRC/www/app/release.json $ROOT/$REF/www/app/release.json
python3 -c "import json;print('yayımlandı', json.load(open('$ROOT/main/release/latest.json'))['version'], '$REF')"
