import re, os, sys, json
from urllib.parse import urljoin, urlparse
from playwright.sync_api import sync_playwright
from harness import *
from playwright.sync_api import sync_playwright
import json
seen={}; forms=set(); errs=[]
with sync_playwright() as p:
    b=p.chromium.launch(); ctx=b.new_context(viewport={'width':1440,'height':900}); ctx.route('**/*',route); pg=ctx.new_page()
    THEME=os.environ.get('UI_THEME','light'); ctx.add_init_script(f"try{{localStorage.setItem('ad-theme','{THEME}')}}catch(e){{}}")
    pg.on('pageerror',lambda e:errs.append(('JS',pg.url,str(e))))
    pg.on('console',lambda m: errs.append(('console',pg.url,m.text[:150])) if m.type=='error' and 'Failed to load resource' not in m.text and 'ERR_' not in m.text else None)
    pg.goto(BASE+'/masuk'); pg.fill('#email',os.environ.get('UI_ADMIN_EMAIL','admin.uji@example.test')); pg.fill('#password',os.environ['UI_ADMIN_PASSWORD']); pg.click('button[type=submit]'); pg.wait_for_load_state('networkidle')
    queue=[BASE+'/admin']
    while queue:
        u=queue.pop(0).split('#')[0]
        if u in seen or urlparse(u).netloc!='127.0.0.1:8000': continue
        if any(x in u for x in ['/keluar','logout','/ekspor','/foto/']): continue
        r=pg.goto(u); pg.wait_for_load_state('networkidle'); seen[u]=r.status
        if r.status>=400: continue
        for a in pg.eval_on_selector_all('a[href]','els=>els.map(e=>e.href)'):
            if a.startswith(BASE+'/admin') and a not in seen: queue.append(a)
        for f in pg.eval_on_selector_all('form','els=>els.map(e=>[e.method,e.getAttribute("action")||""])'): forms.add(tuple(f))
        if len(seen)>150: break
    b.close()
bad={u:s for u,s in seen.items() if s>=400}
print('tema:',THEME,'| halaman dikunjungi:',len(seen),'| error:',bad)
print('JS errors:',errs[:10])
print('form:',len(forms))
json.dump(sorted(forms),open('./forms.json','w'))
