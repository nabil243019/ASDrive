/* ASDrive - foto odometer (kamera langsung) dan pemindaian QR pos satpam untuk halaman ambil/kembali. */
(function () {
  'use strict';
  var PT = window.PT;

  /** Widget foto. Mengembalikan { blob(), onChange(fn) }. */
  PT.photoWidget = function (root) {
    var img = root.querySelector('[data-ph-img]'), empty = root.querySelector('[data-ph-empty]'), label = root.querySelector('[data-ph-label]');
    var file = root.querySelector('[data-ph-file]'), note = root.querySelector('[data-ph-note]');
    var blob = null, url = null, cb = function () {};
    function set(b) {
      blob = b; if (url) URL.revokeObjectURL(url);
      url = b ? URL.createObjectURL(b) : null;
      img.hidden = !b; empty.hidden = !!b; if (b) img.src = url;
      label.textContent = b ? 'Foto Ulang' : 'Ambil Foto'; cb(b);
    }
    root.querySelector('[data-ph-take]').addEventListener('click', function () {
      PT.takePhoto().then(set, function (e) {
        if (e.message === 'batal') return;
        if (e.message === 'NO_CAMERA') {
          // Situs belum HTTPS / perangkat tanpa kamera langsung: pakai kamera lewat pemilih berkas (di HP membuka kamera).
          note.textContent = 'Kamera langsung butuh HTTPS. Memakai kamera lewat pemilih foto.'; file.click(); return;
        }
        PT.toast(e.message, 'danger', 7000); note.textContent = e.message;
      });
    });
    file.addEventListener('change', function () { if (file.files && file.files[0]) set(file.files[0]); file.value = ''; });
    return { blob: function () { return blob; }, onChange: function (f) { cb = f; }, reset: function () { set(null); } };
  };

  /** Alur kirim foto ke API dengan galat ramah. */
  PT.sendInspection = function (path, form, btn, errBox) {
    PT.showError(errBox, ''); PT.busy(btn, true, 'Mengunggah…');
    return PT.api('POST', path, { form: form }).then(function (r) { if (!r.ok) PT.busy(btn, false); return r; });
  };

  /** Pindai QR: kamera langsung, atau foto QR bila kamera langsung tidak tersedia. */
  PT.qrWidget = function (root) {
    var token = null, cb = function () {}, state = root.querySelector('[data-qr-state]'), btn = root.querySelector('[data-qr-scan]'), file = root.querySelector('[data-qr-file]');
    function paint() {
      state.classList.toggle('ok', !!token);
      state.querySelector('[data-qr-icon]').className = 'bi ' + (token ? 'bi-check-circle-fill text-success' : 'bi-qr-code-scan');
      state.querySelector('[data-qr-text]').innerHTML = token ? '<b>QR terpindai.</b><div class="small text-muted">Kode dari pos satpam diterima. Server memeriksanya saat dikirim.</div>' : '<b>Belum dipindai</b><div class="small text-muted">Pindai QR yang tertempel di pos satpam kantor.</div>';
      btn.querySelector('span').textContent = token ? 'Pindai Ulang' : 'Pindai QR';
      cb(token);
    }
    function got(v) { token = v; paint(); }
    btn.addEventListener('click', function () {
      PT.scanQr().then(got, function (e) {
        if (e.message === 'batal') return;
        if (e.message === 'NO_CAMERA') { PT.toast('Kamera langsung butuh HTTPS. Foto QR di pos satpam lewat pemilih foto.', 'info', 6000); file.click(); return; }
        PT.toast(e.message, 'danger', 7000);
      });
    });
    file.addEventListener('change', function () {
      var f = file.files && file.files[0]; file.value = ''; if (!f) return;
      PT.decodeQrFromFile(f).then(got, function (e) { PT.toast(e.message, 'danger', 7000); });
    });
    paint();
    return { token: function () { return token; }, reset: function () { got(null); }, onChange: function (f) { cb = f; } };
  };

  /** Posisi GPS sekali (opsional) untuk bukti "di kantor" saat QR dipindai. Tidak pernah memblokir pengiriman. */
  PT.oneShotPosition = function (timeoutMs) {
    return new Promise(function (resolve) {
      if (!navigator.geolocation) { resolve(null); return; }
      var done = false, t = setTimeout(function () { if (!done) { done = true; resolve(null); } }, timeoutMs || 8000);
      navigator.geolocation.getCurrentPosition(function (p) { if (done) return; done = true; clearTimeout(t); resolve({ lat: p.coords.latitude, lng: p.coords.longitude, acc: p.coords.accuracy }); },
        function () { if (done) return; done = true; clearTimeout(t); resolve(null); }, { enableHighAccuracy: true, timeout: timeoutMs || 8000, maximumAge: 30000 });
    });
  };
})();
