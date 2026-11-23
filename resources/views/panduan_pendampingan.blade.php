@extends('layouts.app')

@section('title', 'Alur & Panduan Siklus Pendampingan ASN – SIPENDAMPING')

@section('content')
<div class="container-fluid px-0 px-md-3">
    <!-- Breadcrumb & Header Kinerja Jabar -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 text-muted" style="font-size: 0.825rem;">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none text-muted"><i class="bi bi-house-door me-1"></i>Dashboard</a></li>
                    <li class="breadcrumb-item active text-dark fw-semibold" aria-current="page">Alur & Panduan ASN</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2">
                <h1 class="h3 fw-bold mb-0 text-dark font-heading" style="letter-spacing: -0.5px;">
                    Alur & Panduan Siklus Pendampingan ASN
                </h1>
                <span class="badge rounded-pill text-white fw-bold px-2.5 py-1" style="background: var(--kinerja-green); font-size: 0.72rem;">SOP RESMI</span>
            </div>
            <p class="text-muted small mb-0 mt-1">
                Panduan komprehensif 5 tahapan terstruktur: Pemilihan Sasaran, Kunjungan Rumah, Distribusi 2 Telur/Hari, Pengisian Daftar Tilik, hingga Pernyataan Selesai Pendampingan.
            </p>
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-outline-secondary btn-sm rounded-3 px-3 shadow-sm d-print-none">
                <i class="bi bi-printer me-1"></i> Cetak Dokumen SOP
            </button>
            <a href="{{ route('allocations.index') }}" class="btn btn-sm text-white rounded-3 px-3 shadow-sm d-print-none" style="background: var(--kinerja-green);">
                <i class="bi bi-geo-alt-fill me-1"></i> Mulai Pilih Sasaran
            </a>
        </div>
    </div>

    <!-- Banner Ringkasan 5 Tahap Siklus Pendampingan -->
    <div class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden" style="background: linear-gradient(135deg, #064e3b 0%, #065f46 60%, #047857 100%); color: #ffffff;">
        <div class="card-body p-4 p-lg-5 position-relative">
            <!-- Background Decorative Pattern -->
            <div class="position-absolute end-0 top-0 bottom-0 opacity-10 d-none d-lg-flex align-items-center pe-4" style="pointer-events: none;">
                <i class="bi bi-clipboard2-pulse" style="font-size: 15rem;"></i>
            </div>

            <div class="row align-items-center position-relative" style="z-index: 2;">
                <div class="col-lg-8">
                    <div class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill mb-3" style="background: rgba(255,255,255,0.15); backdrop-filter: blur(8px);">
                        <span class="badge bg-warning text-dark fw-bold px-2 py-0.5" style="font-size: 0.7rem;">PROGRAM JABAR ZERO NEW STUNTING</span>
                        <span class="small text-white-50">Pedoman Operasional ASN Jawa Barat</span>
                    </div>
                    <h2 class="display-6 fw-bold mb-2 font-heading" style="line-height: 1.2;">
                        Satu Hati Dampingi Sasaran, Lahirkan Generasi Juara
                    </h2>
                    <p class="text-white-50 mb-4" style="font-size: 0.95rem; max-width: 680px;">
                        Setiap ASN di lingkungan Pemerintah Provinsi Jawa Barat mengemban misi kemanusiaan dalam percepatan penurunan stunting. Pendampingan dilakukan secara terukur, akuntabel, dan berbasis data ilmiah hingga keluarga sasaran dinyatakan lulus mandiri.
                    </p>

                    <!-- Quick Highlights Counter -->
                    <div class="row g-3">
                        <div class="col-6 col-md-3">
                            <div class="p-3 rounded-3" style="background: rgba(255,255,255,0.1);">
                                <div class="text-warning fw-bold fs-4">5 Tahap</div>
                                <div class="text-white-50 small" style="font-size: 0.75rem;">Siklus Pendampingan</div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="p-3 rounded-3" style="background: rgba(255,255,255,0.1);">
                                <div class="text-warning fw-bold fs-4">2 Butir</div>
                                <div class="text-white-50 small" style="font-size: 0.75rem;">Telur/Hari per Sasaran</div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="p-3 rounded-3" style="background: rgba(255,255,255,0.1);">
                                <div class="text-warning fw-bold fs-4">28 Butir</div>
                                <div class="text-white-50 small" style="font-size: 0.75rem;">Instrumen Tilik Balita</div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="p-3 rounded-3" style="background: rgba(255,255,255,0.1);">
                                <div class="text-warning fw-bold fs-4">100%</div>
                                <div class="text-white-50 small" style="font-size: 0.75rem;">Tuntas Hingga Lulus</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 text-center mt-4 mt-lg-0">
                    <div class="p-3 rounded-4 shadow" style="background: rgba(255,255,255,0.95); color: #1e293b;">
                        <img src="{{ asset('images/logo-sipendamping-emblem.png') }}" alt="SIPENDAMPING" style="width: 76px; height: 76px; object-fit: contain;" class="mb-2">
                        <h5 class="fw-bold mb-1 text-dark">SIPENDAMPING JABAR</h5>
                        <p class="text-muted small mb-3">Sistem Informasi Pendampingan Terpadu Penanganan Stunting Terintegrasi Kinerja Jabar</p>
                        <div class="d-grid gap-2">
                            <a href="#tahap-1" class="btn btn-sm btn-outline-success rounded-pill fw-semibold">
                                <i class="bi bi-arrow-down-circle me-1"></i> Pelajari Alur 5 Tahap
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Visual Stepper Progress Bar (Interaktif 5 Tahap) -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3 p-md-4">
            <h6 class="fw-bold text-dark mb-3 text-uppercase font-heading" style="font-size: 0.8rem; letter-spacing: 0.5px;">
                <i class="bi bi-diagram-3-fill text-success me-1"></i> Peta Jalan Siklus Pendampingan ASN (Roadmap 5 Langkah)
            </h6>

            <div class="row g-2 g-md-3 text-center">
                <!-- Tahap 1 -->
                <div class="col">
                    <a href="#tahap-1" class="text-decoration-none text-dark d-block p-2 p-md-3 rounded-3 border border-2 border-success bg-success bg-opacity-10 transition-hover">
                        <div class="badge rounded-circle bg-success text-white mb-2 fs-6" style="width: 34px; height: 34px; line-height: 24px;">1</div>
                        <div class="fw-bold small text-truncate">Pilih Sasaran</div>
                        <div class="text-muted d-none d-md-block" style="font-size: 0.7rem;">Domisili & Kuota ASN</div>
                    </a>
                </div>
                <!-- Tahap 2 -->
                <div class="col">
                    <a href="#tahap-2" class="text-decoration-none text-dark d-block p-2 p-md-3 rounded-3 border border-2 border-primary bg-primary bg-opacity-10 transition-hover">
                        <div class="badge rounded-circle bg-primary text-white mb-2 fs-6" style="width: 34px; height: 34px; line-height: 24px;">2</div>
                        <div class="fw-bold small text-truncate">Kunjungan Rumah</div>
                        <div class="text-muted d-none d-md-block" style="font-size: 0.7rem;">Validasi & Temuan Faktual</div>
                    </a>
                </div>
                <!-- Tahap 3 -->
                <div class="col">
                    <a href="#tahap-3" class="text-decoration-none text-dark d-block p-2 p-md-3 rounded-3 border border-2 border-warning bg-warning bg-opacity-10 transition-hover">
                        <div class="badge rounded-circle bg-warning text-dark mb-2 fs-6" style="width: 34px; height: 34px; line-height: 24px;">3</div>
                        <div class="fw-bold small text-truncate">Distribusi Telur</div>
                        <div class="text-muted d-none d-md-block" style="font-size: 0.7rem;">2 Butir/Hari & Foto Serah</div>
                    </a>
                </div>
                <!-- Tahap 4 -->
                <div class="col">
                    <a href="#tahap-4" class="text-decoration-none text-dark d-block p-2 p-md-3 rounded-3 border border-2 border-info bg-info bg-opacity-10 transition-hover">
                        <div class="badge rounded-circle bg-info text-white mb-2 fs-6" style="width: 34px; height: 34px; line-height: 24px;">4</div>
                        <div class="fw-bold small text-truncate">Isi Daftar Tilik</div>
                        <div class="text-muted d-none d-md-block" style="font-size: 0.7rem;">28 Butir & Deteksi Bahaya</div>
                    </a>
                </div>
                <!-- Tahap 5 -->
                <div class="col">
                    <a href="#tahap-5" class="text-decoration-none text-dark d-block p-2 p-md-3 rounded-3 border border-2 border-success bg-success bg-opacity-10 transition-hover">
                        <div class="badge rounded-circle bg-success text-white mb-2 fs-6" style="width: 34px; height: 34px; line-height: 24px;">5</div>
                        <div class="fw-bold small text-truncate">Selesai Dampingan</div>
                        <div class="text-muted d-none d-md-block" style="font-size: 0.7rem;">Graduation & Pelepasan</div>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Nav Tab Konten Terstruktur -->
    <ul class="nav nav-pills nav-fill gap-2 p-1 bg-white rounded-4 shadow-sm mb-4 border d-print-none" id="panduanTab" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active rounded-3 py-2.5 fw-semibold" id="tab-semua-tab" data-bs-toggle="tab" data-bs-target="#tab-semua" type="button" role="tab">
                <i class="bi bi-grid-fill me-1"></i> Seluruh Alur (Lengkap)
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link rounded-3 py-2.5 fw-semibold" id="tab-kuota-tab" data-bs-toggle="tab" data-bs-target="#tab-kuota" type="button" role="tab">
                <i class="bi bi-person-badge me-1"></i> 1. Kuota & Sasaran
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link rounded-3 py-2.5 fw-semibold" id="tab-visit-tab" data-bs-toggle="tab" data-bs-target="#tab-visit" type="button" role="tab">
                <i class="bi bi-house-door me-1"></i> 2. Kunjungan Rumah
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link rounded-3 py-2.5 fw-semibold" id="tab-egg-tab" data-bs-toggle="tab" data-bs-target="#tab-egg" type="button" role="tab">
                <i class="bi bi-egg-fried me-1"></i> 3. Distribusi Telur
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link rounded-3 py-2.5 fw-semibold" id="tab-tilik-tab" data-bs-toggle="tab" data-bs-target="#tab-tilik" type="button" role="tab">
                <i class="bi bi-card-checklist me-1"></i> 4. 28 Butir Tilik
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link rounded-3 py-2.5 fw-semibold" id="tab-selesai-tab" data-bs-toggle="tab" data-bs-target="#tab-selesai" type="button" role="tab">
                <i class="bi bi-award-fill me-1"></i> 5. Selesai Pendampingan
            </button>
        </li>
    </ul>

    <!-- Konten Tab -->
    <div class="tab-content" id="panduanTabContent">

        <!-- ========================================== -->
        <!-- TAB 1: KONTEN LENGKAP 5 TAHAPAN TERSTRUKTUR -->
        <!-- ========================================== -->
        <div class="tab-pane fade show active" id="tab-semua" role="tabpanel">

            <!-- TAHAP 1 -->
            <div class="card border-0 shadow-sm rounded-4 mb-4" id="tahap-1">
                <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-3 d-flex align-items-center justify-content-center text-white fw-bold shadow-sm" style="width: 44px; height: 44px; background: var(--kinerja-green); font-size: 1.25rem;">
                            1
                        </div>
                        <div>
                            <span class="badge bg-success bg-opacity-10 text-success fw-bold px-2 py-0.5 mb-0.5" style="font-size: 0.7rem;">TAHAP 1</span>
                            <h5 class="fw-bold text-dark mb-0 font-heading">Pemetaan Domisili & Pemilihan Sasaran Mandiri</h5>
                        </div>
                    </div>
                    <a href="{{ route('allocations.index') }}" class="btn btn-sm btn-outline-success rounded-pill px-3 d-print-none">
                        Buka Menu Alokasi <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
                <div class="card-body p-4">
                    <div class="row g-4">
                        <div class="col-lg-7">
                            <h6 class="fw-bold text-dark mb-2">A. Ketentuan Kuota Sasaran Berdasarkan Jenjang Jabatan</h6>
                            <p class="text-muted small mb-3">
                                Setiap ASN di Pemerintah Provinsi Jawa Barat diberikan kuota keluarga sasaran yang wajib didampingi secara aktif berdasarkan surat edaran dan penetapan beban kerja Kinerja Jabar:
                            </p>
                            
                            <div class="table-responsive rounded-3 border mb-3">
                                <table class="table table-sm table-hover align-middle mb-0" style="font-size: 0.85rem;">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="ps-3">Jenjang Jabatan / Eselon</th>
                                            <th class="text-center">Standar Kuota</th>
                                            <th>Fokus Sasaran Prioritas</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td class="ps-3 fw-bold text-dark">
                                                <i class="bi bi-award text-warning me-1"></i> Eselon II / JPT Pratama & Sekda
                                            </td>
                                            <td class="text-center"><span class="badge bg-success px-2 py-1">10 Sasaran</span></td>
                                            <td class="text-muted">Ibu Hamil KEK & Balita Gizi Kurang di wilayah kerja OPD</td>
                                        </tr>
                                        <tr>
                                            <td class="ps-3 fw-semibold text-dark">Eselon III / Administrator</td>
                                            <td class="text-center"><span class="badge bg-primary px-2 py-1">5 Sasaran</span></td>
                                            <td class="text-muted">Wilayah domisili kecamatan tempat tinggal</td>
                                        </tr>
                                        <tr>
                                            <td class="ps-3 fw-semibold text-dark">JF Ahli Utama & JF Ahli Madya</td>
                                            <td class="text-center"><span class="badge bg-primary px-2 py-1">5 Sasaran</span></td>
                                            <td class="text-muted">Wilayah domisili tempat tinggal / desa binaan</td>
                                        </tr>
                                        <tr>
                                            <td class="ps-3 text-dark">Eselon IV / Pengawas</td>
                                            <td class="text-center"><span class="badge bg-secondary px-2 py-1">1 Sasaran</span></td>
                                            <td class="text-muted">Kelurahan/Desa domisili tempat tinggal</td>
                                        </tr>
                                        <tr>
                                            <td class="ps-3 text-dark">JF Ahli Muda</td>
                                            <td class="text-center"><span class="badge bg-secondary px-2 py-1">1 Sasaran</span></td>
                                            <td class="text-muted">Kelurahan/Desa domisili tempat tinggal</td>
                                        </tr>
                                        <tr>
                                            <td class="ps-3 text-dark">JF Ahli Pertama / Pelaksana</td>
                                            <td class="text-center"><span class="badge bg-secondary px-2 py-1">1 Sasaran</span></td>
                                            <td class="text-muted">Kelurahan/Desa domisili tempat tinggal</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <h6 class="fw-bold text-dark mb-2">B. Prinsip Pemilihan Berbasis Kedekatan Domisili</h6>
                            <ul class="text-muted small ps-3 mb-0">
                                <li class="mb-1"><strong>Meminimalkan Hambatan Geografis:</strong> ASN diprioritaskan memilih sasaran yang bertempat tinggal di kelurahan/desa atau kecamatan yang sama dengan domisili ASN.</li>
                                <li class="mb-1"><strong>Membangun Hubungan Emosional:</strong> Pendampingan tetangga/wilayah sekitar terbukti meningkatkan kepatuhan konsumsi dan memudahkan pemantauan harian.</li>
                                <li><strong>Bantuan Logistik Efisien:</strong> Memudahkan distribusi telur 2 butir/hari tanpa terkendala jarak tempuh yang jauh.</li>
                            </ul>
                        </div>

                        <div class="col-lg-5">
                            <div class="p-3.5 rounded-3 bg-light border h-100">
                                <h6 class="fw-bold text-dark mb-2.5">
                                    <i class="bi bi-cursor-fill text-success me-1"></i> Langkah Teknis di Aplikasi:
                                </h6>
                                <ol class="text-muted small ps-3 mb-3" style="line-height: 1.8;">
                                    <li>Buka menu <strong>"Pilih Sasaran Dampingan"</strong> (atau <em>Alokasi Wilayah Domisili</em>) pada sidebar.</li>
                                    <li>Lengkapi/periksa terlebih dahulu profil domisili Anda di menu <strong>Profil Saya</strong>.</li>
                                    <li>Sistem akan menyaring otomatis data keluarga yang belum memiliki pendamping di radius wilayah Anda.</li>
                                    <li>Tinjau profil sasaran: Cek apakah sasaran adalah <strong>Balita Gizi Kurang</strong> atau <strong>Ibu Hamil KEK</strong>.</li>
                                    <li>Klik tombol hijau <strong>"Pilih Dampingan"</strong> pada baris sasaran yang ingin didampingi.</li>
                                    <li>Status penugasan akan aktif secara instan dan masuk ke dalam kartu kerja dashboard Anda.</li>
                                </ol>

                                <div class="alert alert-warning border-0 small mb-0 rounded-3 p-2.5">
                                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                    <strong>Catatan Kuota Penuh:</strong> Jika jumlah sasaran Anda telah mencapai batas maksimal kuota jabatan, tombol pemilihan akan terkunci otomatis demi menjaga mutu pendampingan.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAHAP 2 -->
            <div class="card border-0 shadow-sm rounded-4 mb-4" id="tahap-2">
                <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-3 d-flex align-items-center justify-content-center text-white fw-bold shadow-sm" style="width: 44px; height: 44px; background: #0284c7; font-size: 1.25rem;">
                            2
                        </div>
                        <div>
                            <span class="badge bg-primary bg-opacity-10 text-primary fw-bold px-2 py-0.5 mb-0.5" style="font-size: 0.7rem;">TAHAP 2</span>
                            <h5 class="fw-bold text-dark mb-0 font-heading">Validasi Lapangan & Kunjungan Rumah Perdana (Home Visit)</h5>
                        </div>
                    </div>
                    <a href="{{ route('visits.index') }}" class="btn btn-sm btn-outline-primary rounded-pill px-3 d-print-none">
                        Buka Log Kunjungan <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
                <div class="card-body p-4">
                    <div class="row g-4">
                        <div class="col-lg-6">
                            <h6 class="fw-bold text-dark mb-2">A. Standar Operasional Kunjungan Rumah (SOP)</h6>
                            <p class="text-muted small mb-3">
                                Kunjungan rumah adalah jembatan empati antara aparatur sipil negara dengan masyarakat Jawa Barat. Pendampingan bukan sekadar inspeksi, melainkan pengayoman dan pendampingan keluarga yang bersahabat:
                            </p>

                            <div class="d-flex flex-column gap-2 mb-3">
                                <div class="p-3 rounded-3 border bg-white shadow-xs">
                                    <div class="fw-bold text-dark small mb-1"><i class="bi bi-telephone-outbound text-primary me-1.5"></i> 1. Koordinasi Pendahuluan</div>
                                    <div class="text-muted small" style="font-size: 0.8rem;">
                                        Sebelum berkunjung, hubungi Tim Pendamping Keluarga (TPK), Bidan Desa, atau Kader Posyandu setempat. Kenalkan diri sebagai ASN Pendamping dari Pemprov Jabar.
                                    </div>
                                </div>

                                <div class="p-3 rounded-3 border bg-white shadow-xs">
                                    <div class="fw-bold text-dark small mb-1"><i class="bi bi-heart-pulse text-danger me-1.5"></i> 2. Silaturahmi Empatik & Validasi Faktual</div>
                                    <div class="text-muted small" style="font-size: 0.8rem;">
                                        Datangi rumah sasaran dengan pakaian sopan/seragam dinas rapi. Validasi NIK, kondisi fisik balita/bumil, sanitasi jamban, ketersediaan air bersih, serta kendala ekonomi keluarga.
                                    </div>
                                </div>

                                <div class="p-3 rounded-3 border bg-white shadow-xs">
                                    <div class="fw-bold text-dark small mb-1"><i class="bi bi-journal-text text-success me-1.5"></i> 3. Kesepakatan Intervensi Gizi</div>
                                    <div class="text-muted small" style="font-size: 0.8rem;">
                                        Jelaskan kepada orang tua/ibu hamil bahwa bantuan telur 2 butir/hari harus benar-benar dikonsumsi oleh sasaran (bukan dijual atau dibagi ke orang dewasa), untuk pemulihan gizi.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <div class="p-3.5 rounded-3 bg-light border h-100">
                                <h6 class="fw-bold text-dark mb-2.5">
                                    <i class="bi bi-camera-fill text-primary me-1"></i> Pencatatan Log Kunjungan di SIPENDAMPING:
                                </h6>
                                <p class="text-muted small mb-3">
                                    Setiap kali melakukan kunjungan rumah, ASN wajib mencatatkan bukti digital ke dalam sistem:
                                </p>
                                
                                <ul class="text-muted small ps-3 mb-3" style="line-height: 1.8;">
                                    <li>Buka menu <strong>"Log Kunjungan"</strong> pada sidebar atau klik tombol "Catat Kunjungan" pada kartu sasaran.</li>
                                    <li>Pilih nama sasaran yang baru saja dikunjungi.</li>
                                    <li>Masukkan <strong>Tanggal Kunjungan</strong> secara presisi.</li>
                                    <li>Tuliskan <strong>Catatan Temuan Lapangan</strong> (contoh: kondisi kebersihan rumah, keluhan batuk/pilek anak, kepatuhan minum vitamin, dsb).</li>
                                    <li>Unggah <strong>Foto Dokumentasi Kunjungan</strong> (foto interaksi bersama balita/bumil atau bersama kader pendamping).</li>
                                    <li>Klik tombol <strong>"Simpan Log Kunjungan"</strong>.</li>
                                </ul>

                                <div class="p-3 bg-white border rounded-3">
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <i class="bi bi-shield-check text-success fs-5"></i>
                                        <div class="fw-bold text-dark small">Integrasi Bukti Kinerja Jabar (TRK)</div>
                                    </div>
                                    <div class="text-muted small" style="font-size: 0.775rem;">
                                        Log kunjungan rumah yang terverifikasi foto dan koordinasi kader akan menjadi eviden portofolio pengabdian masyarakat resmi ASN di aplikasi Kinerja Jabar.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAHAP 3 -->
            <div class="card border-0 shadow-sm rounded-4 mb-4" id="tahap-3">
                <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-3 d-flex align-items-center justify-content-center text-dark fw-bold shadow-sm" style="width: 44px; height: 44px; background: #f59e0b; font-size: 1.25rem;">
                            3
                        </div>
                        <div>
                            <span class="badge bg-warning bg-opacity-10 text-warning-emphasis fw-bold px-2 py-0.5 mb-0.5" style="font-size: 0.7rem;">TAHAP 3</span>
                            <h5 class="fw-bold text-dark mb-0 font-heading">Distribusi Rutin 2 Butir Telur/Hari (Intervensi Protein Hewani)</h5>
                        </div>
                    </div>
                    <a href="{{ route('eggs.index') }}" class="btn btn-sm btn-outline-warning rounded-pill px-3 d-print-none text-dark">
                        Buka Distribusi Telur <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
                <div class="card-body p-4">
                    <div class="row g-4">
                        <div class="col-lg-6">
                            <h6 class="fw-bold text-dark mb-2">A. Standar Dosis Nutrisi Intervensi Telur</h6>
                            <p class="text-muted small mb-3">
                                Telur ayam merupakan sumber protein hewani bermutu tinggi yang kaya asam amino esensial, kolin, vitamin B12, dan folat untuk percepatan sintesis sel otak dan pertumbuhan tulang balita/janin:
                            </p>

                            <div class="p-3 rounded-3 border bg-warning bg-opacity-10 mb-3">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="fs-1 text-warning"><i class="bi bi-egg-fried"></i></div>
                                    <div>
                                        <div class="fw-bold text-dark">Dosis: 2 Butir Telur Ayam per Hari</div>
                                        <div class="text-muted small">
                                            Diberikan secara teratur setiap hari selama masa periode pendampingan intervensi (minimal 3 bulan atau sampai indikator gizi terpenuhi).
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <h6 class="fw-bold text-dark mb-2">B. Dua Pilihan Skema Penyaluran Telur:</h6>
                            <div class="row g-2 mb-3">
                                <div class="col-sm-6">
                                    <div class="p-3 border rounded-3 bg-white h-100">
                                        <div class="badge bg-success mb-2">Skema A (Langsung)</div>
                                        <div class="fw-bold small text-dark mb-1">Serah Terima Langsung</div>
                                        <div class="text-muted small" style="font-size: 0.775rem;">
                                            ASN mengantarkan langsung paket telur (misal per 14 butir/minggu atau 30-60 butir/bulan) ke rumah sasaran saat kunjungan.
                                        </div>
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="p-3 border rounded-3 bg-white h-100">
                                        <div class="badge bg-primary mb-2">Skema B (Kemitraan)</div>
                                        <div class="fw-bold small text-dark mb-1">Melalui Kader / Puskesmas</div>
                                        <div class="text-muted small" style="font-size: 0.775rem;">
                                            ASN menitipkan dana/pasokan telur melalui Kader Posyandu atau Bidan Desa untuk disalurkan terjadwal ke keluarga sasaran.
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <div class="p-3.5 rounded-3 bg-light border h-100">
                                <h6 class="fw-bold text-dark mb-2.5">
                                    <i class="bi bi-calculator-fill text-warning me-1"></i> Pencatatan & Perhitungan Kepatuhan Sistem:
                                </h6>
                                <p class="text-muted small mb-2">
                                    Sistem SIPENDAMPING secara otomatis memonitor kepatuhan (*Compliance Rate*) dengan rumus:
                                </p>
                                
                                <div class="p-2.5 bg-white border rounded-2 font-monospace text-center small mb-3 text-dark">
                                    Kepatuhan (%) = (Total Butir Telur Disalurkan / Target Butir Seharusnya) × 100%
                                </div>

                                <h6 class="fw-bold text-dark small mb-1.5">Langkah Entri di Menu "Distribusi Telur":</h6>
                                <ol class="text-muted small ps-3 mb-3" style="line-height: 1.8;">
                                    <li>Pilih nama sasaran yang menerima telur.</li>
                                    <li>Input <strong>Tanggal Penyerahan</strong>.</li>
                                    <li>Masukkan <strong>Jumlah Butir Telur</strong> (misal: 14 butir, 30 butir, 60 butir).</li>
                                    <li>Pilih metode serah: <em>Langsung oleh ASN</em> atau <em>Melalui Kader Posyandu</em>.</li>
                                    <li>Unggah <strong>Foto Bukti Serah Terima</strong> telur bersama penerima/kader.</li>
                                    <li>Simpan data $\rightarrow$ Saldo kumulatif dan sisa defisit butir telur akan langsung terbarui.</li>
                                </ol>

                                <div class="alert alert-info border-0 small mb-0 rounded-3 p-2.5">
                                    <i class="bi bi-info-circle-fill me-1"></i>
                                    <strong>Edukasi Pengolahan:</strong> Ingatkan orang tua agar telur dimasak matang sempurna (direbus atau didadar) dan jangan diberikan dalam kondisi setengah matang untuk mencegah infeksi bakteri Salmonella.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAHAP 4 -->
            <div class="card border-0 shadow-sm rounded-4 mb-4" id="tahap-4">
                <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-3 d-flex align-items-center justify-content-center text-white fw-bold shadow-sm" style="width: 44px; height: 44px; background: #0d9488; font-size: 1.25rem;">
                            4
                        </div>
                        <div>
                            <span class="badge bg-teal bg-opacity-10 text-dark fw-bold px-2 py-0.5 mb-0.5" style="font-size: 0.7rem; background-color: #ccfbf1; color: #0f766e !important;">TAHAP 4</span>
                            <h5 class="fw-bold text-dark mb-0 font-heading">Pemantauan Berkala & Pengisian Daftar Tilik Terstruktur</h5>
                        </div>
                    </div>
                    <a href="{{ route('interventions.screening') }}" class="btn btn-sm btn-outline-info rounded-pill px-3 d-print-none text-dark">
                        Buka Instrumen Tilik <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
                <div class="card-body p-4">
                    <p class="text-muted small mb-4">
                        Daftar Tilik Pemantauan adalah instrumen evaluasi baku ilmiah yang diadopsi dari standar audit nutrisi Kementerian Kesehatan dan Dinas Kesehatan Provinsi Jawa Barat. Pengisian dilakukan secara berkala (minimal 1 kali per bulan) untuk mengidentifikasi keberhasilan maupun hambatan sasaran:
                    </p>

                    <div class="row g-4">
                        <!-- Instrumen Balita (28 Butir) -->
                        <div class="col-lg-6">
                            <div class="border rounded-3 p-3 bg-white h-100 shadow-xs">
                                <div class="d-flex align-items-center justify-content-between border-bottom pb-2 mb-3">
                                    <div class="fw-bold text-dark">
                                        <i class="bi bi-person-arms-up text-primary me-1"></i> Instrumen Balita Gizi Kurang (28 Butir)
                                    </div>
                                    <span class="badge bg-primary">6 Bagian Evaluasi</span>
                                </div>

                                <div class="accordion accordion-flush" id="accordionBalita">
                                    <div class="accordion-item">
                                        <h2 class="accordion-header">
                                            <button class="accordion-button collapsed py-2 px-0 fw-semibold text-dark small" type="button" data-bs-toggle="collapse" data-bs-target="#balita1">
                                                I. Kunjungan & Pendampingan Keluarga (Butir 1-4)
                                            </button>
                                        </h2>
                                        <div id="balita1" class="accordion-collapse collapse" data-bs-parent="#accordionBalita">
                                            <div class="accordion-body px-0 py-2 text-muted small" style="font-size: 0.78rem;">
                                                Kontak pendampingan rutin, identifikasi kendala keluarga, pemahaman orang tua mengenai gizi, dan kesediaan mengikuti pemantauan pertumbuhan.
                                            </div>
                                        </div>
                                    </div>

                                    <div class="accordion-item">
                                        <h2 class="accordion-header">
                                            <button class="accordion-button collapsed py-2 px-0 fw-semibold text-dark small" type="button" data-bs-toggle="collapse" data-bs-target="#balita2">
                                                II. Kepatuhan Konsumsi Intervensi Pangan (Butir 5-9)
                                            </button>
                                        </h2>
                                        <div id="balita2" class="accordion-collapse collapse" data-bs-parent="#accordionBalita">
                                            <div class="accordion-body px-0 py-2 text-muted small" style="font-size: 0.78rem;">
                                                Ketepatan jadwal penerimaan telur/PMT, kepatuhan balita mengonsumsi 2 butir/hari, identifikasi kendala nafsu makan, dan cara pengolahan higienis.
                                            </div>
                                        </div>
                                    </div>

                                    <div class="accordion-item">
                                        <h2 class="accordion-header">
                                            <button class="accordion-button collapsed py-2 px-0 fw-semibold text-dark small" type="button" data-bs-toggle="collapse" data-bs-target="#balita3">
                                                III. Pola Makan & Asupan Balita (Butir 10-14)
                                            </button>
                                        </h2>
                                        <div id="balita3" class="accordion-collapse collapse" data-bs-parent="#accordionBalita">
                                            <div class="accordion-body px-0 py-2 text-muted small" style="font-size: 0.78rem;">
                                                Frekuensi makan utama & selingan, porsi makanan, variasi lauk pauk hewani/nabati, dan edukasi pemberian makan sesuai umur balita.
                                            </div>
                                        </div>
                                    </div>

                                    <div class="accordion-item">
                                        <h2 class="accordion-header">
                                            <button class="accordion-button collapsed py-2 px-0 fw-semibold text-dark small" type="button" data-bs-toggle="collapse" data-bs-target="#balita4">
                                                IV. Pemantauan Pertumbuhan KMS & Kesehatan (Butir 15-20)
                                            </button>
                                        </h2>
                                        <div id="balita4" class="accordion-collapse collapse" data-bs-parent="#accordionBalita">
                                            <div class="accordion-body px-0 py-2 text-muted small" style="font-size: 0.78rem;">
                                                Penimbangan Berat Badan bulanan, pengukuran Panjang/Tinggi Badan, pencatatan Buku KIA, evaluasi grafik KMS, dan rujukan ke faskes bila berat badan turun/tidak naik (T).
                                            </div>
                                        </div>
                                    </div>

                                    <div class="accordion-item">
                                        <h2 class="accordion-header">
                                            <button class="accordion-button collapsed py-2 px-0 fw-semibold text-dark small" type="button" data-bs-toggle="collapse" data-bs-target="#balita5">
                                                V. Pola Asuh & Perilaku Hidup Sehat (Butir 21-24)
                                            </button>
                                        </h2>
                                        <div id="balita5" class="accordion-collapse collapse" data-bs-parent="#accordionBalita">
                                            <div class="accordion-body px-0 py-2 text-muted small" style="font-size: 0.78rem;">
                                                Praktik cuci tangan pakai sabun (CTPS), sanitasi air bersih, jamban sehat keluarga, dan kepatuhan imunisasi dasar lengkap.
                                            </div>
                                        </div>
                                    </div>

                                    <div class="accordion-item">
                                        <h2 class="accordion-header">
                                            <button class="accordion-button collapsed py-2 px-0 fw-semibold text-dark small" type="button" data-bs-toggle="collapse" data-bs-target="#balita6">
                                                VI. Koordinasi Lintas Sektor & Rencana Tindak Lanjut (Butir 25-28)
                                            </button>
                                        </h2>
                                        <div id="balita6" class="accordion-collapse collapse" data-bs-parent="#accordionBalita">
                                            <div class="accordion-body px-0 py-2 text-muted small" style="font-size: 0.78rem;">
                                                Koordinasi rutin dengan Kader Posyandu/Bidan Desa, identifikasi masalah sosial/bantuan bansos, dan penetapan jadwal kunjungan lanjutan.
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Instrumen Bumil (20 Butir) -->
                        <div class="col-lg-6">
                            <div class="border rounded-3 p-3 bg-white h-100 shadow-xs">
                                <div class="d-flex align-items-center justify-content-between border-bottom pb-2 mb-3">
                                    <div class="fw-bold text-dark">
                                        <i class="bi bi-heart-pulse-fill text-danger me-1"></i> Instrumen Bumil KEK / Risiko KEK (20 Butir)
                                    </div>
                                    <span class="badge bg-danger">5 Bagian Evaluasi</span>
                                </div>

                                <div class="accordion accordion-flush" id="accordionBumil">
                                    <div class="accordion-item">
                                        <h2 class="accordion-header">
                                            <button class="accordion-button collapsed py-2 px-0 fw-semibold text-dark small" type="button" data-bs-toggle="collapse" data-bs-target="#bumil1">
                                                1. Dukungan dan Kondisi Keluarga (Butir 1-4)
                                            </button>
                                        </h2>
                                        <div id="bumil1" class="accordion-collapse collapse" data-bs-parent="#accordionBumil">
                                            <div class="accordion-body px-0 py-2 text-muted small" style="font-size: 0.78rem;">
                                                Penerimaan keluarga terhadap pendamping, pemahaman keluarga tentang kebutuhan nutrisi bumil, dan pencatatan kendala biaya/akses makanan.
                                            </div>
                                        </div>
                                    </div>

                                    <div class="accordion-item">
                                        <h2 class="accordion-header">
                                            <button class="accordion-button collapsed py-2 px-0 fw-semibold text-dark small" type="button" data-bs-toggle="collapse" data-bs-target="#bumil2">
                                                2. Konsumsi Telur & Makanan Bergizi (Butir 5-9)
                                            </button>
                                        </h2>
                                        <div id="bumil2" class="accordion-collapse collapse" data-bs-parent="#accordionBumil">
                                            <div class="accordion-body px-0 py-2 text-muted small" style="font-size: 0.78rem;">
                                                Kepatuhan ibu mengonsumsi telur program Jabar Sadulur, memastikan telur tidak dialihkan ke anggota keluarga lain, variasi lauk hewani/nabati, dan penanganan mual/muntah berat.
                                            </div>
                                        </div>
                                    </div>

                                    <div class="accordion-item">
                                        <h2 class="accordion-header">
                                            <button class="accordion-button collapsed py-2 px-0 fw-semibold text-dark small" type="button" data-bs-toggle="collapse" data-bs-target="#bumil3">
                                                3. Pemeriksaan Kehamilan (ANC) & TTD (Butir 10-14)
                                            </button>
                                        </h2>
                                        <div id="bumil3" class="accordion-collapse collapse" data-bs-parent="#accordionBumil">
                                            <div class="accordion-body px-0 py-2 text-muted small" style="font-size: 0.78rem;">
                                                Pemeriksaan rutin K1-K6 di Bidan/Puskesmas, kepatuhan minum Tablet Tambah Darah (minimal 90 tablet selama hamil), dan respon cepat terhadap tanda bahaya kehamilan.
                                            </div>
                                        </div>
                                    </div>

                                    <div class="accordion-item">
                                        <h2 class="accordion-header">
                                            <button class="accordion-button collapsed py-2 px-0 fw-semibold text-dark small" type="button" data-bs-toggle="collapse" data-bs-target="#bumil4">
                                                4. Dukungan Suami & Kebiasaan Sehat (Butir 15-17)
                                            </button>
                                        </h2>
                                        <div id="bumil4" class="accordion-collapse collapse" data-bs-parent="#accordionBumil">
                                            <div class="accordion-body px-0 py-2 text-muted small" style="font-size: 0.78rem;">
                                                Peran suami dalam menyediakan makanan dan memberi waktu istirahat yang cukup, kebersihan air minum, dan kontak darurat persalinan.
                                            </div>
                                        </div>
                                    </div>

                                    <div class="accordion-item">
                                        <h2 class="accordion-header">
                                            <button class="accordion-button collapsed py-2 px-0 fw-semibold text-dark small" type="button" data-bs-toggle="collapse" data-bs-target="#bumil5">
                                                5. Koordinasi dan Rencana Tindak Lanjut (Butir 18-20)
                                            </button>
                                        </h2>
                                        <div id="bumil5" class="accordion-collapse collapse" data-bs-parent="#accordionBumil">
                                            <div class="accordion-body px-0 py-2 text-muted small" style="font-size: 0.78rem;">
                                                Pencatatan kendala utama ibu, koordinasi dengan Bidan Desa / Puskesmas rujukan, dan penentuan tanggal pemantauan berikutnya.
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Red Alert Warning Box -->
                    <div class="alert alert-danger border-0 rounded-3 mt-4 mb-0 p-3">
                        <div class="d-flex align-items-start gap-3">
                            <i class="bi bi-bell-fill fs-4 text-danger flex-shrink-0 mt-0.5"></i>
                            <div>
                                <h6 class="fw-bold text-danger mb-1">Protokol Deteksi Dini Tanda Bahaya (Early Warning Red Alert)</h6>
                                <p class="small text-danger-emphasis mb-0" style="font-size: 0.8rem;">
                                    Bila saat pengisian daftar tilik ditemukan tanda bahaya kritis (contoh: balita demam >3 hari, muntaber dehidrasi, berat badan turun drastis, atau ibu hamil mengalami perdarahan/kaki bengkak preeklamsia), <strong>SEGERA lakukan rujukan ke Puskesmas</strong> melalui tombol "Picu Tanda Bahaya Medis" pada sistem. Bidan desa dan tim medis puskesmas akan otomatis menerima notifikasi gawat darurat.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAHAP 5 -->
            <div class="card border-0 shadow-sm rounded-4 mb-4" id="tahap-5">
                <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-3 d-flex align-items-center justify-content-center text-white fw-bold shadow-sm" style="width: 44px; height: 44px; background: #059669; font-size: 1.25rem;">
                            5
                        </div>
                        <div>
                            <span class="badge bg-success bg-opacity-10 text-success fw-bold px-2 py-0.5 mb-0.5" style="font-size: 0.7rem;">TAHAP 5</span>
                            <h5 class="fw-bold text-dark mb-0 font-heading">Evaluasi Akhir & Sasaran Dinyatakan Selesai Pendampingan</h5>
                        </div>
                    </div>
                    <span class="badge bg-success px-3 py-2 rounded-pill fw-semibold">
                        <i class="bi bi-check-all me-1"></i> Sasaran Mandiri / Lulus
                    </span>
                </div>
                <div class="card-body p-4">
                    <div class="row g-4">
                        <div class="col-lg-6">
                            <h6 class="fw-bold text-dark mb-2">A. Kriteria Objektif Kelulusan Sasaran (Graduation)</h6>
                            <p class="text-muted small mb-3">
                                Sasaran tidak boleh dihentikan pendampingannya secara sepihak tanpa memenuhi indikator klinis dan evaluasi nutrisi yang sah. Pendampingan dinyatakan selesai apabila:
                            </p>

                            <div class="p-3 rounded-3 border bg-white mb-2.5 shadow-xs">
                                <div class="fw-bold text-success small mb-1">
                                    <i class="bi bi-check-circle-fill me-1"></i> 1. Kriteria Kelulusan Balita Gizi Kurang:
                                </div>
                                <ul class="text-muted small ps-3 mb-0" style="font-size: 0.795rem; line-height: 1.6;">
                                    <li>Berat badan dan tinggi badan mengalami kenaikan konsisten mengikuti kurva normal pada KMS (berada di pita hijau) selama <strong>minimal 2 hingga 3 kali penimbangan berturut-turut</strong> di Posyandu.</li>
                                    <li>Tidak ada keluhan infeksi penyerta berulang (seperti TBC, diare kronis, dsb).</li>
                                    <li>Keluarga telah mampu menerapkan pola asuh gizi seimbang secara mandiri.</li>
                                    <li>Mendapat rekomendasi/konfirmasi dari Petugas Gizi Puskesmas atau Bidan Desa.</li>
                                </ul>
                            </div>

                            <div class="p-3 rounded-3 border bg-white shadow-xs">
                                <div class="fw-bold text-success small mb-1">
                                    <i class="bi bi-check-circle-fill me-1"></i> 2. Kriteria Kelulusan Ibu Hamil KEK:
                                </div>
                                <ul class="text-muted small ps-3 mb-0" style="font-size: 0.795rem; line-height: 1.6;">
                                    <li>Ibu telah <strong>melahirkan bayi dengan selamat dan sehat</strong> di fasilitas pelayanan kesehatan resmi (Puskesmas / Rumah Sakit).</li>
                                    <li>Bayi lahir normal (BBLN: Berat Badan Lahir $\ge 2.500$ gram, Panjang Badan $\ge 48$ cm).</li>
                                    <li>Lingkar Lengan Atas (LiLA) ibu menjelang persalinan membaik ($\ge 23,5$ cm) dan kadar Hemoglobin (Hb) normal ($\ge 11$ g/dL).</li>
                                    <li>Ibu dan bayi melewati masa nifas tanpa komplikasi dan mendapatkan ASI eksklusif.</li>
                                </ul>
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <div class="p-3.5 rounded-3 bg-light border h-100">
                                <h6 class="fw-bold text-dark mb-2.5">
                                    <i class="bi bi-award-fill text-success me-1"></i> Prosedur Teknis "Nyatakan Selesai" di Sistem:
                                </h6>
                                <ol class="text-muted small ps-3 mb-3" style="line-height: 1.8;">
                                    <li>Buka tabel sasaran aktif Anda pada <strong>Dashboard Utama</strong> atau menu <strong>"Alokasi Wilayah Domisili"</strong>.</li>
                                    <li>Pastikan riwayat distribusi telur dan daftar tilik bulan terakhir telah lengkap diisi.</li>
                                    <li>Klik tombol dropdown aksi pada sasaran, kemudian pilih <strong>"Selesaikan Pendampingan"</strong>.</li>
                                    <li>Tuliskan <strong>Resume Capaian Akhir</strong> (misal: "Kenaikan BB balita +1.2 kg dari baseline, status gizi normal, keluarga telah diedukasi mandiri").</li>
                                    <li>Konfirmasi penyelesaian $\rightarrow$ Sistem akan memperbarui status sasaran menjadi <span class="badge bg-success">Completed</span>.</li>
                                    <li><strong>Otomatisasi Kuota:</strong> Kuota pendampingan ASN Anda akan langsung terbebaskan (+1 slot terbuka) sehingga Anda dapat memilih dan mendampingi keluarga sasaran baru berikutnya.</li>
                                </ol>

                                <div class="alert alert-success border-0 small mb-0 rounded-3 p-2.5">
                                    <i class="bi bi-stars me-1 text-warning"></i>
                                    <strong>Apresiasi Kinerja Jabar:</strong> Sasaran yang berhasil diluluskan dengan perbaikan gizi nyata akan dihitung sebagai capaian indikator kinerja utama (IKU) pemulihan stunting pada rapor tahunan ASN Jawa Barat.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Matriks Tanggung Jawab & Kolaborasi Lintas Peran -->
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-white border-bottom py-3 px-4">
                    <h5 class="fw-bold text-dark mb-0 font-heading">
                        <i class="bi bi-people-fill text-success me-1.5"></i> Matriks Kolaborasi Antar Peran Pendampingan
                    </h5>
                </div>
                <div class="card-body p-4">
                    <div class="table-responsive rounded-3 border">
                        <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3" style="width: 22%;">Peran / Aktor</th>
                                    <th style="width: 38%;">Tanggung Jawab Utama</th>
                                    <th style="width: 25%;">Aksi Nyata di Lapangan</th>
                                    <th class="text-center" style="width: 15%;">Modul Aplikasi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td class="ps-3 fw-bold text-dark">
                                        <i class="bi bi-person-heart text-success me-1"></i> ASN Pendamping
                                    </td>
                                    <td class="text-muted">Memilih sasaran mandiri, kunjungan rumah silaturahmi, mendistribusikan 2 butir telur/hari, mengisi daftar tilik, dan mengawal sasaran hingga lulus mandiri.</td>
                                    <td>Home visit, serah terima telur, edukasi makan bergizi, pantau KMS.</td>
                                    <td class="text-center"><span class="badge bg-success px-2 py-1">Pilih & Dampingi</span></td>
                                </tr>
                                <tr>
                                    <td class="ps-3 fw-bold text-dark">
                                        <i class="bi bi-hospital text-info me-1"></i> Bidan Desa & Puskesmas
                                    </td>
                                    <td class="text-muted">Validasi medis klinis, penimbangan posyandu, pemeriksaan kehamilan ANC (K1-K6), penanganan rujukan kegawatdaruratan dan tanda bahaya.</td>
                                    <td>Antropometri standar, USG, terapi PMT pemulihan, penanganan medis.</td>
                                    <td class="text-center"><span class="badge bg-info px-2 py-1">Validasi Klinis</span></td>
                                </tr>
                                <tr>
                                    <td class="ps-3 fw-bold text-dark">
                                        <i class="bi bi-people text-warning me-1"></i> Kader Posyandu / TPK
                                    </td>
                                    <td class="text-muted">Mendampingi kunjungan ASN, membantu pemantauan konsumsi telur harian di tingkat RT/RW, dan mengingatkan jadwal penimbangan posyandu.</td>
                                    <td>Penyaluran telur titipan, konfirmasi kehadiran posyandu harian.</td>
                                    <td class="text-center"><span class="badge bg-warning text-dark px-2 py-1">Mitra Lapangan</span></td>
                                </tr>
                                <tr>
                                    <td class="ps-3 fw-bold text-dark">
                                        <i class="bi bi-building text-primary me-1"></i> Pimpinan OPD / JPT
                                    </td>
                                    <td class="text-muted">Memonitor capaian kepatuhan seluruh ASN di lingkungan dinasnya, memastikan 100% ASN telah memilih sasaran, dan evaluasi berkala capaian IKU.</td>
                                    <td>Mendampingi 10 sasaran JPT, supervisi lapangan, alokasi logistik OPD.</td>
                                    <td class="text-center"><span class="badge bg-primary px-2 py-1">Monitoring Dinas</span></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- FAQ / Tanya Jawab Seputar Pendampingan -->
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-white border-bottom py-3 px-4">
                    <h5 class="fw-bold text-dark mb-0 font-heading">
                        <i class="bi bi-question-circle-fill text-warning me-1.5"></i> Pertanyaan yang Sering Diajukan (FAQ)
                    </h5>
                </div>
                <div class="card-body p-4">
                    <div class="accordion accordion-flush" id="accordionFaq">
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed py-3 px-0 fw-semibold text-dark" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                                    Bolehkah ASN menyalurkan telur dalam jumlah banyak sekaligus (misal 1 rak / 30 butir)?
                                </button>
                            </h2>
                            <div id="faq1" class="accordion-collapse collapse" data-bs-parent="#accordionFaq">
                                <div class="accordion-body px-0 py-2 text-muted small">
                                    <strong>Boleh.</strong> Penyaluran telur dapat dilakukan per 14 butir (untuk kebutuhan 1 minggu) atau 30-60 butir (untuk kebutuhan 1 bulan) saat kunjungan. Yang terpenting adalah keluarga sasaran diedukasi agar telur disimpan di tempat sejuk/kering dan dikonsumsi <strong>teratur 2 butir setiap hari oleh sasaran</strong>, bukan dihabiskan sekaligus atau dibagikan ke tetangga.
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed py-3 px-0 fw-semibold text-dark" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                                    Bagaimana jika sasaran pindah domisili atau menolak didampingi?
                                </button>
                            </h2>
                            <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#accordionFaq">
                                <div class="accordion-body px-0 py-2 text-muted small">
                                    Jika sasaran pindah keluar kota atau menolak bantuan intervensi setelah dilakukan pendekatan persuasif bersama Kader/Bidan Desa, ASN dapat mengajukan <strong>"Lepas Sasaran"</strong> melalui tombol aksi di menu Alokasi Wilayah dengan menyertakan alasan faktual. Setelah disetujui, kuota ASN akan kembali terbuka untuk memilih sasaran pengganti.
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed py-3 px-0 fw-semibold text-dark" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                                    Kapan waktu yang tepat untuk mengisi Form Daftar Tilik?
                                </button>
                            </h2>
                            <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#accordionFaq">
                                <div class="accordion-body px-0 py-2 text-muted small">
                                    Form Daftar Tilik diisi <strong>minimal 1 kali per bulan</strong>, idealnya bertepatan saat atau setelah kegiatan penimbangan bulanan di Posyandu/Kunjungan Rumah. Ini memungkinkan ASN mencatat perubahan angka berat badan dan tinggi badan terbaru dari Buku KIA.
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed py-3 px-0 fw-semibold text-dark" type="button" data-bs-toggle="collapse" data-bs-target="#faq4">
                                    Apakah pendampingan otomatis selesai bila periode waktu habis?
                                </button>
                            </h2>
                            <div id="faq4" class="accordion-collapse collapse" data-bs-parent="#accordionFaq">
                                <div class="accordion-body px-0 py-2 text-muted small">
                                    <strong>Tidak otomatis.</strong> Periode waktu pendampingan adalah acuan kerja (default 3 bulan). Penyelesaian pendampingan tetap memerlukan konfirmasi aktif dari ASN atau Admin melalui tombol <em>"Selesaikan Pendampingan"</em> dengan meninjau apakah kondisi gizi sasaran telah membaik (pita hijau) atau ibu telah melahirkan bayi sehat. Jika masih memerlukan intervensi lanjutan, ASN dapat memperpanjang masa pendampingan melalui tombol <em>"Perpanjang +1 Bulan"</em>.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Call to Action Footer -->
            <div class="card border-0 rounded-4 p-4 text-center text-white mb-4 shadow" style="background: linear-gradient(135deg, var(--kinerja-green) 0%, var(--kinerja-green-dark) 100%);">
                <h4 class="fw-bold mb-2 font-heading">Siap Memulai Pendampingan Keluarga Sasaran?</h4>
                <p class="text-white-50 mb-4 mx-auto" style="max-width: 620px; font-size: 0.95rem;">
                    Buka menu Alokasi Wilayah sekarang, pilih keluarga sasaran di sekitar domisili Anda, dan jadilah bagian dari ikhtiar bersama mewujudkan Jawa Barat Bebas Stunting.
                </p>
                <div class="d-flex justify-content-center gap-2">
                    <a href="{{ route('allocations.index') }}" class="btn btn-warning text-dark fw-bold px-4 py-2 rounded-pill shadow-sm">
                        <i class="bi bi-geo-alt-fill me-1"></i> Buka Menu Pilih Sasaran
                    </a>
                    <a href="{{ route('dashboard') }}" class="btn btn-outline-light fw-semibold px-4 py-2 rounded-pill">
                        Kembali ke Dashboard
                    </a>
                </div>
            </div>

        </div>

        <!-- ========================================== -->
        <!-- TAB 2: KUOTA & SASARAN -->
        <!-- ========================================== -->
        <div class="tab-pane fade" id="tab-kuota" role="tabpanel">
            <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="badge rounded-circle bg-success text-white p-3 fs-5">1</div>
                    <div>
                        <h4 class="fw-bold text-dark mb-0 font-heading">Rincian Penetapan Kuota & Pemilihan Sasaran</h4>
                        <p class="text-muted small mb-0">Aturan beban tugas ASN sesuai jabatan dan radius domisili.</p>
                    </div>
                </div>
                <hr>
                <div class="row g-4">
                    <div class="col-md-6">
                        <h6 class="fw-bold text-dark mb-2">Hierarki Kuota Resmi Pemprov Jabar:</h6>
                        <ul class="list-group list-group-flush small">
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span><i class="bi bi-award-fill text-warning me-1"></i> Eselon II / JPT & Sekda</span>
                                <span class="badge bg-success rounded-pill px-3 py-1.5">10 Sasaran</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span><i class="bi bi-person-fill me-1"></i> Eselon III / Administrator</span>
                                <span class="badge bg-primary rounded-pill px-3 py-1.5">5 Sasaran</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span><i class="bi bi-person-badge-fill me-1"></i> JF Ahli Utama & JF Ahli Madya</span>
                                <span class="badge bg-primary rounded-pill px-3 py-1.5">5 Sasaran</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span><i class="bi bi-person me-1"></i> Eselon IV / Pengawas</span>
                                <span class="badge bg-secondary rounded-pill px-3 py-1.5">1 Sasaran</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span><i class="bi bi-person me-1"></i> JF Ahli Muda</span>
                                <span class="badge bg-secondary rounded-pill px-3 py-1.5">1 Sasaran</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span><i class="bi bi-person me-1"></i> JF Ahli Pertama & Pelaksana</span>
                                <span class="badge bg-secondary rounded-pill px-3 py-1.5">1 Sasaran</span>
                            </li>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3.5 bg-light rounded-3 border h-100">
                            <h6 class="fw-bold text-dark mb-2">Tips Pemilihan Berbasis Domisili:</h6>
                            <p class="text-muted small mb-3">
                                Gunakan fitur filter wilayah di halaman Alokasi Wilayah untuk menemukan sasaran di kelurahan tempat Anda tinggal. Bila di kelurahan Anda seluruh sasaran telah teralokasikan, pilih sasaran di kecamatan terdekat.
                            </p>
                            <a href="{{ route('allocations.index') }}" class="btn btn-success btn-sm rounded-pill px-3">
                                <i class="bi bi-geo-alt-fill me-1"></i> Buka Peta Alokasi Wilayah
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- TAB 3: KUNJUNGAN RUMAH -->
        <!-- ========================================== -->
        <div class="tab-pane fade" id="tab-visit" role="tabpanel">
            <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="badge rounded-circle bg-primary text-white p-3 fs-5">2</div>
                    <div>
                        <h4 class="fw-bold text-dark mb-0 font-heading">Panduan Kunjungan Rumah (Home Visit)</h4>
                        <p class="text-muted small mb-0">Etika kunjungan, verifikasi data, dan pencatatan log kunjungan berfoto.</p>
                    </div>
                </div>
                <hr>
                <div class="row g-4">
                    <div class="col-md-7">
                        <h6 class="fw-bold text-dark mb-2">Checklist Verifikasi Faktual Saat Kunjungan:</h6>
                        <div class="d-flex flex-column gap-2 small text-muted">
                            <div class="p-2.5 border rounded-2 bg-white">
                                <i class="bi bi-check2-square text-success me-1.5"></i> <strong>Konfirmasi NIK & Kartu Keluarga:</strong> Cocokkan identitas sasaran dengan data yang ada di aplikasi.
                            </div>
                            <div class="p-2.5 border rounded-2 bg-white">
                                <i class="bi bi-check2-square text-success me-1.5"></i> <strong>Kondisi Fisik & Tumbuh Kembang:</strong> Tanyakan apakah anak aktif bermain atau sering sakit (batuk, pilek, diare).
                            </div>
                            <div class="p-2.5 border rounded-2 bg-white">
                                <i class="bi bi-check2-square text-success me-1.5"></i> <strong>Kondisi Sanitasi & Air Bersih:</strong> Amati ketersediaan jamban sehat dan sumber air minum keluarga.
                            </div>
                            <div class="p-2.5 border rounded-2 bg-white">
                                <i class="bi bi-check2-square text-success me-1.5"></i> <strong>Riwayat Posyandu & Buku KIA:</strong> Periksa Buku KIA sasaran untuk melihat tren penimbangan terakhir.
                            </div>
                        </div>
                    </div>
                    <div class="col-md-5">
                        <div class="p-3.5 bg-light rounded-3 border h-100">
                            <h6 class="fw-bold text-dark mb-2">Ketentuan Foto Kunjungan:</h6>
                            <ul class="text-muted small ps-3 mb-3">
                                <li>Foto memuat ASN dan sasaran / orang tua secara jelas.</li>
                                <li>Boleh menyertakan Kader Posyandu / Bidan Desa pendamping.</li>
                                <li>Hindari foto yang menonjolkan bagian tubuh sensitif anak (jaga privasi).</li>
                                <li>Format file: JPG, JPEG, atau PNG (maksimal 2MB).</li>
                            </ul>
                            <a href="{{ route('visits.index') }}" class="btn btn-primary btn-sm rounded-pill px-3">
                                <i class="bi bi-camera-fill me-1"></i> Form Log Kunjungan
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- TAB 4: DISTRIBUSI TELUR -->
        <!-- ========================================== -->
        <div class="tab-pane fade" id="tab-egg" role="tabpanel">
            <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="badge rounded-circle bg-warning text-dark p-3 fs-5">3</div>
                    <div>
                        <h4 class="fw-bold text-dark mb-0 font-heading">Prosedur Distribusi 2 Butir Telur per Hari</h4>
                        <p class="text-muted small mb-0">Standar intervensi protein hewani, pencatatan log, dan perhitungan kepatuhan.</p>
                    </div>
                </div>
                <hr>
                <div class="row g-4">
                    <div class="col-md-6">
                        <div class="p-3 bg-warning bg-opacity-10 border rounded-3 mb-3">
                            <h6 class="fw-bold text-dark mb-1">Kenapa Harus 2 Butir Telur Setiap Hari?</h6>
                            <p class="text-muted small mb-0">
                                2 butir telur ayam ras menyumbang sekitar 12-14 gram protein bermutu tinggi, 140 kkal energi, serta mikronutrien penting (kolin, zinc, zat besi, vitamin A dan D) yang langsung diserap tubuh balita untuk memicu lonjakan pertumbuhan linear (mencegah stunting/kerdil).
                            </p>
                        </div>
                        <h6 class="fw-bold text-dark mb-2">Tata Cara Pengemasan Telur:</h6>
                        <ul class="text-muted small ps-3 mb-0">
                            <li>Pastikan cangkang telur bersih, tidak retak, dan tidak berbau.</li>
                            <li>Gunakan tray karton atau wadah pelindung agar telur tidak pecah saat perjalanan.</li>
                            <li>Bila dititipkan via Kader, pastikan ada tanda terima atau konfirmasi WhatsApp.</li>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3.5 bg-light rounded-3 border h-100">
                            <h6 class="fw-bold text-dark mb-2">Simulasi Kebutuhan Telur:</h6>
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered bg-white small mb-3">
                                    <thead>
                                        <tr class="table-light">
                                            <th>Periode Serah</th>
                                            <th class="text-center">Jumlah Butir</th>
                                            <th>Keterangan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td>Mingguan</td>
                                            <td class="text-center fw-bold">14 Butir</td>
                                            <td class="text-muted">Untuk 7 hari konsumsi</td>
                                        </tr>
                                        <tr>
                                            <td>Dua Mingguan</td>
                                            <td class="text-center fw-bold">28 - 30 Butir</td>
                                            <td class="text-muted">Untuk 14-15 hari konsumsi</td>
                                        </tr>
                                        <tr>
                                            <td>Bulanan</td>
                                            <td class="text-center fw-bold">60 Butir</td>
                                            <td class="text-muted">Untuk 30 hari penuh (1 rak)</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <a href="{{ route('eggs.index') }}" class="btn btn-warning text-dark btn-sm rounded-pill px-3">
                                <i class="bi bi-egg-fried me-1"></i> Catat Distribusi Telur
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- TAB 5: 28 BUTIR DAFTAR TILIK -->
        <!-- ========================================== -->
        <div class="tab-pane fade" id="tab-tilik" role="tabpanel">
            <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="badge rounded-circle bg-teal text-white p-3 fs-5" style="background-color: #0d9488;">4</div>
                    <div>
                        <h4 class="fw-bold text-dark mb-0 font-heading">Instrumen Baku Daftar Tilik Pemantauan</h4>
                        <p class="text-muted small mb-0">28 Butir Balita Gizi Kurang & 20 Butir Ibu Hamil KEK.</p>
                    </div>
                </div>
                <hr>
                
                <div class="row g-4">
                    <div class="col-12">
                        <h5 class="fw-bold text-dark mb-2">Rincian 28 Butir Instrumen Balita Gizi Kurang:</h5>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <div class="p-3 border rounded-3 bg-white h-100">
                                    <div class="fw-bold text-primary small mb-1">Bagian I & II (Butir 1-9)</div>
                                    <div class="text-muted small" style="font-size: 0.775rem;">
                                        Kunjungan keluarga, kesediaan orang tua, ketepatan intervensi pangan, kepatuhan 2 butir telur/hari, identifikasi kendala makan anak.
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-3 border rounded-3 bg-white h-100">
                                    <div class="fw-bold text-success small mb-1">Bagian III & IV (Butir 10-20)</div>
                                    <div class="text-muted small" style="font-size: 0.775rem;">
                                        Pola makan & frekuensi, variasi lauk hewani, penimbangan BB/TB bulanan, pengisian grafik Buku KIA, evaluasi kenaikan berat badan.
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-3 border rounded-3 bg-white h-100">
                                    <div class="fw-bold text-warning-emphasis small mb-1">Bagian V & VI (Butir 21-28)</div>
                                    <div class="text-muted small" style="font-size: 0.775rem;">
                                        Pola asuh bersih sehat (CTPS, sanitasi), kelengkapan imunisasi dasar, koordinasi Puskesmas/Kader, dan kesepakatan tindak lanjut.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 mt-4">
                        <div class="p-3.5 bg-light rounded-3 border">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <h6 class="fw-bold text-dark mb-0">Cara Mengisi Form Daftar Tilik di Aplikasi:</h6>
                                <a href="{{ route('interventions.screening') }}" class="btn btn-sm btn-outline-success rounded-pill px-3">
                                    Buka Halaman Peran ASN
                                </a>
                            </div>
                            <p class="text-muted small mb-0">
                                Klik tombol <strong>"Daftar Tilik"</strong> pada sasaran yang Anda dampingi di halaman Peran ASN atau Dashboard. Form modal interaktif akan terbuka dengan pilihan instrumen otomatis (Balita atau Bumil). Cukup centang jawaban "Ya/Tidak", tuliskan temuan utama, dan klik simpan.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- TAB 6: SELESAI PENDAMPINGAN -->
        <!-- ========================================== -->
        <div class="tab-pane fade" id="tab-selesai" role="tabpanel">
            <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="badge rounded-circle bg-success text-white p-3 fs-5">5</div>
                    <div>
                        <h4 class="fw-bold text-dark mb-0 font-heading">Pernyataan Selesai Pendampingan (Graduation)</h4>
                        <p class="text-muted small mb-0">Kriteria kelulusan sasaran mandiri dan pembebasan kuota ASN.</p>
                    </div>
                </div>
                <hr>
                
                <div class="row g-4">
                    <div class="col-md-6">
                        <div class="p-3.5 border rounded-3 bg-success bg-opacity-10 mb-3">
                            <h6 class="fw-bold text-success mb-2"><i class="bi bi-award-fill me-1"></i> Indikator Sukses Kelulusan:</h6>
                            <ul class="text-muted small ps-3 mb-0" style="line-height: 1.8;">
                                <li><strong>Balita:</strong> Grafik KMS berada di pita hijau (Status Gizi Baik/Normal) pada 2-3 bulan penimbangan berturut-turut.</li>
                                <li><strong>Bumil KEK:</strong> Telah bersalin selamat di faskes dengan Bayi Berat Lahir Normal (BBLN $\ge 2.500$ gram), LiLA ibu normal ($\ge 23,5$ cm).</li>
                                <li><strong>Kepatuhan Telur:</strong> Pemenuhan telur telah mencapai target periode pendampingan.</li>
                                <li><strong>Kemandirian:</strong> Keluarga mampu melanjutkan pemenuhan nutrisi secara swadaya.</li>
                            </ul>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="p-3.5 bg-light rounded-3 border h-100">
                            <h6 class="fw-bold text-dark mb-2">Langkah Pelepasan Kuota di Sistem:</h6>
                            <p class="text-muted small mb-3">
                                Ketika sasaran telah dinyatakan lulus, ASN mengklik tombol <strong>"Selesaikan Pendampingan"</strong> pada kartu sasaran. Status sasaran akan berganti menjadi <span class="badge bg-success">Completed</span> dan slot kuota ASN Anda secara otomatis akan terbuka kembali (+1 kuota tersedia) untuk mendampingi sasaran prioritas baru lainnya.
                            </p>
                            <a href="{{ route('allocations.index') }}" class="btn btn-success btn-sm rounded-pill px-3">
                                <i class="bi bi-check2-circle me-1"></i> Buka Menu Alokasi Sasaran
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>
@endsection

@push('styles')
<style>
    .transition-hover {
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .transition-hover:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.08);
    }
    .shadow-xs {
        box-shadow: 0 1px 3px rgba(0,0,0,0.04);
    }
</style>
@endpush
