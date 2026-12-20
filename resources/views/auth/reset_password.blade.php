<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Kata Sandi - SIPENDAMPING</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100 p-3">
    <div class="card border-0 shadow-lg p-4" style="max-width: 460px; width: 100%; border-radius: 18px;">
        <div class="text-center mb-3">
            <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 56px; height: 56px;">
                <i class="bi bi-shield-lock-fill fs-3"></i>
            </div>
            <h4 class="fw-bold text-dark m-0">Buat Kata Sandi Baru</h4>
            <p class="text-muted small mt-1">Minimal 12 karakter (huruf besar, huruf kecil, angka, dan simbol).</p>
        </div>

        @if($errors->any())
            <div class="alert alert-danger small">
                @foreach($errors->all() as $err)
                    <div>{{ $err }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div class="mb-3">
                <label for="email" class="form-label fw-semibold small">Alamat Email</label>
                <input type="email" name="email" id="email" class="form-control" value="{{ old('email', $email) }}" required>
            </div>
            <div class="mb-3">
                <label for="password" class="form-label fw-semibold small">Kata Sandi Baru</label>
                <input type="password" name="password" id="password" class="form-control" minlength="12" required placeholder="Minimal 12 karakter kuat">
            </div>
            <div class="mb-3">
                <label for="password_confirmation" class="form-label fw-semibold small">Konfirmasi Kata Sandi Baru</label>
                <input type="password" name="password_confirmation" id="password_confirmation" class="form-control" minlength="12" required placeholder="Ulangi kata sandi baru">
            </div>
            <button type="submit" class="btn btn-primary w-100 rounded-pill fw-bold py-2">
                <i class="bi bi-check-circle-fill me-1"></i> Simpan Kata Sandi Baru
            </button>
        </form>
    </div>
</body>
</html>
