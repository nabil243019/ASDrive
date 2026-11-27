@extends('layouts.admin')
@php $editing = $user->exists; @endphp
@section('title', $editing ? 'Ubah Pengguna' : 'Tambah Pengguna')

@section('content')
<div class="page-head">
    <div>
        <h2>{{ $editing ? 'Ubah Pengguna' : 'Tambah Pengguna' }}</h2>
        <p>{{ $editing ? 'Kosongkan kata sandi jika tidak ingin menggantinya.' : 'Kata sandi minimal 10 karakter, mengandung huruf dan angka.' }}</p>
    </div>
</div>

<form method="POST" action="{{ $editing ? route('admin.users.update', $user) : route('admin.users.store') }}" class="ad-card" autocomplete="off" novalidate>
    @csrf
    @if($editing) @method('PUT') @endif
    <div class="body">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="name">Nama Lengkap <span class="text-danger">*</span></label>
                <input id="name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $user->name) }}" required>
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label" for="email">Email</label>
                <input id="email" type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $user->email) }}">
                @error('email')<div class="invalid-feedback">{{ $message }}</div>@else<div class="form-text">Boleh dikosongkan bila ID Karyawan diisi. Tanpa email, karyawan masuk memakai ID Karyawan dan tidak menerima email.</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label" for="phone">Nomor Telepon <span class="text-danger">*</span></label>
                <input id="phone" name="phone" type="tel" inputmode="tel" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', $user->phone) }}" placeholder="08xxxxxxxxxx" aria-describedby="phoneHelp">
                @error('phone')<div class="invalid-feedback">{{ $message }}</div>@else<div class="form-text" id="phoneHelp">Dipakai admin untuk menelepon peminjam saat ada peringatan perjalanan.</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label" for="employee_id">ID Karyawan</label>
                <input id="employee_id" name="employee_id" class="form-control @error('employee_id') is-invalid @enderror" value="{{ old('employee_id', $user->employee_id) }}">
                @error('employee_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label" for="role">Peran <span class="text-danger">*</span></label>
                <select id="role" name="role" class="form-select" @disabled($editing && $user->id === auth()->id())>
                    @foreach($roles as $value => $label)
                        <option value="{{ $value }}" @selected(old('role', $user->role?->value) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @if($editing && $user->id === auth()->id())
                    <input type="hidden" name="role" value="{{ $user->role->value }}">
                    <div class="form-text">Anda tidak dapat mengubah peran akun sendiri.</div>
                @endif
            </div>
            <div class="col-md-6">
                <label class="form-label" for="password">Kata Sandi {!! $editing ? '' : '<span class="text-danger">*</span>' !!}</label>
                <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" autocomplete="new-password">
                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label" for="password_confirmation">Konfirmasi Kata Sandi</label>
                <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" autocomplete="new-password">
            </div>
            <div class="col-12">
                <div class="form-check form-switch">
                    <input type="hidden" name="is_active" value="0">
                    <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" @checked(old('is_active', $user->is_active ?? true)) @disabled($editing && $user->id === auth()->id())>
                    <label class="form-check-label" for="is_active">Akun aktif</label>
                    @if($editing && $user->id === auth()->id())<input type="hidden" name="is_active" value="1">@endif
                </div>
            </div>
        </div>
    </div>
    <div class="px-4 py-3 border-top d-flex justify-content-end gap-2 bg-light rounded-bottom">
        <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Batal</a>
        <button class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Simpan</button>
    </div>
</form>
@endsection
