"""Uji UI revisi 7: animasi halus panel admin, tata letak dasbor, dan unduhan Excel (4 jenis laporan, filter, galat).
Butuh reset_dev.sh (fixture 2 teknisi + 3 kendaraan) dan server di 127.0.0.1:8000."""
from harness import *
from playwright.sync_api import sync_playwright
import json, io, time, datetime as dt, zoneinfo, openpyxl

res = []
def ok(n, c, x=''): res.append(bool(c)); print('PASS' if c else 'FAIL', n, x)
def until(ap, cond, timeout=15):
    end = time.time() + timeout
    while time.time() < end:
        try:
            if cond(): return True
        except Exception: pass
        ap.wait_for_timeout(200)
    return False

now = dt.datetime.now(zoneinfo.ZoneInfo('Asia/Jakarta')).replace(tzinfo=None, second=0, microsecond=0)
fmt = lambda t: t.strftime('%Y-%m-%d %H:%M:%S')
H = {'Accept': 'application/json'}; J = {**H, 'Content-Type': 'application/json'}

with sync_playwright() as p:
    b = p.chromium.launch()
    ctx = b.new_context(viewport={'width': 1440, 'height': 900}, accept_downloads=True); ctx.route('**/*', route)
    ap = ctx.new_page(); errs = []; ap.on('pageerror', lambda e: errs.append(str(e)))
    login(ap)

    def tech(email):
        c = b.new_context(); r = c.request.post(BASE + '/api/auth/login', headers=J, data=json.dumps({'email': email, 'password': os.environ['UI_ADMIN_PASSWORD']}))
        assert r.status == 200, r.text()
        return c.request, {**J, 'Authorization': 'Bearer ' + r.json()['token']}
    t1, A1 = tech('teknisi.uji@example.test'); t2, A2 = tech('teknisi.dua@example.test')
    veh = sorted(t1.get(BASE + '/api/vehicles', headers=A1).json()['data'], key=lambda v: v['license_plate']); v1, v2, v3 = (v['id'] for v in veh)
    def book(t, A, vid, days, h=9):
        a = (now + dt.timedelta(days=days)).replace(hour=h, minute=0)
        return t.post(BASE + '/api/bookings', headers=A, data=json.dumps({'vehicle_id': vid, 'pickup_date': a.date().isoformat(),
            'destination': 'Lokasi Uji', 'purpose': 'Uji laporan', 'dest_lat': -6.6, 'dest_lng': 106.8}))
    r = book(t1, A1, v1, 3); ok('pengajuan 1 dibuat', r.status == 201, r.text()[:100]); b1 = r.json()['data']['id']
    r = book(t2, A2, v2, 4); ok('pengajuan 2 dibuat', r.status == 201, r.text()[:100]); b2 = r.json()['data']['id']
    r = book(t1, A1, v3, 5); ok('pengajuan 3 dibuat', r.status == 201); b3 = r.json()['data']['id']
    r = t2.post(BASE + f'/api/bookings/{b2}/cancel', headers=A2, data=json.dumps({'reason': 'Batal uji laporan'})); ok('pembatalan', r.status == 200)
    ap.goto(BASE + f'/admin/peminjaman/{b1}'); ap.wait_for_load_state('networkidle'); auto_confirm(ap)
    with ap.expect_navigation(): ap.click('button:has-text("Setujui")')
    ap.wait_for_load_state('networkidle')

    # ---------------- Dasbor: urutan dan tata letak ----------------
    ap.goto(BASE + '/admin'); ap.wait_for_load_state('networkidle'); ap.wait_for_timeout(1200)
    titles = ap.locator('.dash-title').all_inner_texts()
    ok('urutan bagian dasbor: Perlu Perhatian > Status Kendaraan > Aktivitas', [t.strip().lower() for t in titles] == ['perlu perhatian', 'status kendaraan', 'aktivitas'], titles)
    ok('3 kartu perhatian dan 6 kartu armada', ap.locator('.dash-title:has-text("Perlu") + .row .stat-card').count() == 3 and ap.locator('.stat-card.compact').count() == 6)
    def tops(sel): return {round(x) for x in ap.eval_on_selector_all(sel, 'els=>els.map(e=>e.getBoundingClientRect().top + scrollY)')}
    heights = lambda sel: {round(x) for x in ap.eval_on_selector_all(sel, 'els=>els.map(e=>e.getBoundingClientRect().height)')}
    ok('kartu armada sebaris (1 baris di layar lebar) dan sama tinggi', len(tops('.stat-card.compact')) == 1 and len(heights('.stat-card.compact')) == 1, (tops('.stat-card.compact'), heights('.stat-card.compact')))
    ap.mouse.move(5, 5); ap.wait_for_timeout(300)
    att = '.dash-title:has-text("Perlu") + .row .stat-card'
    ok('kartu perhatian sebaris dan sama tinggi', len(tops(att)) == 1 and len(heights(att)) == 1, (tops(att), heights(att)))
    ok('grafik dan aktivitas sama tinggi', len({round(h) for h in ap.eval_on_selector_all('.row:last-of-type > [class*=col-xl] > .ad-card', 'els=>els.map(e=>e.getBoundingClientRect().height)')}) == 1)
    ok('angka hitung-naik berakhir tepat pada nilai sebenarnya', ap.locator('.stat-card .value[data-count]').evaluate_all('els=>els.every(e=>e.textContent.trim()===e.getAttribute("data-count"))'))
    ok('1 kendaraan sedang dipesan terlihat di angka', int(ap.locator('.stat-card:has-text("Menunggu Persetujuan") .value').inner_text()) == 1)
    ok('tanpa gulir horizontal (1440)', ap.evaluate('document.documentElement.scrollWidth <= innerWidth + 1'))
    ap.screenshot(path='shots/dasbor-v8.png', full_page=True)
    for w in (1024, 768, 390):
        ap.set_viewport_size({'width': w, 'height': 900}); ap.wait_for_timeout(250)
        ok('tanpa gulir horizontal (%d)' % w, ap.evaluate('document.documentElement.scrollWidth <= innerWidth + 1'))
        ap.screenshot(path='shots/dasbor-v8-%d.png' % w, full_page=True)
    ap.set_viewport_size({'width': 1440, 'height': 900})
    ap.evaluate("document.documentElement.setAttribute('data-bs-theme','dark')"); ap.wait_for_timeout(300); ap.screenshot(path='shots/dasbor-v8-gelap.png', full_page=True)
    ap.evaluate("document.documentElement.setAttribute('data-bs-theme','light')")

    # ---------------- Animasi ----------------
    an = ap.evaluate("getComputedStyle(document.querySelector('.ad-content > *')).animationName")
    ok('isi halaman beranimasi (ad-rise)', 'ad-rise' in an, an)
    rc = b.new_context(viewport={'width': 1440, 'height': 900}, reduced_motion='reduce'); rc.route('**/*', route); rp = rc.new_page(); login(rp); rp.goto(BASE + '/admin'); rp.wait_for_load_state('networkidle')
    ok('"kurangi gerakan": animasi dimatikan dan angka langsung tampil', rp.evaluate("getComputedStyle(document.querySelector('.ad-content > *')).animationName") == 'none' and rp.locator('.stat-card .value[data-count]').evaluate_all('els=>els.every(e=>e.textContent.trim()===e.getAttribute("data-count"))'))
    rc.close()

    # tombol: spinner + bilah kemajuan + cegah kirim ganda. Formulir uji ber-method dialog (tidak berpindah halaman) agar keadaan "memproses" dapat diamati.
    ap.goto(BASE + '/admin/laporan'); ap.wait_for_load_state('networkidle')
    ap.evaluate("""()=>{const f=document.createElement('form');f.method='dialog';f.id='tf';f.innerHTML='<button class="btn btn-primary" id="tb" type="submit">Uji</button>';document.querySelector('.ad-content').appendChild(f);}""")
    ap.click('#tb')
    ok('tombol kirim menampilkan spinner saat memproses', until(ap, lambda: ap.locator('#tb.is-loading').count() == 1, 3))
    ok('bilah kemajuan atas aktif', ap.evaluate("document.getElementById('ad-progress').classList.contains('on')"))
    dbl = ap.evaluate("""()=>{const f=document.getElementById('tf');const ev=new Event('submit',{cancelable:true,bubbles:true});f.dispatchEvent(ev);return ev.defaultPrevented}""")
    ok('kirim ganda saat sedang memproses dicegah', dbl is True)
    ap.evaluate("""()=>{const f=document.getElementById('tf');f.addEventListener('submit',e=>e.preventDefault());f.removeAttribute('data-submitting');document.getElementById('tb').classList.remove('is-loading');}""")
    ap.click('#tb'); ap.wait_for_timeout(300)
    ok('penangan lain yang membatalkan kirim: tidak ada spinner', ap.locator('#tb.is-loading').count() == 0)
    ap.evaluate("document.getElementById('tf').remove()")

    # ---------------- Excel ----------------
    def page_total():
        t = ap.inner_text('.pager-wrap'); import re
        return int(re.search(r'dari (\d+) baris', t).group(1))
    def export(query, name):
        ap.goto(BASE + '/admin/laporan' + query); ap.wait_for_load_state('networkidle')
        heads = [h.strip() for h in ap.locator('table.table-ad thead th').all_inner_texts()]
        total = page_total()
        with ap.expect_download(timeout=30000) as d:
            ap.click('#btn-export')
        dl = d.value; path = '/tmp/ad_' + name + '.xlsx'; dl.save_as(path)
        wb = openpyxl.load_workbook(path); ws = wb.worksheets[0]
        rows = list(ws.iter_rows(values_only=True))
        ok(f'[{name}] nama berkas .xlsx berawalan asdrive-laporan', dl.suggested_filename.startswith('asdrive-laporan-') and dl.suggested_filename.endswith('.xlsx'), dl.suggested_filename)
        ok(f'[{name}] judul kolom sama dengan tabel di layar', [str(c).lower() for c in rows[0]] == [h.lower() for h in heads], (rows[0], heads))
        ok(f'[{name}] jumlah baris data = jumlah di layar ({total})', len(rows) - 1 == total, (len(rows) - 1, total))
        ok(f'[{name}] lembar Ringkasan ada, judul dibekukan', 'Ringkasan' in wb.sheetnames and ws.freeze_panes == 'A2')
        ok(f'[{name}] tombol kembali normal + toast sukses', until(ap, lambda: ap.locator('#btn-export.is-loading').count() == 0, 5) and ap.locator('.ad-toast.ok').count() >= 1)
        return rows
    r_all = export('', 'riwayat')
    ok('riwayat memuat 3 pesanan nyata', len(r_all) - 1 == 3)
    ok('riwayat: nama karyawan dan nomor polisi terisi', all(row[1] and row[3] for row in r_all[1:]))
    r_st = export('?type=riwayat&status=cancelled', 'riwayat-filter'); ok('filter status: hanya yang dibatalkan', len(r_st) - 1 == 1 and r_st[1][r_st[0].index('Status')] in ('Dibatalkan', 'Batal'), r_st[1:] if len(r_st) > 1 else r_st)
    r_cn = export('?type=pembatalan', 'pembatalan'); ok('pembatalan memuat alasan', any('Batal uji laporan' in str(c) for row in r_cn[1:] for c in row))
    export('?type=penggunaan', 'penggunaan')
    d0 = (now - dt.timedelta(days=1)).date().isoformat(); d1 = (now + dt.timedelta(days=3)).date().isoformat()
    r_dt = export(f'?type=riwayat&date_from={d0}&date_to={d1}', 'riwayat-tanggal'); ok('filter tanggal membatasi baris', 0 < len(r_dt) - 1 < 3, len(r_dt) - 1)

    # galat: rentang tanggal terbalik -> pesan jelas, tidak ada berkas rusak
    ap.goto(BASE + '/admin/laporan?type=riwayat&date_from=2026-12-01&date_to=2026-11-01'); ap.wait_for_load_state('networkidle')
    got = []; ap.on('download', lambda d: got.append(d))
    ap.click('#btn-export'); ok('rentang tanggal terbalik: toast galat tampil', until(ap, lambda: ap.locator('.ad-toast.err').count() >= 1, 8), ap.locator('.ad-toast').all_inner_texts())
    ok('rentang tanggal terbalik: tidak ada berkas diunduh', not got)

    # teknisi tidak boleh mengunduh
    r = t1.get(BASE + '/admin/laporan/ekspor', headers=H, max_redirects=0); ok('teknisi tidak dapat mengekspor', r.status in (302, 401, 403), r.status)

    ok('tidak ada galat JS', not errs, errs)
    b.close()

print('\n%d/%d lulus' % (sum(res), len(res)))
sys.exit(0 if all(res) else 1)
