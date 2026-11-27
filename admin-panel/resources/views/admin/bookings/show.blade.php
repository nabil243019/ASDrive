@extends('layouts.admin')
@section('title', 'Detail Peminjaman #'.$booking->id)
@push('styles')<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css">@endpush

@php
    $st = $booking->status->value;
    $canDecide = $st === 'pending';
    $canCancel = in_array($st, ['pending', 'approved'], true);
    $canReschedule = in_array($st, ['pending', 'approved'], true);
    $co = $booking->checkout;
    $ci = $booking->checkin;
    $photosOf = fn ($types) => $booking->photos->filter(fn ($p) => in_array($p->type->value, $types, true));
@endphp

@section('content')
<div class="page-head">
    <div>
        <h2>Peminjaman #{{ $booking->id }} <x-status-badge :status="$booking->status" class="ms-2 fs-6 align-middle" /></h2>
        <p>Diajukan {{ fmt_dt($booking->created_at) }} oleh {{ $booking->user?->name }}</p>
    </div>
    <a href="{{ route('admin.bookings.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="ad-card mb-3">
            <div class="head"><h3><i class="bi bi-info-circle me-2"></i>Informasi Peminjaman</h3></div>
            <div class="body">
                <dl class="row mb-0 detail-list">
                    <dt class="col-sm-4">Peminjam</dt><dd class="col-sm-8">{{ $booking->user?->name }} @if($booking->user?->employee_id)<span class="text-muted">({{ $booking->user->employee_id }})</span>@endif</dd>
                    <dt class="col-sm-4">Kontak</dt><dd class="col-sm-8">{{ $booking->contact_phone ?: ($booking->user?->phone ?: '-') }}</dd>
                    <dt class="col-sm-4">Kendaraan</dt><dd class="col-sm-8">{{ $booking->vehicle_name_snapshot }} <span class="plate ms-1">{{ $booking->plate_snapshot }}</span></dd>
                    <dt class="col-sm-4">Tanggal Ambil</dt><dd class="col-sm-8">{{ $booking->pickup_date->translatedFormat('l, j F Y') }}</dd>
                    <dt class="col-sm-4">Pengembalian</dt><dd class="col-sm-8">
                        @if($ci)Dikembalikan {{ fmt_dt($ci->returned_at) }}
                        @elseif($st === 'in_use')<span class="badge text-bg-warning">Belum dikembalikan</span> <span class="text-muted small">sejak {{ fmt_dt($co?->picked_up_at) }}</span>
                        @else<span class="text-muted">Tidak ada tanggal kembali; peminjaman berakhir saat kendaraan dikembalikan (scan QR).</span>@endif
                    </dd>
                    <dt class="col-sm-4">Lokasi Awal</dt><dd class="col-sm-8">{{ $booking->start_location }}@if($booking->start_lat !== null)<div class="small text-muted font-monospace">{{ $booking->start_lat }}, {{ $booking->start_lng }}</div>@endif</dd>
                    <dt class="col-sm-4">Tujuan{{ $booking->destinationChanges->isNotEmpty() ? ' Saat Ini' : '' }}</dt><dd class="col-sm-8">{{ $booking->destination }}@if($booking->dest_lat !== null)<div class="small text-muted font-monospace">{{ $booking->dest_lat }}, {{ $booking->dest_lng }}</div>@endif</dd>
                    @if($booking->route_distance_km !== null)
                        <dt class="col-sm-4">Jarak Rute</dt><dd class="col-sm-8"><span class="fw-semibold">{{ number_format($booking->route_distance_km, 1, ',', '.') }} km</span> sekali jalan
                            @if($booking->round_trip) · <span class="fw-semibold">{{ number_format($booking->total_distance_km, 1, ',', '.') }} km</span> pulang-pergi @endif
                            <span class="text-muted small">(± {{ fmt_duration((int) $booking->route_duration_min) }} berkendara, perkiraan dari penyedia peta)</span></dd>
                    @endif
                    <dt class="col-sm-4">Keperluan</dt><dd class="col-sm-8">{{ $booking->purpose }}</dd>
                    <dt class="col-sm-4">Rute Rencana</dt><dd class="col-sm-8">
                        @if($booking->plannedRoute)<span class="text-success">Ada ({{ $booking->plannedRoute->points()->count() }} titik)</span>@else<span class="text-muted">Belum ada (penyimpangan rute tidak dipantau)</span>@endif
                        @unless(in_array($st, ['completed', 'cancelled', 'rejected'], true))<a href="{{ route('admin.routes.edit', $booking) }}" class="ms-2 small">Atur rute</a>@endunless
                    </dd>
                    <dt class="col-sm-4">Catatan</dt><dd class="col-sm-8">{{ $booking->notes ?: '-' }}</dd>
                    @if($booking->approver)
                        <dt class="col-sm-4">Keputusan Oleh</dt><dd class="col-sm-8">{{ $booking->approver->name }} · {{ fmt_dt($booking->decided_at) }}</dd>
                    @endif
                    @if($booking->rejection_reason)
                        <dt class="col-sm-4">Alasan Penolakan</dt><dd class="col-sm-8 text-danger">{{ $booking->rejection_reason }}</dd>
                    @endif
                    @if($booking->cancel_reason || $booking->cancelled_at)
                        <dt class="col-sm-4">Pembatalan</dt><dd class="col-sm-8">{{ fmt_dt($booking->cancelled_at) }} — {{ $booking->cancel_reason ?: 'Tanpa alasan' }}</dd>
                    @endif
                </dl>
            </div>
        </div>

        @if($booking->destinationChanges->isNotEmpty())
        <div class="ad-card mb-3">
            <div class="head"><h3><i class="bi bi-signpost-2 me-2"></i>Riwayat Ganti Tujuan</h3><span class="badge text-bg-info">{{ $booking->destinationChanges->count() }}x diganti</span></div>
            <div class="body">
                @foreach($booking->destinationChanges as $c)
                    <div class="border rounded p-2 mb-2">
                        <div class="small text-muted">{{ fmt_dt($c->created_at) }}</div>
                        <div><b>{{ $c->previous_destination }}</b> <i class="bi bi-arrow-right mx-1"></i> <b>{{ $c->new_destination }}</b></div>
                        <div class="small text-muted">Titik awal (GPS peminjam): {{ $c->from_place ?: 'Posisi GPS' }}@if($c->from_lat !== null) <span class="font-monospace">({{ $c->from_lat }}, {{ $c->from_lng }})</span>@endif
                            @if($c->route_distance_km !== null) · ± {{ number_format($c->route_distance_km, 1, ',', '.') }} km ke tujuan baru @endif</div>
                        <div class="small">Alasan: {{ $c->reason ?: '—' }}</div>
                    </div>
                @endforeach
            </div>
        </div>
        @endif

        @if($booking->start_lat !== null && $booking->dest_lat !== null)
        <div class="ad-card mb-3">
            <div class="head"><h3><i class="bi bi-signpost-split me-2"></i>Peta Rute Rencana</h3></div>
            <div class="body">
                <div id="routeMap" style="height: 320px; border-radius: 12px;"></div>
                @if($booking->route_polyline === null)<div class="small text-muted mt-2">Garis rute tidak tersedia (layanan rute tidak terjangkau saat pesanan dibuat); hanya titik awal dan tujuan yang ditampilkan.</div>@endif
            </div>
        </div>
        @endif

        @if($booking->is_detail_purged)
            <div class="alert alert-secondary d-flex align-items-start gap-2">
                <i class="bi bi-archive fs-5"></i>
                <div><b>Detail lama sudah dihapus.</b> Sesuai aturan retensi ({{ \App\Support\Settings::int('retention.detail_days') }} hari), foto odometer dan jejak lokasi peminjaman ini dihapus pada {{ fmt_dt($booking->detail_purged_at) }}. Ringkasan (peminjam, kendaraan, tanggal, tujuan, odometer, verifikasi QR) tetap tersimpan.</div>
            </div>
        @endif

        {{-- Bukti pengambilan --}}
        <div class="ad-card mb-3">
            <div class="head">
                <h3><i class="bi bi-box-arrow-up-right me-2"></i>Bukti Pengambilan Kendaraan</h3>
                @if($co)
                    @if($co->verified_at)<span class="badge text-bg-success"><i class="bi bi-patch-check me-1"></i>Terverifikasi</span>
                    @else<span class="badge text-bg-warning">Belum diverifikasi</span>@endif
                @endif
            </div>
            <div class="body">
                @if(! $co)
                    <x-empty-state icon="clipboard-x" text="Kendaraan belum diambil. Peminjam mengambil kendaraan di aplikasi pada atau sesudah tanggal ambil, dengan foto odometer." />
                @else
                    <dl class="row detail-list">
                        <dt class="col-sm-4">Waktu Pengambilan</dt><dd class="col-sm-8">{{ fmt_dt($co->picked_up_at) }} oleh {{ $co->performer?->name }}</dd>
                        <dt class="col-sm-4">Odometer Awal</dt><dd class="col-sm-8 fw-semibold">{{ $co->odometer_start !== null ? fmt_km($co->odometer_start) : 'Belum diisi — baca dari foto, lalu isi lewat Koreksi Odometer' }}</dd>
                        @if($co->correction_note)<dt class="col-sm-4">Koreksi Odometer</dt><dd class="col-sm-8 text-warning-emphasis">{{ $co->correction_note }}</dd>@endif
                        @if($co->verified_at)<dt class="col-sm-4">Diverifikasi</dt><dd class="col-sm-8">{{ $co->verifier?->name }} · {{ fmt_dt($co->verified_at) }}</dd>@endif
                    </dl>
                    <div class="photo-grid">
                        @foreach($photosOf(['odometer_start', 'condition_start']) as $p)
                            <a href="{{ route('admin.photos.show', $p) }}" target="_blank" rel="noopener">
                                <img src="{{ route('admin.photos.show', $p) }}" alt="{{ $p->type->label() }}" loading="lazy"><span>{{ $p->type->label() }}</span>
                            </a>
                        @endforeach
                    </div>
                    @if(! $co->verified_at)
                        <form method="POST" action="{{ route('admin.bookings.verify-checkout', $booking) }}" class="mt-3" data-confirm="Verifikasi bukti pengambilan ini?">@csrf
                            <button class="btn btn-success btn-sm"><i class="bi bi-patch-check me-1"></i>Verifikasi Pengambilan</button>
                        </form>
                    @endif
                    @if($booking->is_detail_purged && $photosOf(['odometer_start', 'condition_start'])->isEmpty())<div class="small text-muted mt-2">Foto sudah dihapus oleh retensi.</div>@endif
                @endif
            </div>
        </div>

        {{-- Bukti pengembalian --}}
        <div class="ad-card mb-3">
            <div class="head">
                <h3><i class="bi bi-box-arrow-in-down-left me-2"></i>Bukti Pengembalian Kendaraan</h3>
                @if($ci)
                    @if($ci->verified_at)<span class="badge text-bg-success"><i class="bi bi-patch-check me-1"></i>Terverifikasi</span>
                    @else<span class="badge text-bg-warning">Belum diverifikasi</span>@endif
                @endif
            </div>
            <div class="body">
                @if(! $ci)
                    <x-empty-state icon="clipboard-x" text="Kendaraan belum dikembalikan. Pengembalian wajib foto odometer dan scan QR di pos satpam." />
                @else
                    <dl class="row detail-list">
                        <dt class="col-sm-4">Waktu Pengembalian</dt><dd class="col-sm-8">{{ fmt_dt($ci->returned_at) }} oleh {{ $ci->performer?->name }}</dd>
                        <dt class="col-sm-4">Odometer Akhir</dt><dd class="col-sm-8 fw-semibold">{{ $ci->odometer_end !== null ? fmt_km($ci->odometer_end) : 'Belum diisi — baca dari foto' }}</dd>
                        <dt class="col-sm-4">Jarak Tempuh</dt><dd class="col-sm-8 fw-semibold">{{ $ci->distance_km !== null ? fmt_km($ci->distance_km) : '-' }}</dd>
                        <dt class="col-sm-4">Verifikasi QR Kantor</dt>
                        <dd class="col-sm-8">
                            @if($ci->qr_verified_at)
                                <span class="badge text-bg-success"><i class="bi bi-qr-code-scan me-1"></i>QR pos satpam terpindai</span>
                                <span class="small text-muted">{{ fmt_dt($ci->qr_verified_at) }}</span>
                            @else
                                <span class="badge text-bg-secondary">Tidak ada (data sebelum fitur QR)</span>
                            @endif
                        </dd>
                        @if($ci->qr_verified_at)
                            <dt class="col-sm-4">Posisi Saat Scan</dt>
                            <dd class="col-sm-8">
                                @if($ci->qr_location_ok === true)<span class="text-success"><i class="bi bi-geo-alt-fill me-1"></i>Di kantor</span> <span class="small text-muted">(± {{ $ci->qr_distance_m }} m dari titik kantor)</span>
                                @elseif($ci->qr_location_ok === false)<span class="text-danger"><i class="bi bi-exclamation-triangle-fill me-1"></i>Di luar radius kantor</span> <span class="small text-muted">(± {{ $ci->qr_distance_m }} m dari titik kantor) — periksa bersama peminjam</span>
                                @else<span class="text-muted">Lokasi ponsel tidak terkirim / titik kantor belum diatur</span>@endif
                            </dd>
                        @endif
                        @if($ci->correction_note)<dt class="col-sm-4">Koreksi Odometer</dt><dd class="col-sm-8 text-warning-emphasis">{{ $ci->correction_note }}</dd>@endif
                        @if($ci->verified_at)<dt class="col-sm-4">Diverifikasi</dt><dd class="col-sm-8">{{ $ci->verifier?->name }} · {{ fmt_dt($ci->verified_at) }}</dd>@endif
                    </dl>
                    <div class="photo-grid">
                        @foreach($photosOf(['odometer_end', 'condition_end', 'damage']) as $p)
                            <a href="{{ route('admin.photos.show', $p) }}" target="_blank" rel="noopener">
                                <img src="{{ route('admin.photos.show', $p) }}" alt="{{ $p->type->label() }}" loading="lazy"><span>{{ $p->type->label() }}</span>
                            </a>
                        @endforeach
                    </div>
                    @if($booking->is_detail_purged && $photosOf(['odometer_end', 'condition_end', 'damage'])->isEmpty())<div class="small text-muted mt-2">Foto sudah dihapus oleh retensi.</div>@endif
                    @if(! $ci->verified_at)
                        <form method="POST" action="{{ route('admin.bookings.verify-checkin', $booking) }}" class="mt-3" data-confirm="Verifikasi bukti pengembalian ini?">@csrf
                            <button class="btn btn-success btn-sm"><i class="bi bi-patch-check me-1"></i>Verifikasi Pengembalian</button>
                        </form>
                    @endif
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        @php($trk = $booking->track)
        @if($trk)
        <div class="ad-card mb-3">
            <div class="head"><h3><i class="bi bi-geo-alt me-2"></i>Pelacakan Perjalanan</h3></div>
            <div class="body">
                @php($d = $trk->display())
                <div class="d-flex align-items-center gap-2 mb-2"><span class="trk-pill c-{{ $d['color'] }}">{{ $d['label'] }}</span>@if($trk->isLive() && $trk->last_speed_kph !== null)<span class="small text-muted">{{ (int) round($trk->last_speed_kph) }} km/jam</span>@endif</div>
                <div class="small text-muted mb-3">
                    @if($trk->last_seen_at)Lokasi terakhir dari ponsel peminjam: {{ fmt_dt($trk->last_seen_at) }}.@else Belum ada lokasi dari ponsel peminjam.@endif
                    @if($trk->ended_at) Pelacakan selesai {{ fmt_dt($trk->ended_at) }}.@endif
                </div>
                <a href="{{ route('admin.track.index', ['booking' => $booking->id]) }}" class="btn btn-outline-primary w-100"><i class="bi bi-signpost-split me-1"></i>Lihat di Lacak Kendaraan</a>
            </div>
        </div>
        @endif
        @if($canDecide || $canCancel)
        <div class="ad-card mb-3">
            <div class="head"><h3><i class="bi bi-lightning-charge me-2"></i>Tindakan</h3></div>
            <div class="body d-grid gap-2">
                @if($canDecide)
                    <form method="POST" action="{{ route('admin.bookings.approve', $booking) }}" data-confirm="Setujui peminjaman ini?">@csrf
                        <button class="btn btn-success w-100"><i class="bi bi-check-lg me-1"></i>Setujui</button>
                    </form>
                    <button class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#rejectModal"><i class="bi bi-x-lg me-1"></i>Tolak</button>
                @endif
                @if($canReschedule)
                    <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#rescheduleModal"><i class="bi bi-calendar2-week me-1"></i>Ubah Tanggal Ambil</button>
                @endif
                @if($canReschedule)
                    <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#changeVehicleModal"><i class="bi bi-arrow-left-right me-1"></i>Ganti Kendaraan</button>
                @endif
                @if($canCancel)
                    <button class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#cancelModal"><i class="bi bi-slash-circle me-1"></i>Batalkan</button>
                @endif
            </div>
        </div>
        @endif

        @if($co || $ci)
        <div class="ad-card mb-3">
            <div class="head"><h3><i class="bi bi-speedometer2 me-2"></i>Isi / Koreksi Odometer</h3></div>
            <div class="body">
                <p class="small text-muted">Baca angka odometer dari foto bukti, lalu isi di sini. Setiap pengisian/koreksi wajib diberi alasan dan tercatat permanen di catatan log.</p>
                <form method="POST" action="{{ route('admin.bookings.correct-odometer', $booking) }}" data-confirm="Koreksi odometer? Perubahan dicatat di catatan log.">@csrf
                    <div class="mb-2">
                        <label class="form-label">Bagian</label>
                        <select name="field" class="form-select">
                            @if($co)<option value="start">Odometer awal ({{ $co->odometer_start !== null ? fmt_km($co->odometer_start) : 'belum diisi' }})</option>@endif
                            @if($ci)<option value="end">Odometer akhir ({{ $ci->odometer_end !== null ? fmt_km($ci->odometer_end) : 'belum diisi' }})</option>@endif
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Nilai Baru (km)</label>
                        <input type="number" step="0.1" min="0" name="value" class="form-control @error('value') is-invalid @enderror" required>
                        @error('value')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Alasan Koreksi</label>
                        <textarea name="note" rows="2" class="form-control @error('note') is-invalid @enderror" required minlength="5"></textarea>
                        @error('note')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <button class="btn btn-warning w-100">Simpan Koreksi</button>
                </form>
            </div>
        </div>
        @endif

        <div class="ad-card">
            <div class="head"><h3><i class="bi bi-clock-history me-2"></i>Riwayat Status</h3></div>
            <div class="body">
                <ul class="timeline mb-0">
                    @forelse($booking->histories as $h)
                        <li>
                            <div class="fw-semibold">{{ $h->to_status->label() }}</div>
                            <div class="when">{{ fmt_dt($h->created_at) }} · {{ $h->changer?->name ?? 'Sistem' }}</div>
                            @if($h->note)<div class="small">{{ $h->note }}</div>@endif
                        </li>
                    @empty
                        <li class="text-muted">Belum ada riwayat.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>

