<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ganti / Reset Kata Sandi - SIPENDAMPING</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #061c15 0%, #0b2e23 50%, #004d34 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }

        .brand-font {
            font-family: 'Outfit', sans-serif;
        }

        .card-box {
            background: #ffffff;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.25);
            max-width: 580px;
            width: 100%;
            padding: 2.5rem;
        }

        .form-control {
            padding: 0.75rem 1rem;
            border-radius: 10px;
            border: 1px solid #cbd5e1;
        }

        .form-control:focus {
            border-color: #00875a;
            box-shadow: 0 0 0 3px rgba(0, 135, 90, 0.15);
        }

        .btn-jabar {
            background-color: #00875a;
            color: #ffffff;
            border: none;
            padding: 0.8rem;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.2s ease;
        }

        .btn-jabar:hover {
            background-color: #006a46;
            color: #ffffff;
        }

        .nav-pills .nav-link.active {
            background-color: #00875a;
        }
    </style>
</head>
<body>

    <div class="card-box">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <a href="{{ route('login') }}" class="text-decoration-none text-muted small">
                    <i class="bi bi-arrow-left me-1"></i> Kembali ke Halaman Masuk
                </a>
                <h3 class="brand-font fw-bold text-dark mt-2 mb-0">Pengaturan Kata Sandi</h3>
            </div>
            <div class="bg-success bg-opacity-10 text-success p-3 rounded-circle">
                <i class="bi bi-shield-lock-fill fs-3"></i>
            </div>
        </div>

        <p class="text-muted small mb-4">
            Pilih metode pembaruan: ganti dengan memasukkan kata sandi lama, atau verifikasi data NIP & Email ASN jika Anda lupa kata sandi.
        </p>

        @if(session('status'))
            <div class="alert alert-success alert-dismissible fade show p-2 small mb-3" role="alert">
                <i class="bi bi-check-circle-fill me-1"></i> {{ session('status') }}
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show p-2 small mb-3" role="alert">
                <i class="bi bi-exclamation-circle-fill me-1"></i> {{ $errors->first() }}
            </div>
        @endif

        <!-- Nav Tabs -->
        <ul class="nav nav-pills nav-fill mb-3 bg-light p-1 rounded-3" id="passwordTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active small py-2 fw-semibold" id="change-tab" data-bs-toggle="pill" data-bs-target="#tab-change" type="button" role="tab">
                    <i class="bi bi-arrow-repeat me-1"></i> Ganti Kata Sandi
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link small py-2 fw-semibold" id="reset-tab" data-bs-toggle="pill" data-bs-target="#tab-reset" type="button" role="tab">
                    <i class="bi bi-question-circle me-1"></i> Lupa Kata Sandi
                </button>
            </li>
        </ul>

        <div class="tab-content" id="passwordTabsContent">
            <!-- Tab 1: Ganti Kata Sandi -->
            <div class="tab-pane fade show active" id="tab-change" role="tabpanel">
                <form method="POST" action="{{ route('password.change.post') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-dark">NIP ASN</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-person-badge text-muted"></i></span>
                            <input type="text" name="login_id" class="form-control" placeholder="Masukkan 18 Digit NIP ASN" value="{{ old('login_id') }}" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-dark">Kata Sandi Saat Ini (Lama)</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-key text-muted"></i></span>
                            <input type="password" name="old_password" class="form-control" placeholder="Kata sandi lama Anda" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-dark">Kata Sandi Baru</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-lock text-muted"></i></span>
                            <input type="password" name="new_password" class="form-control" placeholder="Minimal 6 karakter" required minlength="6">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-dark">Ulangi Kata Sandi Baru</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-lock-fill text-muted"></i></span>
                            <input type="password" name="new_password_confirmation" class="form-control" placeholder="Ketik ulang kata sandi baru" required minlength="6">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-jabar w-100 shadow-sm mt-3">
                        <i class="bi bi-check-circle me-1"></i> Simpan Kata Sandi Baru
                    </button>
                </form>
            </div>

            <!-- Tab 2: Lupa Kata Sandi (Verifikasi NIP & Email Terdaftar) -->
            <div class="tab-pane fade" id="tab-reset" role="tabpanel">
                <form method="POST" action="{{ route('password.reset.asn') }}">
                    @csrf
                    <div class="alert alert-info py-2 px-3 small mb-3">
                        <i class="bi bi-info-circle me-1"></i> Masukkan <strong>NIP ASN</strong> dan <strong>Email</strong> yang terdaftar pada sistem untuk verifikasi identitas Anda.
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-dark">NIP ASN Terdaftar</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-person-badge text-muted"></i></span>
                            <input type="text" name="nip" class="form-control" placeholder="Contoh: 198010022006042015" value="{{ old('nip') }}" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-dark">Alamat Email Terdaftar</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-envelope text-muted"></i></span>
                            <input type="email" name="email" class="form-control" placeholder="nama@jabarprov.go.id" value="{{ old('email') }}" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-dark">Kata Sandi Baru</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-lock text-muted"></i></span>
                            <input type="password" name="new_password" class="form-control" placeholder="Minimal 6 karakter" required minlength="6">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-dark">Ulangi Kata Sandi Baru</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-lock-fill text-muted"></i></span>
                            <input type="password" name="new_password_confirmation" class="form-control" placeholder="Ketik ulang kata sandi baru" required minlength="6">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-jabar w-100 shadow-sm mt-3">
                        <i class="bi bi-arrow-clockwise me-1"></i> Reset & Perbarui Kata Sandi
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
