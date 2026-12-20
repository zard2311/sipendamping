<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - Halaman Tidak Ditemukan | SIPENDAMPING</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100 p-3">
    <div class="card border-0 shadow-sm p-5 text-center" style="max-width: 480px; border-radius: 18px;">
        <h1 class="display-3 fw-bold text-primary">404</h1>
        <h5 class="fw-bold text-dark">Halaman Tidak Ditemukan</h5>
        <p class="text-muted small mb-4">Tautan yang Anda tuju tidak tersedia atau telah dipindahkan.</p>
        <a href="{{ url('/dashboard') }}" class="btn btn-primary rounded-pill px-4">Kembali ke Dashboard</a>
    </div>
</body>
</html>
