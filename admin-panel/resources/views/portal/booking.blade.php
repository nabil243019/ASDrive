@extends('layouts.portal')
@section('title', 'Rincian Peminjaman')
@section('content')
@php
    $can = $b['can']; $status = $b['status']['value'];
    $photos = collect($b['photos'] ?? []);
@endphp

<a href="{{ route('app.bookings.index') }}" class="small d-inline-block mb-2">
    <i class="bi bi-arrow-left"></i> Semua peminjaman
</a>

@if(request('baru'))
    <div class="alert alert-success alert-auto">
        <i class="bi bi-check-circle-fill me-1"></i>
        Pengajuan terkirim. Menunggu persetujuan administrator; Anda akan mendapat notifikasi.
    </div>
@endif

<div id="bkError" class="alert alert-danger" hidden role="alert"></div>

<div class="row g-3">
    <div class="col-12 col-lg-7">
        <div class="ad-card">
            <div class="body">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                    <div style="min-width:0">
                        <div class="fs-5 fw-bold">{{ $b['vehicle_name'] }}</div>
                        <span class="text-muted">{{ $b['license_plate'] }}</span>
                    </div>

                    <span class="badge text-bg-{{ $b['status']['color'] }} fs-6">
                        {{ $b['status']['label'] }}
                    </span>
                </div>

                @if($b['rejection_reason'])
                    <div class="alert alert-danger py-2 mb-2">
                        <b>Ditolak:</b> {{ $b['rejection_reason'] }}
                    </div>
                @endif

                @if($b['cancel_reason'])
                    <div class="alert alert-secondary py-2 mb-2">
                        <b>Alasan pembatalan:</b> {{ $b['cancel_reason'] }}
                    </div>
                @endif

                <dl class="mb-0">
                    <div class="pt-kv">
                        <dt>Tanggal ambil</dt>
                        <dd>{{ fmt_date($booking->pickup_date) }}</dd>
                    </div>

                    @if($b['picked_up_at'])
                        <div class="pt-kv">
                            <dt>Diambil pada</dt>
                            <dd>{{ \Carbon\Carbon::parse($b['picked_up_at'])->translatedFormat('j M Y, H:i') }}</dd>
                        </div>
                    @endif

                    <div class="pt-kv">
                        <dt>Berangkat dari</dt>
                        <dd>{{ $b['start_location'] }}</dd>
                    </div>

                    <div class="pt-kv">
                        <dt>Tujuan</dt>
                        <dd>{{ $b['destination'] }}</dd>
                    </div>

                    @if($b['route_distance_km'])
                        <div class="pt-kv">
                            <dt>Jarak rute</dt>
                            <dd>
                                {{ number_format($b['route_distance_km'], 1, ',', '.') }} km sekali jalan
                                @if($b['total_distance_km'])
                                    · {{ number_format($b['total_distance_km'], 1, ',', '.') }} km pulang-pergi
                                @endif
                                @if($b['route_duration_min'])
                                    · ± {{ $b['route_duration_min'] }} menit
                                @endif
                            </dd>
                        </div>
                    @endif

                    <div class="pt-kv">
                        <dt>Keperluan</dt>
                        <dd>{{ $b['purpose'] }}</dd>
                    </div>

                    @if($b['contact_phone'])
                        <div class="pt-kv">
                            <dt>Kontak</dt>
                            <dd>{{ $b['contact_phone'] }}</dd>
                        </div>
                    @endif

                    @if($b['notes'])
                        <div class="pt-kv">
                            <dt>Catatan</dt>
                            <dd>{{ $b['notes'] }}</dd>
                        </div>
                    @endif
                </dl>
            </div>
        </div>

        @if(($b['destination_changes'] ?? []) !== [])
            <div class="ad-card mt-3">
                <div class="head">
                    <h3>
                        <i class="bi bi-signpost-split me-2"></i>
                        Riwayat Ganti Tujuan
                    </h3>
                </div>

                <div class="body">
                    <ul class="timeline list-unstyled mb-0">
                        @foreach($b['destination_changes'] as $c)
                            <li>
                                <div class="fw-semibold">
                                    {{ $c['previous_destination'] }} · {{ $c['new_destination'] }}
                                </div>

                                <div class="small text-muted">
                                    {{ \Carbon\Carbon::parse($c['at'])->translatedFormat('j M Y, H:i') }}
                                    · dari {{ $c['from_place'] ?: 'posisi GPS' }}
                                    @if($c['reason'])
                                        · Alasan: {{ $c['reason'] }}
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        @if($b['detail_purged'])
            <div class="alert alert-info mt-3 mb-0">
                <i class="bi bi-eraser me-1"></i>
                <b>Foto dan jejak lokasi sudah dihapus</b>
                karena lewat masa simpan. Ringkasan peminjaman tetap tersimpan di kantor.
            </div>
        @endif
    </div>

    <div class="col-12 col-lg-5">
        @if($can['checkout'] || $can['checkin'] || $can['change_destination'] || $can['cancel'])
            <div class="ad-card">
                <div class="head">
                    <h3>Tindakan</h3>
                </div>

                <div class="body">
                    <div class="pt-actions">
                        @if($can['checkout'])
                            <a class="btn btn-primary btn-pt" href="{{ route('app.bookings.checkout', $booking) }}">
                                <i class="bi bi-key me-1"></i>
                                Ambil Kendaraan (foto odometer)
                            </a>
                        @endif

                        @if($can['change_destination'])
                            <a class="btn btn-outline-primary btn-pt" href="{{ route('app.bookings.destination', $booking) }}">
                                <i class="bi bi-signpost-split me-1"></i>
                                Ganti Tujuan
                            </a>
                        @endif

                        @if($can['checkin'])
                            <a class="btn btn-primary btn-pt" href="{{ route('app.bookings.checkin', $booking) }}">
                                <i class="bi bi-box-arrow-in-left me-1"></i>
                                Kembalikan Kendaraan
                            </a>
                        @endif

                        @if($can['cancel'])
                            <button type="button" class="btn btn-outline-danger btn-pt" data-bs-toggle="modal" data-bs-target="#cancelModal">
                                <i class="bi bi-x-circle me-1"></i>
                                Batalkan Peminjaman
                            </button>
                        @endif
                    </div>

                    @if($status === 'approved' && ! $can['checkout'])
                        <p class="pt-note mt-3 mb-0">
                            <i class="bi bi-info-circle"></i>
                            Kendaraan dapat diambil mulai tanggal ambil
                            ({{ fmt_date($booking->pickup_date) }}).
                            Jika tidak diambil sampai tanggal itu lewat, pesanan dibatalkan otomatis.
                        </p>
                    @endif

                    @if($status === 'pending')
                        <p class="pt-note mt-3 mb-0">
                            <i class="bi bi-hourglass-split"></i>
                            Menunggu persetujuan administrator.
                        </p>
                    @endif
                </div>
            </div>
        @endif

        @if($b['checkout'])
            <div class="ad-card mt-3">
                <div class="head">
                    <h3><i class="bi bi-key me-2"></i>Pengambilan</h3>
                </div>

                <div class="body">
                    <dl class="mb-0">
                        <div class="pt-kv">
                            <dt>Waktu</dt>
                            <dd>{{ \Carbon\Carbon::parse($b['checkout']['picked_up_at'])->translatedFormat('j M Y, H:i') }}</dd>
                        </div>

                        <div class="pt-kv">
                            <dt>Odometer</dt>
                            <dd>
                                {{ $b['checkout']['odometer_start'] !== null
                                    ? number_format($b['checkout']['odometer_start'], 0, ',', '.') . ' km'
                                    : 'Dibaca administrator dari foto' }}
                            </dd>
                        </div>
                    </dl>

                    @foreach($photos->where('type', 'odometer_start') as $p)
                        <a href="{{ route('app.photos.show', $p['id']) }}" target="_blank" rel="noopener">
                            <img class="img-fluid rounded mt-2"
                                 src="{{ route('app.photos.show', $p['id']) }}"
                                 alt="Foto odometer pengambilan"
                                 loading="lazy">
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        @if($b['checkin'])
            <div class="ad-card mt-3">
                <div class="head">
                    <h3><i class="bi bi-box-arrow-in-left me-2"></i>Pengembalian</h3>
                </div>

                <div class="body">
                    <dl class="mb-0">
                        <div class="pt-kv">
                            <dt>Waktu</dt>
                            <dd>{{ \Carbon\Carbon::parse($b['checkin']['returned_at'])->translatedFormat('j M Y, H:i') }}</dd>
                        </div>

                        <div class="pt-kv">
                            <dt>Odometer</dt>
                            <dd>
                                {{ $b['checkin']['odometer_end'] !== null
                                    ? number_format($b['checkin']['odometer_end'], 0, ',', '.') . ' km'
                                    : 'Dibaca administrator dari foto' }}
                            </dd>
                        </div>

                        <div class="pt-kv">
                            <dt>QR pos satpam</dt>
                            <dd>
                                @if($b['checkin']['qr_verified'])
                                    <span class="text-success">
                                        <i class="bi bi-qr-code-scan me-1"></i>
                                        Terpindai
                                    </span>
                                @else
                                    <span class="text-muted">Tidak ada</span>
                                @endif
                            </dd>
                        </div>
                    </dl>

                    @foreach($photos->where('type', 'odometer_end') as $p)
                        <a href="{{ route('app.photos.show', $p['id']) }}" target="_blank" rel="noopener">
                            <img class="img-fluid rounded mt-2"
                                 src="{{ route('app.photos.show', $p['id']) }}"
                                 alt="Foto odometer pengembalian"
                                 loading="lazy">
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        @if(! empty($b['history']))
            <div class="ad-card mt-3">
                <div class="head">
                    <h3>Riwayat Status</h3>
                </div>

                <div class="body">
                    <ul class="timeline list-unstyled mb-0">
                        @foreach(array_reverse($b['history']) as $h)
                            <li>
                                <div class="fw-semibold">{{ $h['to'] }}</div>
                                <div class="small text-muted">
                                    {{ \Carbon\Carbon::parse($h['at'])->translatedFormat('j M Y, H:i') }}
                                    @if($h['note'])
                                        · {{ $h['note'] }}
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif
    </div>
</div>

@if($can['cancel'])
    <div class="modal fade" id="cancelModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Batalkan Peminjaman</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body">
                    <p>Kendaraan akan tersedia kembali untuk orang lain.</p>
                    <label class="form-label" for="cancelReason">Alasan (opsional)</label>
                    <textarea id="cancelReason" class="form-control" rows="3" maxlength="500"></textarea>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                        Kembali
                    </button>
                    <button type="button" class="btn btn-danger" id="cancelGo">
                        Batalkan Peminjaman
                    </button>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            document.getElementById('cancelGo').addEventListener('click', function () {
                var btn = this;
                var err = document.getElementById('bkError');

                PT.busy(btn, true, 'Membatalkan…');

                PT.api('POST', '/bookings/{{ $booking->id }}/cancel', {
                    json: {
                        reason: document.getElementById('cancelReason').value.trim() || null
                    }
                }).then(function (r) {
                    if (r.ok) {
                        location.href = @json(route('app.bookings.index', [], false));
                        return;
                    }

                    PT.busy(btn, false);
                    bootstrap.Modal.getInstance(document.getElementById('cancelModal')).hide();
                    PT.showError(err, PT.errorText(r));
                });
            });
        </script>
    @endpush
@endif
@endsection