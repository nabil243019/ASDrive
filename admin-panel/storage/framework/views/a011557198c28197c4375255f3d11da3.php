
<div class="pt-photo" id="<?php echo e($pid ?? 'ph'); ?>">

    <div class="pt-shot" data-ph-shot>

        <div class="empty" data-ph-empty>
            <i class="bi bi-camera"></i>
            Belum ada foto

            <div class="small">
                Foto angka odometer (speedometer) sampai terbaca jelas.
            </div>
        </div>

        <img
            alt="Pratinjau foto odometer"
            data-ph-img
            hidden
        >

    </div>

    <div class="pt-actions row2 mt-2">

        <button
            type="button"
            class="btn btn-outline-primary btn-pt"
            data-ph-take
        >
            <i class="bi bi-camera me-1"></i>
            <span data-ph-label>Ambil Foto</span>
        </button>

    </div>

    <input
        type="file"
        accept="image/*"
        capture="environment"
        hidden
        data-ph-file
    >

</div><?php /**PATH C:\laragon\www\ASDrive\admin-panel\resources\views/portal/_photo_widget.blade.php ENDPATH**/ ?>