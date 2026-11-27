"""Dialog konfirmasi & menu bunyi buatan ASDrive (bukan dialog bawaan peramban)."""
from harness import *
from playwright.sync_api import sync_playwright
OK=[];BAD=[]
def chk(n,c,d=''):
    (OK if c else BAD).append(n); print(('OK  ' if c else 'GAGAL ')+n+(' '+str(d) if d and not c else ''))
SHOTS=os.environ.get('SHOTS','./shots')
with sync_playwright() as p:
    b=p.chromium.launch(); ctx=b.new_context(viewport={'width':1440,'height':900}); ctx.route('**/*',route); pg=ctx.new_page()
    native=[]; errs=[]
    pg.on('dialog',lambda d:(native.append(d.type+': '+d.message), d.dismiss()))
    pg.on('pageerror',lambda e:errs.append(str(e)))
    login(pg)
    pg.goto(BASE+'/admin/pengguna'); pg.wait_for_load_state('networkidle')
    btn=pg.locator('form[data-confirm] button:has-text("Nonaktifkan")').first
    form=pg.locator('form[data-confirm]').filter(has=pg.locator('button:has-text("Nonaktifkan")')).first
    msg=form.get_attribute('data-confirm')
    btn.click(); pg.wait_for_selector('.ad-dlg-backdrop.on')
    chk('dialog tampil (bukan bawaan peramban)', pg.locator('.ad-dlg').is_visible() and not native, native)
    chk('nada bahaya + tombol "Ya, Nonaktifkan"', pg.locator('.ad-dlg-danger').count()==1 and 'Nonaktifkan' in pg.locator('[data-yes]').inner_text(), pg.locator('[data-yes]').inner_text())
    chk('pesan sesuai', pg.locator('#ad-dlg-m').inner_text()==msg)
    pg.wait_for_timeout(500); pg.screenshot(path=SHOTS+'/dlg_dark.png')
    pg.click('[data-no]'); pg.wait_for_timeout(350)
    chk('Batal menutup tanpa mengirim', pg.locator('.ad-dlg').count()==0 and '/admin/pengguna' in pg.url)
    btn.click(); pg.wait_for_selector('.ad-dlg-backdrop.on'); pg.keyboard.press('Escape'); pg.wait_for_timeout(350)
    chk('Esc menutup dialog', pg.locator('.ad-dlg').count()==0)
    btn.click(); pg.wait_for_selector('.ad-dlg-backdrop.on'); pg.mouse.click(5,5); pg.wait_for_timeout(350)
    chk('klik latar menutup dialog', pg.locator('.ad-dlg').count()==0)
    # setujui: kirim sungguhan
    before=pg.locator('button:text-is("Aktifkan")').count()
    btn.click(); pg.wait_for_selector('.ad-dlg-backdrop.on')
    with pg.expect_navigation(): pg.click('[data-yes]')
    pg.wait_for_load_state('networkidle')
    chk('Ya, Nonaktifkan benar-benar mengirim formulir', pg.locator('button:text-is("Aktifkan")').count()==before+1, (before,pg.locator('button:text-is("Aktifkan")').count()))
    # aktifkan kembali: nada sukses + mode terang
    pg.evaluate("document.documentElement.setAttribute('data-bs-theme','light')")
    pg.locator('form[data-confirm] button:text-is("Aktifkan")').first.click(); pg.wait_for_selector('.ad-dlg-backdrop.on')
    chk('Aktifkan = nada sukses', pg.locator('.ad-dlg-success').count()==1)
    pg.wait_for_timeout(500); pg.screenshot(path=SHOTS+'/dlg_light.png')
    with pg.expect_navigation(): pg.click('[data-yes]')
    pg.wait_for_load_state('networkidle')
    # menu bunyi
    pg.goto(BASE+'/admin'); pg.wait_for_load_state('networkidle')
    pg.click('#alertToggle'); pg.wait_for_timeout(600)  # menyalakan
    for t in pg.locator('#ad-toasts .ad-toast, .ad-alert-toast').all(): pass
    pg.click('#alertToggle'); pg.wait_for_selector('.ad-menu.on')
    chk('menu bunyi tampil dengan 3 pilihan', pg.locator('.ad-menu button[data-a]').count()==3 and not native, native)
    pg.wait_for_timeout(300); pg.screenshot(path=SHOTS+'/menu_light.png',clip={'x':900,'y':0,'width':540,'height':320})
    pg.keyboard.press('Escape'); pg.wait_for_timeout(300)
    chk('Esc menutup menu', pg.locator('.ad-menu').count()==0)
    pg.click('#alertToggle'); pg.wait_for_selector('.ad-menu.on'); pg.click('.ad-menu button[data-a=off]'); pg.wait_for_timeout(400)
    chk('Matikan bunyi: ikon jadi bisu', 'bi-volume-mute' in (pg.locator('#alertToggle i').get_attribute('class') or ''))
    chk('tidak ada dialog bawaan peramban sama sekali', not native, native)
    chk('tanpa galat JS', not errs, errs)
    b.close()
print('LULUS',len(OK),'GAGAL',len(BAD)); sys.exit(1 if BAD else 0)
