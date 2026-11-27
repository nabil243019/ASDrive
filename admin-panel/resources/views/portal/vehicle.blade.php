@extends('layouts.portal')
@section('title', $vehicle->brand.' '.$vehicle->model)
@section('content')
<a href="{{ route('app.vehicles') }}" class="small d-inline-block mb-2"><i class="bi bi-arrow-left"></i> Semua kendaraan</a>
<div class="row g-3">
    <div class="col-12 col-lg-6">
        @include('portal._vehicle_card', ['v' => $v, 'link' => false])
        <dl class="ad-card body mt-3 mb-0">
            <div class="pt-kv"><dt>Nomor Polisi</dt><dd>{{ $vehicle->license_plate }}</dd></div>
            <div class="pt-kv"><dt>Merek / Model</dt><dd>{{ $vehicle->brand }} {{ $vehicle->model }}</dd></div>
            <div class="pt-kv"><dt>Tahun</dt><dd>{{ $vehicle->year ?: '-' }}</dd></div>
            <div class="pt-kv"><dt>Warna</dt><dd>{{ $vehicle->color ?: '-' }}</dd></div>
            <div class="pt-kv"><dt>Jumlah Kursi</dt><dd>{{ $vehicle->seats ?: '-' }}</dd></div>
            <div class="pt-kv"><dt>Bahan Bakar</dt><dd>{{ $vehicle->fuel_type ?: '-' }}</dd></div>
        </dl>
    </div>
    <div class="col-12 col-lg-6">
        @if(! $v['is_available'] && $v['current_booking'])
            @php($c = $v['current_booking'])
            <div class="ad-card"><div class="head"><h3>Sedang Dipegang</h3></div><div class="body">
                <dl class="mb-0">
                    <div class="pt-kv"><dt>Peminjam</dt><dd>{{ $c['is_mine'] ? $c['user'].' (Anda)' : $c['user'] }}</dd></div>
                    <div class="pt-kv"><dt>{{ $c['status'] === 'in_use' ? 'Dipakai sejak' : 'Tanggal ambil' }}</dt><dd>{{ $c['since_label'] }}</dd></div>
                    <div class="pt-kv"><dt>Status</dt><dd>{{ $c['status_label'] }}</dd></div>
                    @if($c['destination'])<div class="pt-kv"><dt>Tujuan</dt><dd>{{ $c['destination'] }}</dd></div>@endif
                </dl>
                <p class="pt-note mt-3 mb-0">Kendaraan dianggap dipakai sampai dikembalikan dan QR di pos satpam dipindai.</p>
            </div></div>
        @endif
        <div class="mt-3">
            @if($v['is_available'])
                <a class="btn btn-primary btn-pt w-100" href="{{ route('app.bookings.create', ['kendaraan' => $vehicle->id]) }}"><i class="bi bi-calendar-plus me-1"></i>Pinjam Kendaraan Ini</a>
            @else
                <button class="btn btn-secondary btn-pt w-100" disabled><i class="bi bi-slash-circle me-1"></i>Tidak Tersedia</button>
            @endif
        </div>
    </div>
</div>
@endsection