{{-- Modal tolak --}}
<div class="modal fade" id="rejectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><form method="POST" action="{{ route('admin.bookings.reject', $booking) }}" class="modal-content">@csrf
        <div class="modal-header"><h5 class="modal-title">Tolak Peminjaman</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body">
            <label class="form-label">Alasan Penolakan <span class="text-danger">*</span></label>
            <textarea name="reason" rows="3" class="form-control" maxlength="500" required></textarea>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button class="btn btn-danger">Tolak Peminjaman</button></div>
    </form></div>
</div>

{{-- Modal batalkan --}}
<div class="modal fade" id="cancelModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><form method="POST" action="{{ route('admin.bookings.cancel', $booking) }}" class="modal-content">@csrf
        <div class="modal-header"><h5 class="modal-title">Batalkan Peminjaman</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body">
            <label class="form-label">Alasan (opsional)</label>
            <textarea name="reason" rows="3" class="form-control" maxlength="500"></textarea>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Kembali</button><button class="btn btn-secondary">Batalkan Peminjaman</button></div>
    </form></div>
</div>

{{-- Modal ganti kendaraan --}}
<div class="modal fade" id="changeVehicleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><form method="POST" action="{{ route('admin.bookings.change-vehicle', $booking) }}" class="modal-content">@csrf
        <div class="modal-header"><h5 class="modal-title">Ganti Kendaraan</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body">
            <label class="form-label">Kendaraan pengganti (yang sedang tersedia)</label>
            <select name="vehicle_id" class="form-select" required>
                <option value="">Pilih kendaraan</option>
                @foreach($replacements as $r)<option value="{{ $r->id }}">{{ $r->display_name }}</option>@endforeach
            </select>
            @if($replacements->isEmpty())<div class="form-text text-danger">Tidak ada kendaraan lain yang tersedia saat ini.</div>@endif
            <div class="form-text mt-2">Peminjam akan diberi tahu. Sistem memeriksa ulang ketersediaan saat menyimpan.</div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Ganti Kendaraan</button></div>
    </form></div>
