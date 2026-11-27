<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Atur Ulang Kata Sandi · ASDrive</title>
    @include('partials.theme-init')
    @include('partials.head-icons')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="{{ asset('css/asdrive.css') }}?v={{ filemtime(public_path('css/asdrive.css')) }}" rel="stylesheet">
    <link href="{{ asset('css/asdrive-motion.css') }}?v={{ filemtime(public_path('css/asdrive-motion.css')) }}" rel="stylesheet">
</head>
<body>
<div id="ad-progress" aria-hidden="true"></div>
<div class="auth-simple">@include('partials.theme-toggle', ['float' => true])<div class="ad-card">
<div class="text-center mb-3"><img class="logo" src="{{ asset('img/logo.png') }}" alt="Logo ASNET"><div class="fw-bold mt-2">Adi <span style="color:var(--ad-primary)">Drive</span></div><div class="small text-muted">PT Usaha Adi Sanggoro (ASNET)</div></div>
<h1 class="h4 fw-bold">Atur Ulang Kata Sandi</h1>
<p class="text-muted">Buat kata sandi baru (minimal 10 karakter, kombinasi huruf dan angka).</p>
@if($errors->any())<div class="alert alert-danger py-2">{{ $errors->first() }}</div>@endif
<form method="POST" action="{{ route('password.update') }}">@csrf
<input type="hidden" name="token" value="{{ $token }}">
<div class="mb-3"><label class="form-label" for="email">Email</label><input type="email" id="email" name="email" value="{{ old('email', $email) }}" class="form-control" required autocomplete="username"></div>
<div class="mb-3"><label class="form-label" for="password">Kata Sandi Baru</label><input type="password" id="password" name="password" class="form-control" required minlength="10" autocomplete="new-password"></div>
<div class="mb-3"><label class="form-label" for="password_confirmation">Ulangi Kata Sandi Baru</label><input type="password" id="password_confirmation" name="password_confirmation" class="form-control" required autocomplete="new-password"></div>
<button class="btn btn-primary w-100">Simpan Kata Sandi</button>
</form>
</div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/asdrive.js') }}"></script>
<script src="{{ asset('js/admin-motion.js') }}?v={{ filemtime(public_path('js/admin-motion.js')) }}"></script>
</body>
</html>
