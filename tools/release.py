#!/usr/bin/env python3
"""Sürüm hazırlama aracı.

Kullanım (depo kökünden):
  python3 tools/release.py                      # denetim + www/app/release.json
  python3 tools/release.py --ref <commit-sha>   # + release/latest.json (sunucuların okuduğu dosya)
  python3 tools/release.py --paket              # + dist/etd-<sürüm>.guncelleme (elle yükleme paketi, tüm dosyalar)
  python3 tools/release.py --paket --fark v1    # yalnızca v1 (commit/etiket ya da release.json yolu) sonrası değişen dosyalar;
                                                # sunucuların çoğunda yükleme sınırı 2 MB olduğundan elle yüklemede bunu kullanın
  python3 tools/release.py --zip                # + dist/etwinning-destek-agi-<sürüm>.zip (ilk kurulum paketi)

Sürüm numarası www/app/version.php dosyasından okunur. Sürüm notları release/notlar/<sürüm>.txt
dosyasındadır (her satır bir madde).
"""
import argparse, base64, datetime, gzip, hashlib, json, os, re, shutil, subprocess, sys, zipfile

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
WWW = os.path.join(ROOT, 'www')
OWNER, REPO = 'emressmn', 'etwinning-destek-agi'
EXCLUDE = {'app/config.php', 'app/release.json'}
MIN_PHP = '8.1'
# PHP 8.2 ve sonrası özellikler: sunucu 8.1 olduğu için kullanılmamalı
PHP82 = [r'\breadonly\s+class\b', r'\bjson_validate\s*\(', r'\bmb_str_pad\s*\(', r'\bstr_increment\s*\(', r'#\[\\?Override\]',
         r'#\[\\?SensitiveParameter\]', r'\bRandom\\Randomizer\b', r'\bconst\s+(string|int|bool|array|float)\s+[A-Z_]+\s*=',
         r'\bmb_trim\s*\(', r'\barray_find\s*\(', r'\bnew\s+\w+\([^)]*\)->', r'\bCURLOPT_XFERINFOFUNCTION\b',
         r'\bCURLINFO_EFFECTIVE_METHOD\b', r'\bini_parse_quantity\s*\(', r'\bmemory_reset_peak_usage\s*\(', r'\bcurl_upkeep\s*\(',
         r'\bopenssl_cipher_key_length\s*\(', r'\bmysqli_execute_query\s*\(', r'\bjson_validate\s*\(', r'\bstr_increment\s*\(']


def die(msg):
    print('HATA:', msg)
    sys.exit(1)


def version():
    txt = open(os.path.join(WWW, 'app/version.php'), encoding='utf-8').read()
    m = re.search(r"'version'\s*=>\s*'(\d+\.\d+\.\d+)'.*?'date'\s*=>\s*'([\d-]+)'", txt, re.S)
    if not m:
        die('www/app/version.php okunamadı')
    return m.group(1), m.group(2)


def files():
    out = {}
    for d, dirs, fs in os.walk(WWW):
        dirs[:] = sorted(x for x in dirs if not x.startswith('.'))
        for f in sorted(fs):
            if f.startswith('.') or f.endswith('.etdyeni'):
                continue
            p = os.path.relpath(os.path.join(d, f), WWW).replace(os.sep, '/')
            if p in EXCLUDE:
                continue
            out[p] = hashlib.sha256(open(os.path.join(d, f), 'rb').read()).hexdigest()
    return dict(sorted(out.items()))


