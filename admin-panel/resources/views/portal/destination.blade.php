@extends('layouts.portal')
@section('title', 'Ganti Tujuan')
@push('styles')<link href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css" rel="stylesheet">@endpush
@section('content')
<a href="{{ route('app.bookings.show', $booking) }}" class="small d-inline-block mb-2"><i class="bi bi-arrow-left"></i> Rincian peminjaman</a>
<h2 class="pt-page-title">Ganti Tujuan</h2>
<p class="pt-page-sub">{{ $b['vehicle_name'] }} · {{ $b['license_plate'] }}<br>Tujuan sekarang: <b>{{ $b['destination'] }}</b></p>
<div id="bkError" class="alert alert-danger" hidden role="alert"></div>
<div class="row g-3">
    <div class="col-12 col-xl-6">
        <div class="ad-card mb-3"><div class="head"><h3><i class="bi bi-crosshair me-2"></i>Titik Awal (otomatis dari GPS)</h3></div><div class="body">
            <div class="pt-qrstate" id="gpsBox"><i class="bi bi-hourglass-split" id="gpsIcon"></i><div><b id="gpsTitle">Mencari posisi GPS Anda…</b><div class="small text-muted" id="gpsText"></div></div></div>
            <button type="button" class="btn btn-outline-primary btn-sm mt-2" id="gpsRetry"><i class="bi bi-arrow-repeat me-1"></i>Perbarui posisi</button>
        </div></div>
        <div class="ad-card"><div class="head"><h3><i class="bi bi-chat-left-text me-2"></i>Alasan (opsional)</h3></div><div class="body">
            <textarea id="reason" class="form-control" rows="2" maxlength="255" placeholder="Contoh: klien pindah lokasi"></textarea>
            <div class="form-text">Perubahan ini tercatat dan terlihat oleh administrator.</div>
        </div></div>
    </div>
    <div class="col-12 col-xl-6">
        <div class="ad-card"><div class="head"><h3><i class="bi bi-geo-alt me-2"></i>Tujuan Baru</h3></div><div class="body">
            @include('portal._place_picker', ['pid' => 'pp', 'office' => $office, 'frequent' => $frequent])
        </div></div>
    </div>
</div>
<div class="pt-sticky"><button type="button" id="dsSend" class="btn btn-primary btn-pt w-100" disabled><i class="bi bi-signpost-split me-1"></i>Ganti Tujuan</button></div>
@endsection
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="{{ asset('js/portal-inspect.js') }}?v={{ filemtime(public_path('js/portal-inspect.js')) }}"></script>
<script src="{{ asset('js/portal-place.js') }}?v={{ filemtime(public_path('js/portal-place.js')) }}"></script>
<script>
(function () {
  var err = document.getElementById('bkError'), send = document.getElementById('dsSend'), booking = @json($b['id']), from = null;
  var pick = PT.place(document.getElementById('pp'), { getStart: function () { return from; }, onChange: refresh, routeLabel: 'dari posisi Anda' });
  function refresh() { send.disabled = !(from && pick.place); }

  function locate() {
    var icon = document.getElementById('gpsIcon'), title = document.getElementById('gpsTitle'), text = document.getElementById('gpsText'), box = document.getElementById('gpsBox');
    icon.className = 'bi bi-hourglass-split'; title.textContent = 'Mencari posisi GPS Anda…'; text.textContent = ''; box.classList.remove('ok'); from = null; refresh();
    if (!navigator.geolocation || !window.isSecureContext) { icon.className = 'bi bi-exclamation-triangle text-warning'; title.textContent = 'GPS tidak tersedia'; text.textContent = 'Posisi GPS butuh HTTPS dan izin lokasi di peramban.'; return; }
    navigator.geolocation.getCurrentPosition(function (p) {
      from = { lat: p.coords.latitude, lng: p.coords.longitude };
      icon.className = 'bi bi-check-circle-fill text-success'; box.classList.add('ok'); title.textContent = 'Posisi GPS didapat';
      text.textContent = from.lat.toFixed(5) + ', ' + from.lng.toFixed(5) + ' (± ' + Math.round(p.coords.accuracy) + ' m)';
      PT.api('GET', '/geo/reverse', { query: from }).then(function (r) { if (r.ok && r.data.address) text.textContent = r.data.address; });
      refresh(); pick.recalc();
    }, function (e) {
      icon.className = 'bi bi-geo-alt text-danger'; title.textContent = 'Posisi GPS belum didapat';
      text.textContent = e.code === 1 ? 'Izin lokasi ditolak. Izinkan lokasi untuk situs ini di pengaturan peramban.' : 'Pindah ke tempat terbuka lalu tekan "Perbarui posisi".';
    }, { enableHighAccuracy: true, timeout: 25000, maximumAge: 0 });
  }
  document.getElementById('gpsRetry').addEventListener('click', locate);
  locate();

  send.addEventListener('click', function () {
    var p = pick.place; if (!p || !from) return;
    PT.busy(send, true, 'Mengganti tujuan…'); PT.showError(err, '');
    var why = document.getElementById('reason').value.trim();
    PT.api('POST', '/bookings/' + booking + '/destination', { json: { destination: p.address || p.name, dest_lat: p.lat, dest_lng: p.lng, start_lat: from.lat, start_lng: from.lng, reason: why || null } }).then(function (r) {
      if (!r.ok) { PT.busy(send, false); PT.showError(err, PT.errorText(r)); return; }
      if (PT.tracker) PT.tracker.retarget(booking, p.lat, p.lng);
      location.href = @json(route('app.bookings.show', $booking, false)) + '?tujuan=1';
    });
  });
})();
</script>
@endpush
