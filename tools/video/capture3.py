import asyncio
from capture import login, shot, B
from playwright.async_api import async_playwright
async def main():
    async with async_playwright() as p:
        b=await p.chromium.launch()
        e=await login(b,'elif@test.local')
        await e.goto(B+'/#/etwinning/kalite'); await e.wait_for_selector('.score')
        await e.fill('input >> nth=0','Masal Köprüsü'); await e.wait_for_timeout(300)
        for c,v in [('1a',4),('1b',4),('2a',3),('2b',4),('3a',5),('3b',4),('4a',3),('4b',4),('5a',4),('5b',3)]:
            loc=e.locator(f'[data-act=kq][data-c="{c}"][data-v="{v}"]')
            if await loc.count(): await loc.first.click(); await e.wait_for_timeout(450)
        await e.evaluate('window.scrollTo(0,0)'); await shot(e,'kalite'); await shot(e,'kalite_full',True)
        await e.goto(B+'/#/etwinning/ortaklar'); await e.wait_for_selector('input[data-inp=psearch]'); await e.wait_for_timeout(600)
        await e.click('.chip[data-act=pco][data-val="İtalya"]'); await e.wait_for_timeout(900); await shot(e,'ortaklar'); await shot(e,'ortaklar_full',True)
        await b.close()
asyncio.run(main())
