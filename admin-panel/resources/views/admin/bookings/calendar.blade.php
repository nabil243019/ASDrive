@extends('layouts.admin')
@section('title', 'Kalender Jadwal')

@section('content')
<div class="page-head">
    <div>
        <h2>Kalender Jadwal Kendaraan</h2>
        <p>Angka di tanggal = jumlah agenda peminjaman yang masih aktif. Klik tanggal untuk melihat rinciannya.</p>
    </div>
    <div class="d-flex gap-2 align-items-end">
        <div>
            <label class="form-label mb-1" for="calendar-vehicle">Kendaraan</label>
            <select id="calendar-vehicle" class="form-select">
                <option value="">Semua kendaraan</option>
                @foreach($vehicles as $v)<option value="{{ $v->id }}">{{ $v->display_name }}</option>@endforeach
            </select>
        </div>
    </div>
</div>

<div class="ad-card" id="agenda-cal" data-url="{{ route('admin.bookings.calendar.data') }}" data-show-url="{{ url('admin/peminjaman') }}">
    <div class="body">
        <div class="cal-legend small mb-3" aria-label="Keterangan warna">
            <span><i class="cal-key cal-key-empty"></i> Tidak ada agenda</span>
            <span><i class="cal-key cal-key-has"></i> Ada agenda</span>
            <span><i class="cal-key cal-key-open"></i> Sedang dibuka</span>
            <span><i class="cal-key cal-key-pending"></i> Angka kuning: ada pengajuan menunggu persetujuan</span>
        </div>

        <div class="cal-toolbar">
            <div class="btn-group" role="group" aria-label="Pindah bulan">
                <button type="button" class="btn btn-primary" id="cal-prev" aria-label="Bulan sebelumnya"><i class="bi bi-chevron-left"></i></button>
                <button type="button" class="btn btn-primary" id="cal-next" aria-label="Bulan berikutnya"><i class="bi bi-chevron-right"></i></button>
            </div>
            <button type="button" class="btn btn-outline-primary" id="cal-today">Hari ini</button>
            <h3 class="cal-title" id="cal-title" aria-live="polite">&nbsp;</h3>
            <div class="cal-sync small text-muted" id="cal-sync" role="status">Memuat…</div>
        </div>

        <div id="cal-grid" class="cal-grid" role="group" aria-label="Kalender peminjaman"></div>
        <div id="cal-error" class="alert alert-warning small mt-3 d-none" role="alert"></div>
    </div>
</div>

<div class="ad-card mt-3 d-none" id="cal-detail" aria-live="polite">
    <div class="body">
        <div class="cal-detail-head">
            <div>
                <h3 class="cal-detail-title" id="cal-detail-title"></h3>
                <div class="small text-muted" id="cal-detail-sub"></div>
            </div>
            <button type="button" class="btn btn-outline-primary" id="cal-back"><i class="bi bi-arrow-left me-1"></i>Kembali ke kalender</button>
        </div>
        <div id="cal-detail-body"></div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/admin-calendar.js') }}?v={{ filemtime(public_path('js/admin-calendar.js')) }}"></script>
@endpush
