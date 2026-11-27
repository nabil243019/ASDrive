@extends('layouts.admin')
@section('title', 'Riwayat Notifikasi')

@section('content')
<div class="page-head">
    <div>
        <h2>Riwayat Pengiriman Notifikasi</h2>
        <p>Setiap pengiriman email, push, dan WhatsApp beserta statusnya. "Terkirim ke Penyedia" berarti diterima layanan pengirim, bukan bukti sampai ke penerima. Status "Sampai" hanya muncul bila penyedia mengonfirmasinya.</p>
    </div>
</div>

<div class="row g-3 mb-3">
    @foreach(\App\Enums\DeliveryStatus::cases() as $s)
        <div class="col-6 col-md-2"><div class="ad-card text-center py-2"><div class="small text-muted">{{ $s->label() }}</div><div class="fs-4 fw-bold">{{ $summary[$s->value] ?? 0 }}</div></div></div>
    @endforeach
</div>

<div class="ad-card">
    <form method="GET" class="filter-bar">
        <div><label class="form-label">Cari</label><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Judul / nama / email"></div>
        <div><label class="form-label">Kanal</label>
            <select name="channel" class="form-select"><option value="">Semua</option>
                @foreach(['email' => 'Email', 'push' => 'Push', 'whatsapp' => 'WhatsApp', 'webpush' => 'Notifikasi Peramban'] as $k => $v)<option value="{{ $k }}" @selected(request('channel') === $k)>{{ $v }}</option>@endforeach
            </select></div>
        <div><label class="form-label">Status</label>
            <select name="status" class="form-select"><option value="">Semua</option>
                @foreach(\App\Enums\DeliveryStatus::options() as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach
            </select></div>
        <div><label class="form-label">Dari</label><input type="text" name="date_from" value="{{ request('date_from') }}" class="form-control js-date"></div>
        <div><label class="form-label">Sampai</label><input type="text" name="date_to" value="{{ request('date_to') }}" class="form-control js-date"></div>
        <div class="d-flex gap-2"><button class="btn btn-primary"><i class="bi bi-funnel me-1"></i>Terapkan</button><a href="{{ route('admin.deliveries.index') }}" class="btn btn-outline-secondary">Atur Ulang</a></div>
    </form>

    <div class="table-responsive">
        <table class="table table-ad">
            <thead><tr><th>Waktu</th><th>Penerima</th><th>Peristiwa</th><th>Kanal</th><th>Status</th><th>Percobaan</th><th>Keterangan</th><th></th></tr></thead>
            <tbody>
            @forelse($deliveries as $d)
                <tr>
                    <td class="text-nowrap">{{ fmt_dt($d->created_at) }}</td>
                    <td>{{ $d->user?->name ?? '-' }}<div class="small text-muted">{{ $d->user?->email ?: ($d->user?->employee_id ?? '') }}</div></td>
                    <td class="small">{{ $d->title }}<div class="text-muted">{{ $d->event_type }}</div></td>
                    <td>{{ \App\Enums\NotificationChannel::tryFrom($d->channel)?->label() ?? $d->channel }}</td>
                    <td><span class="badge text-bg-{{ $d->status->color() }}">{{ $d->status->label() }}</span></td>
                    <td>{{ $d->attempts }}</td>
                    <td class="small text-break" style="max-width:280px">{{ $d->last_error ?: ($d->delivered_at ? 'Dikonfirmasi sampai '.fmt_dt($d->delivered_at) : '-') }}</td>
                    <td>
                        @if(in_array($d->status, [\App\Enums\DeliveryStatus::Failed, \App\Enums\DeliveryStatus::Skipped], true))
                            <form method="POST" action="{{ route('admin.deliveries.retry', $d) }}">@csrf<button class="btn btn-sm btn-outline-primary">Ulangi</button></form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8"><x-empty-state icon="send-x" text="Belum ada riwayat pengiriman." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pager-wrap"><div>{{ $deliveries->total() }} pengiriman</div>{{ $deliveries->links() }}</div>
</div>
@endsection
