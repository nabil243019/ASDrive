/* ASDrive - Kalender Jadwal admin.
 * Kisi bulan dengan angka agenda aktif per tanggal; klik tanggal membuka rincian di bawah kalender.
 * Data selalu dibaca dari server (database yang sama dengan aplikasi teknisi) dan disegarkan otomatis,
 * jadi angka bertambah/berkurang/hilang saat pesanan dibuat, disetujui, selesai, dibatalkan, dll. */
(function () {
  'use strict';

  var root = document.getElementById('agenda-cal');
  if (!root) return;

  var POLL_MS = 15000;
  var BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
  var HARI = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];

  var els = {
    grid: document.getElementById('cal-grid'),
    title: document.getElementById('cal-title'),
    sync: document.getElementById('cal-sync'),
    error: document.getElementById('cal-error'),
    vehicle: document.getElementById('calendar-vehicle'),
    prev: document.getElementById('cal-prev'),
    next: document.getElementById('cal-next'),
    today: document.getElementById('cal-today'),
    detail: document.getElementById('cal-detail'),
    detailTitle: document.getElementById('cal-detail-title'),
    detailSub: document.getElementById('cal-detail-sub'),
    detailBody: document.getElementById('cal-detail-body'),
    back: document.getElementById('cal-back')
  };

  var state = {
    year: 0, month: 0,      // bulan yang tampil (month: 1-12)
    selected: null,         // 'YYYY-MM-DD' atau null
    days: {},               // ringkasan: { 'YYYY-MM-DD': {total, pending} }
    lastSync: null,
    seq: 0                  // penanda permintaan terbaru (abaikan balasan usang)
  };

  /* ---------- util tanggal (string murni, tanpa zona waktu peramban) ---------- */
  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function key(y, m, d) { return y + '-' + pad(m) + '-' + pad(d); }
  function parts(k) { var p = k.split('-'); return { y: +p[0], m: +p[1], d: +p[2] }; }
  function utc(y, m, d) { return new Date(Date.UTC(y, m - 1, d)); }
  function fromUtc(dt) { return key(dt.getUTCFullYear(), dt.getUTCMonth() + 1, dt.getUTCDate()); }
  function addDays(k, n) { var p = parts(k); var dt = utc(p.y, p.m, p.d); dt.setUTCDate(dt.getUTCDate() + n); return fromUtc(dt); }
  function monthKey() { return state.year + '-' + pad(state.month); }

  function todayKey() {
    try {
      return new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Jakarta', year: 'numeric', month: '2-digit', day: '2-digit' }).format(new Date());
    } catch (e) {
      var n = new Date();
      return key(n.getFullYear(), n.getMonth() + 1, n.getDate());
    }
  }

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  /** Daftar tanggal kisi bulan (Senin–Minggu), sama dengan aturan server. */
  function gridDates() {
    var first = key(state.year, state.month, 1);
    var dow = (utc(state.year, state.month, 1).getUTCDay() + 6) % 7; // Senin = 0
    var start = addDays(first, -dow);
    var daysInMonth = new Date(Date.UTC(state.year, state.month, 0)).getUTCDate();
    var total = Math.ceil((dow + daysInMonth) / 7) * 7;
    var out = [];
    for (var i = 0; i < total; i++) out.push(addDays(start, i));
    return out;
  }

  /* ---------- kisi kalender ---------- */
  function badgeTitle(info) {
    var t = info.total + ' agenda peminjaman aktif';
    if (info.pending) t += ' (' + info.pending + ' menunggu persetujuan)';
    return t;
  }

  function longDate(k) {
    var p = parts(k);
    return p.d + ' ' + BULAN[p.m - 1] + ' ' + p.y;
  }

  function renderGrid() {
    var today = todayKey();
    var html = HARI.map(function (h) { return '<div class="cal-head">' + h + '</div>'; }).join('');

    gridDates().forEach(function (k) {
      var p = parts(k);
      var info = state.days[k];
      var cls = 'cal-day';
      if (p.m !== state.month) cls += ' is-other';
      if (k === today) cls += ' is-today';
      if (info && info.total > 0) cls += ' has-agenda';
      if (k === state.selected) cls += ' is-open';

      var label = longDate(k) + (info && info.total > 0 ? ', ' + badgeTitle(info) : ', tidak ada agenda');
      html += '<button type="button" class="' + cls + '" data-date="' + k + '" aria-pressed="' + (k === state.selected ? 'true' : 'false') + '" aria-label="' + esc(label) + '"' +
        (info && info.total > 0 ? ' title="' + esc(badgeTitle(info)) + '"' : '') + '>' +
        '<span class="cal-num">' + p.d + '</span>' +
        (info && info.total > 0 ? '<span class="cal-badge' + (info.pending ? ' has-pending' : '') + '">' + info.total + '</span>' : '') +
        '</button>';
    });

    els.grid.innerHTML = html;
    els.grid.classList.toggle('is-compact', !!state.selected);
    els.title.textContent = BULAN[state.month - 1] + ' ' + state.year;
  }

  /* ---------- rincian tanggal ---------- */
  function row(b, isHistory) {
    var meta = [];
    if (b.user) meta.push('<i class="bi bi-person me-1"></i>' + esc(b.user));
    if (b.phone) meta.push('<i class="bi bi-telephone me-1"></i>' + esc(b.phone));
    var lines = [];
    lines.push('<div><span class="plate">' + esc(b.plate) + '</span> <span class="text-muted">· ' + esc(b.vehicle) + '</span></div>');
    if (meta.length) lines.push('<div class="meta">' + meta.join(' &nbsp; ') + '</div>');
    lines.push('<div class="meta"><i class="bi bi-calendar-event me-1"></i>Tanggal ambil ' + esc(b.pickup_date) + '</div>');
    if (b.destination) lines.push('<div class="meta"><i class="bi bi-geo-alt me-1"></i>' + esc(b.destination) + '</div>');
    if (b.purpose) lines.push('<div class="meta"><i class="bi bi-card-text me-1"></i>' + esc(b.purpose) + '</div>');
    if (!isHistory) lines.push('<div class="mt-1"><span class="cal-role">' + esc(b.role_label) + '</span></div>');

    var action = b.status === 'pending' ? 'Tinjau &amp; putuskan' : 'Buka detail';
    return '<div class="cal-item st-' + esc(b.status) + (isHistory ? ' is-history' : '') + '">' +
      '<div>' + lines.join('') + '</div>' +
      '<div class="text-end">' +
        '<span class="badge text-bg-' + esc(b.status_color) + '">' + esc(b.status_label) + '</span>' +
        '<div class="mt-2"><a class="btn btn-sm btn-outline-primary" href="' + esc(b.url) + '">' + action + '</a></div>' +
      '</div></div>';
  }

  function renderDetail(d) {
    if (!state.selected) { els.detail.classList.add('d-none'); return; }
    els.detail.classList.remove('d-none');

    if (!d) {
      els.detailTitle.textContent = longDate(state.selected);
      els.detailSub.textContent = '';
      els.detailBody.innerHTML = '<div class="cal-empty">Memuat rincian…</div>';
      return;
    }

    els.detailTitle.textContent = d.label;
    var sub = d.total + ' agenda aktif';
    if (d.pending) sub += ' · ' + d.pending + ' menunggu persetujuan';
    els.detailSub.textContent = sub;

    var html = '';
    if (!d.active.length && !d.history.length) {
      html = '<div class="cal-empty"><i class="bi bi-calendar2-x fs-3 d-block mb-2"></i>Tidak ada agenda dan data peminjaman di tanggal ini.</div>';
    } else {
      if (d.active.length) {
        html += '<div class="cal-section-title">Agenda aktif (' + d.active.length + ')</div>' + d.active.map(function (b) { return row(b, false); }).join('');
      } else {
        html += '<div class="cal-empty">Tidak ada agenda aktif di tanggal ini.</div>';
      }
      if (d.history.length) {
        html += '<div class="cal-section-title">Riwayat tanggal ini: selesai / dibatalkan / ditolak (' + d.history.length + ')</div>' + d.history.map(function (b) { return row(b, true); }).join('');
      }
    }
    els.detailBody.innerHTML = html;
  }

  /* ---------- ambil data ---------- */
  function showError(msg) {
    if (!msg) { els.error.classList.add('d-none'); els.error.textContent = ''; return; }
    els.error.textContent = msg;
    els.error.classList.remove('d-none');
  }

  function renderSync(failed) {
    var btn = ' <button type="button" class="btn btn-link btn-sm p-0 align-baseline" id="cal-refresh">Segarkan</button>';
    if (failed) {
      els.sync.innerHTML = 'Koneksi terputus, mencoba lagi…' + btn;
    } else if (state.lastSync) {
      els.sync.innerHTML = 'Diperbarui ' + esc(state.lastSync) + ' · otomatis tiap 15 detik' + btn;
    }
    var r = document.getElementById('cal-refresh');
    if (r) r.addEventListener('click', function () { load(true); });
  }

  function load(userAction) {
    var seq = ++state.seq;
    var q = new URLSearchParams({ month: monthKey() });
    if (state.selected) q.set('date', state.selected);
    if (els.vehicle.value) q.set('vehicle_id', els.vehicle.value);
    if (userAction) els.grid.classList.add('is-loading');

    return fetch(root.dataset.url + '?' + q.toString(), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin', cache: 'no-store' })
      .then(function (r) {
        if (r.status === 401 || r.status === 419) { window.location.reload(); throw new Error('sesi'); }
        if (r.status === 422) {
          return r.json().then(function (j) { throw new Error(j.message || 'Parameter kalender tidak valid.'); });
        }
        if (!r.ok) throw new Error('Server mengembalikan status ' + r.status + '.');
        return r.json();
      })
      .then(function (j) {
        if (seq !== state.seq) return; // balasan usang
        state.days = j.days || {};
        state.lastSync = j.generated_at;
        showError('');
        renderGrid();
        renderSync(false);
        if (state.selected) renderDetail(j.detail);
      })
      .catch(function (e) {
        if (seq !== state.seq || e.message === 'sesi') return;
        showError('Gagal memuat data kalender. ' + (e.message || '') + ' Data yang tampil mungkin belum terbaru.');
        renderSync(true);
      })
      .then(function () { if (seq === state.seq) els.grid.classList.remove('is-loading'); });
  }

  /* ---------- aksi ---------- */
  function go(deltaMonths) {
    var dt = utc(state.year, state.month + deltaMonths, 1);
    state.year = dt.getUTCFullYear();
    state.month = dt.getUTCMonth() + 1;
    state.days = {};
    renderGrid();
    load(true);
  }

  function selectDate(k) {
    var p = parts(k);
    var changedMonth = p.y !== state.year || p.m !== state.month;
    state.selected = k;
    if (changedMonth) { state.year = p.y; state.month = p.m; state.days = {}; }
    renderGrid();
    renderDetail(null);
    load(true);
    els.detail.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }

  function closeDetail() {
    var was = state.selected;
    state.selected = null;
    els.detail.classList.add('d-none');
    renderGrid();
    if (was) {
      var b = els.grid.querySelector('[data-date="' + was + '"]');
      if (b) b.focus({ preventScroll: true });
    }
    root.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }

  els.grid.addEventListener('click', function (ev) {
    var btn = ev.target.closest('[data-date]');
    if (!btn) return;
    var k = btn.getAttribute('data-date');
    if (k === state.selected) closeDetail(); else selectDate(k);
  });
  els.back.addEventListener('click', closeDetail);
  els.prev.addEventListener('click', function () { go(-1); });
  els.next.addEventListener('click', function () { go(1); });
  els.today.addEventListener('click', function () {
    var t = parts(todayKey());
    state.year = t.y; state.month = t.m; state.days = {};
    renderGrid();
    load(true);
  });
  els.vehicle.addEventListener('change', function () { load(true); });
  document.addEventListener('keydown', function (ev) {
    if (ev.key === 'Escape' && state.selected) closeDetail();
  });

  /* ---------- segarkan otomatis ---------- */
  var timer = null;
  function startPolling() {
    stopPolling();
    timer = setInterval(function () { if (document.visibilityState === 'visible') load(false); }, POLL_MS);
  }
  function stopPolling() { if (timer) { clearInterval(timer); timer = null; } }
  document.addEventListener('visibilitychange', function () {
    if (document.visibilityState === 'visible') { load(false); startPolling(); } else { stopPolling(); }
  });

  /* ---------- mulai ---------- */
  var t0 = parts(todayKey());
  state.year = t0.y; state.month = t0.m;
  renderGrid();
  load(true);
  startPolling();
})();
