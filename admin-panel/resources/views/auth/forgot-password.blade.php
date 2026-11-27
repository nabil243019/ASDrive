<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lupa Kata Sandi · ASDrive</title>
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
<h1 class="h4 fw-bold">Lupa Kata Sandi</h1>
<p class="text-muted">Masukkan email akun Anda. Kami akan mengirim tautan untuk membuat kata sandi baru.</p>
@if(session('success'))<div class="alert alert-success py-2">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger py-2">{{ $errors->first() }}</div>@endif
<form method="POST" action="{{ route('password.email') }}">@csrf
<div class="mb-3"><label class="form-label" for="email">Email</label><input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control" required autofocus></div>
<button class="btn btn-primary w-100">Kirim Tautan Atur Ulang</button>
</form>
<p class="text-center mt-3 mb-0"><a href="{{ route('login') }}" class="small">Kembali ke halaman masuk</a></p>
</div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/asdrive.js') }}"></script>
<script src="{{ asset('js/admin-motion.js') }}?v={{ filemtime(public_path('js/admin-motion.js')) }}"></script>
</body>
</html>
