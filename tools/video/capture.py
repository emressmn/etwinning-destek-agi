import asyncio
from playwright.async_api import async_playwright
B='http://localhost:8081'; OUT='/home/claude/build/video/shots/'
async def login(b, email, pw='sifre1234'):
    ctx=await b.new_context(viewport={'width':390,'height':844}, device_scale_factor=2, is_mobile=True, has_touch=True, locale='tr-TR',
        user_agent='Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1')
    await ctx.add_init_script("try{localStorage.setItem('etd_dismiss_install',String(Date.now()));localStorage.setItem('etd_dismiss_push',String(Date.now()))}catch(e){}")
    pg=await ctx.new_page()
    await pg.goto(B+'/'); await pg.wait_for_selector('#l_email')
    await pg.fill('#l_email',email); await pg.fill('#l_pw',pw); await pg.click('form[data-sub=login] button[type=submit]')
    await pg.wait_for_selector('.flow'); await pg.wait_for_timeout(600)
    return pg
async def shot(pg, name, full=False):
    await pg.wait_for_timeout(500)
    await pg.screenshot(path=OUT+name+'.png', full_page=full)
async def main():
    async with async_playwright() as p:
        b=await p.chromium.launch()
        e=await login(b,'elif@test.local')
        await shot(e,'pano'); await shot(e,'pano_full',True)
        await e.click('#fab'); await e.wait_for_selector('.sheet #mf')
        await e.fill('#f_title','Kodlama projesi için Polonya’dan ortak arıyorum')
        await e.fill('#f_body','3. sınıf öğrencilerimle Scratch ile ortak bir oyun tasarlamak istiyoruz. Nisan’da başlamayı planlıyorum.')
        await shot(e,'yeni_talep')
        await e.keyboard.press('Escape'); await e.wait_for_timeout(300)
        await e.goto(B+'/#/etwinning/ortaklar'); await e.wait_for_selector('input[data-inp=psearch]')
        await e.fill('input[data-inp=psearch]','İtalya'); await e.wait_for_timeout(900); await shot(e,'ortaklar')
        await e.goto(B+'/#/etwinning/duyurular'); await e.wait_for_timeout(700); await shot(e,'duyurular')
        await e.goto(B+'/#/etwinning/kalite'); await e.wait_for_selector('.score')
        for c,v in [('1a',4),('1b',3),('2a',4),('2b',3),('3a',5),('4a',3)]:
            loc=e.locator(f'[data-act=kq][data-c="{c}"][data-v="{v}"]')
            if await loc.count(): await loc.first.click()
        await e.evaluate('window.scrollTo(0,0)'); await shot(e,'kalite'); await shot(e,'kalite_full',True)
        await e.goto(B+'/#/etwinning/araclar'); await e.wait_for_selector('.grid-cards'); await shot(e,'araclar')
        await e.goto(B+'/#/etwinning/mentorlar'); await e.wait_for_timeout(700); await shot(e,'mentorlar')
        await e.goto(B+'/#/etwinning/bildirimler'); await e.wait_for_timeout(700); await shot(e,'bildirimler')
        s=await login(b,'selin@test.local')
        await s.goto(B+'/#/etwinning/talepler'); await s.wait_for_timeout(800); await s.click('.chip[data-val=eslesti]'); await s.wait_for_timeout(500)
        await s.locator('a.item', has_text='Kalite etiketi başvurusunda').first.click(); await s.wait_for_selector('.thread')
        await shot(s,'talep'); await shot(s,'talep_full',True)
        await b.close()
if __name__ == "__main__": asyncio.run(main())

