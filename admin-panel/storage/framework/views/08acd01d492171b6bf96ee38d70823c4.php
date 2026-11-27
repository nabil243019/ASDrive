<?php $__env->startSection('title', 'Pengguna'); ?>

<?php $__env->startSection('content'); ?>
<div class="page-head">
    <div>
        <h2>Manajemen Pengguna</h2>
        <p>Kelola akun teknisi dan administrator. Akun nonaktif tidak dapat masuk dan seluruh sesinya dicabut.</p>
    </div>
    <a href="<?php echo e(route('admin.users.create')); ?>" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i>Tambah Pengguna</a>
</div>

<div class="ad-card">
    <form method="GET" class="filter-bar">
        <div class="flex-grow-1">
            <label class="form-label">Cari</label>
            <input type="search" name="q" value="<?php echo e(request('q')); ?>" class="form-control" placeholder="Nama, email, atau ID karyawan">
        </div>
        <div>
            <label class="form-label">Peran</label>
            <select name="role" class="form-select">
                <option value="">Semua</option>
                <?php $__currentLoopData = $roles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($value); ?>" <?php if(request('role') === $value): echo 'selected'; endif; ?>><?php echo e($label); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>
        <div>
            <label class="form-label">Status Akun</label>
            <select name="active" class="form-select">
                <option value="">Semua</option>
                <option value="1" <?php if(request('active') === '1'): echo 'selected'; endif; ?>>Aktif</option>
                <option value="0" <?php if(request('active') === '0'): echo 'selected'; endif; ?>>Nonaktif</option>
            </select>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-primary"><i class="bi bi-search me-1"></i>Terapkan</button>
            <a href="<?php echo e(route('admin.users.index')); ?>" class="btn btn-outline-secondary">Atur Ulang</a>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-ad">
            <thead>
            <tr>
                <?php if (isset($component)) { $__componentOriginal8e6f8c64286fe674bd7c6fe6e9b033b5 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8e6f8c64286fe674bd7c6fe6e9b033b5 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sort-th','data' => ['column' => 'name','label' => 'Nama']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sort-th'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['column' => 'name','label' => 'Nama']); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sort-th','data' => ['column' => 'email','label' => 'Email']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sort-th'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['column' => 'email','label' => 'Email']); ?>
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
                <th>ID Karyawan</th>
                <?php if (isset($component)) { $__componentOriginal8e6f8c64286fe674bd7c6fe6e9b033b5 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8e6f8c64286fe674bd7c6fe6e9b033b5 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sort-th','data' => ['column' => 'role','label' => 'Peran']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sort-th'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['column' => 'role','label' => 'Peran']); ?>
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
                <th>Status</th>
                <th class="text-end">Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $users; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $u): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <span class="ad-avatar" style="width:34px;height:34px;font-size:.85rem"><?php echo e(strtoupper(mb_substr($u->name, 0, 1))); ?></span>
                            <div><div class="fw-semibold"><?php echo e($u->name); ?></div><div class="small text-muted"><?php if($u->phone): ?><?php echo e($u->phone); ?><?php else: ?><span class="text-danger">Nomor telepon belum diisi</span><?php endif; ?></div></div>
                        </div>
                    </td>
                    <td><?php echo e($u->email ?: '-'); ?></td>
                    <td><?php echo e($u->employee_id ?: '-'); ?></td>
                    <td><span class="badge text-bg-<?php echo e($u->isAdmin() ? 'dark' : 'primary'); ?>"><?php echo e($u->role->label()); ?></span></td>
                    <td>
                        <span class="badge text-bg-<?php echo e($u->is_active ? 'success' : 'secondary'); ?>"><?php echo e($u->is_active ? 'Aktif' : 'Nonaktif'); ?></span>
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="<?php echo e(route('admin.users.edit', $u)); ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil-square"></i> Ubah</a>
                        <?php if($u->id !== auth()->id()): ?>
                            <form method="POST" action="<?php echo e(route('admin.users.toggle', $u)); ?>" class="d-inline" data-confirm="<?php echo e($u->is_active ? 'Nonaktifkan akun ini? Pengguna akan langsung keluar dari semua perangkat.' : 'Aktifkan kembali akun ini?'); ?>">
                                <?php echo csrf_field(); ?>
                                <button class="btn btn-sm btn-outline-<?php echo e($u->is_active ? 'secondary' : 'success'); ?>"><?php echo e($u->is_active ? 'Nonaktifkan' : 'Aktifkan'); ?></button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="6"><?php if (isset($component)) { $__componentOriginal074a021b9d42f490272b5eefda63257c = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal074a021b9d42f490272b5eefda63257c = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.empty-state','data' => ['icon' => 'people','text' => 'Tidak ada pengguna yang cocok.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('empty-state'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['icon' => 'people','text' => 'Tidak ada pengguna yang cocok.']); ?>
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
        <div>Menampilkan <?php echo e($users->firstItem() ?? 0); ?>–<?php echo e($users->lastItem() ?? 0); ?> dari <?php echo e($users->total()); ?> pengguna</div>
        <?php echo e($users->links()); ?>

    </div>
</div>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\ASDrive\admin-panel\resources\views/admin/users/index.blade.php ENDPATH**/ ?>