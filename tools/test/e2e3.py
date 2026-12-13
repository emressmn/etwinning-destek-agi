import asyncio
from playwright.async_api import async_playwright
B='http://localhost:8081'
errs=[]
async def main():
    async with async_playwright() as p:
        b=await p.chromium.launch()
        pg=await (await b.new_context(viewport={'width':1280,'height':860}, locale='tr-TR')).new_page()
        pg.on('pageerror', lambda e: errs.append(str(e)))
        await pg.goto(B+'/'); await pg.fill('#l_email','admin@test.local'); await pg.fill('#l_pw','Yonetici-2026!'); await pg.click('form[data-sub=login] button[type=submit]')
        await pg.wait_for_selector('.flow')
        await pg.goto(B+'/#/erasmus/yonetim'); await pg.wait_for_selector('.tabs'); await pg.wait_for_timeout(1200)
        print('erasmus title', await pg.locator('.topbar .only-desk').first.inner_text())
        print('nav has kalite', await pg.locator('.rail a[href$="/kalite"]').count())
        await pg.click('[data-act=admTab][data-tab=programlar]'); await pg.wait_for_selector('[data-act=progToggle]'); await pg.wait_for_timeout(300)
        await pg.click('[data-act=progToggle][data-id=erasmus]'); await pg.wait_for_timeout(1200)
        await pg.goto(B+'/#/erasmus/pano'); await pg.wait_for_selector('.flow'); await pg.wait_for_timeout(600)
        await pg.screenshot(path='ui3_erasmus.png')
        await pg.click('[data-act=switchProgram]'); await pg.wait_for_selector('.sheet'); await pg.wait_for_timeout(300); await pg.screenshot(path='ui3_switch.png')
        await pg.click('.sheet a[href="#/etwinning/pano"]'); await pg.wait_for_timeout(1200)
        print('back to', pg.url, await pg.evaluate("getComputedStyle(document.documentElement).getPropertyValue('--brand-base')"))
        await b.close()
    print('ERR', errs)
asyncio.run(main())
