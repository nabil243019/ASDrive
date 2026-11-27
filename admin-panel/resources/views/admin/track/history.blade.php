@extends('layouts.admin')
@section('title', 'Riwayat Perjalanan')

@section('content')
<div class="page-head">
    <div>
        <h2>Riwayat Perjalanan</h2>
        <p>Perjalanan yang pelacakannya sudah selesai, baik karena peminjam tiba di tujuan, kendaraan dikembalikan, maupun diakhiri petugas.</p>
    </div>
    <a href="{{ route('admin.track.index') }}" class="btn btn-outline-primary"><i class="bi bi-geo-alt me-1"></i>Kembali ke Lacak Kendaraan</a>
</div>

<div class="ad-card">
    <form method="GET" class="filter-bar">
        <div style="min-width:260px">
            <label class="form-label">Cari</label>
            <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Nama peminjam, plat nomor, atau tujuan">
        </div>
        <div>
            <label class="form-label">Hasil</label>
            <select name="hasil" class="form-select">
                <option value="">Semua</option>
                <option value="arrived" @selected(request('hasil') === 'arrived')>Tiba di tujuan</option>
                <option value="ended" @selected(request('hasil') === 'ended')>Diakhiri / dikembalikan</option>
            </select>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-primary"><i class="bi bi-funnel me-1"></i>Terapkan</button>
            <a href="{{ route('admin.track.history') }}" class="btn btn-outline-secondary">Atur Ulang</a>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-ad">
            <thead><tr><th>Selesai</th><th>Kendaraan</th><th>Peminjam</th><th>Tujuan</th><th>Hasil</th><th class="text-center">Peringatan</th><th></th></tr></thead>
            <tbody>
            @forelse($tracks as $t)
                @php
                    $b = $t->booking;
                    $reason = match ($t->ended_reason) {
                        'arrived' => 'Tiba di tujuan',
                        'returned' => 'Kendaraan dikembalikan',
                        'manual' => 'Diakhiri petugas',
                        default => 'Selesai',
                    };
                @endphp
                <tr>
                    <td class="text-nowrap">{{ fmt_dt($t->ended_at) }}</td>
                    <td><b>{{ $b?->plate_snapshot }}</b><div class="small text-muted">{{ $b?->vehicle_name_snapshot }}</div></td>
                    <td>{{ $b?->user?->name ?? '-' }}<div class="small text-muted">{{ $b?->user?->phone ?: 'Nomor telepon belum diisi' }}</div></td>
                    <td style="max-width:240px">{{ $b?->destination ?? '-' }}</td>
                    <td><span class="trk-pill {{ $t->state === 'arrived' ? 'c-primary' : '' }}">{{ $reason }}</span></td>
                    <td class="text-center">{{ $t->alerts_total ?: '-' }}</td>
                    <td class="text-end text-nowrap">
                        @if($b)
                            <a href="{{ route('admin.track.index', ['booking' => $b->id]) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-signpost-split me-1"></i>Lihat Jejak</a>
                            <a href="{{ route('admin.bookings.show', $b) }}" class="btn btn-sm btn-light">Detail</a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7"><x-empty-state icon="geo-alt" text="Belum ada perjalanan yang selesai dipantau." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($tracks->hasPages())<div class="p-3">{{ $tracks->links() }}</div>@endif
</div>
@endsection
