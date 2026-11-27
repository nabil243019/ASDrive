<?php $__env->startSection('title', $vehicle->brand.' '.$vehicle->model); ?>
<?php $__env->startSection('content'); ?>
<a href="<?php echo e(route('app.vehicles')); ?>" class="small d-inline-block mb-2"><i class="bi bi-arrow-left"></i> Semua kendaraan</a>
<div class="row g-3">
    <div class="col-12 col-lg-6">
        <?php echo $__env->make('portal._vehicle_card', ['v' => $v, 'link' => false], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <dl class="ad-card body mt-3 mb-0">
            <div class="pt-kv"><dt>Nomor Polisi</dt><dd><?php echo e($vehicle->license_plate); ?></dd></div>
            <div class="pt-kv"><dt>Merek / Model</dt><dd><?php echo e($vehicle->brand); ?> <?php echo e($vehicle->model); ?></dd></div>
            <div class="pt-kv"><dt>Tahun</dt><dd><?php echo e($vehicle->year ?: '-'); ?></dd></div>
            <div class="pt-kv"><dt>Warna</dt><dd><?php echo e($vehicle->color ?: '-'); ?></dd></div>
            <div class="pt-kv"><dt>Jumlah Kursi</dt><dd><?php echo e($vehicle->seats ?: '-'); ?></dd></div>
            <div class="pt-kv"><dt>Bahan Bakar</dt><dd><?php echo e($vehicle->fuel_type ?: '-'); ?></dd></div>
        </dl>
    </div>
    <div class="col-12 col-lg-6">
        <?php if(! $v['is_available'] && $v['current_booking']): ?>
            <?php ($c = $v['current_booking']); ?>
            <div class="ad-card"><div class="head"><h3>Sedang Dipegang</h3></div><div class="body">
                <dl class="mb-0">
                    <div class="pt-kv"><dt>Peminjam</dt><dd><?php echo e($c['is_mine'] ? $c['user'].' (Anda)' : $c['user']); ?></dd></div>
                    <div class="pt-kv"><dt><?php echo e($c['status'] === 'in_use' ? 'Dipakai sejak' : 'Tanggal ambil'); ?></dt><dd><?php echo e($c['since_label']); ?></dd></div>
                    <div class="pt-kv"><dt>Status</dt><dd><?php echo e($c['status_label']); ?></dd></div>
                    <?php if($c['destination']): ?><div class="pt-kv"><dt>Tujuan</dt><dd><?php echo e($c['destination']); ?></dd></div><?php endif; ?>
                </dl>
                <p class="pt-note mt-3 mb-0">Kendaraan dianggap dipakai sampai dikembalikan dan QR di pos satpam dipindai.</p>
            </div></div>
        <?php endif; ?>
        <div class="mt-3">
            <?php if($v['is_available']): ?>
                <a class="btn btn-primary btn-pt w-100" href="<?php echo e(route('app.bookings.create', ['kendaraan' => $vehicle->id])); ?>"><i class="bi bi-calendar-plus me-1"></i>Pinjam Kendaraan Ini</a>
            <?php else: ?>
                <button class="btn btn-secondary btn-pt w-100" disabled><i class="bi bi-slash-circle me-1"></i>Tidak Tersedia</button>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.portal', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\ASDrive\admin-panel\resources\views/portal/vehicle.blade.php ENDPATH**/ ?>