import asyncio, json
from playwright.async_api import async_playwright
B='http://localhost:8081'
errs=[]
def hook(pg, tag):
    pg.on('console', lambda m: errs.append(f'{tag} console {m.type}: {m.text}') if m.type in ('error','warning') else None)
    pg.on('pageerror', lambda e: errs.append(f'{tag} pageerror: {e}'))
async def shot(pg, name, full=False):
    await pg.wait_for_timeout(450); await pg.screenshot(path=f'ui_{name}.png', full_page=full)
async def main():
    async with async_playwright() as p:
        b=await p.chromium.launch()
        # ---------- Masaüstü: site yöneticisi ----------
        ctx=await b.new_context(viewport={'width':1280,'height':860}, locale='tr-TR')
        pg=await ctx.new_page(); hook(pg,'desk')
        await pg.goto(B+'/'); await pg.wait_for_selector('#l_email'); await shot(pg,'d_login')
        await pg.fill('#l_email','admin@test.local'); await pg.fill('#l_pw','Yonetici-2026!'); await pg.click('form[data-sub=login] button[type=submit]')
        await pg.wait_for_selector('.flow'); await shot(pg,'d_pano', True)
        await pg.click('.rail a[href$="/talepler"]'); await pg.wait_for_selector('.item'); await shot(pg,'d_talepler')
        await pg.click('.chip[data-val=eslesti]'); await pg.click('a.item'); await pg.wait_for_selector('.thread'); await shot(pg,'d_talep', True)
        await pg.click('.rail a[href$="/ortaklar"]'); await pg.wait_for_selector('table'); await shot(pg,'d_ortaklar')
        await pg.fill('input[data-inp=psearch]','roma'); await pg.wait_for_timeout(800); n=await pg.locator('tbody tr').count(); print('search rows', n)
        await pg.click('.rail a[href$="/kalite"]'); await pg.wait_for_selector('.score')
        for c,v in [('1a',4),('1b',2),('2a',4),('3a',5),('4a',3)]: await pg.click(f'[data-act=kq][data-c="{c}"][data-v="{v}"]')
        await shot(pg,'d_kalite')
        await pg.click('.rail a[href$="/yonetim"]'); await pg.wait_for_selector('.stats'); await shot(pg,'d_yonetim', True)
        await pg.click('[data-act=admTab][data-tab=bolumler]'); await pg.wait_for_selector('.switch'); await shot(pg,'d_bolumler')
        await pg.click('[data-act=admTab][data-tab=programlar]'); await pg.wait_for_selector('[data-act=progToggle]'); await shot(pg,'d_programlar')
        await pg.click('.rail a[href$="/araclar"]'); await pg.wait_for_selector('.grid-cards'); await shot(pg,'d_araclar')
        # ---------- Telefon: öğretmen ----------
        dev=p.devices['iPhone 13']
        mctx=await b.new_context(**dev, locale='tr-TR')
        m=await mctx.new_page(); hook(m,'mob')
        await m.goto(B+'/'); await m.wait_for_selector('#l_email'); await shot(m,'m_login')
        await m.fill('#l_email','elif@test.local'); await m.fill('#l_pw','sifre1234'); await m.click('form[data-sub=login] button[type=submit]')
        await m.wait_for_selector('.flow'); await shot(m,'m_pano'); await shot(m,'m_pano_full', True)
        await m.click('#fab'); await m.wait_for_selector('.sheet #mf'); await shot(m,'m_sheet')
        await m.fill('#f_title','Kodlama projesi için Polonya’dan ortak'); await m.fill('#f_body','3. sınıf öğrencilerimle Scratch projesi yapmak istiyorum.')
        await m.click('#mf button[type=submit]'); await m.wait_for_selector('.detail h1'); await shot(m,'m_talep')
        await m.fill('.compose textarea','Ek bilgi: Nisan’da başlamak istiyoruz.'); await m.click('.compose button[type=submit]'); await m.wait_for_timeout(800)
        print('reply count', await m.locator('.thread .msg').count())
        await m.click('.tabbar a[href$="/menu"]'); await m.wait_for_selector('.menu-list'); await shot(m,'m_menu')
        await m.click('.tabbar a[href$="/bildirimler"]'); await m.wait_for_timeout(900); await shot(m,'m_bildirim')
        await m.click('.tabbar a[href$="/ortaklar"]'); await m.wait_for_selector('table'); await shot(m,'m_ortaklar')
        await m.goto(B+'/#/etwinning/profil'); await m.wait_for_selector('form[data-sub=saveProfile]'); await shot(m,'m_profil')
        # Çevrimdışı açılış
        await m.goto(B+'/#/etwinning/pano'); await m.wait_for_selector('.flow'); await m.wait_for_timeout(1500)
        sw=await m.evaluate('navigator.serviceWorker.controller ? "controlled" : "none"'); print('sw', sw)
        await mctx.set_offline(True); await m.reload(); await m.wait_for_timeout(2000)
        print('offline flow', await m.locator('.flow').count(), 'offline bar visible', await m.locator('#offline').is_visible())
        await shot(m,'m_offline')
        await mctx.set_offline(False)
        # Koyu tema
        dctx=await b.new_context(**dev, locale='tr-TR', color_scheme='dark'); d=await dctx.new_page(); hook(d,'dark')
        await d.goto(B+'/'); await d.wait_for_selector('#l_email'); await d.fill('#l_email','mehmet@test.local'); await d.fill('#l_pw','sifre1234'); await d.click('form[data-sub=login] button[type=submit]')
        await d.wait_for_selector('.flow'); await shot(d,'k_pano')
        await d.goto(B+'/#/etwinning/talepler'); await d.wait_for_selector('.item'); await d.click('a.item'); await d.wait_for_selector('.detail'); await shot(d,'k_talep')
        await b.close()
    print('ERRORS:', json.dumps(errs, ensure_ascii=False, indent=1))
asyncio.run(main())
