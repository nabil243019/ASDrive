@extends('layouts.portal')
@section('title', 'Kembalikan Kendaraan')
@section('content')
<a href="{{ route('app.bookings.show', $booking) }}" class="small d-inline-block mb-2"><i class="bi bi-arrow-left"></i> Rincian peminjaman</a>
<div class="row justify-content-center"><div class="col-12 col-lg-8 col-xl-6">
    <h2 class="pt-page-title">Kembalikan Kendaraan</h2>
    <p class="pt-page-sub">{{ $b['vehicle_name'] }} · {{ $b['license_plate'] }}<br>Parkir di kantor, foto odometer, lalu pindai QR di pos satpam.</p>
    <div id="bkError" class="alert alert-danger" hidden role="alert"></div>

    <div class="ad-card mb-3"><div class="head"><h3><i class="bi bi-1-circle me-2"></i>Foto Odometer</h3></div><div class="body">
        @include('portal._photo_widget', ['pid' => 'ph'])
    </div></div>

    <div class="ad-card mb-3"><div class="head"><h3><i class="bi bi-2-circle me-2"></i>Pindai QR di Pos Satpam</h3></div><div class="body" id="qr">
        <div class="pt-qrstate mb-2" data-qr-state><i class="bi bi-qr-code-scan" data-qr-icon></i><div data-qr-text></div></div>
        <button type="button" class="btn btn-outline-primary btn-pt w-100" data-qr-scan><i class="bi bi-qr-code-scan me-1"></i><span>Pindai QR</span></button>
        <input type="file" accept="image/*" capture="environment" hidden data-qr-file>
        <p class="pt-note mt-2 mb-0">Wajib. QR ini membuktikan kendaraan sudah kembali di kantor ({{ $office['name'] }}).</p>
    </div></div>

    <div class="pt-sticky"><button type="button" id="ciSend" class="btn btn-primary btn-pt w-100" disabled><i class="bi bi-check2-circle me-1"></i>Kirim Pengembalian</button></div>
</div></div>
@endsection
@push('scripts')
<script src="{{ asset('js/portal-inspect.js') }}?v={{ filemtime(public_path('js/portal-inspect.js')) }}"></script>
<script>
(function () {
  var err = document.getElementById('bkError'), send = document.getElementById('ciSend'), booking = @json($b['id']);
  var photo = PT.photoWidget(document.getElementById('ph')), qr = PT.qrWidget(document.getElementById('qr'));
  function ready() { send.disabled = !(photo.blob() && qr.token()); }
  photo.onChange(ready);
  qr.onChange(function () {
    ready();
    var btnScan = document.querySelector('[data-qr-scan]');
    if (btnScan) {
      btnScan.style.display = qr.token() ? 'none' : '';
    }
  });
  send.addEventListener('click', function () {
    PT.busy(send, true, 'Memeriksa…');
    PT.oneShotPosition(7000).then(function (pos) {
      var f = new FormData(); f.append('odometer_photo', photo.blob(), 'odometer.jpg'); f.append('qr_token', qr.token());
      if (pos) { f.append('lat', pos.lat); f.append('lng', pos.lng); }
      PT.busy(send, false);
      return PT.sendInspection('/bookings/' + booking + '/checkin', f, send, err);
    }).then(function (r) {
      if (!r.ok) {
        PT.showError(err, PT.errorText(r));
        if (r.data && r.data.errors && r.data.errors.qr_token) qr.reset();
        if (r.data && r.data.errors && r.data.errors.odometer_photo) photo.reset();
        ready(); return;
      }
      if (PT.tracker) PT.tracker.stop();
      location.href = @json(route('app.bookings.show', $booking, false)) + '?selesai=1';
    });
  });
})();
</script>
@endpush
