@extends('layouts.admin')
@section('title', 'Lacak Kendaraan')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css" rel="stylesheet">
@endpush

@section('content')
<div class="page-head">
    <div>
        <h2>Lacak Kendaraan</h2>
        <p class="trk-sub">Pantau posisi kendaraan yang sedang dipinjam secara langsung dari ponsel peminjam. Data diperbarui otomatis setiap 5 detik, dan pelacakan berhenti sendiri saat kendaraan tiba di tujuan.</p>
    </div>
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <span class="trk-live" id="trkLive" title="Halaman ini mengambil data terbaru setiap 5 detik"><i></i><span id="trkUpdated">Memuat data</span></span>
        <a href="{{ route('admin.track.history') }}" class="btn btn-outline-primary"><i class="bi bi-clock-history me-1"></i>Riwayat Perjalanan</a>
    </div>
</div>

<div class="trk-section-label">Ringkasan saat ini</div>
<div class="row g-3 mb-3" id="trkCounts" data-stagger>
    <div class="col-6 col-xl-3"><div class="ad-card stat-card tone-info"><div class="icon"><i class="bi bi-broadcast"></i></div><div class="txt"><div class="value" data-c="live">0</div><div class="label">Perjalanan terpantau</div><div class="hint">Lokasinya sedang dilacak</div></div></div></div>
    <div class="col-6 col-xl-3"><div class="ad-card stat-card tone-success"><div class="icon"><i class="bi bi-speedometer2"></i></div><div class="txt"><div class="value" data-c="moving">0</div><div class="label">Sedang bergerak</div><div class="hint">Sedang melaju</div></div></div></div>
</div>

<div class="ad-card mb-3" id="trkAlertCard">
    <div class="head"><div><h3>Peringatan Perjalanan</h3><p class="trk-desc">Muncul bila peminjam mematikan lokasi ponsel sebelum sampai tujuan, atau sinyal lokasi ponsel hilang. Kendaraan yang hanya berhenti di jalan tidak dianggap masalah.</p></div></div>
    <div class="body" id="trkAlerts"><div class="trk-calm"><i class="bi bi-check-circle"></i>Memeriksa peringatan</div></div>
</div>

<div class="trk-section-label">Peta dan daftar perjalanan</div>
<div class="trk-layout">
    <div class="ad-card trk-side">
        <div class="head"><h3>Perjalanan</h3><span class="small text-muted" id="trkSideCount"></span></div>
        <p class="trk-desc trk-desc-pad">Pilih satu perjalanan untuk melihat rincian, menelepon peminjam, mengirim peringatan ke aplikasinya, atau mengakhiri pelacakan.</p>
        <div class="trk-list" id="trkList" aria-busy="true"><div class="trk-skel" aria-hidden="true"><i></i><i></i><i></i></div></div>
        <div class="trk-detail" id="trkDetail" hidden></div>
    </div>
    <div class="ad-card trk-mapcard">
        <div class="head"><div><h3>Peta Posisi Kendaraan</h3><p class="trk-desc">Penanda adalah posisi terakhir ponsel peminjam. Garis oranye menunjukkan jalur yang sudah ditempuh, garis putus-putus abu-abu adalah rute yang direncanakan.</p></div></div>
        <div class="trk-mapwrap">
            <div id="trkMap" aria-label="Peta posisi kendaraan"></div>
        </div>
        <div class="trk-legend" aria-label="Arti warna penanda">
            <span><i style="--c:#16a34a"></i>Bergerak</span>
            <span><i style="--c:#dc2626"></i>Lokasi mati atau sinyal hilang</span>
            <span><i style="--c:#6b7280"></i>Perjalanan selesai</span>
            <span><i style="--c:#374151"></i>Kantor</span>
        </div>
    </div>
</div>

{{-- Dialog catatan penanganan / mengakhiri pelacakan --}}
<div class="modal fade" id="trkModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><form class="modal-content" id="trkModalForm" novalidate>
        <div class="modal-header"><h5 class="modal-title" id="trkModalTitle"></h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body">
            <p class="small text-muted" id="trkModalHelp"></p>
            <label class="form-label" for="trkNote" id="trkNoteLabel">Catatan</label>
            <textarea id="trkNote" class="form-control" rows="3" maxlength="300"></textarea>
            <div class="invalid-feedback" id="trkNoteErr">Catatan wajib diisi.</div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary" id="trkModalOk">Simpan</button></div>
    </form></div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>
<script>window.ASDRIVE_TRACK = {
    dataUrl: @json(route('admin.track.data', [], false)), trailUrl: @json(route('admin.track.trail', ['booking' => '__ID__'], false)),
    pingUrl: @json(route('admin.track.ping', ['booking' => '__ID__'], false)), endUrl: @json(route('admin.track.end', ['booking' => '__ID__'], false)),
    alertUrl: @json(route('admin.track.alert', ['alert' => '__ID__'], false)), csrf: @json(csrf_token()),
    focus: @json($focus), office: @json($office), editUserUrl: @json(route('admin.users.index', [], false)),
    tab: @json(request('tab')),
};</script>
<script src="{{ asset('js/track.js') }}?v={{ filemtime(public_path('js/track.js')) }}"></script>
@endpush
