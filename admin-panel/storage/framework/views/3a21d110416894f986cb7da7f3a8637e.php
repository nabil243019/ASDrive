<?php $__env->startSection('title', 'Kendaraan'); ?>

<?php $__env->startSection('content'); ?>
<div class="page-head">
    <div>
        <h2>Data Kendaraan</h2>
        <p>Kendaraan terdaftar menjadi sumber pilihan pada formulir peminjaman. Teknisi tidak dapat mengetik nomor polisi sendiri.</p>
    </div>
    <a href="<?php echo e(route('admin.vehicles.create')); ?>" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Tambah Kendaraan</a>
</div>

<div class="ad-card">
    <form method="GET" class="filter-bar">
        <div class="flex-grow-1">
            <label class="form-label">Cari</label>
            <input type="search" name="q" value="<?php echo e(request('q')); ?>" class="form-control" placeholder="Merek, model, atau nomor polisi">
        </div>
        <div>
            <label class="form-label">Status Operasional</label>
            <select name="status" class="form-select">
                <option value="">Semua</option>
                <?php $__currentLoopData = $statuses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($value); ?>" <?php if(request('status') === $value): echo 'selected'; endif; ?>><?php echo e($label); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-primary"><i class="bi bi-search me-1"></i>Terapkan</button>
            <a href="<?php echo e(route('admin.vehicles.index')); ?>" class="btn btn-outline-secondary">Atur Ulang</a>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-ad align-middle">
            <thead>
            <tr>
                <?php if (isset($component)) { $__componentOriginal8e6f8c64286fe674bd7c6fe6e9b033b5 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8e6f8c64286fe674bd7c6fe6e9b033b5 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sort-th','data' => ['column' => 'brand','label' => 'Kendaraan']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sort-th'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['column' => 'brand','label' => 'Kendaraan']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal8e6f8c64286fe674bd7c6fe6e9b033b5)): ?>
<?php $attributes = $__attributesOriginal8e6f8c64286fe674bd7c6fe6e9b033b5; ?>
<?php unset($__attributesOriginal8e6f8c64286fe674bd7c6fe6e9b033b5); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal8e6f8c64286fe674bd7c6fe6e9b033b5)): ?>
<?php $component = $__componentOriginal8e6f8c64286fe674bd7c6fe6e9b033b5; ?>
<?php unset($__componentOriginal8e6f8c64286fe674bd7c6fe6e9b033b5); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginal8e6f8c64286fe674bd7c6fe6e9b033b5 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8e6f8c64286fe674bd7c6fe6e9b033b5 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sort-th','data' => ['column' => 'license_plate','label' => 'Nomor Polisi']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sort-th'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['column' => 'license_plate','label' => 'Nomor Polisi']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal8e6f8c64286fe674bd7c6fe6e9b033b5)): ?>
<?php $attributes = $__attributesOriginal8e6f8c64286fe674bd7c6fe6e9b033b5; ?>
<?php unset($__attributesOriginal8e6f8c64286fe674bd7c6fe6e9b033b5); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal8e6f8c64286fe674bd7c6fe6e9b033b5)): ?>
<?php $component = $__componentOriginal8e6f8c64286fe674bd7c6fe6e9b033b5; ?>
<?php unset($__componentOriginal8e6f8c64286fe674bd7c6fe6e9b033b5); ?>
<?php endif; ?>
                <th>Ketersediaan Saat Ini</th>
                <?php if (isset($component)) { $__componentOriginal8e6f8c64286fe674bd7c6fe6e9b033b5 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8e6f8c64286fe674bd7c6fe6e9b033b5 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sort-th','data' => ['column' => 'status','label' => 'Status Operasional']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sort-th'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['column' => 'status','label' => 'Status Operasional']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal8e6f8c64286fe674bd7c6fe6e9b033b5)): ?>
