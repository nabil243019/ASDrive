"""Alur ASDrive end-to-end: ponsel (API) <-> panel admin (browser).
Tanggal ambil saja -> satu kendaraan satu peminjam -> setujui -> ambil (foto odometer) -> ganti tujuan
-> kembali (foto + QR pos satpam) -> bukti QR di admin -> QR dibuat ulang -> retensi 7 hari -> tanpa kartu/peringatan berhenti."""
from harness import *
from playwright.sync_api import sync_playwright
import datetime, subprocess, json
res=[]
def ok(name,cond,extra=''):
    res.append((name,bool(cond))); print(('PASS' if cond else 'FAIL'),name,extra)
PW=os.environ['UI_ADMIN_PASSWORD']
AP=os.path.join(os.path.dirname(os.path.abspath(__file__)),'..','..','admin-panel')
def tinker(code):
    r=subprocess.run(['php','artisan','tinker','--execute',code],cwd=AP,capture_output=True,text=True)
    return (r.stdout or '').strip().splitlines()[-1] if r.stdout.strip() else r.stderr[-300:]
def qr_token(): return tinker('echo App\\Support\\Settings::returnQrToken();')
today=datetime.date.today().isoformat(); tomorrow=(datetime.date.today()+datetime.timedelta(days=1)).isoformat()

t1=Api('teknisi.uji@example.test',PW); t2=Api('teknisi.dua@example.test',PW)
ok('login teknisi via API', t1.login_status==200 and t2.login_status==200, f'{t1.login_status}/{t2.login_status}')

# --- kendaraan: semua hijau di awal
ov=t1.get('/vehicles/overview').json()['data']
ok('overview: 3 kendaraan, semua tersedia', len(ov)==3 and all(v['is_available'] for v in ov), str([(v['license_plate'],v['is_available']) for v in ov]))
car=next(v for v in ov if 'Avanza' in (v.get('model') or '') or 'Avanza' in (v.get('name') or ''))
vid=car['id']

# --- tujuan yang sering dipakai: kosong dulu
ok('tujuan sering dipakai kosong di awal', t1.get('/destinations/frequent').json()['data']==[])

# --- pesan: hanya tanggal ambil
payload={'vehicle_id':vid,'pickup_date':today,'destination':'PT Mitra Sejahtera, Bogor','purpose':'Instalasi jaringan','dest_lat':-6.595,'dest_lng':106.816}
r=t1.post('/bookings',json=payload); bk=r.json().get('data',{})
ok('buat peminjaman hanya dengan tanggal ambil', r.status_code==201 and bk.get('pickup_date')==today, f"{r.status_code} {r.text[:120]}")
bid=bk.get('id')
r=t1.post('/bookings',json={**payload,'pickup_at':tomorrow+' 08:00','return_at':tomorrow+' 12:00','pickup_date':None}); ok('tanpa pickup_date ditolak 422', r.status_code==422 and 'pickup_date' in r.json().get('errors',{}), str(r.status_code))
r=t1.post('/bookings',json={**payload,'pickup_date':'2020-01-01'}); ok('tanggal lampau ditolak 422', r.status_code==422, str(r.status_code))

# --- orang lain tak bisa memesan mobil yang sama
r=t2.post('/bookings',json={**payload,'destination':'Bandung','dest_lat':-6.9,'dest_lng':107.6})
ok('peminjam lain ditolak 409 schedule_conflict', r.status_code==409 and r.json().get('code')=='schedule_conflict', f"{r.status_code} {r.json().get('message')}")
ov=t2.get('/vehicles/overview').json()['data']; c=next(v for v in ov if v['id']==vid)
ok('overview untuk peminjam lain: merah + nama peminjam + tanggal', (not c['is_available']) and c['current_booking']['user']=='Teknisi Uji' and c['current_booking']['since_date']==today and c['current_booking']['is_mine'] is False, json.dumps(c['current_booking'],ensure_ascii=False)[:200])
ov1=t1.get('/vehicles/overview').json()['data']; ok('overview untuk pemilik: is_mine true', next(v for v in ov1 if v['id']==vid)['current_booking']['is_mine'] is True)
ok('kendaraan lain tetap hijau', sum(1 for v in ov if v['is_available'])==2)

