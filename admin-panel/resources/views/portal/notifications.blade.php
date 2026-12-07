@extends('layouts.portal')
@section('title', 'Notifikasi')
@section('content')
<h2 class="pt-page-title d-lg-none">Notifikasi</h2>

<div class="row g-3 justify-content-center">
    <div class="col-12 col-lg-10 col-xl-8">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <p class="pt-page-sub mb-0">Pemberitahuan tentang peminjaman Anda.</p>
            @if($items->total() > 0)
                <button class="btn btn-sm btn-outline-secondary" id="markAll">
                    <i class="bi bi-check2-all me-1"></i>Tandai semua dibaca
                </button>
            @endif
        </div>

        <div class="ad-card mb-3">
            <div class="body flush">
                @forelse($items as $n)
                    @php($url = isset($n->data['booking_id']) ? route('app.bookings.show', $n->data['booking_id']) : null)
                    <{{ $url ? 'a href='.$url : 'div' }} class="pt-notif {{ $n->read_at ? '' : 'unread' }} text-decoration-none text-reset d-flex gap-3 align-items-start p-3 border-bottom">
                        <div class="fs-4 text-primary flex-shrink-0">
                            <i class="bi bi-bell{{ $n->read_at ? '' : '-fill' }}"></i>
                        </div>
                        <div class="flex-grow-1" style="min-width:0">
                            <div class="fw-semibold">{{ $n->title }}</div>
                            @if($n->body)<div class="small text-muted">{{ $n->body }}</div>@endif
                            <div class="small text-muted mt-1">{{ $n->created_at->diffForHumans() }}</div>
                        </div>
                    </{{ $url ? 'a' : 'div' }}>
                @empty
                    <div class="text-center text-muted py-5">
                        <i class="bi bi-bell-slash fs-1 d-block mb-2"></i>
                        Belum ada notifikasi.
                    </div>
                @endforelse
            </div>
        </div>

        <div class="d-flex justify-content-center mt-3">
            {{ $items->links() }}
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
var mk = document.getElementById('markAll');
if (mk) mk.addEventListener('click', function () { 
    PT.api('POST', '/notifications/read-all').then(function () { 
        location.reload(); 
    }); 
});
</script>
@endpush