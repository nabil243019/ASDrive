"""Membuat video kamera palsu berisi QR pengembalian SAAT INI (token tersimpan di basis data).
Jalankan ulang setiap kali basis data direset (reset_dev.sh), sebelum e2e_portal.py.
Keluaran: $QR_TMP/qr.y4m (bawaan /tmp/asdrive-uji). Butuh ffmpeg dan Pillow."""
import os,subprocess,sys
sys.path.insert(0,os.path.dirname(os.path.abspath(__file__)))
T=os.environ.get('QR_TMP','/tmp/asdrive-uji'); os.makedirs(T,exist_ok=True)
from harness import *
from playwright.sync_api import sync_playwright
with sync_playwright() as p:
    b=p.chromium.launch(); ctx=b.new_context(viewport={'width':1200,'height':900},device_scale_factor=2); ctx.route('**/*',route); pg=ctx.new_page()
    login(pg); pg.goto(BASE+'/admin/qr-pengembalian'); pg.wait_for_selector('#qrBox svg'); 
    pg.locator('#qrBox').screenshot(path=T+'/qr.png'); b.close()
from PIL import Image
q=Image.open(T+'/qr.png').convert('RGB'); 
W,H=640,480; s=int(H*0.8); q=q.resize((s,s)); bg=Image.new('RGB',(W,H),'white'); bg.paste(q,((W-s)//2,(H-s)//2)); bg.save(T+'/qrframe.png')
subprocess.run(['ffmpeg','-y','-loglevel','error','-loop','1','-i',T+'/qrframe.png','-t','3','-r','10','-pix_fmt','yuv420p',T+'/qr.y4m'],check=True)
print('qr y4m ok', os.path.getsize(T+'/qr.y4m'))
