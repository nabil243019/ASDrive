"""Uji login BERSAMAAN: satu browser (satu cookie jar) memegang login admin DAN teknisi.
Syarat: server di 127.0.0.1:8000, fixture dari reset_dev.sh, UI_ADMIN_PASSWORD."""
import re, os, urllib.request, urllib.parse, http.cookiejar
B='http://127.0.0.1:8000'
cj=http.cookiejar.CookieJar()
class NoRedir(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k): return None
op=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(cj),NoRedir)
def get(p):
    try: r=op.open(B+p); return r.status,r.read().decode()
    except urllib.error.HTTPError as e: return e.code,(e.headers.get('Location') or '')
def post(p,d):
    try: r=op.open(B+p,urllib.parse.urlencode(d).encode()); return r.status,''
    except urllib.error.HTTPError as e: return e.code,(e.headers.get('Location') or '')
tok=lambda h: (re.search(r'name="_token" value="([^"]+)"',h) or re.search(r'name="csrf-token" content="([^"]+)"',h) or re.search(r'content="([^"]+)" name="csrf-token"',h)).group(1)
pw=os.environ['UI_ADMIN_PASSWORD']; res=[]
def ok(n,c): res.append(c); print(('PASS ' if c else 'FAIL ')+n)
_,h=get('/masuk'); t=tok(h)
ok('login admin -> /admin', post('/masuk',{'_token':t,'email':'admin.uji@example.test','password':pw})[1].endswith('/admin'))
_,h=get('/masuk'); ok('halaman masuk tetap terbuka saat admin login + banner', 'sudahMasuk' in h)
ok('login teknisi (browser SAMA) -> /app', post('/masuk',{'_token':tok(h),'email':'UJI-001','password':pw})[1].endswith('/app'))
ok('/admin masih terbuka (admin tidak terdepak)', get('/admin')[0]==200)
ok('/app terbuka (teknisi)', get('/app')[0]==200)
ok('/admin/kendaraan terbuka', get('/admin/kendaraan')[0]==200)
ok('/app/kendaraan terbuka', get('/app/kendaraan')[0]==200)
# formulir admin yang sudah terbuka tidak kedaluwarsa saat teknisi login/logout
_,adm=get('/admin/kendaraan/buat'); ta=tok(adm)
_,app=get('/app/profil'); tt=tok(app)
ok('token CSRF admin & teknisi sama (tidak diputar saat login lain)', ta==tt)
code,loc=post('/app/keluar',{'_token':tt}); ok('logout teknisi -> /masuk', code==302 and loc.endswith('/masuk'))
ok('setelah logout teknisi: /app diarahkan ke login', get('/app')[0]==302)
ok('setelah logout teknisi: /admin MASIH login', get('/admin')[0]==200)
ok('formulir admin lama masih sah (bukan 419)', post('/admin/kendaraan',{'_token':ta})[0]!=419)
# login teknisi lagi lalu logout admin -> teknisi tetap
_,h=get('/masuk'); post('/masuk',{'_token':tok(h),'email':'UJI-001','password':pw})
_,adm=get('/admin'); code,loc=post('/keluar',{'_token':tok(adm)}); ok('logout admin -> /masuk', code==302 and loc.endswith('/masuk'))
ok('setelah logout admin: /admin diarahkan ke login', get('/admin')[0]==302)
ok('setelah logout admin: /app MASIH login', get('/app')[0]==200)
ok('teknisi tetap tidak boleh buka /admin', get('/admin')[0]==302)
print(sum(res),'/',len(res))
