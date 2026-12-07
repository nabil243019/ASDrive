<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <link rel="manifest" href="<?php echo e(asset('manifest.webmanifest')); ?>">
    <title>Masuk · ASDrive</title>
    <?php echo $__env->make('partials.theme-init', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php echo $__env->make('partials.head-icons', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="<?php echo e(asset('css/asdrive.css')); ?>?v=<?php echo e(filemtime(public_path('css/asdrive.css'))); ?>" rel="stylesheet">
    <link href="<?php echo e(asset('css/asdrive-motion.css')); ?>?v=<?php echo e(filemtime(public_path('css/asdrive-motion.css'))); ?>" rel="stylesheet">
    <style>
        /* Memastikan border input-group rapi dengan tema dark/light */
        .input-group .btn-toggle-pw {
            border-color: var(--bs-border-color, #dee2e6);
            background-color: transparent;
            color: var(--bs-body-color, #212529);
        }
        .input-group .btn-toggle-pw:hover, 
        .input-group .btn-toggle-pw:focus {
            background-color: rgba(255, 255, 255, 0.05);
            color: var(--bs-primary, #fd7e14);
            box-shadow: none;
        }
    </style>
</head>
<body>
<div id="ad-progress" aria-hidden="true"></div>
<div class="auth-wrap">
    <section class="auth-hero">
        <div class="brand d-flex align-items-center gap-3" style="z-index:1;position:relative">
            <img src="<?php echo e(asset('img/logo.png')); ?>" width="56" height="56" alt="Logo ASNET" style="background:#fff;border-radius:14px;padding:6px;object-fit:contain;box-shadow:0 4px 14px rgba(0,0,0,.18)">
            <div>
                <div class="fw-bold fs-3 lh-1">ASDrive</div>
                <div class="small" style="color:rgba(255,255,255,.85)">PT Usaha Adi Sanggoro (ASNET)</div>
            </div>
        </div>
        <div style="z-index:1;position:relative">
           <h1 class="h2 fw-bold mb-3">Pinjam dan kelola kendaraan operasional dengan rapi dan terpantau</h1>

            <ul class="list-unstyled d-flex flex-column gap-2 mb-0">
                <li class="d-flex align-items-center gap-2">
                    <i class="bi bi-calendar-check"></i>
                    <span>Peminjaman cukup pilih tanggal ambil</span>
                </li>
                <li class="d-flex align-items-center gap-2">
                    <i class="bi bi-camera"></i>
                    <span>Foto odometer dan scan QR untuk pengembalian</span>
                </li>
                <li class="d-flex align-items-center gap-2">
                    <i class="bi bi-file-earmark-excel"></i>
                    <span>Laporan dapat di expor ke Excel untuk admin</span>
                </li>
            </ul>
        </div>
        <div class="small" style="color:rgba(255,255,255,.85);z-index:1;position:relative">&copy; <?php echo e(date('Y')); ?> PT Usaha Adi Sanggoro (ASNET)</div>
    </section>

    <section class="auth-form">
        <?php echo $__env->make('partials.theme-toggle', ['float' => true], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <div class="box">
            <img class="logo-sm" src="<?php echo e(asset('img/logo.png')); ?>" alt="Logo ASNET">
            <h1 class="mb-1">Masuk</h1>
            <p class="text-muted mb-4">Masuk untuk meminjam kendaraan atau mengelola sistem</p>

            <?php if(session('success')): ?><div class="alert alert-success py-2"><?php echo e(session('success')); ?></div><?php endif; ?>
            <?php if(!empty($sudahAdmin) || !empty($sudahTeknisi)): ?>
                <div class="alert alert-info py-2 small" id="sudahMasuk">
                    <i class="bi bi-info-circle me-1"></i>Browser ini sudah masuk:
                    <?php if(!empty($sudahAdmin)): ?> <a href="<?php echo e(route('admin.dashboard')); ?>" class="fw-semibold">Panel Admin (<?php echo e($sudahAdmin->name); ?>)</a><?php endif; ?>
                    <?php if(!empty($sudahAdmin) && !empty($sudahTeknisi)): ?> &middot; <?php endif; ?>
                    <?php if(!empty($sudahTeknisi)): ?> <a href="<?php echo e(route('app.home')); ?>" class="fw-semibold">Aplikasi Teknisi (<?php echo e($sudahTeknisi->name); ?>)</a><?php endif; ?>
                    <div class="text-muted mt-1">Anda boleh masuk dengan akun lain di bawah; login yang sudah ada tidak terganggu.</div>
                </div>
            <?php endif; ?>
            <?php if($errors->any()): ?><div class="alert alert-danger py-2"><i class="bi bi-exclamation-triangle-fill me-1"></i><?php echo e($errors->first()); ?></div><?php endif; ?>

            <form method="POST" action="<?php echo e(route('login.attempt')); ?>" novalidate>
                <?php echo csrf_field(); ?>
                <div class="mb-3">
                    <label for="email" class="form-label">Email atau ID Karyawan</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                        <input type="text" id="email" name="email" value="<?php echo e(old('email')); ?>" class="form-control" placeholder="Email atau ID Karyawan" required autofocus autocomplete="username" autocapitalize="off" spellcheck="false">
                    </div>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Kata Sandi</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input type="password" id="password" name="password" class="form-control" placeholder="Masukkan kata sandi" required autocomplete="current-password">
                        <button type="button" class="btn btn-outline-secondary btn-toggle-pw" id="btnTogglePw" tabindex="-1" aria-label="Tampilkan atau sembunyikan kata sandi">
                            <i class="bi bi-eye" id="iconTogglePw"></i>
                        </button>
                    </div>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="form-check mb-0">
                        <input class="form-check-input" type="checkbox" name="remember" id="remember">
                        <label class="form-check-label" for="remember">Ingat saya di perangkat ini</label>
                    </div>
                    <a href="<?php echo e(route('password.request')); ?>" class="small">Lupa kata sandi?</a>
                </div>
                <button class="btn btn-primary w-100 py-2" type="submit"><i class="bi bi-box-arrow-in-right me-1"></i> Masuk</button>
            </form>

            <p class="text-muted small mt-4 mb-0"><i class="bi bi-info-circle me-1"></i>Akun dibuat oleh administrator. Teknisi/karyawan masuk ke aplikasi peminjaman, administrator ke dasbor.</p>
        </div>
    </section>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo e(asset('js/asdrive.js')); ?>"></script>
<script src="<?php echo e(asset('js/admin-motion.js')); ?>?v=<?php echo e(filemtime(public_path('js/admin-motion.js'))); ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var pwInput = document.getElementById('password');
    var btnToggle = document.getElementById('btnTogglePw');
    var iconToggle = document.getElementById('iconTogglePw');

    if (btnToggle && pwInput && iconToggle) {
        btnToggle.addEventListener('click', function () {
            var isPassword = pwInput.getAttribute('type') === 'password';
            pwInput.setAttribute('type', isPassword ? 'text' : 'password');
            iconToggle.classList.toggle('bi-eye', !isPassword);
            iconToggle.classList.toggle('bi-eye-slash', isPassword);
        });
    }
});
</script>
</body>
</html><?php /**PATH C:\laragon\www\ASDrive\admin-panel\resources\views/auth/login.blade.php ENDPATH**/ ?>