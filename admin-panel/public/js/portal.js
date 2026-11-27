/* ASDrive - aplikasi web teknisi: pembantu umum (API sesi, bunyi, kamera, pemindai QR, notifikasi). */
(function () {
  'use strict';
  var C = window.ASDRIVE_PORTAL || {};
  var PT = window.PT = window.PT || {};

  // ------------------------------------------------------------------ API (sesi + CSRF)
  PT.api = function (method, path, opts) {
    opts = opts || {};
    var headers = { 'Accept': 'application/json', 'X-CSRF-TOKEN': C.csrf, 'X-Requested-With': 'XMLHttpRequest' };
    var body;
    if (opts.form) body = opts.form;
    else if (opts.json !== undefined) { headers['Content-Type'] = 'application/json'; body = JSON.stringify(opts.json); }
    var url = C.api + path + (opts.query ? '?' + new URLSearchParams(opts.query).toString() : '');
    return fetch(url, { method: method, headers: headers, body: body, credentials: 'same-origin', keepalive: !!opts.keepalive }).then(function (r) {
      return r.text().then(function (t) {
        var data = null; try { data = t ? JSON.parse(t) : null; } catch (e) { data = null; }
        if (r.status === 401 || r.status === 419) { PT.sessionExpired(); }
        return { ok: r.ok, status: r.status, data: data || {} };
      });
    }, function () {
      return { ok: false, status: 0, data: { message: 'Tidak dapat terhubung ke server. Periksa koneksi internet Anda.' }, network: true };
    });
  };
  PT.errorText = function (res) {
    var d = res.data || {};
    var msgs = [];
    if (d.errors) Object.keys(d.errors).forEach(function (k) { (d.errors[k] || []).forEach(function (m) { if (msgs.indexOf(m) < 0) msgs.push(m); }); });
    if (msgs.length) return msgs.join(' ');
    return d.message || 'Terjadi kesalahan. Coba lagi.';
  };
  var expiredShown = false;
  PT.sessionExpired = function () {
    if (expiredShown) return; expiredShown = true;
    if (window.adToast) window.adToast('Sesi Anda berakhir. Memuat halaman masuk…', 'warning', 4000);
    setTimeout(function () { location.href = '/masuk'; }, 1500);
  };

  PT.esc = function (s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; };
  PT.toast = function (m, t, ms) { if (window.adToast) window.adToast(m, t || 'info', ms); };
  PT.busy = function (btn, on, label) {
    if (!btn) return;
    if (on) { btn.dataset.html = btn.innerHTML; btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>' + (label || 'Memproses…'); }
    else { btn.disabled = false; if (btn.dataset.html) btn.innerHTML = btn.dataset.html; }
  };
  PT.showError = function (box, text) {
    if (!box) return;
    box.hidden = !text; box.textContent = text || '';
    if (text) { box.scrollIntoView({ block: 'center', behavior: 'smooth' }); }
  };
  PT.dist = function (a, b, c, d) { // meter (haversine)
    var R = 6371000, r = Math.PI / 180, dLat = (c - a) * r, dLng = (d - b) * r;
    var x = Math.sin(dLat / 2) * Math.sin(dLat / 2) + Math.cos(a * r) * Math.cos(c * r) * Math.sin(dLng / 2) * Math.sin(dLng / 2);
    return 2 * R * Math.asin(Math.min(1, Math.sqrt(x)));
  };

  // ------------------------------------------------------------------ bunyi & getar
  var soundOn = false; try { soundOn = localStorage.getItem('pt-sound') === '1'; } catch (e) {}
  var actx = null;
  function ctx() { if (!actx) { var A = window.AudioContext || window.webkitAudioContext; if (A) actx = new A(); } if (actx && actx.state === 'suspended') actx.resume(); return actx; }
  PT.soundEnabled = function () { return soundOn; };
  PT.beep = function (kind) { // kind: 'info' | 'alarm'
    var c = ctx(); if (!c) return;
    var seq = kind === 'alarm' ? [[880, .22], [660, .22], [880, .22], [660, .22], [880, .4]] : [[740, .14], [988, .2]];
    var t = c.currentTime;
    seq.forEach(function (n) {
      var o = c.createOscillator(), g = c.createGain();
      o.type = kind === 'alarm' ? 'square' : 'sine'; o.frequency.value = n[0];
      g.gain.setValueAtTime(0.0001, t); g.gain.exponentialRampToValueAtTime(kind === 'alarm' ? 0.5 : 0.25, t + .02); g.gain.exponentialRampToValueAtTime(0.0001, t + n[1]);
      o.connect(g); g.connect(c.destination); o.start(t); o.stop(t + n[1] + .02); t += n[1] + .04;
    });
  };
  PT.vibrate = function (p) { try { if (navigator.vibrate) navigator.vibrate(p || [300, 150, 300, 150, 500]); } catch (e) {} };
  var sndBtn = document.getElementById('ptSound');
  function paintSound() { if (sndBtn) { sndBtn.innerHTML = '<i class="bi bi-volume-' + (soundOn ? 'up-fill' : 'mute') + '"></i>'; sndBtn.title = soundOn ? 'Bunyi peringatan aktif' : 'Aktifkan bunyi peringatan'; sndBtn.setAttribute('aria-pressed', soundOn ? 'true' : 'false'); } }
  if (sndBtn) sndBtn.addEventListener('click', function () {
    soundOn = !soundOn; try { localStorage.setItem('pt-sound', soundOn ? '1' : '0'); } catch (e) {}
    paintSound(); if (soundOn) { PT.beep('info'); PT.toast('Bunyi peringatan diaktifkan.', 'success', 2500); } else PT.toast('Bunyi peringatan dimatikan.', 'info', 2500);
  });
  paintSound();
  // Browser baru mengizinkan bunyi setelah ada interaksi: buka kunci diam-diam pada sentuhan pertama.
  document.addEventListener('pointerdown', function once() { if (soundOn) ctx(); document.removeEventListener('pointerdown', once); }, { once: true });

  // ------------------------------------------------------------------ notifikasi (polling saat halaman terbuka)
  var latest = C.latestId || 0;
  function setUnread(n) {
    document.querySelectorAll('[data-pt-unread]').forEach(function (el) { el.hidden = n < 1; el.textContent = n > 99 ? '99+' : n; });
  }
  function poll() {
    if (document.hidden || !C.urls) return;
    fetch(C.urls.notifPoll + '?after=' + latest, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { if (r.status === 401) { PT.sessionExpired(); return null; } return r.ok ? r.json() : null; })
      .then(function (j) {
        if (!j) return;
        setUnread(j.unread || 0);
        (j.items || []).forEach(function (n) {
          PT.toast(n.title + (n.body ? ' — ' + n.body : ''), 'info', 8000);
          if (soundOn) PT.beep('info'); PT.vibrate([200, 100, 200]);
          // Status peminjaman berubah (disetujui/ditolak/dibatalkan): muat ulang halaman terkait.
          if (/^booking_/.test(n.type) && /\/app\/peminjaman|\/app$|\/app\/kendaraan/.test(location.pathname)) setTimeout(function () { location.reload(); }, 2500);
        });
        latest = Math.max(latest, j.latest_id || 0);
      }).catch(function () {});
  }
  setInterval(poll, 20000);
  document.addEventListener('visibilitychange', function () { if (!document.hidden) poll(); });

  // ------------------------------------------------------------------ Web Push
  function b64uToBytes(s) { s = s.replace(/-/g, '+').replace(/_/g, '/'); var p = '='.repeat((4 - s.length % 4) % 4), raw = atob(s + p), out = new Uint8Array(raw.length); for (var i = 0; i < raw.length; i++) out[i] = raw.charCodeAt(i); return out; }
  PT.pushSupported = function () { return 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window; };
  PT.pushSecure = function () { return window.isSecureContext; };
  PT.enablePush = function () {
    if (!PT.pushSupported() || !PT.pushSecure()) return Promise.reject(new Error('Notifikasi peramban butuh HTTPS dan peramban yang mendukungnya.'));
    return Notification.requestPermission().then(function (perm) {
      if (perm !== 'granted') throw new Error('Izin notifikasi ditolak. Aktifkan lewat pengaturan situs di peramban.');
      return navigator.serviceWorker.register(C.urls.sw, { scope: '/app/' }).then(function () { return navigator.serviceWorker.ready; });
    }).then(function (reg) {
      return fetch(C.urls.pushKey, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (k) {
        return reg.pushManager.getSubscription().then(function (ex) { return ex || reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: b64uToBytes(k.key) }); });
      });
    }).then(function (sub) {
      var j = sub.toJSON();
      return fetch(C.urls.pushSubscribe, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': C.csrf }, body: JSON.stringify({ endpoint: j.endpoint, keys: j.keys }) })
        .then(function (r) { if (!r.ok) throw new Error('Server menolak langganan notifikasi.'); return true; });
    });
  };
  if (PT.pushSupported() && PT.pushSecure() && Notification.permission === 'granted') {
    navigator.serviceWorker.register(C.urls.sw, { scope: '/app/' }).catch(function () {});
  }
  if ('serviceWorker' in navigator) navigator.serviceWorker.addEventListener('message', function (e) { if (e.data && e.data.type === 'push') poll(); });

  // ------------------------------------------------------------------ kamera: foto langsung & pemindai QR
  var camEl = null, stream = null;
  function stopStream() { if (stream) { stream.getTracks().forEach(function (t) { t.stop(); }); stream = null; } }
  function buildCam(mode) {
    if (camEl) camEl.remove();
    camEl = document.createElement('div');
    camEl.className = 'pt-cam ' + mode; camEl.setAttribute('role', 'dialog'); camEl.setAttribute('aria-modal', 'true'); camEl.setAttribute('aria-label', mode === 'qr' ? 'Pindai QR' : 'Ambil foto');
    camEl.innerHTML = '<video playsinline muted autoplay></video><div class="frame"></div><div class="hint"></div>' +
      '<div class="bar"><button type="button" class="btn btn-outline-light" data-x><i class="bi bi-x-lg me-1"></i>Batal</button>' +
      (mode === 'photo' ? '<button type="button" class="shutter" data-shot aria-label="Ambil foto"></button><span style="width:84px"></span>' : '<span class="small">Arahkan kamera ke QR di pos satpam</span>') + '</div>';
    document.body.appendChild(camEl);
    return camEl;
  }
  PT.cameraAvailable = function () { return !!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia && window.isSecureContext); };
  function openStream(video) {
    return navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' }, width: { ideal: 1920 }, height: { ideal: 1080 } }, audio: false }).then(function (s) {
      stream = s; video.srcObject = s; return video.play().catch(function () {});
    });
  }
  function camError(e) {
    var n = e && e.name;
    if (n === 'NotAllowedError' || n === 'SecurityError') return 'Izin kamera ditolak. Izinkan kamera untuk situs ini di pengaturan peramban, lalu coba lagi.';
    if (n === 'NotFoundError' || n === 'OverconstrainedError') return 'Kamera tidak ditemukan di perangkat ini.';
    if (n === 'NotReadableError') return 'Kamera sedang dipakai aplikasi lain. Tutup aplikasi itu lalu coba lagi.';
    return 'Kamera tidak dapat dibuka.';
  }

  /** Foto langsung dari kamera. Resolve: Blob JPEG. Reject: Error (pesan siap tampil) atau 'batal'. */
  PT.takePhoto = function (hint) {
    return new Promise(function (resolve, reject) {
      if (!PT.cameraAvailable()) { reject(new Error('NO_CAMERA')); return; }
      var el = buildCam('photo'), video = el.querySelector('video');
      el.querySelector('.hint').textContent = hint || 'Foto angka odometer sampai terbaca jelas';
      function close() { stopStream(); el.remove(); camEl = null; }
      el.querySelector('[data-x]').addEventListener('click', function () { close(); reject(new Error('batal')); });
      openStream(video).then(function () {
        el.querySelector('[data-shot]').addEventListener('click', function () {
          var w = video.videoWidth, h = video.videoHeight; if (!w || !h) return;
          var max = 1920, k = Math.min(1, max / Math.max(w, h)), cv = document.createElement('canvas');
          cv.width = Math.round(w * k); cv.height = Math.round(h * k); cv.getContext('2d').drawImage(video, 0, 0, cv.width, cv.height);
          cv.toBlob(function (b) { close(); b ? resolve(b) : reject(new Error('Foto gagal dibuat.')); }, 'image/jpeg', 0.9);
        });
      }, function (e) { close(); reject(new Error(camError(e))); });
    });
  };

  var jsqrLoading = null;
  function loadJsQr() {
    if (window.jsQR) return Promise.resolve(window.jsQR);
    if (jsqrLoading) return jsqrLoading;
    jsqrLoading = new Promise(function (res, rej) { var s = document.createElement('script'); s.src = '/vendor/jsqr.js'; s.onload = function () { res(window.jsQR); }; s.onerror = function () { rej(new Error('Pemindai QR gagal dimuat.')); }; document.head.appendChild(s); });
    return jsqrLoading;
  }
  function decodeCanvas(cv, detector) {
    if (detector) return detector.detect(cv).then(function (r) { return r && r[0] ? r[0].rawValue : null; }).catch(function () { return null; });
    var ctx2 = cv.getContext('2d'); var img = ctx2.getImageData(0, 0, cv.width, cv.height);
    var r = window.jsQR(img.data, img.width, img.height, { inversionAttempts: 'attemptBoth' });
    return Promise.resolve(r ? r.data : null);
  }

  /** Pindai QR lewat kamera. Resolve: isi QR (string). */
  PT.scanQr = function () {
    return new Promise(function (resolve, reject) {
      if (!PT.cameraAvailable()) { reject(new Error('NO_CAMERA')); return; }
      var el = buildCam('qr'), video = el.querySelector('video'), alive = true, detector = null;
      el.querySelector('.hint').textContent = 'Arahkan kamera ke QR pengembalian di pos satpam';
      function close() { alive = false; stopStream(); el.remove(); camEl = null; }
      el.querySelector('[data-x]').addEventListener('click', function () { close(); reject(new Error('batal')); });
      try { if ('BarcodeDetector' in window) detector = new window.BarcodeDetector({ formats: ['qr_code'] }); } catch (e) { detector = null; }
      Promise.all([detector ? Promise.resolve() : loadJsQr(), openStream(video)]).then(function () {
        var cv = document.createElement('canvas'), ctx2 = cv.getContext('2d', { willReadFrequently: true });
        (function loop() {
          if (!alive) return;
          if (video.readyState >= 2 && video.videoWidth) {
            var k = Math.min(1, 800 / video.videoWidth); cv.width = Math.round(video.videoWidth * k); cv.height = Math.round(video.videoHeight * k);
            ctx2.drawImage(video, 0, 0, cv.width, cv.height);
            decodeCanvas(cv, detector).then(function (val) {
              if (!alive) return;
              if (val) { close(); resolve(val); } else setTimeout(loop, 120);
            });
          } else setTimeout(loop, 120);
        })();
      }).catch(function (e) { close(); reject(new Error(e && e.message && !e.name ? e.message : camError(e))); });
    });
  };

  /** Baca QR dari FOTO (cadangan bila kamera langsung tidak tersedia, mis. situs belum HTTPS). */
  PT.decodeQrFromFile = function (file) {
    return loadJsQr().then(function () {
      return new Promise(function (res, rej) {
        var img = new Image(), url = URL.createObjectURL(file);
        img.onload = function () {
          var k = Math.min(1, 1400 / Math.max(img.width, img.height)), cv = document.createElement('canvas');
          cv.width = Math.round(img.width * k); cv.height = Math.round(img.height * k);
          cv.getContext('2d', { willReadFrequently: true }).drawImage(img, 0, 0, cv.width, cv.height); URL.revokeObjectURL(url);
          var r = window.jsQR(cv.getContext('2d').getImageData(0, 0, cv.width, cv.height).data, cv.width, cv.height, { inversionAttempts: 'attemptBoth' });
          r ? res(r.data) : rej(new Error('QR tidak terbaca pada foto. Dekatkan kamera dan pastikan seluruh QR terlihat.'));
        };
        img.onerror = function () { rej(new Error('Foto tidak dapat dibaca.')); };
        img.src = url;
      });
    });
  };

  // Tombol/formulir kecil yang dipakai halaman lain
  PT.confirm = function (msg, opts) { return window.adConfirm ? window.adConfirm(Object.assign({ message: msg }, opts || {})) : Promise.resolve(window.confirm(msg)); };
})();
