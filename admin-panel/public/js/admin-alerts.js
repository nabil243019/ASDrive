/* Alarm admin: bunyi + getar + toast saat ada permintaan baru, dan langganan Web Push (saat dasbor ditutup).
 * Batasan peramban: bunyi baru boleh diputar setelah pengguna menyentuh halaman sekali; Web Push butuh HTTPS
 * (atau localhost); getar hanya ada di HP (Android) — tidak di iPhone/PC. */
(function () {
  var C = window.ASDRIVE_ALERTS;
  if (!C) return;

  var btn = document.getElementById('alertToggle');
  var lsGet = function (k) { try { return localStorage.getItem(k); } catch (e) { return null; } };
  var lsSet = function (k, v) { try { localStorage.setItem(k, v); } catch (e) {} };

  var lastId = C.latestId || 0;
  var enabled = lsGet('ad_alert_on') === '1';
  var ctx = null;
  var baseTitle = document.title;
  var flashTimer = null;

  function ensureCtx() {
    var AC = window.AudioContext || window.webkitAudioContext;
    if (!AC) return null;
    if (!ctx) ctx = new AC();
    if (ctx.state === 'suspended') ctx.resume();
    return ctx;
  }

  // Alarm KERAS: sirene dua nada bergantian, gelombang tajam (kotak + gergaji), volume penuh lewat kompresor,
  // diulang 6x (~9 detik). Tanpa berkas audio. Perlu satu klik di halaman sebelumnya (aturan peramban).
  function beep() {
    var c = ensureCtx();
    if (!c) return;
    var master = c.createGain(); master.gain.value = 1.0;
    var comp = c.createDynamicsCompressor();
    comp.threshold.value = -24; comp.knee.value = 12; comp.ratio.value = 12; comp.attack.value = 0.003; comp.release.value = 0.2;
    master.connect(comp); comp.connect(c.destination);
    var t = c.currentTime + 0.02;
    for (var i = 0; i < 6; i++) {
      [880, 1175, 880, 1175].forEach(function (f, j) {
        ['square', 'sawtooth'].forEach(function (type, k) {
          var o = c.createOscillator(), g = c.createGain();
          o.type = type; o.frequency.value = f;
          var s = t + i * 1.5 + j * 0.3;
          g.gain.setValueAtTime(0.0001, s);
          g.gain.exponentialRampToValueAtTime(k === 0 ? 0.55 : 0.4, s + 0.02);
          g.gain.setValueAtTime(k === 0 ? 0.55 : 0.4, s + 0.26);
          g.gain.exponentialRampToValueAtTime(0.0001, s + 0.29);
          o.connect(g); g.connect(master); o.start(s); o.stop(s + 0.31);
        });
      });
    }
  }

  // Dipakai halaman Lacak Kendaraan untuk mengulang sirene selama ada peringatan kritis yang belum ditangani.
  window.adAlarm = { isOn: function () { return enabled; }, beep: function () { if (enabled) { beep(); vibrate(); } } };

  function vibrate() { if (navigator.vibrate) navigator.vibrate([500, 200, 500, 200, 800, 200, 800]); }

  function flashTitle(text) {
    clearInterval(flashTimer);
    var on = false;
    flashTimer = setInterval(function () { document.title = (on = !on) ? '🔔 ' + text : baseTitle; }, 900);
    var stop = function () { clearInterval(flashTimer); document.title = baseTitle; document.removeEventListener('visibilitychange', stop); window.removeEventListener('focus', stop); };
    if (document.visibilityState === 'visible') { setTimeout(stop, 8000); } else { document.addEventListener('visibilitychange', stop); window.addEventListener('focus', stop); }
  }

  function toast(item) {
    var host = document.getElementById('alertToasts');
    if (!host) {
      host = document.createElement('div');
      host.id = 'alertToasts';
      host.className = 'toast-container position-fixed top-0 end-0 p-3';
      host.style.zIndex = 2000; host.style.top = '72px';
      document.body.appendChild(host);
    }
    var el = document.createElement('div');
    el.className = 'toast show ' + (item.critical ? 'border-danger trk-toast-critical' : 'border-warning');
    el.setAttribute('role', 'alert');
    var a = document.createElement('a');
    a.href = item.url; a.className = 'text-reset text-decoration-none d-block p-3';
    var b = document.createElement('strong'); b.textContent = item.title;
    var p = document.createElement('div'); p.className = 'small'; p.textContent = item.body || '';
    a.appendChild(b); a.appendChild(p); el.appendChild(a); host.appendChild(el);
    if (item.critical) {
      // Peringatan kritis menetap sampai ditutup petugas.
      var x = document.createElement('button'); x.type = 'button'; x.className = 'btn-close position-absolute top-0 end-0 m-2'; x.setAttribute('aria-label', 'Tutup');
      x.addEventListener('click', function () { el.remove(); });
      el.style.position = 'relative'; el.appendChild(x);
    } else {
      setTimeout(function () { el.remove(); }, 15000);
    }
  }

  function setBell(count) {
    var bellBtn = document.querySelector('[aria-label="Notifikasi"]');
    if (!bellBtn) return;
    var dot = bellBtn.querySelector('.dot');
    if (count > 0) {
      if (!dot) { dot = document.createElement('span'); dot.className = 'dot'; bellBtn.appendChild(dot); }
      dot.textContent = count > 99 ? '99+' : String(count);
    } else if (dot) dot.remove();
  }

  function alarm(items) {
    var alerts = items.filter(function (i) { return i.alert; });
    items.forEach(function (i) { if (i.alert) toast(i); });
    if (alerts.length && enabled) { beep(); vibrate(); }
    if (alerts.length) flashTitle(alerts[0].title);
  }

  var polling = false;
  function poll() {
    if (polling) return;
    polling = true;
    fetch(C.pollUrl + '?after=' + lastId, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
      .then(function (r) { if (r.status === 401 || r.status === 419) { location.reload(); throw 0; } return r.ok ? r.json() : null; })
      .then(function (d) {
        if (!d) return;
        if (d.items && d.items.length) { alarm(d.items); lastId = Math.max(lastId, d.items[d.items.length - 1].id); }
        lastId = Math.max(lastId, d.latest_id || 0);
        setBell(d.unread);
        var nb = document.getElementById('navTripAlerts');
        if (nb && d.trip_alerts != null) { nb.textContent = d.trip_alerts > 99 ? '99+' : String(d.trip_alerts); nb.hidden = !(d.trip_alerts > 0); }
      })
      .catch(function () {})
      .then(function () { polling = false; });
  }
  setInterval(poll, 8000);
  document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'visible') poll(); });

  // ---- Tombol bunyi & notifikasi ----
  function paint() {
    if (!btn) return;
    var icon = btn.querySelector('i');
    icon.className = 'bi ' + (enabled ? 'bi-volume-up-fill text-success' : 'bi-volume-mute');
    btn.title = enabled ? 'Bunyi & notifikasi aktif (klik untuk opsi)' : 'Aktifkan bunyi & notifikasi';
  }
  paint();

  var pushSupported = 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;
  var secure = window.isSecureContext;

  function b64uToBytes(s) {
    var pad = '='.repeat((4 - s.length % 4) % 4);
    var raw = atob((s + pad).replace(/-/g, '+').replace(/_/g, '/'));
    var out = new Uint8Array(raw.length);
    for (var i = 0; i < raw.length; i++) out[i] = raw.charCodeAt(i);
    return out;
  }

  function subscribePush() {
    if (!pushSupported || !secure) {
      return Promise.resolve('Bunyi aktif selama dasbor terbuka. Notifikasi saat dasbor ditutup butuh alamat HTTPS (atau localhost) — alamat http://IP-kantor tidak mendukungnya.');
    }
    return Notification.requestPermission().then(function (perm) {
      if (perm !== 'granted') return 'Izin notifikasi ditolak peramban. Bunyi tetap aktif selama dasbor terbuka.';
      return navigator.serviceWorker.register(C.swUrl).then(function () { return navigator.serviceWorker.ready; })
        .then(function (reg) {
          return fetch(C.keyUrl, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } }).then(function (r) { return r.json(); })
            .then(function (k) {
              return reg.pushManager.getSubscription().then(function (existing) {
                return existing || reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: b64uToBytes(k.key) });
              });
            })
            .then(function (sub) {
              return fetch(C.subscribeUrl, {
                method: 'POST', credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': C.csrf },
                body: JSON.stringify(sub.toJSON()),
              });
            });
        })
        .then(function (r) { return r.ok ? 'Notifikasi peramban aktif di perangkat ini. Gunakan "Tes notifikasi" untuk memastikan.' : 'Server menolak langganan notifikasi (kode ' + r.status + ').'; })
        .catch(function (e) { return 'Gagal mengaktifkan notifikasi peramban: ' + (e && e.message ? e.message : e); });
    });
  }

  function say(msg) { toast({ title: 'Notifikasi', body: msg, url: '#', alert: false }); }


  // Menu bunyi & notifikasi (menggantikan kotak isian bawaan peramban)
  var menuEl = null;
  function closeMenu() {
    if (!menuEl) return;
    var m = menuEl; menuEl = null;
    m.classList.remove('on'); setTimeout(function () { m.remove(); }, 180);
    document.removeEventListener('pointerdown', outside, true);
    document.removeEventListener('keydown', menuKey, true);
  }
  function outside(e) { if (menuEl && !menuEl.contains(e.target) && !btn.contains(e.target)) closeMenu(); }
  function menuKey(e) { if (e.key === 'Escape') { closeMenu(); btn.focus(); } }
  function openMenu() {
    if (menuEl) { closeMenu(); return; }
    var m = document.createElement('div'); m.className = 'ad-menu'; m.setAttribute('role', 'menu');
    m.innerHTML =
      '<div class="ad-menu-head"><span class="dotl"></span><div><b>Bunyi &amp; notifikasi aktif</b><small>Berlaku di perangkat ini</small></div></div>' +
      '<button type="button" role="menuitem" data-a="test"><span class="ic"><i class="bi bi-volume-up-fill"></i></span><span><b>Bunyikan tes</b><small>Dengarkan bunyi peringatan</small></span></button>' +
      '<button type="button" role="menuitem" data-a="push"><span class="ic"><i class="bi bi-bell-fill"></i></span><span><b>Tes notifikasi peramban</b><small>Muncul walau dasbor ditutup</small></span></button>' +
      '<button type="button" role="menuitem" data-a="off" class="off"><span class="ic"><i class="bi bi-volume-mute-fill"></i></span><span><b>Matikan bunyi</b><small>Hentikan bunyi di perangkat ini</small></span></button>';
    document.body.appendChild(m); menuEl = m;
    var r = btn.getBoundingClientRect();
    m.style.top = (r.bottom + 8) + 'px';
    m.style.right = Math.max(12, window.innerWidth - r.right) + 'px';
    requestAnimationFrame(function () { m.classList.add('on'); });
    m.querySelector('button').focus();
    m.addEventListener('click', function (e) {
      var b = e.target.closest('button[data-a]'); if (!b) return;
      var act = b.getAttribute('data-a'); closeMenu();
      if (act === 'test') { ensureCtx(); beep(); vibrate(); }
      else if (act === 'push') {
        fetch(C.testUrl, { method: 'POST', credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': C.csrf } })
          .then(function (r2) { return r2.json(); })
          .then(function (d) { say((d.message || 'Tes notifikasi dikirim.')); })
          .catch(function () { say('Tes notifikasi gagal dikirim. Coba lagi.'); });
      } else if (act === 'off') { enabled = false; lsSet('ad_alert_on', '0'); paint(); if (window.adToast) window.adToast('Bunyi dimatikan di perangkat ini.', 'info'); }
    });
    setTimeout(function () { document.addEventListener('pointerdown', outside, true); document.addEventListener('keydown', menuKey, true); }, 0);
  }

  if (btn) {
    btn.addEventListener('click', function () {
      if (!enabled) {
        enabled = true; lsSet('ad_alert_on', '1'); paint();
        ensureCtx(); beep(); vibrate(); // memutar sekali sebagai pembuka izin bunyi + contoh
        subscribePush().then(say);
        return;
      }
      openMenu();
    });
  }

  // Bila peramban sudah pernah diberi izin, buka kunci audio pada sentuhan pertama halaman.
  document.addEventListener('pointerdown', function once() { if (enabled) ensureCtx(); document.removeEventListener('pointerdown', once); });

  // Pesan dari service worker saat dasbor sedang terbuka dan terlihat.
  if ('serviceWorker' in navigator) {
    navigator.serviceWorker.addEventListener('message', function (e) { if (e.data && e.data.type === 'push') poll(); });
    if (enabled && pushSupported && secure && Notification.permission === 'granted') {
      navigator.serviceWorker.register(C.swUrl).catch(function () {});
    }
  }
})();
