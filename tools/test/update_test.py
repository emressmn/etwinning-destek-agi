"""Güncelleyici uçtan uca denemesi.

Gerekenler: php -S (PHP_CLI_SERVER_WORKERS=4) :8081'de kurulu uygulama, sahte GitHub :8090'da
(tools/test/README içindeki adımlar), app/config.php içinde update_source = http://localhost:8090/o/r/main/release/latest.json
Kullanım: python3 update_test.py <kaynak-depo-kökü> <kurulu-www>
"""
import json, os, re, shutil, subprocess, sys, time, gzip, base64, hashlib
import requests
# site_url_http: denemeler kendi adresine http ile ulaşır
import subprocess as _sp
_sp.run(['mysql', '-uroot', 'etd_test', '-e', "UPDATE etd_settings SET v='\"http://localhost:8081\"' WHERE k='site_url'"])

SRC, DEPLOY = sys.argv[1], sys.argv[2]
BASE = re.search(r"'version' => '([\d.]+)'", open(os.path.join(SRC, 'www/app/version.php')).read()).group(1)
def V(n):
    a, b, c = map(int, BASE.split('.'))
    return f'{a}.{b}.{c + n}'
B = 'http://localhost:8081'
FAKE = os.environ.get('ETD_TEST_ROOT', '/home/claude/build') + '/fakegh/o/r'
PUBLISH = os.path.join(os.path.dirname(os.path.abspath(__file__)), 'fakegh_publish.sh')
FAILS = []; PASSES = 0


def ok(c, m):
    global PASSES
    if c: PASSES += 1
    else: FAILS.append(m); print('FAIL:', m)


class C:
    def __init__(s):
        s.s = requests.Session(); s.csrf = s.s.get(B + '/api.php?r=auth/me').json()['csrf']

    def get(s, route, **q):
        return s.s.get(B + '/api.php', params=dict(r=route, **q)).json()

    def post(s, route, body=None):
        r = s.s.post(B + '/api.php?r=' + route, data=json.dumps(body or {}), headers={'Content-Type': 'application/json', 'X-CSRF': s.csrf}, timeout=300)
        try: j = r.json()
        except Exception: j = {'ok': False, 'raw': r.text[:400]}
        j['_status'] = r.status_code
        return j


def health():
    return requests.get(B + '/api.php?r=health').json()


def work_copy(name):
    """Kaynak deponun geçici kopyası: sahte sürümler burada hazırlanır."""
    d = f'/home/claude/build/rel-{name}'
    shutil.rmtree(d, ignore_errors=True)
    shutil.copytree(SRC, d, ignore=shutil.ignore_patterns('dist', '.git'))
    return d


def set_version(d, v, note):
    p = os.path.join(d, 'www/app/version.php')
    s = open(p).read()
    s = re.sub(r"'version' => '[\d.]+'", f"'version' => '{v}'", s)
    open(p, 'w').write(s)
    open(os.path.join(d, f'release/notlar/{v}.txt'), 'w').write(note + '\n')


def publish(d, ref):
    out = subprocess.run([PUBLISH, d, ref], capture_output=True, text=True)
    ok(out.returncode == 0, 'publish %s %s' % (ref, out.stdout + out.stderr))


admin = C()
r = admin.post('auth/login', {'email': 'admin@test.local', 'password': 'Yonetici-2026!'}); ok(r['ok'], 'admin login')
t = C()
r = t.post('auth/register', {'name': 'Gül Deneme', 'email': 'gul@test.local', 'school': 'Deneme İlkokulu', 'program': 'etwinning', 'password': 'sifre1234', 'consent': True})
uid = [m['id'] for m in admin.get('admin/members', p='etwinning')['members'] if m['email'] == 'gul@test.local'][0]
admin.post('admin/member', {'p': 'etwinning', 'user': uid, 'op': 'approve_user'})
r = t.post('auth/login', {'email': 'gul@test.local', 'password': 'sifre1234'}); ok(r['ok'], 'member login')

