<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - SIPENDAMPING Jawa Barat</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Outfit:wght@600;700;800;900&display=swap" rel="stylesheet">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 50%, #eef2f6 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            position: relative;
            overflow-x: hidden;
            color: #1e293b;
        }

        /* Subtle Soft Background Watermarks */
        .bg-watermark {
            position: fixed;
            pointer-events: none;
            opacity: 0.35;
            z-index: 0;
        }

        .bg-watermark-tl {
            top: -40px;
            left: -40px;
            width: 320px;
            height: 220px;
        }

        .bg-watermark-br {
            bottom: -50px;
            right: -30px;
            width: 340px;
            height: 240px;
        }

        .brand-font {
            font-family: 'Outfit', sans-serif;
        }

        /* Main Login Card - Clean White Frame like Smart ASN */
        .login-card {
            background: #ffffff;
            border-radius: 28px;
            overflow: hidden;
            box-shadow: 0 20px 45px -12px rgba(15, 23, 42, 0.08), 0 0 0 1px rgba(226, 232, 240, 0.9);
            max-width: 1040px;
            width: 100%;
            position: relative;
            z-index: 2;
        }

        /* Left Panel - SIPENDAMPING Information on Clean White / Soft Light Background */
        .sipendamping-info-panel {
            background: linear-gradient(180deg, #ffffff 0%, #f8fafc 55%, #f1f5f9 100%);
            padding: 3.25rem 2.75rem 2.25rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
            border-right: 1px solid #e2e8f0;
        }

        .sipendamping-info-panel::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 6px;
            background: linear-gradient(90deg, #10b981 0%, #0284c7 50%, #f59e0b 100%);
        }

        .badge-jabar-pill {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.03);
            color: #334155;
            font-size: 0.825rem;
            font-weight: 600;
            padding: 0.4rem 0.95rem;
            border-radius: 9999px;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .status-dot-green {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background-color: #10b981;
            display: inline-block;
        }

        .logo-emblem-img {
            max-height: 120px;
            width: auto;
            object-fit: contain;
            filter: drop-shadow(0 8px 16px rgba(16, 185, 129, 0.12));
            transition: transform 0.25s ease;
        }

        .logo-emblem-img:hover {
            transform: scale(1.03);
        }

        /* Feature Card Elements */
        .feature-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 0.85rem 1rem;
            display: flex;
            align-items: center;
            gap: 0.9rem;
            margin-bottom: 0.75rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.02);
            transition: all 0.2s ease;
        }

        .feature-card:hover {
            border-color: #cbd5e1;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.05);
            transform: translateY(-1px);
        }

        .feature-icon-box {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-size: 1.2rem;
        }

        .icon-box-egg {
            background: #fef3c7;
            color: #d97706;
        }

        .icon-box-chart {
            background: #e0f2fe;
            color: #0284c7;
        }

        .icon-box-heart {
            background: #dcfce7;
            color: #15803d;
        }

        /* Right Form Panel */
        .form-panel {
            padding: 3.5rem 3.25rem;
            background: #ffffff;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        @media (max-width: 991px) {
            .form-panel {
                padding: 2.5rem 1.75rem;
            }
            .sipendamping-info-panel {
                padding: 2.5rem 1.75rem 1.5rem;
            }
        }

        /* Inputs - Clean Modern Styling with Soft Fill */
        .input-control-wrap {
            background-color: #f8fafc;
            border: 1.5px solid #e2e8f0;
            border-radius: 14px;
            display: flex;
            align-items: center;
            padding: 0.4rem 0.95rem;
            transition: all 0.2s ease;
        }

        .input-control-wrap:focus-within {
            background-color: #ffffff;
            border-color: #10b981;
            box-shadow: 0 0 0 3.5px rgba(16, 185, 129, 0.12);
        }

        .input-control-wrap .input-icon {
            color: #94a3b8;
            font-size: 1.15rem;
            margin-right: 0.75rem;
            display: flex;
            align-items: center;
            flex-shrink: 0;
        }

        .input-control-wrap .form-control-unstyled {
            background: transparent;
            border: none;
            padding: 0.65rem 0.2rem;
            font-size: 0.965rem;
            font-weight: 500;
            color: #0f172a;
            width: 100%;
            outline: none;
        }

        .input-control-wrap .form-control-unstyled::placeholder {
            color: #94a3b8;
            font-weight: 400;
        }

        .btn-eye-toggle {
            background: transparent;
            border: none;
            color: #94a3b8;
            padding: 0.25rem 0.5rem;
            font-size: 1.1rem;
            cursor: pointer;
            transition: color 0.15s ease;
        }

        .btn-eye-toggle:hover {
            color: #10b981;
        }

        /* Masuk Button - Elegant Kinerja Jabar Teal/Green or Blue */
        .btn-masuk-primary {
            background: linear-gradient(135deg, #059669 0%, #10b981 100%);
            color: #ffffff;
            border: none;
            border-radius: 14px;
            padding: 0.85rem 1.25rem;
            font-size: 1rem;
            font-weight: 700;
            letter-spacing: 0.2px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            transition: all 0.2s ease;
            box-shadow: 0 8px 20px -4px rgba(16, 185, 129, 0.35);
        }

        .btn-masuk-primary:hover {
            background: linear-gradient(135deg, #047857 0%, #059669 100%);
            color: #ffffff;
            transform: translateY(-1.5px);
            box-shadow: 0 12px 24px -4px rgba(16, 185, 129, 0.45);
        }

        .btn-masuk-primary:active {
            transform: translateY(0);
        }

        /* Divider "atau" */
        .divider-or {
            position: relative;
            text-align: center;
            margin: 1.6rem 0;
        }

        .divider-or::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background-color: #e2e8f0;
            z-index: 0;
        }

        .divider-or span {
            position: relative;
            background-color: #ffffff;
            padding: 0 1rem;
            font-size: 0.825rem;
            color: #94a3b8;
            font-weight: 500;
            z-index: 1;
        }

        /* Secondary Button: Filosofi & Identitas Logo */
        .btn-filosofi-subtle {
            background-color: #ffffff;
            color: #1e293b;
            border: 1.5px solid #e2e8f0;
            border-radius: 14px;
            padding: 0.8rem 1.25rem;
            font-size: 0.95rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.65rem;
            transition: all 0.2s ease;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.02);
            text-decoration: none;
        }

        .btn-filosofi-subtle:hover {
            background-color: #f8fafc;
            border-color: #cbd5e1;
            color: #0f172a;
            transform: translateY(-1px);
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.04);
        }
    </style>
