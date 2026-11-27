@props(['status' => null, 'label' => null, 'color' => 'secondary'])
@php
    if ($status instanceof \App\Enums\BookingStatus) {
        $label = $status->label();
        $color = $status->color();
    }
@endphp
<span {{ $attributes->merge(['class' => 'badge text-bg-'.$color]) }}>{{ $label }}</span>
