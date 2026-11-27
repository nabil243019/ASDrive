"""Uji UI Lacak Kendaraan (pelacakan dari lokasi ponsel). Butuh reset_dev.sh dan server di 127.0.0.1:8000."""
from harness import *
from playwright.sync_api import sync_playwright
import json, subprocess, time, datetime as dt

res = []
def ok(n, c, x=''): res.append(bool(c)); print('PASS' if c else 'FAIL', n, x)
def until(pg, cond, timeout=14):
    end = time.time() + timeout
    while time.time() < end:
        try:
            if cond(): return True
        except Exception: pass
        pg.wait_for_timeout(250)
    return False
ROOT = os.path.abspath(os.path.join(os.path.dirname(__file__), '../../admin-panel'))
def tinker(code):
    return subprocess.run(['php', 'artisan', 'tinker', '--execute=' + code], cwd=ROOT, capture_output=True, text=True).stdout
J = {'Accept': 'application/json', 'Content-Type': 'application/json'}
def iso(m): return (dt.datetime.now(dt.timezone.utc) - dt.timedelta(minutes=m)).strftime('%Y-%m-%dT%H:%M:%SZ')
def pts_(sec, lat, lng, sp): return {'latitude': lat, 'longitude': lng, 'recorded_at': (dt.datetime.now(dt.timezone.utc) - dt.timedelta(seconds=sec)).strftime('%Y-%m-%dT%H:%M:%SZ'), 'accuracy_m': 8, 'speed_kph': sp}
def pt(m, lat, lng, sp): return {'latitude': lat, 'longitude': lng, 'recorded_at': iso(m), 'accuracy_m': 8, 'speed_kph': sp}

out = tinker("""
$u = App\\Models\\User::where('email','teknisi.uji@example.test')->first();
$v = App\\Models\\Vehicle::first();
$b = App\\Models\\Booking::factory()->for($u)->create(['vehicle_id'=>$v->id,'destination'=>'Gedung Klien Uji','start_lat'=>-6.2,'start_lng'=>106.8,'dest_lat'=>-6.2,'dest_lng'=>106.9,'plate_snapshot'=>$v->license_plate,'vehicle_name_snapshot'=>$v->brand.' '.$v->model]);
Illuminate\\Support\\Facades\\DB::table('bookings')->where('id',$b->id)->update(['status'=>'in_use']);
echo 'BID='.$b->id;
""")
BID = int(out.split('BID=')[1].split()[0])