</div>

{{-- Modal ubah tanggal ambil --}}
<div class="modal fade" id="rescheduleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><form method="POST" action="{{ route('admin.bookings.reschedule', $booking) }}" class="modal-content">@csrf
        <div class="modal-header"><h5 class="modal-title">Ubah Tanggal Ambil</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body">
            <div><label class="form-label">Tanggal Pengambilan</label>
                <input type="text" name="pickup_date" class="form-control js-date" data-min="today" value="{{ $booking->pickup_date->format('Y-m-d') }}" required></div>
            <div class="form-text mt-2">Hanya tanggal. Tidak ada tanggal pengembalian: kendaraan dianggap terpakai sampai dikembalikan.</div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan Tanggal</button></div>
    </form></div>
</div>
@if($booking->start_lat !== null && $booking->dest_lat !== null)
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function () {
  var start = [{{ $booking->start_lat }}, {{ $booking->start_lng }}], dest = [{{ $booking->dest_lat }}, {{ $booking->dest_lng }}];
  var encoded = @json($booking->route_polyline);
  function decode(str) { // polyline presisi 5 (OSRM/Google)
    var i = 0, lat = 0, lng = 0, out = [];
    while (i < str.length) {
      var b, shift = 0, res = 0;
      do { b = str.charCodeAt(i++) - 63; res |= (b & 31) << shift; shift += 5; } while (b >= 32);
      lat += (res & 1) ? ~(res >> 1) : (res >> 1);
      shift = 0; res = 0;
      do { b = str.charCodeAt(i++) - 63; res |= (b & 31) << shift; shift += 5; } while (b >= 32);
      lng += (res & 1) ? ~(res >> 1) : (res >> 1);
      out.push([lat / 1e5, lng / 1e5]);
    }
    return out;
  }
  var map = L.map('routeMap').setView(start, 12);
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(map);
  L.marker(start).addTo(map).bindPopup('Titik awal');
  L.marker(dest).addTo(map).bindPopup('Tujuan');
  var pts = [start, dest];
  if (encoded) { pts = decode(encoded); L.polyline(pts, { color: '#2563eb', weight: 5, opacity: .85 }).addTo(map); }
  map.fitBounds(L.latLngBounds(pts.concat([start, dest])), { padding: [24, 24] });
})();
</script>
@endpush
@endif

@endsection
