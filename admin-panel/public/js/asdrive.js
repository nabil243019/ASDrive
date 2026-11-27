/* ASDrive - skrip umum dasbor administrator */
(function () {
  'use strict';

  // ---- Tema Terang / Gelap / Ikuti sistem ----
  var root = document.documentElement;
  var media = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
  function storedMode() { try { return localStorage.getItem('ad-theme') || 'system'; } catch (e) { return 'system'; } }
  function applyTheme(mode) {
    var dark = mode === 'dark' || (mode === 'system' && media && media.matches);
    root.setAttribute('data-bs-theme', dark ? 'dark' : 'light');
    root.setAttribute('data-ad-theme-mode', mode);
    document.querySelectorAll('[data-theme-set]').forEach(function (b) {
      b.classList.toggle('active', b.getAttribute('data-theme-set') === mode);
    });
    document.querySelectorAll('[data-theme-icon]').forEach(function (i) {
      i.style.display = i.getAttribute('data-theme-icon') === (dark ? 'dark' : 'light') ? '' : 'none';
    });
    window.dispatchEvent(new CustomEvent('adtheme', { detail: { dark: dark, mode: mode } }));
  }
  document.querySelectorAll('[data-theme-set]').forEach(function (b) {
    b.addEventListener('click', function () {
      var mode = b.getAttribute('data-theme-set');
      try { localStorage.setItem('ad-theme', mode); } catch (e) { /* penyimpanan diblokir: tema berlaku untuk halaman ini saja */ }
      applyTheme(mode);
    });
  });
  if (media && media.addEventListener) {
    media.addEventListener('change', function () { if (storedMode() === 'system') applyTheme('system'); });
  }
  window.adThemeIsDark = function () { return root.getAttribute('data-bs-theme') === 'dark'; };
  applyTheme(storedMode());

  // Konfirmasi tindakan penting (<form data-confirm="...">) ditangani dialog khusus di admin-motion.js (adConfirm).

  // Menu samping pada layar kecil
  var sidebar = document.getElementById('sidebar');
  var backdrop = document.getElementById('sidebarBackdrop');
  var toggle = document.getElementById('menuToggle');
  function setSidebar(open) {
    if (!sidebar) return;
    sidebar.classList.toggle('open', open);
    if (backdrop) backdrop.classList.toggle('show', open);
  }
  if (toggle) toggle.addEventListener('click', function () { setSidebar(!sidebar.classList.contains('open')); });
  if (backdrop) backdrop.addEventListener('click', function () { setSidebar(false); });

  // Pemilih tanggal & waktu (kalender dropdown berbahasa Indonesia)
  if (window.flatpickr) {
    var id = window.flatpickr.l10ns && window.flatpickr.l10ns.id;
    if (id) window.flatpickr.localize(id);

    document.querySelectorAll('.js-datetime').forEach(function (el) {
      window.flatpickr(el, {
        enableTime: true, time_24hr: true, minuteIncrement: 5, disableMobile: true,
        dateFormat: 'Y-m-d H:i', altInput: true, altFormat: 'j F Y, H:i', allowInput: false,
        minDate: el.dataset.min === 'now' ? 'today' : null,
      });
    });

    document.querySelectorAll('.js-date').forEach(function (el) {
      var opts = { disableMobile: true, dateFormat: 'Y-m-d', altInput: true, altFormat: 'j M Y', allowInput: false };
      if (el.dataset.min === 'today') opts.minDate = 'today';
      if (el.dataset.maxDays) opts.maxDate = new Date(Date.now() + Number(el.dataset.maxDays) * 86400000);
      window.flatpickr(el, opts);
    });
  }

  // Alert sukses menghilang otomatis
  document.querySelectorAll('.alert-auto').forEach(function (el) {
    setTimeout(function () {
      el.classList.remove('show');
      setTimeout(function () { el.remove(); }, 400);
    }, 6000);
  });
})();
