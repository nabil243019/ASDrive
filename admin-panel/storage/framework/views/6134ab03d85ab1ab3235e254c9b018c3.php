<?php $__env->startSection('title', 'Beranda'); ?>

<?php $__env->startSection('content'); ?>

<?php ($first = explode(' ', trim(auth()->user()->name))[0]); ?>

<div class="pt-hero mb-3">
    <h2>Halo, <?php echo e($first); ?>!</h2>

    <p><?php echo e($available); ?> dari <?php echo e($totalVehicles); ?> kendaraan tersedia untuk dipinjam.</p>

    <div class="d-flex flex-wrap gap-2 mt-3">
        <a href="<?php echo e(route('app.bookings.create')); ?>" class="btn btn-light btn-pt d-inline-flex align-items-center justify-content-center gap-2 px-3 py-2">
            <i class="bi bi-plus-circle"></i>
            <span>Pinjam Kendaraan</span>
        </a>

        <a href="<?php echo e(route('app.vehicles')); ?>" class="btn btn-outline-light btn-pt d-inline-flex align-items-center justify-content-center gap-2 px-3 py-2">
            <i class="bi bi-car-front"></i>
            <span>Lihat Kendaraan</span>
        </a>
    </div>
</div>

<?php if($inUse): ?>
    <div class="ad-card mb-3 border-warning" data-testid="in-use-card">
        <div class="body">
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="pt-pill busy">Sedang dipakai</span>
                <span class="small text-muted">
                    sejak <?php echo e(fmt_date($inUse->checkout?->picked_up_at ?? $inUse->pickup_date)); ?>

                </span>
            </div>

            <div class="fw-bold fs-5">
                <?php echo e($inUse->vehicle_name_snapshot); ?> · <?php echo e($inUse->plate_snapshot); ?>

            </div>

            <div class="text-muted mb-3">
                <i class="bi bi-geo-alt me-1"></i>
                Tujuan: <?php echo e($inUse->destination); ?>

            </div>

            <div class="pt-actions row2">
                <a href="<?php echo e(route('app.bookings.destination', $inUse)); ?>" class="btn btn-outline-primary btn-pt d-inline-flex align-items-center justify-content-center gap-2">
                    <i class="bi bi-signpost-split"></i>
                    <span>Ganti Tujuan</span>
                </a>

                <a href="<?php echo e(route('app.bookings.checkin', $inUse)); ?>" class="btn btn-primary btn-pt d-inline-flex align-items-center justify-content-center gap-2">
                    <i class="bi bi-box-arrow-in-left"></i>
                    <span>Kembalikan Kendaraan</span>
                </a>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="pt-section mb-2">
    Peminjaman Aktif
</div>

<?php $__empty_1 = true; $__currentLoopData = $active->reject(fn ($b) => $inUse && $b->id === $inUse->id); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $booking): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
    <div class="mb-2">
        <?php echo $__env->make('portal._booking_card', ['booking' => $booking], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </div>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
    <?php if (! ($inUse)): ?>
        <div class="ad-card mb-3">
            <div class="body text-center text-muted py-4">
                <i class="bi bi-calendar2-x fs-2 d-block mb-1"></i>
                Belum ada peminjaman aktif.

                <div class="mt-2">
                    <a href="<?php echo e(route('app.bookings.create')); ?>" class="btn btn-primary btn-sm d-inline-flex align-items-center justify-content-center gap-2">
                        <i class="bi bi-plus-circle"></i>
                        <span>Pinjam kendaraan sekarang</span>
                    </a>
                </div>
            </div>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php if($frequent->isNotEmpty()): ?>
    <div class="pt-section">
        Tujuan yang sering Anda datangi
    </div>

    <div class="d-flex flex-wrap gap-2">
        <?php $__currentLoopData = $frequent; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $f): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <a class="pt-chip text-decoration-none"
               href="<?php echo e(route('app.bookings.create', ['tujuan' => $f->id])); ?>">
                <i class="bi bi-clock-history"></i>
                <span><?php echo e($f->name); ?></span>
            </a>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
<?php endif; ?>

<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.portal', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\ASDrive\admin-panel\resources\views/portal/home.blade.php ENDPATH**/ ?>