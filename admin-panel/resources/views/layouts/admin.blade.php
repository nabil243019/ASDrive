<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dasbor') · ASDrive</title>
    @include('partials.theme-init')
    @include('partials.head-icons')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css" rel="stylesheet">
    <link href="{{ asset('css/asdrive.css') }}?v={{ filemtime(public_path('css/asdrive.css')) }}" rel="stylesheet">
    <link href="{{ asset('css/asdrive-motion.css') }}?v={{ filemtime(public_path('css/asdrive-motion.css')) }}" rel="stylesheet">
    @stack('styles')
</head>
<body>
<div id="ad-progress" aria-hidden="true"></div>
<div class="ad-shell">
    <aside class="ad-sidebar" id="sidebar">
        <a href="{{ route('admin.dashboard') }}" class="ad-brand">
            <img src="{{ asset('img/logo.png') }}" alt="Logo ASNET">
            <div>
                <div class="name">AS<span>Drive</span></div>
                <div class="sub">PT Usaha Adi Sanggoro</div>
            </div>
        </a>

        <nav class="ad-nav">
            <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}"><i class="bi bi-speedometer2"></i> Dasbor</a>

            <div class="group">Operasional</div>
            <a href="{{ route('admin.bookings.index') }}" class="{{ request()->routeIs('admin.bookings.index', 'admin.bookings.show', 'admin.bookings.create') ? 'active' : '' }}"><i class="bi bi-calendar2-check"></i> Peminjaman Kendaraan</a>
            <a href="{{ route('admin.bookings.calendar') }}" class="{{ request()->routeIs('admin.bookings.calendar') ? 'active' : '' }}"><i class="bi bi-calendar3"></i> Kalender Jadwal</a>
            <a href="{{ route('admin.vehicles.index') }}" class="{{ request()->routeIs('admin.vehicles.*') ? 'active' : '' }}"><i class="bi bi-car-front"></i> Kendaraan</a>
            <a href="{{ route('admin.return-qr.show') }}" class="{{ request()->routeIs('admin.return-qr.*') ? 'active' : '' }}"><i class="bi bi-qr-code"></i> QR Pengembalian</a>

            <div class="group">Pemantauan</div>
            <a href="{{ route('admin.track.index') }}" class="{{ request()->routeIs('admin.track.*') ? 'active' : '' }}"><i class="bi bi-geo-alt"></i> Lacak Kendaraan <span class="nav-count" id="navTripAlerts" @if(($navTripAlerts ?? 0) < 1) hidden @endif>{{ (int) ($navTripAlerts ?? 0) }}</span></a>

            <div class="group">Laporan</div>
            <a href="{{ route('admin.reports.index') }}" class="{{ request()->routeIs('admin.reports.*') ? 'active' : '' }}"><i class="bi bi-bar-chart-line"></i> Laporan &amp; Ekspor</a>

            <div class="group">Administrasi</div>
            <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}"><i class="bi bi-people"></i> Daftar Pengguna</a>
            <a href="{{ route('admin.integrations.index') }}" class="{{ request()->routeIs('admin.integrations.*') ? 'active' : '' }}"><i class="bi bi-plug"></i> Status Integrasi</a>
            <a href="{{ route('admin.audit.index') }}" class="{{ request()->routeIs('admin.audit.*') ? 'active' : '' }}"><i class="bi bi-shield-check"></i> Catatan Log</a>
            <a href="{{ route('admin.settings.edit') }}" class="{{ request()->routeIs('admin.settings.*') ? 'active' : '' }}"><i class="bi bi-gear"></i> Pengaturan Aplikasi</a>
        </nav>

        <div class="foot">ASDrive &middot; Sistem Peminjaman Kendaraan<br>&copy; {{ date('Y') }} PT Usaha Adi Sanggoro (ASNET)</div>
    </aside>
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <div class="ad-main">
        <header class="ad-topbar">
            <button class="ad-menu-btn" id="menuToggle" type="button" aria-label="Buka menu"><i class="bi bi-list"></i></button>
            <h1>@yield('title', 'Dasbor')</h1>
            <div class="spacer"></div>

            <button class="ad-icon-btn" type="button" id="alertToggle" aria-label="Bunyi dan notifikasi" title="Aktifkan bunyi &amp; notifikasi"><i class="bi bi-volume-mute"></i></button>

            @include('partials.theme-toggle')

            <div class="dropdown">
                <button class="ad-icon-btn" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-label="Notifikasi">
                    <i class="bi bi-bell"></i>
                    @if(($navUnread ?? 0) > 0)<span class="dot">{{ $navUnread > 99 ? '99+' : $navUnread }}</span>@endif
                </button>
                <div class="dropdown-menu dropdown-menu-end p-0 shadow" style="width: 360px; max-width: 92vw;">
                    <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                        <strong>Notifikasi</strong>
                        @if(($navUnread ?? 0) > 0)
                            <form method="POST" action="{{ route('admin.notifications.read-all') }}">@csrf
                                <button class="btn btn-link btn-sm p-0">Tandai semua dibaca</button>
                            </form>
                        @endif
                    </div>
                    @forelse($navNotifications ?? [] as $n)
                        <form method="POST" action="{{ route('admin.notifications.read', $n) }}">@csrf
                            <button class="notif-item w-100 text-start border-0 bg-transparent {{ $n->read_at ? '' : 'unread' }}">
                                <div class="t">{{ $n->title }}</div>
                                <div class="b">{{ \Illuminate\Support\Str::limit($n->body, 90) }}</div>
                                <div class="b">{{ $n->created_at->diffForHumans() }}</div>
                            </button>
                        </form>
                    @empty
                        <div class="p-4 text-center text-muted small">Belum ada notifikasi.</div>
                    @endforelse
                    <a class="d-block text-center py-2 small border-top" href="{{ route('admin.notifications.index') }}">Lihat riwayat notifikasi</a>
                </div>
            </div>

            <div class="dropdown">
                <button class="btn p-0 d-flex align-items-center gap-2 border-0" type="button" data-bs-toggle="dropdown">
                    <span class="ad-avatar">{{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                    <span class="d-none d-md-block text-start lh-sm">
                        <span class="d-block fw-semibold small">{{ auth()->user()->name }}</span>
                        <span class="d-block text-muted" style="font-size:.72rem">{{ auth()->user()->role->label() }}</span>
                    </span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow">
                    <li><span class="dropdown-item-text small text-muted">{{ auth()->user()->email ?: auth()->user()->employee_id }}</span></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">@csrf
                            <button class="dropdown-item"><i class="bi bi-box-arrow-right me-2"></i>Keluar</button>
                        </form>
                    </li>
                </ul>
            </div>
        </header>

        <main class="ad-content">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show alert-auto d-flex align-items-center gap-2" role="alert">
                    <i class="bi bi-check-circle-fill"></i><div>{{ session('success') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
                    <i class="bi bi-exclamation-triangle-fill"></i><div>{{ session('error') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger" role="alert">
                    <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>Periksa kembali isian Anda:</div>
                    <ul class="mb-0 ps-3">@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
                </div>
            @endif

            @yield('content')
        </main>

        <footer class="ad-footer">ASDrive &middot; PT Usaha Adi Sanggoro (ASNET) &middot; Zona waktu Asia/Jakarta (WIB)</footer>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/id.js"></script>
<script>window.ASDRIVE_ALERTS = {
    pollUrl: @json(route('admin.notifications.poll', [], false)), keyUrl: @json(route('admin.push.key', [], false)),
    subscribeUrl: @json(route('admin.push.subscribe', [], false)), testUrl: @json(route('admin.push.test', [], false)),
    swUrl: @json(asset('admin-sw.js')), latestId: {{ (int) ($navLatestId ?? 0) }}, csrf: @json(csrf_token()), unread: {{ (int) ($navUnread ?? 0) }}
};</script>
<script src="{{ asset('js/asdrive.js') }}"></script>
<script src="{{ asset('js/admin-alerts.js') }}"></script>
<script src="{{ asset('js/admin-motion.js') }}?v={{ filemtime(public_path('js/admin-motion.js')) }}"></script>
@stack('scripts')
</body>
</html>
