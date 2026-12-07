<?php $__env->startSection('title', 'Notifikasi'); ?>
<?php $__env->startSection('content'); ?>
<h2 class="pt-page-title d-lg-none">Notifikasi</h2>

<div class="row g-3 justify-content-center">
    <div class="col-12 col-lg-10 col-xl-8">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <p class="pt-page-sub mb-0">Pemberitahuan tentang peminjaman Anda.</p>
            <?php if($items->total() > 0): ?>
                <button class="btn btn-sm btn-outline-secondary" id="markAll">
                    <i class="bi bi-check2-all me-1"></i>Tandai semua dibaca
                </button>
            <?php endif; ?>
        </div>

        <div class="ad-card mb-3">
            <div class="body flush">
                <?php $__empty_1 = true; $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $n): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <?php ($url = isset($n->data['booking_id']) ? route('app.bookings.show', $n->data['booking_id']) : null); ?>
                    <<?php echo e($url ? 'a href='.$url : 'div'); ?> class="pt-notif <?php echo e($n->read_at ? '' : 'unread'); ?> text-decoration-none text-reset d-flex gap-3 align-items-start p-3 border-bottom">
                        <div class="fs-4 text-primary flex-shrink-0">
                            <i class="bi bi-bell<?php echo e($n->read_at ? '' : '-fill'); ?>"></i>
                        </div>
                        <div class="flex-grow-1" style="min-width:0">
                            <div class="fw-semibold"><?php echo e($n->title); ?></div>
                            <?php if($n->body): ?><div class="small text-muted"><?php echo e($n->body); ?></div><?php endif; ?>
                            <div class="small text-muted mt-1"><?php echo e($n->created_at->diffForHumans()); ?></div>
                        </div>
                    </<?php echo e($url ? 'a' : 'div'); ?>>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <div class="text-center text-muted py-5">
                        <i class="bi bi-bell-slash fs-1 d-block mb-2"></i>
                        Belum ada notifikasi.
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="d-flex justify-content-center mt-3">
            <?php echo e($items->links()); ?>

        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
<script>
var mk = document.getElementById('markAll');
if (mk) mk.addEventListener('click', function () { 
    PT.api('POST', '/notifications/read-all').then(function () { 
        location.reload(); 
    }); 
});
</script>
<?php $__env->stopPush(); ?>
<?php echo $__env->make('layouts.portal', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\ASDrive\admin-panel\resources\views/portal/notifications.blade.php ENDPATH**/ ?>