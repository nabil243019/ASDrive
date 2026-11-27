"""Uji UI: tema gelap/terang, akun dibuat admin. Butuh reset_dev.sh dulu."""
from harness import *
from playwright.sync_api import sync_playwright
import json, time
res = []
def ok(n, c, x=''): res.append(bool(c)); print('PASS' if c else 'FAIL', n, x)
EMAIL = f'karyawan.uji{int(time.time())}@example.test'
PWD = 'KataSandiUji-2026'

with sync_playwright() as p:
    b = p.chromium.launch(); ctx = b.new_context(viewport={'width': 1440, 'height': 900}); ctx.route('**/*', route)
    pg = ctx.new_page(); auto_confirm(pg); errs = []
    pg.on('pageerror', lambda e: errs.append(str(e)))
    theme = lambda: pg.evaluate("document.documentElement.getAttribute('data-bs-theme')")
    bg = lambda: pg.evaluate("getComputedStyle(document.body).backgroundColor")
    def lum(c):
        r, g, bl = [int(x) for x in c.replace('rgba(', '').replace('rgb(', '').replace(')', '').split(',')[:3]]
        return 0.2126 * r + 0.7152 * g + 0.0722 * bl

    # --- Tema pada halaman masuk (tanpa login) ---
    pg.goto(BASE + '/masuk'); pg.evaluate("localStorage.setItem('ad-theme','dark')"); pg.reload(); pg.wait_for_load_state('networkidle')
    ok('masuk: tema gelap dari penyimpanan', theme() == 'dark' and lum(bg()) < 80, bg())
    pg.evaluate("localStorage.setItem('ad-theme','light')"); pg.reload(); pg.wait_for_load_state('networkidle')
    ok('masuk: tema terang', theme() == 'light' and lum(bg()) > 200, bg())

    login(pg)
    # --- Tema lewat menu di panel ---
    pg.goto(BASE + '/admin'); pg.wait_for_load_state('networkidle')
    pg.click('[data-theme-icon="light"], [data-theme-icon="dark"]', timeout=3000) if False else None
    toggle = pg.locator('button:has([data-theme-icon])').first
    toggle.click(); pg.click('[data-theme-set="dark"]'); pg.wait_for_timeout(300)
    ok('panel: pilih Gelap', theme() == 'dark' and lum(bg()) < 80)
    pg.reload(); pg.wait_for_load_state('networkidle')
    ok('panel: tema gelap bertahan setelah muat ulang', theme() == 'dark')
    pg.screenshot(path='shots/dashboard-gelap.png')
    pg.goto(BASE + '/admin/kendaraan'); ok('panel: halaman lain tetap gelap', theme() == 'dark')
    pg.locator('button:has([data-theme-icon])').first.click(); pg.click('[data-theme-set="light"]'); pg.wait_for_timeout(300)
    ok('panel: pilih Terang', theme() == 'light' and lum(bg()) > 200)
    pg.screenshot(path='shots/kendaraan-terang.png')

    # --- Tidak ada pendaftaran mandiri; akun dibuat admin lewat panel, lalu bisa masuk ---
    api = ctx.request
    H = {'Accept': 'application/json', 'Content-Type': 'application/json'}
    r = api.post(BASE + '/api/auth/register', headers=H, data=json.dumps({'name': 'Karyawan Uji', 'email': EMAIL, 'password': PWD, 'password_confirmation': PWD}))
    ok('API daftar sudah dihapus (404)', r.status == 404, str(r.status))
    ok('halaman masuk admin tanpa tombol daftar', 'Daftar' not in b.new_context().request.get(BASE + '/masuk').text())
    pg.goto(BASE + '/admin/pengguna/buat'); pg.fill('[name=name]', 'Karyawan Uji Daftar'); pg.fill('[name=email]', EMAIL); pg.fill('[name=password]', PWD); pg.fill('[name=password_confirmation]', PWD)
    pg.click('main form button:not([type=button]):not(.btn-close)'); pg.wait_for_load_state('networkidle')
    ok('admin membuat akun karyawan', pg.locator('tr', has_text=EMAIL).count() == 1, pg.url)
    r = api.post(BASE + '/api/auth/login', headers=H, data=json.dumps({'email': EMAIL, 'password': PWD}))
    ok('akun buatan admin langsung bisa masuk + token', r.status == 200 and 'token' in r.json(), f'{r.status} {r.text()[:120]}')
    tok = r.json().get('token', '')
    r = api.get(BASE + '/api/vehicles', headers={**H, 'Authorization': 'Bearer ' + tok})
    ok('daftar kendaraan dari basis data', r.status == 200 and len(r.json().get('data', [])) >= 1, str(r.status))

    ok('tidak ada galat JS', not errs, str(errs[:2]))
    b.close()
print(sum(res), '/', len(res), 'lulus')
