<?php $__env->startSection('title', 'Peminjaman Kendaraan'); ?>

<?php $__env->startSection('content'); ?>
<div class="page-head">
    <div>
        <h2>Peminjaman Kendaraan</h2>
        <p>Tinjau, setujui, atau tolak permintaan peminjaman dari teknisi.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?php echo e(route('admin.bookings.calendar')); ?>" class="btn btn-outline-primary"><i class="bi bi-calendar3 me-1"></i>Kalender</a>
        <a href="<?php echo e(route('admin.bookings.create')); ?>" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Buat Peminjaman</a>
    </div>
</div>

<div class="ad-card">
    <form method="GET" class="filter-bar">
        <div style="min-width:220px" class="flex-grow-1">
            <label class="form-label">Cari</label>
            <input type="search" name="q" value="<?php echo e(request('q')); ?>" class="form-control" placeholder="Nama, nomor polisi, tujuan">
        </div>
        <div>
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
                <option value="">Semua</option>
                <?php $__currentLoopData = $statuses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($value); ?>" <?php if(request('status') === $value): echo 'selected'; endif; ?>><?php echo e($label); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>
        <div>
            <label class="form-label">Kendaraan</label>
            <select name="vehicle_id" class="form-select">
                <option value="">Semua</option>
                <?php $__currentLoopData = $vehicles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($v->id); ?>" <?php if((string) request('vehicle_id') === (string) $v->id): echo 'selected'; endif; ?>><?php echo e($v->display_name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>
        <div>
            <label class="form-label">Karyawan</label>
            <select name="user_id" class="form-select">
                <option value="">Semua</option>
                <?php $__currentLoopData = $users; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $u): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($u->id); ?>" <?php if((string) request('user_id') === (string) $u->id): echo 'selected'; endif; ?>><?php echo e($u->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>
        <div>
            <label class="form-label">Dari Tanggal</label>
            <input type="text" name="date_from" value="<?php echo e(request('date_from')); ?>" class="form-control js-date" placeholder="Pilih tanggal">
        </div>
        <div>
            <label class="form-label">Sampai Tanggal</label>
            <input type="text" name="date_to" value="<?php echo e(request('date_to')); ?>" class="form-control js-date" placeholder="Pilih tanggal">
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-primary"><i class="bi bi-search me-1"></i>Terapkan</button>
            <a href="<?php echo e(route('admin.bookings.index')); ?>" class="btn btn-outline-secondary">Atur Ulang</a>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-ad">
            <thead>
            <tr>
                <?php if (isset($component)) { $__componentOriginal8e6f8c64286fe674bd7c6fe6e9b033b5 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8e6f8c64286fe674bd7c6fe6e9b033b5 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sort-th','data' => ['column' => 'id','label' => 'ID']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sort-th'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['column' => 'id','label' => 'ID']); ?>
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
                <th>Karyawan</th>
                <th>Kendaraan</th>
                <?php if (isset($component)) { $__componentOriginal8e6f8c64286fe674bd7c6fe6e9b033b5 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8e6f8c64286fe674bd7c6fe6e9b033b5 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sort-th','data' => ['column' => 'pickup_date','label' => 'Tanggal Ambil']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sort-th'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['column' => 'pickup_date','label' => 'Tanggal Ambil']); ?>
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
                <th>Pengembalian</th>
                <th>Tujuan</th>
                <?php if (isset($component)) { $__componentOriginal8e6f8c64286fe674bd7c6fe6e9b033b5 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8e6f8c64286fe674bd7c6fe6e9b033b5 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sort-th','data' => ['column' => 'status','label' => 'Status']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sort-th'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['column' => 'status','label' => 'Status']); ?>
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
            <?php $__empty_1 = true; $__currentLoopData = $bookings; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                    <td class="fw-semibold">#<?php echo e($b->id); ?></td>
                    <td><?php echo e($b->user?->name); ?></td>
                    <td>
                        <div><?php echo e($b->vehicle_name_snapshot); ?></div>
                        <span class="plate"><?php echo e($b->plate_snapshot); ?></span>
                    </td>
                    <td class="text-nowrap"><?php echo e($b->pickup_date->translatedFormat('j M Y')); ?></td>
                    <td class="text-nowrap">
                        <?php if($b->status->value === 'completed' && $b->checkin): ?>
                            <?php echo e(fmt_dt($b->checkin->returned_at)); ?>

                            <?php if($b->checkin->qr_verified_at): ?>
                                <div><span class="badge text-bg-success" title="Pengembalian terverifikasi lewat QR pos satpam"><i class="bi bi-qr-code-scan me-1"></i>QR kantor</span><?php if($b->checkin->qr_location_ok === false): ?> <span class="badge text-bg-warning" title="Ponsel di luar radius kantor saat memindai">Lokasi jauh</span><?php endif; ?></div>
                            <?php else: ?>
                                <div class="small text-muted">Tanpa QR (data lama)</div>
                            <?php endif; ?>
                        <?php elseif($b->status->value === 'in_use'): ?>
                            <span class="text-muted">Belum dikembalikan</span>
                        <?php else: ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo e(\Illuminate\Support\Str::limit($b->destination, 28)); ?></td>
                    <td><?php if (isset($component)) { $__componentOriginal8c81617a70e11bcf247c4db924ab1b62 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8c81617a70e11bcf247c4db924ab1b62 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.status-badge','data' => ['status' => $b->status]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('status-badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['status' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($b->status)]); ?>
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
                    <td class="text-end text-nowrap">
                        <?php if($b->status->value === 'pending'): ?>
                            <form method="POST" action="<?php echo e(route('admin.bookings.approve', $b)); ?>" class="d-inline" data-confirm="Setujui peminjaman #<?php echo e($b->id); ?>?"><?php echo csrf_field(); ?>
                                <button class="btn btn-sm btn-success"><i class="bi bi-check-lg"></i> Setujui</button>
                            </form>
                        <?php endif; ?>
                        <a href="<?php echo e(route('admin.bookings.show', $b)); ?>" class="btn btn-sm btn-outline-primary">Detail</a>
                    </td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="8"><?php if (isset($component)) { $__componentOriginal074a021b9d42f490272b5eefda63257c = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal074a021b9d42f490272b5eefda63257c = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.empty-state','data' => ['icon' => 'calendar2-x','text' => 'Tidak ada peminjaman yang cocok dengan filter.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('empty-state'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['icon' => 'calendar2-x','text' => 'Tidak ada peminjaman yang cocok dengan filter.']); ?>
<?php echo $__env->renderComponent(); ?>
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
        <div>Menampilkan <?php echo e($bookings->firstItem() ?? 0); ?>–<?php echo e($bookings->lastItem() ?? 0); ?> dari <?php echo e($bookings->total()); ?> peminjaman</div>
        <?php echo e($bookings->links()); ?>

    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\ASDrive\admin-panel\resources\views/admin/bookings/index.blade.php ENDPATH**/ ?>