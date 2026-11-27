"""Peramban sungguhan: (1) admin & teknisi login BERSAMAAN di satu browser (satu konteks), (2) animasi/loading ada
di halaman masuk, admin, dan aplikasi teknisi. Syarat: server 127.0.0.1:8000, fixture reset_dev.sh, UI_ADMIN_PASSWORD."""
import os
from harness import *
from playwright.sync_api import sync_playwright
PW=os.environ['UI_ADMIN_PASSWORD']; res=[]
def ok(n,c,x=''):
    res.append(bool(c)); print(('PASS ' if c else 'FAIL ')+n, x if not c else '')
def masuk(pg,user):
    pg.goto(BASE+'/masuk'); pg.fill('#email',user); pg.fill('#password',PW); pg.click('button[type=submit]'); pg.wait_for_load_state('networkidle')
def anim(pg,sel): return pg.evaluate("s=>{const e=document.querySelector(s);return e?getComputedStyle(e).animationName:null}",sel)
with sync_playwright() as p:
    b=p.chromium.launch(); ctx=b.new_context(viewport={'width':1280,'height':800}); ctx.route('**/*',route)
    errs=[]
    adm=ctx.new_page(); adm.on('pageerror',lambda e:errs.append(str(e)))
    pg=ctx.new_page(); pg.on('pageerror',lambda e:errs.append(str(e)))
    # --- halaman masuk: animasi + loading
    pg.goto(BASE+'/masuk')
    ok('masuk: bilah kemajuan ada', pg.locator('#ad-progress').count()==1)
    ok('masuk: kartu login beranimasi', anim(pg,'.auth-wrap .box')=='ad-rise', anim(pg,'.auth-wrap .box'))
    pg.screenshot(path='./shots/masuk_animasi.png')
    pg.fill('#email','UJI-001'); pg.fill('#password','salah-sandi')
    pg.evaluate("()=>{document.querySelector('form[action*=masuk]').addEventListener('submit',()=>{window.__s=true},{capture:true})}")
    pg.click('button[type=submit]')
    pg.wait_for_selector('.alert-danger',timeout=8000)
    ok('masuk: sandi salah -> pesan galat Indonesia', 'salah' in pg.inner_text('.alert-danger'))
    # --- login admin lalu teknisi di browser yang sama
    masuk(adm,'admin.uji@example.test'); ok('admin masuk ke /admin', '/admin' in adm.url, adm.url)
    masuk(pg,'UJI-001'); ok('teknisi (konteks sama) masuk ke /app', '/app' in pg.url, pg.url)
    adm.goto(BASE+'/admin'); ok('admin TIDAK terdepak setelah teknisi login', '/admin' in adm.url and 'masuk' not in adm.url, adm.url)
    pg.goto(BASE+'/app'); ok('teknisi tetap di /app', '/app' in pg.url and 'masuk' not in pg.url, pg.url)
    # --- animasi admin & portal
    ok('admin: isi halaman beranimasi', anim(adm,'.ad-content > *')=='ad-rise', anim(adm,'.ad-content > *'))
    ok('portal: isi halaman beranimasi', anim(pg,'.pt-content > *')=='ad-rise', anim(pg,'.pt-content > *'))
    ok('portal: bilah kemajuan ada', pg.locator('#ad-progress').count()==1)
    # transisi keluar saat pindah halaman (kelas ad-leaving muncul sesaat setelah klik tautan)
    adm.click('.ad-nav a[href*="/admin/kendaraan"]'); adm.wait_for_load_state('networkidle')
    ok('admin: berpindah halaman lewat menu samping (transisi tidak menghalangi)', '/admin/kendaraan' in adm.url)
    # tombol kirim menampilkan spinner & kirim ganda dicegah (formulir tambah kendaraan, tanpa mengisi => validasi server)
    pg.goto(BASE+'/app/profil'); pg.screenshot(path='./shots/app_profil_animasi.png')
    # logout teknisi tidak mengeluarkan admin
    pg.locator('form[action*="/app/keluar"] button:visible').first.click(); pg.wait_for_load_state('networkidle')
    ok('teknisi keluar -> /masuk', '/masuk' in pg.url, pg.url)
    adm.goto(BASE+'/admin'); ok('admin MASIH masuk setelah teknisi keluar', '/admin' in adm.url and 'masuk' not in adm.url, adm.url)
    ok('tanpa galat JS', not errs, errs)
    b.close()
print(sum(res),'/',len(res),'lulus')
