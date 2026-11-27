@extends('layouts.portal')
@section('title', 'Profil')
@section('content')
<div class="row g-3">
    <div class="col-12 col-lg-6">
        <div class="ad-card mb-3"><div class="body d-flex align-items-center gap-3">
            <span class="ad-avatar" style="width:56px;height:56px;font-size:1.4rem">{{ strtoupper(mb_substr($user->name, 0, 1)) }}</span>
            <div style="min-width:0"><div class="fw-bold fs-5 text-truncate">{{ $user->name }}</div><div class="text-muted small">{{ $user->email }}@if($user->employee_id) · {{ $user->employee_id }}@endif</div></div>
        </div></div>

        <form method="POST" action="{{ route('app.profile.update') }}" class="ad-card mb-3">@csrf
            <div class="head"><h3><i class="bi bi-person-lines-fill me-2"></i>Kontak & Notifikasi</h3></div>
            <div class="body">
                <div class="mb-3"><label class="form-label" for="phone">Nomor telepon <span class="text-danger">*</span></label><input id="phone" name="phone" class="form-control @error('phone') is-invalid @enderror" inputmode="tel" value="{{ old('phone', $user->phone) }}" required maxlength="20">@error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="mb-3"><label class="form-label" for="wa">Nomor WhatsApp</label><input id="wa" name="whatsapp_number" class="form-control @error('whatsapp_number') is-invalid @enderror" inputmode="tel" value="{{ old('whatsapp_number', $user->whatsapp_number) }}" maxlength="20" placeholder="081234567890">@error('whatsapp_number')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <button class="btn btn-primary btn-pt w-100"><i class="bi bi-save me-1"></i>Simpan</button>
            </div>
        </form>
    </div>

    <div class="col-12 col-lg-6">
        <div class="ad-card mb-3"><div class="head"><h3><i class="bi bi-bell me-2"></i>Notifikasi di Perangkat Ini</h3></div><div class="body">
            <p class="small text-muted">Terima pemberitahuan (disetujui, ditolak, peringatan) walau halaman ASDrive sedang tidak dibuka. Butuh HTTPS.</p>
            <div id="pushState" class="small mb-2"></div>
            <button type="button" class="btn btn-outline-primary btn-pt w-100" id="pushBtn"><i class="bi bi-bell me-1"></i>Aktifkan Notifikasi</button>
            <p class="pt-note mt-2 mb-0">Perangkat terdaftar: {{ $pushSubs }}</p>
        </div></div>

        <div class="ad-card mb-3"><div class="head"><h3><i class="bi bi-geo-alt me-2"></i>Pelacakan Lokasi</h3></div><div class="body small">
            <p class="mb-2">Saat Anda memakai kendaraan, lokasi perangkat dibagikan ke kantor <b>selama halaman ASDrive terbuka</b>. Biarkan halaman tetap terbuka dan lokasi menyala sampai kendaraan dikembalikan.</p>
            <p class="mb-0 text-muted">Peramban tidak dapat melacak saat halaman ditutup atau layar terkunci lama. Kantor memantau lokasi hanya selama peminjaman berjalan.</p>
        </div></div>

        <form method="POST" action="{{ route('app.profile.password') }}" class="ad-card mb-3">@csrf
            <div class="head"><h3><i class="bi bi-shield-lock me-2"></i>Ganti Kata Sandi</h3></div>
            <div class="body">
                <div class="mb-3"><label class="form-label" for="cp">Kata sandi saat ini</label><input id="cp" type="password" name="current_password" class="form-control @error('current_password') is-invalid @enderror" autocomplete="current-password" required>@error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="mb-3"><label class="form-label" for="np">Kata sandi baru</label><input id="np" type="password" name="password" class="form-control @error('password') is-invalid @enderror" autocomplete="new-password" required minlength="10"><div class="form-text">Minimal 10 karakter, ada huruf dan angka.</div>@error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror</div>
                <div class="mb-3"><label class="form-label" for="np2">Ulangi kata sandi baru</label><input id="np2" type="password" name="password_confirmation" class="form-control" autocomplete="new-password" required></div>
                <button class="btn btn-outline-primary btn-pt w-100"><i class="bi bi-key me-1"></i>Ubah Kata Sandi</button>
            </div>
        </form>
        <form method="POST" action="{{ route('app.logout') }}">@csrf<button class="btn btn-outline-danger btn-pt w-100"><i class="bi bi-box-arrow-right me-1"></i>Keluar</button></form>
    </div>
</div>
@endsection
@push('scripts')
<script>
(function () {
  var btn = document.getElementById('pushBtn'), st = document.getElementById('pushState');
  if (!PT.pushSupported() || !PT.pushSecure()) {
    btn.disabled = true; st.innerHTML = '<span class="text-warning"><i class="bi bi-exclamation-triangle me-1"></i>' + (PT.pushSecure() ? 'Peramban ini belum mendukung notifikasi.' : 'Notifikasi butuh HTTPS. Buka ASDrive lewat alamat https://.') + '</span>'; return;
  }
  function paint() { var p = Notification.permission; st.innerHTML = p === 'granted' ? '<span class="text-success"><i class="bi bi-check-circle-fill me-1"></i>Aktif di perangkat ini.</span>' : (p === 'denied' ? '<span class="text-danger"><i class="bi bi-x-circle-fill me-1"></i>Diblokir. Izinkan lewat pengaturan situs di peramban.</span>' : '<span class="text-muted">Belum aktif.</span>'); }
  paint();
  btn.addEventListener('click', function () {
    PT.busy(btn, true, 'Mengaktifkan…');
    PT.enablePush().then(function () { PT.toast('Notifikasi diaktifkan di perangkat ini.', 'success'); }, function (e) { PT.toast(e.message, 'danger', 7000); }).then(function () { PT.busy(btn, false); paint(); });
  });
})();
</script>
@endpush
