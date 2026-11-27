<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title><?php echo $__env->yieldContent('title', 'Beranda'); ?> · ASDrive</title>
    <?php echo $__env->make('partials.theme-init', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php echo $__env->make('partials.head-icons', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <link rel="manifest" href="<?php echo e(asset('manifest.webmanifest')); ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css" rel="stylesheet">
    <link href="<?php echo e(asset('css/asdrive.css')); ?>?v=<?php echo e(filemtime(public_path('css/asdrive.css'))); ?>" rel="stylesheet">
    <link href="<?php echo e(asset('css/asdrive-motion.css')); ?>?v=<?php echo e(filemtime(public_path('css/asdrive-motion.css'))); ?>" rel="stylesheet">
    <link href="<?php echo e(asset('css/portal.css')); ?>?v=<?php echo e(filemtime(public_path('css/portal.css'))); ?>" rel="stylesheet">
    <?php echo $__env->yieldPushContent('styles'); ?>
</head>
<body class="pt-body">
<div id="ad-progress" aria-hidden="true"></div>
<?php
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
?>
<div class="pt-shell">
    <aside class="pt-side" aria-label="Menu utama">
        <a href="<?php echo e(route('app.home')); ?>" class="ad-brand">
            <img src="<?php echo e(asset('img/logo.png')); ?>" alt="Logo ASNET">
            <div><div class="name">AS<span>Drive</span></div><div class="sub">PT Usaha Adi Sanggoro</div></div>
        </a>
        <nav class="ad-nav">
            <?php $__currentLoopData = $nav; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$route, $label, $icon, $match]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <a href="<?php echo e(route($route)); ?>" class="<?php echo e(request()->routeIs(...$match) ? 'active' : ''); ?>"><i class="bi bi-<?php echo e($icon); ?>"></i> <?php echo e($label === 'Pinjam' ? 'Pinjam Kendaraan' : $label); ?></a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            <a href="<?php echo e(route('app.notifications')); ?>" class="<?php echo e(request()->routeIs('app.notifications') ? 'active' : ''); ?>"><i class="bi bi-bell"></i> Notifikasi <span class="nav-count" data-pt-unread <?php if(($navUnread ?? 0) < 1): ?> hidden <?php endif; ?>><?php echo e($navUnread ?? 0); ?></span></a>
        </nav>
        <div class="foot">ASDrive &middot; Sistem Peminjaman Kendaraan<br>&copy; <?php echo e(date('Y')); ?> PT Usaha Adi Sanggoro (ASNET)</div>
    </aside>

    <div class="pt-main">
        <header class="pt-top">
            <a href="<?php echo e(route('app.home')); ?>" class="pt-top-brand d-lg-none"><img src="<?php echo e(asset('img/logo.png')); ?>" alt="" width="30" height="30"><span>AS<b>Drive</b></span></a>
            <h1 class="pt-top-title d-none d-lg-block"><?php echo $__env->yieldContent('title', 'Beranda'); ?></h1>
            <div class="flex-grow-1"></div>
            <button class="ad-icon-btn" type="button" id="ptSound" aria-label="Bunyi peringatan" title="Bunyi peringatan"><i class="bi bi-volume-mute"></i></button>
            <?php echo $__env->make('partials.theme-toggle', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <a href="<?php echo e(route('app.notifications')); ?>" class="ad-icon-btn position-relative" aria-label="Notifikasi"><i class="bi bi-bell"></i><span class="dot" data-pt-unread <?php if(($navUnread ?? 0) < 1): ?> hidden <?php endif; ?>><?php echo e(($navUnread ?? 0) > 99 ? '99+' : ($navUnread ?? 0)); ?></span></a>
            <div class="dropdown">
                <button class="btn p-0 border-0" type="button" data-bs-toggle="dropdown" aria-label="Menu akun"><span class="ad-avatar"><?php echo e(strtoupper(mb_substr(auth()->user()->name, 0, 1))); ?></span></button>
                <ul class="dropdown-menu dropdown-menu-end shadow">
                    <li><span class="dropdown-item-text small"><b><?php echo e(auth()->user()->name); ?></b><br><span class="text-muted"><?php echo e(auth()->user()->email ?: auth()->user()->employee_id); ?></span></span></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="<?php echo e(route('app.profile')); ?>"><i class="bi bi-person me-2"></i>Profil &amp; Pengaturan</a></li>
                    <li><form method="POST" action="<?php echo e(route('app.logout')); ?>"><?php echo csrf_field(); ?><button class="dropdown-item"><i class="bi bi-box-arrow-right me-2"></i>Keluar</button></form></li>
                </ul>
            </div>
        </header>

        
        <div id="ptTrack" class="pt-track" hidden role="status" aria-live="polite"></div>

        <main class="pt-content">
            <?php if(session('success')): ?>
                <div class="alert alert-success alert-dismissible fade show alert-auto d-flex align-items-center gap-2" role="alert"><i class="bi bi-check-circle-fill"></i><div><?php echo e(session('success')); ?></div><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button></div>
            <?php endif; ?>
            <?php if(session('error')): ?>
                <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2" role="alert"><i class="bi bi-exclamation-triangle-fill"></i><div><?php echo e(session('error')); ?></div><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button></div>
            <?php endif; ?>
            <?php if($errors->any()): ?>
                <div class="alert alert-danger" role="alert"><div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>Periksa kembali isian Anda:</div><ul class="mb-0 ps-3"><?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $err): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e($err); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></ul></div>
            <?php endif; ?>
            <?php echo $__env->yieldContent('content'); ?>
        </main>
    </div>

    <nav class="pt-bottom" aria-label="Menu utama">
        <?php $__currentLoopData = $nav; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$route, $label, $icon, $match]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <a href="<?php echo e(route($route)); ?>" class="<?php echo e(request()->routeIs(...$match) ? 'active' : ''); ?> <?php echo e($route === 'app.bookings.create' ? 'pt-fab' : ''); ?>" <?php if(request()->routeIs(...$match)): ?> aria-current="page" <?php endif; ?>><i class="bi bi-<?php echo e($icon); ?>"></i><span><?php echo e($label); ?></span></a>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </nav>
