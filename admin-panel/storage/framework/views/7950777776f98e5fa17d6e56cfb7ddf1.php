<?php $__env->startSection('title', 'Peminjaman'); ?>
<?php $__env->startSection('content'); ?>
<ul class="nav nav-pills mb-3" role="tablist">
    <li class="nav-item"><a class="nav-link <?php echo e($scope === 'active' ? 'active' : ''); ?>" href="<?php echo e(route('app.bookings.index')); ?>">Aktif</a></li>
    <li class="nav-item"><a class="nav-link <?php echo e($scope === 'history' ? 'active' : ''); ?>" href="<?php echo e(route('app.bookings.index', ['tab' => 'riwayat'])); ?>">Riwayat</a></li>
</ul>
<div class="row g-3">
    <?php $__empty_1 = true; $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $booking): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <div class="col-12 col-md-6"><?php echo $__env->make('portal._booking_card', ['booking' => $booking], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <div class="col-12"><div class="ad-card"><div class="body text-center text-muted py-5">
            <i class="bi bi-calendar2-x fs-1 d-block mb-2"></i>
            <?php if($scope === 'active'): ?><b>Tidak ada peminjaman aktif</b><div>Peminjaman yang diajukan atau sedang berjalan tampil di sini.</div><a href="<?php echo e(route('app.bookings.create')); ?>" class="btn btn-primary mt-3">Pinjam Kendaraan</a>
            <?php else: ?><b>Belum ada riwayat</b><div>Peminjaman yang selesai, ditolak, atau dibatalkan tampil di sini<?php echo e($retentionDays > 0 ? ' selama '.$retentionDays.' hari' : ''); ?>.</div><?php endif; ?>
        </div></div></div>
    <?php endif; ?>
</div>
<?php if($scope === 'history' && $retentionDays > 0): ?><p class="pt-note mt-3"><i class="bi bi-info-circle"></i> Riwayat di aplikasi disimpan <?php echo e($retentionDays); ?> hari. Setelahnya foto dan jejak lokasi dihapus; ringkasannya tetap ada di kantor.</p><?php endif; ?>
<div class="mt-3"><?php echo e($items->links()); ?></div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('title', 'Peminjaman'); ?>
<?php $__env->startSection('content'); ?>
<h2 class="pt-page-title d-lg-none">Peminjaman</h2>

<div class="row g-3 justify-content-center">
    <div class="col-12 col-lg-10 col-xl-8">
        
        <ul class="nav nav-pills mb-3" role="tablist">
            <li class="nav-item">
                <a class="nav-link <?php echo e($scope === 'active' ? 'active' : ''); ?>" href="<?php echo e(route('app.bookings.index')); ?>">Aktif</a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo e($scope === 'history' ? 'active' : ''); ?>" href="<?php echo e(route('app.bookings.index', ['tab' => 'riwayat'])); ?>">Riwayat</a>
            </li>
        </ul>

        
        <div class="row g-3">
            <?php $__empty_1 = true; $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $booking): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <div class="col-12 col-md-6">
                    <?php echo $__env->make('portal._booking_card', ['booking' => $booking], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <div class="col-12">
                    <div class="ad-card">
                        <div class="body text-center text-muted py-5">
                            <i class="bi bi-calendar2-x fs-1 d-block mb-2"></i>
                            <?php if($scope === 'active'): ?>
                                <b>Tidak ada peminjaman aktif</b>
                                <div class="mt-1">Peminjaman yang diajukan atau sedang berjalan tampil di sini.</div>
                                <a href="<?php echo e(route('app.bookings.create')); ?>" class="btn btn-primary mt-3 d-inline-flex align-items-center gap-2">
                                    <i class="bi bi-plus-circle"></i>
                                    <span>Pinjam Kendaraan</span>
                                </a>
                            <?php else: ?>
                                <b>Belum ada riwayat</b>
                                <div class="mt-1">Peminjaman yang selesai, ditolak, atau dibatalkan tampil di sini<?php echo e($retentionDays > 0 ? ' selama '.$retentionDays.' hari' : ''); ?>.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        
        <?php if($scope === 'history' && $retentionDays > 0): ?>
            <p class="pt-note mt-3 mb-0">
                <i class="bi bi-info-circle me-1"></i> Riwayat di aplikasi disimpan <?php echo e($retentionDays); ?> hari. Setelahnya foto dan jejak lokasi dihapus; ringkasannya tetap ada di kantor.
            </p>
        <?php endif; ?>

        
        <div class="d-flex justify-content-center mt-3">
            <?php echo e($items->links()); ?>

        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.portal', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php echo $__env->make('layouts.portal', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\ASDrive\admin-panel\resources\views/portal/bookings.blade.php ENDPATH**/ ?>