# --- belum waktunya ambil: pesanan untuk besok tak bisa diambil hari ini
other=next(v for v in ov if v['is_available'])['id']
r=t2.post('/bookings',json={**payload,'vehicle_id':other,'pickup_date':tomorrow,'destination':'Depok','dest_lat':-6.4,'dest_lng':106.8}); early=r.json().get('data',{}).get('id')
ok('pesan untuk besok pada mobil lain', r.status_code==201, str(r.status_code))

# --- admin setujui lewat browser
with sync_playwright() as p:
    b=p.chromium.launch(); ctx=b.new_context(viewport={'width':1440,'height':900}); ctx.route('**/*',route); pg=ctx.new_page(); auto_confirm(pg)
    errs=[]; pg.on('pageerror',lambda e:errs.append(str(e)))
    login(pg)
    pg.goto(f'{BASE}/admin/peminjaman/{bid}'); pg.wait_for_load_state('networkidle')
    with pg.expect_navigation(): pg.click('button:has-text("Setujui")')
    ok('admin menyetujui', 'disetujui' in pg.inner_text('main').lower())

    pg.goto(f'{BASE}/admin/peminjaman/{early}'); pg.wait_for_load_state('networkidle')
    with pg.expect_navigation(): pg.click('button:has-text("Setujui")')
    r=t2.post(f'/bookings/{early}/checkout',files={'odometer_photo':('o.jpg',jpeg(7),'image/jpeg')}); ok('belum tanggal ambil: pengambilan ditolak', r.status_code==422 and 'belum dapat diambil' in r.text.lower(), r.text[:140])
    r=t2.post(f'/bookings/{early}/cancel',json={'reason':'uji'}); ok('peminjam membatalkan pesanan yang belum diambil', r.status_code==200, f'{r.status_code} {r.text[:100]}')

    # --- ambil: foto odometer wajib
    r=t1.post(f'/bookings/{bid}/checkout'); ok('pengambilan tanpa foto ditolak 422', r.status_code==422 and 'odometer_photo' in r.json().get('errors',{}), str(r.status_code))
    r=t1.post(f'/bookings/{bid}/checkout',files={'odometer_photo':('o.jpg',jpeg(1),'image/jpeg')}); ok('pengambilan dengan foto odometer', r.status_code in (200,201), f'{r.status_code} {r.text[:150]}')
    ov=t2.get('/vehicles/overview').json()['data']; c=next(v for v in ov if v['id']==vid)
    ok('overview: status "dipakai" + sejak tanggal ambil', c['unavailable_reason']=='in_use' and c['current_booking']['status']=='in_use' and c['current_booking']['since_date'], json.dumps(c['current_booking'],ensure_ascii=False)[:200])

    # --- ganti tujuan di tengah perjalanan
    r=t2.post(f'/bookings/{bid}/destination',json={'destination':'X','dest_lat':-6.2,'dest_lng':106.8}); ok('peminjam lain tak boleh ganti tujuan', r.status_code in (403,404), str(r.status_code))
    r=t1.post(f'/bookings/{bid}/destination',json={'destination':'Kantor Cabang Depok','dest_lat':-6.40,'dest_lng':106.82,'start_lat':-6.5874,'start_lng':106.7986}); 
    ok('ganti tujuan tanpa alasan (opsional)', r.status_code==200, f'{r.status_code} {r.text[:160]}')
    r=t1.post(f'/bookings/{bid}/destination',json={'destination':'Kantor Cabang Bekasi','dest_lat':-6.24,'dest_lng':107.0,'start_lat':-6.40,'start_lng':106.82,'reason':'Klien pindah lokasi'}); ok('ganti tujuan dengan alasan', r.status_code==200, f'{r.status_code}')
    r=t1.post(f'/bookings/{bid}/destination',json={'destination':'Y','dest_lat':-6.24,'dest_lng':107.0,'reason':'x'*300}); ok('alasan >255 karakter ditolak', r.status_code==422 and 'reason' in r.json().get('errors',{}))
    r=t1.get(f'/bookings/{bid}').json().get('data',{}); ok('tujuan terbaru tersimpan', 'Bekasi' in (r.get('destination') or ''), r.get('destination'))
    fr=t1.get('/destinations/frequent').json()['data']; ok('tujuan sering dipakai memuat tujuan pesanan awal', any('Mitra Sejahtera' in f['name'] for f in fr), str([f['name'] for f in fr]))
    if fr:
        fid=fr[0]['id']; d=t1.delete(f'/destinations/frequent/{fid}'); ok('hapus tujuan dari daftar', d.status_code==200 and all(f['id']!=fid for f in t1.get('/destinations/frequent').json()['data']))

    # admin melihat riwayat ganti tujuan
    pg.goto(f'{BASE}/admin/peminjaman/{bid}'); pg.wait_for_load_state('networkidle'); txt=pg.inner_text('main')
    ok('admin: riwayat ganti tujuan tampil (lama→baru + alasan)', 'Kantor Cabang Depok' in txt and 'Kantor Cabang Bekasi' in txt and 'Klien pindah lokasi' in txt)
    ok('admin: belum dikembalikan', 'belum dikembalikan' in txt.lower())
    pg.screenshot(path='./shots/e2e_asdrive_berjalan.png',full_page=True)

    # --- kembali: foto + QR wajib
    r=t1.post(f'/bookings/{bid}/checkin',files={'odometer_photo':('o2.jpg',jpeg(2),'image/jpeg')}); ok('kembali tanpa QR ditolak (422 qr_token)', r.status_code==422 and 'qr_token' in r.json().get('errors',{}), str(r.status_code))
    r=t1.post(f'/bookings/{bid}/checkin',files={'odometer_photo':('o2.jpg',jpeg(2),'image/jpeg')},data={'qr_token':'ASDRIVE-KEMBALI:salah'}); ok('QR salah ditolak dengan pesan Indonesia', r.status_code==422 and 'pos satpam' in json.dumps(r.json(),ensure_ascii=False), r.text[:160])
    r=t1.post(f'/bookings/{bid}/checkin',data={'qr_token':'ASDRIVE-KEMBALI:'+qr_token()}); ok('kembali tanpa foto ditolak (odometer_photo)', r.status_code==422 and 'odometer_photo' in r.json().get('errors',{}), str(r.status_code))
    ov=t2.get('/vehicles/overview').json()['data']; ok('setelah percobaan gagal, mobil masih merah', not next(v for v in ov if v['id']==vid)['is_available'])
    tok=qr_token()
    r=t1.post(f'/bookings/{bid}/checkin',files={'odometer_photo':('o2.jpg',jpeg(3),'image/jpeg')},data={'qr_token':'ASDRIVE-KEMBALI:'+tok,'lat':-6.5874,'lng':106.7986})
    ok('kembali dengan foto + QR benar', r.status_code==201 and r.json().get('booking',{}).get('checkin',{}).get('qr_verified') is True, f'{r.status_code} {r.text[:160]}')
    ov=t2.get('/vehicles/overview').json()['data']; ok('setelah kembali, mobil hijau lagi', next(v for v in ov if v['id']==vid)['is_available'])
    r=t2.post('/bookings',json={**payload,'destination':'Bandung','dest_lat':-6.9,'dest_lng':107.6}); ok('peminjam lain kini bisa memesan', r.status_code==201, str(r.status_code))

    # --- bukti QR di admin
    pg.goto(f'{BASE}/admin/peminjaman/{bid}'); pg.wait_for_load_state('networkidle'); txt=pg.inner_text('main')
    ok('admin: "QR pos satpam terpindai" + di kantor', 'QR pos satpam terpindai' in txt and 'Di kantor' in txt)
    pg.screenshot(path='./shots/e2e_asdrive_selesai.png',full_page=True)

    # --- halaman QR admin
    pg.goto(f'{BASE}/admin/qr-pengembalian'); pg.wait_for_load_state('networkidle')
    ok('halaman QR memuat gambar QR (svg)', pg.locator('#qrBox svg').count()==1, pg.inner_text('#qrBox')[:80])
    ok('menu "QR Pengembalian" ada di sidebar', pg.locator('a:has-text("QR Pengembalian")').count()>0)
    pg.screenshot(path='./shots/e2e_qr_pengembalian.png')
    raw=ctx.new_page(); raw.on('dialog',lambda d:(errs.append('DIALOG BAWAAN PERAMBAN: '+d.message),d.dismiss()))
    raw.goto(f'{BASE}/admin/qr-pengembalian'); raw.wait_for_load_state('networkidle')
    raw.click('button:has-text("Buat Ulang Kode QR")'); raw.wait_for_selector('.ad-dlg',timeout=4000)
    raw.screenshot(path='./shots/e2e_qr_konfirmasi.png')
    ok('konfirmasi buat ulang memakai dialog ASDrive (bukan bawaan peramban)', raw.locator('.ad-dlg').count()==1 and 'QR' in raw.inner_text('.ad-dlg'))
    raw.click('.ad-dlg [data-no]'); raw.wait_for_timeout(300); ok('Batal: kode QR tidak berubah', qr_token()==tok)
    raw.click('button:has-text("Buat Ulang Kode QR")'); raw.wait_for_selector('.ad-dlg'); raw.click('.ad-dlg [data-yes]'); raw.wait_for_load_state('networkidle'); raw.wait_for_timeout(500)
    ok('QR lama berhenti berlaku setelah dibuat ulang', qr_token()!=tok)

    # --- peminjaman ke-3 untuk uji QR lama
    # --- dasbor & lacak: tanpa kartu "Sedang berhenti"/"Peringatan terbuka"
    pg.goto(f'{BASE}/admin'); pg.wait_for_load_state('networkidle'); dash=pg.inner_text('main')
    ok('dasbor tanpa kartu "Sedang berhenti" & "Peringatan terbuka"', 'Sedang berhenti' not in dash and 'Peringatan terbuka' not in dash)
    pg.goto(f'{BASE}/admin/lacak-kendaraan'); pg.wait_for_load_state('networkidle'); trk=pg.inner_text('main')
    ok('Lacak Kendaraan tanpa kartu "Sedang berhenti" & "Peringatan terbuka"', 'Sedang berhenti' not in trk and 'Peringatan terbuka' not in trk)
    ok('Lacak Kendaraan tanpa pengingat/berhenti lama', 'berhenti terlalu lama' not in trk.lower() and 'pengingat' not in trk.lower())
    pg.screenshot(path='./shots/e2e_lacak_baru.png')

    # --- retensi 7 hari: foto & jejak dihapus, ringkasan tetap
    tinker(f"DB::table('bookings')->where('id',{bid})->update(['finished_at'=>now()->subDays(9),'updated_at'=>now()->subDays(9)]); echo 'ok';")
    before=tinker(f"echo DB::table('vehicle_photos')->where('booking_id',{bid})->count();")
    out=subprocess.run(['php','artisan','asdrive:bersihkan-riwayat'],cwd=AP,capture_output=True,text=True).stdout
    after=tinker(f"echo DB::table('vehicle_photos')->where('booking_id',{bid})->count();")
    ok('retensi: foto odometer dihapus setelah 7 hari', before.isdigit() and int(before)>0 and after=='0', f'{before}->{after} | {out.strip()[:120]}')
    pg.goto(f'{BASE}/admin/peminjaman/{bid}'); pg.wait_for_load_state('networkidle'); txt=pg.inner_text('main')
    ok('admin: ringkasan tetap + keterangan detail dihapus', 'Detail lama sudah dihapus' in txt and 'Kantor Cabang Bekasi' in txt and 'QR pos satpam terpindai' in txt)
    pg.screenshot(path='./shots/e2e_retensi.png',full_page=True)
    t=t1.get(f'/bookings/{bid}').json().get('data',{}); ok('API: penanda detail_purged', t.get('detail_purged') in (True,1) or t.get('detail_purged_at'), str({k:v for k,v in t.items() if 'purge' in k}))
    ok('tanpa galat JS', not errs, str(errs)); b.close()
print(sum(1 for _,c in res if c),'/',len(res),'lulus')
sys.exit(0 if all(c for _,c in res) else 1)