</div>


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
    csrf: <?php echo json_encode(csrf_token(), 15, 512) ?>,
    api: <?php echo json_encode(url('/app/api'), 15, 512) ?>,
    urls: {
        home: <?php echo json_encode(route('app.home', [], false)) ?>, notifPoll: <?php echo json_encode(route('app.notifications.poll', [], false)) ?>,
        pushKey: <?php echo json_encode(route('app.push.key', [], false)) ?>, pushSubscribe: <?php echo json_encode(route('app.push.subscribe', [], false)) ?>,
        sw: <?php echo json_encode(asset('portal-sw.js'), 15, 512) ?>, bookings: <?php echo json_encode(route('app.bookings.index', [], false)) ?>,
    },
    latestId: <?php echo e((int) ($navLatestId ?? 0)); ?>,
    track: <?php echo json_encode($trackCfg, 15, 512) ?>
};
</script>
<script src="<?php echo e(asset('js/asdrive.js')); ?>"></script>
<script src="<?php echo e(asset('js/admin-motion.js')); ?>?v=<?php echo e(filemtime(public_path('js/admin-motion.js'))); ?>"></script>
<script src="<?php echo e(asset('js/portal.js')); ?>?v=<?php echo e(filemtime(public_path('js/portal.js'))); ?>"></script>
<script src="<?php echo e(asset('js/portal-tracker.js')); ?>?v=<?php echo e(filemtime(public_path('js/portal-tracker.js'))); ?>"></script>
<?php echo $__env->yieldPushContent('scripts'); ?>
</body>
</html>
<?php /**PATH C:\laragon\www\ASDrive\admin-panel\resources\views/layouts/portal.blade.php ENDPATH**/ ?>