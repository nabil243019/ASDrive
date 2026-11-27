"""Alur admin ASDrive: peminjaman hanya tanggal ambil, kartu hijau/merah, satu kendaraan satu peminjam aktif,
setujui/tolak/ubah tanggal/ganti kendaraan, kendaraan, pengguna, pengaturan, ekspor Excel."""
from harness import *
from playwright.sync_api import sync_playwright
import datetime, zipfile
res=[]; LAST={}
def ok(name,cond,extra=''):
    res.append((name,bool(cond))); print(('PASS' if cond else 'FAIL'),name,extra)
d=datetime.date.today()+datetime.timedelta(days=3)
with sync_playwright() as p:
    b=p.chromium.launch(); ctx=b.new_context(viewport={'width':1440,'height':900},accept_downloads=True); ctx.route('**/*',route); pg=ctx.new_page()
    auto_confirm(pg)
    errs=[]; pg.on('pageerror',lambda e:errs.append(str(e)))
    login(pg)
    def flash():
        pg.wait_for_load_state('networkidle'); return ' | '.join(pg.eval_on_selector_all('.alert','els=>els.map(e=>e.innerText.trim().replace(/\\s+/g," "))'))
    def book(vehicle_idx=1,tag='X',user_idx=1,date=d):
        pg.goto(BASE+'/admin/peminjaman/buat'); pg.wait_for_load_state('networkidle')
        pg.select_option('[name=user_id]',index=user_idx)
        opts=pg.eval_on_selector_all('[name=vehicle_id] option','els=>els.map(e=>({v:e.value,dis:e.disabled,t:e.textContent.trim()}))')
        free=[o for o in opts if o['v'] and not o['dis']]
        if not free: return 'TIDAK ADA KENDARAAN HIJAU'
        pick=free[min(vehicle_idx-1,len(free)-1)]; LAST['plate']=pick['t'].split('—')[-1].strip(); pg.select_option('[name=vehicle_id]',value=pick['v'])
        pg.evaluate(f"document.querySelector('[name=pickup_date]')._flatpickr.setDate('{date:%Y-%m-%d}',true)")
        pg.fill('[name=destination]','Klien '+tag); pg.fill('[name=purpose]','Instalasi jaringan '+tag)
        pg.wait_for_timeout(500)
        if pg.is_disabled('#submit-btn'): return 'TOMBOL NONAKTIF: '+pg.inner_text('#availability-box')
        pg.click('#submit-btn'); return flash()

    # 1. formulir: tanpa jam & tanpa tanggal kembali
    pg.goto(BASE+'/admin/peminjaman/buat'); pg.wait_for_load_state('networkidle')
    ok('formulir tanpa kolom jam/tanggal kembali', pg.locator('[name=return_at]').count()==0 and pg.locator('[name=pickup_at]').count()==0 and pg.locator('[name=pickup_date]').count()==1)
    ok('kolom tanggal ambil tidak memuat jam', pg.eval_on_selector('[name=pickup_date]','e=>e._flatpickr && !e._flatpickr.config.enableTime'))
    opts=pg.eval_on_selector_all('[name=vehicle_id] option','els=>els.map(e=>e.textContent.trim())')
    ok('dropdown kendaraan: merek, model, plat + penanda hijau', any('🟢' in o and 'Toyota' in o and 'Avanza' in o and 'B 1001 UJI' in o for o in opts), str(opts))
    pg.screenshot(path='./shots/e2e_form_baru.png')

    # 2. buat peminjaman -> kendaraan itu jadi merah (menahan sampai dikembalikan)
    m=book(1,'A'); ok('buat peminjaman (tanggal saja)',('berhasil' in m.lower() or 'dibuat' in m.lower() or 'diajukan' in m.lower()) and 'NONAKTIF' not in m, m[:100]+' '+pg.url[-20:])
    show=pg.url
    pg.goto(BASE+'/admin/peminjaman/buat'); pg.wait_for_load_state('networkidle')
    opts=pg.eval_on_selector_all('[name=vehicle_id] option','els=>els.map(e=>({dis:e.disabled,t:e.textContent.trim(),n:e.dataset.note||""}))')
    red=[o for o in opts if o['dis']]
    ok('kendaraan yang dipesan berubah merah & nonaktif di dropdown', len(red)==1 and '🔴' in red[0]['t'] and LAST['plate'] in red[0]['t'], str(red))
    ok('keterangan merah menyebut peminjam & tanggal', 'Teknisi' in red[0]['n'] and f'{d.day}' in red[0]['n'], red[0]['n'])
    pg.select_option('[name=user_id]',index=1); pg.evaluate("v=>{const s=document.querySelector('[name=vehicle_id]');s.querySelector('option[data-available=\"0\"]').disabled=false;s.value=s.querySelector('option[data-available=\"0\"]').value;s.dispatchEvent(new Event('change'))}",None)
    pg.wait_for_timeout(300)
    ok('memilih mobil merah: tombol ajukan mati + alasan tampil', pg.is_disabled('#submit-btn') and 'Teknisi' in pg.inner_text('#availability-box'), pg.inner_text('#availability-box')[:120])

    # 3. server tetap menolak walau formulir dibobol (kunci di server)
    pg.fill('[name=destination]','Dibobol'); pg.fill('[name=purpose]','Uji bobol')
    pg.evaluate(f"document.querySelector('[name=pickup_date]')._flatpickr.setDate('{d:%Y-%m-%d}',true)")
    pg.evaluate("document.getElementById('submit-btn').disabled=false")
    pg.click('#submit-btn'); m=flash()
    ok('server menolak mobil yang sedang dipesan', any(k in m.lower() for k in ['sudah dipesan','sudah diajukan','sedang dipakai']), m[:160])

    # 4. setujui
    pg.goto(show); pg.wait_for_load_state('networkidle')
    with pg.expect_navigation(): pg.click('button:has-text("Setujui")')
    m=flash(); ok('setujui peminjaman','disetujui' in m.lower(), m[:90])
    ok('rincian: tanpa jam & tanpa tanggal kembali', 'Tidak ada tanggal kembali' in pg.inner_text('main'))
    pg.screenshot(path='./shots/e2e_booking.png', full_page=True)

    # 5. ubah tanggal ambil (hanya tanggal)
    pg.click('[data-bs-target="#rescheduleModal"]'); pg.wait_for_selector('#rescheduleModal.show')
    ok('modal ubah tanggal hanya punya tanggal ambil', pg.locator('#rescheduleModal [name=pickup_date]').count()==1 and pg.locator('#rescheduleModal [name=return_at]').count()==0)
    nd=d+datetime.timedelta(days=2)
    pg.evaluate(f"document.querySelector('#rescheduleModal [name=pickup_date]')._flatpickr.setDate('{nd:%Y-%m-%d}',true)")
    pg.click('#rescheduleModal button:has-text("Simpan Tanggal")'); m=flash(); ok('ubah tanggal ambil','tanggal' in m.lower() and ('diubah' in m.lower() or 'diperbarui' in m.lower() or 'disimpan' in m.lower()), m[:100])

    # 6. peminjaman kedua (mobil lain) -> tolak
    m=book(1,'B',user_idx=2,date=d); show2=pg.url
    pg.click('[data-bs-target="#rejectModal"]'); pg.wait_for_selector('#rejectModal.show'); pg.fill('#rejectModal textarea[name=reason]','Kendaraan dibutuhkan untuk keperluan lain'); pg.click('#rejectModal button.btn-danger'); m=flash(); ok('tolak peminjaman','ditolak' in m.lower(), m[:90])
    pg.goto(BASE+'/admin/peminjaman/buat'); pg.wait_for_load_state('networkidle')
    n_green=pg.eval_on_selector_all('[name=vehicle_id] option[data-available="1"]','e=>e.length')
    ok('setelah ditolak, mobilnya hijau lagi (tersisa 2 hijau)', n_green==2, str(n_green))

    # 7. ganti kendaraan pada peminjaman disetujui
    pg.goto(show); pg.wait_for_load_state('networkidle')
    ok('tombol ganti kendaraan ada', pg.locator('button:has-text("Ganti Kendaraan")').count()>0)

    # 8. kendaraan & pengguna & pengaturan
    pg.goto(BASE+'/admin/kendaraan/buat'); pg.fill('[name=brand]','Daihatsu'); pg.fill('[name=model]','Gran Max'); pg.fill('[name=license_plate]','B 7777 UJI'); pg.click('main form button:not([type=button]):not(.btn-close)'); m=flash(); ok('tambah kendaraan','berhasil' in m.lower() or 'ditambah' in m.lower() or 'disimpan' in m.lower(), m[:90])
    pg.goto(BASE+'/admin/pengguna/buat'); pg.fill('[name=name]','Teknisi Baru'); pg.fill('[name=email]','teknisi.baru@contoh.co.id'); pg.fill('[name=employee_id]','ASN-777'); pg.fill('[name=password]','UjiSandi-2026x'); pg.fill('[name=password_confirmation]','UjiSandi-2026x'); pg.click('main form button:not([type=button]):not(.btn-close)'); m=flash(); ok('tambah pengguna','berhasil' in m.lower() or 'ditambah' in m.lower() or 'disimpan' in m.lower(), m[:90])
    pg.goto(BASE+'/admin/pengaturan'); pg.wait_for_load_state('networkidle')
    txt=pg.inner_text('main')
    ok('pengaturan memuat masa simpan 7 hari & tanpa pengingat/perpanjangan/jeda', 'Masa simpan' in txt or 'masa simpan' in txt.lower() or 'retention' in pg.content().lower())
    ok('pengaturan tidak lagi memuat pengingat/jeda/tambah waktu', not any(k in txt.lower() for k in ['pengingat','jeda antar','tambah waktu','perpanjang','berhenti terlalu lama']), [k for k in ['pengingat','jeda antar','tambah waktu','perpanjang','berhenti terlalu lama'] if k in txt.lower()])
    pg.screenshot(path='./shots/e2e_pengaturan.png', full_page=True)
    pg.click('main form button:has-text("Simpan")'); m=flash(); ok('simpan pengaturan','disimpan' in m.lower() or 'diperbarui' in m.lower() or 'berhasil' in m.lower(), m[:90])

    # 9. laporan xlsx
    pg.goto(BASE+'/admin/laporan'); pg.wait_for_load_state('networkidle')
    with pg.expect_download() as dl: pg.click('a:has-text("Ekspor ke Excel")')
    z=zipfile.ZipFile(dl.value.path()); ok('ekspor xlsx valid', 'xl/workbook.xml' in z.namelist(), dl.value.suggested_filename)
    pg.goto(BASE+'/admin/catatan-log'); ok('catatan log terisi', pg.locator('table tbody tr').count()>3, str(pg.locator('table tbody tr').count())+' baris')
    pg.goto(BASE+'/admin/riwayat-notifikasi'); pg.wait_for_load_state('networkidle'); ok('riwayat notifikasi terbuka', pg.locator('.ad-card').count()>0)
    ok('nama produk ASDrive di tajuk panel', 'ASDrive' in pg.title() or 'ASDrive' in pg.inner_text('body'), pg.title())
    ok('tidak ada tulisan ADRIVE lama di halaman', 'ADRIVE' not in pg.inner_text('body').upper().replace('ASDRIVE',''), '')
    print('JS errors:',errs); ok('tanpa galat JS', not errs)
    b.close()
print(sum(1 for _,c in res if c),'/',len(res),'lulus')
sys.exit(0 if all(c for _,c in res) else 1)
