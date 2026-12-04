<?php $__env->startSection('title', 'QR Pengembalian'); ?>

<?php $__env->startPush('styles'); ?>
<style>
    .qr-poster{max-width:560px;margin:0 auto;text-align:center;padding:2rem 1.5rem}
    .qr-poster .qr-box{display:inline-block;padding:1rem;background:#fff;border:3px solid #111;border-radius:.75rem}
    .qr-poster .qr-box svg,.qr-poster .qr-box img{display:block;width:320px;height:320px;max-width:100%}
    .qr-poster h3{font-weight:800;margin-bottom:.25rem}
    .qr-steps{text-align:left;display:inline-block;margin-top:1rem}
    @media print{
        body{background:#fff!important}
        .ad-sidebar,.ad-topbar,.ad-footer,.no-print,.alert{display:none!important}
        .ad-main,.ad-content,main{margin:0!important;padding:0!important}
        .qr-poster{max-width:none;padding:0}
        .qr-poster .qr-box svg,.qr-poster .qr-box img{width:420px;height:420px}
        .ad-card{border:0!important;box-shadow:none!important}
    }
</style>
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
<div class="page-head no-print">
    <div>
        <h2>QR Pengembalian Kendaraan</h2>
        <p>Cetak QR ini dan tempel di pos satpam. Peminjam wajib memindainya di aplikasi saat mengembalikan kendaraan, sehingga admin tahu kendaraan benar-benar sudah kembali di kantor.</p>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Cetak</button>
    </div>
</div>

<div class="ad-card">
    <div class="body">
        <div class="qr-poster">
            <h3>Pengembalian Kendaraan</h3>
            <div class="text-muted mb-3"><?php echo e($office['name'] ?: 'Kantor'); ?></div>
            <div class="qr-box" id="qrBox" role="img" aria-label="Kode QR pengembalian kendaraan ASDrive"></div>
            <noscript><p class="text-danger mt-3">Aktifkan JavaScript untuk menampilkan QR.</p></noscript>
            <div class="mt-3">
                <div class="fw-semibold">Cara mengembalikan kendaraan</div>
                <ol class="qr-steps mb-0">
                    <li>Parkir kendaraan di kantor.</li>
                    <li>Buka aplikasi ASDrive &rarr; pilih peminjaman &rarr; <b>Kembalikan Kendaraan</b>.</li>
                    <li>Foto odometer, lalu <b>pindai QR ini</b>.</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<div class="ad-card mt-3 no-print">
    <div class="head"><h3>Kode QR dibuat ulang</h3></div>
    <div class="body">
        <p class="mb-2">Gunakan hanya bila QR yang tercetak hilang atau dicurigai difoto orang yang tidak berhak. QR lama langsung tidak berlaku, jadi QR baru harus dicetak dan dipasang ulang.</p>
        <form method="POST" action="<?php echo e(route('admin.return-qr.regenerate')); ?>" data-confirm="Buat kode QR baru? QR yang sudah dicetak akan berhenti berfungsi sampai QR baru dicetak dan dipasang.">
            <?php echo csrf_field(); ?>
            <button class="btn btn-outline-danger"><i class="bi bi-arrow-repeat me-1"></i>Buat Ulang Kode QR</button>
        </form>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
<script src="<?php echo e(asset('js/lib/qrcode.js')); ?>"></script>
<script>
    (function () {
        var box = document.getElementById('qrBox');
        try {
            var qr = qrcode(0, 'M');
            qr.addData(<?php echo json_encode($payload, 15, 512) ?>);
            qr.make();
            box.innerHTML = qr.createSvgTag({ cellSize: 8, margin: 0, scalable: true });
        } catch (e) {
            box.textContent = 'QR gagal dibuat: ' + e.message;
        }
    })();
</script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\ASDrive\admin-panel\resources\views/admin/return-qr/show.blade.php ENDPATH**/ ?>