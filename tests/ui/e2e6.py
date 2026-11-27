"""Uji UI revisi 6: Kalender Jadwal admin (angka per tanggal, rincian saat diklik, pesan kosong, tombol kembali,
warna berbeda per keadaan, dan sinkron real-time dengan pengajuan/pembatalan dari aplikasi teknisi).
Butuh reset_dev.sh (fixture: 2 teknisi + 3 kendaraan uji) dan server di 127.0.0.1:8000."""
from harness import *
from playwright.sync_api import sync_playwright
import json, datetime as dt, zoneinfo

res = []
def until(ap, cond, timeout=25):
    """Tunggu sisi Python (CSP halaman melarang eval, jadi tidak memakai wait_for_function)."""
    import time
    end = time.time() + timeout
    while time.time() < end:
        try:
            if cond(): return True
        except Exception: pass
        ap.wait_for_timeout(300)
    return False
def ok(n, c, x=''): res.append(bool(c)); print('PASS' if c else 'FAIL', n, x)

now = dt.datetime.now(zoneinfo.ZoneInfo('Asia/Jakarta')).replace(tzinfo=None, second=0, microsecond=0)
fmt = lambda t: t.strftime('%Y-%m-%d %H:%M:%S')
H = {'Accept': 'application/json'}; J = {**H, 'Content-Type': 'application/json'}

# Hari uji: awal bulan depan + beberapa hari, agar selalu di masa depan dan satu bulan.
first_next = (now.replace(day=1) + dt.timedelta(days=32)).replace(day=1)
D = lambda n, h=9: first_next.replace(day=1) + dt.timedelta(days=n, hours=h)
d10, d12, d18 = D(9).date().isoformat(), D(11).date().isoformat(), D(17).date().isoformat()

