<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Beranda') · ASDrive</title>
    @include('partials.theme-init')
    @include('partials.head-icons')
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css" rel="stylesheet">
    <link href="{{ asset('css/asdrive.css') }}?v={{ filemtime(public_path('css/asdrive.css')) }}" rel="stylesheet">
    <link href="{{ asset('css/asdrive-motion.css') }}?v={{ filemtime(public_path('css/asdrive-motion.css')) }}" rel="stylesheet">
    <link href="{{ asset('css/portal.css') }}?v={{ filemtime(public_path('css/portal.css')) }}" rel="stylesheet">
    @stack('styles')
</head>
<body class="pt-body">
<div id="ad-progress" aria-hidden="true"></div>
@php
$nav = [
    ['app.home', 'Beranda', 'house-door', ['app.home']],
    ['app.vehicles', 'Kendaraan', 'car-front', ['app.vehicles', 'app.vehicles.show']],
    ['app.bookings.create', 'Pinjam', 'plus-circle-fill', ['app.bookings.create']],
    ['app.bookings.index', 'Peminjaman', 'calendar2-check', ['app.bookings.index', 'app.bookings.show', 'app.bookings.checkout', 'app.bookings.checkin', 'app.bookings.destination']],
    ['app.profile', 'Profil', 'person-circle', ['app.profile']],
];
$trackCfg = ($navInUse ?? null) ? [
    'bookingId' => $navInUse->id,
    'detailUrl' => route('app.bookings.show', $navInUse, false),
    'destLat' => $navInUse->dest_lat, 'destLng' => $navInUse->dest_lng, 'destination' => $navInUse->destination,
] : null;
@endphp
<div class="pt-shell">
    <aside class="pt-side" aria-label="Menu utama">
        <a href="{{ route('app.home') }}" class="ad-brand">
            <img src="{{ asset('img/logo.png') }}" alt="Logo ASNET">
            <div><div class="name">AS<span>Drive</span></div><div class="sub">PT Usaha Adi Sanggoro</div></div>
        </a>
        <nav class="ad-nav">
            @foreach($nav as [$route, $label, $icon, $match])
                <a href="{{ route($route) }}" class="{{ request()->routeIs(...$match) ? 'active' : '' }}"><i class="bi bi-{{ $icon }}"></i> {{ $label === 'Pinjam' ? 'Pinjam Kendaraan' : $label }}</a>
            @endforeach
            <a href="{{ route('app.notifications') }}" class="{{ request()->routeIs('app.notifications') ? 'active' : '' }}"><i class="bi bi-bell"></i> Notifikasi <span class="nav-count" data-pt-unread @if(($navUnread ?? 0) < 1) hidden @endif>{{ $navUnread ?? 0 }}</span></a>
        </nav>
        <div class="foot">ASDrive &middot; Sistem Peminjaman Kendaraan<br>&copy; {{ date('Y') }} PT Usaha Adi Sanggoro (ASNET)</div>
    </aside>

    <div class="pt-main">
        <header class="pt-top">
            <a href="{{ route('app.home') }}" class="pt-top-brand d-lg-none"><img src="{{ asset('img/logo.png') }}" alt="" width="30" height="30"><span>AS<b>Drive</b></span></a>
            <h1 class="pt-top-title d-none d-lg-block">@yield('title', 'Beranda')</h1>
            <div class="flex-grow-1"></div>
            <button class="ad-icon-btn" type="button" id="ptSound" aria-label="Bunyi peringatan" title="Bunyi peringatan"><i class="bi bi-volume-mute"></i></button>
            @include('partials.theme-toggle')
            <a href="{{ route('app.notifications') }}" class="ad-icon-btn position-relative" aria-label="Notifikasi"><i class="bi bi-bell"></i><span class="dot" data-pt-unread @if(($navUnread ?? 0) < 1) hidden @endif>{{ ($navUnread ?? 0) > 99 ? '99+' : ($navUnread ?? 0) }}</span></a>
            <div class="dropdown">
                <button class="btn p-0 border-0" type="button" data-bs-toggle="dropdown" aria-label="Menu akun"><span class="ad-avatar">{{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span></button>
                <ul class="dropdown-menu dropdown-menu-end shadow">
                    <li><span class="dropdown-item-text small"><b>{{ auth()->user()->name }}</b><br><span class="text-muted">{{ auth()->user()->email ?: auth()->user()->employee_id }}</span></span></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="{{ route('app.profile') }}"><i class="bi bi-person me-2"></i>Profil &amp; Pengaturan</a></li>
                    <li><form method="POST" action="{{ route('app.logout') }}">@csrf<button class="dropdown-item"><i class="bi bi-box-arrow-right me-2"></i>Keluar</button></form></li>
                </ul>
            </div>
        </header>

        {{-- Status pelacakan lokasi (diisi portal-tracker.js saat ada peminjaman berjalan) --}}
        <div id="ptTrack" class="pt-track" hidden role="status" aria-live="polite"></div>

        <main class="pt-content">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show alert-auto d-flex align-items-center gap-2" role="alert"><i class="bi bi-check-circle-fill"></i><div>{{ session('success') }}</div><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button></div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2" role="alert"><i class="bi bi-exclamation-triangle-fill"></i><div>{{ session('error') }}</div><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button></div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger" role="alert"><div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>Periksa kembali isian Anda:</div><ul class="mb-0 ps-3">@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul></div>
            @endif
            @yield('content')
        </main>
    </div>

    <nav class="pt-bottom" aria-label="Menu utama">
        @foreach($nav as [$route, $label, $icon, $match])
            <a href="{{ route($route) }}" class="{{ request()->routeIs(...$match) ? 'active' : '' }} {{ $route === 'app.bookings.create' ? 'pt-fab' : '' }}" @if(request()->routeIs(...$match)) aria-current="page" @endif><i class="bi bi-{{ $icon }}"></i><span>{{ $label }}</span></a>
        @endforeach
    </nav>
</div>

{{-- Alarm layar penuh (lokasi dimatikan, sinyal hilang, pesan admin) --}}
<div id="ptAlarm" class="pt-alarm" hidden role="alertdialog" aria-modal="true" aria-labelledby="ptAlarmTitle">
    <div class="box">
        <div class="ic"><i class="bi bi-exclamation-octagon-fill"></i></div>
        <h2 id="ptAlarmTitle"></h2>
        <p id="ptAlarmMsg"></p>
        <button type="button" class="btn btn-light btn-lg w-100" id="ptAlarmOk"><i class="bi bi-check2 me-1"></i>Saya mengerti</button>
        <button type="button" class="btn btn-outline-light w-100 mt-2" id="ptAlarmRetry" hidden><i class="bi bi-geo-alt me-1"></i>Nyalakan lokasi</button>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/id.js"></script>
<script>
window.ASDRIVE_PORTAL = {
    csrf: @json(csrf_token()),
    api: @json(url('/app/api')),
    urls: {
        home: @json(route('app.home', [], false)), notifPoll: @json(route('app.notifications.poll', [], false)),
        pushKey: @json(route('app.push.key', [], false)), pushSubscribe: @json(route('app.push.subscribe', [], false)),
        sw: @json(asset('portal-sw.js')), bookings: @json(route('app.bookings.index', [], false)),
    },
    latestId: {{ (int) ($navLatestId ?? 0) }},
    track: @json($trackCfg)
};
</script>
<script src="{{ asset('js/asdrive.js') }}"></script>
<script src="{{ asset('js/admin-motion.js') }}?v={{ filemtime(public_path('js/admin-motion.js')) }}"></script>
<script src="{{ asset('js/portal.js') }}?v={{ filemtime(public_path('js/portal.js')) }}"></script>
<script src="{{ asset('js/portal-tracker.js') }}?v={{ filemtime(public_path('js/portal-tracker.js')) }}"></script>
@stack('scripts')
</body>
</html>
