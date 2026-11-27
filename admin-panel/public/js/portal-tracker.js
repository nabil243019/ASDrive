/* ASDrive - pelacak lokasi berbasis browser untuk peminjaman yang sedang berjalan.
 * Posisi kendaraan = posisi perangkat peminjam. Berjalan saat halaman ASDrive terbuka (batas browser: tidak
 * bisa melacak saat halaman ditutup/layar mati). Tanpa pengingat/bunyi saat kendaraan berhenti; peringatan
 * hanya bila lokasi dimatikan, sinyal hilang, atau admin memanggil. Notifikasi "tiba di tujuan" tetap ada. */
(function () {
  'use strict';
  var PT = window.PT, C = window.ASDRIVE_PORTAL || {};
  if (!PT) return;

  var S = {
    id: null, phase: 'idle', cfg: { send: 15, radius: 100, repeat: 60, destLat: null, destLng: null },
    watch: null, timer: null, poll: null, queue: [], lastFix: null, lastSent: 0, lastPoint: null,
    off: false, arrivedSent: false, inRadius: 0, distance: null, seq: {}, alarmId: null, alarmTimer: null,
    wake: null, flushing: false, net: true, message: '',
  };
  var bar = document.getElementById('ptTrack');
  var qKey = function () { return 'pt-trk-q-' + S.id; };

  // ---------------------------------------------------------------- antrean titik (bertahan saat halaman dimuat ulang)
  function loadQueue() { try { S.queue = JSON.parse(localStorage.getItem(qKey()) || '[]'); } catch (e) { S.queue = []; } }
  function saveQueue() { try { localStorage.setItem(qKey(), JSON.stringify(S.queue.slice(-500))); } catch (e) {} }
  function clearQueue() { S.queue = []; try { localStorage.removeItem(qKey()); } catch (e) {} }

  // ---------------------------------------------------------------- banner status
  function fmtDist(m) { return m == null ? '' : (m >= 1000 ? (m / 1000).toFixed(1).replace('.', ',') + ' km' : Math.round(m) + ' m'); }
  function render() {
    if (!bar) return;
    if (!S.id || S.phase === 'idle' || S.phase === 'ended') { bar.hidden = true; return; }
    var cls = 'ok', html = '', btn = '';
    if (S.phase === 'running' && !S.off) {
      html = 'Lokasi dibagikan ke kantor' + (S.distance != null ? ' · ' + fmtDist(S.distance) + ' dari tujuan' : '');
      if (!S.net || S.queue.length > 5) { cls = 'warn'; html = 'Tidak ada internet · ' + S.queue.length + ' titik menunggu dikirim'; }
    } else if (S.phase === 'starting') { cls = 'warn'; html = 'Mencari posisi GPS…'; }
    else if (S.off || S.phase === 'off') { cls = 'bad'; html = S.message || 'Lokasi mati! Nyalakan lokasi agar perjalanan terpantau.'; btn = 'Nyalakan Lokasi'; }
    else { cls = 'warn'; html = S.message || 'Lokasi belum menyala. Perjalanan ini perlu dipantau kantor.'; btn = 'Nyalakan Lokasi'; }
    bar.hidden = false; bar.className = 'pt-track ' + cls;
    bar.innerHTML = '<span class="led"></span><span class="flex-grow-1">' + PT.esc(html) + '</span>' +
      (btn ? '<button type="button" class="btn btn-sm btn-primary" data-trk-on>' + btn + '</button>' : '<a class="btn btn-sm btn-outline-secondary" href="' + PT.esc((C.track && C.track.detailUrl) || '#') + '">Rincian</a>');
    var b = bar.querySelector('[data-trk-on]'); if (b) b.addEventListener('click', function () { PT.tracker.start(S.id, { userInitiated: true }); });
  }

  // ---------------------------------------------------------------- alarm layar penuh
  var alarmEl = document.getElementById('ptAlarm');
  function showAlarm(a) {
    if (!alarmEl) return;
    S.alarmId = a.id || null;
    document.getElementById('ptAlarmTitle').textContent = a.title; document.getElementById('ptAlarmMsg').textContent = a.message;
    document.getElementById('ptAlarmRetry').hidden = !a.retry;
    alarmEl.hidden = false;
    function ring() { PT.beep('alarm'); PT.vibrate(); }
    ring(); clearInterval(S.alarmTimer); S.alarmTimer = setInterval(ring, 4000);
    try { if (window.Notification && Notification.permission === 'granted' && document.hidden) new Notification(a.title, { body: a.message, tag: 'asdrive-alarm', requireInteraction: true }); } catch (e) {}
  }
  function hideAlarm() { if (alarmEl) alarmEl.hidden = true; clearInterval(S.alarmTimer); }
  if (alarmEl) {
    document.getElementById('ptAlarmOk').addEventListener('click', function () {
      hideAlarm(); if (S.id && S.alarmId) event('alarm_ack', { alert_id: S.alarmId }); S.alarmId = null;
    });
    document.getElementById('ptAlarmRetry').addEventListener('click', function () { hideAlarm(); PT.tracker.start(S.id, { userInitiated: true }); });
  }

  // ---------------------------------------------------------------- API
  function applyServer(d) {
    if (!d) return;
    var t = d.tracking || null;
    if (t) {
      if (t.should_stop) { stopAll('ended'); return; }
      var c = t.config || {};
      S.cfg.send = c.send_interval_seconds || S.cfg.send; S.cfg.radius = c.arrival_radius_m || S.cfg.radius; S.cfg.repeat = c.location_off_repeat_seconds || S.cfg.repeat;
      if (c.dest_lat != null) { S.cfg.destLat = +c.dest_lat; S.cfg.destLng = +c.dest_lng; }
      if (t.distance_to_dest_m != null) S.distance = t.distance_to_dest_m;
    }
    (d.alarms || []).forEach(function (a) {
      var last = S.seq[a.id] || 0;
      if (a.seq > last) { S.seq[a.id] = a.seq; showAlarm({ id: a.id, title: a.title, message: a.message, retry: a.type === 'location_off' || a.type === 'signal_lost' }); }
    });
    render();
  }
  function event(type, extra) {
    var p = Object.assign({ type: type }, extra || {});
    if (S.lastPoint && p.latitude == null) { p.latitude = S.lastPoint.latitude; p.longitude = S.lastPoint.longitude; }
    return PT.api('POST', '/bookings/' + S.id + '/tracking/events', { json: p }).then(function (r) {
      if (r.status === 409) stopAll('ended'); else if (r.ok) applyServer(r.data); return r;
    });
  }
  function flush() {
    if (S.flushing || !S.id || !S.queue.length) return Promise.resolve();
    S.flushing = true;
    var batch = S.queue.slice(0, 100);
    return PT.api('POST', '/bookings/' + S.id + '/locations', { json: { points: batch } }).then(function (r) {
      S.flushing = false; S.net = !r.network;
      if (r.ok) { S.queue = S.queue.slice(batch.length); saveQueue(); applyServer(r.data); if (S.queue.length) flush(); }
      else if (r.status === 409) { stopAll('ended'); }
      else if (r.status === 422) { S.queue = S.queue.slice(batch.length); saveQueue(); } // titik rusak: jangan menahan antrean
      render();
    });
  }

  // ---------------------------------------------------------------- posisi
  function accept(c) { return c && typeof c.latitude === 'number' && (c.accuracy == null || c.accuracy <= 150); }
  function onFix(pos) {
    var c = pos.coords, pt = { latitude: c.latitude, longitude: c.longitude, recorded_at: new Date(pos.timestamp || Date.now()).toISOString(), accuracy_m: c.accuracy == null ? null : Math.round(c.accuracy), speed_kph: c.speed == null || isNaN(c.speed) ? null : Math.round(c.speed * 3.6 * 10) / 10 };
    S.lastFix = Date.now();
    if (S.off) { // lokasi menyala kembali
      S.off = false; S.message = ''; hideAlarm(); event('location_on', { latitude: c.latitude, longitude: c.longitude });
    }
    if (S.phase !== 'running') { S.phase = 'running'; }
    if (!accept(c)) { render(); return; }
    S.lastPoint = pt;
    // Jarak ke tujuan & gerbang kedatangan: 2 titik akurat berturut-turut di dalam radius.
    if (S.cfg.destLat != null) {
      var d = PT.dist(c.latitude, c.longitude, S.cfg.destLat, S.cfg.destLng); S.distance = d;
      if (!S.arrivedSent && d <= S.cfg.radius && (c.accuracy == null || c.accuracy <= Math.max(60, S.cfg.radius))) {
        if (++S.inRadius >= 2) { S.arrivedSent = true; arrived(c); }
      } else if (d > S.cfg.radius * 1.5) { S.inRadius = 0; }
    }
    var prev = S.queue.length ? S.queue[S.queue.length - 1] : null;
    if (!prev || Date.parse(pt.recorded_at) - Date.parse(prev.recorded_at) >= 4000) { S.queue.push(pt); saveQueue(); }
    render();
    if (Date.now() - S.lastSent >= S.cfg.send * 1000) { S.lastSent = Date.now(); flush(); }
  }
  function arrived(c) {
    event('arrived', { latitude: c.latitude, longitude: c.longitude });
    PT.toast('Anda sudah tiba di tujuan.', 'success', 9000); if (PT.soundEnabled()) PT.beep('info'); PT.vibrate([200, 100, 200]);
    try { if (window.Notification && Notification.permission === 'granted' && document.hidden) new Notification('ASDrive', { body: 'Anda sudah tiba di tujuan.', tag: 'asdrive-arrived' }); } catch (e) {}
  }
  function onErr(e) {
    if (!e) return;
    if (e.code === 1) { goOff('permission_denied', 'Izin lokasi dimatikan! Aktifkan lagi di pengaturan situs peramban.', true); }
    else if (e.code === 2) { goOff('location_off', 'Lokasi/GPS perangkat mati! Nyalakan lokasi agar perjalanan terpantau.', true); }
    // code 3 (timeout): sinyal lemah; server yang menilai "sinyal hilang" bila titik tak masuk.
  }
  function goOff(type, msg, alarm) {
    if (S.off) return;
    S.off = true; S.phase = 'off'; S.message = msg; render();
    event(type);
    if (alarm) showAlarm({ id: null, title: 'Lokasi dimatikan', message: 'Nyalakan kembali lokasi sebelum sampai di tujuan. Kantor akan diberi tahu.', retry: true });
  }

  function beginWatch() {
    if (S.watch != null) return;
    S.watch = navigator.geolocation.watchPosition(onFix, onErr, { enableHighAccuracy: true, maximumAge: 5000, timeout: 30000 });
    clearInterval(S.timer);
    S.timer = setInterval(tick, Math.max(5, S.cfg.send) * 1000);
    clearInterval(S.poll);
    S.poll = setInterval(function () { // ambil alarm dari server walau tidak ada titik masuk (mis. lokasi mati)
      PT.api('GET', '/bookings/' + S.id + '/tracking').then(function (r) { if (r.status === 409) stopAll('ended'); else if (r.ok) applyServer(r.data); });
    }, 30000);
    wakeLock();
  }
  function tick() {
    if (S.phase !== 'running' && S.phase !== 'off') return;
    // Detak jantung: bila tak ada titik baru (mis. mobil diam), minta posisi segar agar server tahu perangkat masih hidup.
    if (!S.lastFix || Date.now() - S.lastFix > S.cfg.send * 1000 * 0.9) navigator.geolocation.getCurrentPosition(onFix, onErr, { enableHighAccuracy: true, maximumAge: 0, timeout: 20000 });
    flush();
  }
  function wakeLock() {
    try { if ('wakeLock' in navigator && !document.hidden && S.id) navigator.wakeLock.request('screen').then(function (w) { S.wake = w; }, function () {}); } catch (e) {}
  }
  document.addEventListener('visibilitychange', function () {
    if (document.hidden || !S.id) return;
    wakeLock(); if (S.phase === 'running' || S.phase === 'off') { tick(); }
  });
  window.addEventListener('online', function () { S.net = true; flush(); });
  window.addEventListener('offline', function () { S.net = false; render(); });
  window.addEventListener('pagehide', function () { saveQueue(); });

  function stopAll(reason) {
    if (S.watch != null && navigator.geolocation) navigator.geolocation.clearWatch(S.watch);
    S.watch = null; clearInterval(S.timer); clearInterval(S.poll); hideAlarm();
    try { if (S.wake) S.wake.release(); } catch (e) {}
    if (reason === 'ended' && S.id) clearQueue();
    S.phase = reason === 'ended' ? 'ended' : 'idle'; render();
  }

  // ---------------------------------------------------------------- publik
  PT.tracker = {
    state: function () { return { phase: S.phase, off: S.off, queue: S.queue.length, distance: S.distance, bookingId: S.id }; },
    /** Mulai/lanjutkan pelacakan. userInitiated=true boleh memunculkan permintaan izin lokasi. */
    start: function (bookingId, opts) {
      opts = opts || {};
      return new Promise(function (resolve) {
        S.id = bookingId; loadQueue();
        if (opts.destLat != null) { S.cfg.destLat = +opts.destLat; S.cfg.destLng = +opts.destLng; }
        if (!navigator.geolocation || !window.isSecureContext) {
          S.phase = 'off'; S.message = 'Pelacakan butuh HTTPS dan peramban dengan GPS. Buka ASDrive lewat alamat https:// di HP Anda.'; render();
          resolve({ phase: 'off', message: S.message }); return;
        }
        S.phase = 'starting'; render();
        navigator.geolocation.getCurrentPosition(function (pos) {
          S.off = false; S.message = '';
          PT.api('POST', '/bookings/' + bookingId + '/tracking/start').then(function (r) {
            if (r.status === 409) { stopAll('ended'); resolve({ phase: 'ended' }); return; }
            S.phase = 'running'; if (r.ok) applyServer(r.data);
            if (S.phase !== 'ended') { onFix(pos); beginWatch(); hideAlarm(); render(); resolve({ phase: 'running' }); } else resolve({ phase: 'ended' });
          });
        }, function (e) {
          var msg = e.code === 1 ? 'Izin lokasi ditolak. Izinkan lokasi untuk situs ini di pengaturan peramban, lalu tekan "Nyalakan Lokasi".'
            : 'Posisi GPS belum didapat. Nyalakan GPS/Lokasi perangkat dan pindah ke tempat terbuka.';
          S.phase = 'off'; S.message = msg; S.off = false; render();
          if (!opts.silent) { S.off = true; event(e.code === 1 ? 'permission_denied' : 'location_off'); }
          resolve({ phase: 'off', message: msg });
        }, { enableHighAccuracy: true, timeout: 25000, maximumAge: 0 });
      });
    },
    stop: function () { stopAll('ended'); },
    retarget: function (bookingId, lat, lng) { if (S.id !== bookingId) return; S.cfg.destLat = +lat; S.cfg.destLng = +lng; S.arrivedSent = false; S.inRadius = 0; S.distance = null; render(); },
  };

  // ---------------------------------------------------------------- mulai otomatis saat ada peminjaman berjalan
  if (C.track && C.track.bookingId) {
    S.id = C.track.bookingId; S.cfg.destLat = C.track.destLat != null ? +C.track.destLat : null; S.cfg.destLng = C.track.destLng != null ? +C.track.destLng : null; loadQueue();
    var auto = function (granted) {
      if (granted) PT.tracker.start(S.id, { silent: true });
      else { S.phase = 'prompt'; render(); }
    };
    if (!navigator.geolocation || !window.isSecureContext) { S.phase = 'off'; S.message = 'Pelacakan butuh HTTPS. Buka ASDrive lewat alamat https:// di HP Anda.'; render(); }
    else if (navigator.permissions && navigator.permissions.query) {
      navigator.permissions.query({ name: 'geolocation' }).then(function (p) {
        auto(p.state === 'granted');
        if (p.state === 'denied') { S.phase = 'off'; S.message = 'Izin lokasi diblokir. Aktifkan lagi di pengaturan situs peramban, lalu muat ulang.'; render(); event('permission_denied'); }
        p.onchange = function () { // pengguna mencabut/memberi izin saat berjalan
          if (p.state !== 'granted') goOff('permission_denied', 'Izin lokasi dimatikan! Aktifkan lagi di pengaturan situs peramban.', true);
          else if (p.state === 'granted' && (S.off || S.phase !== 'running')) PT.tracker.start(S.id, { silent: true });
        };
      }, function () { auto(false); });
    } else { auto(false); }
  }
})();
