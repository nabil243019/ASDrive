/* ASDrive - perilaku animasi panel admin: bilah kemajuan, spinner tombol, cegah kirim ganda,
   hitung naik angka dasbor, dan unduhan Excel dengan status yang jelas. Tanpa eval (sesuai CSP). */
(function () {
  'use strict';
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var bar = document.getElementById('ad-progress');
  var timer = null;

  // ---- bilah kemajuan ----
  function progressStart() {
    if (!bar || reduce) return;
    clearInterval(timer);
    var w = 8; bar.style.width = w + '%'; bar.classList.add('on');
    timer = setInterval(function () { w += (90 - w) * 0.08; bar.style.width = w + '%'; }, 200);
  }
  function progressDone() {
    if (!bar) return;
    clearInterval(timer); bar.style.width = '100%';
    document.body.classList.remove('ad-leaving');
    setTimeout(function () { bar.classList.remove('on'); setTimeout(function () { bar.style.width = '0'; }, 260); }, 180);
  }
  window.addEventListener('pageshow', function () {
    progressDone();
    document.querySelectorAll('.btn.is-loading').forEach(function (b) { b.classList.remove('is-loading'); });
    document.querySelectorAll('form[data-submitting]').forEach(function (f) { f.removeAttribute('data-submitting'); });
  });

  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a[href]');
    if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    if (a.target && a.target !== '_self') return;
    if (a.hasAttribute('download') || a.hasAttribute('data-download') || a.hasAttribute('data-bs-toggle')) return;
    var href = a.getAttribute('href') || '';
    if (!href || href.charAt(0) === '#' || /^(javascript|mailto|tel):/i.test(href)) return;
    if (a.origin !== location.origin) return;
    if (a.pathname === location.pathname && a.search === location.search && a.hash) return;
    document.body.classList.add('ad-leaving');
    progressStart();
  });

  // ---- formulir: spinner pada tombol + cegah kirim ganda ----
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form || !form.matches || form.hasAttribute('data-no-loading')) return;
    if (form.getAttribute('data-submitting')) { e.preventDefault(); return; }
    // Tunda satu putaran: bila penangan lain membatalkan (konfirmasi "Batal"/validasi/ajax), jangan tampilkan apa pun.
    setTimeout(function () {
      if (e.defaultPrevented) return;
      form.setAttribute('data-submitting', '1');
      var btn = e.submitter && e.submitter.classList && e.submitter.classList.contains('btn') ? e.submitter : form.querySelector('.btn[type=submit], button.btn:not([type])');
      if (btn) btn.classList.add('is-loading');
      if (!form.hasAttribute('data-download')) document.body.classList.add('ad-leaving');
      progressStart();
      // Bila respons berupa unduhan (halaman tidak berpindah), pulihkan tombol.
      setTimeout(function () {
        form.removeAttribute('data-submitting');
        if (btn) btn.classList.remove('is-loading');
        progressDone();
      }, 20000);
    }, 0);
  });

  // ---- tundaan berurutan (kartu dan baris tabel) ----
  document.querySelectorAll('[data-stagger]').forEach(function (g) {
    Array.prototype.forEach.call(g.children, function (c, i) { c.style.setProperty('--i', Math.min(i, 9)); });
  });
  document.querySelectorAll('.table-ad tbody').forEach(function (tb) {
    Array.prototype.forEach.call(tb.children, function (tr, i) { if (i < 14) tr.style.setProperty('--i', i); else tr.style.animation = 'none'; });
  });

  // ---- angka dasbor naik halus ----
  if (!reduce) {
    document.querySelectorAll('[data-count]').forEach(function (el) {
      var target = parseInt(el.getAttribute('data-count'), 10);
      if (!isFinite(target) || target <= 0 || target > 100000) return;
      var start = null, dur = 650;
      function step(ts) {
        if (start === null) start = ts;
        var p = Math.min(1, (ts - start) / dur), eased = 1 - Math.pow(1 - p, 3);
        el.textContent = String(Math.round(target * eased));
        if (p < 1) requestAnimationFrame(step); else el.textContent = String(target);
      }
      el.textContent = '0';
      requestAnimationFrame(step);
    });
  }

  // ---- notifikasi kecil ----
  function toast(msg, type, ms) {
    var host = document.getElementById('ad-toasts');
    if (!host) { host = document.createElement('div'); host.id = 'ad-toasts'; host.setAttribute('role', 'status'); host.setAttribute('aria-live', 'polite'); document.body.appendChild(host); }
    var t = document.createElement('div'); t.className = 'ad-toast ' + (type || 'info');
    var ic = document.createElement('i'); ic.className = 'bi ' + (type === 'ok' ? 'bi-check-circle-fill text-success' : type === 'err' ? 'bi-exclamation-triangle-fill text-danger' : 'bi-info-circle-fill');
    var tx = document.createElement('div'); tx.textContent = msg;
    t.appendChild(ic); t.appendChild(tx); host.appendChild(t);
    setTimeout(function () { t.classList.add('out'); setTimeout(function () { t.remove(); }, 300); }, ms || 4200);
    return t;
  }
  window.adToast = toast;

  // ---- dialog konfirmasi (pengganti confirm bawaan peramban) ----
  var TONES = {
    danger:  { icon: 'bi-exclamation-triangle-fill', btn: 'btn-danger' },
    success: { icon: 'bi-check-circle-fill', btn: 'btn-success' },
    warning: { icon: 'bi-question-circle-fill', btn: 'btn-primary' }
  };
  var VERBS = {
    Setujui: 'success', Verifikasi: 'success', Aktifkan: 'success', Tolak: 'danger', Hapus: 'danger',
    Nonaktifkan: 'danger', Batalkan: 'danger', Koreksi: 'warning', Buat: 'warning', Ganti: 'warning', Ubah: 'warning'
  };
  var lastFocus = null;

  function adConfirm(opts) {
    opts = opts || {};
    return new Promise(function (resolve) {
      var verb = (String(opts.message || '').split(/\s+/)[0] || '').replace(/[^A-Za-z]/g, '');
      var tone = opts.tone || VERBS[verb] || 'warning';
      var t = TONES[tone] || TONES.warning;
      var okText = opts.okText || (VERBS[verb] ? 'Ya, ' + verb : 'Ya, Lanjutkan');
      var title = opts.title || (tone === 'danger' ? 'Konfirmasi tindakan' : tone === 'success' ? 'Konfirmasi persetujuan' : 'Konfirmasi');

      lastFocus = document.activeElement;
      var wrap = document.createElement('div');
      wrap.className = 'ad-dlg-backdrop';
      wrap.innerHTML =
        '<div class="ad-dlg ad-dlg-' + tone + '" role="alertdialog" aria-modal="true" aria-labelledby="ad-dlg-t" aria-describedby="ad-dlg-m">' +
          '<div class="ad-dlg-icon"><i class="bi ' + t.icon + '"></i></div>' +
          '<h2 id="ad-dlg-t"></h2><p id="ad-dlg-m"></p>' +
          '<div class="ad-dlg-actions"><button type="button" class="btn btn-outline-secondary" data-no>Batal</button>' +
          '<button type="button" class="btn ' + t.btn + '" data-yes></button></div>' +
        '</div>';
      wrap.querySelector('#ad-dlg-t').textContent = title;
      wrap.querySelector('#ad-dlg-m').textContent = opts.message || 'Lanjutkan tindakan ini?';
      wrap.querySelector('[data-yes]').textContent = okText;
      document.body.appendChild(wrap);
      document.body.classList.add('ad-dlg-open');
      requestAnimationFrame(function () { wrap.classList.add('on'); });

      var yes = wrap.querySelector('[data-yes]'), no = wrap.querySelector('[data-no]');
      (tone === 'danger' ? no : yes).focus();

      function close(result) {
        document.removeEventListener('keydown', onKey, true);
        wrap.classList.remove('on');
        document.body.classList.remove('ad-dlg-open');
        setTimeout(function () { wrap.remove(); }, reduce ? 0 : 200);
        if (lastFocus && lastFocus.focus) { try { lastFocus.focus(); } catch (e) { /* abaikan */ } }
        resolve(result);
      }
      function onKey(e) {
        if (e.key === 'Escape') { e.preventDefault(); close(false); }
        else if (e.key === 'Tab') {
          var f = [no, yes], i = f.indexOf(document.activeElement);
          e.preventDefault(); f[(i + (e.shiftKey ? -1 : 1) + 2) % 2].focus();
        }
      }
      document.addEventListener('keydown', onKey, true);
      yes.addEventListener('click', function () { close(true); });
      no.addEventListener('click', function () { close(false); });
      wrap.addEventListener('mousedown', function (e) { if (e.target === wrap) close(false); });
    });
  }
  window.adConfirm = adConfirm;

  // Semua <form data-confirm="..."> memakai dialog ini. Fase tangkap agar berjalan sebelum penahan kirim ganda.
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!(form.matches && form.matches('form[data-confirm]')) || form.dataset.adConfirmed === '1') return;
    e.preventDefault();
    e.stopImmediatePropagation();
    var submitter = e.submitter || null;
    window.adConfirm({
      message: form.getAttribute('data-confirm'),
      title: form.getAttribute('data-confirm-title') || undefined,
      okText: form.getAttribute('data-confirm-ok') || undefined,
      tone: form.getAttribute('data-confirm-tone') || undefined
    }).then(function (ok) {
      if (!ok) return;
      // Ditunda satu putaran: pengiriman bersarang di tengah peristiwa submit yang sama diabaikan peramban.
      setTimeout(function () {
        form.dataset.adConfirmed = '1';
        if (form.requestSubmit) { form.requestSubmit(submitter); } else { form.submit(); }
        delete form.dataset.adConfirmed;
      }, 0);
    });
  }, true);

  // ---- unduhan Excel: tampilkan proses, simpan berkas, dan laporkan galat dengan jelas ----
  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a[data-download]');
    if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey) return;
    if (!window.fetch || !window.URL || !URL.createObjectURL) return; // peramban lama: biarkan tautan bekerja biasa
    e.preventDefault();
    if (a.classList.contains('is-loading')) return;
    a.classList.add('is-loading'); progressStart();
    var note = toast('Menyiapkan berkas Excel…', 'info', 30000);
    fetch(a.href, { credentials: 'same-origin', headers: { 'Accept': 'application/json, application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' } })
      .then(function (r) {
        if (!r.ok) {
          return r.text().then(function (t) {
            var m = 'Gagal membuat berkas Excel (kode ' + r.status + ').';
            try { var j = JSON.parse(t); if (j.errors) { m = Object.keys(j.errors).map(function (k) { return j.errors[k][0]; })[0]; } else if (j.message) { m = j.message; } } catch (x) {}
            throw new Error(m);
          });
        }
        if ((r.headers.get('Content-Type') || '').indexOf('spreadsheetml') < 0) throw new Error('Server tidak mengembalikan berkas Excel. Muat ulang halaman lalu coba lagi.');
        var cd = r.headers.get('Content-Disposition') || '', name = 'laporan.xlsx';
        var mm = /filename\*?=(?:UTF-8'')?"?([^";]+)"?/i.exec(cd); if (mm) name = decodeURIComponent(mm[1]);
        return r.blob().then(function (b) { return { blob: b, name: name }; });
      })
      .then(function (f) {
        var url = URL.createObjectURL(f.blob), d = document.createElement('a');
        d.href = url; d.download = f.name; document.body.appendChild(d); d.click(); d.remove();
        setTimeout(function () { URL.revokeObjectURL(url); }, 4000);
        note.remove(); toast('Berkas ' + f.name + ' berhasil diunduh.', 'ok', 5000);
      })
      .catch(function (err) { note.remove(); toast(err && err.message ? err.message : 'Gagal mengunduh berkas.', 'err', 7000); })
      .then(function () { a.classList.remove('is-loading'); progressDone(); });
  });
})();
