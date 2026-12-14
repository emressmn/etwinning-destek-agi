import asyncio, subprocess, sys, os
from playwright.async_api import async_playwright
FPS=30
async def main(mode):
    async with async_playwright() as p:
        b=await p.chromium.launch()
        pg=await b.new_page(viewport={'width':1080,'height':1920})
        await pg.goto('file:///home/claude/build/video/film.html'); await pg.wait_for_function('window.READY===true')
        await pg.wait_for_timeout(300)
        DUR=await pg.evaluate('DUR')
        starts=[sum(DUR[:i]) for i in range(len(DUR))]
        if mode=='preview':
            picks=[(0,2.5),(1,4.0),(2,4.2),(3,4.0),(4,3),(5,3),(6,3),(7,4.0),(8,5.5)]
            for i,t in picks:
                await pg.evaluate(f'frame({i},{t},{starts[i]+t})')
                await pg.screenshot(path=f'prev_{i}.jpg', type='jpeg', quality=85)
            await b.close(); return
        os.makedirs('scenes', exist_ok=True)
        only=[int(x) for x in sys.argv[2].split(',')] if len(sys.argv)>2 else None
        for i,d in enumerate(DUR):
            if only is not None and i not in only: continue
            n=round(d*FPS); tmp=f'scenes/s{i}.tmp.mp4'
            ff=subprocess.Popen(['ffmpeg','-y','-loglevel','error','-f','image2pipe','-framerate',str(FPS),'-c:v','mjpeg','-i','-',
                '-c:v','libx264','-preset','veryfast','-crf','18','-pix_fmt','yuv420p','-r',str(FPS),tmp], stdin=subprocess.PIPE)
            for f in range(n):
                t=f/FPS
                await pg.evaluate(f'frame({i},{t},{starts[i]+t})')
                ff.stdin.write(await pg.screenshot(type='jpeg', quality=92))
            ff.stdin.close(); rc=ff.wait()
            if rc==0: os.replace(tmp, f'scenes/s{i}.mp4'); print('scene',i,'ok',n,'frames', flush=True)
            else: print('scene',i,'FAILED'); sys.exit(1)
        await b.close()
asyncio.run(main(sys.argv[1] if len(sys.argv)>1 else 'full'))
