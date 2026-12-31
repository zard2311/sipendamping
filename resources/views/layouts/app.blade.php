<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'SIPENDAMPING - ASN Mendampingi, Bersama Mencegah Stunting')</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Google Fonts Inter & Outfit -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --kinerja-green: #10b981;
            --kinerja-green-dark: #059669;
            --kinerja-green-light: #ecfdf5;
            --kinerja-blue: #0284c7;
            --kinerja-yellow: #f59e0b;
            --sidebar-width: 260px;
            --bg-light: #f8fafc;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-light);
            color: #1e293b;
        }

        h1, h2, h3, h4, .brand-font {
            font-family: 'Outfit', sans-serif;
        }

        /* Sidebar Styling (Kinerja Jabar Clean White Style) */
        .sidebar {
            width: var(--sidebar-width);
            height: 100vh;
            background: #ffffff;
            color: #334155;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1000;
            border-right: 1px solid #eef2f6;
            box-shadow: 2px 0 12px rgba(0, 0, 0, 0.02);
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .sidebar-brand {
            padding: 1.25rem 1.25rem;
            border-bottom: 1px solid #f1f5f9;
            background: #ffffff;
            flex-shrink: 0;
        }

        .sidebar-nav {
            padding: 0.85rem 0.25rem 2rem;
            flex: 1 1 auto;
            overflow-y: auto;
            overflow-x: hidden;
            scrollbar-width: thin;
            scrollbar-color: #cbd5e1 transparent;
        }

        .sidebar-nav::-webkit-scrollbar {
            width: 6px;
        }

        .sidebar-nav::-webkit-scrollbar-thumb {
            background-color: #cbd5e1;
            border-radius: 6px;
        }

        .sidebar-nav .nav-link {
            color: #475569;
            padding: 0.65rem 1rem;
            margin: 0.2rem 0.75rem;
            display: flex;
            align-items: center;
            font-weight: 500;
            font-size: 0.875rem;
            border-radius: 10px;
            transition: all 0.2s ease;
            border-left: none;
        }

        .sidebar-nav .nav-link i {
            font-size: 1.15rem;
            margin-right: 0.85rem;
            color: #64748b;
            transition: color 0.2s ease;
        }

        .sidebar-nav .nav-link:hover {
            color: #0f172a;
            background-color: #f8fafc;
        }

        .sidebar-nav .nav-link:hover i {
            color: #0f172a;
        }

        /* Active Menu Item (Solid Green Pill Kinerja Jabar) */
        .sidebar-nav .nav-link.active {
            color: #ffffff !important;
            background-color: var(--kinerja-green) !important;
            box-shadow: 0 4px 14px rgba(16, 185, 129, 0.3);
            font-weight: 600;
        }

        .sidebar-nav .nav-link.active i {
            color: #ffffff !important;
        }

        /* Nav Pills umum di halaman konten */
        .nav-pills .nav-link {
            color: #1e293b !important;
            font-weight: 600;
            border-left: none !important;
        }

        .nav-pills .nav-link:hover:not(.active) {
            color: var(--kinerja-green-dark) !important;
            background-color: var(--kinerja-green-light) !important;
        }

        .nav-pills .nav-link.active {
            color: #ffffff !important;
            background-color: var(--kinerja-green) !important;
        }

        .nav-section-title {
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #94a3b8;
            padding: 0.85rem 1.5rem 0.35rem;
            font-weight: 700;
        }

        /* Content Area */
        .main-wrapper {
            margin-left: var(--sidebar-width);
            width: calc(100% - var(--sidebar-width));
            min-width: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .top-navbar {
            background: #ffffff;
            border-bottom: 1px solid #eef2f6;
            padding: 0.75rem 2rem;
            position: sticky;
            top: 0;
            z-index: 999;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.02);
        }

        .user-profile-capsule {
            background: #ffffff;
            border: 1px solid #eef2f6;
            transition: all 0.2s ease;
            text-decoration: none;
        }

        .user-profile-capsule:hover {
            background: #f8fafc;
            border-color: #cbd5e1;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        }

        .user-avatar-circle {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: #ffffff;
            font-weight: 700;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 8px rgba(16, 185, 129, 0.3);
            border: 2px solid #ffffff;
            flex-shrink: 0;
        }

        .content-body {
            padding: 1.75rem 2.25rem;
            flex-grow: 1;
            min-width: 0;
            max-width: 100%;
            overflow-x: hidden;
        }

        /* Modern Card Styling */
        .card-custom {
            border: none;
            border-radius: 12px;
            background: #ffffff;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .card-custom:hover {
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.06);
        }

        /* Badges */
        .badge-normal {
            background-color: #d1fae5;
            color: #065f46;
            font-weight: 600;
        }

        .badge-warning-custom {
            background-color: #fef3c7;
            color: #92400e;
            font-weight: 600;
        }

        .badge-danger-custom {
            background-color: #fee2e2;
            color: #991b1b;
            font-weight: 600;
        }

        /* Responsive & Collapsed Sidebar */
        body.sidebar-collapsed .sidebar {
            transform: translateX(-100%);
        }
        body.sidebar-collapsed .main-wrapper {
            margin-left: 0;
            width: 100%;
        }

        @media (max-width: 991.98px) {
            .sidebar {
                transform: translateX(-100%);
                z-index: 1050;
            }
            body.sidebar-collapsed .sidebar {
                transform: translateX(0);
            }
            .main-wrapper {
                margin-left: 0;
                width: 100%;
            }
            .content-body {
                padding: 1.25rem 1rem;
            }
        }
    </style>
    @stack('styles')
</head>
<body>

    <!-- Sidebar Navigation -->
    <aside class="sidebar">
        <div class="sidebar-brand d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2.5">
                <img src="{{ asset('images/logo-sipendamping-emblem.png') }}" alt="Emblem SIPENDAMPING" style="width: 38px; height: 38px; object-fit: contain; border-radius: 8px;" class="shadow-sm">
                <div>
                    <div class="fw-bold brand-font text-dark" style="font-size: 1.05rem; letter-spacing: -0.2px; line-height: 1.15;">SIPENDAMPING</div>
                    <div class="d-flex align-items-center gap-1.5 mt-0.5">
                        <span class="badge px-1.5 py-0.5 rounded-1 text-white fw-bold" style="background: var(--kinerja-green); font-size: 0.625rem; letter-spacing: 0.4px;">KINERJA JABAR</span>
                        <div class="d-inline-flex gap-0.5">
                            <span style="width: 3.5px; height: 9px; background: #00a3e0; border-radius: 2px;" title="Jabar Juara Cyan"></span>
                            <span style="width: 3.5px; height: 9px; background: #10b981; border-radius: 2px;" title="Jabar Juara Green"></span>
                            <span style="width: 3.5px; height: 9px; background: #ffc107; border-radius: 2px;" title="Jabar Juara Yellow"></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <nav class="sidebar-nav">
            @if(Auth::user()->isJpt())
                <div class="nav-section-title">Pimpinan OPD</div>
                <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <i class="bi bi-building"></i> Dashboard Monitoring Dinas
                </a>
                <a href="{{ route('allocations.index') }}" class="nav-link {{ request()->routeIs('allocations.*') ? 'active' : '' }}">
                    <i class="bi bi-file-earmark-bar-graph-fill"></i> Report ASN Pendamping
                </a>
                <a href="{{ route('interventions.index') }}" class="nav-link {{ request()->routeIs('interventions.index') ? 'active' : '' }}">
                    <i class="bi bi-egg-fried"></i> Rekap Telur Dinas
                </a>

                <div class="nav-section-title">Pendampingan Saya (JPT)</div>
                <a href="{{ route('allocations.index', ['tab' => 'mandiri']) }}" class="nav-link {{ request()->fullUrlIs('*tab=mandiri*') ? 'active' : '' }}">
                    <i class="bi bi-person-plus-fill text-warning"></i> Pilih Sasaran Mandiri JPT
                </a>
                <a href="{{ route('targets.index') }}" class="nav-link {{ request()->routeIs('targets.*') && !request()->fullUrlIs('*tab=mandiri*') ? 'active' : '' }}">
                    <i class="bi bi-house-heart-fill"></i> Data Semua Sasaran
                </a>
                <a href="{{ route('eggs.index') }}" class="nav-link {{ request()->routeIs('eggs.*') ? 'active' : '' }}">
                    <i class="bi bi-egg-fried text-warning"></i> Distribusi Telur
                </a>
                <a href="{{ route('visits.index') }}" class="nav-link {{ request()->routeIs('visits.*') ? 'active' : '' }}">
                    <i class="bi bi-house-door-fill text-success"></i> Kunjungan Rumah
                </a>

                <div class="nav-section-title">Informasi & Panduan</div>
                <a href="{{ route('interventions.screening') }}" class="nav-link {{ request()->routeIs('interventions.screening') ? 'active' : '' }}">
                    <i class="bi bi-person-heart"></i> Peran ASN Pendamping
                </a>
                <a href="{{ route('panduan.pendampingan') }}" class="nav-link {{ request()->routeIs('panduan.pendampingan') ? 'active' : '' }}">
                    <i class="bi bi-diagram-3-fill text-success"></i> Alur & Panduan ASN
                </a>
                <a href="{{ route('filosofi.logo') }}" class="nav-link {{ request()->routeIs('filosofi.logo') ? 'active' : '' }}">
                    <i class="bi bi-shield-heart-fill text-warning"></i> Filosofi Logo
                </a>
            @elseif(Auth::user()->isAsnPendamping())
                <div class="nav-section-title">Menu Utama</div>
                <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <i class="bi bi-grid-1x2-fill"></i> Dashboard
                </a>

                <div class="nav-section-title">Pendampingan Saya</div>
                <a href="{{ route('allocations.index') }}" class="nav-link {{ request()->routeIs('allocations.*') ? 'active' : '' }}">
                    <i class="bi bi-geo-alt-fill text-warning"></i> Pilih Sasaran Dampingan
                </a>
                <a href="{{ route('eggs.index') }}" class="nav-link {{ request()->routeIs('eggs.*') ? 'active' : '' }}">
                    <i class="bi bi-egg-fried text-warning"></i> Distribusi Telur
                </a>
                <a href="{{ route('visits.index') }}" class="nav-link {{ request()->routeIs('visits.*') ? 'active' : '' }}">
                    <i class="bi bi-house-door-fill text-success"></i> Kunjungan Rumah
                </a>

                <div class="nav-section-title">Informasi & Panduan</div>
                <a href="{{ route('interventions.screening') }}" class="nav-link {{ request()->routeIs('interventions.screening') ? 'active' : '' }}">
                    <i class="bi bi-person-heart"></i> Peran ASN Pendamping
                </a>
                <a href="{{ route('panduan.pendampingan') }}" class="nav-link {{ request()->routeIs('panduan.pendampingan') ? 'active' : '' }}">
                    <i class="bi bi-diagram-3-fill text-success"></i> Alur & Panduan ASN
                </a>
                <a href="{{ route('filosofi.logo') }}" class="nav-link {{ request()->routeIs('filosofi.logo') ? 'active' : '' }}">
                    <i class="bi bi-shield-heart-fill text-warning"></i> Filosofi Logo
                </a>
            @elseif(Auth::user()->isPuskesmas())


                <div class="nav-section-title">Wilayah Kerja Puskesmas</div>
                <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <i class="bi bi-hospital-fill text-info"></i> Dashboard Wilayah
                </a>
                <a href="{{ route('targets.index') }}" class="nav-link {{ request()->routeIs('targets.*') ? 'active' : '' }}">
                    <i class="bi bi-people-fill text-warning"></i> Data Sasaran Wilayah
                </a>
                <a href="{{ route('interventions.index') }}" class="nav-link {{ request()->routeIs('interventions.index') ? 'active' : '' }}">
                    <i class="bi bi-egg-fried text-success"></i> Monitoring Telur ASN
                </a>
            @else
                <div class="nav-section-title">Menu Utama</div>
                <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <i class="bi bi-grid-1x2-fill"></i> Dashboard
                </a>
                <a href="{{ route('targets.index') }}" class="nav-link {{ request()->routeIs('targets.*') ? 'active' : '' }}">
                    <i class="bi bi-house-heart-fill"></i> Data Keluarga & Sasaran
                </a>
                <a href="{{ route('interventions.screening') }}" class="nav-link {{ request()->routeIs('interventions.screening') ? 'active' : '' }}">
                    <i class="bi bi-person-heart"></i> Peran ASN Pendamping
                </a>
                <a href="{{ route('interventions.index') }}" class="nav-link {{ request()->routeIs('interventions.index') ? 'active' : '' }}">
                    <i class="bi bi-egg-fried"></i> Rekap Telur ASN
                </a>
                <a href="{{ route('allocations.index') }}" class="nav-link {{ request()->routeIs('allocations.*') ? 'active' : '' }}">
                    <i class="bi bi-file-earmark-bar-graph-fill"></i> Report ASN Pendamping
                </a>
            @endif

            @if(Auth::user()->isPimpinan() && !Auth::user()->isJpt())
                <div class="nav-section-title">Monitoring Pimpinan</div>
                <a href="#" class="nav-link"><i class="bi bi-pie-chart-fill"></i> Capaian OPD</a>
                <a href="#" class="nav-link"><i class="bi bi-map-fill"></i> Peta Sebaran Stunting</a>
                <a href="#" class="nav-link"><i class="bi bi-person-lines-fill"></i> Kepatuhan ASN</a>
                <a href="#" class="nav-link"><i class="bi bi-file-earmark-pdf-fill"></i> Laporan Eksekutif</a>
            @endif

            @if(Auth::user()->isPetugasKesehatan())
                <div class="nav-section-title">Pelayanan Kesehatan</div>
                <a href="#" class="nav-link"><i class="bi bi-clipboard2-pulse-fill"></i> Validasi Medis</a>
                <a href="#" class="nav-link"><i class="bi bi-heart-pulse-fill"></i> Bumil KEK & Anemia</a>
                <a href="#" class="nav-link"><i class="bi bi-hospital-fill"></i> Rujukan Faskes</a>
            @endif

            @if(Auth::user()->isSuperAdmin() || Auth::user()->isAdminProgram())
                <div class="nav-section-title">Administrasi & Master</div>
                @if(Auth::user()->isSuperAdmin() || Auth::user()->isSekda())
                    <a href="{{ route('jpt.monitoring.index') }}" class="nav-link {{ request()->routeIs('jpt.monitoring.*') ? 'active' : '' }}"><i class="bi bi-building-check"></i> Pemantauan Seluruh JPT</a>
                @endif
                <a href="{{ route('opd.monitoring.index') }}" class="nav-link {{ request()->routeIs('opd.monitoring.*') ? 'active' : '' }}"><i class="bi bi-diagram-3-fill"></i> Pemantauan Capaian OPD</a>
                <a href="{{ route('admin.users.index') }}" class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}"><i class="bi bi-people-fill"></i> Kelola User & Password</a>
                <a href="{{ route('admin.asn.index') }}" class="nav-link {{ request()->routeIs('admin.asn.*') ? 'active' : '' }}"><i class="bi bi-person-badge-fill"></i> Kelola ASN & Kuota</a>
                <a href="{{ route('admin.parameter.index') }}" class="nav-link {{ request()->routeIs('admin.parameter.*') ? 'active' : '' }}"><i class="bi bi-sliders"></i> Master Parameter</a>
                <a href="{{ route('admin.import.index') }}" class="nav-link {{ request()->routeIs('admin.import.*') ? 'active' : '' }}"><i class="bi bi-file-earmark-spreadsheet-fill"></i> Import Data Excel</a>
                <a href="{{ route('admin.audit.index') }}" class="nav-link {{ request()->routeIs('admin.audit.*') ? 'active' : '' }}"><i class="bi bi-journal-text"></i> Audit Trail</a>
            @elseif(Auth::user()->isSekda())
                <div class="nav-section-title">Pemantauan Eksekutif</div>
                <a href="{{ route('jpt.monitoring.index') }}" class="nav-link {{ request()->routeIs('jpt.monitoring.*') ? 'active' : '' }}"><i class="bi bi-building-check"></i> Pemantauan Seluruh JPT</a>
                <a href="{{ route('opd.monitoring.index') }}" class="nav-link {{ request()->routeIs('opd.monitoring.*') ? 'active' : '' }}"><i class="bi bi-diagram-3-fill"></i> Pemantauan Capaian OPD</a>
            @endif

            @if(Auth::user()->asnProfile)
                <a href="{{ route('reports.asn.index') }}" class="nav-link {{ request()->routeIs('reports.asn.*') ? 'active' : '' }}"><i class="bi bi-file-earmark-text-fill text-primary"></i> Report Summary</a>
            @endif

            <div class="nav-section-title">Informasi & Panduan</div>
            @if(!Auth::user()->isAsnPendamping() && !Auth::user()->isJpt())
                <a href="{{ route('panduan.pendampingan') }}" class="nav-link {{ request()->routeIs('panduan.pendampingan') ? 'active' : '' }}">
                    <i class="bi bi-diagram-3-fill text-success"></i> Alur & Panduan ASN
                </a>
                <a href="{{ route('filosofi.logo') }}" class="nav-link {{ request()->routeIs('filosofi.logo') ? 'active' : '' }}">
                    <i class="bi bi-shield-heart-fill text-warning"></i> Filosofi Logo
                </a>
            @endif
            <a href="{{ route('faq.index') }}" class="nav-link {{ request()->routeIs('faq.*') ? 'active' : '' }}">
                <i class="bi bi-question-circle-fill text-info"></i> FAQ &amp; Bantuan
            </a>
        </nav>


    </aside>

    <!-- Main Content Area -->
    <div class="main-wrapper">
        <!-- Top Navbar (Gaya Kinerja Jabar) -->
        <header class="top-navbar d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="btn btn-sm btn-light border text-secondary px-2 py-1 rounded-2 shadow-none" id="sidebarToggle" title="Buka/Tutup Sidebar">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div class="d-flex align-items-center text-secondary small fw-medium">
                    <span class="badge bg-light text-dark border me-2.5 fw-semibold px-2 py-1" style="font-size: 0.775rem;">{{ date('Y') }}</span>
                    <span class="text-muted d-none d-md-inline me-1.5"><i class="bi bi-calendar3 me-1"></i></span>
                    <span id="live-date-time" class="text-secondary fw-medium" style="font-size: 0.825rem;">
                        {{ \Carbon\Carbon::now()->isoFormat('dddd, D MMMM Y') }} pukul <span id="live-clock">{{ \Carbon\Carbon::now()->format('H.i.s') }}</span>
                    </span>
                </div>
            </div>

            <div class="d-flex align-items-center gap-3">
                <!-- Notification Bell Kinerja Jabar -->
                <div class="position-relative">
                    <button type="button" class="btn btn-light rounded-circle p-2 text-secondary border-0 shadow-none position-relative" style="width: 38px; height: 38px;" title="Notifikasi Sistem">
                        <i class="bi bi-bell-fill fs-6"></i>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger border border-light" style="font-size: 0.625rem;">0</span>
                    </button>
                </div>

                <div class="vr my-1 text-secondary opacity-25" style="height: 26px;"></div>

                <!-- User Profile Block Kinerja Jabar -->
                <div class="dropdown">
                    <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle text-dark p-1 rounded-3" id="userMenuDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                        <div class="text-end me-2.5 d-none d-sm-block">
                            <div class="fw-bold text-dark text-truncate" style="max-width: 420px; font-size: 0.85rem; line-height: 1.25;" title="{{ Auth::user()->name }}">
                                {{ Auth::user()->name }}
                            </div>
                            <div class="text-muted text-uppercase text-truncate mt-0.5" style="font-size: 0.675rem; letter-spacing: 0.3px; max-width: 420px;">
                                @if(Auth::user()->isPuskesmas())
                                    <span class="text-info fw-semibold">{{ Auth::user()->puskesmas_name ?? 'PUSKESMAS' }}</span>
                                @elseif(Auth::user()->asnProfile && Auth::user()->asnProfile->jabatan)
                                    {{ Auth::user()->asnProfile->jabatan->name }}
                                @else
                                    {{ str_replace('_', ' ', Auth::user()->role) }}
                                @endif
                            </div>
                        </div>
                        <div class="user-avatar-circle">
                            {{ strtoupper(substr(Auth::user()->name, 0, 2)) }}
                        </div>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-2 py-2" aria-labelledby="userMenuDropdown" style="min-width: 240px; border-radius: 12px;">

                        <li class="px-3 py-2 border-bottom">
                            <div class="fw-bold text-dark small">{{ Auth::user()->name }}</div>
                            <div class="text-muted text-xs text-truncate" style="font-size: 0.72rem;">{{ Auth::user()->email }}</div>
                        </li>
                        <li>
                            <a class="dropdown-item py-2 small d-flex align-items-center gap-2" href="{{ route('profile.index') }}">
                                <i class="bi bi-person-gear text-secondary"></i> Profil & Domisili
                            </a>
                        </li>
                        <li><hr class="dropdown-divider my-1"></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}" class="m-0">
                                @csrf
                                <button type="submit" class="dropdown-item py-2 small d-flex align-items-center gap-2 text-danger">
                                    <i class="bi bi-box-arrow-right"></i> Keluar
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <!-- Page Content -->
        <main class="content-body">
            @if(Auth::user()->isAsnPendamping() && (!Auth::user()->asnProfile || !Auth::user()->asnProfile->village_id))
                <div class="alert alert-warning alert-dismissible fade show border-0 shadow-sm d-flex justify-content-between align-items-center mb-4 p-3 rounded-3" role="alert">
                    <div class="d-flex align-items-center">
                        <i class="bi bi-geo-alt-fill fs-3 text-warning me-3"></i>
                        <div>
                            <strong class="d-block text-dark">📍 Lengkapi Wilayah Domisili Tinggal Anda!</strong>
                            <span class="small text-muted">Data Desa & Kecamatan Anda belum terpetakan. Lengkapi alamat domisili agar sistem dapat menyuguhkan balita dan ibu hamil terdekat dari rumah Anda.</span>
                        </div>
                    </div>
                    <a href="{{ route('profile.index') }}" class="btn btn-warning btn-sm rounded-pill px-3 fw-bold text-dark text-nowrap">
                        <i class="bi bi-pencil-square me-1"></i> Lengkapi Sekarang
                    </a>
                </div>
            @endif
            @if(session('status'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i> {{ session('status') }}
                    <button type="button" data-bs-dismiss="alert" class="btn-close" aria-label="Close"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}
                    <button type="button" data-bs-dismiss="alert" class="btn-close" aria-label="Close"></button>
                </div>
            @endif

            @if(session('warning'))
                <div class="alert alert-warning alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-circle-fill me-2"></i> {{ session('warning') }}
                    <button type="button" data-bs-dismiss="alert" class="btn-close" aria-label="Close"></button>
                </div>
            @endif

            @if(session('info'))
                <div class="alert alert-info alert-dismissible fade show" role="alert">
                    <i class="bi bi-info-circle-fill me-2"></i> {{ session('info') }}
                    <button type="button" data-bs-dismiss="alert" class="btn-close" aria-label="Close"></button>
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <div class="fw-bold mb-1"><i class="bi bi-exclamation-octagon-fill me-2"></i> Data belum tersimpan. Mohon periksa input berikut:</div>
                    <ul class="mb-0 small ps-3">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" data-bs-dismiss="alert" class="btn-close" aria-label="Close"></button>
                </div>
            @endif

            @yield('content')
        </main>

        <!-- Footer -->
        <footer class="py-3 px-4 text-center text-muted bg-white border-top small">
            Made With <span class="text-danger">❤️</span> @Dinkes Jabar 2026 — <strong>SIPENDAMPING</strong> (ASN Mendampingi, Bersama Mencegah Stunting)
        </footer>
    </div>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Live Clock Jam Jawa Barat
        function updateLiveClock() {
            const clockEl = document.getElementById('live-clock');
            if (!clockEl) return;
            const now = new Date();
            const h = String(now.getHours()).padStart(2, '0');
            const m = String(now.getMinutes()).padStart(2, '0');
            const s = String(now.getSeconds()).padStart(2, '0');
            clockEl.textContent = `${h}.${m}.${s}`;
        }
        setInterval(updateLiveClock, 1000);

        // Responsive Sidebar Toggle
        const sidebarToggle = document.getElementById('sidebarToggle');
        if (sidebarToggle) {
            sidebarToggle.addEventListener('click', function() {
                document.body.classList.toggle('sidebar-collapsed');
            });
        }

        // Kompresi foto otomatis di browser untuk semua input foto bukti (telur & kunjungan)
        // agar foto kamera HP berukuran besar tetap lancar diunggah meskipun batas server PHP rendah.
        (function () {
            const TARGET_MAX_BYTES = 1400 * 1024; // ~1.4 MB (aman di bawah batas PHP 2M)
            const MAX_DIMENSION_PASS1 = 1600;
            const MAX_DIMENSION_PASS2 = 1200;

            function formatMb(bytes) {
                return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
            }

            function getStatusEl(input) {
                let el = input.parentElement?.querySelector('.js-compress-status');
                if (!el) {
                    el = document.createElement('small');
                    el.className = 'js-compress-status d-block mt-1';
                    el.style.fontSize = '0.74rem';
                    input.insertAdjacentElement('afterend', el);
                }
                return el;
            }

            function canvasToBlob(canvas, type, quality) {
                return new Promise(function (resolve) {
                    canvas.toBlob(resolve, type, quality);
                });
            }

            function loadImage(file) {
                return new Promise(function (resolve, reject) {
                    const url = URL.createObjectURL(file);
                    const img = new Image();
                    img.onload = function () {
                        URL.revokeObjectURL(url);
                        resolve(img);
                    };
                    img.onerror = function (err) {
                        URL.revokeObjectURL(url);
                        reject(err);
                    };
                    img.src = url;
                });
            }

            async function compressImageFile(file) {
                const img = await loadImage(file);
                const passes = [
                    { maxDim: MAX_DIMENSION_PASS1, quality: 0.80 },
                    { maxDim: MAX_DIMENSION_PASS2, quality: 0.68 },
                    { maxDim: 1024, quality: 0.60 },
                ];

                let blob = null;
                for (const pass of passes) {
                    let width = img.naturalWidth || img.width;
                    let height = img.naturalHeight || img.height;
                    if (width > pass.maxDim || height > pass.maxDim) {
                        const ratio = Math.min(pass.maxDim / width, pass.maxDim / height);
                        width = Math.max(1, Math.round(width * ratio));
                        height = Math.max(1, Math.round(height * ratio));
                    }

                    const canvas = document.createElement('canvas');
                    canvas.width = width;
                    canvas.height = height;
                    const ctx = canvas.getContext('2d');
                    if (!ctx) return null;
                    ctx.fillStyle = '#ffffff';
                    ctx.fillRect(0, 0, width, height);
                    ctx.drawImage(img, 0, 0, width, height);

                    blob = await canvasToBlob(canvas, 'image/jpeg', pass.quality);
                    if (blob && blob.size <= TARGET_MAX_BYTES) {
                        break;
                    }
                }

                if (!blob) return null;
                const safeBase = (file.name || 'foto_bukti').replace(/\.[^/.]+$/, '');
                return new File([blob], safeBase + '.jpg', {
                    type: 'image/jpeg',
                    lastModified: Date.now(),
                });
            }

            document.addEventListener('change', async function (event) {
                const input = event.target;
                if (!input || input.tagName !== 'INPUT' || input.type !== 'file') return;
                if (input.name !== 'proof_photo' && input.name !== 'photo') return;

                const file = input.files && input.files[0];
                const statusEl = getStatusEl(input);
                if (!file) {
                    statusEl.textContent = '';
                    return;
                }

                if (!file.type || !file.type.startsWith('image/')) {
                    statusEl.className = 'js-compress-status d-block mt-1 text-danger';
                    statusEl.textContent = 'Format file harus berupa gambar JPG, PNG, atau WebP.';
                    return;
                }

                if (file.size <= TARGET_MAX_BYTES) {
                    statusEl.className = 'js-compress-status d-block mt-1 text-success';
                    statusEl.textContent = '✓ Ukuran foto aman (' + formatMb(file.size) + '), siap diunggah.';
                    return;
                }

                if (typeof DataTransfer === 'undefined' || !document.createElement('canvas').toBlob) {
                    return;
                }

                const form = input.closest('form');
                const submitBtn = form ? form.querySelector('button[type="submit"]') : null;
                const prevDisabled = submitBtn ? submitBtn.disabled : false;
                if (submitBtn) submitBtn.disabled = true;

                statusEl.className = 'js-compress-status d-block mt-1 text-primary';
                statusEl.textContent = '⏳ Mengoptimalkan ukuran foto (' + formatMb(file.size) + ') agar cepat diunggah...';

                try {
                    const compressed = await compressImageFile(file);
                    if (compressed && compressed.size < file.size) {
                        const dt = new DataTransfer();
                        dt.items.add(compressed);
                        input.files = dt.files;

                        if (compressed.size > 5 * 1024 * 1024) {
                            statusEl.className = 'js-compress-status d-block mt-1 text-danger';
                            statusEl.textContent = '⚠ Foto masih melebihi 5 MB setelah kompresi (' + formatMb(compressed.size) + '). Pilih foto lain.';
                        } else {
                            statusEl.className = 'js-compress-status d-block mt-1 text-success';
                            statusEl.textContent = '✓ Foto otomatis dioptimalkan: ' + formatMb(file.size) + ' → ' + formatMb(compressed.size) + ' (siap diunggah).';
                        }
                    } else {
                        statusEl.className = 'js-compress-status d-block mt-1 text-warning';
                        statusEl.textContent = 'Ukuran foto asli ' + formatMb(file.size) + '. Pastikan ukuran tidak melebihi batas server.';
                    }
                } catch (err) {
                    statusEl.className = 'js-compress-status d-block mt-1 text-warning';
                    statusEl.textContent = 'Gagal mengompresi otomatis (' + formatMb(file.size) + '). Coba pilih foto JPG/PNG yang lebih kecil.';
                } finally {
                    if (submitBtn) submitBtn.disabled = prevDisabled;
                }
            });
        })();
    </script>
    @stack('scripts')
</body>
</html>