with sync_playwright() as p:
    b = p.chromium.launch()
    ctx = b.new_context(viewport={'width': 1440, 'height': 900}); ctx.route('**/*', route)
    ctx.add_init_script("try{localStorage.setItem('ad-theme','light')}catch(e){}")
    pg = ctx.new_page(); errs = []
    pg.on('pageerror', lambda e: errs.append(str(e)))
    login(pg)
    api = b.new_context().request
    tok = api.post(BASE + '/api/auth/login', headers=J, data=json.dumps({'email': 'teknisi.uji@example.test', 'password': os.environ['UI_ADMIN_PASSWORD']})).json()['token']
    A = {**J, 'Authorization': 'Bearer ' + tok}

    pg.goto(BASE + '/admin'); pg.wait_for_load_state('networkidle')
    side = pg.inner_text('.sidebar, nav, aside')
    ok('sidebar: Lacak Kendaraan ada', 'Lacak Kendaraan' in side)
    ok('sidebar: tanpa Perangkat GPS / Koneksi GPS / Peta GPS', not any(x in side for x in ['Perangkat GPS', 'Koneksi GPS', 'Peta GPS']))

    pg.goto(BASE + '/admin/lacak-kendaraan'); pg.wait_for_load_state('networkidle')
    ok('papan kosong menampilkan pesan jujur', until(pg, lambda: 'Belum ada perjalanan' in pg.inner_text('#trkList')))

    r = api.post(f'{BASE}/api/bookings/{BID}/tracking/start', headers=A); ok('API mulai melacak', r.status == 200, str(r.status))
    r = api.post(f'{BASE}/api/bookings/{BID}/locations', headers=A, data=json.dumps({'points': [pt(2, -6.2, 106.81, 38), pt(1, -6.2, 106.82, 42), pt(0, -6.2, 106.83, 45)]}))
    ok('API terima lokasi', r.status == 202 and r.json()['accepted'] == 3, r.text()[:100])
    ok('daftar menampilkan kendaraan live + kecepatan', until(pg, lambda: 'km/jam' in pg.inner_text('#trkList') and 'Teknisi Uji' in pg.inner_text('#trkList')))
    ok('marker kendaraan tampil di peta', until(pg, lambda: pg.locator('#trkMap .trk-pin').count() >= 2))
    ok('kartu ringkasan: 1 live', pg.inner_text('#trkCounts [data-c=live]').strip() == '1')
    pg.click('#trkList .trk-item'); ok('klik perjalanan membuka detail', until(pg, lambda: pg.locator('#trkDetail').is_visible() and 'Telepon peminjam' in pg.inner_text('#trkDetail')))
    ok('tautan telepon peminjam tel:', pg.locator('#trkDetail a[href^="tel:"]').count() == 1)
    ok('jejak perjalanan digambar', until(pg, lambda: pg.locator('#trkMap path.leaflet-interactive').count() >= 1))
    pg.wait_for_timeout(500); pg.screenshot(path='shots/track-live.png')

    # lokasi dimatikan
    r = api.post(f'{BASE}/api/bookings/{BID}/tracking/events', headers=A, data=json.dumps({'type': 'location_off'})); ok('API lokasi dimatikan', r.status == 200)
    ok('peringatan kritis muncul di admin <= 14 dtk', until(pg, lambda: 'Lokasi dimatikan' in pg.inner_text('#trkAlerts') and pg.locator('#trkAlerts .trk-alert.critical').count() == 1))
    ok('tombol telepon di peringatan', pg.locator('#trkAlerts a[href^="tel:"]').count() == 1)
    ok('lencana sidebar = 1', until(pg, lambda: pg.inner_text('#navTripAlerts').strip() == '1' and pg.locator('#navTripAlerts').is_visible()))
    pg.screenshot(path='shots/track-alert.png')
    pg.click('#trkAlerts [data-act=ack]'); ok('"Saya tangani" mengubah status', until(pg, lambda: 'Ditangani' in pg.inner_text('#trkAlerts')))
    pg.click('#trkAlerts [data-act=resolve]'); pg.wait_for_selector('#trkModal.show')
    pg.click('#trkModalOk'); ok('catatan wajib saat menyelesaikan', pg.locator('#trkNote.is-invalid').count() == 1)
    pg.fill('#trkNote', 'Peminjam dihubungi lewat telepon'); pg.click('#trkModalOk')
    ok('peringatan selesai & hilang', until(pg, lambda: pg.locator('#trkAlerts .trk-alert').count() == 0))
    ok('lencana sidebar hilang', until(pg, lambda: not pg.locator('#navTripAlerts').is_visible()))

    # peringatkan peminjam lewat aplikasi
    pg.click('#trkDetail [data-act=ping]'); pg.wait_for_selector('#trkModal.show'); pg.fill('#trkNote', 'Mohon telepon kantor'); pg.click('#trkModalOk')
    ok('peringatan ke aplikasi terkirim', until(pg, lambda: pg.locator('#trkAlerts .trk-alert').count() >= 1))
    subprocess.run(['php', 'artisan', 'trips:monitor'], cwd=ROOT, capture_output=True)
    r = api.get(f'{BASE}/api/bookings/{BID}/tracking', headers=A).json()
    ok('aplikasi peminjam menerima alarm admin_ping', any(a['type'] == 'admin_ping' for a in r['alarms']), str(r['alarms'])[:120])
    aid = [a['id'] for a in r['alarms'] if a['type'] == 'admin_ping'][0]
    api.post(f'{BASE}/api/bookings/{BID}/tracking/events', headers=A, data=json.dumps({'type': 'alarm_ack', 'alert_id': aid}))
    ok('jawaban peminjam menutup peringatan di admin', until(pg, lambda: pg.locator('#trkAlerts .trk-alert').count() == 0))

    # tiba di tujuan
    r = api.post(f'{BASE}/api/bookings/{BID}/locations', headers=A, data=json.dumps({'points': [pts_(4, -6.2, 106.899, 12), pts_(1, -6.2001, 106.8996, 4)]}))
    ok('API: tiba di tujuan -> should_stop', r.json()['tracking']['should_stop'] is True and r.json()['tracking']['state'] == 'arrived', r.text()[:160])
    ok('admin melihat "Sudah tiba di tujuan"', until(pg, lambda: 'Sudah tiba di tujuan' in pg.inner_text('#trkList') + pg.inner_text('#trkDetail')))
    pg.goto(BASE + '/admin/lacak-kendaraan/riwayat'); pg.wait_for_load_state('networkidle')
    ok('riwayat memuat perjalanan selesai', 'Tiba di tujuan' in pg.inner_text('main') and 'Teknisi Uji' in pg.inner_text('main'))
    pg.screenshot(path='shots/track-riwayat.png')
    pg.goto(BASE + f'/admin/lacak-kendaraan?booking={BID}'); pg.wait_for_load_state('networkidle'); pg.wait_for_timeout(1500)
    ok('fokus lewat ?booking= membuka detail', pg.locator('#trkDetail').is_visible())
    pg.screenshot(path='shots/track-tiba.png')

    # tema gelap & HP
    pg.evaluate("localStorage.setItem('ad-theme','dark')"); pg.reload(); pg.wait_for_load_state('networkidle'); pg.wait_for_timeout(1200); pg.screenshot(path='shots/track-gelap.png')
    m = b.new_context(viewport={'width': 390, 'height': 800}, device_scale_factor=2); m.route('**/*', route); mp = m.new_page(); login(mp)
    mp.goto(BASE + '/admin/lacak-kendaraan'); mp.wait_for_load_state('networkidle'); mp.wait_for_timeout(1200); mp.screenshot(path='shots/track-hp.png', full_page=True)
    ok('layar HP tanpa gulir horizontal', mp.evaluate('document.documentElement.scrollWidth <= window.innerWidth + 1'))
    ok('tidak ada galat JS', not errs, str(errs[:3]))
    b.close()
print(sum(res), '/', len(res), 'lulus')
