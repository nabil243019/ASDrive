@props(['icon' => 'inbox', 'text' => 'Belum ada data.'])
<div class="empty-state">
    <i class="bi bi-{{ $icon }}"></i>
    <div>{{ $text }}</div>
    {{ $slot }}
</div>
