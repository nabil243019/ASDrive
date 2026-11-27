{{-- Kartu kendaraan: hijau = tersedia, merah = tidak tersedia (dipakai/dipesan), abu-abu = perawatan. $v = item vehicleOverview --}}
@php
    $maint = ! $v['is_available'] && ($v['unavailable_reason'] ?? null) === 'maintenance';
    $state = $v['is_available'] ? 'free' : ($maint ? 'maint' : 'busy');
    $label = $v['is_available'] ? 'Tersedia' : ($maint ? 'Perawatan' : 'Tidak tersedia');
    $cur = $v['current_booking'] ?? null;
    $tag = $link ?? true ? 'a' : 'div';
@endphp
<{{ $tag }} @if($tag === 'a') href="{{ route('app.vehicles.show', $v['id']) }}" @endif class="pt-veh {{ $state }}" data-vehicle="{{ $v['id'] }}" data-state="{{ $state }}">
    <div class="ic"><i class="bi bi-{{ $maint ? 'wrench-adjustable' : 'car-front-fill' }}"></i></div>
    <div class="flex-grow-1" style="min-width:0">
        <div class="d-flex justify-content-between align-items-start gap-2">
            <div style="min-width:0"><div class="nm">{{ $v['brand'] }} {{ $v['model'] }}</div><span class="plate">{{ $v['license_plate'] }}</span></div>
            <span class="pt-pill {{ $state }}">{{ $label }}</span>
        </div>
        @if(! $v['is_available'] && $cur)
            <div class="who"><i class="bi bi-person-fill me-1"></i><b>{{ $cur['is_mine'] ? $cur['user'].' (Anda)' : $cur['user'] }}</b>
                <small>{{ $cur['status'] === 'in_use' ? 'Dipakai sejak' : 'Akan diambil' }} {{ $cur['since_label'] }}@if($cur['status'] === 'in_use') · belum dikembalikan @elseif($cur['status'] === 'pending') · menunggu persetujuan @endif</small></div>
        @elseif(! $v['is_available'] && $maint)
            <div class="who"><small>{{ $v['unavailable_note'] ?: 'Sedang dalam perawatan.' }}</small></div>
        @endif
    </div>
</{{ $tag }}>
