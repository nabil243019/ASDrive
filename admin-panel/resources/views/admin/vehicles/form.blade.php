@extends('layouts.admin')
@php $editing = $vehicle->exists; @endphp
@section('title', $editing ? 'Ubah Kendaraan' : 'Tambah Kendaraan')

@section('content')
<div class="page-head">
    <div>
        <h2>{{ $editing ? 'Ubah Kendaraan' : 'Tambah Kendaraan' }}</h2>
        <p>Nomor polisi harus unik. Jika nomor polisi berganti, ubah pada data kendaraan ini (bukan membuat kendaraan baru).</p>
    </div>
</div>

<form method="POST" action="{{ $editing ? route('admin.vehicles.update', $vehicle) : route('admin.vehicles.store') }}" class="ad-card" novalidate>
    @csrf
    @if($editing) @method('PUT') @endif
    <div class="body">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label" for="brand">Merek <span class="text-danger">*</span></label>
                <input id="brand" name="brand" class="form-control @error('brand') is-invalid @enderror" value="{{ old('brand', $vehicle->brand) }}" placeholder="Contoh: Toyota" required>
                @error('brand')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label" for="model">Model / Tipe <span class="text-danger">*</span></label>
                <input id="model" name="model" class="form-control @error('model') is-invalid @enderror" value="{{ old('model', $vehicle->model) }}" placeholder="Contoh: Avanza" required>
                @error('model')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label" for="license_plate">Nomor Polisi <span class="text-danger">*</span></label>
                <input id="license_plate" name="license_plate" class="form-control text-uppercase @error('license_plate') is-invalid @enderror" value="{{ old('license_plate', $vehicle->license_plate) }}" placeholder="B 1234 XYZ" required>
                @error('license_plate')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-text">Format: B 1234 XYZ. Dirapikan otomatis menjadi huruf besar.</div>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="year">Tahun</label>
                <input id="year" type="number" name="year" class="form-control @error('year') is-invalid @enderror" value="{{ old('year', $vehicle->year) }}" min="1990" max="{{ date('Y') + 1 }}">
                @error('year')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-3">
                <label class="form-label" for="color">Warna</label>
                <input id="color" name="color" class="form-control" value="{{ old('color', $vehicle->color) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="seats">Jumlah Kursi</label>
                <input id="seats" type="number" name="seats" class="form-control" value="{{ old('seats', $vehicle->seats) }}" min="1" max="60">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="fuel_type">Jenis Bahan Bakar</label>
                <input id="fuel_type" name="fuel_type" class="form-control" value="{{ old('fuel_type', $vehicle->fuel_type) }}" placeholder="Bensin / Solar">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="status">Status Operasional <span class="text-danger">*</span></label>
                <select id="status" name="status" class="form-select @error('status') is-invalid @enderror">
                    @foreach($statuses as $value => $label)
                        <option value="{{ $value }}" @selected(old('status', $vehicle->status?->value ?? $vehicle->status) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <div class="form-text">Ketersediaan sebenarnya (Dipesan / Sedang Digunakan) dihitung otomatis dari jadwal peminjaman.</div>
            </div>
            <div class="col-12">
                <label class="form-label" for="description">Deskripsi</label>
                <textarea id="description" name="description" rows="3" class="form-control">{{ old('description', $vehicle->description) }}</textarea>
            </div>
        </div>
    </div>
    <div class="px-4 py-3 border-top d-flex justify-content-end gap-2 bg-light rounded-bottom">
        <a href="{{ route('admin.vehicles.index') }}" class="btn btn-outline-secondary">Batal</a>
        <button class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Simpan</button>
    </div>
</form>
@endsection
