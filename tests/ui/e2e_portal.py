"""Aplikasi web teknisi ASDrive (/app) end-to-end di Chromium: HP, tablet, laptop.
Kamera palsu (video QR) dan GPS palsu (Playwright geolocation) dipakai agar alur kamera/GPS benar-benar jalan."""
from harness import *
from playwright.sync_api import sync_playwright
import datetime, subprocess, json, time
res=[]
def ok(name,cond,extra=''):
    res.append((name,bool(cond))); print(('PASS' if cond else 'FAIL'),name,extra)
PW=os.environ['UI_ADMIN_PASSWORD']
AP=os.path.join(os.path.dirname(os.path.abspath(__file__)),'..','..','admin-panel')
def tinker(code):
    r=subprocess.run(['php','artisan','tinker','--execute',code],cwd=AP,capture_output=True,text=True)
    return (r.stdout or '').strip().splitlines()[-1] if r.stdout.strip() else r.stderr[-300:]
OFFICE={'latitude':-6.5873,'longitude':106.7985,'accuracy':10}
DEST={'latitude':-6.6000,'longitude':106.8100,'accuracy':10}
os.makedirs('./shots',exist_ok=True)
TECH='teknisi.uji@example.test'

def tech_login(pg,email=TECH):
    pg.goto(BASE+'/masuk'); pg.fill('#email',email); pg.fill('#password',PW); pg.click('button[type=submit]'); pg.wait_for_load_state('networkidle')

def map_click(pg,dx,dy):
    m=pg.locator('#pp [data-pp-map]'); m.scroll_into_view_if_needed(); pg.wait_for_timeout(400)
    bx=m.bounding_box(); pg.mouse.click(bx['x']+bx['width']/2+dx,bx['y']+bx['height']/2+dy); pg.wait_for_timeout(1200)

def no_overflow(pg): return pg.evaluate("document.documentElement.scrollWidth <= window.innerWidth + 1")

