import asyncio
from playwright.async_api import async_playwright
B='http://localhost:8081'
errs=[]
async def main():
    async with async_playwright() as p:
        b=await p.chromium.launch()
        dev=p.devices['Pixel 7']
        ctx=await b.new_context(**dev, locale='tr-TR'); m=await ctx.new_page()
        m.on('pageerror', lambda e: errs.append(str(e)))
        m.on('console', lambda c: errs.append(c.text) if c.type=='error' else None)
        await m.goto(B+'/#/kayit'); await m.wait_for_selector('#r_name')
        await m.fill('#r_name','Deniz Ak'); await m.fill('#r_email','deniz@test.local'); await m.fill('#r_school','Yunus Emre İlkokulu'); await m.fill('#r_pw','kisa')
        await m.click('form[data-sub=register] button[type=submit]'); await m.wait_for_timeout(300)
        print('short pw err:', await m.locator('.ferr').inner_text())
        await m.fill('#r_pw','sifre1234'); await m.click('form[data-sub=register] button[type=submit]'); await m.wait_for_timeout(300)
        print('consent err:', await m.locator('.ferr').inner_text())
        await m.check('#r_consent'); await m.screenshot(path='ui4_register.png')
        await m.click('form[data-sub=register] button[type=submit]'); await m.wait_for_selector('.status-card'); await m.screenshot(path='ui4_pending.png')
        print('status:', await m.locator('.status-card h2').inner_text())
        await m.goto(B+'/#/giris'); await m.wait_for_selector('#l_email'); await m.fill('#l_email','deniz@test.local'); await m.fill('#l_pw','sifre1234'); await m.click('form[data-sub=login] button[type=submit]'); await m.wait_for_timeout(500)
        print('pending login:', await m.locator('.ferr').inner_text())
        await m.goto(B+'/#/sifre-unuttum'); await m.wait_for_selector('#fg_email'); await m.fill('#fg_email','deniz@test.local'); await m.click('form[data-sub=forgot] button[type=submit]'); await m.wait_for_selector('.status-card')
        print('forgot:', await m.locator('.status-card h2').inner_text())
        await m.goto(B+'/#/gizlilik'); await m.wait_for_timeout(400); print('privacy has text', 'AYDINLATMA' in (await m.inner_text('body')))
        # login teacher, shortcut route, logout
        await m.goto(B+'/#/giris'); await m.fill('#l_email','selin@test.local'); await m.fill('#l_pw','sifre1234'); await m.click('form[data-sub=login] button[type=submit]'); await m.wait_for_selector('.flow')
        await m.goto(B+'/#/yeni-talep'); await m.wait_for_selector('.sheet #mf'); print('shortcut opens form OK')
        await m.click('.sheet [data-close]'); await m.wait_for_timeout(300)
        await m.goto(B+'/#/etwinning/menu'); await m.wait_for_selector('.menu-list'); await m.click('.view [data-act=logout]'); await m.wait_for_selector('.sheet [data-yes]'); await m.click('.sheet [data-yes]')
        await m.wait_for_selector('#l_email'); print('logged out OK, url', m.url)
        cache = await m.evaluate("localStorage.getItem('etd_me')"); print('local cache cleared', cache is None)
        await b.close()
    print('ERR', errs)
asyncio.run(main())
