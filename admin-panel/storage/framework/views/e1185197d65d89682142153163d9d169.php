<?php $editing = $vehicle->exists; ?>
<?php $__env->startSection('title', $editing ? 'Ubah Kendaraan' : 'Tambah Kendaraan'); ?>

<?php $__env->startSection('content'); ?>
<div class="page-head">
    <div>
        <h2><?php echo e($editing ? 'Ubah Kendaraan' : 'Tambah Kendaraan'); ?></h2>
        <p>Nomor polisi harus unik. Jika nomor polisi berganti, ubah pada data kendaraan ini (bukan membuat kendaraan baru).</p>
    </div>
</div>

<form method="POST" action="<?php echo e($editing ? route('admin.vehicles.update', $vehicle) : route('admin.vehicles.store')); ?>" class="ad-card" novalidate>
    <?php echo csrf_field(); ?>
    <?php if($editing): ?> <?php echo method_field('PUT'); ?> <?php endif; ?>
    <div class="body">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label" for="brand">Merek <span class="text-danger">*</span></label>
                <input id="brand" name="brand" class="form-control <?php $__errorArgs = ['brand'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" value="<?php echo e(old('brand', $vehicle->brand)); ?>" placeholder="Contoh: Toyota" required>
                <?php $__errorArgs = ['brand'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="invalid-feedback"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="model">Model / Tipe <span class="text-danger">*</span></label>
                <input id="model" name="model" class="form-control <?php $__errorArgs = ['model'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" value="<?php echo e(old('model', $vehicle->model)); ?>" placeholder="Contoh: Avanza" required>
                <?php $__errorArgs = ['model'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="invalid-feedback"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="license_plate">Nomor Polisi <span class="text-danger">*</span></label>
                <input id="license_plate" name="license_plate" class="form-control text-uppercase <?php $__errorArgs = ['license_plate'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" value="<?php echo e(old('license_plate', $vehicle->license_plate)); ?>" placeholder="B 1234 XYZ" required>
                <?php $__errorArgs = ['license_plate'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="invalid-feedback"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                <div class="form-text">Format: B 1234 XYZ. Dirapikan otomatis menjadi huruf besar.</div>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="year">Tahun</label>
                <input id="year" type="number" name="year" class="form-control <?php $__errorArgs = ['year'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" value="<?php echo e(old('year', $vehicle->year)); ?>" min="1990" max="<?php echo e(date('Y') + 1); ?>">
                <?php $__errorArgs = ['year'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="invalid-feedback"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="color">Warna</label>
                <input id="color" name="color" class="form-control" value="<?php echo e(old('color', $vehicle->color)); ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="seats">Jumlah Kursi</label>
                <input id="seats" type="number" name="seats" class="form-control" value="<?php echo e(old('seats', $vehicle->seats)); ?>" min="1" max="60">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="fuel_type">Jenis Bahan Bakar</label>
                <input id="fuel_type" name="fuel_type" class="form-control" value="<?php echo e(old('fuel_type', $vehicle->fuel_type)); ?>" placeholder="Bensin / Solar">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="status">Status Operasional <span class="text-danger">*</span></label>
                <select id="status" name="status" class="form-select <?php $__errorArgs = ['status'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
                    <?php $__currentLoopData = $statuses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($value); ?>" <?php if(old('status', $vehicle->status?->value ?? $vehicle->status) === $value): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
                <div class="form-text">Ketersediaan sebenarnya (Dipesan / Sedang Digunakan) dihitung otomatis dari jadwal peminjaman.</div>
            </div>
            <div class="col-12">
                <label class="form-label" for="description">Deskripsi</label>
                <textarea id="description" name="description" rows="3" class="form-control"><?php echo e(old('description', $vehicle->description)); ?></textarea>
            </div>
        </div>
    </div>
    <div class="px-4 py-3 border-top d-flex justify-content-end gap-2 bg-light rounded-bottom">
        <a href="<?php echo e(route('admin.vehicles.index')); ?>" class="btn btn-outline-secondary">Batal</a>
        <button class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Simpan</button>
    </div>
</form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\ASDrive\admin-panel\resources\views/admin/vehicles/form.blade.php ENDPATH**/ ?>