@extends('layouts.admin')
@section('title', 'Kendaraan')

@section('content')
<div class="page-head">
    <div>
        <h2>Data Kendaraan</h2>
        <p>Kendaraan terdaftar menjadi sumber pilihan pada formulir peminjaman. Teknisi tidak dapat mengetik nomor polisi sendiri.</p>
    </div>
    <a href="{{ route('admin.vehicles.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Tambah Kendaraan</a>
</div>

<div class="ad-card">
    <form method="GET" class="filter-bar">
        <div class="flex-grow-1">
            <label class="form-label">Cari</label>
            <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Merek, model, atau nomor polisi">
        </div>
        <div>
            <label class="form-label">Status Operasional</label>
            <select name="status" class="form-select">
                <option value="">Semua</option>
                @foreach($statuses as $value => $label)<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach
            </select>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-primary"><i class="bi bi-search me-1"></i>Terapkan</button>
            <a href="{{ route('admin.vehicles.index') }}" class="btn btn-outline-secondary">Atur Ulang</a>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-ad align-middle">
            <thead>
            <tr>
                <x-sort-th column="brand" label="Kendaraan" />
                <x-sort-th column="license_plate" label="Nomor Polisi" />
                <th>Ketersediaan Saat Ini</th>
                <x-sort-th column="status" label="Status Operasional" />
                <th class="text-end">Aksi</th>
            </tr>
            </thead>
            <tbody>
            @forelse($vehicles as $v)
                @php $live = $v->liveStatus(); @endphp
                <tr>
                    <td>
                        <div class="fw-semibold">{{ $v->brand }} {{ $v->model }}</div>
                        <div class="small text-muted">{{ collect([$v->year, $v->color, $v->seats ? $v->seats.' kursi' : null])->filter()->join(' · ') ?: '-' }}</div>
                    </td>
                    <td><span class="plate">{{ $v->license_plate }}</span></td>
                    <td><x-status-badge :label="$live['label']" :color="$live['color']" /></td>
                    <td>{{ $v->status->label() }}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('admin.vehicles.edit', $v) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil-square"></i> Ubah</a>
                        <form method="POST" action="{{ route('admin.vehicles.toggle', $v) }}" class="d-inline"
                              data-confirm="{{ $v->status->value === 'inactive' ? 'Aktifkan kembali kendaraan ini?' : 'Nonaktifkan kendaraan ini? Kendaraan tidak akan muncul pada pilihan peminjaman.' }}">
                            @csrf
                            @if($v->status->value === 'inactive')
                                <button class="btn btn-sm btn-outline-success"><i class="bi bi-toggle-on"></i> Aktifkan</button>
                            @else
                                <button class="btn btn-sm btn-outline-secondary"><i class="bi bi-toggle-off"></i> Nonaktifkan</button>
                            @endif
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5"><x-empty-state icon="car-front" text="Belum ada kendaraan terdaftar."><a href="{{ route('admin.vehicles.create') }}" class="btn btn-primary btn-sm mt-2">Tambah kendaraan pertama</a></x-empty-state></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="pager-wrap">
        <div>Menampilkan {{ $vehicles->firstItem() ?? 0 }}–{{ $vehicles->lastItem() ?? 0 }} dari {{ $vehicles->total() }} kendaraan</div>
        {{ $vehicles->links() }}
    </div>
</div>
@endsection
