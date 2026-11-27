"""Membuat tangkapan layar dokumentasi dari basis data BERSIH (tanpa data apa pun) di dua tema."""
from harness import *
from playwright.sync_api import sync_playwright
OUT='../../docs/tampilan/'
with sync_playwright() as p:
    b=p.chromium.launch()
    for theme in ('terang','gelap'):
        t='light' if theme=='terang' else 'dark'
        ctx=b.new_context(viewport={'width':1440,'height':900}); ctx.route('**/*',route)
        ctx.add_init_script(f"try{{localStorage.setItem('ad-theme','{t}')}}catch(e){{}}")
        pg=ctx.new_page()
        pg.goto(BASE+'/masuk'); pg.wait_for_load_state('networkidle'); pg.screenshot(path=f'{OUT}01-masuk-{theme}.png')
        login(pg)
        for name,url,full in (('02-dasbor','/admin',False),('03-kendaraan','/admin/kendaraan',False),('04-pengguna','/admin/pengguna',False),('05-lacak-kendaraan','/admin/lacak-kendaraan',False),('06-riwayat-perjalanan','/admin/lacak-kendaraan/riwayat',False),('07-laporan','/admin/laporan',False)):
            pg.goto(BASE+url); pg.wait_for_load_state('networkidle'); pg.wait_for_timeout(400); pg.screenshot(path=f'{OUT}{name}-{theme}.png',full_page=full)
        ctx.close()
    ctx=b.new_context(viewport={'width':390,'height':800},device_scale_factor=2); ctx.route('**/*',route)
    ctx.add_init_script("try{localStorage.setItem('ad-theme','dark')}catch(e){}"); pg=ctx.new_page(); login(pg)
    pg.goto(BASE+'/admin'); pg.wait_for_load_state('networkidle'); pg.wait_for_timeout(400); pg.screenshot(path=OUT+'08-mobile-gelap.png')
    b.close()