def check(fs):
    php = shutil.which('php81') or shutil.which('php')  # sunucuyla aynı PHP 8.1 varsa onu kullan
    bad = []
    for p in fs:
        if not p.endswith('.php'):
            continue
        full = os.path.join(WWW, p)
        src = open(full, encoding='utf-8').read()
        for pat in PHP82:
            if re.search(pat, src):
                bad.append(f'{p}: PHP 8.2+ özelliği ({pat})')
        if php:
            r = subprocess.run([php, '-l', full], capture_output=True, text=True)
            if r.returncode != 0:
                bad.append(f'{p}: {r.stdout.strip() or r.stderr.strip()}')
        if p.startswith('app/') and p not in ('app/version.php', 'app/bootstrap.php') and "defined('ETD_APP') || exit;" not in src:
            bad.append(f'{p}: doğrudan erişim koruması yok')
    node = shutil.which('node')
    if node:
        for p in fs:
            if p.endswith('.js'):
                r = subprocess.run([node, '--check', os.path.join(WWW, p)], capture_output=True, text=True)
                if r.returncode != 0:
                    bad.append(f'{p}: {r.stderr.strip()[:300]}')
    for p in ('app/config.php',):
        if os.path.exists(os.path.join(WWW, p)):
            bad.append(f'{p} depoda olmamalı (gizli bilgi içerir)')
    if bad:
        die('\n  ' + '\n  '.join(bad))


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument('--ref', help='www/ klasörünün bulunduğu commit (latest.json için)')
    ap.add_argument('--paket', action='store_true')
    ap.add_argument('--fark', help='Yalnızca bu sürümden farklı dosyaları pakete koy: kurulu sürümün release.json dosyası ya da git commit/etiketi')
    ap.add_argument('--zip', action='store_true')
    ap.add_argument('--base', help='Dosya adresi (yalnızca yerel deneme)')
    a = ap.parse_args()

    ver, date = version()
    notes_f = os.path.join(ROOT, 'release/notlar', ver + '.txt')
    notes = [l.strip() for l in open(notes_f, encoding='utf-8')] if os.path.exists(notes_f) else []
    notes = [n for n in notes if n]
    if not notes:
        die(f'release/notlar/{ver}.txt yok ya da boş')

    fs = files()
    check(fs)
    manifest = {'app': 'etd', 'version': ver, 'date': date, 'files': fs}
    with open(os.path.join(WWW, 'app/release.json'), 'w', encoding='utf-8') as f:
        json.dump(manifest, f, indent=1, ensure_ascii=False)
        f.write('\n')
    print(f'Sürüm {ver} ({date}) · {len(fs)} dosya · denetimler geçti')

    if a.ref or a.base:
        latest_f = os.path.join(ROOT, 'release/latest.json')
        if os.path.exists(latest_f) and not a.base:
            prev = json.load(open(latest_f, encoding='utf-8')).get('version', '0.0.0')
            if tuple(map(int, prev.split('.'))) > tuple(map(int, ver.split('.'))):
                die(f'yayımdaki sürüm ({prev}) bundan yeni')
        if a.ref and not re.fullmatch(r'[0-9a-f]{40}', a.ref):
            die('--ref tam bir commit kimliği olmalı (40 karakter)')
        base = a.base or f'https://raw.githubusercontent.com/{OWNER}/{REPO}/{a.ref}/www/'
        latest = {'app': 'etd', 'version': ver, 'date': date, 'notes': notes, 'min_php': MIN_PHP, 'base': base, 'files': fs}
        with open(latest_f, 'w', encoding='utf-8') as f:
            json.dump(latest, f, indent=1, ensure_ascii=False)
            f.write('\n')
        print('release/latest.json yazıldı →', base)

    dist = os.path.join(ROOT, 'dist')
    if a.paket or a.zip:
        os.makedirs(dist, exist_ok=True)
    if a.paket:
        old = {}
        if a.fark:
            if os.path.isfile(a.fark):
                old = json.load(open(a.fark, encoding='utf-8')).get('files', {})
            else:
                r = subprocess.run(['git', '-C', ROOT, 'show', f'{a.fark}:www/app/release.json'], capture_output=True, text=True)
                if r.returncode != 0:
                    die(f'--fark okunamadı: {a.fark}')
                old = json.loads(r.stdout).get('files', {})
        content = {p: base64.b64encode(open(os.path.join(WWW, p), 'rb').read()).decode() for p, h in fs.items() if old.get(p) != h}
        if a.fark:
            print(f'Fark paketi: {len(content)} dosya ({a.fark} sürümünden farklı olanlar)')
        bundle = {'app': 'etd', 'version': ver, 'date': date, 'notes': notes, 'min_php': MIN_PHP, 'files': fs, 'content': content}
        out = os.path.join(dist, f'etd-{ver}.guncelleme')
        with open(out, 'wb') as f:
            f.write(gzip.compress(json.dumps(bundle, separators=(',', ':')).encode(), 9, mtime=0))
        print('Paket:', out, f'{os.path.getsize(out) // 1024} KB')
    if a.zip:
        name = f'etwinning-destek-agi-{ver}'
        out = os.path.join(dist, name + '.zip')
        with zipfile.ZipFile(out, 'w', zipfile.ZIP_DEFLATED) as z:
            for p in list(fs) + ['app/release.json']:
                z.write(os.path.join(WWW, p), f'{name}/www/{p}')
            for d in ('docs/KURULUM.md', 'docs/GELISTIRICI.md'):
                z.write(os.path.join(ROOT, d), f'{name}/{os.path.basename(d)}')
        print('Kurulum paketi:', out, f'{os.path.getsize(out) // 1024} KB')


if __name__ == '__main__':
    main()