<?php $attributes = $__attributesOriginal8e6f8c64286fe674bd7c6fe6e9b033b5; ?>
<?php unset($__attributesOriginal8e6f8c64286fe674bd7c6fe6e9b033b5); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal8e6f8c64286fe674bd7c6fe6e9b033b5)): ?>
<?php $component = $__componentOriginal8e6f8c64286fe674bd7c6fe6e9b033b5; ?>
<?php unset($__componentOriginal8e6f8c64286fe674bd7c6fe6e9b033b5); ?>
<?php endif; ?>
                <th class="text-end">Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $vehicles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <?php $live = $v->liveStatus(); ?>
                <tr>
                    <td>
                        <div class="fw-semibold"><?php echo e($v->brand); ?> <?php echo e($v->model); ?></div>
                        <div class="small text-muted"><?php echo e(collect([$v->year, $v->color, $v->seats ? $v->seats.' kursi' : null])->filter()->join(' · ') ?: '-'); ?></div>
                    </td>
                    <td><span class="plate"><?php echo e($v->license_plate); ?></span></td>
                    <td><?php if (isset($component)) { $__componentOriginal8c81617a70e11bcf247c4db924ab1b62 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8c81617a70e11bcf247c4db924ab1b62 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.status-badge','data' => ['label' => $live['label'],'color' => $live['color']]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('status-badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($live['label']),'color' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($live['color'])]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal8c81617a70e11bcf247c4db924ab1b62)): ?>
<?php $attributes = $__attributesOriginal8c81617a70e11bcf247c4db924ab1b62; ?>
<?php unset($__attributesOriginal8c81617a70e11bcf247c4db924ab1b62); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal8c81617a70e11bcf247c4db924ab1b62)): ?>
<?php $component = $__componentOriginal8c81617a70e11bcf247c4db924ab1b62; ?>
<?php unset($__componentOriginal8c81617a70e11bcf247c4db924ab1b62); ?>
<?php endif; ?></td>
                    <td><?php echo e($v->status->label()); ?></td>
                    <td class="text-end text-nowrap">
                        <a href="<?php echo e(route('admin.vehicles.edit', $v)); ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil-square"></i> Ubah</a>
                        <form method="POST" action="<?php echo e(route('admin.vehicles.toggle', $v)); ?>" class="d-inline"
                              data-confirm="<?php echo e($v->status->value === 'inactive' ? 'Aktifkan kembali kendaraan ini?' : 'Nonaktifkan kendaraan ini? Kendaraan tidak akan muncul pada pilihan peminjaman.'); ?>">
                            <?php echo csrf_field(); ?>
                            <?php if($v->status->value === 'inactive'): ?>
                                <button class="btn btn-sm btn-outline-success"><i class="bi bi-toggle-on"></i> Aktifkan</button>
                            <?php else: ?>
                                <button class="btn btn-sm btn-outline-secondary"><i class="bi bi-toggle-off"></i> Nonaktifkan</button>
                            <?php endif; ?>
                        </form>
                    </td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="5"><?php if (isset($component)) { $__componentOriginal074a021b9d42f490272b5eefda63257c = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal074a021b9d42f490272b5eefda63257c = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.empty-state','data' => ['icon' => 'car-front','text' => 'Belum ada kendaraan terdaftar.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('empty-state'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['icon' => 'car-front','text' => 'Belum ada kendaraan terdaftar.']); ?><a href="<?php echo e(route('admin.vehicles.create')); ?>" class="btn btn-primary btn-sm mt-2">Tambah kendaraan pertama</a> <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal074a021b9d42f490272b5eefda63257c)): ?>
<?php $attributes = $__attributesOriginal074a021b9d42f490272b5eefda63257c; ?>
<?php unset($__attributesOriginal074a021b9d42f490272b5eefda63257c); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal074a021b9d42f490272b5eefda63257c)): ?>
<?php $component = $__componentOriginal074a021b9d42f490272b5eefda63257c; ?>
<?php unset($__componentOriginal074a021b9d42f490272b5eefda63257c); ?>
<?php endif; ?></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="pager-wrap">
        <div>Menampilkan <?php echo e($vehicles->firstItem() ?? 0); ?>–<?php echo e($vehicles->lastItem() ?? 0); ?> dari <?php echo e($vehicles->total()); ?> kendaraan</div>
        <?php echo e($vehicles->links()); ?>

    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\ASDrive\admin-panel\resources\views/admin/vehicles/index.blade.php ENDPATH**/ ?>