# --- Durum ve yetki
st = admin.get('update/status'); ok(st['ok'] and st['version'] == BASE and st['writable'] and st['curl'], 'status %s' % {k: st.get(k) for k in ('version', 'writable', 'curl', 'error')})
ok(t.get('update/status').get('error') in ('forbidden', 'super', 'auth', 'not_super') or not t.get('update/status')['ok'], 'non-super blocked from status')
r = t.post('update/apply'); ok(r['_status'] in (401, 403), 'non-super blocked from apply %s' % r['_status'])
ok(health()['version'] == BASE, 'health 1.1.0')
st = admin.post('update/check'); ok(st['ok'] and st['latest']['version'] == BASE and not st['newer'] and st['error'] == '', 'check: up to date %s' % st.get('error'))

# --- 1.1.1: CSS değişikliği, yeni modül, silinen dosya, veritabanı geçişi
d = work_copy('111')
set_version(d, V(1), 'Deneme sürümü: yeni test modülü.')
open(os.path.join(d, 'www/assets/js/modules/zz-deneme.js'), 'w').write("/* deneme */\n'use strict';\nwindow.ETD_DENEME = V(1);\n")
os.remove(os.path.join(d, 'www/app/presets/index.html'))
css = os.path.join(d, 'www/assets/css/app.css'); open(css, 'a').write('\n/* 1.1.1 */\n')
mig = os.path.join(d, 'www/app/migrations.php'); s = open(mig).read()
s = s.replace("\n];\n", "\n    '" + V(1) + "' => function (): void {\n        if (!column_exists('users', 'deneme_kolon')) {\n            db()->exec('ALTER TABLE ' . t('users') . ' ADD COLUMN deneme_kolon VARCHAR(10) NULL');\n        }\n        setting_set('deneme_gecis', (int) setting('deneme_gecis', 0) + 1);\n    },\n];\n")
open(mig, 'w').write(s)
publish(d, 'r111')
st = admin.post('update/check'); ok(st['newer'] and st['latest']['version'] == V(1) and st['latest']['notes'] == ['Deneme sürümü: yeni test modülü.'], 'check sees 1.1.1')
t0 = time.time()
r = admin.post('update/apply'); ok(r['ok'] and r['result']['result'] == 'updated' and r['result']['health'] == 'ok', 'apply 1.1.1 %s' % r)
print('  apply took %.1fs, changed %s' % (time.time() - t0, r.get('result', {}).get('changed')))
ok(health()['version'] == V(1), 'health 1.1.1')
ok(os.path.exists(os.path.join(DEPLOY, 'assets/js/modules/zz-deneme.js')), 'new file installed')
ok(not os.path.exists(os.path.join(DEPLOY, 'app/presets/index.html')), 'removed file deleted')
ok(open(os.path.join(DEPLOY, 'assets/css/app.css')).read().endswith('/* 1.1.1 */\n'), 'css updated')
ok(json.load(open(os.path.join(DEPLOY, 'app/release.json')))['version'] == V(1), 'manifest updated')
ok(os.path.exists(os.path.join(DEPLOY, 'app/config.php')) and 'update_source' in open(os.path.join(DEPLOY, 'app/config.php')).read(), 'config untouched')
ok(not os.path.exists(os.path.join(DEPLOY, 'kurulum.php')), 'installer not recreated')
col = subprocess.run(['mysql', '-uroot', '-N', 'etd_test', '-e', "SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='etd_test' AND TABLE_NAME='etd_users' AND COLUMN_NAME='deneme_kolon'"], capture_output=True, text=True).stdout.strip()
ok(col == '1', 'migration added column')
dbv = subprocess.run(['mysql', '-uroot', '-N', 'etd_test', '-e', "SELECT v FROM etd_settings WHERE k IN ('db_version','deneme_gecis') ORDER BY k"], capture_output=True, text=True).stdout.split()
ok(dbv == [f'"{V(1)}"', '1'], 'db_version + migration ran once %s' % dbv)
sw = requests.get(B + '/sw.php').text; ok('zz-deneme.js' in sw, 'service worker precaches new module')
idx = requests.get(B + '/').text; ok('zz-deneme.js' in idx and f'"version":"{V(1)}"' in idx, 'shell loads new module + version')
sy = t.get('sync', p='etwinning', since=0); ok(sy['ok'] and sy['v'] == V(1), 'sync reports version')
st = admin.get('update/status'); ok(st['history'][0]['kind'] == 'ok' and f'{BASE} → {V(1)}' in st['history'][0]['msg'] and st['backups'][0]['from'] == BASE, 'history + backup listed')
ok(requests.get(B + '/app/.data/yedek/').status_code in (403, 404) or 'dosyalar' not in requests.get(B + '/app/.data/yedek/').text, 'backup dir not listable')
r = admin.post('update/apply'); ok(r['ok'] and r['result']['result'] == 'same', 'apply again is a no-op')

