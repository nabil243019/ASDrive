<?php $__env->startSection('title', 'Kendaraan'); ?>
<?php $__env->startSection('content'); ?>
<h2 class="pt-page-title d-lg-none">Kendaraan</h2>
<p class="pt-page-sub">Hijau = tersedia; Merah = tidak tersedia. Untuk mobil yang tidak tersedia, akan terlihat siapa yang sedang memakainya.</p>
<div class="row g-2 align-items-center mb-3">
    <div class="col-12 col-md-7 col-lg-6">
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-search"></i></span>
            <input id="vSearch" class="form-control" type="search" placeholder="Cari merek, model, atau nomor polisi" aria-label="Cari kendaraan">
        </div>
    </div>
    <div class="col">
        <div class="pt-legend">
            <span style="--c:var(--pt-ok)">Tersedia</span>
            <span style="--c:var(--pt-bad)">Tidak tersedia</span>
            <span style="--c:var(--pt-maint)">Perawatan</span>
        </div>
    </div>
</div>
<div class="row g-3" id="vList">
    <?php $__empty_1 = true; $__currentLoopData = $overview; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <div class="col-12 col-md-6 col-xl-4" data-search="<?php echo e(strtolower($v['brand'].' '.$v['model'].' '.$v['license_plate'])); ?>">
            <?php echo $__env->make('portal._vehicle_card', ['v' => $v], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <div class="col-12">
            <div class="ad-card">
                <div class="body text-center text-muted py-4">Administrator belum menambahkan kendaraan.</div>
            </div>
        </div>
    <?php endif; ?>
</div>
<div id="vEmpty" class="ad-card mt-3" hidden>
    <div class="body text-center text-muted py-4">Tidak ada kendaraan yang cocok dengan pencarian.</div>
</div>
<?php $__env->stopSection(); ?>
<?php $__env->startPush('scripts'); ?>
<script>
(function () {
  var q = document.getElementById('vSearch'), items = document.querySelectorAll('#vList [data-search]'), empty = document.getElementById('vEmpty');
  q.addEventListener('input', function () {
    var words = q.value.toLowerCase().trim().split(/\s+/).filter(Boolean), shown = 0;
    items.forEach(function (el) { var ok = words.every(function (w) { return el.dataset.search.indexOf(w) > -1; }); el.hidden = !ok; if (ok) shown++; });
    empty.hidden = shown > 0 || !items.length;
  });
})();
</script>
<?php $__env->stopPush(); ?>
<?php echo $__env->make('layouts.portal', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\ASDrive\admin-panel\resources\views/portal/vehicles.blade.php ENDPATH**/ ?>