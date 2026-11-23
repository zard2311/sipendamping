<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Filosofi Logo SIPENDAMPING – Makna, Simbol, & Panduan Identitas Resmi</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Google Fonts Outfit & Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Outfit:wght@500;600;700;800;900&display=swap" rel="stylesheet">

    <style>
        :root {
            --brand-blue: #00a3e0;
            --brand-dark-blue: #064e3b;
            --brand-deep-navy: #064e3b;
            --brand-green-dark: #064e3b;
            --brand-green-mid: #059669;
            --brand-green: #10b981;
            --brand-teal: #0d9488;
            --brand-yellow: #ffc107;
            --brand-amber: #f59e0b;
            --brand-pink: #f472b6;
            --brand-navy: #064e3b;
            --kinerja-green: #10b981;
            --kinerja-green-dark: #059669;
            --slate-50: #f8fafc;
            --slate-100: #f1f5f9;
            --slate-200: #e2e8f0;
            --slate-600: #475569;
            --slate-800: #1e293b;
        }

        * {
            box-sizing: border-box;
            scroll-behavior: smooth;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--slate-50);
            color: var(--slate-800);
            line-height: 1.6;
            overflow-x: hidden;
        }

        h1, h2, h3, h4, h5, .font-heading {
            font-family: 'Outfit', sans-serif;
            letter-spacing: -0.02em;
        }

        /* Top Sticky Glass Navbar */
        .glass-nav {
            position: sticky;
            top: 0;
            z-index: 1020;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(226, 232, 240, 0.9);
            transition: all 0.3s ease;
        }

        /* Hero Section (Kinerja Jabar Signature Emerald & Gold Glow) */
        .hero-section {
            background: radial-gradient(circle at 80% 15%, #10b981 0%, #059669 35%, #065f46 75%, #064e3b 100%);
            color: #ffffff;
            position: relative;
            padding: 4.5rem 0 5.5rem;
            overflow: hidden;
        }

        .hero-glow-1 {
            position: absolute;
            top: -100px;
            right: -80px;
            width: 450px;
            height: 450px;
            background: radial-gradient(circle, rgba(0, 163, 224, 0.28) 0%, rgba(0,0,0,0) 70%);
            border-radius: 50%;
            pointer-events: none;
        }

        .hero-glow-2 {
            position: absolute;
            bottom: -120px;
            left: -100px;
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, rgba(255, 193, 7, 0.22) 0%, rgba(0,0,0,0) 70%);
            border-radius: 50%;
            pointer-events: none;
        }

        /* Pedestal Logo Card */
        .logo-pedestal-card {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.18);
            border-radius: 28px;
            padding: 2.25rem;
            backdrop-filter: blur(16px);
            box-shadow: 0 30px 60px -12px rgba(0, 0, 0, 0.5), inset 0 1px 1px rgba(255, 255, 255, 0.25);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .logo-pedestal-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 35px 70px -10px rgba(0, 0, 0, 0.6), inset 0 1px 1px rgba(255, 255, 255, 0.35);
        }

        .logo-main-img {
            max-height: 330px;
            width: auto;
            filter: drop-shadow(0 20px 30px rgba(0, 0, 0, 0.35));
            transition: transform 0.4s ease;
        }

        .logo-pedestal-card:hover .logo-main-img {
            transform: scale(1.02);
        }

        /* Interactive Hotspot Inspector Styling */
        .inspector-container {
            position: relative;
            background: #ffffff;
            border-radius: 26px;
            border: 1px solid var(--slate-200);
            box-shadow: 0 12px 36px rgba(0, 0, 0, 0.04);
            overflow: hidden;
        }

        .hotspot-stage {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            background: radial-gradient(circle at center, #ffffff 0%, #f1f5f9 100%);
            padding: 2.5rem 1.5rem;
            min-height: 480px;
            border-radius: 26px 0 0 26px;
        }

        .hotspot-logo-wrap {
            position: relative;
            max-width: 420px;
            width: 100%;
            margin: 0 auto;
        }

        .hotspot-pin {
            position: absolute;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: #ffffff;
            border: 3px solid var(--brand-green);
            box-shadow: 0 0 0 4px rgba(0, 135, 90, 0.2), 0 8px 16px rgba(0,0,0,0.18);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.95rem;
            color: var(--brand-green-dark);
            cursor: pointer;
            transition: all 0.25s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            z-index: 10;
        }

        .hotspot-pin:hover, .hotspot-pin.active {
            background: var(--brand-green);
            color: #ffffff;
            transform: scale(1.22);
            box-shadow: 0 0 0 7px rgba(0, 135, 90, 0.35), 0 10px 22px rgba(0,0,0,0.25);
            border-color: #ffffff;
        }

        .pulse-dot {
            position: absolute;
            width: 100%;
            height: 100%;
            border-radius: 50%;
            background: var(--brand-green);
            opacity: 0.75;
            animation: pulse-ring 2s infinite cubic-bezier(0.215, 0.61, 0.355, 1);
            pointer-events: none;
            z-index: -1;
        }

        @keyframes pulse-ring {
            0% { transform: scale(0.95); opacity: 0.8; }
            70% { transform: scale(1.9); opacity: 0; }
            100% { transform: scale(2.1); opacity: 0; }
        }

        /* Section Titles */
        .section-tag {
            display: inline-flex;
            align-items: center;
            padding: 0.4rem 1.1rem;
            border-radius: 9999px;
            font-size: 0.8rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.075em;
        }

        .tag-green { background-color: #d1fae5; color: #065f46; }
        .tag-amber { background-color: #fef3c7; color: #92400e; }
        .tag-blue { background-color: #e0f2fe; color: #0369a1; }
        .tag-purple { background-color: #f3e8ff; color: #7e22ce; }

        /* Cards Styling */
        .feature-card {
            background: #ffffff;
            border-radius: 20px;
            border: 1px solid var(--slate-200);
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.03);
            transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            height: 100%;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        .feature-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 20px 35px -8px rgba(0, 0, 0, 0.08);
            border-color: #cbd5e1;
        }

        /* Swatch Card */
        .swatch-card {
            border-radius: 20px;
            overflow: hidden;
            background: #ffffff;
            border: 1px solid var(--slate-200);
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.03);
            transition: all 0.3s ease;
            height: 100%;
        }

        .swatch-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 16px 30px -6px rgba(0, 0, 0, 0.09);
        }

        .swatch-header {
            height: 110px;
            display: flex;
            align-items: flex-end;
            padding: 1.25rem;
            color: #ffffff;
            position: relative;
        }

        .swatch-code {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 0.82rem;
            padding: 0.25rem 0.65rem;
            border-radius: 6px;
            background: rgba(0, 0, 0, 0.35);
            backdrop-filter: blur(4px);
            font-weight: 700;
            color: #ffffff;
            cursor: pointer;
            transition: background 0.2s ease;
        }

        .swatch-code:hover {
            background: rgba(0, 0, 0, 0.6);
        }

        /* Grand Banner Quote (Kinerja Jabar Emerald & Gold) */
        .grand-quote-banner {
            background: linear-gradient(135deg, #064e3b 0%, #059669 45%, #10b981 80%, #0d9488 100%);
            border-radius: 28px;
            color: #ffffff;
            padding: 4rem 3rem;
            position: relative;
            overflow: hidden;
            box-shadow: 0 25px 50px -12px rgba(6, 78, 59, 0.35);
        }

        .grand-quote-banner::before {
            content: '';
            position: absolute;
            top: -50px;
            right: -50px;
            width: 320px;
            height: 320px;
            background: radial-gradient(circle, rgba(255, 171, 0, 0.25) 0%, rgba(255, 255, 255, 0) 70%);
            border-radius: 50%;
        }

        .quote-icon-bg {
            position: absolute;
            right: 3rem;
            bottom: 2rem;
            font-size: 8rem;
            color: rgba(255, 255, 255, 0.08);
            line-height: 1;
            pointer-events: none;
        }

        /* Pill Navigation Button */
        .nav-pill-btn {
            color: var(--slate-600);
            font-weight: 600;
            font-size: 0.875rem;
            padding: 0.5rem 1rem;
            border-radius: 9999px;
            transition: all 0.2s ease;
            text-decoration: none;
        }

        .nav-pill-btn:hover {
            color: var(--brand-blue);
            background-color: #eff6ff;
        }

        .badge-core {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.35rem;
            margin-bottom: 1rem;
        }

        .btn-download-asset {
            background: rgba(255, 255, 255, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: #ffffff;
            border-radius: 12px;
            padding: 0.65rem 1.25rem;
            font-weight: 600;
            font-size: 0.875rem;
            transition: all 0.2s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-download-asset:hover {
            background: #ffffff;
            color: var(--brand-green-dark);
            border-color: #ffffff;
            transform: translateY(-2px);
        }

        /* Copy Toast */
        #copyToast {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            z-index: 9999;
            background: #0f172a;
            color: #ffffff;
            padding: 0.85rem 1.5rem;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.25);
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-size: 0.9rem;
            opacity: 0;
            transform: translateY(20px);
            transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            pointer-events: none;
        }

        #copyToast.show {
            opacity: 1;
            transform: translateY(0);
        }

    </style>
</head>
<body>

    <!-- Sticky Header Navigation -->
    <header class="glass-nav py-3">
        <div class="container d-flex justify-content-between align-items-center">
            <!-- Brand & Breadcrumb -->
            <div class="d-flex align-items-center gap-3">
                <a href="{{ route('filosofi.logo') }}" class="d-flex align-items-center text-decoration-none">
                    <img src="{{ asset('images/logo-sipendamping-emblem.png') }}" alt="Icon SIPENDAMPING" style="height: 38px; width: auto;" class="me-2.5 rounded-2 shadow-sm">
                    <div>
                        <div class="font-heading fw-bold text-dark lh-1" style="font-size: 1.15rem; letter-spacing: -0.5px;">
                            SIPENDAMPING
                        </div>
                        <div class="d-flex align-items-center gap-1.5 mt-1">
                            <span class="badge px-1.5 py-0.5 rounded-1 text-white fw-bold" style="background: var(--kinerja-green); font-size: 0.625rem; letter-spacing: 0.4px;">KINERJA JABAR</span>
                            <div class="d-inline-flex gap-0.5">
                                <span style="width: 3.5px; height: 9px; background: #00a3e0; border-radius: 2px;" title="Jabar Juara Cyan"></span>
                                <span style="width: 3.5px; height: 9px; background: #10b981; border-radius: 2px;" title="Jabar Juara Green"></span>
                                <span style="width: 3.5px; height: 9px; background: #ffc107; border-radius: 2px;" title="Jabar Juara Yellow"></span>
                            </div>
                        </div>
                    </div>
                </a>
                <span class="badge bg-light text-dark border rounded-pill px-2.5 py-1 d-none d-lg-inline-block small fw-semibold">
                    Dinas Kesehatan Provinsi Jawa Barat
                </span>
            </div>

            <!-- Action Button (Auth vs Guest) -->
            <div class="d-flex align-items-center gap-2">
                @if(Auth::check())
                    <a href="{{ route('dashboard') }}" class="btn btn-sm rounded-pill px-3.5 py-2 fw-semibold text-white shadow-sm d-flex align-items-center gap-1.5" style="background: var(--kinerja-green); border: none; box-shadow: 0 4px 14px rgba(16, 185, 129, 0.35) !important;">
                        <i class="bi bi-grid-1x2-fill"></i>
                        <span>Dashboard Utama</span>
                    </a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-sm rounded-pill px-3.5 py-2 fw-semibold text-white shadow-sm d-flex align-items-center gap-1.5" style="background: var(--kinerja-green); border: none; box-shadow: 0 4px 14px rgba(16, 185, 129, 0.35) !important;">
                        <i class="bi bi-box-arrow-in-right"></i>
                        <span>Masuk Aplikasi</span>
                    </a>
                @endif
            </div>
        </div>
    </header>

    <!-- Hero Showcase Section -->
    <section class="hero-section">
        <div class="hero-glow-1"></div>
        <div class="hero-glow-2"></div>
        <div class="container position-relative z-1">
            <div class="row align-items-center g-5">
                <!-- Left Narrative Column -->
                <div class="col-lg-6 text-center text-lg-start">
                    <div class="mb-3">
                        <span class="badge bg-warning bg-opacity-25 text-warning border border-warning border-opacity-50 px-3 py-1.5 rounded-pill fw-bold text-uppercase small" style="letter-spacing: 0.05em;">
                            <i class="bi bi-award-fill me-1"></i> Identitas Resmi Program Unggulan
                        </span>
                    </div>
                    <h1 class="display-4 fw-black font-heading text-white mb-3" style="font-weight: 800; line-height: 1.15;">
                        Filosofi Logo <br>
                        <span style="color: #67e8f9;">SI</span>PENDAMP<span style="color: #6ee7b7;">I</span>NG
                    </h1>
                    <p class="lead text-white-50 mb-4 fs-6" style="line-height: 1.7; max-width: 540px;">
                        Setiap lekuk, figur, dan warna dalam logo SIPENDAMPING merefleksikan nurani dan komitmen luhur 
                        <strong>Pemerintah Daerah Provinsi Jawa Barat</strong> dalam gerakan kolaboratif pendampingan 
                        <strong>Ibu Hamil KEK</strong> dan <strong>Balita Gizi Kurang</strong> demi masa depan <em>Zero New Stunting</em>.
                    </p>

                    <!-- Quick Highlights Badges -->
                    <div class="d-flex flex-wrap gap-2 justify-content-center justify-content-lg-start mb-4">
                        <span class="badge bg-white bg-opacity-10 text-white border border-white border-opacity-20 px-3 py-2 rounded-pill small">
                            <i class="bi bi-people-fill text-warning me-1"></i> Pendekatan Humanis
                        </span>
                        <span class="badge bg-white bg-opacity-10 text-white border border-white border-opacity-20 px-3 py-2 rounded-pill small">
                            <i class="bi bi-heart-pulse-fill text-danger me-1"></i> 1.000 HPK Prioritas
                        </span>
                        <span class="badge bg-white bg-opacity-10 text-white border border-white border-opacity-20 px-3 py-2 rounded-pill small">
                            <i class="bi bi-egg-fried text-warning me-1"></i> 2 Butir Telur / Hari
                        </span>
                        <span class="badge bg-white bg-opacity-10 text-white border border-white border-opacity-20 px-3 py-2 rounded-pill small">
                            <i class="bi bi-geo-alt-fill text-info me-1"></i> Kedekatan Domisili
                        </span>
                    </div>

                    <!-- Action Downloads -->
                    <div class="d-flex flex-wrap gap-2.5 justify-content-center justify-content-lg-start">
                        <a href="{{ asset('images/logo-sipendamping-horizontal.png') }}" download="logo-sipendamping-horizontal.png" class="btn-download-asset" style="background: rgba(255, 255, 255, 0.22); border-color: rgba(255, 255, 255, 0.45);">
                            <i class="bi bi-layout-sidebar-inset fs-6 text-warning"></i>
                            <span>Unduh Banner Horizontal (HD)</span>
                        </a>
                        <a href="{{ asset('images/logo-sipendamping-emblem.png') }}" download="logo-sipendamping-emblem.png" class="btn-download-asset">
                            <i class="bi bi-app fs-6 text-info"></i>
                            <span>Unduh App Icon Squircle</span>
                        </a>
                        <a href="{{ asset('images/logo-sipendamping-transparent.png') }}" download="logo-sipendamping-transparent.png" class="btn-download-asset">
                            <i class="bi bi-shield-heart fs-6 text-success"></i>
                            <span>Unduh Emblem Bulat Transparan</span>
                        </a>
                    </div>
                </div>

                <!-- Right Showcase Card Pedestal dengan Switcher Varian -->
                <div class="col-lg-6 text-center">
                    <div class="logo-pedestal-card mx-auto" style="max-width: 520px;">
                        <!-- Varian Switcher Pill Buttons -->
                        <div class="d-inline-flex p-1 rounded-pill bg-black bg-opacity-25 border border-white border-opacity-20 mb-3">
                            <button type="button" class="btn btn-sm btn-light rounded-pill px-3 py-1 fw-bold text-dark shadow-sm" id="btn-showcase-horiz" onclick="switchShowcaseLogo('horizontal')">
                                <i class="bi bi-aspect-ratio me-1" style="color: var(--kinerja-green);"></i> Varian Horizontal
                            </button>
                            <button type="button" class="btn btn-sm text-white rounded-pill px-3 py-1 fw-medium" id="btn-showcase-badge" onclick="switchShowcaseLogo('badge')">
                                <i class="bi bi-shield-heart me-1 text-warning"></i> Varian Emblem Bulat
                            </button>
                        </div>

                        <!-- Image Display Canvas -->
                        <div class="p-3 rounded-4 bg-white bg-opacity-10 border border-white border-opacity-15 mb-3" style="min-height: 240px; display: flex; align-items: center; justify-content: center;">
                            <img src="{{ asset('images/logo-sipendamping-horizontal.png') }}" alt="Logo Resmi SIPENDAMPING Horizontal Lockup" id="showcaseLogoImg" class="img-fluid" style="max-height: 200px; width: auto; filter: drop-shadow(0 15px 25px rgba(0,0,0,0.3)); transition: all 0.3s ease;">
                        </div>

                        <div class="pt-2 border-top border-white border-opacity-10 text-start">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-white font-heading fw-bold mb-0" id="showcaseLogoTitle">SIPENDAMPING (Horizontal Lockup)</h6>
                                    <small class="text-white-50" id="showcaseLogoSubtitle">Identitas Utama Kop Surat, Spanduk, dan Publikasi Resmi</small>
                                </div>
                                <span class="badge bg-success bg-opacity-25 text-success-emphasis border border-success border-opacity-40 px-2.5 py-1 rounded-pill small">
                                    Resmi Dinkes Jabar
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- SEKSI KHUSUS BARU: Varian Resmi Horizontal SIPENDAMPING ASN PENDAMPING -->
    <section class="py-5" style="background: #ffffff;" id="varian-horizontal">
        <div class="container py-4">
            <div class="text-center max-w-xl mx-auto mb-5">
                <span class="section-tag tag-blue mb-2">
                    <i class="bi bi-layout-sidebar-inset me-1"></i> Varian Horizontal Resmi
                </span>
                <h2 class="display-6 fw-bold font-heading text-dark mb-2">
                    Bedah Filosofi Logo Horizontal: Kolaborasi Tripartit & Tunas Tri-Harmoni
                </h2>
                <p class="text-muted mx-auto" style="max-width: 680px;">
                    Varian logo horizontal ini merupakan format resmi standar komunikasi publik aplikasi SIPENDAMPING, 
                    mengintegrasikan emblem squircle app modern dengan tipografi dwimatra dan ornamen tunas tiga dimensi.
                </p>
            </div>

            <!-- Grand Banner Showcase Card -->
            <div class="card border-0 rounded-4 shadow-sm mb-5 overflow-hidden" style="background: radial-gradient(circle at center, #ffffff 0%, #f8fafc 100%); border: 1.5px solid var(--slate-200) !important;">
                <div class="card-body p-4 p-md-5 text-center">
                    <img src="{{ asset('images/logo-sipendamping-horizontal.png') }}" alt="Varian Horizontal SIPENDAMPING" class="img-fluid mb-3" style="max-height: 220px; width: auto; filter: drop-shadow(0 12px 28px rgba(0,0,0,0.08));">
                    <div class="text-muted small mt-2">
                        Format Standar Horizontal: <span class="text-dark fw-bold">Emblem Squircle (Kiri)</span> + <span class="text-dark fw-bold">Tipografi SIPENDAMPING (Kanan)</span> + <span class="text-dark fw-bold">Subtitle ASN PENDAMPING</span>
                    </div>
                </div>
            </div>

            <!-- 4 Kartu Pembedahan Mendalam Varian Horizontal -->
            <div class="row g-4">
                <!-- 1. Kolaborasi Tripartit (Figur Biru, Kuning, & Ibu-Anak) -->
                <div class="col-md-6 col-lg-3">
                    <div class="feature-card p-4">
                        <div class="badge-core" style="background-color: #e0f2fe; color: #0284c7;">
                            <i class="bi bi-people-fill"></i>
                        </div>
                        <h5 class="font-heading fw-bold text-dark mb-1">1. Kolaborasi Tripartit</h5>
                        <small class="text-primary fw-bold d-block mb-3">Figur Biru & Kuning Merangkul</small>
                        <p class="text-muted small mb-0">
                            Ibu hamil dan balita diapit oleh <strong>Figur Biru</strong> (Pemerintah/ASN/Tenaga Kesehatan) dan 
                            <strong>Figur Kuning</strong> (Keluarga & Masyarakat). Keduanya merangkul erat ibu dan anak sebagai wujud 
                            gotong royong pentahelix bebas stunting.
                        </p>
                    </div>
                </div>

                <!-- 2. Ibu Berbaju Hijau & Balita Kaos Kuning -->
                <div class="col-md-6 col-lg-3">
                    <div class="feature-card p-4">
                        <div class="badge-core" style="background-color: #dcfce7; color: #16a34a;">
                            <i class="bi bi-heart-pulse-fill"></i>
                        </div>
                        <h5 class="font-heading fw-bold text-dark mb-1">2. Ibu & Balita Terlindungi</h5>
                        <small class="text-success fw-bold d-block mb-3">Pusat Dekapan Kasih Sayang</small>
                        <p class="text-muted small mb-0">
                            Ibu hamil berbusana hijau toska memegang perut kandungannya dengan senyum damai, sementara balita berbaju kuning 
                            tersenyum riang merangkul sang ibu. Melambangkan keluarga sehat, penuh asupan protein hewani dan kasih sayang.
                        </p>
                    </div>
                </div>

                <!-- 3. Tunas 3 Daun Tri-Harmoni -->
                <div class="col-md-6 col-lg-3">
                    <div class="feature-card p-4">
                        <div class="badge-core" style="background-color: #fef3c7; color: #b45309;">
                            <i class="bi bi-flower2"></i>
                        </div>
                        <h5 class="font-heading fw-bold text-dark mb-1">3. Tunas Tri-Harmoni</h5>
                        <small class="text-warning-emphasis fw-bold d-block mb-3">2 Daun Hijau + 1 Daun Emas</small>
                        <p class="text-muted small mb-0">
                            Tunas mekar di atas kata SIPENDAMPING melambangkan 3 dimensi keberhasilan: pertumbuhan fisik normal (bebas stunting), 
                            kecerdasan kognitif yang optimal, dan masa depan keluarga Jawa Barat yang sejahtera dan mandiri.
                        </p>
                    </div>
                </div>

                <!-- 4. Tipografi Dwimatra & Subtitle Formal -->
                <div class="col-md-6 col-lg-3">
                    <div class="feature-card p-4">
                        <div class="badge-core" style="background-color: #f1f5f9; color: #0f172a;">
                            <i class="bi bi-type-bold"></i>
                        </div>
                        <h5 class="font-heading fw-bold text-dark mb-1">4. Tipografi Dwimatra</h5>
                        <small class="text-dark fw-bold d-block mb-3">"SI" Biru & "PENDAMPING" Hijau</small>
                        <p class="text-muted small mb-0">
                            Kata <strong>"SI"</strong> biru langit mencerminkan platform digital modern berbasis data akurat, dipadukan 
                            <strong>"PENDAMPING"</strong> hijau hutan yang melambangkan kepedulian tulus aparatur sipil negara di lapangan.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- FITUR UNGGULAN: Bedah Anatomi Interaktif Logo (Interactive Logo Inspector) -->
    <section class="py-5 bg-light border-bottom" id="bedah-interaktif">
        <div class="container py-4">
            <div class="text-center max-w-xl mx-auto mb-5">
                <span class="section-tag tag-purple mb-2">
                    <i class="bi bi-stars me-1"></i> Fitur Interaktif Eksklusif
                </span>
                <h2 class="display-6 fw-bold font-heading text-dark mb-2">
                    Bedah Titik Interaktif Logo SIPENDAMPING
                </h2>
                <p class="text-muted mx-auto" style="max-width: 680px;">
                    Klik salah satu pin penanda langsung pada logo di bawah untuk mengungkap narasi filosofis, peran klinis, 
                    serta amanah tugas ASN pendamping di lapangan.
                </p>
            </div>

            <div class="inspector-container">
                <div class="row g-0 align-items-center">
                    <!-- Left: Interactive Visual Stage with Hotspots -->
                    <div class="col-lg-6 hotspot-stage border-end">
                        <div class="hotspot-logo-wrap text-center">
                            <img src="{{ asset('images/logo-sipendamping-transparent.png') }}" alt="Interactive Inspector Logo" id="interactiveLogoImg" class="img-fluid" style="max-height: 380px; width: auto; filter: drop-shadow(0 15px 25px rgba(0,0,0,0.12));">

                            <!-- Hotspot 1: ASN Officer (Top-Right) -->
                            <div class="hotspot-pin active" style="top: 24%; right: 28%;" onclick="selectHotspot('asn')" title="ASN Pendamping Jabar" id="pin-asn">
                                <div class="pulse-dot"></div>
                                <i class="bi bi-person-badge-fill"></i>
                            </div>

                            <!-- Hotspot 2: Ibu Hamil KEK (Middle-Left) -->
                            <div class="hotspot-pin" style="top: 40%; left: 30%;" onclick="selectHotspot('bumil')" title="Ibu Hamil KEK" id="pin-bumil">
                                <div class="pulse-dot"></div>
                                <i class="bi bi-heart-pulse-fill"></i>
                            </div>

                            <!-- Hotspot 3: Balita Ceria (Center-Bottom) -->
                            <div class="hotspot-pin" style="top: 48%; left: 48%;" onclick="selectHotspot('balita')" title="Balita Gizi Kurang" id="pin-balita">
                                <div class="pulse-dot"></div>
                                <i class="bi bi-emoji-smile-fill"></i>
                            </div>

                            <!-- Hotspot 4: Caring Hand & Heart (Bottom Curve) -->
                            <div class="hotspot-pin" style="bottom: 24%; left: 52%;" onclick="selectHotspot('hati')" title="Dekapan Hati & Tangan Welas Asih" id="pin-hati">
                                <div class="pulse-dot"></div>
                                <i class="bi bi-shield-heart-fill"></i>
                            </div>

                            <!-- Hotspot 5: Sprout Leaves (Right) -->
                            <div class="hotspot-pin" style="top: 42%; right: 12%;" onclick="selectHotspot('tunas')" title="Tunas Daun Pertumbuhan" id="pin-tunas">
                                <div class="pulse-dot"></div>
                                <i class="bi bi-flower1"></i>
                            </div>

                            <!-- Hotspot 6: Typography & Daun I (Bottom Text) -->
                            <div class="hotspot-pin" style="bottom: 8%; right: 23%;" onclick="selectHotspot('tipografi')" title="Tipografi & Huruf I" id="pin-tipografi">
                                <div class="pulse-dot"></div>
                                <i class="bi bi-type-bold"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Right: Dynamic Narrative Card -->
                    <div class="col-lg-6 p-4 p-md-5">
                        <!-- Quick Element Switcher Tabs -->
                        <div class="d-flex flex-wrap gap-1.5 mb-4 pb-2 border-bottom">
                            <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3 active" id="tab-asn" onclick="selectHotspot('asn')">
                                <i class="bi bi-person-badge-fill me-1"></i> ASN Pendamping
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3" id="tab-bumil" onclick="selectHotspot('bumil')">
                                <i class="bi bi-heart-pulse-fill me-1"></i> Ibu Hamil
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3" id="tab-balita" onclick="selectHotspot('balita')">
                                <i class="bi bi-emoji-smile-fill me-1"></i> Balita Ceria
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3" id="tab-hati" onclick="selectHotspot('hati')">
                                <i class="bi bi-shield-heart-fill me-1"></i> Dekapan Hati
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3" id="tab-tunas" onclick="selectHotspot('tunas')">
                                <i class="bi bi-flower1 me-1"></i> Tunas Daun
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3" id="tab-tipografi" onclick="selectHotspot('tipografi')">
                                <i class="bi bi-type-bold me-1"></i> Huruf 'I'
                            </button>
                        </div>

                        <!-- Card Content Container -->
                        <div id="inspectorContent">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-3 py-1.5 fw-bold" id="inspectorBadge">
                                    Aparatur Sipil Negara Pemprov Jabar
                                </span>
                                <span class="text-muted small" id="inspectorCategory">&bull; Human Core Element</span>
                            </div>

                            <h3 class="font-heading fw-bold text-dark mb-3" id="inspectorTitle">
                                Figur ASN Pendamping Berbusana Dinas
                            </h3>

                            <div class="p-3.5 rounded-4 bg-light border mb-4" id="inspectorQuoteBox" style="border-left: 4px solid var(--brand-green) !important;">
                                <p class="fst-italic text-dark mb-0 fs-6" id="inspectorQuote">
                                    "Aparatur yang meruntuhkan sekat birokrasi, melangkah langsung ke pintu rumah warga dengan senyuman dan kepedulian sejati."
                                </p>
                            </div>

                            <div class="mb-4">
                                <h6 class="fw-bold text-dark mb-2"><i class="bi bi-info-circle-fill text-success me-1"></i> Uraian Makna Filosofis:</h6>
                                <p class="text-muted small mb-0" id="inspectorDescription" style="line-height: 1.7;">
                                    Figur wanita ASN dengan seragam dinas harian (PDH Khaki khas Pemprov Jabar) dan papan catatan mencerminkan 
                                    kehadiran negara yang mengayomi. ASN bukan hanya perencana di balik meja, tetapi terjun menjadi sahabat keluarga binaan, 
                                    memastikan bantuan nutrisi tepat sasaran dan memberikan rasa aman bagi keluarga prasejahtera.
                                </p>
                            </div>

                            <div class="row g-2 pt-2 border-top">
                                <div class="col-sm-6">
                                    <small class="text-muted d-block">Tugas Kunci Lapangan:</small>
                                    <strong class="text-dark small" id="inspectorAction">Kunjungan Rumah & Pengantaran Telur</strong>
                                </div>
                                <div class="col-sm-6">
                                    <small class="text-muted d-block">Indikator Keberhasilan:</small>
                                    <strong class="text-success small" id="inspectorMetric">Kepatuhan Telur &gt; 90% & Daftar Tilik Lengkap</strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Section 1: Tiga Figur Manusia Utama -->
    <section class="py-5" id="tiga-figur">
        <div class="container py-4">
            <div class="text-center max-w-xl mx-auto mb-5">
                <span class="section-tag tag-green mb-2">
                    <i class="bi bi-people-fill me-1"></i> Tiga Figur Utama
                </span>
                <h2 class="display-6 fw-bold font-heading text-dark mb-2">
                    Pusat Perhatian: Manusia yang Dilayani & Aparatur yang Melayani
                </h2>
                <p class="text-muted mx-auto" style="max-width: 680px;">
                    Inti terdalam dari logo SIPENDAMPING adalah kehangatan interaksi manusiawi. Stunting bukan semata data statistik, 
                    melainkan anak, ibu, dan masa depan bangsa yang dirawat bersama.
                </p>
            </div>

            <div class="row g-4">
                <!-- 1. Ibu Hamil KEK -->
                <div class="col-md-4">
                    <div class="feature-card p-4">
                        <div class="badge-core" style="background-color: #fdf2f8; color: #db2777;">
                            <i class="bi bi-heart-pulse-fill"></i>
                        </div>
                        <h4 class="font-heading fw-bold text-dark mb-2">1. Ibu Hamil KEK</h4>
                        <span class="badge bg-danger bg-opacity-10 text-danger rounded-pill px-3 py-1 small fw-bold mb-3 align-self-start">
                            Penyelamatan 1.000 HPK
                        </span>
                        <p class="text-muted small mb-3">
                            Figur ibu hamil dengan gaun merah muda lembut yang mendekap janin dalam kandungannya melambangkan 
                            kelompok sasaran prioritas. Ibu hamil berisiko Kurang Energi Kronis (KEK) dengan lingkar lengan atas 
                            (LiLA &lt; 23,5 cm) dan anemia membutuhkan perlindungan nutrisi sejak hari pertama kehamilan.
                        </p>
                        <div class="mt-auto pt-3 border-top border-slate-100">
                            <small class="text-dark fw-bold d-block mb-1"><i class="bi bi-check-circle-fill text-success me-1"></i> Peran Intervensi:</small>
                            <small class="text-muted">Pemberian Tablet Tambah Darah (TTD), suplemen gizi, dan pemeriksaan kehamilan (ANC) berkala di Puskesmas.</small>
                        </div>
                    </div>
                </div>

                <!-- 2. Balita Ceria -->
                <div class="col-md-4">
                    <div class="feature-card p-4">
                        <div class="badge-core" style="background-color: #fef3c7; color: #b45309;">
                            <i class="bi bi-emoji-smile-fill"></i>
                        </div>
                        <h4 class="font-heading fw-bold text-dark mb-2">2. Balita Ceria</h4>
                        <span class="badge bg-warning bg-opacity-10 text-warning-emphasis rounded-pill px-3 py-1 small fw-bold mb-3 align-self-start">
                            Generasi Emas Bebas Stunting
                        </span>
                        <p class="text-muted small mb-3">
                            Figur anak balita yang tersenyum gembira dan memeluk erat ibunya menyimbolkan generasi tunas bangsa yang 
                            sehat, ceria, dan aktif. Balita gizi kurang yang mendapatkan pendampingan tepat akan keluar dari risiko 
                            gagal tumbuh kembang dan tumbuh optimal.
                        </p>
                        <div class="mt-auto pt-3 border-top border-slate-100">
                            <small class="text-dark fw-bold d-block mb-1"><i class="bi bi-check-circle-fill text-success me-1"></i> Peran Intervensi:</small>
                            <small class="text-muted">Intervensi protein hewani harian (2 butir telur/hari), pemantauan kurva KMS Digital, serta penimbangan berat badan rutin.</small>
                        </div>
                    </div>
                </div>

                <!-- 3. ASN Pendamping -->
                <div class="col-md-4">
                    <div class="feature-card p-4">
                        <div class="badge-core" style="background-color: #ecfdf5; color: #047857;">
                            <i class="bi bi-person-badge-fill"></i>
                        </div>
                        <h4 class="font-heading fw-bold text-dark mb-2">3. ASN Pendamping</h4>
                        <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-3 py-1 small fw-bold mb-3 align-self-start">
                            PNS & PPPK Pemprov Jabar
                        </span>
                        <p class="text-muted small mb-3">
                            Figur aparatur berseragam dinas harian (PDH Khaki) dengan senyum ramah dan memegang papan catatan 
                            (clipboard) melambangkan dedikasi ASN Jawa Barat yang turun langsung ke lapangan. ASN bertindak sebagai 
                            kakak asuh, motivator, dan penyambung lidah ke faskes.
                        </p>
                        <div class="mt-auto pt-3 border-top border-slate-100">
                            <small class="text-dark fw-bold d-block mb-1"><i class="bi bi-check-circle-fill text-success me-1"></i> Peran Intervensi:</small>
                            <small class="text-muted">Kunjungan rumah berkala, pengisian Daftar Tilik, pengantaran telur, deteksi dini tanda bahaya, dan rujukan Puskesmas.</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Section 2: Anatomi Simbol & Bentuk Geometris -->
    <section class="py-5 bg-white border-top border-bottom" id="makna-simbol">
        <div class="container py-4">
            <div class="text-center max-w-xl mx-auto mb-5">
                <span class="section-tag tag-blue mb-2">
                    <i class="bi bi-bounding-box me-1"></i> Anatomi Simbol
                </span>
                <h2 class="display-6 fw-bold font-heading text-dark mb-2">
                    Lengkung Welas Asih & Tunas Kehidupan
                </h2>
                <p class="text-muted mx-auto" style="max-width: 680px;">
                    Setiap elemen grafis dan siluet kurva diciptakan secara presisi untuk mengkomunikasikan nilai perlindungan, 
                    pertumbuhan, dan tata kelola berbasis bukti.
                </p>
            </div>

            <div class="row g-4 align-items-stretch">
                <!-- Simbol 1: Tangan Merangkul & Hati -->
                <div class="col-lg-4">
                    <div class="feature-card p-4">
                        <div class="d-flex align-items-center mb-3">
                            <div class="badge-core mb-0 me-3" style="background-color: #e0f2fe; color: #0284c7;">
                                <i class="bi bi-shield-heart-fill"></i>
                            </div>
                            <div>
                                <h5 class="font-heading fw-bold text-dark m-0">Dekapan Hati & Tangan</h5>
                                <small class="text-muted">The Caring Hand of Love</small>
                            </div>
                        </div>
                        <p class="text-muted small mb-0">
                            Siluet tangan toska-biru yang melingkar membentuk hati membingkai ibu, anak, dan ASN. Ini mencerminkan 
                            filosofi <em>Silih Asih, Silih Asah, Silih Asuh</em> khas tatar Sunda. Negara hadir bukan dengan 
                            kekakuan birokrasi, melainkan dengan rangkulan kasih sayang yang melindungi keluarga rentan dari bahaya stunting.
                        </p>
                    </div>
                </div>

                <!-- Simbol 2: Tunas Daun Hijau -->
                <div class="col-lg-4">
                    <div class="feature-card p-4">
                        <div class="d-flex align-items-center mb-3">
                            <div class="badge-core mb-0 me-3" style="background-color: #dcfce7; color: #16a34a;">
                                <i class="bi bi-flower1"></i>
                            </div>
                            <div>
                                <h5 class="font-heading fw-bold text-dark m-0">Tunas Daun Bertumbuh</h5>
                                <small class="text-muted">The Sprout of Vitality</small>
                            </div>
                        </div>
                        <p class="text-muted small mb-0">
                            Dua helai daun hijau segar yang bertunas di sisi kanan serta aksen tunas daun di atas huruf <strong>"I"</strong> 
                            pada tulisan SIPENDAMPING menyimbolkan nutrisi alami, kesuburan, kesegaran pangan hewani, dan pertumbuhan hidup 
                            baru yang mekar dengan sehat dan bermartabat.
                        </p>
                    </div>
                </div>

                <!-- Simbol 3: Papan Catatan Checklist -->
                <div class="col-lg-4">
                    <div class="feature-card p-4">
                        <div class="d-flex align-items-center mb-3">
                            <div class="badge-core mb-0 me-3" style="background-color: #f3e8ff; color: #9333ea;">
                                <i class="bi bi-clipboard2-check-fill"></i>
                            </div>
                            <div>
                                <h5 class="font-heading fw-bold text-dark m-0">Papan Daftar Tilik</h5>
                                <small class="text-muted">Data-Driven Accountability</small>
                            </div>
                        </div>
                        <p class="text-muted small mb-0">
                            Papan checklist di tangan ASN melambangkan akurasi data dan akuntabilitas ilmiah. Pendampingan tidak 
                            didasarkan pada asumsi, melainkan pada 20 butir daftar tilik ibu hamil KEK dan 28 butir daftar tilik balita 
                            gizi kurang yang terstandarisasi oleh Dinas Kesehatan.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Section 3: Spektrum Warna Filosofis (Dengan 1-Click Copy Tool) -->
    <section class="py-5" id="spektrum-warna">
        <div class="container py-4">
            <div class="text-center max-w-xl mx-auto mb-5">
                <span class="section-tag tag-amber mb-2">
                    <i class="bi bi-palette-fill me-1"></i> Spektrum Warna
                </span>
                <h2 class="display-6 fw-bold font-heading text-dark mb-2">
                    Palet Warna Filosofis Jawa Barat
                </h2>
                <p class="text-muted mx-auto" style="max-width: 680px;">
                    Kombinasi spektrum warna dirancang selaras dengan identitas Jawa Barat Juara. 
                    Klik kode hex untuk menyalin kode warna ke clipboard Anda.
                </p>
            </div>

            <div class="row g-4">
                <!-- Color 1: Emerald Teal / Hijau Sehat -->
                <div class="col-md-6 col-lg-3">
                    <div class="swatch-card">
                        <div class="swatch-header" style="background: linear-gradient(135deg, #00875a 0%, #00a896 100%);">
                            <span class="swatch-code" onclick="copyColorCode('#00875A')" title="Klik untuk salin kode warna">
                                <i class="bi bi-clipboard me-1"></i> #00875A
                            </span>
                        </div>
                        <div class="p-3">
                            <h5 class="font-heading fw-bold text-dark mb-1">Hijau Toska Sehat</h5>
                            <small class="text-success fw-bold d-block mb-2">Kesehatan & Pertumbuhan</small>
                            <p class="text-muted small mb-2">
                                Melambangkan pelayanan kesehatan masyarakat, vitalitas kesembuhan, kecukupan gizi, serta komitmen 
                                keberlanjutan Dinas Kesehatan Provinsi Jawa Barat.
                            </p>
                            <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                <small class="text-muted">RGB: 0, 135, 90</small>
                                <button type="button" class="btn btn-sm btn-link text-success p-0 text-decoration-none fw-bold" onclick="copyColorCode('#00875A')">
                                    Salin HEX
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Color 2: Golden Warmth / Kuning Emas -->
                <div class="col-md-6 col-lg-3">
                    <div class="swatch-card">
                        <div class="swatch-header" style="background: linear-gradient(135deg, #ffab00 0%, #f59e0b 100%);">
                            <span class="swatch-code" onclick="copyColorCode('#FFAB00')" title="Klik untuk salin kode warna">
                                <i class="bi bi-clipboard me-1"></i> #FFAB00
                            </span>
                        </div>
                        <div class="p-3">
                            <h5 class="font-heading fw-bold text-dark mb-1">Kuning Emas Jabar</h5>
                            <small class="text-warning-emphasis fw-bold d-block mb-2">Optimisme & Keceriaan</small>
                            <p class="text-muted small mb-2">
                                Melambangkan energi positif, keceriaan anak balita, kehangatan empati aparatur, serta optimisme 
                                bahwa stunting dapat dicegah secara gotong royong.
                            </p>
                            <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                <small class="text-muted">RGB: 255, 171, 0</small>
                                <button type="button" class="btn btn-sm btn-link text-warning p-0 text-decoration-none fw-bold" onclick="copyColorCode('#FFAB00')">
                                    Salin HEX
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Color 3: Jabar Merawat Navy / Integritas & Digitalisasi ASN -->
                <div class="col-md-6 col-lg-3">
                    <div class="swatch-card">
                        <div class="swatch-header" style="background: linear-gradient(135deg, #0b3b6f 0%, #1976d2 100%);">
                            <span class="swatch-code" onclick="copyColorCode('#0B3B6F')" title="Klik untuk salin kode warna">
                                <i class="bi bi-clipboard me-1"></i> #0B3B6F
                            </span>
                        </div>
                        <div class="p-3">
                            <h5 class="font-heading fw-bold text-dark mb-1">Jabar Merawat Navy</h5>
                            <small class="text-primary fw-bold d-block mb-2">Integritas & Digitalisasi</small>
                            <p class="text-muted small mb-2">
                                Melambangkan keteguhan profesionalisme ASN Jawa Barat, perlindungan terstruktur, serta integrasi 
                                ekosistem data digital pendampingan keluarga berisiko stunting.
                            </p>
                            <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                <small class="text-muted">RGB: 11, 59, 111</small>
                                <button type="button" class="btn btn-sm btn-link text-primary p-0 text-decoration-none fw-bold" onclick="copyColorCode('#0B3B6F')">
                                    Salin HEX
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Color 4: Maternal Rose / Kasih Ibu -->
                <div class="col-md-6 col-lg-3">
                    <div class="swatch-card">
                        <div class="swatch-header" style="background: linear-gradient(135deg, #f472b6 0%, #fda4af 100%);">
                            <span class="swatch-code" onclick="copyColorCode('#F472B6')" title="Klik untuk salin kode warna">
                                <i class="bi bi-clipboard me-1"></i> #F472B6
                            </span>
                        </div>
                        <div class="p-3">
                            <h5 class="font-heading fw-bold text-dark mb-1">Maternal Rose Pink</h5>
                            <small class="text-danger fw-bold d-block mb-2">Kasih Sayang Ibu & Anak</small>
                            <p class="text-muted small mb-2">
                                Melambangkan kehangatan maternal, perlindungan penuh kelembutan bagi ibu hamil, dan rasa aman 
                                bagi buah hati dalam dekapan keluarga.
                            </p>
                            <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                <small class="text-muted">RGB: 244, 114, 182</small>
                                <button type="button" class="btn btn-sm btn-link text-danger p-0 text-decoration-none fw-bold" onclick="copyColorCode('#F472B6')">
                                    Salin HEX
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>


    <!-- Section 4: Makna Nama & Tipografi -->
    <section class="py-5" id="makna-nama">
        <div class="container py-4">
            <div class="row align-items-center g-5">
                <div class="col-lg-5 text-center">
                    <img src="{{ asset('images/logo-sipendamping-transparent.png') }}" alt="Tipografi SIPENDAMPING" class="img-fluid" style="max-height: 280px;">
                </div>
                <div class="col-lg-7">
                    <span class="section-tag tag-green mb-2">
                        <i class="bi bi-type me-1"></i> Makna Nama & Tipografi
                    </span>
                    <h2 class="display-6 fw-bold font-heading text-dark mb-3">
                        Arti di Balik Nama "SIPENDAMPING"
                    </h2>
                    <p class="text-muted mb-4" style="line-height: 1.7;">
                        Nama <strong>SIPENDAMPING</strong> dirancang lugas, komunikatif, dan mencerminkan esensi aksi nyata:
                    </p>

                    <div class="row g-3 mb-4">
                        <div class="col-sm-6">
                            <div class="p-3 rounded-4 bg-light border">
                                <span class="badge bg-primary px-2.5 py-1 rounded-pill fw-bold mb-2">SI</span>
                                <h6 class="fw-bold text-dark mb-1">Sistem Informasi</h6>
                                <p class="text-muted small mb-0">
                                    Platform digital berbasis geolokasi dan bukti foto yang memastikan seluruh penugasan tercatat transparan.
                                </p>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="p-3 rounded-4 bg-light border">
                                <span class="badge bg-success px-2.5 py-1 rounded-pill fw-bold mb-2">PENDAMPING</span>
                                <h6 class="fw-bold text-dark mb-1">ASN Sahabat Keluarga</h6>
                                <p class="text-muted small mb-0">
                                    Aparatur yang hadir berjalan beriringan mendampingi keluarga rentan, bukan sekadar penonton di balik meja.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="p-3 rounded-4 border-start border-4 border-success bg-success bg-opacity-10">
                        <div class="fw-bold text-dark mb-1">Tagline Resmi Aplikasi:</div>
                        <div class="font-heading fst-italic text-success-emphasis fw-bold fs-5">
                            "ASN Mendampingi, Bersama Mencegah Stunting"
                        </div>
                        <small class="text-muted">Sub-judul operasional: ASN Pendamping Ibu Hamil KEK dan Balita Gizi Kurang</small>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Section 5: Nilai Inti Gerakan J-A-B-A-R -->
    <section class="py-5 bg-white border-top border-bottom" id="nilai-jabar">
        <div class="container py-4">
            <div class="text-center max-w-xl mx-auto mb-5">
                <span class="section-tag tag-green mb-2">
                    <i class="bi bi-gem me-1"></i> Nilai Pelayanan
                </span>
                <h2 class="display-6 fw-bold font-heading text-dark mb-2">
                    Prinsip Pelayanan ASN: Gerakan J-A-B-A-R
                </h2>
                <p class="text-muted mx-auto" style="max-width: 680px;">
                    Lima pilar integritas yang dipegang teguh oleh setiap ASN pendamping dalam menjalankan amanah kemanusiaan ini.
                </p>
            </div>

            <div class="row g-3">
                <!-- J -->
                <div class="col-md">
                    <div class="feature-card p-4 text-center">
                        <div class="badge bg-success text-white rounded-circle fs-3 fw-black font-heading mb-3 d-inline-flex align-items-center justify-content-center" style="width: 56px; height: 56px;">
                            J
                        </div>
                        <h5 class="fw-bold font-heading text-dark mb-2">Jemput Bola</h5>
                        <p class="text-muted small mb-0">Mendatangi langsung rumah sasaran terdekat dari domisili tinggal ASN.</p>
                    </div>
                </div>
                <!-- A -->
                <div class="col-md">
                    <div class="feature-card p-4 text-center">
                        <div class="badge bg-primary text-white rounded-circle fs-3 fw-black font-heading mb-3 d-inline-flex align-items-center justify-content-center" style="width: 56px; height: 56px;">
                            A
                        </div>
                        <h5 class="fw-bold font-heading text-dark mb-2">Akuntabel</h5>
                        <p class="text-muted small mb-0">Setiap butir telur dan kunjungan tercatat dengan foto dan koordinat GPS.</p>
                    </div>
                </div>
                <!-- B -->
                <div class="col-md">
                    <div class="feature-card p-4 text-center">
                        <div class="badge bg-warning text-dark rounded-circle fs-3 fw-black font-heading mb-3 d-inline-flex align-items-center justify-content-center" style="width: 56px; height: 56px;">
                            B
                        </div>
                        <h5 class="fw-bold font-heading text-dark mb-2">Berdampak</h5>
                        <p class="text-muted small mb-0">2 butir telur/hari meningkatkan asupan protein hewani secara terukur.</p>
                    </div>
                </div>
                <!-- A -->
                <div class="col-md">
                    <div class="feature-card p-4 text-center">
                        <div class="badge bg-danger text-white rounded-circle fs-3 fw-black font-heading mb-3 d-inline-flex align-items-center justify-content-center" style="width: 56px; height: 56px;">
                            A
                        </div>
                        <h5 class="fw-bold font-heading text-dark mb-2">Asih & Asuh</h5>
                        <p class="text-muted small mb-0">Pendekatan humanis dan penuh rasa kekeluargaan tanpa rasa malu atau stigma.</p>
                    </div>
                </div>
                <!-- R -->
                <div class="col-md">
                    <div class="feature-card p-4 text-center">
                        <div class="badge bg-info text-white rounded-circle fs-3 fw-black font-heading mb-3 d-inline-flex align-items-center justify-content-center" style="width: 56px; height: 56px;">
                            R
                        </div>
                        <h5 class="fw-bold font-heading text-dark mb-2">Responsif</h5>
                        <p class="text-muted small mb-0">Peringatan dini aktif dan rujukan sigap ke faskes Puskesmas saat ada bahaya.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Section 6: Grand Banner Quote Filosofi Keseluruhan -->
    <section class="py-5">
        <div class="container py-3">
            <div class="grand-quote-banner text-center text-lg-start">
                <i class="bi bi-quote quote-icon-bg"></i>
                <div class="row align-items-center position-relative z-1">
                    <div class="col-lg-8">
                        <span class="badge bg-warning bg-opacity-20 text-warning border border-warning border-opacity-40 px-3 py-1.5 rounded-pill fw-bold text-uppercase small mb-3">
                            <i class="bi bi-stars me-1"></i> Pesan Moral & Filosofi Keseluruhan
                        </span>
                        <blockquote class="display-6 font-heading fw-bold mb-3" style="line-height: 1.35; font-size: 1.85rem;">
                            &ldquo;Di balik setiap angka stunting ada senyum anak yang berhak atas masa depan. Melalui SIPENDAMPING, ASN Jawa Barat hadir merangkul dengan welas asih, mengawal nutrisi, dan menyalakan harapan bagi setiap ibu dan balita.&rdquo;
                        </blockquote>
                        <p class="text-white-50 mb-0 small">
                            — Komitmen Bersama Pemerintah Daerah Provinsi Jawa Barat &bull; Dinas Kesehatan
                        </p>
                    </div>
                    <div class="col-lg-4 text-center mt-4 mt-lg-0">
                        @if(Auth::check())
                            <a href="{{ route('dashboard') }}" class="btn btn-warning btn-lg rounded-pill px-4 py-3 fw-bold text-dark shadow-lg d-inline-flex align-items-center gap-2">
                                <i class="bi bi-arrow-left-circle-fill fs-5"></i>
                                <span>Kembali ke Dashboard</span>
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="btn btn-warning btn-lg rounded-pill px-4 py-3 fw-bold text-dark shadow-lg d-inline-flex align-items-center gap-2">
                                <i class="bi bi-box-arrow-in-right fs-5"></i>
                                <span>Masuk ke Sistem</span>
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="py-4 bg-white border-top">
        <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center gap-2">
                <img src="{{ asset('images/sipendamping-heart.png') }}" alt="Logo Footer" style="height: 32px;">
                <span class="font-heading fw-bold text-dark">SIPENDAMPING Jabar</span>
                <span class="text-muted small">&bull; Made with ❤️ @Dinkes Jabar 2026</span>
            </div>
            <div class="small text-muted text-center text-md-end">
                Pemerintah Daerah Provinsi Jawa Barat &bull; Versi 1.0.0
            </div>
        </div>
    </footer>

    <!-- Toast Notification for Copying Color -->
    <div id="copyToast">
        <i class="bi bi-check-circle-fill text-success fs-5"></i>
        <span id="toastMsg">Kode warna berhasil disalin ke clipboard!</span>
    </div>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Interactive Hotspot Script -->
    <script>
        const hotspotData = {
            asn: {
                badge: 'Aparatur Sipil Negara Pemprov Jabar',
                category: 'Human Core Element',
                title: 'Figur ASN Pendamping Berbusana Dinas',
                quote: '"Aparatur yang meruntuhkan sekat birokrasi, melangkah langsung ke pintu rumah warga dengan senyuman dan kepedulian sejati."',
                description: 'Figur wanita ASN dengan seragam dinas harian (PDH Khaki khas Pemprov Jabar) dan papan catatan mencerminkan kehadiran negara yang mengayomi. ASN bukan hanya perencana di balik meja, tetapi terjun menjadi sahabat keluarga binaan, memastikan bantuan nutrisi tepat sasaran dan memberikan rasa aman bagi keluarga prasejahtera.',
                action: 'Kunjungan Rumah & Pengantaran Telur',
                metric: 'Kepatuhan Telur > 90% & Daftar Tilik Lengkap'
            },
            bumil: {
                badge: 'Kelompok Sasaran Prioritas 1.000 HPK',
                category: 'Maternal Care',
                title: 'Figur Ibu Hamil Bergaun Lembut',
                quote: '"Menjaga kehamilan adalah merawat benih masa depan. Dari rahim ibu yang sehat lahir generasi penerus yang kuat."',
                description: 'Ibu hamil yang mendekap penuh kasih kandungannya melambangkan masa emas 1.000 Hari Pertama Kehidupan. Pendampingan difokuskan pada pencegahan Kurang Energi Kronis (KEK), pengukuran LiLA berkala, pencegahan anemia, dan pemenuhan Tablet Tambah Darah (TTD).',
                action: 'Pemantauan LiLA, BB, TTD & Skrining ANC',
                metric: 'LiLA Normal (≥ 23,5 cm) & Bayi Lahir Cukup Bulan'
            },
            balita: {
                badge: 'Tunas Generasi Bebas Stunting',
                category: 'Child Growth & Development',
                title: 'Figur Balita Ceria yang Tersenyum',
                quote: '"Setiap senyuman anak adalah komitmen kita untuk memastikan mereka tidak kehilangan hak tumbuh kembangnya."',
                description: 'Anak balita yang memeluk ibunya dengan riang melambangkan optimisme hasil intervensi. Pemberian 2 butir telur per hari kaya asam amino esensial dan protein hewani yang langsung mendorong kenaikan kurva berat badan dan tinggi badan balita gizi kurang.',
                action: 'Intervensi Protein Hewani & Digital KMS',
                metric: 'Kenaikan Z-Score BB/TB & Balita Lulus Gizi Kurang'
            },
            hati: {
                badge: 'Filsafat Luhur Jawa Barat',
                category: 'Geometric Anatomy',
                title: 'Siluet Tangan Merangkul & Bentuk Hati',
                quote: '"Silih Asih, Silih Asah, Silih Asuh — Rangkulan tulus yang memastikan tak ada keluarga yang terabaikan."',
                description: 'Lengkungan tangan toska yang membentuk siluet hati merangkum ibu, anak, dan ASN dalam satu dekapan harmonis. Ini melambangkan perlindungan terpadu lintas sektor (pemerintah, tenaga medis, dan masyarakat) yang saling menopang dan menguatkan.',
                action: 'Pendampingan Berkelanjutan Tanpa Stigma',
                metric: 'Cakupan Dampingan 100% Wilayah Binaan'
            },
            tunas: {
                badge: 'Simbol Kehidupan & Kesuburan',
                category: 'Botanical Growth Symbol',
                title: 'Tunas Daun Hijau Bertumbuh',
                quote: '"Seperti tunas muda yang disiram air bersih, nutrisi yang tepat menyuburkan harapan baru bagi Jawa Barat."',
                description: 'Dua helai daun hijau melengkung menyimbolkan asupan nutrisi yang sehat, kesegaran pangan hewani, dan vitalitas pertumbuhan biologis anak agar bertumbuh dengan postur ideal, cerdas, dan tangguh.',
                action: 'Edukasi Pola Makan Bergizi Seimbang',
                metric: 'Pencegahan Gagal Tumbuh & Infeksi Berulang'
            },
            tipografi: {
                badge: 'Sistem Informasi Berbasis Bukti',
                category: 'Digital System & Typography',
                title: 'Aksen Tunas pada Huruf "I" SIPENDAMPING',
                quote: '"Digitalisasi data yang akuntabel, memetakan setiap aksi pendampingan berbasis bukti foto dan geolokasi."',
                description: 'Huruf "I" pada SIPENDAMPING yang dimahkotai tunas daun kecil melambangkan bahwa huruf "I" adalah "Integritas", "Intervensi", dan "Inovasi". Sistem ini bukan sekadar arsip, melainkan pendorong keputusan taktis bagi pimpinan daerah.',
                action: 'Validasi Data Realtime & Jejak Audit Sistem',
                metric: 'Akurasi Koordinat GPS & Verifikasi Bukti Foto'
            }
        };

        function selectHotspot(key) {
            const data = hotspotData[key];
            if (!data) return;

            // Update Pins
            document.querySelectorAll('.hotspot-pin').forEach(pin => pin.classList.remove('active'));
            const activePin = document.getElementById('pin-' + key);
            if (activePin) activePin.classList.add('active');

            // Update Tabs
            document.querySelectorAll('[id^="tab-"]').forEach(btn => btn.classList.remove('active'));
            const activeTab = document.getElementById('tab-' + key);
            if (activeTab) activeTab.classList.add('active');

            // Update Content with gentle fade
            const contentBox = document.getElementById('inspectorContent');
            contentBox.style.opacity = '0.3';
            contentBox.style.transform = 'translateY(6px)';
            contentBox.style.transition = 'all 0.2s ease';

            setTimeout(() => {
                document.getElementById('inspectorBadge').textContent = data.badge;
                document.getElementById('inspectorCategory').textContent = '• ' + data.category;
                document.getElementById('inspectorTitle').textContent = data.title;
                document.getElementById('inspectorQuote').textContent = data.quote;
                document.getElementById('inspectorDescription').textContent = data.description;
                document.getElementById('inspectorAction').textContent = data.action;
                document.getElementById('inspectorMetric').textContent = data.metric;

                contentBox.style.opacity = '1';
                contentBox.style.transform = 'translateY(0)';
            }, 180);
        }

        // Switcher Showcase Logo Hero
        function switchShowcaseLogo(type) {
            const img = document.getElementById('showcaseLogoImg');
            const title = document.getElementById('showcaseLogoTitle');
            const subtitle = document.getElementById('showcaseLogoSubtitle');
            const btnHoriz = document.getElementById('btn-showcase-horiz');
            const btnBadge = document.getElementById('btn-showcase-badge');

            if (type === 'horizontal') {
                img.style.opacity = '0';
                setTimeout(() => {
                    img.src = '{{ asset('images/logo-sipendamping-horizontal.png') }}';
                    title.textContent = 'SIPENDAMPING (Horizontal Lockup)';
                    subtitle.textContent = 'Identitas Utama Kop Surat, Spanduk, dan Publikasi Resmi';
                    img.style.opacity = '1';
                }, 150);
                btnHoriz.className = 'btn btn-sm btn-light rounded-pill px-3 py-1 fw-bold text-dark shadow-sm';
                btnBadge.className = 'btn btn-sm text-white rounded-pill px-3 py-1 fw-medium';
            } else {
                img.style.opacity = '0';
                setTimeout(() => {
                    img.src = '{{ asset('images/logo-sipendamping-transparent.png') }}';
                    title.textContent = 'SIPENDAMPING (Emblem Bulat Transparan)';
                    subtitle.textContent = 'Badge Identitas Digital & Pin Penghargaan Pendampingan';
                    img.style.opacity = '1';
                }, 150);
                btnBadge.className = 'btn btn-sm btn-light rounded-pill px-3 py-1 fw-bold text-dark shadow-sm';
                btnHoriz.className = 'btn btn-sm text-white rounded-pill px-3 py-1 fw-medium';
            }
        }

        // Color Copy Tool
        function copyColorCode(code) {
            navigator.clipboard.writeText(code).then(() => {
                showToast('Kode warna ' + code + ' berhasil disalin ke clipboard!');
            }).catch(() => {
                showToast('Salin kode: ' + code);
            });
        }

        function showToast(msg) {
            const toast = document.getElementById('copyToast');
            const toastMsg = document.getElementById('toastMsg');
            toastMsg.textContent = msg;
            toast.classList.add('show');
            setTimeout(() => {
                toast.classList.remove('show');
            }, 2600);
        }
    </script>
</body>
</html>
