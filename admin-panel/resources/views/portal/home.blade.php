@extends('layouts.portal')

@section('title', 'Beranda')

@section('content')

@php($first = explode(' ', trim(auth()->user()->name))[0])

<div class="pt-hero mb-3">
    <h2>Halo, {{ $first }}!</h2>

    <p>{{ $available }} dari {{ $totalVehicles }} kendaraan tersedia untuk dipinjam.</p>

    <div class="d-flex flex-wrap gap-2 mt-3">
        <a href="{{ route('app.bookings.create') }}" class="btn btn-light btn-pt d-inline-flex align-items-center justify-content-center gap-2 px-3 py-2">
            <i class="bi bi-plus-circle"></i>
            <span>Pinjam Kendaraan</span>
        </a>

        <a href="{{ route('app.vehicles') }}" class="btn btn-outline-light btn-pt d-inline-flex align-items-center justify-content-center gap-2 px-3 py-2">
            <i class="bi bi-car-front"></i>
            <span>Lihat Kendaraan</span>
        </a>
    </div>
</div>

@if($inUse)
    <div class="ad-card mb-3 border-warning" data-testid="in-use-card">
        <div class="body">
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="pt-pill busy">Sedang dipakai</span>
                <span class="small text-muted">
                    sejak {{ fmt_date($inUse->checkout?->picked_up_at ?? $inUse->pickup_date) }}
                </span>
            </div>

            <div class="fw-bold fs-5">
                {{ $inUse->vehicle_name_snapshot }} · {{ $inUse->plate_snapshot }}
            </div>

            <div class="text-muted mb-3">
                <i class="bi bi-geo-alt me-1"></i>
                Tujuan: {{ $inUse->destination }}
            </div>

            <div class="pt-actions row2">
                <a href="{{ route('app.bookings.destination', $inUse) }}" class="btn btn-outline-primary btn-pt d-inline-flex align-items-center justify-content-center gap-2">
                    <i class="bi bi-signpost-split"></i>
                    <span>Ganti Tujuan</span>
                </a>

                <a href="{{ route('app.bookings.checkin', $inUse) }}" class="btn btn-primary btn-pt d-inline-flex align-items-center justify-content-center gap-2">
                    <i class="bi bi-box-arrow-in-left"></i>
                    <span>Kembalikan Kendaraan</span>
                </a>
            </div>
        </div>
    </div>
@endif

<div class="pt-section mb-2">
    Peminjaman Aktif
</div>

@forelse($active->reject(fn ($b) => $inUse && $b->id === $inUse->id) as $booking)
    <div class="mb-2">
        @include('portal._booking_card', ['booking' => $booking])
    </div>
@empty
    @unless($inUse)
        <div class="ad-card mb-3">
            <div class="body text-center text-muted py-4">
                <i class="bi bi-calendar2-x fs-2 d-block mb-1"></i>
                Belum ada peminjaman aktif.

                <div class="mt-2">
                    <a href="{{ route('app.bookings.create') }}" class="btn btn-primary btn-sm d-inline-flex align-items-center justify-content-center gap-2">
                        <i class="bi bi-plus-circle"></i>
                        <span>Pinjam kendaraan sekarang</span>
                    </a>
                </div>
            </div>
        </div>
    @endunless
@endforelse

@if($frequent->isNotEmpty())
    <div class="pt-section">
        Tujuan yang sering Anda datangi
    </div>

    <div class="d-flex flex-wrap gap-2">
        @foreach($frequent as $f)
            <a class="pt-chip text-decoration-none"
               href="{{ route('app.bookings.create', ['tujuan' => $f->id]) }}">
                <i class="bi bi-clock-history"></i>
                <span>{{ $f->name }}</span>
            </a>
        @endforeach
    </div>
@endif

@endsection