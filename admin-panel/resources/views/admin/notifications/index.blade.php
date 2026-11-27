@extends('layouts.admin')
@section('title', 'Riwayat Notifikasi')

@section('content')
<div class="page-head">
    <div><h2>Riwayat Notifikasi</h2><p>Semua pemberitahuan terkait peminjaman dan kendaraan.</p></div>
    <div class="d-flex gap-2">
    <a href="{{ route('admin.deliveries.index') }}" class="btn btn-outline-secondary"><i class="bi bi-send-check me-1"></i>Status Pengiriman</a>
    <form method="POST" action="{{ route('admin.notifications.read-all') }}">@csrf
        <button class="btn btn-outline-primary"><i class="bi bi-check2-all me-1"></i>Tandai Semua Dibaca</button>
    </form>
    </div>
</div>

<div class="ad-card">
    <div class="list-group list-group-flush">
        @forelse($notifications as $n)
            <form method="POST" action="{{ route('admin.notifications.read', $n) }}">@csrf
                <button class="list-group-item list-group-item-action text-start d-flex gap-3 align-items-start {{ $n->read_at ? '' : 'bg-primary-subtle' }}" style="border:0;border-bottom:1px solid var(--ad-border)">
                    <i class="bi bi-bell{{ $n->read_at ? '' : '-fill text-primary' }} fs-5"></i>
                    <div class="flex-grow-1">
                        <div class="fw-semibold">{{ $n->title }}</div>
                        @if($n->body)<div class="small text-muted">{{ $n->body }}</div>@endif
                        <div class="small text-muted mt-1">{{ fmt_dt($n->created_at) }}</div>
                    </div>
                    @unless($n->read_at)<span class="badge text-bg-primary">Baru</span>@endunless
                </button>
            </form>
        @empty
            <x-empty-state icon="bell-slash" text="Belum ada notifikasi." />
        @endforelse
    </div>
    <div class="pager-wrap"><div>{{ $notifications->total() }} notifikasi</div>{{ $notifications->links() }}</div>
</div>
@endsection
