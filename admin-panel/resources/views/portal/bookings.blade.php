@extends('layouts.portal')
@section('title', 'Peminjaman')
@section('content')
<ul class="nav nav-pills mb-3" role="tablist">
    <li class="nav-item"><a class="nav-link {{ $scope === 'active' ? 'active' : '' }}" href="{{ route('app.bookings.index') }}">Aktif</a></li>
    <li class="nav-item"><a class="nav-link {{ $scope === 'history' ? 'active' : '' }}" href="{{ route('app.bookings.index', ['tab' => 'riwayat']) }}">Riwayat</a></li>
</ul>
<div class="row g-3">
    @forelse($items as $booking)
        <div class="col-12 col-md-6">@include('portal._booking_card', ['booking' => $booking])</div>
    @empty
        <div class="col-12"><div class="ad-card"><div class="body text-center text-muted py-5">
            <i class="bi bi-calendar2-x fs-1 d-block mb-2"></i>
            @if($scope === 'active')<b>Tidak ada peminjaman aktif</b><div>Peminjaman yang diajukan atau sedang berjalan tampil di sini.</div><a href="{{ route('app.bookings.create') }}" class="btn btn-primary mt-3">Pinjam Kendaraan</a>
            @else<b>Belum ada riwayat</b><div>Peminjaman yang selesai, ditolak, atau dibatalkan tampil di sini{{ $retentionDays > 0 ? ' selama '.$retentionDays.' hari' : '' }}.</div>@endif
        </div></div></div>
    @endforelse
</div>
@if($scope === 'history' && $retentionDays > 0)<p class="pt-note mt-3"><i class="bi bi-info-circle"></i> Riwayat di aplikasi disimpan {{ $retentionDays }} hari. Setelahnya foto dan jejak lokasi dihapus; ringkasannya tetap ada di kantor.</p>@endif
<div class="mt-3">{{ $items->links() }}</div>
@endsection
@extends('layouts.portal')
@section('title', 'Peminjaman')
@section('content')
<h2 class="pt-page-title d-lg-none">Peminjaman</h2>

<div class="row g-3 justify-content-center">
    <div class="col-12 col-lg-10 col-xl-8">
        {{-- Navigasi Tab --}}
        <ul class="nav nav-pills mb-3" role="tablist">
            <li class="nav-item">
                <a class="nav-link {{ $scope === 'active' ? 'active' : '' }}" href="{{ route('app.bookings.index') }}">Aktif</a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ $scope === 'history' ? 'active' : '' }}" href="{{ route('app.bookings.index', ['tab' => 'riwayat']) }}">Riwayat</a>
            </li>
        </ul>

        {{-- Daftar Kartu Peminjaman --}}
        <div class="row g-3">
            @forelse($items as $booking)
                <div class="col-12 col-md-6">
                    @include('portal._booking_card', ['booking' => $booking])
                </div>
            @empty
                <div class="col-12">
                    <div class="ad-card">
                        <div class="body text-center text-muted py-5">
                            <i class="bi bi-calendar2-x fs-1 d-block mb-2"></i>
                            @if($scope === 'active')
                                <b>Tidak ada peminjaman aktif</b>
                                <div class="mt-1">Peminjaman yang diajukan atau sedang berjalan tampil di sini.</div>
                                <a href="{{ route('app.bookings.create') }}" class="btn btn-primary mt-3 d-inline-flex align-items-center gap-2">
                                    <i class="bi bi-plus-circle"></i>
                                    <span>Pinjam Kendaraan</span>
                                </a>
                            @else
                                <b>Belum ada riwayat</b>
                                <div class="mt-1">Peminjaman yang selesai, ditolak, atau dibatalkan tampil di sini{{ $retentionDays > 0 ? ' selama '.$retentionDays.' hari' : '' }}.</div>
                            @endif
                        </div>
                    </div>
                </div>
            @endforelse
        </div>

        {{-- Catatan Retensi --}}
        @if($scope === 'history' && $retentionDays > 0)
            <p class="pt-note mt-3 mb-0">
                <i class="bi bi-info-circle me-1"></i> Riwayat di aplikasi disimpan {{ $retentionDays }} hari. Setelahnya foto dan jejak lokasi dihapus; ringkasannya tetap ada di kantor.
            </p>
        @endif

        {{-- Pagination --}}
        <div class="d-flex justify-content-center mt-3">
            {{ $items->links() }}
        </div>
    </div>
</div>
@endsection