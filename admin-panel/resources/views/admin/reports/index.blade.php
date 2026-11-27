@extends('layouts.admin')
@section('title', 'Laporan')

@section('content')
<div class="page-head">
    <div>
        <h2>Laporan</h2>
        <p>Pilih jenis laporan dan filter, lalu ekspor ke file yang dapat dibuka di Microsoft Excel.</p>
    </div>
    <a href="{{ route('admin.reports.export', request()->query()) }}" class="btn btn-success" data-download id="btn-export"><i class="bi bi-file-earmark-excel me-1"></i>Ekspor ke Excel (.xlsx)</a>
</div>

<div class="ad-card">
    <form method="GET" class="filter-bar">
        <div style="min-width:240px">
            <label class="form-label">Jenis Laporan</label>
            <select name="type" class="form-select">
                @foreach($types as $k => $label)<option value="{{ $k }}" @selected($filters['type'] === $k)>{{ $label }}</option>@endforeach
            </select>
        </div>
        <div>
            <label class="form-label">Dari Tanggal</label>
            <input type="text" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="form-control js-date" placeholder="Pilih tanggal">
        </div>
        <div>
            <label class="form-label">Sampai Tanggal</label>
            <input type="text" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="form-control js-date" placeholder="Pilih tanggal">
        </div>
        <div>
            <label class="form-label">Kendaraan</label>
            <select name="vehicle_id" class="form-select">
                <option value="">Semua</option>
                @foreach($vehicles as $v)<option value="{{ $v->id }}" @selected((string) ($filters['vehicle_id'] ?? '') === (string) $v->id)>{{ $v->display_name }}</option>@endforeach
            </select>
        </div>
        <div>
            <label class="form-label">Karyawan</label>
            <select name="user_id" class="form-select">
                <option value="">Semua</option>
                @foreach($users as $u)<option value="{{ $u->id }}" @selected((string) ($filters['user_id'] ?? '') === (string) $u->id)>{{ $u->name }}</option>@endforeach
            </select>
        </div>
        <div>
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
                <option value="">Semua</option>
                @foreach($statuses as $k => $label)<option value="{{ $k }}" @selected(($filters['status'] ?? '') === $k)>{{ $label }}</option>@endforeach
            </select>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-primary"><i class="bi bi-funnel me-1"></i>Terapkan</button>
            <a href="{{ route('admin.reports.index') }}" class="btn btn-outline-secondary">Atur Ulang</a>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-ad">
            <thead><tr>@foreach($headings as $h)<th class="text-nowrap">{{ $h }}</th>@endforeach</tr></thead>
            <tbody>
            @forelse($rows as $row)
                <tr>@foreach(array_values((array) $row) as $cell)<td>{{ $cell === null || $cell === '' ? '-' : $cell }}</td>@endforeach</tr>
            @empty
                <tr><td colspan="{{ count($headings) }}"><x-empty-state icon="file-earmark-x" text="Tidak ada data untuk filter ini." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pager-wrap">
        <div>Menampilkan {{ $rows->firstItem() ?? 0 }}–{{ $rows->lastItem() ?? 0 }} dari {{ $rows->total() }} baris</div>
        {{ $rows->links() }}
    </div>
</div>
@endsection
