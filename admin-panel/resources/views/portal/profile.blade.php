@extends('layouts.portal')

@section('title', 'Profil Saya')

@section('content')
<h2 class="pt-page-title d-lg-none">Profil Saya</h2>

<div class="row g-3">
    {{-- Kolom Kiri: Informasi Pengguna & Pengaturan Akun --}}
    <div class="col-12 col-lg-6">
        {{-- Kartu Data Diri --}}
        <div class="ad-card mb-3">
            <div class="body d-flex align-items-center gap-3">
                <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold fs-3" style="width:56px;height:56px;flex-shrink:0;">
                    {{ strtoupper(mb_substr($user->name, 0, 1)) }}
                </div>
                <div style="min-width:0">
                    <div class="fw-bold fs-5 text-truncate">{{ $user->name }}</div>
                    <div class="text-muted small text-truncate">
                        {{ $user->email }}@if($user->employee_id) · {{ $user->employee_id }}@endif
                    </div>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill small mt-1">
                        {{ $user->role?->label() ?? 'Karyawan / Teknisi' }}
                    </span>
                </div>
            </div>
        </div>

        {{-- Kartu Informasi Kontak --}}
        <form method="POST" action="{{ route('app.profile.update') }}" class="ad-card mb-3">
            @csrf
            <div class="head">
                <h3><i class="bi bi-person-vcard me-2"></i>Informasi Kontak</h3>
            </div>
            <div class="body">
                <div class="mb-3">
                    <label class="form-label" for="phone">Nomor Telepon <span class="text-danger">*</span></label>
                    <input id="phone" name="phone" class="form-control @error('phone') is-invalid @enderror" inputmode="tel" value="{{ old('phone', $user->phone) }}" required maxlength="20" placeholder="08xxxxxxxxxx">
                    @error('phone')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <button class="btn btn-primary btn-pt w-100"><i class="bi bi-save me-1"></i>Simpan Perubahan</button>
            </div>
        </form>

        {{-- Kartu Pelacakan Lokasi --}}
        <div class="ad-card mb-3 mb-lg-0">
            <div class="head">
                <h3><i class="bi bi-geo-alt me-2"></i>Pelacakan Lokasi</h3>
            </div>
            <div class="body small text-muted">
                <p class="mb-2">Saat Anda memakai kendaraan, lokasi perangkat dibagikan ke kantor <b>selama halaman ASDrive terbuka</b>.</p>
                <p class="mb-0">Peramban tidak dapat melacak saat halaman ditutup atau layar terkunci lama.</p>
            </div>
        </div>
    </div>

    {{-- Kolom Kanan: Ubah Kata Sandi & Tombol Keluar --}}
    <div class="col-12 col-lg-6">
        {{-- Form Ganti Kata Sandi --}}
        <form method="POST" action="{{ route('app.profile.password') }}" class="ad-card mb-3">
            @csrf
            <div class="head">
                <h3><i class="bi bi-shield-lock me-2"></i>Ganti Kata Sandi</h3>
            </div>
            <div class="body">
                <div class="mb-3">
                    <label class="form-label" for="cp">Kata sandi saat ini</label>
                    <input id="cp" type="password" name="current_password" class="form-control @error('current_password') is-invalid @enderror" autocomplete="current-password" required>
                    @error('current_password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="mb-3">
                    <label class="form-label" for="np">Kata sandi baru</label>
                    <input id="np" type="password" name="password" class="form-control @error('password') is-invalid @enderror" autocomplete="new-password" required minlength="10">
                    <div class="form-text">Minimal 10 karakter, kombinasi huruf dan angka.</div>
                    @error('password')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>
                <div class="mb-3">
                    <label class="form-label" for="np2">Ulangi kata sandi baru</label>
                    <input id="np2" type="password" name="password_confirmation" class="form-control" autocomplete="new-password" required>
                </div>
                <button class="btn btn-outline-primary btn-pt w-100"><i class="bi bi-key me-1"></i>Ubah Kata Sandi</button>
            </div>
        </form>

        {{-- Tombol Logout --}}
        <div class="ad-card">
            <div class="body">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger btn-pt w-100 d-flex align-items-center justify-content-center gap-2 py-2">
                        <i class="bi bi-box-arrow-right"></i>
                        <span>Keluar Akun (Logout)</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection