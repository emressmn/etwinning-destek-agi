"""1.1.0 ekranları ve telefondaki sessiz güncelleme.
Önce: reset.sh + seed.py; site_url http://localhost:8081. Argüman: kaynak depo kökü."""
import asyncio, json, os, re, shutil, subprocess, sys
import requests
# site_url_http: denemeler kendi adresine http ile ulaşır
import subprocess as _sp
_sp.run(['mysql', '-uroot', 'etd_test', '-e', "UPDATE etd_settings SET v='\"http://localhost:8081\"' WHERE k='site_url'"])
from playwright.async_api import async_playwright

SRC = sys.argv[1]
B = 'http://localhost:8081'
errs = []
ok_count = 0


def ok(c, m):
    global ok_count
    if c: ok_count += 1
    else: errs.append('FAIL ' + m); print('FAIL', m)


def hook(pg, tag):
    pg.on('console', lambda m: errs.append(f'{tag} console {m.type}: {m.text}') if m.type == 'error' and 'ERR_INTERNET_DISCONNECTED' not in m.text else None)
    pg.on('pageerror', lambda e: errs.append(f'{tag} pageerror: {e}'))


async def shot(pg, name, full=False):
    await pg.wait_for_timeout(500)
    await pg.screenshot(path=f'v11_{name}.png', full_page=full)


def admin_session():
    s = requests.Session(); csrf = s.get(B + '/api.php?r=auth/me').json()['csrf']
    s.post(B + '/api.php?r=auth/login', data=json.dumps({'email': 'admin@test.local', 'password': 'Yonetici-2026!'}), headers={'Content-Type': 'application/json', 'X-CSRF': csrf})
    return s, csrf


NEXT = ['']
def publish_111():
    d = '/home/claude/build/rel-e2e'
    shutil.rmtree(d, ignore_errors=True)
    shutil.copytree(SRC, d, ignore=shutil.ignore_patterns('dist', '.git'))
    p = os.path.join(d, 'www/app/version.php'); s = open(p).read(); base = re.search(r"'version' => '([\d.]+)'", s).group(1); a, b_, c = map(int, base.split('.')); NEXT[0] = f'{a}.{b_}.{c + 1}'; open(p, 'w').write(re.sub(r"'version' => '[\d.]+'", f"'version' => '{NEXT[0]}'", s))
    open(os.path.join(d, f'release/notlar/{NEXT[0]}.txt'), 'w').write('Talep formuna “acil” işareti eklendi.\nPano kartları telefonda daha okunaklı.\nKüçük hata düzeltmeleri.\n')
    open(os.path.join(d, 'www/assets/css/app.css'), 'a').write('\n/* 1.1.1 */\n')
    r = subprocess.run([os.path.join(os.path.dirname(os.path.abspath(__file__)), 'fakegh_publish.sh'), d, 'r111e'], capture_output=True, text=True)
    ok(r.returncode == 0, 'publish ' + r.stdout + r.stderr)


