@extends('layouts.admin')
@section('title', 'Status Integrasi')

@section('content')
<div class="page-head">
    <div>
        <h2>Status Integrasi</h2>
        <p>Kesiapan konfigurasi layanan eksternal. Halaman ini hanya menunjukkan apakah konfigurasi lengkap, bukan bukti bahwa layanan benar-benar dapat dihubungi. Kredensial tidak pernah ditampilkan.</p>
    </div>
</div>

<div class="row g-3 mb-3">
    @foreach($channels as $c)
    <div class="col-md-4"><div class="ad-card h-100">
        <div class="head"><h3>{{ $c['label'] }}</h3></div><div class="body">
        @if($c['configured'])<span class="badge text-bg-success">Konfigurasi lengkap</span>@else<span class="badge text-bg-warning">Belum dikonfigurasi</span><p class="small text-muted mt-2 mb-0">{{ $c['hint'] }}</p>@endif
    </div></div></div>
    @endforeach
    <div class="col-md-4"><div class="ad-card h-100">
        <div class="head"><h3>Pelacakan Perjalanan (lokasi ponsel)</h3></div><div class="body">
        <p class="small mb-1">Perjalanan terpantau saat ini: <b>{{ $tracking['live'] }}</b></p>
        <p class="small text-muted mb-0">Pemantauan berjalan lewat penjadwal (<code>php artisan schedule:work</code> atau cron). Lokasi dikirim langsung dari aplikasi karyawan, tanpa alat pelacak.</p>
    </div></div></div>
    <div class="col-md-4"><div class="ad-card h-100">
        <div class="head"><h3>Antrean &amp; Email</h3></div><div class="body">
        <p class="small mb-1">Driver antrean: <b>{{ $queueDriver }}</b>@if($queueDriver === 'sync') <span class="badge text-bg-warning">tidak disarankan untuk produksi</span>@endif</p>
        <p class="small mb-0">Mailer: <b>{{ $mailer }}</b>@if(in_array($mailer, ['log', 'array'])) <span class="badge text-bg-warning">tidak mengirim email nyata</span>@endif</p>
    </div></div></div>
</div>

<div class="ad-card">
    <div class="head"><h3>Catatan Integrasi</h3></div>
    <form method="GET" class="filter-bar">
        <div><label class="form-label">Kanal</label><select name="channel" class="form-select"><option value="">Semua</option>
            @foreach(['email', 'push', 'whatsapp', 'webpush'] as $k)<option value="{{ $k }}" @selected(request('channel') === $k)>{{ $k }}</option>@endforeach</select></div>
        <div class="form-check align-self-end mb-2"><input class="form-check-input" type="checkbox" name="only_errors" value="1" id="oe" @checked(request()->boolean('only_errors'))><label class="form-check-label" for="oe">Hanya kegagalan</label></div>
        <div class="d-flex gap-2"><button class="btn btn-primary">Terapkan</button></div>
    </form>
    <div class="table-responsive"><table class="table table-ad">
        <thead><tr><th>Waktu</th><th>Kanal</th><th>Operasi</th><th>Hasil</th><th>HTTP</th><th>Durasi</th><th>Pesan</th></tr></thead>
        <tbody>
        @forelse($logs as $l)
            <tr><td class="text-nowrap">{{ fmt_dt($l->created_at) }}</td><td>{{ $l->channel }}</td><td>{{ $l->operation }}</td>
                <td><span class="badge text-bg-{{ $l->status === 'ok' ? 'success' : 'danger' }}">{{ $l->status === 'ok' ? 'Berhasil' : 'Gagal' }}</span></td>
                <td>{{ $l->http_status ?? '-' }}</td><td>{{ $l->duration_ms !== null ? $l->duration_ms.' ms' : '-' }}</td><td class="small text-break">{{ $l->message ?: '-' }}</td></tr>
        @empty
            <tr><td colspan="7"><x-empty-state icon="plug" text="Belum ada log integrasi." /></td></tr>
        @endforelse
        </tbody></table></div>
    <div class="pager-wrap"><div>{{ $logs->total() }} catatan</div>{{ $logs->links() }}</div>
</div>
@endsection
