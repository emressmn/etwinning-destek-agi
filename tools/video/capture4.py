import asyncio
from capture import login, shot, B, OUT
from playwright.async_api import async_playwright
HIDE=".tabbar,.fab,.ptr{display:none!important}"
async def main():
    async with async_playwright() as p:
        b=await p.chromium.launch()
        e=await login(b,'elif@test.local')
        await e.goto(B+'/#/etwinning/ortaklar'); await e.wait_for_selector('input[data-inp=psearch]'); await e.wait_for_timeout(600)
        await e.click('.chip[data-act=pco][data-val="İtalya"]'); await e.wait_for_timeout(900)
        st=await e.add_style_tag(content=HIDE); await e.screenshot(path=OUT+'ortaklar_full.png', full_page=True)
        s=await login(b,'selin@test.local')
        await s.goto(B+'/#/etwinning/talepler'); await s.wait_for_timeout(800); await s.click('.chip[data-val=eslesti]'); await s.wait_for_timeout(500)
        await s.locator('a.item', has_text='Kalite etiketi başvurusunda').first.click(); await s.wait_for_selector('.thread'); await s.wait_for_timeout(500)
        await s.add_style_tag(content=HIDE); await s.screenshot(path=OUT+'talep_full.png', full_page=True)
        await b.close()
asyncio.run(main())
