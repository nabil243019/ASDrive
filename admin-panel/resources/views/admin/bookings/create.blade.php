@extends('layouts.admin')
@section('title', 'Buat Peminjaman')

@section('content')
<div class="page-head">
    <div>
        <h2>Buat Peminjaman Kendaraan</h2>
        <p>Membuat pesanan atas nama teknisi. Karyawan biasanya mengajukan sendiri lewat aplikasi Android ASDrive. Cukup pilih tanggal ambil; kendaraan dianggap terpakai sampai dikembalikan.</p>
    </div>
</div>

<form id="booking-form" method="POST" action="{{ route('admin.bookings.store') }}" novalidate>
    @csrf
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="ad-card mb-3">
                <div class="head"><h3><i class="bi bi-person me-2"></i>Peminjam &amp; Kendaraan</h3></div>
                <div class="body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="user_id">Peminjam (Teknisi) <span class="text-danger">*</span></label>
                            <select id="user_id" name="user_id" class="form-select @error('user_id') is-invalid @enderror" required>
                                <option value="">— Pilih teknisi —</option>
                                @foreach($technicians as $t)<option value="{{ $t->id }}" @selected((string) old('user_id') === (string) $t->id)>{{ $t->name }}{{ $t->employee_id ? ' ('.$t->employee_id.')' : '' }}</option>@endforeach
                            </select>
                            @error('user_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="contact_phone">Nomor Kontak</label>
                            <input id="contact_phone" name="contact_phone" class="form-control" value="{{ old('contact_phone') }}" placeholder="08xxxxxxxxxx">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="vehicle_id">Pilih Kendaraan <span class="text-danger">*</span></label>
                            <select id="vehicle_id" name="vehicle_id" class="form-select @error('vehicle_id') is-invalid @enderror" required>
                                <option value="">— Pilih kendaraan terdaftar —</option>
                                @foreach($overview as $v)
                                    <option value="{{ $v['id'] }}" @selected((string) old('vehicle_id') === (string) $v['id']) @disabled(! $v['is_available'])
                                            data-name="{{ $v['name'] ?? '' }}" data-plate="{{ $v['license_plate'] ?? '' }}"
                                            data-available="{{ $v['is_available'] ? '1' : '0' }}" data-note="{{ $v['unavailable_note'] ?? '' }}">
                                        {{ $v['is_available'] ? '🟢' : '🔴' }} {{ $v['brand'] ?? '' }} {{ $v['model'] ?? '' }} — {{ $v['license_plate'] ?? '' }}{{ $v['is_available'] ? '' : ' (tidak tersedia)' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('vehicle_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">Hijau = tersedia, merah = tidak tersedia (sedang dipakai/dipesan; keterangannya tampil di bawah setelah dipilih). Kendaraan yang belum ada harus didaftarkan lebih dulu di menu <a href="{{ route('admin.vehicles.create') }}">Kendaraan</a>.</div>
                        </div>
                        <div class="col-12"><div id="vehicle-detail" class="border rounded-3 p-3 bg-light d-none"></div></div>
                    </div>
                </div>
            </div>

            <div class="ad-card mb-3">
                <div class="head"><h3><i class="bi bi-calendar-event me-2"></i>Tanggal Ambil</h3></div>
                <div class="body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="pickup_date">Pilih Tanggal Pengambilan <span class="text-danger">*</span></label>
                            <input type="text" id="pickup_date" name="pickup_date" value="{{ old('pickup_date', now()->toDateString()) }}" class="form-control js-date @error('pickup_date') is-invalid @enderror" data-min="today" @if($maxAdvanceDays > 0) data-max-days="{{ $maxAdvanceDays }}" @endif placeholder="Pilih tanggal pengambilan" required>
                            @error('pickup_date')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            <div class="form-text">Tanpa jam dan tanpa tanggal pengembalian. Kendaraan dianggap terpakai sampai peminjam mengembalikannya dan memindai QR di pos satpam.</div>
                        </div>
                        <div class="col-12">
                            <div id="availability-box" class="avail-box info"><i class="bi bi-info-circle"></i><span>Pilih kendaraan dan tanggal ambil.</span></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="ad-card">
                <div class="head"><h3><i class="bi bi-signpost-2 me-2"></i>Informasi Perjalanan</h3></div>
                <div class="body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Lokasi Awal</label>
                            <div class="form-control bg-body-secondary" style="height:auto" aria-readonly="true"><i class="bi bi-building me-1"></i><b id="office-name">{{ $office['name'] }}</b><div class="small text-muted">{{ $office['address'] }}</div></div>
                            <div class="form-text">Titik awal tetap di kantor. Dapat diubah di Pengaturan Aplikasi → Lokasi Kantor.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="destination">Tujuan <span class="text-danger">*</span></label>
                            <input id="destination" name="destination" class="form-control @error('destination') is-invalid @enderror" value="{{ old('destination') }}" required>
                            @error('destination')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="purpose">Keperluan <span class="text-danger">*</span></label>
                            <input id="purpose" name="purpose" class="form-control @error('purpose') is-invalid @enderror" value="{{ old('purpose') }}" required>
                            @error('purpose')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="notes">Catatan Tambahan</label>
                            <textarea id="notes" name="notes" rows="2" class="form-control" placeholder="Nama peminjam, Contoh: Rendi">{{ old('notes') }}</textarea>
                        </div>
                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="auto_approve" id="auto_approve" value="1" @checked(old('auto_approve'))>
                                <label class="form-check-label" for="auto_approve">Langsung setujui pesanan ini</label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="ad-card mb-3" style="position:sticky;top:84px">
                <div class="head"><h3><i class="bi bi-card-checklist me-2"></i>Ringkasan Peminjaman</h3></div>
                <div class="body">
                    <div id="booking-summary"></div>
                    <button id="submit-btn" type="submit" class="btn btn-primary w-100 mt-3" disabled><i class="bi bi-send me-1"></i>Ajukan Peminjaman</button>
                    <div class="form-text mt-2">Server tetap memeriksa ketersediaan kendaraan saat menyimpan.</div>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script src="{{ asset('js/booking-form.js') }}"></script>
@endpush