# --- Geri dönüş
r = admin.post('update/rollback'); ok(r['ok'] and r['result']['version'] == BASE, 'rollback %s' % r)
ok(health()['version'] == BASE, 'health back to 1.1.0')
ok(not os.path.exists(os.path.join(DEPLOY, 'assets/js/modules/zz-deneme.js')), 'rollback removes added file')
ok(os.path.exists(os.path.join(DEPLOY, 'app/presets/index.html')), 'rollback restores deleted file')
ok(not open(os.path.join(DEPLOY, 'assets/css/app.css')).read().endswith('/* 1.1.1 */\n'), 'rollback restores css')
st = admin.get('update/status'); ok(st['skip'] == V(1) and st['newer'], 'skip set after rollback')
# Otomatik denetim atlanan sürümü kurmamalı
subprocess.run(['mysql', '-uroot', 'etd_test', '-e', "UPDATE etd_settings SET v=JSON_SET(v,'$.checked_at',0) WHERE k='update_state'"])
t.get('auth/me'); time.sleep(2)
ok(health()['version'] == BASE, 'auto-update respects skip')
ok(admin.get('auth/me')['ok'], 'app works on 1.1.0 with 1.1.1 schema')

# --- Otomatik güncelleme: engel kalkınca sıradaki istekte kurulur
admin.post('update/settings', {'auto': False}); st = admin.post('update/settings', {'auto': True}); ok(st['auto'] and st['skip'] == '', 'auto re-enabled clears skip')
subprocess.run(['mysql', '-uroot', 'etd_test', '-e', "UPDATE etd_settings SET v=JSON_SET(v,'$.checked_at',0) WHERE k='update_state'"])
t.get('auth/me')
for _ in range(30):
    if health()['version'] == V(1): break
    time.sleep(1)
ok(health()['version'] == V(1), 'auto-update installed 1.1.1 after a normal request')
st = admin.get('update/status'); ok(st['history'][0]['how'] == 'auto', 'logged as auto')
dbv = subprocess.run(['mysql', '-uroot', '-N', 'etd_test', '-e', "SELECT v FROM etd_settings WHERE k='deneme_gecis'"], capture_output=True, text=True).stdout.strip()
ok(dbv == '2', 'migration re-ran idempotently after rollback+update (%s)' % dbv)

# --- Bozuk sürüm (sözdizimi hatası): hiçbir dosya yazılmadan reddedilir
def broken(tag, ver, patch_line):
    d2 = work_copy(tag)
    shutil.copytree(os.path.join(d, 'www'), os.path.join(d2, 'www'), dirs_exist_ok=True)
    for f in os.listdir(os.path.join(d, 'release/notlar')): shutil.copy(os.path.join(d, 'release/notlar', f), os.path.join(d2, 'release/notlar'))
    set_version(d2, ver, 'Bozuk deneme sürümü.')
    mp = os.path.join(d2, 'www/app/api/member.php'); src = open(mp).read()
    open(mp, 'w').write(src + patch_line if 'function' in patch_line else src.replace("defined('ETD_APP') || exit;", "defined('ETD_APP') || exit;" + patch_line, 1))
    return d2
d2 = broken('112', V(2), '\nfunction bozuk( {\n')
out = subprocess.run(['python3', os.path.join(d2, 'tools/release.py'), '--base', 'x'], capture_output=True, text=True)
ok(out.returncode != 0 and 'member.php' in out.stdout, 'release tool rejects syntax error')
shutil.rmtree(f'{FAKE}/r112', ignore_errors=True); shutil.copytree(os.path.join(d2, 'www'), f'{FAKE}/r112/www')
files = {}
for root, dirs, fs in os.walk(os.path.join(d2, 'www')):
    for f in fs:
        rel = os.path.relpath(os.path.join(root, f), os.path.join(d2, 'www'))
        if rel in ('app/config.php', 'app/release.json'): continue
        files[rel] = hashlib.sha256(open(os.path.join(root, f), 'rb').read()).hexdigest()