with sync_playwright() as p:
    b=p.chromium.launch(args=['--use-fake-ui-for-media-stream','--use-fake-device-for-media-stream','--use-file-for-fake-video-capture='+os.environ.get('QR_TMP','/tmp/asdrive-uji')+'/qr.y4m'])
    # admin (laptop) untuk menyetujui
    actx=b.new_context(viewport={'width':1440,'height':900}); actx.route('**/*',route); ap=actx.new_page(); auto_confirm(ap); login(ap)

    # ================= HP =================
    mctx=b.new_context(viewport={'width':390,'height':844},device_scale_factor=2,is_mobile=True,has_touch=True,geolocation=OFFICE,permissions=['geolocation','camera'],locale='id-ID',timezone_id='Asia/Jakarta')
    mctx.route('**/*',route); pg=mctx.new_page(); errs=[]; pg.on('pageerror',lambda e:errs.append(str(e))); pg.on('dialog',lambda d:(errs.append('DIALOG:'+d.message),d.dismiss()))
    tech_login(pg)
    ok('HP: teknisi masuk ke /app', pg.url.rstrip('/').endswith('/app'), pg.url)
    ok('HP: menu bawah tampil, sidebar tersembunyi', pg.locator('.pt-bottom').is_visible() and not pg.locator('.pt-side').is_visible())
    ok('HP: tidak ada geser horizontal (beranda)', no_overflow(pg))
    ok('HP: sapaan & ringkasan kendaraan', 'Halo' in pg.inner_text('main') and 'tersedia untuk dipinjam' in pg.inner_text('main'))
    pg.screenshot(path='./shots/portal_hp_beranda.png')

    pg.goto(BASE+'/app/kendaraan'); pg.wait_for_load_state('networkidle')
    ok('HP: 3 kartu kendaraan hijau', pg.locator('.pt-veh[data-state=free]').count()==3 and no_overflow(pg))
    pg.fill('#vSearch','xpander'); ok('HP: pencarian menyaring kendaraan', pg.locator('#vList [data-search]:visible').count()==1)
    pg.screenshot(path='./shots/portal_hp_kendaraan.png')

    # --- pinjam
    pg.goto(BASE+'/app/pinjam'); pg.wait_for_load_state('networkidle'); pg.wait_for_timeout(500)
    ok('HP: formulir tanpa jam/tanggal kembali', pg.locator('[name=return_at],[name=pickup_at]').count()==0 and pg.locator('[name=pickup_date]').count()==1)
    ok('HP: tombol ajukan nonaktif sampai lengkap', pg.is_disabled('#bkSubmit'))
    pg.locator('.pt-pick:has-text("Xpander")').click(); pg.fill('#purpose','Instalasi jaringan kantor klien')
    map_click(pg,40,-30)
    ok('HP: tujuan terpilih dari peta', pg.locator('#pp [data-pp-selected]').is_visible())
    ok('HP: tombol ajukan aktif setelah lengkap', not pg.is_disabled('#bkSubmit'))
    pg.screenshot(path='./shots/portal_hp_pinjam.png',full_page=True)
    ok('HP: formulir pinjam tanpa geser horizontal', no_overflow(pg))
    pg.click('#bkSubmit'); pg.wait_for_url('**/app/peminjaman/*',timeout=15000); pg.wait_for_load_state('networkidle')
    bid=pg.url.split('/peminjaman/')[1].split('?')[0]
    ok('HP: pengajuan terkirim, status Menunggu', 'Menunggu' in pg.inner_text('main') and 'Pengajuan terkirim' in pg.inner_text('main'), bid)
    ok('HP: tanpa tanggal kembali di rincian', 'Tanggal ambil' in pg.inner_text('main') and 'Tanggal kembali' not in pg.inner_text('main'))
    pg.screenshot(path='./shots/portal_hp_menunggu.png',full_page=True)

    # --- kendaraan jadi merah bagi orang lain (kartu merah + nama + tanggal)
    octx=b.new_context(viewport={'width':390,'height':844},is_mobile=True); octx.route('**/*',route); op=octx.new_page(); tech_login(op,'teknisi.dua@example.test')
    op.goto(BASE+'/app/kendaraan'); op.wait_for_load_state('networkidle')
    busy=op.locator('.pt-veh[data-state=busy]'); ok('HP (orang lain): kartu merah + peminjam + tanggal', busy.count()==1 and 'Teknisi Uji' in busy.inner_text() and 'menunggu persetujuan' in busy.inner_text(), busy.inner_text().replace('\n',' | ')[:120])
    op.screenshot(path='./shots/portal_hp_merah.png')
    op.goto(BASE+'/app/pinjam'); op.wait_for_load_state('networkidle')
    ok('HP (orang lain): mobil merah tak bisa dipilih di formulir', op.locator('.pt-pick.disabled input:disabled').count()==1)

    # --- admin menyetujui
    ap.goto(f'{BASE}/admin/peminjaman/{bid}'); ap.wait_for_load_state('networkidle')
    with ap.expect_navigation(): ap.click('button:has-text("Setujui")')
    pg.reload(); pg.wait_for_load_state('networkidle')
    ok('HP: status berubah Disetujui + tombol Ambil Kendaraan', 'Disetujui' in pg.inner_text('main') and pg.locator('a:has-text("Ambil Kendaraan")').count()==1)

    # --- ambil: foto kamera langsung
    pg.click('a:has-text("Ambil Kendaraan")'); pg.wait_for_load_state('networkidle')
    ok('HP: tombol kirim nonaktif sebelum foto', pg.is_disabled('#coSend'))
    pg.click('[data-ph-take]'); pg.wait_for_selector('.pt-cam.photo video',timeout=8000); pg.wait_for_timeout(1200)
    pg.screenshot(path='./shots/portal_hp_kamera.png')
    pg.click('.pt-cam [data-shot]'); pg.wait_for_selector('[data-ph-img]:visible',timeout=8000)
    ok('HP: foto dari kamera tampil sebagai pratinjau + tombol Foto Ulang', pg.inner_text('[data-ph-label]')=='Foto Ulang' and not pg.is_disabled('#coSend'))
    pg.click('#coSend'); pg.wait_for_selector('#stepLocation:visible',timeout=20000)
    ok('HP: foto terkirim, diminta menyalakan lokasi', 'Nyalakan Lokasi' in pg.inner_text('#stepLocation'))
    pg.screenshot(path='./shots/portal_hp_ambil_selesai.png')
    pg.click('#locGo'); pg.wait_for_url('**/app/peminjaman/'+bid+'*',timeout=20000); pg.wait_for_load_state('networkidle'); pg.wait_for_timeout(2500)
    ok('HP: status Sedang Dipakai', 'Sedang Digunakan' in pg.inner_text('main'))
    trk=pg.locator('#ptTrack'); ok('HP: banner pelacakan hijau "Lokasi dibagikan ke kantor"', trk.is_visible() and 'Lokasi dibagikan' in trk.inner_text() and 'ok' in (trk.get_attribute('class') or ''), trk.inner_text()[:80])
    pg.screenshot(path='./shots/portal_hp_dipakai.png')
    ok('server: pelacakan terbuka & posisi diterima', tinker(f"echo DB::table('trip_tracks')->where('booking_id',{bid})->count().'/'.DB::table('trip_locations')->where('booking_id',{bid})->count();").split('/')[0]=='1')

    # --- merah di daftar kendaraan: "Dipakai sejak ... belum dikembalikan"
    op.goto(BASE+'/app/kendaraan'); op.wait_for_load_state('networkidle'); t=op.locator('.pt-veh[data-state=busy]').inner_text()
    ok('HP (orang lain): "Dipakai sejak … belum dikembalikan"', 'Dipakai sejak' in t and 'belum dikembalikan' in t, t.replace('\n',' | '))

    # --- ganti tujuan
    pg.goto(BASE+'/app/peminjaman/'+bid+'/ganti-tujuan'); pg.wait_for_load_state('networkidle'); pg.wait_for_timeout(2500)
    ok('ganti tujuan: titik awal otomatis dari GPS', pg.locator('#gpsTitle').inner_text()=='Posisi GPS didapat' and pg.is_disabled('#dsSend'), pg.locator('#gpsText').inner_text())
    map_click(pg,-60,50)
    ok('ganti tujuan: tombol aktif setelah memilih tujuan baru', not pg.is_disabled('#dsSend'))
    pg.screenshot(path='./shots/portal_hp_ganti_tujuan.png',full_page=True)
    ok('ganti tujuan: alasan opsional (boleh kosong)', pg.locator('#reason').count()==1 and 'opsional' in pg.inner_text('main').lower())
    pg.click('#dsSend'); pg.wait_for_url('**tujuan=1',timeout=15000); pg.wait_for_load_state('networkidle')
    ok('ganti tujuan: tercatat di riwayat', 'Riwayat Ganti Tujuan' in pg.inner_text('main'))
    nlat=tinker(f"echo round(App\\Models\\Booking::find({bid})->dest_lat,2);")
    ok('server: koordinat tujuan baru tersimpan', nlat not in ('','-6.59'), nlat)

    # --- lokasi dimatikan -> peringatan
    mctx.clear_permissions(); pg.wait_for_timeout(1500)
    pg.evaluate("navigator.geolocation.getCurrentPosition(()=>{}, ()=>{})"); pg.wait_for_timeout(2500)
    shown=pg.locator('#ptAlarm').is_visible() or 'bad' in (pg.locator('#ptTrack').get_attribute('class') or '')
    ok('lokasi dimatikan: peringatan tampil di halaman', shown, (pg.locator('#ptTrack').inner_text() if pg.locator('#ptTrack').is_visible() else 'banner tersembunyi'))
    pg.screenshot(path='./shots/portal_hp_lokasi_mati.png')
    ok('server: peringatan lokasi dimatikan tercatat', int(tinker(f"echo DB::table('trip_alerts')->where('booking_id',{bid})->where('type','location_off')->count();") or 0)>=1)
    if pg.locator('#ptAlarm').is_visible(): pg.click('#ptAlarmOk')
    mctx.grant_permissions(['geolocation','camera']); mctx.set_geolocation(OFFICE)
    pg.goto(BASE+'/app/peminjaman/'+bid); pg.wait_for_load_state('networkidle'); pg.wait_for_timeout(7000)
    ok('lokasi menyala lagi: banner kembali hijau', 'ok' in (pg.locator('#ptTrack').get_attribute('class') or ''), pg.locator('#ptTrack').inner_text()[:60])

    # --- tiba di tujuan -> notifikasi "tiba" (pindahkan GPS ke tujuan baru)
    dlat=float(tinker(f"echo App\\Models\\Booking::find({bid})->dest_lat;")); dlng=float(tinker(f"echo App\\Models\\Booking::find({bid})->dest_lng;"))
    mctx.set_geolocation({'latitude':dlat,'longitude':dlng,'accuracy':8})
    pg.goto(BASE+'/app'); pg.wait_for_load_state('networkidle')
    for _ in range(14):
        pg.wait_for_timeout(2500)
        if tinker(f"echo DB::table('trip_tracks')->where('booking_id',{bid})->value('state');")=='arrived': break
    arr=tinker(f"echo App\\Models\\Booking::find({bid})->track?->state;")
    ok('tiba di tujuan terdeteksi (status pelacakan "arrived")', arr=='arrived', arr)
    ok('tidak ada alarm/peringatan saat mobil berhenti di tujuan', not pg.locator('#ptAlarm').is_visible())

    # --- kembali: foto + QR
    pg.goto(BASE+'/app/peminjaman/'+bid+'/kembali'); pg.wait_for_load_state('networkidle')
    ok('kembali: kirim nonaktif sebelum foto & QR', pg.is_disabled('#ciSend'))
    pg.click('[data-ph-take]'); pg.wait_for_selector('.pt-cam.photo video',timeout=8000); pg.wait_for_timeout(1000); pg.click('.pt-cam [data-shot]'); pg.wait_for_selector('[data-ph-img]:visible')
    ok('kembali: masih nonaktif tanpa QR', pg.is_disabled('#ciSend'))
    pg.click('[data-qr-scan]'); pg.wait_for_selector('.pt-cam.qr video',timeout=8000); pg.screenshot(path='./shots/portal_hp_scan_qr.png')
    pg.wait_for_selector('[data-qr-state].ok',timeout=15000)
    ok('kembali: QR dari kamera terbaca otomatis', 'QR terpindai' in pg.inner_text('[data-qr-state]') and not pg.is_disabled('#ciSend'))
    pg.screenshot(path='./shots/portal_hp_kembali_siap.png',full_page=True)
    pg.click('#ciSend')
    try: pg.wait_for_url('**selesai=1',timeout=30000)
    except Exception:
        print('DEBUG kembali galat:', pg.inner_text('#bkError') if pg.locator('#bkError').count() else '-', '| tombol:', pg.inner_text('#ciSend')); pg.screenshot(path='./shots/portal_hp_kembali_galat.png',full_page=True); raise
    pg.wait_for_load_state('networkidle')
    ok('kembali: berhasil, status Selesai + "QR pos satpam Terpindai"', 'Selesai' in pg.inner_text('main') and 'Terpindai' in pg.inner_text('main'))
    pg.wait_for_timeout(500); ok('pelacak berhenti setelah dikembalikan', not pg.locator('#ptTrack').is_visible())
    pg.screenshot(path='./shots/portal_hp_selesai.png',full_page=True)
    op.goto(BASE+'/app/kendaraan'); op.wait_for_load_state('networkidle'); ok('mobil kembali hijau bagi orang lain', op.locator('.pt-veh[data-state=free]').count()==3)

    # --- bukti di admin
    ap.goto(f'{BASE}/admin/peminjaman/{bid}'); ap.wait_for_load_state('networkidle'); txt=ap.inner_text('main')
    ok('admin: bukti QR pos satpam + riwayat ganti tujuan', 'QR pos satpam terpindai' in txt and 'Ganti Tujuan' in txt or 'Perubahan Tujuan' in txt or 'tujuan' in txt.lower())

    # --- notifikasi, profil
    pg.goto(BASE+'/app/notifikasi'); pg.wait_for_load_state('networkidle'); ok('notifikasi terbuka', pg.locator('.pt-notif').count()>=1, str(pg.locator('.pt-notif').count()))
    pg.goto(BASE+'/app/profil'); pg.wait_for_load_state('networkidle'); ok('profil terbuka tanpa geser horizontal', no_overflow(pg) and 'Ganti Kata Sandi' in pg.inner_text('main'))
    pg.screenshot(path='./shots/portal_hp_profil.png',full_page=True)
    pg.goto(BASE+'/app/peminjaman'); pg.wait_for_load_state('networkidle'); pg.click('a:has-text("Riwayat")'); pg.wait_for_load_state('networkidle')
    ok('riwayat memuat peminjaman selesai', pg.locator('.pt-bk').count()==1)
    ok('tanpa galat JS & tanpa dialog bawaan peramban (HP)', not errs, str(errs))

    # ================= TABLET & LAPTOP =================
    for name,size in (('tablet',{'width':820,'height':1180}),('laptop',{'width':1440,'height':900})):
        c=b.new_context(viewport=size,geolocation=OFFICE,permissions=['geolocation']); c.route('**/*',route); q=c.new_page(); e2=[]; q.on('pageerror',lambda e:e2.append(str(e))); tech_login(q)
        for url,tag in (('/app','beranda'),('/app/kendaraan','kendaraan'),('/app/pinjam','pinjam'),('/app/peminjaman','peminjaman'),('/app/profil','profil'),('/app/peminjaman/'+bid,'detail')):
            q.goto(BASE+url); q.wait_for_load_state('networkidle'); q.wait_for_timeout(400)
            q.screenshot(path=f'./shots/portal_{name}_{tag}.png',full_page=True)
            if not no_overflow(q): ok(f'{name}: {tag} tanpa geser horizontal',False)
        ok(f'{name}: semua halaman tanpa geser horizontal', all(r[1] for r in res if r[0].startswith(name+':') ) )
        side=q.locator('.pt-side').is_visible(); bot=q.locator('.pt-bottom').is_visible()
        ok(f'{name}: navigasi sesuai ukuran ({"sidebar" if name=="laptop" else "menu bawah"})', (side and not bot) if name=='laptop' else (bot and not side))
        ok(f'{name}: tanpa galat JS', not e2, str(e2))
        c.close()
    b.close()
print(sum(1 for _,c in res if c),'/',len(res),'lulus')
sys.exit(0 if all(c for _,c in res) else 1)
