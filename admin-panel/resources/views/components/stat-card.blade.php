@props(['icon', 'label', 'value', 'tone' => 'primary', 'href' => null, 'compact' => false])
@php($cls = 'ad-card stat-card tone-'.$tone.($compact ? ' compact' : ''))
@if($href)
<a href="{{ $href }}" class="{{ $cls }}">
@else
<div class="{{ $cls }}">
@endif
    <div class="icon"><i class="bi bi-{{ $icon }}"></i></div>
    <div class="txt">
        <div class="value" @if(is_numeric($value)) data-count="{{ (int) $value }}" @endif>{{ $value }}</div>
        <div class="label">{{ $label }}</div>
    </div>
@if($href)
</a>
@else
</div>
@endif
