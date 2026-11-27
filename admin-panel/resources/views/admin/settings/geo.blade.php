@extends('layouts.admin')
@section('title', 'Peta & Rute')

@section('content')
<div class="page-head">
    <div>
        <h2>Peta &amp; Rute</h2>
        <p>Penyedia pencarian tempat, alamat dari titik GPS, dan jarak rute untuk aplikasi karyawan. Aplikasi tidak pernah memegang kunci; semua lewat server.</p>
    </div>
    <a href="{{ route('admin.settings.edit') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Pengaturan</a>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <form method="POST" action="{{ route('admin.settings.geo.update') }}" class="ad-card" novalidate>@csrf
            <div class="head"><h3><i class="bi bi-map me-2"></i>Penyedia</h3></div>
            <div class="body">
                <div class="mb-3">
                    <label class="form-label" for="provider">Penyedia peta</label>
                    <select id="provider" name="provider" class="form-select @error('provider') is-invalid @enderror">
                        <option value="osm" @selected(old('provider', $provider) === 'osm')>OpenStreetMap (Nominatim + OSRM) — gratis</option>
                        <option value="google" @selected(old('provider', $provider) === 'google')>Google Maps (Places, Geocoding, Directions) — butuh kunci API</option>
                    </select>
                    <div class="form-text">Layanan publik OpenStreetMap memiliki batas pemakaian wajar (±1 permintaan/detik). Untuk pemakaian kantor yang ringan cukup; untuk pemakaian berat gunakan server sendiri atau Google.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="google_key">Kunci API Google Maps</label>
                    <input id="google_key" type="password" name="google_key" autocomplete="off" class="form-control @error('google_key') is-invalid @enderror" placeholder="{{ $hasKey ? 'Tersimpan (kosongkan jika tidak diganti)' : 'Belum diisi' }}">
                    @error('google_key')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">Disimpan terenkripsi, tidak pernah ditampilkan ulang. Aktifkan Places API (New), Geocoding API, dan Directions API di Google Cloud, serta batasi kunci ke alamat IP server.</div>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="nominatim_url">Alamat Nominatim</label>
                        <input id="nominatim_url" name="nominatim_url" class="form-control @error('nominatim_url') is-invalid @enderror" value="{{ old('nominatim_url', $nominatim) }}">
                        @error('nominatim_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="osrm_url">Alamat OSRM</label>
                        <input id="osrm_url" name="osrm_url" class="form-control @error('osrm_url') is-invalid @enderror" value="{{ old('osrm_url', $osrm) }}">
                        @error('osrm_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="contact_email">Email kontak (dikirim di User-Agent sesuai kebijakan Nominatim)</label>
                        <input id="contact_email" type="email" name="contact_email" class="form-control @error('contact_email') is-invalid @enderror" value="{{ old('contact_email', $contact) }}">
                        @error('contact_email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <button class="btn btn-primary mt-3"><i class="bi bi-save me-1"></i>Simpan</button>
            </div>
        </form>
    </div>
    <div class="col-lg-4">
        <div class="ad-card">
            <div class="head"><h3><i class="bi bi-activity me-2"></i>Tes koneksi</h3></div>
            <div class="body">
                <p class="small text-muted">Menjalankan satu pencarian, satu pencarian alamat, dan satu rute ke layanan sungguhan. Tombol ini hanya berhasil bila server memiliki akses internet keluar.</p>
                <form method="POST" action="{{ route('admin.settings.geo.test') }}">@csrf
                    <button class="btn btn-outline-primary w-100"><i class="bi bi-play-circle me-1"></i>Jalankan tes</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
