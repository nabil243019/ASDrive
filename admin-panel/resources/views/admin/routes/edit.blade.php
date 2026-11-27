@extends('layouts.admin')
@section('title', 'Rute Rencana')
@push('styles')<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css">@endpush

@section('content')
<div class="page-head">
    <div><h2>Rute Rencana Peminjaman #{{ $booking->id }}</h2>
    <p>{{ $booking->vehicle_name_snapshot }} · {{ $booking->user?->name }}. Rute dipakai untuk mendeteksi kendaraan keluar jalur. Tanpa rute, tidak ada peringatan penyimpangan.</p></div>
    <a href="{{ route('admin.bookings.show', $booking) }}" class="btn btn-outline-secondary">Kembali</a>
</div>
<div class="row g-3">
    <div class="col-lg-8"><div class="ad-card"><div class="head"><h3>Peta (klik untuk menambah titik)</h3></div><div id="rmap" style="height:480px"></div></div></div>
    <div class="col-lg-4">
        <form method="POST" action="{{ route('admin.routes.save', $booking) }}" class="ad-card">@csrf
            <div class="body">
                @if($errors->any())<div class="alert alert-danger py-2">{{ $errors->first() }}</div>@endif
                <div class="mb-3"><label class="form-label">Nama rute</label><input name="name" class="form-control" maxlength="120" value="{{ old('name', $booking->plannedRoute?->name) }}"></div>
                <div class="mb-3"><label class="form-label">Toleransi (meter)</label><input name="tolerance_m" type="number" min="20" max="5000" class="form-control" value="{{ old('tolerance_m', $booking->plannedRoute?->tolerance_m) }}" placeholder="Kosong = pengaturan sistem"></div>
                <div class="mb-3"><label class="form-label">Titik rute (lintang,bujur per baris) <span class="text-danger">*</span></label>
                    <textarea id="points" name="points" rows="10" class="form-control font-monospace small" required>{{ old('points', $booking->plannedRoute ? $booking->plannedRoute->points->map(fn ($p) => $p->latitude.','.$p->longitude)->implode("\n") : '') }}</textarea>
                    <div class="form-text">Klik peta menambah titik berurutan. Anda juga dapat menempelkan koordinat. Minimal 2 titik.</div></div>
                <div class="d-flex gap-2"><button class="btn btn-primary flex-grow-1">Simpan Rute</button><button type="button" id="clear" class="btn btn-outline-secondary">Kosongkan</button></div>
            </div>
        </form>
        @if($booking->plannedRoute)
        <form method="POST" action="{{ route('admin.routes.destroy', $booking) }}" class="mt-2" data-confirm="Hapus rute rencana ini?">@csrf @method('DELETE')<button class="btn btn-outline-danger w-100">Hapus Rute</button></form>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const ta = document.getElementById('points');
const map = L.map('rmap').setView([{{ $booking->start_lat ?? -6.2088 }}, {{ $booking->start_lng ?? 106.8456 }}], 12);
L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {maxZoom: 19, attribution: '&copy; OpenStreetMap'}).addTo(map);
let line = L.polyline([], {color: '#2563eb'}).addTo(map), markers = L.layerGroup().addTo(map);
function parse() { return ta.value.split(/\r?\n/).map(l => l.trim().split(/[,;\s]+/).map(Number)).filter(p => p.length === 2 && p.every(Number.isFinite)); }
function draw() { const pts = parse(); line.setLatLngs(pts); markers.clearLayers(); pts.forEach(p => L.circleMarker(p, {radius: 4}).addTo(markers)); if (pts.length > 1) map.fitBounds(line.getBounds(), {maxZoom: 16}); }
map.on('click', e => { ta.value = (ta.value.trim() ? ta.value.trim() + "\n" : '') + e.latlng.lat.toFixed(6) + ',' + e.latlng.lng.toFixed(6); draw(); });
ta.addEventListener('change', draw); document.getElementById('clear').onclick = () => { ta.value = ''; draw(); };
draw();
</script>
@endpush
