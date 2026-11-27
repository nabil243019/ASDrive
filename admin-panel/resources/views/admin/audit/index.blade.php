@extends('layouts.admin')
@section('title', 'Catatan Log')

@section('content')
<div class="page-head">
    <div>
        <h2>Catatan Log</h2>
        <p>Catatan tindakan penting. Catatan ini bersifat hanya-baca dan tidak dapat diubah atau dihapus dari aplikasi.</p>
    </div>
</div>

<div class="ad-card">
    <form method="GET" class="filter-bar">
        <div style="min-width:240px">
            <label class="form-label">Tindakan</label>
            <select name="action" class="form-select">
                <option value="">Semua</option>
                @foreach($actions as $a)<option value="{{ $a }}" @selected(request('action') === $a)>{{ \App\Services\AuditLogger::label($a) }}</option>@endforeach
            </select>
        </div>
        <div>
            <label class="form-label">Pengguna</label>
            <select name="user_id" class="form-select">
                <option value="">Semua</option>
                @foreach($users as $u)<option value="{{ $u->id }}" @selected((string) request('user_id') === (string) $u->id)>{{ $u->name }}</option>@endforeach
            </select>
        </div>
        <div><label class="form-label">Dari Tanggal</label><input type="text" name="date_from" value="{{ request('date_from') }}" class="form-control js-date" placeholder="Pilih tanggal"></div>
        <div><label class="form-label">Sampai Tanggal</label><input type="text" name="date_to" value="{{ request('date_to') }}" class="form-control js-date" placeholder="Pilih tanggal"></div>
        <div class="d-flex gap-2">
            <button class="btn btn-primary"><i class="bi bi-funnel me-1"></i>Terapkan</button>
            <a href="{{ route('admin.audit.index') }}" class="btn btn-outline-secondary">Atur Ulang</a>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-ad">
            <thead><tr><th>Waktu</th><th>Pengguna</th><th>Tindakan</th><th>Objek</th><th>Detail</th><th>IP</th></tr></thead>
            <tbody>
            @forelse($logs as $l)
                <tr>
                    <td class="text-nowrap">{{ fmt_dt($l->created_at) }}</td>
                    <td>{{ $l->user?->name ?? 'Sistem' }}</td>
                    <td><span class="badge text-bg-light border">{{ \App\Services\AuditLogger::label($l->action) }}</span></td>
                    <td class="small">{{ $l->auditable_type ? class_basename($l->auditable_type).' #'.$l->auditable_id : '-' }}</td>
                    <td class="small" style="max-width:360px">
                        @if($l->old_values || $l->new_values)
                            <details>
                                <summary class="text-primary" style="cursor:pointer">Lihat perubahan</summary>
                                @if($l->old_values)<div class="mt-1"><b>Sebelum:</b> <code class="text-break">{{ json_encode($l->old_values, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</code></div>@endif
                                @if($l->new_values)<div class="mt-1"><b>Sesudah:</b> <code class="text-break">{{ json_encode($l->new_values, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</code></div>@endif
                            </details>
                        @else - @endif
                    </td>
                    <td class="small text-muted">{{ $l->ip_address ?: '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="6"><x-empty-state icon="journal-x" text="Belum ada catatan audit." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pager-wrap"><div>{{ $logs->total() }} catatan</div>{{ $logs->links() }}</div>
</div>
@endsection
