@extends('layouts.admin')
@section('title', 'Dasbor')

@section('content')
<div class="page-head">
    <div>
        <h2>Selamat datang, {{ \Illuminate\Support\Str::of(auth()->user()->name)->before(' ') }}</h2>
        <p>Ringkasan operasional kendaraan per {{ now()->translatedFormat('l, d F Y H:i') }} WIB.</p>
    </div>
    <a href="{{ route('admin.bookings.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Buat Peminjaman</a>
</div>

<div class="dash-title">Perlu Perhatian</div>
<div class="row g-3 mb-4" data-stagger>
    <div class="col-12 col-md-4"><x-stat-card icon="hourglass-split" label="Menunggu Persetujuan" :value="$summary['pending_bookings']" tone="warning" :href="route('admin.bookings.index', ['status' => 'pending'])" /></div>
    <div class="col-12 col-md-4"><x-stat-card icon="geo-alt" label="Perjalanan Terpantau Langsung" :value="$summary['trip']['live']" tone="info" :href="route('admin.track.index')" /></div>
    <div class="col-12 col-md-4"><x-stat-card icon="exclamation-triangle" label="Peringatan Perjalanan" :value="$summary['trip']['alerts']" :tone="$summary['trip']['critical'] > 0 ? 'danger' : ($summary['trip']['alerts'] > 0 ? 'warning' : 'secondary')" :href="route('admin.track.index', ['tab' => 'peringatan'])" /></div>
</div>

<div class="dash-title">Status Kendaraan</div>
<div class="row g-3 mb-4" data-stagger>
    <div class="col-6 col-md-4 col-xl-2"><x-stat-card compact icon="car-front" label="Total Kendaraan" :value="$summary['total_vehicles']" tone="primary" :href="route('admin.vehicles.index')" /></div>
    <div class="col-6 col-md-4 col-xl-2"><x-stat-card compact icon="check2-circle" label="Tersedia" :value="$summary['available']" tone="success" :href="route('admin.vehicles.index')" /></div>
    <div class="col-6 col-md-4 col-xl-2"><x-stat-card compact icon="key" label="Sedang Digunakan" :value="$summary['in_use']" tone="info" :href="route('admin.bookings.index', ['status' => 'in_use'])" /></div>
    <div class="col-6 col-md-4 col-xl-2"><x-stat-card compact icon="calendar-event" label="Dipesan Saat Ini" :value="$summary['reserved']" tone="info" :href="route('admin.bookings.calendar')" /></div>
    <div class="col-6 col-md-4 col-xl-2"><x-stat-card compact icon="tools" label="Dalam Perawatan" :value="$summary['maintenance']" tone="warning" :href="route('admin.vehicles.index', ['status' => 'maintenance'])" /></div>
    <div class="col-6 col-md-4 col-xl-2"><x-stat-card compact icon="slash-circle" label="Nonaktif" :value="$summary['inactive']" tone="secondary" :href="route('admin.vehicles.index', ['status' => 'inactive'])" /></div>
</div>

<div class="dash-title">Aktivitas</div>
<div class="row g-3">
    <div class="col-xl-8">
        <div class="ad-card h-100">
            <div class="head"><h3>Permintaan Peminjaman 14 Hari Terakhir</h3></div>
            <div class="body"><div class="chart-box"><canvas id="chartBookings"></canvas></div></div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="ad-card h-100">
            <div class="head"><h3>Aktivitas Peminjaman Terbaru</h3><a href="{{ route('admin.bookings.index') }}" class="small">Lihat semua</a></div>
            <div class="body flush recent-list">
                @forelse($summary['recent_bookings'] as $b)
                    <a href="{{ route('admin.bookings.show', $b) }}" class="d-flex justify-content-between align-items-center gap-2 px-3 py-3 border-bottom text-decoration-none text-reset">
                        <div class="min-w-0">
                            <div class="fw-semibold">{{ $b->user?->name }}</div>
                            <div class="small text-muted">{{ $b->vehicle_name_snapshot }} · <span class="plate">{{ $b->plate_snapshot }}</span></div>
                            <div class="small text-muted">Ambil {{ $b->pickup_date->translatedFormat('j M Y') }}</div>
                        </div>
                        <x-status-badge :status="$b->status" />
                    </a>
                @empty
                    <x-empty-state icon="calendar2-x" text="Belum ada aktivitas peminjaman." />
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
    (function () {
        var data = @json($summary['chart']);
        var el = document.getElementById('chartBookings');
        if (!el || !window.Chart) return;
        function css(n) { return getComputedStyle(document.documentElement).getPropertyValue(n).trim(); }
        var chart = new Chart(el, {
            type: 'bar',
            data: { labels: data.map(function (d) { return d.date; }), datasets: [{ label: 'Permintaan', data: data.map(function (d) { return d.total; }), backgroundColor: css('--ad-primary') || '#FC5F00', borderRadius: 6, maxBarThickness: 28 }] },
            options: { responsive: true, maintainAspectRatio: false, animation: { duration: 650, easing: 'easeOutQuart' }, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0, color: css('--ad-muted') }, grid: { color: css('--ad-border') } }, x: { ticks: { color: css('--ad-muted') }, grid: { display: false } } } }
        });
        // Ikuti pergantian tema tanpa memuat ulang halaman.
        window.addEventListener('adtheme', function () {
            chart.data.datasets[0].backgroundColor = css('--ad-primary');
            chart.options.scales.y.ticks.color = css('--ad-muted');
            chart.options.scales.x.ticks.color = css('--ad-muted');
            chart.options.scales.y.grid.color = css('--ad-border');
            chart.update('none');
        });
    })();
</script>
@endpush