json.dump({'app': 'etd', 'version': V(2), 'date': '2026-12-15', 'notes': ['Bozuk'], 'min_php': '8.1', 'base': 'http://localhost:8090/o/r/r112/www/', 'files': files}, open(f'{FAKE}/main/release/latest.json', 'w'))
r = admin.post('update/apply'); ok(not r['ok'] and r['error'] == 'syntax' and 'member.php' in r['message'], 'syntax error refused before writing %s' % r.get('message'))
ok(health()['version'] == V(1) and 'function bozuk(' not in open(os.path.join(DEPLOY, 'app/api/member.php')).read(), 'nothing written')

# --- Bozuk sürüm (çalışma hatası): sağlık denetimi geçmez, kendiliğinden geri dönülür
d2 = broken('114', V(4), '\netd_olmayan_islev();\n')
publish(d2, 'r114')
r = admin.post('update/apply'); ok(not r['ok'] and r['error'] == 'health' and V(1) in r['message'], 'runtime-broken release rolled back %s' % r.get('message'))
ok(health()['version'] == V(1), 'still healthy on 1.1.1')
ok('etd_olmayan_islev' not in open(os.path.join(DEPLOY, 'app/api/member.php')).read(), 'broken file reverted')
st = admin.get('update/status'); ok(st['skip'] == V(4) and st['history'][0]['kind'] == 'fail', 'broken version skipped + logged')
ok(len(st['backups']) >= 1 and st['backups'][0]['from'] == BASE, 'failed backup cleaned, previous kept')
ok(t.get('auth/me')['ok'], 'members unaffected by failed update')

# --- Değiştirilmiş dosya: doğrulama tutmaz, hiçbir şey değişmez
d3 = work_copy('113')
shutil.copytree(os.path.join(d, 'www'), os.path.join(d3, 'www'), dirs_exist_ok=True)
for f in os.listdir(os.path.join(d, 'release/notlar')): shutil.copy(os.path.join(d, 'release/notlar', f), os.path.join(d3, 'release/notlar'))
set_version(d3, V(3), 'Doğrulama denemesi.')
publish(d3, 'r113')
open(f'{FAKE}/r113/www/app/version.php', 'a').write('\n// araya girilmiş satır\n')
before = open(os.path.join(DEPLOY, 'app/version.php')).read()
r = admin.post('update/apply'); ok(not r['ok'] and 'doğrulanamadı' in r['message'], 'tampered file rejected %s' % r.get('message'))
ok(open(os.path.join(DEPLOY, 'app/version.php')).read() == before and health()['version'] == V(1), 'nothing changed after failed verify')

# --- Elle paket yükleme
out = subprocess.run(['python3', os.path.join(d3, 'tools/release.py'), '--paket', '--fark', os.path.join(DEPLOY, 'app/release.json')], capture_output=True, text=True); ok(out.returncode == 0, 'bundle built ' + out.stdout + out.stderr)
pkg = os.path.join(d3, f'dist/etd-{V(3)}.guncelleme')
def upload(pw, data=None):
    return admin.s.post(B + '/api.php?r=update/upload', files={'paket': (f'etd-{V(3)}.guncelleme', data or open(pkg, 'rb').read())}, data={'password': pw}, headers={'X-CSRF': admin.csrf}, timeout=300)
r = upload('yanlis-sifre'); ok(r.status_code == 403, 'upload needs password')
raw = gzip.decompress(open(pkg, 'rb').read()); j = json.loads(raw); j['content']['assets/js/core.js'] = base64.b64encode(b'kotu').decode()
r = upload('Yonetici-2026!', gzip.compress(json.dumps(j).encode())); ok(r.status_code == 400 and 'bozuk' in r.json()['message'], 'tampered bundle rejected')
r = upload('Yonetici-2026!'); ok(r.status_code == 200 and r.json()['result']['version'] == V(3), 'bundle installed %s' % r.text[:200])
ok(health()['version'] == V(3), 'health 1.1.3 after upload')
ok(t.get('auth/me')['ok'], 'members unaffected')
print(f'PASSED {PASSES} FAILED {len(FAILS)}')
