/* ASDrive - formulir peminjaman admin: hanya tanggal ambil; ketersediaan kendaraan dari data server */
(function () {
  'use strict';

  var form = document.getElementById('booking-form');
  if (!form) return;

  var vehicle = document.getElementById('vehicle_id');
  var pickup = document.getElementById('pickup_date');
  var user = document.getElementById('user_id');
  var box = document.getElementById('availability-box');
  var submit = document.getElementById('submit-btn');
  var summary = document.getElementById('booking-summary');
  var detail = document.getElementById('vehicle-detail');

  function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML; }

  function setBox(kind, icon, text) {
    box.className = 'avail-box ' + kind;
    box.innerHTML = '<i class="bi bi-' + icon + '"></i><span>' + esc(text) + '</span>';
  }

  function refresh() {
    var opt = vehicle.options[vehicle.selectedIndex];
    var hasVehicle = !!vehicle.value;
    var ok = false;

    if (detail) detail.classList.add('d-none');

    if (!hasVehicle) {
      setBox('info', 'info-circle', 'Pilih kendaraan dan tanggal ambil.');
    } else if (opt.dataset.available !== '1') {
      setBox('bad', 'x-circle', opt.dataset.note || 'Kendaraan ini sedang tidak tersedia.');
    } else if (!pickup.value) {
      setBox('info', 'info-circle', 'Pilih tanggal ambil.');
    } else {
      setBox('ok', 'check-circle', 'Kendaraan tersedia. Peminjaman dianggap berjalan sampai kendaraan dikembalikan.');
      ok = true;
    }

    var rows = [];
    var u = user.options[user.selectedIndex];
    rows.push(['Peminjam', user.value ? u.text : '—']);
    rows.push(['Kendaraan', hasVehicle ? opt.text.replace(/^[^\w]+/, '').replace(' (tidak tersedia)', '') : '—']);
    rows.push(['Tanggal ambil', pickup.value || '—']);
    summary.innerHTML = rows.map(function (r) {
      return '<div class="d-flex justify-content-between gap-2 py-1 border-bottom small"><span class="text-muted">' + esc(r[0]) + '</span><b class="text-end">' + esc(r[1]) + '</b></div>';
    }).join('');

    submit.disabled = !(ok && user.value);
  }

  [vehicle, pickup, user].forEach(function (el) { el.addEventListener('change', refresh); });
  refresh();
})();
