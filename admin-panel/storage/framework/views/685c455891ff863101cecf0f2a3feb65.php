<?php $__env->startSection('title', 'Profil Saya'); ?>

<?php $__env->startSection('content'); ?>
<h2 class="pt-page-title d-lg-none">Profil Saya</h2>

<div class="row g-3">
    
    <div class="col-12 col-lg-6">
        
        <div class="ad-card mb-3">
            <div class="body d-flex align-items-center gap-3">
                <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold fs-3" style="width:56px;height:56px;flex-shrink:0;">
                    <?php echo e(strtoupper(mb_substr($user->name, 0, 1))); ?>

                </div>
                <div style="min-width:0">
                    <div class="fw-bold fs-5 text-truncate"><?php echo e($user->name); ?></div>
                    <div class="text-muted small text-truncate">
                        <?php echo e($user->email); ?><?php if($user->employee_id): ?> · <?php echo e($user->employee_id); ?><?php endif; ?>
                    </div>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill small mt-1">
                        <?php echo e(ucfirst($user->role ?? 'Karyawan / Teknisi')); ?>

                    </span>
                </div>
            </div>
        </div>

        
        <form method="POST" action="<?php echo e(route('app.profile.update')); ?>" class="ad-card mb-3">
            <?php echo csrf_field(); ?>
            <div class="head">
                <h3><i class="bi bi-person-vcard me-2"></i>Informasi Kontak</h3>
            </div>
            <div class="body">
                <div class="mb-3">
                    <label class="form-label" for="phone">Nomor Telepon <span class="text-danger">*</span></label>
                    <input id="phone" name="phone" class="form-control <?php $__errorArgs = ['phone'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" inputmode="tel" value="<?php echo e(old('phone', $user->phone)); ?>" required maxlength="20" placeholder="08xxxxxxxxxx">
                    <?php $__errorArgs = ['phone'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                        <div class="invalid-feedback"><?php echo e($message); ?></div>
                    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
                <button class="btn btn-primary btn-pt w-100"><i class="bi bi-save me-1"></i>Simpan Perubahan</button>
            </div>
        </form>

        
        <div class="ad-card mb-3 mb-lg-0">
            <div class="head">
                <h3><i class="bi bi-geo-alt me-2"></i>Pelacakan Lokasi</h3>
            </div>
            <div class="body small text-muted">
                <p class="mb-2">Saat Anda memakai kendaraan, lokasi perangkat dibagikan ke kantor <b>selama halaman ASDrive terbuka</b>.</p>
                <p class="mb-0">Peramban tidak dapat melacak saat halaman ditutup atau layar terkunci lama.</p>
            </div>
        </div>
    </div>

    
    <div class="col-12 col-lg-6">
        
        <form method="POST" action="<?php echo e(route('app.profile.password')); ?>" class="ad-card mb-3">
            <?php echo csrf_field(); ?>
            <div class="head">
                <h3><i class="bi bi-shield-lock me-2"></i>Ganti Kata Sandi</h3>
            </div>
            <div class="body">
                <div class="mb-3">
                    <label class="form-label" for="cp">Kata sandi saat ini</label>
                    <input id="cp" type="password" name="current_password" class="form-control <?php $__errorArgs = ['current_password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" autocomplete="current-password" required>
                    <?php $__errorArgs = ['current_password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                        <div class="invalid-feedback"><?php echo e($message); ?></div>
                    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="np">Kata sandi baru</label>
                    <input id="np" type="password" name="password" class="form-control <?php $__errorArgs = ['password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" autocomplete="new-password" required minlength="10">
                    <div class="form-text">Minimal 10 karakter, kombinasi huruf dan angka.</div>
                    <?php $__errorArgs = ['password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                        <div class="invalid-feedback d-block"><?php echo e($message); ?></div>
                    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="np2">Ulangi kata sandi baru</label>
                    <input id="np2" type="password" name="password_confirmation" class="form-control" autocomplete="new-password" required>
                </div>
                <button class="btn btn-outline-primary btn-pt w-100"><i class="bi bi-key me-1"></i>Ubah Kata Sandi</button>
            </div>
        </form>

        
        <div class="ad-card">
            <div class="body">
                <form method="POST" action="<?php echo e(route('logout')); ?>">
                    <?php echo csrf_field(); ?>
                    <button type="submit" class="btn btn-outline-danger btn-pt w-100 d-flex align-items-center justify-content-center gap-2 py-2">
                        <i class="bi bi-box-arrow-right"></i>
                        <span>Keluar Akun (Logout)</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.portal', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\ASDrive\admin-panel\resources\views/portal/profile.blade.php ENDPATH**/ ?>