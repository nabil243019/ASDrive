@php($s = $booking->status)
<a href="{{ route('app.bookings.show', $booking) }}" class="ad-card pt-bk" data-booking="{{ $booking->id }}">
    <div class="top">
        <div class="ic"><i class="bi bi-car-front-fill"></i></div>
        <div class="flex-grow-1" style="min-width:0">
            <div class="fw-bold text-truncate">{{ $booking->vehicle_name_snapshot }}</div>
            <span class="pt-veh-plate small text-muted">{{ $booking->plate_snapshot }}</span>
        </div>
        <x-status-badge :status="$s" />
    </div>
    <div class="meta">
        <div><i class="bi bi-calendar-event"></i>@if($s === \App\Enums\BookingStatus::InUse)Diambil {{ fmt_date($booking->checkout?->picked_up_at ?? $booking->pickup_date) }} · belum dikembalikan @else Tanggal ambil: {{ fmt_date($booking->pickup_date) }} @endif</div>
        <div class="text-truncate"><i class="bi bi-geo-alt"></i>{{ $booking->destination }}</div>
        @if($booking->is_detail_purged)<div class="pt-note"><i class="bi bi-eraser"></i>Foto dan jejak lokasi sudah dihapus (lewat masa simpan). Ringkasan tetap ada.</div>@endif
    </div>
</a>
