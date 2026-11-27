@extends('layouts.admin')
@section('title', 'Peminjaman Kendaraan')

@section('content')
<div class="page-head">
    <div>
        <h2>Peminjaman Kendaraan</h2>
        <p>Tinjau, setujui, atau tolak permintaan peminjaman dari teknisi.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.bookings.calendar') }}" class="btn btn-outline-primary"><i class="bi bi-calendar3 me-1"></i>Kalender</a>
        <a href="{{ route('admin.bookings.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Buat Peminjaman</a>
    </div>
</div>

<div class="ad-card">
    <form method="GET" class="filter-bar">
        <div style="min-width:220px" class="flex-grow-1">
            <label class="form-label">Cari</label>
            <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Nama, nomor polisi, tujuan">
        </div>
        <div>
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
                <option value="">Semua</option>
                @foreach($statuses as $value => $label)<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach
            </select>
        </div>
        <div>
            <label class="form-label">Kendaraan</label>
            <select name="vehicle_id" class="form-select">
                <option value="">Semua</option>
                @foreach($vehicles as $v)<option value="{{ $v->id }}" @selected((string) request('vehicle_id') === (string) $v->id)>{{ $v->display_name }}</option>@endforeach
            </select>
        </div>
        <div>
            <label class="form-label">Karyawan</label>
            <select name="user_id" class="form-select">
                <option value="">Semua</option>
                @foreach($users as $u)<option value="{{ $u->id }}" @selected((string) request('user_id') === (string) $u->id)>{{ $u->name }}</option>@endforeach
            </select>
        </div>
        <div>
            <label class="form-label">Dari Tanggal</label>
            <input type="text" name="date_from" value="{{ request('date_from') }}" class="form-control js-date" placeholder="Pilih tanggal">
        </div>
        <div>
            <label class="form-label">Sampai Tanggal</label>
            <input type="text" name="date_to" value="{{ request('date_to') }}" class="form-control js-date" placeholder="Pilih tanggal">
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-primary"><i class="bi bi-search me-1"></i>Terapkan</button>
            <a href="{{ route('admin.bookings.index') }}" class="btn btn-outline-secondary">Atur Ulang</a>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-ad">
            <thead>
            <tr>
                <x-sort-th column="id" label="ID" />
                <th>Karyawan</th>
                <th>Kendaraan</th>
                <x-sort-th column="pickup_date" label="Tanggal Ambil" />
                <th>Pengembalian</th>
                <th>Tujuan</th>
                <x-sort-th column="status" label="Status" />
                <th class="text-end">Aksi</th>
            </tr>
            </thead>
            <tbody>
            @forelse($bookings as $b)
                <tr>
                    <td class="fw-semibold">#{{ $b->id }}</td>
                    <td>{{ $b->user?->name }}</td>
                    <td>
                        <div>{{ $b->vehicle_name_snapshot }}</div>
                        <span class="plate">{{ $b->plate_snapshot }}</span>
                    </td>
                    <td class="text-nowrap">{{ $b->pickup_date->translatedFormat('j M Y') }}</td>
                    <td class="text-nowrap">
                        @if($b->status->value === 'completed' && $b->checkin)
                            {{ fmt_dt($b->checkin->returned_at) }}
                            @if($b->checkin->qr_verified_at)
                                <div><span class="badge text-bg-success" title="Pengembalian terverifikasi lewat QR pos satpam"><i class="bi bi-qr-code-scan me-1"></i>QR kantor</span>@if($b->checkin->qr_location_ok === false) <span class="badge text-bg-warning" title="Ponsel di luar radius kantor saat memindai">Lokasi jauh</span>@endif</div>
                            @else
                                <div class="small text-muted">Tanpa QR (data lama)</div>
                            @endif
                        @elseif($b->status->value === 'in_use')
                            <span class="text-muted">Belum dikembalikan</span>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td>{{ \Illuminate\Support\Str::limit($b->destination, 28) }}</td>
                    <td><x-status-badge :status="$b->status" /></td>
                    <td class="text-end text-nowrap">
                        @if($b->status->value === 'pending')
                            <form method="POST" action="{{ route('admin.bookings.approve', $b) }}" class="d-inline" data-confirm="Setujui peminjaman #{{ $b->id }}?">@csrf
                                <button class="btn btn-sm btn-success"><i class="bi bi-check-lg"></i> Setujui</button>
                            </form>
                        @endif
                        <a href="{{ route('admin.bookings.show', $b) }}" class="btn btn-sm btn-outline-primary">Detail</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8"><x-empty-state icon="calendar2-x" text="Tidak ada peminjaman yang cocok dengan filter." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pager-wrap">
        <div>Menampilkan {{ $bookings->firstItem() ?? 0 }}–{{ $bookings->lastItem() ?? 0 }} dari {{ $bookings->total() }} peminjaman</div>
        {{ $bookings->links() }}
    </div>
</div>
@endsection
