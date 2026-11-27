<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['column', 'label']));

foreach ($attributes->all() as $__key => $__value) {
    if (in_array($__key, $__propNames)) {
        $$__key = $$__key ?? $__value;
    } else {
        $__newAttributes[$__key] = $__value;
    }
}

$attributes = new \Illuminate\View\ComponentAttributeBag($__newAttributes);

unset($__propNames);
unset($__newAttributes);

foreach (array_filter((['column', 'label']), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<?php
    $active = request('sort') === $column;
    $dir = $active && request('dir') === 'asc' ? 'desc' : 'asc';
    $url = request()->fullUrlWithQuery(['sort' => $column, 'dir' => $dir, 'page' => null]);
?>
<th <?php echo e($attributes); ?>>
    <a href="<?php echo e($url); ?>"><?php echo e($label); ?>

        <?php if($active): ?><i class="bi bi-caret-<?php echo e(request('dir') === 'asc' ? 'up' : 'down'); ?>-fill"></i><?php else: ?><i class="bi bi-chevron-expand opacity-50"></i><?php endif; ?>
    </a>
</th>
<?php /**PATH C:\laragon\www\ASDrive\admin-panel\resources\views/components/sort-th.blade.php ENDPATH**/ ?>