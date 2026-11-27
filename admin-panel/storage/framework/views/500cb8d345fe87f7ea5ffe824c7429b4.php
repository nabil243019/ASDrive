<?php ($s = $booking->status); ?>
<a href="<?php echo e(route('app.bookings.show', $booking)); ?>" class="ad-card pt-bk" data-booking="<?php echo e($booking->id); ?>">
    <div class="top">
        <div class="ic"><i class="bi bi-car-front-fill"></i></div>
        <div class="flex-grow-1" style="min-width:0">
            <div class="fw-bold text-truncate"><?php echo e($booking->vehicle_name_snapshot); ?></div>
            <span class="pt-veh-plate small text-muted"><?php echo e($booking->plate_snapshot); ?></span>
        </div>
        <?php if (isset($component)) { $__componentOriginal8c81617a70e11bcf247c4db924ab1b62 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8c81617a70e11bcf247c4db924ab1b62 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.status-badge','data' => ['status' => $s]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('status-badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['status' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($s)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal8c81617a70e11bcf247c4db924ab1b62)): ?>
<?php $attributes = $__attributesOriginal8c81617a70e11bcf247c4db924ab1b62; ?>
<?php unset($__attributesOriginal8c81617a70e11bcf247c4db924ab1b62); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal8c81617a70e11bcf247c4db924ab1b62)): ?>
<?php $component = $__componentOriginal8c81617a70e11bcf247c4db924ab1b62; ?>
<?php unset($__componentOriginal8c81617a70e11bcf247c4db924ab1b62); ?>
<?php endif; ?>
    </div>
    <div class="meta">
        <div><i class="bi bi-calendar-event"></i><?php if($s === \App\Enums\BookingStatus::InUse): ?>Diambil <?php echo e(fmt_date($booking->checkout?->picked_up_at ?? $booking->pickup_date)); ?> · belum dikembalikan <?php else: ?> Tanggal ambil: <?php echo e(fmt_date($booking->pickup_date)); ?> <?php endif; ?></div>
        <div class="text-truncate"><i class="bi bi-geo-alt"></i><?php echo e($booking->destination); ?></div>
        <?php if($booking->is_detail_purged): ?><div class="pt-note"><i class="bi bi-eraser"></i>Foto dan jejak lokasi sudah dihapus (lewat masa simpan). Ringkasan tetap ada.</div><?php endif; ?>
    </div>
</a>
<?php /**PATH C:\laragon\www\ASDrive\admin-panel\resources\views/portal/_booking_card.blade.php ENDPATH**/ ?>