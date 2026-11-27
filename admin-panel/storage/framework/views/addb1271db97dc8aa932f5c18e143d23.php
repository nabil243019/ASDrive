
<div class="dropdown theme-switch <?php echo e($float ?? false ? 'theme-float' : ''); ?>">
    <button class="ad-icon-btn" type="button" data-bs-toggle="dropdown" aria-label="Ganti tema tampilan" title="Tema tampilan">
        <i class="bi bi-sun-fill" data-theme-icon="light"></i><i class="bi bi-moon-stars-fill" data-theme-icon="dark"></i>
    </button>
    <ul class="dropdown-menu dropdown-menu-end shadow">
        <li><button type="button" class="dropdown-item" data-theme-set="light"><i class="bi bi-sun"></i>Terang<i class="bi bi-check2 check"></i></button></li>
        <li><button type="button" class="dropdown-item" data-theme-set="dark"><i class="bi bi-moon-stars"></i>Gelap<i class="bi bi-check2 check"></i></button></li>
        <li><button type="button" class="dropdown-item" data-theme-set="system"><i class="bi bi-circle-half"></i>Ikuti sistem<i class="bi bi-check2 check"></i></button></li>
    </ul>
</div>
<?php /**PATH C:\laragon\www\ASDrive\admin-panel\resources\views/partials/theme-toggle.blade.php ENDPATH**/ ?>