with sync_playwright() as p:
    b = p.chromium.launch()
    actx = b.new_context(viewport={'width': 1440, 'height': 900}); actx.route('**/*', route)
    ap = actx.new_page(); errs = []; ap.on('pageerror', lambda e: errs.append(str(e)))
    auto_confirm(ap)
    login(ap)

    def tech(email):
        c = b.new_context(); r = c.request.post(BASE + '/api/auth/login', headers=J, data=json.dumps({'email': email, 'password': os.environ['UI_ADMIN_PASSWORD']}))
        assert r.status == 200, r.text()
        return c.request, {**H, 'Authorization': 'Bearer ' + r.json()['token']}
    t1, A1 = tech('teknisi.uji@example.test'); t2, A2 = tech('teknisi.dua@example.test')
    veh = {v['license_plate']: v['id'] for v in t1.get(BASE + '/api/vehicles', headers=A1).json()['data']}
    v1, v2, v3 = (veh[k] for k in sorted(veh))

    def book(t, A, vid, a, c):
        r = t.post(BASE + '/api/bookings', headers={**A, 'Content-Type': 'application/json'}, data=json.dumps({
            'vehicle_id': vid, 'pickup_date': a.date().isoformat(), 'destination': 'Lokasi Uji',
            'purpose': 'Uji kalender', 'dest_lat': -7.3, 'dest_lng': 112.8}))
        return r

    # Satu kendaraan hanya punya satu peminjaman aktif: 2 pengajuan pada d10 (2 mobil berbeda), 1 pada d12 (mobil ke-3).
    ids = []
    for t, A, v in [(t1, A1, v1), (t2, A2, v2)]:
        r = book(t, A, v, D(9, 9), None); ok('pengajuan tanggal %s dibuat' % d10, r.status == 201, r.text()[:120]); ids.append(r.json()['data']['id'])
    r = book(t1, A1, v3, D(11, 9), None); ok('pengajuan tanggal %s dibuat' % d12, r.status == 201, r.text()[:120]); multi = r.json()['data']['id']
    r = book(t2, A2, v1, D(11, 9), None); ok('mobil yang sudah dipesan ditolak (satu peminjam per mobil)', r.status == 409, r.text()[:120])

    # ---- buka kalender, pindah ke bulan depan
    ap.goto(BASE + '/admin/peminjaman/kalender'); ap.wait_for_selector('.cal-day'); ap.wait_for_load_state('networkidle')
    ok('tidak ada FullCalendar lagi', ap.locator('.fc').count() == 0)
    ok('kisi kalender memiliki sel tanggal', ap.locator('.cal-day').count() >= 28)
    ap.click('#cal-next'); ap.wait_for_load_state('networkidle'); ap.wait_for_timeout(900)
    cell = lambda d: ap.locator('.cal-day[data-date="%s"]' % d)
    badge = lambda d: cell(d).locator('.cal-badge')
    ok('tanggal %s menampilkan angka 2' % d10, badge(d10).count() == 1 and badge(d10).inner_text().strip() == '2', badge(d10).all_inner_texts())
    ok('angka kuning bila ada pengajuan menunggu', 'has-pending' in (badge(d10).get_attribute('class') or ''))
    ok('hanya tanggal ambil yang ditandai (tanpa tanggal kembali): d12 angka 1, hari sesudahnya kosong', badge(d12).inner_text().strip() == '1' and cell((D(11, 9) + dt.timedelta(days=1)).date().isoformat()).locator('.cal-badge').count() == 0)
    ok('tanggal kosong tanpa angka', cell(D(3).date().isoformat()).locator('.cal-badge').count() == 0)
    ok('tanggal agenda berbeda kelas dari tanggal kosong', 'has-agenda' in cell(d10).get_attribute('class') and 'has-agenda' not in cell(D(3).date().isoformat()).get_attribute('class'))
    ok('rincian tertutup di awal', not ap.is_visible('#cal-detail'))
    ap.screenshot(path='shots/kalender-angka.png')

    # ---- klik tanggal ber-agenda: rincian muncul, tanggal ditandai terbuka, angka tetap
    cell(d10).click(); ap.wait_for_selector('#cal-detail:not(.d-none) .cal-item'); ap.wait_for_load_state('networkidle')
    ok('rincian menampilkan 2 agenda', ap.locator('#cal-detail-body .cal-item').count() == 2)
    ok('judul rincian memuat nama bulan', 'Kamis Jumat Sabtu Minggu Senin Selasa Rabu'.count(ap.inner_text('#cal-detail-title').split(',')[0]) == 1)
    ok('rincian memuat tombol tinjau untuk pengajuan', 'Tinjau' in ap.inner_text('#cal-detail-body'))
    ok('tanggal terbuka punya kelas is-open + angka masih ada', 'is-open' in cell(d10).get_attribute('class') and badge(d10).inner_text().strip() == '2')
    ok('kisi memadat saat rincian terbuka', 'is-compact' in ap.get_attribute('#cal-grid', 'class'))
    ap.screenshot(path='shots/kalender-rincian.png', full_page=True)

    # ---- klik tanggal kosong: pesan kosong
    cell(D(3).date().isoformat()).click(); until(ap, lambda: 'Tidak ada agenda dan data peminjaman' in ap.inner_text('#cal-detail-body'), 10)
    ok('tanggal kosong: pesan "tidak ada agenda dan data peminjaman di tanggal ini"', 'Tidak ada agenda dan data peminjaman di tanggal ini.' in ap.inner_text('#cal-detail-body'))
    ok('hanya satu tanggal terbuka', ap.locator('.cal-day.is-open').count() == 1)
    ap.screenshot(path='shots/kalender-kosong.png', full_page=True)

    # ---- tombol kembali
    ap.click('#cal-back'); ap.wait_for_timeout(400)
    ok('kembali: rincian tertutup, kisi normal', not ap.is_visible('#cal-detail') and 'is-compact' not in ap.get_attribute('#cal-grid', 'class') and ap.locator('.cal-day.is-open').count() == 0)
    ok('kembali: angka notifikasi tetap ada', badge(d10).inner_text().strip() == '2')

    # ---- Esc menutup
    cell(d10).click(); ap.wait_for_selector('#cal-detail:not(.d-none) .cal-item'); ap.keyboard.press('Escape'); ap.wait_for_timeout(300)
    ok('Esc menutup rincian', not ap.is_visible('#cal-detail'))

    # ---- realtime: setujui 1 lewat admin, batalkan 1 dari aplikasi teknisi, tolak 1; tunggu polling (<=15 dtk)
    cell(d10).click(); ap.wait_for_selector('#cal-detail:not(.d-none) .cal-item')
    r = t1.post(BASE + '/api/bookings/%d/cancel' % ids[0], headers={**A1, 'Content-Type': 'application/json'}, data=json.dumps({'reason': 'Batal uji'}))
    ok('teknisi membatalkan dari aplikasi', r.status == 200, r.text()[:120])
    until(ap, lambda: badge(d10).inner_text().strip() == '1')
    ok('real-time: angka turun jadi 1 tanpa muat ulang', badge(d10).inner_text().strip() == '1')
    ok('real-time: rincian ikut diperbarui (1 agenda aktif)', ap.locator('#cal-detail-body .cal-item:not(.is-history)').count() == 1)
    ok('pembatalan masuk riwayat tanggal itu', ap.locator('#cal-detail-body .cal-item.is-history').count() == 1)

    # admin menyetujui satu pengajuan lewat halaman detail
    ap.goto(BASE + '/admin/peminjaman/%d' % ids[1]); ap.wait_for_load_state('networkidle')
    with ap.expect_navigation(): ap.click('button:has-text("Setujui")')
    ap.wait_for_load_state('networkidle')
    ap.goto(BASE + '/admin/peminjaman/kalender'); ap.wait_for_selector('.cal-day'); ap.click('#cal-next'); ap.wait_for_timeout(800)
    ok('setelah disetujui: angka tetap 1 (sudah disetujui)', badge(d10).inner_text().strip() == '1')

    # selesaikan semua yang tersisa pada d10 -> angka hilang
    r1 = t2.post(BASE + '/api/bookings/%d/cancel' % ids[1], headers={**A2, 'Content-Type': 'application/json'}, data=json.dumps({'reason': 'Batal uji'}))
    ok('pembatalan terakhir berhasil', r1.status == 200, r1.text()[:100])
    until(ap, lambda: badge(d10).count() == 0)
    ok('real-time: angka hilang saat semua agenda selesai/batal', badge(d10).count() == 0)
    ok('tanggal kembali berwarna kosong', 'has-agenda' not in cell(d10).get_attribute('class'))

    # filter kendaraan
    ap.select_option('#calendar-vehicle', str(v2)); ap.wait_for_timeout(800)
    ok('filter kendaraan: mobil lain tanpa angka', ap.locator('.cal-badge').count() == 0)
    ap.select_option('#calendar-vehicle', ''); ap.wait_for_timeout(800)
    ok('tanpa filter: angka kembali', badge(d12).count() == 1)

    # HP
    ap.set_viewport_size({'width': 390, 'height': 800}); ap.wait_for_timeout(300)
    ok('layar HP: tidak ada gulir horizontal', ap.evaluate('document.documentElement.scrollWidth <= window.innerWidth + 1'))
    ap.screenshot(path='shots/kalender-hp.png', full_page=True)

    # tema gelap
    ap.set_viewport_size({'width': 1440, 'height': 900}); ap.evaluate("document.documentElement.setAttribute('data-bs-theme','dark')"); ap.wait_for_timeout(300)
    ap.screenshot(path='shots/kalender-gelap.png', full_page=True)

    ok('tidak ada galat JS', not errs, errs)
    b.close()

print('\n%d/%d lulus' % (sum(res), len(res)))
sys.exit(0 if all(res) else 1)
