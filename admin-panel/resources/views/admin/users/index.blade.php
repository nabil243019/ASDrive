@extends('layouts.admin')
@section('title', 'Pengguna')

@section('content')
<div class="page-head">
    <div>
        <h2>Manajemen Pengguna</h2>
        <p>Kelola akun teknisi dan administrator. Akun nonaktif tidak dapat masuk dan seluruh sesinya dicabut.</p>
    </div>
    <a href="{{ route('admin.users.create') }}" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i>Tambah Pengguna</a>
</div>

<div class="ad-card">
    <form method="GET" class="filter-bar">
        <div class="flex-grow-1">
            <label class="form-label">Cari</label>
            <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Nama, email, atau ID karyawan">
        </div>
        <div>
            <label class="form-label">Peran</label>
            <select name="role" class="form-select">
                <option value="">Semua</option>
                @foreach($roles as $value => $label)<option value="{{ $value }}" @selected(request('role') === $value)>{{ $label }}</option>@endforeach
            </select>
        </div>
        <div>
            <label class="form-label">Status Akun</label>
            <select name="active" class="form-select">
                <option value="">Semua</option>
                <option value="1" @selected(request('active') === '1')>Aktif</option>
                <option value="0" @selected(request('active') === '0')>Nonaktif</option>
            </select>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-primary"><i class="bi bi-search me-1"></i>Terapkan</button>
            <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Atur Ulang</a>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-ad">
            <thead>
            <tr>
                <x-sort-th column="name" label="Nama" />
                <x-sort-th column="email" label="Email" />
                <th>ID Karyawan</th>
                <x-sort-th column="role" label="Peran" />
                <th>Status</th>
                <th class="text-end">Aksi</th>
            </tr>
            </thead>
            <tbody>
            @forelse($users as $u)
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <span class="ad-avatar" style="width:34px;height:34px;font-size:.85rem">{{ strtoupper(mb_substr($u->name, 0, 1)) }}</span>
                            <div><div class="fw-semibold">{{ $u->name }}</div><div class="small text-muted">@if($u->phone){{ $u->phone }}@else<span class="text-danger">Nomor telepon belum diisi</span>@endif</div></div>
                        </div>
                    </td>
                    <td>{{ $u->email ?: '-' }}</td>
                    <td>{{ $u->employee_id ?: '-' }}</td>
                    <td><span class="badge text-bg-{{ $u->isAdmin() ? 'dark' : 'primary' }}">{{ $u->role->label() }}</span></td>
                    <td>
                        <span class="badge text-bg-{{ $u->is_active ? 'success' : 'secondary' }}">{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('admin.users.edit', $u) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil-square"></i> Ubah</a>
                        @if($u->id !== auth()->id())
                            <form method="POST" action="{{ route('admin.users.toggle', $u) }}" class="d-inline" data-confirm="{{ $u->is_active ? 'Nonaktifkan akun ini? Pengguna akan langsung keluar dari semua perangkat.' : 'Aktifkan kembali akun ini?' }}">
                                @csrf
                                <button class="btn btn-sm btn-outline-{{ $u->is_active ? 'secondary' : 'success' }}">{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><x-empty-state icon="people" text="Tidak ada pengguna yang cocok." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pager-wrap">
        <div>Menampilkan {{ $users->firstItem() ?? 0 }}–{{ $users->lastItem() ?? 0 }} dari {{ $users->total() }} pengguna</div>
        {{ $users->links() }}
    </div>
</div>

@endsection
