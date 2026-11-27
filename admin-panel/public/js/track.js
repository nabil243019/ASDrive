/* Lacak Kendaraan: peta live + daftar perjalanan + peringatan.
 * Data berasal dari ponsel peminjam (bukan alat GPS). Server memperbarui data tiap ~5 detik; halaman ini
 * mengambilnya lewat admin.track.data. Aturan yang dipantau (lokasi mati, sinyal hilang, tiba di tujuan)
 * diputuskan server; halaman ini hanya menampilkan dan mengirim tindakan petugas. */
(function () {
  var C = window.ASDRIVE_TRACK;
  if (!C || !window.L) return;

  var POLL_MS = 5000;
  var SIREN_EVERY_MS = 25000;

  var $ = function (id) { return document.getElementById(id); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var fill = function (tpl, id) { return tpl.replace('__ID__', encodeURIComponent(id)); };
  var COLORS = { success: '#16a34a', warning: '#f59e0b', danger: '#dc2626', primary: '#fc5f00', secondary: '#6b7280' };

  var els = { list: $('trkList'), alerts: $('trkAlerts'), detail: $('trkDetail'), live: $('trkLive'), updated: $('trkUpdated'), count: $('trkSideCount') };
  var state = { data: null, selected: C.focus || null, markers: {}, trailLayer: null, trailFor: null, fitted: false, lastSiren: 0, sirenIds: {}, sirenSeen: false, pageAt: Date.now(), busy: false, userMoved: false };

  // ---------- peta ----------
  var office = C.office && C.office.lat != null ? [C.office.lat, C.office.lng] : [-6.2088, 106.8456];
  var map = L.map('trkMap', { zoomControl: true }).setView(office, 12);
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(map);
  map.on('dragstart zoomstart', function (e) { if (e && e.originalEvent !== undefined) state.userMoved = true; });
  if (C.office && C.office.lat != null) {
    L.marker(office, { icon: pin('#374151', 'bi-building'), title: C.office.name || 'Kantor' }).addTo(map).bindTooltip(C.office.name || 'Kantor');
  }

  function pin(color, icon, pulse) {
    return L.divIcon({
      className: 'trk-pin-wrap',
      html: '<span class="trk-pin' + (pulse ? ' pulse' : '') + '" style="--c:' + color + '"><i class="bi ' + icon + '"></i></span>',
      iconSize: [34, 34], iconAnchor: [17, 34], popupAnchor: [0, -30],
    });
  }
  function vehicleIcon(t) {
    var c = COLORS[t.state.color] || COLORS.secondary;
    var icon = t.state.key === 'arrived' ? 'bi-flag-fill' : t.state.key === 'location_off' || t.state.key === 'signal_lost' ? 'bi-exclamation-lg' : 'bi-car-front-fill';
    return pin(c, icon, t.live && (t.state.key === 'location_off' || t.state.key === 'signal_lost' || t.alerts.length > 0));
  }

  // ---------- jaringan ----------
  function request(url, opts) {
    opts = opts || {};
    var headers = { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
    if (opts.body) { headers['Content-Type'] = 'application/json'; headers['X-CSRF-TOKEN'] = C.csrf; }
    return fetch(url, { method: opts.method || 'GET', headers: headers, credentials: 'same-origin', body: opts.body ? JSON.stringify(opts.body) : undefined })
      .then(function (r) {
        if (r.status === 401 || r.status === 419) { location.reload(); throw new Error('sesi'); }
        return r.json().catch(function () { return {}; }).then(function (j) { j._status = r.status; return j; });
      });
  }
  function say(msg, type) { if (window.adToast) window.adToast(msg, type || 'info'); }
  function firstError(j) {
    if (j && j.errors) { var k = Object.keys(j.errors)[0]; if (k) return j.errors[k][0]; }
    return (j && j.message) || 'Terjadi kesalahan. Coba lagi.';
  }

  // ---------- pengambilan data ----------
  function load() {
    if (state.busy) return;
    state.busy = true;
    var url = C.dataUrl + (state.selected ? '?focus=' + encodeURIComponent(state.selected) : '');
    request(url).then(function (d) {
      if (!d.tracks) throw new Error('data');
      state.data = d;
      render();
      els.live.classList.remove('off');
      els.updated.textContent = 'Diperbarui ' + d.generated_at + ' · tiap 5 detik';
    }).catch(function () {
      els.live.classList.add('off');
      els.updated.textContent = 'Terputus, mencoba lagi dalam 5 detik';
    }).then(function () { state.busy = false; });
  }

  // ---------- tampilan ----------
  function render() {
    var d = state.data;
    document.querySelectorAll('#trkCounts [data-c]').forEach(function (el) {
      var v = d.counts[el.getAttribute('data-c')]; if (v == null) return;
      if (el.textContent !== String(v)) { el.textContent = v; el.classList.remove('bump'); void el.offsetWidth; el.classList.add('bump'); }
    });
    setNavBadge(d.counts.alerts);
    renderAlerts(d);
    renderList(d);
    renderMarkers(d);
    renderDetail(d);
    handleSiren(d);
    if (!state.fitted) { fitAll(d); }
  }

  function setNavBadge(n) {
    var b = $('navTripAlerts'); if (!b) return;
    b.textContent = n > 99 ? '99+' : String(n); b.hidden = !(n > 0);
  }

  function pill(t) { return '<span class="trk-pill c-' + esc(t.state.color) + '">' + esc(t.state.label) + '</span>'; }

  function renderList(d) {
    var rows = d.tracks;
    els.list.removeAttribute('aria-busy');
    els.count.textContent = rows.length ? rows.length + ' perjalanan' : '';
    if (!rows.length) {
      els.list.innerHTML = '<div class="trk-empty"><i class="bi bi-geo-alt"></i><b>Belum ada perjalanan yang dipantau</b><span>Perjalanan muncul di sini setelah peminjam mengambil kendaraan dan menyalakan lokasi ponselnya.</span></div>';
      return;
    }
    var html = rows.map(function (t) {
      var meta = [];
      if (t.live && t.speed_kph != null && t.state.key !== 'location_off') meta.push('<span><i class="bi bi-speedometer2"></i>' + t.speed_kph + ' km/jam</span>');
      if (t.distance_text && t.live) meta.push('<span><i class="bi bi-flag"></i>' + esc(t.distance_text) + ' lagi</span>');
      if (t.position && t.live) meta.push('<span><i class="bi bi-clock"></i>' + esc(t.position.ago || '') + '</span>');
      if (!t.live && t.ended_at) meta.push('<span><i class="bi bi-clock"></i>Selesai ' + esc(t.ended_at) + '</span>');
      var alert = t.alerts.length ? '<span class="trk-badge-alert"><i class="bi bi-exclamation-triangle-fill"></i>' + t.alerts.length + '</span>' : '';
      return '<button type="button" class="trk-item' + (state.selected === t.booking_id ? ' on' : '') + (t.live ? '' : ' done') + '" data-b="' + t.booking_id + '">' +
        '<div class="top"><b>' + esc(t.vehicle.plate || t.vehicle.name || 'Kendaraan') + '</b>' + alert + pill(t) + '</div>' +
        '<div class="who">' + esc(t.driver.name || '-') + ' &rarr; ' + esc(t.destination || '-') + '</div>' +
        '<div class="meta">' + meta.join('') + '</div></button>';
    }).join('');
    if (els.list._html !== html) { els.list.innerHTML = html; els.list._html = html; }
  }

  function renderAlerts(d) {
    var list = d.alerts;
    if (!list.length) {
      var calm = '<div class="trk-calm"><i class="bi bi-check-circle-fill"></i>Tidak ada peringatan. Semua perjalanan berjalan normal.</div>';
      if (els.alerts._html !== calm) { els.alerts.innerHTML = calm; els.alerts._html = calm; }
      return;
    }
    var soundOff = window.adAlarm && !window.adAlarm.isOn() && list.some(function (a) { return a.severity === 'critical' && a.status === 'open'; });
    var html = (soundOff ? '<div class="trk-sound-note"><i class="bi bi-volume-mute-fill"></i><span>Bunyi alarm di perangkat ini belum aktif, sehingga peringatan kritis tidak berbunyi.</span><button type="button" class="btn btn-sm btn-light" data-act="enable-sound">Aktifkan bunyi</button></div>' : '') +
      list.map(function (a) {
        var crit = a.severity === 'critical';
        var tel = a.tel ? '<a class="btn btn-sm btn-success" href="' + esc(a.tel) + '"><i class="bi bi-telephone-fill me-1"></i>Telepon ' + esc(a.phone) + '</a>'
          : '<a class="btn btn-sm btn-outline-secondary" href="' + esc(C.editUserUrl) + '" title="Nomor telepon karyawan belum diisi"><i class="bi bi-telephone-x me-1"></i>Nomor belum diisi</a>';
        var ack = a.status === 'open' ? '<button type="button" class="btn btn-sm btn-outline-primary" data-act="ack" data-id="' + a.id + '"><i class="bi bi-hand-index-thumb me-1"></i>Saya tangani</button>' : '<span class="small text-muted">Ditangani</span>';
        return '<div class="trk-alert ' + (crit ? 'critical' : 'warning') + '" data-alert="' + a.id + '">' +
          '<div class="ic"><i class="bi ' + (crit ? 'bi-exclamation-octagon-fill' : 'bi-exclamation-triangle-fill') + '"></i></div>' +
          '<div class="tx"><b>' + esc(a.label) + ' &middot; ' + esc(a.plate || a.vehicle || '') + '</b>' +
          '<span>' + esc(a.driver || '-') + ' &middot; sejak ' + esc(a.started) + ' (' + esc(a.since) + ')' + (a.phone_alarm_count ? ' &middot; alarm ponsel ' + a.phone_alarm_count + 'x' : '') + (a.driver_ack ? ' &middot; peminjam menjawab ' + esc(a.driver_ack) : '') + '</span>' +
          (a.title ? '<span class="note">' + esc(a.title) + '</span>' : '') + '</div>' +
          '<div class="act">' + tel +
          '<button type="button" class="btn btn-sm btn-outline-secondary" data-act="show" data-b="' + a.booking_id + '"><i class="bi bi-geo-alt me-1"></i>Lihat di peta</button>' + ack +
          '<button type="button" class="btn btn-sm btn-outline-danger" data-act="resolve" data-id="' + a.id + '"><i class="bi bi-check2-circle me-1"></i>Selesaikan</button></div></div>';
      }).join('');
    if (els.alerts._html !== html) { els.alerts.innerHTML = html; els.alerts._html = html; }
  }

  function renderMarkers(d) {
    var seen = {};
    d.tracks.forEach(function (t) {
      if (!t.position) return;
      seen[t.booking_id] = true;
      var ll = [t.position.lat, t.position.lng];
      var m = state.markers[t.booking_id];
      var iconKey = t.state.key + '|' + t.alerts.length + '|' + t.live;
      if (!m) {
        m = L.marker(ll, { icon: vehicleIcon(t), zIndexOffset: t.live ? 500 : 0 }).addTo(map);
        m.on('click', function () { select(t.booking_id, true); });
        state.markers[t.booking_id] = m; m._iconKey = iconKey;
      } else {
        glide(m, ll);
        if (m._iconKey !== iconKey) { m.setIcon(vehicleIcon(t)); m._iconKey = iconKey; }
      }
      m.bindTooltip((t.vehicle.plate || '') + ' · ' + (t.speed_kph != null && t.live ? t.speed_kph + ' km/jam' : t.state.label), { direction: 'top', offset: [0, -30] });
    });
    Object.keys(state.markers).forEach(function (k) { if (!seen[k]) { map.removeLayer(state.markers[k]); delete state.markers[k]; } });
  }

  // Marker berpindah mulus (bukan melompat) dari posisi lama ke posisi baru.
  function glide(m, to) {
    var from = m.getLatLng();
    if (Math.abs(from.lat - to[0]) < 1e-7 && Math.abs(from.lng - to[1]) < 1e-7) return;
    if (m._raf) cancelAnimationFrame(m._raf);
    var t0 = null, dur = 900;
    (function step(ts) {
      if (t0 === null) t0 = ts;
      var k = Math.min(1, (ts - t0) / dur), e = k < .5 ? 2 * k * k : 1 - Math.pow(-2 * k + 2, 2) / 2;
      m.setLatLng([from.lat + (to[0] - from.lat) * e, from.lng + (to[1] - from.lng) * e]);
      if (k < 1) m._raf = requestAnimationFrame(step);
    })(performance.now());
  }

  function fitAll(d) {
    var pts = [];
    d.tracks.forEach(function (t) { if (t.live && t.position) pts.push([t.position.lat, t.position.lng]); });
    if (!pts.length) { state.fitted = true; return; }
    if (state.selected) { state.fitted = true; return; }
    map.fitBounds(L.latLngBounds(pts).pad(0.3), { maxZoom: 15, animate: true });
    state.fitted = true;
  }

  function find(id) { return state.data && state.data.tracks.filter(function (t) { return t.booking_id === id; })[0]; }

  function select(id, fromMap) {
    state.selected = id;
    state.userMoved = false;
    els.list._html = null;
    if (state.data) { renderList(state.data); renderDetail(state.data); }
    var t = find(id);
    if (t && t.position) map.flyTo([t.position.lat, t.position.lng], Math.max(map.getZoom(), 15), { duration: .8 });
    loadTrail(id);
    if (!fromMap) { var el = els.list.querySelector('[data-b="' + id + '"]'); if (el && el.scrollIntoView) el.scrollIntoView({ block: 'nearest', behavior: 'smooth' }); }
  }

  function clearTrail() { if (state.trailLayer) { map.removeLayer(state.trailLayer); state.trailLayer = null; } state.trailFor = null; }

  function decode(str) {
    var i = 0, lat = 0, lng = 0, out = [];
    while (i < str.length) {
      var b, shift = 0, res = 0;
      do { b = str.charCodeAt(i++) - 63; res |= (b & 31) << shift; shift += 5; } while (b >= 32);
      lat += (res & 1) ? ~(res >> 1) : (res >> 1);
      shift = 0; res = 0;
      do { b = str.charCodeAt(i++) - 63; res |= (b & 31) << shift; shift += 5; } while (b >= 32);
      lng += (res & 1) ? ~(res >> 1) : (res >> 1);
      out.push([lat / 1e5, lng / 1e5]);
    }
    return out;
  }

  function loadTrail(id) {
    clearTrail();
    state.trailFor = id;
    request(fill(C.trailUrl, id)).then(function (tr) {
      if (state.trailFor !== id || !tr.points) return;
      var g = L.layerGroup();
      if (tr.route_polyline) { try { L.polyline(decode(tr.route_polyline), { color: '#6b7280', weight: 4, opacity: .55, dashArray: '8 8' }).addTo(g); } catch (e) {} }
      var ll = tr.points.map(function (p) { return [p.lat, p.lng]; });
      if (ll.length > 1) L.polyline(ll, { color: '#fc5f00', weight: 5, opacity: .9, lineJoin: 'round' }).addTo(g);
      if (tr.start) L.marker([tr.start.lat, tr.start.lng], { icon: pin('#0ea5e9', 'bi-play-fill') }).bindTooltip('Titik awal: ' + (tr.start.name || '')).addTo(g);
      if (tr.dest) L.marker([tr.dest.lat, tr.dest.lng], { icon: pin('#111827', 'bi-flag-fill') }).bindTooltip('Tujuan: ' + (tr.dest.name || '')).addTo(g);
      g.addTo(map); state.trailLayer = g;
    });
  }

  function renderDetail(d) {
    var t = state.selected ? find(state.selected) : null;
    if (!t) { els.detail.hidden = true; if (state.selected && d.tracks.length) { /* perjalanan sudah tidak ada di daftar */ } return; }
    var tel = t.driver.tel ? '<a class="btn btn-sm btn-success" href="' + esc(t.driver.tel) + '"><i class="bi bi-telephone-fill me-1"></i>Telepon peminjam</a>'
      : '<a class="btn btn-sm btn-outline-secondary" href="' + esc(C.editUserUrl) + '"><i class="bi bi-telephone-x me-1"></i>Nomor telepon belum diisi</a>';
    var acts = t.live
      ? tel +
        '<button type="button" class="btn btn-sm btn-outline-primary" data-act="ping" data-b="' + t.booking_id + '"><i class="bi bi-bell me-1"></i>Peringatkan lewat aplikasi</button>' +
        '<button type="button" class="btn btn-sm btn-outline-danger" data-act="end" data-b="' + t.booking_id + '"><i class="bi bi-stop-circle me-1"></i>Akhiri pelacakan</button>'
      : tel;
    var rows = [
      ['Peminjam', esc(t.driver.name || '-') + (t.driver.phone ? ' &middot; ' + esc(t.driver.phone) : '')],
      ['Tujuan', esc(t.destination || '-')],
      ['Tanggal ambil', esc(t.pickup_date)],
      ['Kecepatan', t.live && t.speed_kph != null ? t.speed_kph + ' km/jam <small class="text-muted">(perkiraan dari ponsel)</small>' : '-'],
      ['Jarak ke tujuan', t.distance_text ? esc(t.distance_text) : '-'],
      ['Posisi terakhir', t.position ? esc(t.position.at || '') + ' &middot; ' + esc(t.position.ago || '') + (t.position.accuracy_m ? ' &middot; akurasi ±' + Math.round(t.position.accuracy_m) + ' m' : '') : 'Belum ada'],
    ];
    if (t.location_off_for && t.live) rows.push(['Lokasi mati selama', '<b class="text-danger">' + esc(t.location_off_for) + '</b>']);
    var html = '<div class="trk-detail-head"><div><b>' + esc(t.vehicle.name || '') + '</b> <span class="trk-plate">' + esc(t.vehicle.plate || '') + '</span></div>' + pill(t) +
      '<button type="button" class="btn-close" data-act="close" aria-label="Tutup"></button></div>' +
      '<dl class="trk-dl">' + rows.map(function (r) { return '<div><dt>' + r[0] + '</dt><dd>' + r[1] + '</dd></div>'; }).join('') + '</dl>' +
      '<div class="trk-detail-act">' + acts + '<a class="btn btn-sm btn-light" href="' + esc(t.booking_url) + '"><i class="bi bi-box-arrow-up-right me-1"></i>Buka peminjaman</a></div>' +
      (t.live ? '<p class="trk-desc mt-2 mb-0"><b>Peringatkan lewat aplikasi</b> membunyikan dan menggetarkan ponsel peminjam. <b>Akhiri pelacakan</b> dipakai bila perjalanan selesai di luar sistem.</p>' : '');
    if (els.detail._html !== html) { els.detail.innerHTML = html; els.detail._html = html; }
    els.detail.hidden = false;
  }

  // ---------- sirene untuk peringatan kritis ----------
  function handleSiren(d) {
    var crit = d.alerts.filter(function (a) { return a.severity === 'critical' && a.status === 'open'; });
    var first = !state.sirenSeen; state.sirenSeen = true;
    crit.forEach(function (a) { state.sirenIds[a.id] = true; });
    if (!crit.length || !window.adAlarm) return;
    var now = Date.now();
    // Saat halaman baru dibuka dengan peringatan yang belum ditangani: bunyi langsung. Peringatan yang baru muncul
    // dibunyikan oleh pemantau notifikasi; di sini hanya diulang bila lama belum ditangani.
    if ((first && !state.lastSiren) || (state.lastSiren && now - state.lastSiren > SIREN_EVERY_MS) || (!first && !state.lastSiren && now - state.pageAt > SIREN_EVERY_MS)) {
      state.lastSiren = now; window.adAlarm.beep();
    }
  }

  // ---------- tindakan ----------
  function openNote(opts) {
    return new Promise(function (resolve) {
      var modalEl = $('trkModal'), form = $('trkModalForm'), note = $('trkNote'), ok = $('trkModalOk');
      $('trkModalTitle').textContent = opts.title; $('trkModalHelp').textContent = opts.help || '';
      $('trkNoteLabel').textContent = opts.label || 'Catatan'; $('trkNoteErr').textContent = opts.error || 'Catatan wajib diisi.';
      note.value = ''; note.classList.remove('is-invalid'); ok.textContent = opts.ok || 'Simpan';
      ok.className = 'btn ' + (opts.danger ? 'btn-danger' : 'btn-primary');
      var modal = bootstrap.Modal.getOrCreateInstance(modalEl), done = false;
      function onSubmit(e) {
        e.preventDefault();
        if (opts.required && !note.value.trim()) { note.classList.add('is-invalid'); note.focus(); return; }
        done = true; cleanup(); modal.hide(); resolve(note.value.trim());
      }
      function onHide() { cleanup(); if (!done) resolve(null); }
      function cleanup() { form.removeEventListener('submit', onSubmit); modalEl.removeEventListener('hidden.bs.modal', onHide); }
      form.addEventListener('submit', onSubmit); modalEl.addEventListener('hidden.bs.modal', onHide);
      modalEl.addEventListener('shown.bs.modal', function f() { note.focus(); modalEl.removeEventListener('shown.bs.modal', f); });
      modal.show();
    });
  }

  function act(btn, fn) {
    if (btn) { btn.disabled = true; }
    return fn().then(function (j) {
      say(j.message || (j.ok ? 'Berhasil.' : firstError(j)), j.ok ? 'ok' : 'err');
      load();
    }).catch(function () { say('Permintaan gagal. Periksa koneksi lalu coba lagi.', 'err'); })
      .then(function () { if (btn) btn.disabled = false; });
  }

  function onClick(e) {
    var item = e.target.closest('.trk-item');
    if (item && els.list.contains(item)) { select(parseInt(item.getAttribute('data-b'), 10)); return; }
    var b = e.target.closest('[data-act]');
    if (!b) return;
    var a = b.getAttribute('data-act'), id = b.getAttribute('data-id'), bid = parseInt(b.getAttribute('data-b'), 10);
    if (a === 'enable-sound') { var t = $('alertToggle'); if (t) t.click(); setTimeout(function () { if (state.data) { els.alerts._html = null; renderAlerts(state.data); } }, 400); }
    else if (a === 'show') { select(bid); }
    else if (a === 'close') { state.selected = null; clearTrail(); els.list._html = null; els.detail.hidden = true; renderList(state.data); }
    else if (a === 'ack') { act(b, function () { return request(fill(C.alertUrl, id), { method: 'POST', body: { action: 'acknowledge' } }); }); }
    else if (a === 'resolve') {
      openNote({ title: 'Selesaikan peringatan', help: 'Tulis hasil penanganan, mis. "Peminjam dihubungi, lokasi sudah dinyalakan kembali".', label: 'Catatan penanganan', required: true, ok: 'Selesaikan' })
        .then(function (n) { if (n) act(b, function () { return request(fill(C.alertUrl, id), { method: 'POST', body: { action: 'resolve', note: n } }); }); });
    }
    else if (a === 'ping') {
      openNote({ title: 'Peringatkan peminjam lewat aplikasi', help: 'Ponsel peminjam akan berbunyi dan bergetar sampai ia menjawab. Pesan boleh dikosongkan.', label: 'Pesan untuk peminjam (opsional)', required: false, ok: 'Kirim peringatan' })
        .then(function (n) { if (n !== null) act(b, function () { return request(fill(C.pingUrl, bid), { method: 'POST', body: { message: n || null } }); }); });
    }
    else if (a === 'end') {
      openNote({ title: 'Akhiri pelacakan perjalanan', help: 'Aplikasi peminjam akan berhenti membagikan lokasi. Gunakan hanya bila perjalanan memang sudah selesai atau aplikasi bermasalah.', label: 'Alasan', error: 'Alasan wajib diisi.', required: true, ok: 'Akhiri pelacakan', danger: true })
        .then(function (n) { if (n) act(b, function () { return request(fill(C.endUrl, bid), { method: 'POST', body: { note: n } }); }); });
    }
  }
  document.addEventListener('click', function (e) { if (e.target.closest('.trk-layout, #trkAlerts')) onClick(e); });

  // ---------- mulai ----------
  if (C.focus) { setTimeout(function () { select(C.focus); }, 600); }
  load();
  setInterval(function () { if (document.visibilityState === 'visible') load(); }, POLL_MS);
  document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'visible') load(); });
  window.addEventListener('load', function () { setTimeout(function () { map.invalidateSize(); }, 200); });
})();
