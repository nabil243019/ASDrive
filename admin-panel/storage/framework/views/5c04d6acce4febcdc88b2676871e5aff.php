
<?php
    $maint = ! $v['is_available'] && ($v['unavailable_reason'] ?? null) === 'maintenance';
    $state = $v['is_available'] ? 'free' : ($maint ? 'maint' : 'busy');
    $label = $v['is_available'] ? 'Tersedia' : ($maint ? 'Perawatan' : 'Tidak tersedia');
    $cur = $v['current_booking'] ?? null;
    $tag = $link ?? true ? 'a' : 'div';
?>
<<?php echo e($tag); ?> <?php if($tag === 'a'): ?> href="<?php echo e(route('app.vehicles.show', $v['id'])); ?>" <?php endif; ?> class="pt-veh <?php echo e($state); ?>" data-vehicle="<?php echo e($v['id']); ?>" data-state="<?php echo e($state); ?>">
    <div class="ic"><i class="bi bi-<?php echo e($maint ? 'wrench-adjustable' : 'car-front-fill'); ?>"></i></div>
    <div class="flex-grow-1" style="min-width:0">
        <div class="d-flex justify-content-between align-items-start gap-2">
            <div style="min-width:0"><div class="nm"><?php echo e($v['brand']); ?> <?php echo e($v['model']); ?></div><span class="plate"><?php echo e($v['license_plate']); ?></span></div>
            <span class="pt-pill <?php echo e($state); ?>"><?php echo e($label); ?></span>
        </div>
        <?php if(! $v['is_available'] && $cur): ?>
            <div class="who"><i class="bi bi-person-fill me-1"></i><b><?php echo e($cur['is_mine'] ? $cur['user'].' (Anda)' : $cur['user']); ?></b>
                <small><?php echo e($cur['status'] === 'in_use' ? 'Dipakai sejak' : 'Akan diambil'); ?> <?php echo e($cur['since_label']); ?><?php if($cur['status'] === 'in_use'): ?> · belum dikembalikan <?php elseif($cur['status'] === 'pending'): ?> · menunggu persetujuan <?php endif; ?></small></div>
        <?php elseif(! $v['is_available'] && $maint): ?>
            <div class="who"><small><?php echo e($v['unavailable_note'] ?: 'Sedang dalam perawatan.'); ?></small></div>
        <?php endif; ?>
    </div>
</<?php echo e($tag); ?>>
<?php /**PATH C:\laragon\www\ASDrive\admin-panel\resources\views/portal/_vehicle_card.blade.php ENDPATH**/ ?>