</head>
<body>

    <!-- Soft Watermark Background -->
    <svg class="bg-watermark bg-watermark-tl" viewBox="0 0 300 200" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M40 100 C40 70 65 50 95 50 C105 30 135 15 165 25 C195 10 235 25 245 55 C275 60 295 85 290 115 C285 145 260 165 230 165 C215 180 185 185 165 175 C145 190 115 185 95 170 C65 170 40 140 40 100 Z" fill="#cbd5e1" opacity="0.35"/>
    </svg>

    <svg class="bg-watermark bg-watermark-br" viewBox="0 0 350 200" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M50 110 C50 75 80 55 115 55 C130 30 165 15 200 25 C235 10 280 28 290 65 C325 70 345 100 340 135 C335 168 300 190 265 190 C245 208 210 210 185 200 C165 215 130 210 110 195 C75 195 50 155 50 110 Z" fill="#cbd5e1" opacity="0.35"/>
    </svg>

    <div class="login-card">
        <div class="row g-0">
            <!-- ======================================================== -->
            <!-- LEFT PANEL: IDENTITAS SIPENDAMPING (LATAR PUTIH BERSIH)  -->
            <!-- ======================================================== -->
            <div class="col-lg-5 col-md-5 sipendamping-info-panel d-none d-md-flex">
                <div>
                    <!-- Badge Pemerintah Provinsi Jawa Barat -->
                    <div class="text-start mb-3">
                        <div class="badge-jabar-pill">
                            <span class="status-dot-green"></span>
                            <span>Pemerintah Provinsi Jawa Barat</span>
                        </div>
                    </div>

                    <!-- Logo Emblem & Judul SIPENDAMPING -->
                    <div class="text-start mb-4">
                        <div class="d-flex align-items-center gap-3 mb-2">
                            <img src="{{ asset('images/logo-sipendamping-emblem.png') }}" 
                                 alt="Logo SIPENDAMPING" 
                                 class="logo-emblem-img">
                            <div>
                                <h1 class="brand-font fw-extrabold mb-0" style="font-size: 2.1rem; line-height: 1; letter-spacing: -0.5px;">
                                    <span style="color: #0284c7;">SI</span><span style="color: #059669;">PENDAMPING</span>
                                </h1>
                                <small class="text-muted fw-semibold text-uppercase d-block mt-1" style="font-size: 0.72rem; letter-spacing: 0.8px;">
                                    Provinsi Jawa Barat
                                </small>
                            </div>
                        </div>

                        <p class="text-secondary small fw-medium mt-2 mb-0" style="font-size: 0.925rem; line-height: 1.5;">
                            Satu akun terintegrasi untuk kemudahan layanan pendampingan sasaran keluarga stunting & gizi kurang Pemerintah Provinsi Jawa Barat.
                        </p>
                    </div>

                    <!-- 3 Feature Bullets Bergaya Card Putih Bersih -->
                    <div class="mt-4">
                        <div class="feature-card">
                            <div class="feature-icon-box icon-box-egg">
                                <i class="bi bi-egg-fried"></i>
                            </div>
                            <div>
                                <div class="fw-bold text-dark" style="font-size: 0.875rem;">Pendampingan Nutrisi 2 Telur / Hari</div>
                                <div class="text-muted small" style="font-size: 0.75rem;">Intervensi protein hewani bagi balita gizi kurang</div>
                            </div>
                        </div>

                        <div class="feature-card">
                            <div class="feature-icon-box icon-box-chart">
                                <i class="bi bi-bar-chart-fill"></i>
                            </div>
                            <div>
                                <div class="fw-bold text-dark" style="font-size: 0.875rem;">Digital KMS & Early Warning System</div>
                                <div class="text-muted small" style="font-size: 0.75rem;">Pemantauan grafik pertumbuhan & deteksi tanda bahaya</div>
                            </div>
                        </div>

                        <div class="feature-card">
                            <div class="feature-icon-box icon-box-heart">
                                <i class="bi bi-heart-pulse-fill"></i>
                            </div>
                            <div>
                                <div class="fw-bold text-dark" style="font-size: 0.875rem;">Pengawasan Bumil KEK & Balita</div>
                                <div class="text-muted small" style="font-size: 0.75rem;">Monitoring langsung oleh ASN berbasis kedekatan domisili</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer Informasi & Tautan Filosofi Logo -->
                <div class="d-flex justify-content-between align-items-center pt-3 border-top border-slate-200 mt-4">
                    <small class="text-muted" style="font-size: 0.75rem;">
                        <i class="bi bi-hospital text-success me-1"></i>Dinas Kesehatan Jawa Barat
                    </small>
                    <a href="{{ route('filosofi.logo') }}" class="small text-decoration-none fw-semibold text-primary" style="font-size: 0.775rem;">
                        <i class="bi bi-shield-heart-fill text-warning me-1"></i>Filosofi Logo
                    </a>
                </div>
            </div>

            <!-- ======================================================== -->
            <!-- RIGHT PANEL: FORMULIR LOGIN (WILUJENG SUMPING)           -->
            <!-- ======================================================== -->
            <div class="col-lg-7 col-md-7 col-12 form-panel">
                <!-- Mobile Header Brand (Visible on mobile only) -->
                <div class="d-block d-md-none text-center mb-4">
                    <img src="{{ asset('images/logo-sipendamping-emblem.png') }}" alt="Logo SIPENDAMPING" style="height: 70px;" class="mb-2">
                    <h3 class="brand-font fw-bold mb-0">
                        <span style="color: #0284c7;">SI</span><span style="color: #059669;">PENDAMPING</span>
                    </h3>
                    <p class="text-muted small mb-0">ASN Mendampingi, Bersama Mencegah Stunting</p>
                </div>

                <!-- Brand Indicator Tag on Top of Form -->
                <div class="d-flex align-items-center gap-2 mb-3">
                    <span class="badge bg-success bg-opacity-10 text-success fw-bold px-2.5 py-1 rounded-pill" style="font-size: 0.75rem;">
                        <i class="bi bi-shield-check me-1"></i>PORTAL RESMI
                    </span>
                    <span class="badge bg-primary bg-opacity-10 text-primary fw-bold px-2.5 py-1 rounded-pill" style="font-size: 0.75rem;">
                        JAWA BARAT
                    </span>
                </div>

                <!-- Welcome Text: Wilujeng Sumping! -->
                <div class="mb-4">
                    <h2 class="fw-bold text-dark mb-1" style="font-size: 1.95rem; letter-spacing: -0.5px;">
                        Wilujeng Sumping!
                    </h2>
                    <p class="text-secondary small mb-0" style="font-size: 0.95rem;">
                        Silakan masuk untuk mengakses akun Anda
                    </p>
                </div>

                <!-- Alert Messages -->
                @if(session('status'))
                    <div class="alert alert-success alert-dismissible fade show p-2.5 small mb-3 border-0 shadow-sm rounded-3" role="alert">
                        <i class="bi bi-check-circle-fill me-1.5 text-success"></i> {{ session('status') }}
                        <button type="button" class="btn-close btn-close-sm" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                @if($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show p-2.5 small mb-3 border-0 shadow-sm rounded-3" role="alert">
                        <i class="bi bi-exclamation-circle-fill me-1.5 text-danger"></i> {{ $errors->first() }}
                        <button type="button" class="btn-close btn-close-sm" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                <!-- Login Form -->
                <form method="POST" action="{{ route('login.post') }}" autocomplete="off">
                    @csrf

                    <!-- Field 1: Username / NIP -->
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-dark mb-1.5" for="login_id">
                            Username / NIP
                        </label>
                        <div class="input-control-wrap">
                            <span class="input-icon">
                                <i class="bi bi-person-fill"></i>
                            </span>
                            <input type="text" 
                                   id="login_id" 
                                   name="login_id" 
                                   class="form-control-unstyled @error('login_id') is-invalid @enderror" 
                                   value="{{ old('login_id', '') }}" 
                                   placeholder="Masukkan 18 Digit NIP ASN atau Username" 
                                   required 
                                   autofocus>
                        </div>
                    </div>

                    <!-- Field 2: Password -->
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-dark mb-1.5" for="passwordInput">
                            Password
                        </label>
                        <div class="input-control-wrap">
                            <span class="input-icon">
                                <i class="bi bi-key-fill"></i>
                            </span>
                            <input type="password" 
                                   id="passwordInput" 
                                   name="password" 
                                   class="form-control-unstyled @error('password') is-invalid @enderror" 
                                   value=""
                                   placeholder="••••••••••••••" 
                                   required>
                            <button type="button" id="togglePasswordBtn" class="btn-eye-toggle" title="Tampilkan / Sembunyikan Password">
                                <i class="bi bi-eye" id="togglePasswordIcon"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Remember me & Ganti / Lupa Sandi -->
                    <div class="d-flex justify-content-between align-items-center mb-4 pt-1">
                        <div class="form-check m-0">
                            <input class="form-check-input" type="checkbox" name="remember" id="remember" style="border-radius: 4px; border-color: #cbd5e1;" checked>
                            <label class="form-check-label small text-secondary" for="remember" style="font-size: 0.85rem;">
                                Ingat Saya
                            </label>
                        </div>
                        <a href="#" data-bs-toggle="modal" data-bs-target="#modalChangePassword" class="small text-decoration-none fw-semibold text-primary" style="font-size: 0.85rem;">
                            Ganti / Lupa Sandi?
                        </a>
                    </div>

                    <!-- Tombol Masuk Primary -->
                    <button type="submit" class="btn btn-masuk-primary w-100 mb-2">
                        <i class="bi bi-lock-fill"></i>
                        <span>Masuk</span>
                    </button>

                    <!-- Divider "atau" -->
                    <div class="divider-or">
                        <span>atau</span>
                    </div>

                    <!-- Tombol Secondary: Informasi Filosofi Logo -->
                    <a href="{{ route('filosofi.logo') }}" class="btn btn-filosofi-subtle w-100">
                        <i class="bi bi-shield-heart-fill text-warning"></i>
                        <span>Pelajari Filosofi & Identitas Logo</span>
                    </a>
                </form>
	   </div>
        </div>
    </div>

    <!-- Modal Ganti / Lupa Kata Sandi -->
    <div class="modal fade" id="modalChangePassword" tabindex="-1" aria-labelledby="modalChangePasswordLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
                <div class="modal-header border-0 pb-0 pt-4 px-4">
                    <div>
                        <h5 class="modal-title fw-bold text-dark" id="modalChangePasswordLabel">
                            <i class="bi bi-shield-lock-fill text-success me-2"></i>Pengaturan Kata Sandi
                        </h5>
                        <p class="text-muted small mb-0">Perbarui kata sandi akun ASN atau reset jika lupa kata sandi.</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <ul class="nav nav-pills nav-fill mb-3 bg-light p-1 rounded-3" id="passwordTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active small py-2 fw-semibold" id="change-tab" data-bs-toggle="pill" data-bs-target="#tab-change" type="button" role="tab">
                                <i class="bi bi-arrow-repeat me-1"></i> Ganti Sandi
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link small py-2 fw-semibold" id="reset-tab" data-bs-toggle="pill" data-bs-target="#tab-reset" type="button" role="tab">
                                <i class="bi bi-question-circle me-1"></i> Lupa Sandi
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content" id="passwordTabsContent">
                        <!-- Tab 1: Ganti Kata Sandi -->
                        <div class="tab-pane fade show active" id="tab-change" role="tabpanel">
                            <form method="POST" action="{{ route('password.change.post') }}" autocomplete="off">
                                @csrf
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold text-dark">NIP ASN</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light"><i class="bi bi-person-badge text-muted"></i></span>
                                        <input type="text" name="login_id" class="form-control" placeholder="Masukkan 18 Digit NIP ASN" required>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold text-dark">Kata Sandi Saat Ini (Lama)</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light"><i class="bi bi-key text-muted"></i></span>
                                        <input type="password" name="old_password" class="form-control" placeholder="Kata sandi lama" required>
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
                                        <input type="password" name="new_password_confirmation" class="form-control" placeholder="Ulangi kata sandi baru" required minlength="6">
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-masuk-primary w-100 shadow-sm mt-2">
                                    <i class="bi bi-check-circle me-1"></i> Simpan Kata Sandi Baru
                                </button>
                            </form>
                        </div>

                        <!-- Tab 2: Lupa Kata Sandi -->
                        <div class="tab-pane fade" id="tab-reset" role="tabpanel">
                            <form method="POST" action="{{ route('password.reset.asn') }}" autocomplete="off">
                                @csrf
                                <div class="alert alert-info py-2 px-3 small mb-3">
                                    <i class="bi bi-info-circle me-1"></i> Masukkan <strong>NIP ASN</strong> dan <strong>Email</strong> yang terdaftar pada sistem untuk verifikasi identitas Anda.
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold text-dark">NIP ASN Terdaftar</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light"><i class="bi bi-person-badge text-muted"></i></span>
                                        <input type="text" name="nip" class="form-control" placeholder="Contoh: 198010022006042015" required>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold text-dark">Alamat Email Terdaftar</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light"><i class="bi bi-envelope text-muted"></i></span>
                                        <input type="email" name="email" class="form-control" placeholder="nama@jabarprov.go.id" required>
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
                                        <input type="password" name="new_password_confirmation" class="form-control" placeholder="Ulangi kata sandi baru" required minlength="6">
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-masuk-primary w-100 shadow-sm mt-2">
                                    <i class="bi bi-arrow-clockwise me-1"></i> Reset Kata Sandi
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Toggle Password Visibility
        const toggleBtn = document.getElementById('togglePasswordBtn');
        const passwordInput = document.getElementById('passwordInput');
        const toggleIcon = document.getElementById('togglePasswordIcon');

        if (toggleBtn && passwordInput && toggleIcon) {
            toggleBtn.addEventListener('click', function () {
                const isPassword = passwordInput.getAttribute('type') === 'password';
                passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
                toggleIcon.classList.toggle('bi-eye', !isPassword);
                toggleIcon.classList.toggle('bi-eye-slash', isPassword);
            });
        }

        // Quick account filler
        function fillAccount(nip, password) {
            const loginInput = document.getElementById('login_id');
            const passInput = document.getElementById('passwordInput');
            if (loginInput) loginInput.value = nip;
            if (passInput) passInput.value = password;
        }
    </script>
</body>
</html>
