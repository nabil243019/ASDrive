<?php $__env->startSection('title', 'Profil'); ?>
<?php $__env->startSection('content'); ?>
<div class="row g-3">
    <div class="col-12 col-lg-6">
        <div class="ad-card mb-3"><div class="body d-flex align-items-center gap-3">
            <span class="ad-avatar" style="width:56px;height:56px;font-size:1.4rem"><?php echo e(strtoupper(mb_substr($user->name, 0, 1))); ?></span>
            <div style="min-width:0"><div class="fw-bold fs-5 text-truncate"><?php echo e($user->name); ?></div><div class="text-muted small"><?php echo e($user->email); ?><?php if($user->employee_id): ?> · <?php echo e($user->employee_id); ?><?php endif; ?></div></div>
        </div></div>

        <form method="POST" action="<?php echo e(route('app.profile.update')); ?>" class="ad-card mb-3"><?php echo csrf_field(); ?>
            <div class="head"><h3><i class="bi bi-person-lines-fill me-2"></i>Kontak & Notifikasi</h3></div>
            <div class="body">
                <div class="mb-3"><label class="form-label" for="phone">Nomor telepon <span class="text-danger">*</span></label><input id="phone" name="phone" class="form-control <?php $__errorArgs = ['phone'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" inputmode="tel" value="<?php echo e(old('phone', $user->phone)); ?>" required maxlength="20"><?php $__errorArgs = ['phone'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="invalid-feedback"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?></div>
                <div class="mb-3"><label class="form-label" for="wa">Nomor WhatsApp</label><input id="wa" name="whatsapp_number" class="form-control <?php $__errorArgs = ['whatsapp_number'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" inputmode="tel" value="<?php echo e(old('whatsapp_number', $user->whatsapp_number)); ?>" maxlength="20" placeholder="081234567890"><?php $__errorArgs = ['whatsapp_number'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="invalid-feedback"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?></div>
                <button class="btn btn-primary btn-pt w-100"><i class="bi bi-save me-1"></i>Simpan</button>
            </div>
        </form>
    </div>

    <div class="col-12 col-lg-6">
        <div class="ad-card mb-3"><div class="head"><h3><i class="bi bi-bell me-2"></i>Notifikasi di Perangkat Ini</h3></div><div class="body">
            <p class="small text-muted">Terima pemberitahuan (disetujui, ditolak, peringatan) walau halaman ASDrive sedang tidak dibuka. Butuh HTTPS.</p>
            <div id="pushState" class="small mb-2"></div>
            <button type="button" class="btn btn-outline-primary btn-pt w-100" id="pushBtn"><i class="bi bi-bell me-1"></i>Aktifkan Notifikasi</button>
            <p class="pt-note mt-2 mb-0">Perangkat terdaftar: <?php echo e($pushSubs); ?></p>
        </div></div>

        <div class="ad-card mb-3"><div class="head"><h3><i class="bi bi-geo-alt me-2"></i>Pelacakan Lokasi</h3></div><div class="body small">
            <p class="mb-2">Saat Anda memakai kendaraan, lokasi perangkat dibagikan ke kantor <b>selama halaman ASDrive terbuka</b>. Biarkan halaman tetap terbuka dan lokasi menyala sampai kendaraan dikembalikan.</p>
            <p class="mb-0 text-muted">Peramban tidak dapat melacak saat halaman ditutup atau layar terkunci lama. Kantor memantau lokasi hanya selama peminjaman berjalan.</p>
        </div></div>

        <form method="POST" action="<?php echo e(route('app.profile.password')); ?>" class="ad-card mb-3"><?php echo csrf_field(); ?>
            <div class="head"><h3><i class="bi bi-shield-lock me-2"></i>Ganti Kata Sandi</h3></div>
            <div class="body">
                <div class="mb-3"><label class="form-label" for="cp">Kata sandi saat ini</label><input id="cp" type="password" name="current_password" class="form-control <?php $__errorArgs = ['current_password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" autocomplete="current-password" required><?php $__errorArgs = ['current_password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="invalid-feedback"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?></div>
                <div class="mb-3"><label class="form-label" for="np">Kata sandi baru</label><input id="np" type="password" name="password" class="form-control <?php $__errorArgs = ['password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" autocomplete="new-password" required minlength="10"><div class="form-text">Minimal 10 karakter, ada huruf dan angka.</div><?php $__errorArgs = ['password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="invalid-feedback d-block"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?></div>
                <div class="mb-3"><label class="form-label" for="np2">Ulangi kata sandi baru</label><input id="np2" type="password" name="password_confirmation" class="form-control" autocomplete="new-password" required></div>
                <button class="btn btn-outline-primary btn-pt w-100"><i class="bi bi-key me-1"></i>Ubah Kata Sandi</button>
            </div>
        </form>
        <form method="POST" action="<?php echo e(route('app.logout')); ?>"><?php echo csrf_field(); ?><button class="btn btn-outline-danger btn-pt w-100"><i class="bi bi-box-arrow-right me-1"></i>Keluar</button></form>
    </div>
</div>
<?php $__env->stopSection(); ?>
<?php $__env->startPush('scripts'); ?>
<script>
(function () {
  var btn = document.getElementById('pushBtn'), st = document.getElementById('pushState');
  if (!PT.pushSupported() || !PT.pushSecure()) {
    btn.disabled = true; st.innerHTML = '<span class="text-warning"><i class="bi bi-exclamation-triangle me-1"></i>' + (PT.pushSecure() ? 'Peramban ini belum mendukung notifikasi.' : 'Notifikasi butuh HTTPS. Buka ASDrive lewat alamat https://.') + '</span>'; return;
  }
  function paint() { var p = Notification.permission; st.innerHTML = p === 'granted' ? '<span class="text-success"><i class="bi bi-check-circle-fill me-1"></i>Aktif di perangkat ini.</span>' : (p === 'denied' ? '<span class="text-danger"><i class="bi bi-x-circle-fill me-1"></i>Diblokir. Izinkan lewat pengaturan situs di peramban.</span>' : '<span class="text-muted">Belum aktif.</span>'); }
  paint();
  btn.addEventListener('click', function () {
    PT.busy(btn, true, 'Mengaktifkan…');
    PT.enablePush().then(function () { PT.toast('Notifikasi diaktifkan di perangkat ini.', 'success'); }, function (e) { PT.toast(e.message, 'danger', 7000); }).then(function () { PT.busy(btn, false); paint(); });
  });
})();
</script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.portal', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\ASDrive\admin-panel\resources\views/portal/profile.blade.php ENDPATH**/ ?>