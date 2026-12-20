<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Kata Sandi - SIPENDAMPING</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100 p-3">
    <div class="card border-0 shadow-lg p-4" style="max-width: 440px; width: 100%; border-radius: 18px;">
        <div class="text-center mb-3">
            <div class="bg-success bg-opacity-10 text-success rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 56px; height: 56px;">
                <i class="bi bi-envelope-check-fill fs-3"></i>
            </div>
            <h4 class="fw-bold text-dark m-0">Lupa Kata Sandi</h4>
            <p class="text-muted small mt-1">Masukkan email terdaftar untuk menerima tautan reset kata sandi (berlaku 15 menit).</p>
        </div>

        @if(session('status'))
            <div class="alert alert-success small">{{ session('status') }}</div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger small">
                @foreach($errors->all() as $err)
                    <div>{{ $err }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('password.email') }}">
            @csrf
            <div class="mb-3">
                <label for="email" class="form-label fw-semibold small">Alamat Email Terdaftar</label>
                <input type="email" name="email" id="email" class="form-control" value="{{ old('email') }}" required placeholder="nama@jabarprov.go.id">
            </div>
            <button type="submit" class="btn btn-success w-100 rounded-pill fw-bold py-2 mb-2">
                <i class="bi bi-send-fill me-1"></i> Kirim Tautan Reset
            </button>
            <a href="{{ route('login') }}" class="btn btn-light w-100 rounded-pill py-2 small">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Login
            </a>
        </form>
    </div>
</body>
</html>
