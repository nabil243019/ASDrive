import re, os, sys
NM=os.environ.get('UI_CDN_DIR')  # folder node_modules lokal; kosong = pakai CDN asli
BASE='http://127.0.0.1:8000'
def route(r):
    u=r.request.url
    if not NM: return r.continue_()
    m=re.match(r'https://cdn\.jsdelivr\.net/npm/((?:@[^/]+/)?[^@/]+)@[^/]+/(.*)',u)
    if m:
        sub=m.group(2).split('?')[0]; p=os.path.join(NM,m.group(1),sub)
        if not os.path.exists(p): p=p.replace('.min.js','.js').replace('.min.css','.css')
        if os.path.exists(p): return r.fulfill(path=p)
    if 'fonts.g' in u or 'tile.openstreetmap' in u: return r.abort()
    r.continue_()
def login(pg):
    pg.goto(BASE+'/masuk'); pg.fill('#email',os.environ.get('UI_ADMIN_EMAIL','admin.uji@example.test')); pg.fill('#password',os.environ['UI_ADMIN_PASSWORD']); pg.click('button[type=submit]'); pg.wait_for_load_state('networkidle')


AUTO_CONFIRM_JS = "Object.defineProperty(window,'adConfirm',{get:()=>()=>Promise.resolve(true),set:()=>{},configurable:true})"

def auto_confirm(pg):
    """Dialog konfirmasi ASDrive bukan dialog bawaan peramban lagi: untuk skrip uji yang tidak menguji dialognya, setujui otomatis."""
    pg.add_init_script(AUTO_CONFIRM_JS)
    try:
        pg.evaluate("()=>{" + AUTO_CONFIRM_JS + "}")
    except Exception:
        pass


# ---- Pembantu API (peran ponsel) untuk skrip uji alur baru ----
import io, datetime
def _requests():
    import requests
    return requests

def jpeg(seed=1, w=900, h=600):
    """Foto uji tajam (bukan buram) agar lolos pemeriksaan ketajaman server."""
    from PIL import Image
    import random
    random.seed(seed)
    im = Image.new('RGB', (w, h), (40, 40, 40))
    px = im.load()
    for y in range(h):
        for x in range(w):
            v = 255 if ((x // 6) + (y // 6)) % 2 == 0 else 20
            px[x, y] = (v, (v + seed * 13) % 256, 255 - v)
    b = io.BytesIO(); im.save(b, 'JPEG', quality=90); return b.getvalue()

class Api:
    def __init__(self, email, password):
        r = _requests()
        self.s = r.Session(); self.s.headers['Accept'] = 'application/json'
        res = self.s.post(BASE + '/api/auth/login', json={'email': email, 'password': password, 'device_name': 'uji-e2e'})
        self.login_status = res.status_code
        j = res.json() if res.content else {}
        tok = j.get('token') or (j.get('data') or {}).get('token')
        if tok: self.s.headers['Authorization'] = 'Bearer ' + tok
    def get(self, path, **kw): return self.s.get(BASE + '/api' + path, **kw)
    def post(self, path, **kw): return self.s.post(BASE + '/api' + path, **kw)
    def delete(self, path, **kw): return self.s.delete(BASE + '/api' + path, **kw)