async def main():
    async with async_playwright() as p:
        b = await p.chromium.launch()
        # ---------- Masaüstü yönetici ----------
        ctx = await b.new_context(viewport={'width': 1280, 'height': 860}, locale='tr-TR')
        pg = await ctx.new_page(); hook(pg, 'desk')
        await pg.goto(B + '/'); await pg.wait_for_selector('#l_email'); await shot(pg, 'd_login')
        await pg.fill('#l_email', 'admin@test.local'); await pg.fill('#l_pw', 'Yonetici-2026!'); await pg.click('form[data-sub=login] button[type=submit]')
        await pg.wait_for_selector('.flow')
        ok(await pg.locator('.topbar img.tb-logo').count() == 1, 'logo in top bar')
        ok('E-posta gönderimi kapalı' in await pg.inner_text('#view'), 'mail banner for super admin')
        await shot(pg, 'd_pano')
        # Site ayarları › e-posta
        await pg.click('#view [data-act=openTab][data-tab=site]'); await pg.wait_for_selector('[data-act=gmailPreset]')
        ok(await pg.input_value('[name=m-user]') == 'erasmusprojectankara@gmail.com' and await pg.input_value('[name=s-contact]') == 'erasmusprojectankara@gmail.com', 'gmail defaults shown')
        await pg.locator('details.help').first.scroll_into_view_if_needed(); await pg.wait_for_timeout(300)
        await pg.screenshot(path='v11_d_mail.png', clip={'x': 252, 'y': 56, 'width': 1028, 'height': 804})
        # Güncelleme sekmesi: önce güncel, sonra yeni sürüm hazır
        await pg.click('[data-act=admTab][data-tab=guncelleme]'); await pg.wait_for_selector('.upd-top')
        await pg.click('[data-act=updCheck]'); await pg.wait_for_selector('.upd-state.ok'); await shot(pg, 'd_upd_current')
        publish_111()
        await pg.click('[data-act=updCheck]'); await pg.wait_for_selector('.upd-state.new')
        ok(NEXT[0] in await pg.inner_text('.upd-state.new') and await pg.locator('.upd-notes li').count() == 3, 'new version + notes shown')
        await shot(pg, 'd_upd_new', True)

        # ---------- Telefon öğretmen: uygulama 1.1.0 açıkken sunucu güncellenir ----------
        dev = p.devices['iPhone 13']
        mctx = await b.new_context(**dev, locale='tr-TR')
        m = await mctx.new_page(); hook(m, 'mob')
        await m.goto(B + '/'); await m.wait_for_selector('#l_email'); await shot(m, 'm_login')
        await m.fill('#l_email', 'elif@test.local'); await m.fill('#l_pw', 'sifre1234'); await m.click('form[data-sub=login] button[type=submit]')
        await m.wait_for_selector('.flow')
        await m.wait_for_function('navigator.serviceWorker && navigator.serviceWorker.controller !== null', timeout=15000)
        await m.reload(); await m.wait_for_selector('.flow')
        ok(await m.evaluate('ETD.S.boot.version') != NEXT[0], 'phone on 1.1.0')
        await shot(m, 'm_pano')
        # Yönetici panelden "Şimdi güncelle"
        await pg.click('[data-act=updApply]'); await pg.wait_for_selector('.sheet'); await shot(pg, 'd_upd_confirm')
        await pg.click('.sheet .btn.pri')
        await pg.wait_for_selector('.toast', timeout=60000)
        ok(f'{NEXT[0]} sürümü kuruldu' in await pg.inner_text('.toast'), 'admin toast after update')
        await pg.wait_for_timeout(2500)
        ok(requests.get(B + '/api.php?r=health').json()['version'] == NEXT[0], 'server on 1.1.1')
        await pg.wait_for_selector('.upd-top'); await shot(pg, 'd_upd_done', True)
        # Telefon bir sonraki eşitlemede yeni sürümü fark eder
        await m.evaluate('ETD.sync && ETD.sync()')
        await m.wait_for_selector('.banner.info >> text=Yeni sürüm hazır', timeout=20000)
        await shot(m, 'm_update_ready')
        # Başka sayfaya geçince sessizce yenilenir
        async with m.expect_navigation(timeout=20000):
            await m.click('.tabbar a[href$="/talepler"]')
        await m.wait_for_selector('.toast', timeout=15000)
        ok(f'Uygulama güncellendi · sürüm {NEXT[0]}' in await m.inner_text('.toast'), 'phone toast after silent reload')
        ok(await m.evaluate('ETD.S.boot.version') == NEXT[0], 'phone now on 1.1.1')
        await shot(m, 'm_updated')
        # Menüde logo ve açıklama
        await m.click('.tabbar a[href$="/menu"]'); await m.wait_for_selector('.menu-foot')
        ok(await m.locator('.menu-foot img.menu-logo').count() == 1, 'menu logo')
        await m.locator('.menu-foot').scroll_into_view_if_needed(); await shot(m, 'm_menu_foot')

        # ---------- Karanlık tema ----------
        dctx = await b.new_context(**dev, locale='tr-TR', color_scheme='dark')
        dk = await dctx.new_page(); hook(dk, 'dark')
        await dk.goto(B + '/'); await dk.wait_for_selector('#l_email'); await shot(dk, 'm_dark_login')
        await dk.fill('#l_email', 'elif@test.local'); await dk.fill('#l_pw', 'sifre1234'); await dk.click('form[data-sub=login] button[type=submit]')
        await dk.wait_for_selector('.flow'); await shot(dk, 'm_dark_pano')
        await b.close()
    print('OK', ok_count)
    print('ERRORS:', json.dumps(errs, indent=1, ensure_ascii=False))

asyncio.run(main())
