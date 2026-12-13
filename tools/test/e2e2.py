import asyncio, json
from playwright.async_api import async_playwright
B='http://localhost:8081'
errs=[]
async def main():
    async with async_playwright() as p:
        b=await p.chromium.launch()
        dev=p.devices['iPhone 13']
        m=await (await b.new_context(**dev, locale='tr-TR')).new_page()
        m.on('pageerror', lambda e: errs.append(str(e)))
        await m.goto(B+'/'); await m.wait_for_selector('#l_email')
        await m.fill('#l_email','admin@test.local'); await m.fill('#l_pw','Yonetici-2026!'); await m.click('form[data-sub=login] button[type=submit]')
        await m.wait_for_selector('.flow'); await m.wait_for_timeout(800); await m.screenshot(path='ui2_m_pano.png')
        await m.goto(B+'/#/etwinning/menu'); await m.wait_for_selector('.menu-list'); await m.click('.view [data-act=installApp]'); await m.wait_for_selector('.ios-steps'); await m.wait_for_timeout(300); await m.screenshot(path='ui2_m_ios.png')
        await m.click('.sheet [data-act=closeSheet]')
        await m.goto(B+'/#/etwinning/kalite'); await m.wait_for_selector('.score'); await m.click('[data-act=kq][data-c="1b"][data-v="2"]'); await m.wait_for_timeout(300); await m.screenshot(path='ui2_m_kalite.png')
        await m.goto(B+'/#/etwinning/yonetim'); await m.wait_for_selector('.stats'); await m.wait_for_timeout(500); await m.screenshot(path='ui2_m_yonetim.png')
        await m.click('[data-act=memberMenu]'); await m.wait_for_selector('.sheet .menu-list'); await m.wait_for_timeout(300); await m.screenshot(path='ui2_m_membermenu.png')
        await m.click('.scrim', position={'x':10,'y':10})
        await m.goto(B+'/#/etwinning/bildirimler'); await m.wait_for_timeout(1200); await m.screenshot(path='ui2_m_bildirim.png')
        await m.goto(B+'/#/etwinning/profil'); await m.wait_for_selector('form[data-sub=saveProfile]'); await m.screenshot(path='ui2_m_profil.png', full_page=True)
        await m.goto(B+'/#/etwinning/rehber'); await m.wait_for_selector('.steps'); await m.screenshot(path='ui2_m_rehber.png')
        await m.goto(B+'/#/etwinning/duyurular'); await m.wait_for_selector('article'); await m.screenshot(path='ui2_m_duyuru.png')
        await b.close()
    print('ERR', errs)
asyncio.run(main())
