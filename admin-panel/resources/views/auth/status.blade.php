<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · ASDrive</title>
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
<div class="auth-simple">@include('partials.theme-toggle', ['float' => true])<div class="ad-card text-center">
    <img class="logo" src="{{ asset('img/logo.png') }}" alt="Logo ASNET">
    <div class="fw-bold mt-2 mb-3">Adi <span style="color:var(--ad-primary)">Drive</span></div>
    <div class="display-5 text-{{ $tone }}"><i class="bi bi-{{ $icon }}"></i></div>
    <h1 class="h4 fw-bold mt-2">{{ $title }}</h1>
    <p class="text-muted">{{ $text }}</p>
</div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/asdrive.js') }}"></script>
<script src="{{ asset('js/admin-motion.js') }}?v={{ filemtime(public_path('js/admin-motion.js')) }}"></script>
</body>
</html>
