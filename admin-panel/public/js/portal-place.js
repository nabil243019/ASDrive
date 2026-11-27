/* ASDrive - pemilih tujuan (peta Leaflet + pencarian server + tujuan yang sering dipakai). */
(function () {
  'use strict';
  var PT = window.PT;

  /** PT.place(root, { getStart(): {lat,lng}|null, onChange(place|null, route|null) }) */
  PT.place = function (root, opts) {
    opts = opts || {};
    var office = JSON.parse(root.getAttribute('data-office') || '{}');
    var frequent = JSON.parse(root.getAttribute('data-frequent') || '[]');
    var q = root.querySelector('[data-pp-q]'), results = root.querySelector('[data-pp-results]');
    var chips = root.querySelector('[data-pp-chips]'), selBox = root.querySelector('[data-pp-selected]');
    var place = null, route = null, marker = null, map = null, seq = 0;

    var hasOffice = typeof office.lat === 'number' && typeof office.lng === 'number';
    var center = hasOffice ? [office.lat, office.lng] : [-6.5873, 106.7985];
    if (window.L) {
      map = L.map(root.querySelector('[data-pp-map]'), { zoomControl: true }).setView(center, 13);
      L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(map);
      if (hasOffice) L.circleMarker(center, { radius: 7, color: '#fc5f00', fillColor: '#fc5f00', fillOpacity: .9 }).addTo(map).bindTooltip(office.name || 'Kantor');
      map.on('click', function (e) { reverse(e.latlng.lat, e.latlng.lng); });
      setTimeout(function () { map.invalidateSize(); }, 250);
    }

    function show() {
      if (!place) { selBox.hidden = true; return; }
      selBox.hidden = false;
      root.querySelector('[data-pp-name]').textContent = place.name || 'Lokasi terpilih';
      root.querySelector('[data-pp-addr]').textContent = place.address || (place.lat.toFixed(5) + ', ' + place.lng.toFixed(5));
      var r = root.querySelector('[data-pp-route]');
      r.textContent = route ? 'Jarak ±' + route.distance_km.toFixed(1) + ' km sekali jalan · ± ' + route.duration_min + ' menit' + (opts.routeLabel ? ' · ' + opts.routeLabel : '') : '';
    }
    function setPlace(p, quiet) {
      place = p; route = null; show();
      if (map && p) {
        if (marker) marker.setLatLng([p.lat, p.lng]); else marker = L.marker([p.lat, p.lng]).addTo(map);
        map.setView([p.lat, p.lng], Math.max(map.getZoom(), 15));
      }
      chips.querySelectorAll('.pt-chip').forEach(function (c) { c.classList.toggle('on', p && Math.abs(+c.dataset.lat - p.lat) < 1e-5 && Math.abs(+c.dataset.lng - p.lng) < 1e-5); });
      if (opts.onChange && !quiet) opts.onChange(p, null);
      if (p) calcRoute(p);
    }
    function calcRoute(p) {
      var s = opts.getStart ? opts.getStart() : (hasOffice ? { lat: office.lat, lng: office.lng } : null);
      if (!s) return;
      var my = ++seq;
      PT.api('POST', '/geo/route', { json: { from_lat: s.lat, from_lng: s.lng, to_lat: p.lat, to_lng: p.lng } }).then(function (r) {
        if (my !== seq || !r.ok || !r.data.distance_km) return;
        route = r.data; show();
        if (opts.onChange) opts.onChange(place, route);
      });
    }
    function reverse(lat, lng) {
      var my = ++seq;
      setPlace({ name: 'Lokasi di peta', address: lat.toFixed(5) + ', ' + lng.toFixed(5), lat: lat, lng: lng });
      PT.api('GET', '/geo/reverse', { query: { lat: lat, lng: lng } }).then(function (r) {
        if (r.ok && r.data.address && place && place.lat === lat && place.lng === lng) { place.name = r.data.name || place.name; place.address = r.data.address; show(); if (opts.onChange) opts.onChange(place, route); }
      });
    }
    function search() {
      var term = q.value.trim();
      if (term.length < 3) { results.hidden = false; results.innerHTML = '<div class="p-3 small text-muted">Ketik minimal 3 huruf.</div>'; return; }
      results.hidden = false; results.innerHTML = '<div class="p-3 small text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Mencari…</div>';
      var query = { q: term }; if (hasOffice) { query.lat = office.lat; query.lng = office.lng; }
      PT.api('GET', '/geo/search', { query: query }).then(function (r) {
        if (!r.ok) { results.innerHTML = '<div class="p-3 small text-danger">' + PT.esc(PT.errorText(r)) + '</div>'; return; }
        var list = r.data.data || [];
        if (!list.length) { results.innerHTML = '<div class="p-3 small text-muted">Tempat tidak ditemukan. Coba kata kunci lain atau ketuk peta.</div>'; return; }
        results.innerHTML = '';
        list.forEach(function (p) {
          var b = document.createElement('button'); b.type = 'button'; b.setAttribute('role', 'option');
          b.innerHTML = '<div class="fw-semibold">' + PT.esc(p.name) + '</div><div class="small text-muted">' + PT.esc(p.address) + '</div>';
          b.addEventListener('click', function () { results.hidden = true; setPlace({ name: p.name, address: p.address, lat: +p.lat, lng: +p.lng }); });
          results.appendChild(b);
        });
      });
    }
    root.querySelector('[data-pp-search]').addEventListener('click', search);
    q.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); search(); } });

    frequent.forEach(function (f) {
      var b = document.createElement('button'); b.type = 'button'; b.className = 'pt-chip'; b.dataset.lat = f.lat; b.dataset.lng = f.lng; b.dataset.id = f.id; b.title = f.name;
      b.innerHTML = '<i class="bi bi-clock-history"></i><span></span>'; b.querySelector('span').textContent = f.name;
      b.addEventListener('click', function () { q.value = ''; results.hidden = true; setPlace({ name: f.name.split(',')[0], address: f.name, lat: f.lat, lng: f.lng }); });
      chips.appendChild(b);
    });

    return {
      get place() { return place; }, get route() { return route; },
      recalc: function () { if (place) calcRoute(place); },
      set: function (p) { setPlace(p); },
      chooseFrequent: function (id) { var f = frequent.filter(function (x) { return String(x.id) === String(id); })[0]; if (f) setPlace({ name: f.name.split(',')[0], address: f.name, lat: f.lat, lng: f.lng }); return !!f; },
      invalidate: function () { if (map) map.invalidateSize(); },
    };
  };
})();
