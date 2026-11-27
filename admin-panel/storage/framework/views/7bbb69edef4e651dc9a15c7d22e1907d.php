
<?php
    $pid = $pid ?? 'pp';
    $ppOffice = ['lat' => $office['lat'] ?? null, 'lng' => $office['lng'] ?? null, 'name' => $office['name'] ?? ''];
    $ppFrequent = $frequent->map(function ($f) { return ['id' => $f->id, 'name' => $f->name, 'lat' => (float) $f->lat, 'lng' => (float) $f->lng]; })->values()->all();
?>
<div class="pt-place" id="<?php echo e($pid); ?>" data-office="<?php echo e(json_encode($ppOffice)); ?>" data-frequent="<?php echo e(json_encode($ppFrequent)); ?>">
    <div data-pp-frequent <?php if($frequent->isEmpty()): ?> hidden <?php endif; ?>>
        <div class="small fw-semibold text-muted mb-2">Tujuan yang sering Anda datangi</div>
        <div class="d-flex flex-wrap gap-2 mb-3" data-pp-chips></div>
    </div>
    <label class="form-label" for="<?php echo e($pid); ?>-q">Cari tujuan <span class="text-danger">*</span></label>
    <div class="input-group mb-2">
        <input id="<?php echo e($pid); ?>-q" type="search" class="form-control" placeholder="Nama tempat atau alamat (min. 3 huruf)" autocomplete="off" data-pp-q>
        <button type="button" class="btn btn-outline-primary" data-pp-search><i class="bi bi-search me-1"></i>Cari</button>
    </div>
    <div class="pt-results mb-2" data-pp-results hidden role="listbox"></div>
    <div class="pt-map mb-2" data-pp-map aria-label="Peta pemilih tujuan"></div>
    <div class="pt-note mb-2"><i class="bi bi-hand-index"></i> Ketuk peta untuk menaruh penanda tujuan.</div>
    <div class="ad-card" data-pp-selected hidden><div class="body py-2 d-flex gap-2 align-items-start"><i class="bi bi-geo-alt-fill text-danger fs-5"></i><div class="flex-grow-1" style="min-width:0"><div class="fw-bold" data-pp-name></div><div class="small text-muted" data-pp-addr></div><div class="small mt-1" data-pp-route></div></div></div></div>
</div>
<?php /**PATH C:\laragon\www\ASDrive\admin-panel\resources\views/portal/_place_picker.blade.php ENDPATH**/ ?>