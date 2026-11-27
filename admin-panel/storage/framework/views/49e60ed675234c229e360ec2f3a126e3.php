<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title><?php echo $__env->yieldContent('title', 'Dasbor'); ?> · ASDrive</title>
    <?php echo $__env->make('partials.theme-init', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php echo $__env->make('partials.head-icons', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css" rel="stylesheet">
    <link href="<?php echo e(asset('css/asdrive.css')); ?>?v=<?php echo e(filemtime(public_path('css/asdrive.css'))); ?>" rel="stylesheet">
    <link href="<?php echo e(asset('css/asdrive-motion.css')); ?>?v=<?php echo e(filemtime(public_path('css/asdrive-motion.css'))); ?>" rel="stylesheet">
    <?php echo $__env->yieldPushContent('styles'); ?>
</head>
<body>
<div id="ad-progress" aria-hidden="true"></div>
<div class="ad-shell">
    <aside class="ad-sidebar" id="sidebar">
        <a href="<?php echo e(route('admin.dashboard')); ?>" class="ad-brand">
            <img src="<?php echo e(asset('img/logo.png')); ?>" alt="Logo ASNET">
            <div>
                <div class="name">AS<span>Drive</span></div>
                <div class="sub">PT Usaha Adi Sanggoro</div>
            </div>
        </a>

        <nav class="ad-nav">
            <a href="<?php echo e(route('admin.dashboard')); ?>" class="<?php echo e(request()->routeIs('admin.dashboard') ? 'active' : ''); ?>"><i class="bi bi-speedometer2"></i> Dasbor</a>

            <div class="group">Operasional</div>
            <a href="<?php echo e(route('admin.bookings.index')); ?>" class="<?php echo e(request()->routeIs('admin.bookings.index', 'admin.bookings.show', 'admin.bookings.create') ? 'active' : ''); ?>"><i class="bi bi-calendar2-check"></i> Peminjaman Kendaraan</a>
            <a href="<?php echo e(route('admin.bookings.calendar')); ?>" class="<?php echo e(request()->routeIs('admin.bookings.calendar') ? 'active' : ''); ?>"><i class="bi bi-calendar3"></i> Kalender Jadwal</a>
            <a href="<?php echo e(route('admin.vehicles.index')); ?>" class="<?php echo e(request()->routeIs('admin.vehicles.*') ? 'active' : ''); ?>"><i class="bi bi-car-front"></i> Kendaraan</a>
            <a href="<?php echo e(route('admin.return-qr.show')); ?>" class="<?php echo e(request()->routeIs('admin.return-qr.*') ? 'active' : ''); ?>"><i class="bi bi-qr-code"></i> QR Pengembalian</a>

            <div class="group">Pemantauan</div>
            <a href="<?php echo e(route('admin.track.index')); ?>" class="<?php echo e(request()->routeIs('admin.track.*') ? 'active' : ''); ?>"><i class="bi bi-geo-alt"></i> Lacak Kendaraan <span class="nav-count" id="navTripAlerts" <?php if(($navTripAlerts ?? 0) < 1): ?> hidden <?php endif; ?>><?php echo e((int) ($navTripAlerts ?? 0)); ?></span></a>

            <div class="group">Laporan</div>
            <a href="<?php echo e(route('admin.reports.index')); ?>" class="<?php echo e(request()->routeIs('admin.reports.*') ? 'active' : ''); ?>"><i class="bi bi-bar-chart-line"></i> Laporan &amp; Ekspor</a>

            <div class="group">Administrasi</div>
            <a href="<?php echo e(route('admin.users.index')); ?>" class="<?php echo e(request()->routeIs('admin.users.*') ? 'active' : ''); ?>"><i class="bi bi-people"></i> Daftar Pengguna</a>
            <a href="<?php echo e(route('admin.integrations.index')); ?>" class="<?php echo e(request()->routeIs('admin.integrations.*') ? 'active' : ''); ?>"><i class="bi bi-plug"></i> Status Integrasi</a>
            <a href="<?php echo e(route('admin.audit.index')); ?>" class="<?php echo e(request()->routeIs('admin.audit.*') ? 'active' : ''); ?>"><i class="bi bi-shield-check"></i> Catatan Log</a>
            <a href="<?php echo e(route('admin.settings.edit')); ?>" class="<?php echo e(request()->routeIs('admin.settings.*') ? 'active' : ''); ?>"><i class="bi bi-gear"></i> Pengaturan Aplikasi</a>
        </nav>

        <div class="foot">ASDrive &middot; Sistem Peminjaman Kendaraan<br>&copy; <?php echo e(date('Y')); ?> PT Usaha Adi Sanggoro (ASNET)</div>
    </aside>
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <div class="ad-main">
        <header class="ad-topbar">
            <button class="ad-menu-btn" id="menuToggle" type="button" aria-label="Buka menu"><i class="bi bi-list"></i></button>
            <h1><?php echo $__env->yieldContent('title', 'Dasbor'); ?></h1>
            <div class="spacer"></div>

            <button class="ad-icon-btn" type="button" id="alertToggle" aria-label="Bunyi dan notifikasi" title="Aktifkan bunyi &amp; notifikasi"><i class="bi bi-volume-mute"></i></button>

            <?php echo $__env->make('partials.theme-toggle', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

            <div class="dropdown">
                <button class="ad-icon-btn" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-label="Notifikasi">
                    <i class="bi bi-bell"></i>
                    <?php if(($navUnread ?? 0) > 0): ?><span class="dot"><?php echo e($navUnread > 99 ? '99+' : $navUnread); ?></span><?php endif; ?>
                </button>
                <div class="dropdown-menu dropdown-menu-end p-0 shadow" style="width: 360px; max-width: 92vw;">
                    <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                        <strong>Notifikasi</strong>
                        <?php if(($navUnread ?? 0) > 0): ?>
                            <form method="POST" action="<?php echo e(route('admin.notifications.read-all')); ?>"><?php echo csrf_field(); ?>
                                <button class="btn btn-link btn-sm p-0">Tandai semua dibaca</button>
                            </form>
                        <?php endif; ?>
                    </div>
                    <?php $__empty_1 = true; $__currentLoopData = $navNotifications ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $n): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <form method="POST" action="<?php echo e(route('admin.notifications.read', $n)); ?>"><?php echo csrf_field(); ?>
                            <button class="notif-item w-100 text-start border-0 bg-transparent <?php echo e($n->read_at ? '' : 'unread'); ?>">
                                <div class="t"><?php echo e($n->title); ?></div>
                                <div class="b"><?php echo e(\Illuminate\Support\Str::limit($n->body, 90)); ?></div>
                                <div class="b"><?php echo e($n->created_at->diffForHumans()); ?></div>
                            </button>
                        </form>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <div class="p-4 text-center text-muted small">Belum ada notifikasi.</div>
                    <?php endif; ?>
                    <a class="d-block text-center py-2 small border-top" href="<?php echo e(route('admin.notifications.index')); ?>">Lihat riwayat notifikasi</a>
                </div>
            </div>

            <div class="dropdown">
                <button class="btn p-0 d-flex align-items-center gap-2 border-0" type="button" data-bs-toggle="dropdown">
                    <span class="ad-avatar"><?php echo e(strtoupper(mb_substr(auth()->user()->name, 0, 1))); ?></span>
                    <span class="d-none d-md-block text-start lh-sm">
                        <span class="d-block fw-semibold small"><?php echo e(auth()->user()->name); ?></span>
                        <span class="d-block text-muted" style="font-size:.72rem"><?php echo e(auth()->user()->role->label()); ?></span>
                    </span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow">
                    <li><span class="dropdown-item-text small text-muted"><?php echo e(auth()->user()->email ?: auth()->user()->employee_id); ?></span></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="<?php echo e(route('logout')); ?>"><?php echo csrf_field(); ?>
                            <button class="dropdown-item"><i class="bi bi-box-arrow-right me-2"></i>Keluar</button>
                        </form>
                    </li>
                </ul>
            </div>
        </header>

        <main class="ad-content">
            <?php if(session('success')): ?>
                <div class="alert alert-success alert-dismissible fade show alert-auto d-flex align-items-center gap-2" role="alert">
                    <i class="bi bi-check-circle-fill"></i><div><?php echo e(session('success')); ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            <?php endif; ?>
            <?php if(session('error')): ?>
                <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
                    <i class="bi bi-exclamation-triangle-fill"></i><div><?php echo e(session('error')); ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            <?php endif; ?>
            <?php if($errors->any()): ?>
                <div class="alert alert-danger" role="alert">
                    <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>Periksa kembali isian Anda:</div>
                    <ul class="mb-0 ps-3"><?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $err): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e($err); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></ul>
                </div>
            <?php endif; ?>

            <?php echo $__env->yieldContent('content'); ?>
        </main>

        <footer class="ad-footer">ASDrive &middot; PT Usaha Adi Sanggoro (ASNET) &middot; Zona waktu Asia/Jakarta (WIB)</footer>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/id.js"></script>
<script>window.ASDRIVE_ALERTS = {
    pollUrl: <?php echo json_encode(route('admin.notifications.poll', [], false)) ?>, keyUrl: <?php echo json_encode(route('admin.push.key', [], false)) ?>,
    subscribeUrl: <?php echo json_encode(route('admin.push.subscribe', [], false)) ?>, testUrl: <?php echo json_encode(route('admin.push.test', [], false)) ?>,
    swUrl: <?php echo json_encode(asset('admin-sw.js'), 15, 512) ?>, latestId: <?php echo e((int) ($navLatestId ?? 0)); ?>, csrf: <?php echo json_encode(csrf_token(), 15, 512) ?>, unread: <?php echo e((int) ($navUnread ?? 0)); ?>

};</script>
<script src="<?php echo e(asset('js/asdrive.js')); ?>"></script>
<script src="<?php echo e(asset('js/admin-alerts.js')); ?>"></script>
<script src="<?php echo e(asset('js/admin-motion.js')); ?>?v=<?php echo e(filemtime(public_path('js/admin-motion.js'))); ?>"></script>
<?php echo $__env->yieldPushContent('scripts'); ?>
</body>
</html>
<?php /**PATH C:\laragon\www\ASDrive\admin-panel\resources\views/layouts/admin.blade.php ENDPATH**/ ?>