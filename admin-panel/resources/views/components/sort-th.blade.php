@props(['column', 'label'])
@php
    $active = request('sort') === $column;
    $dir = $active && request('dir') === 'asc' ? 'desc' : 'asc';
    $url = request()->fullUrlWithQuery(['sort' => $column, 'dir' => $dir, 'page' => null]);
@endphp
<th {{ $attributes }}>
    <a href="{{ $url }}">{{ $label }}
        @if($active)<i class="bi bi-caret-{{ request('dir') === 'asc' ? 'up' : 'down' }}-fill"></i>@else<i class="bi bi-chevron-expand opacity-50"></i>@endif
    </a>
</th>
