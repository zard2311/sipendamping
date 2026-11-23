@extends('layouts.app')

@section('title', 'Peran ASN Pendamping - 1 ASN 1 Bumil/Balita Jabar')

@section('content')
<!-- Header & Brand Jabar Istimewa -->
<div class="card card-custom border-0 shadow-sm mb-4 overflow-hidden" style="background: linear-gradient(135deg, #0d5f38 0%, #198754 50%, #20c997 100%); color: white; border-radius: 20px;">
    <div class="card-body p-4 p-md-5 position-relative">
        <div class="row align-items-center">
            <div class="col-lg-8">
                <div class="d-inline-flex align-items-center bg-white bg-opacity-20 px-3 py-1 rounded-pill mb-3">
                    <span class="badge bg-warning text-dark fw-bold me-2 px-2 py-1">AKSI</span>
                    <span class="small fw-semibold">Aksi Sayang Ibu Hamil dan Balita — Jabar Istimewa</span>
                </div>
                <h1 class="display-6 fw-bold mb-2">1 ASN 1 Ibu Hamil / Balita Bermasalah Gizi</h1>
                <p class="lead fs-6 mb-3 opacity-90">
                    Kolaborasi ASN Pemerintah Provinsi Jawa Barat, Puskesmas, dan masyarakat untuk mendampingi ibu hamil dan balita bermasalah gizi.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <span class="badge bg-light text-success fw-bold px-3 py-2 rounded-pill fs-7">
                        <i class="bi bi-heart-fill me-1 text-danger"></i> DAMPINGI
                    </span>
                    <span class="badge bg-light text-success fw-bold px-3 py-2 rounded-pill fs-7">
                        <i class="bi bi-eye-fill me-1 text-primary"></i> PANTAU
                    </span>
                    <span class="badge bg-light text-success fw-bold px-3 py-2 rounded-pill fs-7">
                        <i class="bi bi-egg-fried me-1 text-warning"></i> PASTIKAN GIZI TERPENUHI
                    </span>
                </div>
            </div>
            <div class="col-lg-4 text-lg-end mt-4 mt-lg-0">
                <div class="p-3 bg-white bg-opacity-10 rounded-4 border border-white border-opacity-25 text-start">
                    <div class="small fw-semibold text-warning mb-1">Motto Gerakan:</div>
                    <div class="fw-bold fs-6 fst-italic">"Bersama, wujudkan ibu hamil dan balita Cageur, Generasi Jabar Istimewa"</div>
                    <div class="mt-3 d-flex gap-2">
                        <a href="{{ route('interventions.index') }}" class="btn btn-warning btn-sm rounded-pill px-3 fw-bold shadow-sm">
                            <i class="bi bi-journal-check me-1"></i> Rekap PMT & Telur
                        </a>
                        <a href="{{ route('targets.index') }}" class="btn btn-outline-light btn-sm rounded-pill px-3 fw-semibold">
                            <i class="bi bi-people me-1"></i> Data Sasaran
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ============================================================== -->
<!-- BAGIAN 1: MEKANISME PENDAMPINGAN ASN (5 TAHAP ALUR SIKLUS)     -->
<!-- ============================================================== -->
<div class="card card-custom border-0 shadow-sm mb-4" style="border-radius: 16px;">
    <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h4 class="fw-bold text-dark m-0">
                    <i class="bi bi-arrow-repeat text-success me-2"></i>Mekanisme Pendampingan ASN
                </h4>
                <p class="text-muted small m-0">Siklus terpadu pendampingan keluarga berkesinambungan bersama Puskesmas dan aparat wilayah</p>
            </div>
            <span class="badge bg-success bg-opacity-10 text-success px-3 py-2 rounded-pill fw-semibold">
                Siklus Berkelanjutan (5 Tahap)
            </span>
        </div>
    </div>
    <div class="card-body p-4">
        <div class="row g-3 text-center">
            <!-- Tahap 1 -->
            <div class="col-md-2 col-sm-6">
                <div class="p-3 rounded-4 bg-light h-100 border border-2 border-danger border-opacity-25 d-flex flex-column justify-content-between">
                    <div>
                        <div class="badge bg-danger text-white rounded-circle p-2 fs-6 mb-2" style="width: 38px; height: 38px; line-height: 22px;">1</div>
                        <h6 class="fw-bold text-danger mb-2">Konfirmasi ke Puskesmas</h6>
                        <p class="small text-muted mb-0" style="font-size: 0.8rem;">
                            Pastikan sasaran ibu hamil / balita bermasalah gizi, layanan yang dibutuhkan, dan layanan yang sudah diterima.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Tahap 2 -->
            <div class="col-md-2 col-sm-6">
                <div class="p-3 rounded-4 bg-light h-100 border border-2 border-primary border-opacity-25 d-flex flex-column justify-content-between">
                    <div>
                        <div class="badge bg-primary text-white rounded-circle p-2 fs-6 mb-2" style="width: 38px; height: 38px; line-height: 22px;">2</div>
                        <h6 class="fw-bold text-primary mb-2">Koordinasi Wilayah</h6>
                        <p class="small text-muted mb-0" style="font-size: 0.8rem;">
                            Koordinasi dengan pengurus Desa / Kelurahan, RW / RT untuk memastikan alamat dan status sosial keluarga sasaran.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Tahap 3 -->
            <div class="col-md-4 col-sm-12">
                <div class="p-3 rounded-4 bg-warning bg-opacity-10 h-100 border border-2 border-warning d-flex flex-column justify-content-between">
                    <div>
                        <div class="badge bg-warning text-dark rounded-circle p-2 fs-6 mb-2" style="width: 38px; height: 38px; line-height: 22px;">3</div>
                        <h6 class="fw-bold text-dark mb-2">Pendampingan ASN</h6>
                        <p class="small text-dark mb-2" style="font-size: 0.825rem;">
                            ASN mulai aktif melakukan pendampingan di lapangan menjalankan peran strategis:
                        </p>
                        <div class="d-flex justify-content-center gap-2">
                            <span class="badge bg-success px-2 py-1 rounded-pill small">6 Peran Balita</span>
                            <span class="badge bg-info text-dark px-2 py-1 rounded-pill small">8 Peran Bumil</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tahap 4 -->
            <div class="col-md-2 col-sm-6">
                <div class="p-3 rounded-4 bg-light h-100 border border-2 border-info border-opacity-25 d-flex flex-column justify-content-between">
                    <div>
                        <div class="badge bg-info text-dark rounded-circle p-2 fs-6 mb-2" style="width: 38px; height: 38px; line-height: 22px;">4</div>
                        <h6 class="fw-bold text-dark mb-2">Laporan Hasil</h6>
                        <p class="small text-muted mb-0" style="font-size: 0.8rem;">
                            Laporkan kemajuan status kesehatan, kepatuhan PMT / TTD, dan kendala lainnya kepada pihak Puskesmas.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Tahap 5 -->
            <div class="col-md-2 col-sm-6">
                <div class="p-3 rounded-4 bg-light h-100 border border-2 border-success border-opacity-25 d-flex flex-column justify-content-between">
                    <div>
                        <div class="badge bg-success text-white rounded-circle p-2 fs-6 mb-2" style="width: 38px; height: 38px; line-height: 22px;">5</div>
                        <h6 class="fw-bold text-success mb-2">Sasaran Berikutnya</h6>
                        <p class="small text-muted mb-0" style="font-size: 0.8rem;">
                            Puskesmas memberikan sasaran ibu hamil / balita lain yang belum pernah didampingi. <em>(Siklus berlanjut)</em>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ============================================================== -->
<!-- BAGIAN 2: PANDUAN LENGKAP PERAN ASN (BALITA & IBU HAMIL)       -->
<!-- ============================================================== -->
<div class="row g-4 mb-4">
    <!-- Kolom Kiri: 6 PERAN ASN DALAM PENDAMPINGAN BALITA -->
    <div class="col-lg-6">
        <div class="card card-custom border-0 shadow-sm h-100" style="border-radius: 16px;">
            <div class="card-header bg-success text-white py-3 px-4 d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center">
                    <span class="fs-4 me-2">👶</span>
                    <h5 class="fw-bold m-0">Peran ASN dalam Pendampingan Balita</h5>
                </div>
                <span class="badge bg-white text-success fw-bold px-3 py-1 rounded-pill">6 Poin Kunci</span>
            </div>
            <div class="card-body p-4">
                <ul class="list-unstyled mb-0 d-flex flex-column gap-3">
                    <li class="d-flex align-items-start p-3 bg-light rounded-3 border-start border-4 border-success">
                        <span class="badge bg-success rounded-circle me-3 p-2 fw-bold" style="width: 28px; height: 28px; line-height: 14px;">1</span>
                        <div>
                            <strong class="text-dark d-block mb-1">Mendampingi Kehadiran Posyandu Bulanan</strong>
                            <p class="small text-muted mb-0">
                                Memastikan, mengingatkan, dan mendampingi Balita datang ke Posyandu setiap bulan untuk dipantau pertumbuhan dan perkembangannya. ASN wajib mengetahui jadwal Posyandu sasaran yang didampingi.
                            </p>
                        </div>
                    </li>

                    <li class="d-flex align-items-start p-3 bg-light rounded-3 border-start border-4 border-warning">
                        <span class="badge bg-warning text-dark rounded-circle me-3 p-2 fw-bold" style="width: 28px; height: 28px; line-height: 14px;">2</span>
                        <div>
                            <strong class="text-dark d-block mb-1">Memastikan Penerimaan PMT Lokal Pemulihan (56 Hari)</strong>
                            <p class="small text-muted mb-0">
                                Mengetahui apakah balita gizi kurang yang didampingi telah mendapatkan Pemberian Makanan Tambahan (PMT) Lokal Pemulihan dari Puskesmas atau pihak lain selama 56 hari. Jika belum, segera laporkan ke Puskesmas / RT / RW / Kelurahan / Desa.
                            </p>
                        </div>
                    </li>

                    <li class="d-flex align-items-start p-3 bg-light rounded-3 border-start border-4 border-primary">
                        <span class="badge bg-primary text-white rounded-circle me-3 p-2 fw-bold" style="width: 28px; height: 28px; line-height: 14px;">3</span>
                        <div>
                            <strong class="text-dark d-block mb-1">Konsumsi PMT Sebagai Makanan Penambah</strong>
                            <p class="small text-muted mb-0">
                                Memastikan balita sasaran mengonsumsi PMT Pemulihannya sebagai penambah makanan bergizi harian, <strong>bukan menggantikan makanan utama sekali</strong>.
                            </p>
                        </div>
                    </li>

                    <li class="d-flex align-items-start p-3 bg-light rounded-3 border-start border-4 border-danger">
                        <span class="badge bg-danger text-white rounded-circle me-3 p-2 fw-bold" style="width: 28px; height: 28px; line-height: 14px;">4</span>
                        <div>
                            <strong class="text-dark d-block mb-1">Tatalaksana & Kepatuhan Terapi Gizi Buruk (MTG)</strong>
                            <p class="small text-muted mb-0">
                                Mengetahui apakah balita gizi buruk sudah mendapatkan tatalaksana klinis; jika sudah, pantau ketat kepatuhan terapi gizinya yaitu Makanan Terapi Gizi (MTG) yang diberikan oleh Puskesmas / Rumah Sakit.
                            </p>
                        </div>
                    </li>

                    <li class="d-flex align-items-start p-3 bg-light rounded-3 border-start border-4 border-info">
                        <span class="badge bg-info text-dark rounded-circle me-3 p-2 fw-bold" style="width: 28px; height: 28px; line-height: 14px;">5</span>
                        <div>
                            <strong class="text-dark d-block mb-1">Pemantauan Berat Badan Setiap Minggu</strong>
                            <p class="small text-muted mb-0">
                                Mengingatkan Kader, Petugas, serta orang tua sasaran bahwa berat badan balita bermasalah gizi harus dipantau dan ditimbang rutin setiap minggu.
                            </p>
                        </div>
                    </li>

                    <li class="d-flex align-items-start p-3 bg-light rounded-3 border-start border-4 border-secondary">
                        <span class="badge bg-secondary text-white rounded-circle me-3 p-2 fw-bold" style="width: 28px; height: 28px; line-height: 14px;">6</span>
                        <div>
                            <strong class="text-dark d-block mb-1">Edukasi Kesehatan & Komunikasi Informasi Edukasi (KIE)</strong>
                            <p class="small text-muted mb-0">
                                Memberikan edukasi secara langsung ataupun menggunakan media KIE resmi yang didapat dari Posyandu / Puskesmas terkait kesehatan anak, ASI eksklusif, dan sanitasi lingkungan.
                            </p>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Kolom Kanan: 8 PERAN ASN DALAM PENDAMPINGAN IBU HAMIL (BUMIL) -->
    <div class="col-lg-6">
        <div class="card card-custom border-0 shadow-sm h-100" style="border-radius: 16px;">
            <div class="card-header bg-primary text-white py-3 px-4 d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center">
                    <span class="fs-4 me-2">🤰</span>
                    <h5 class="fw-bold m-0">Peran ASN dalam Pendampingan Bumil</h5>
                </div>
                <span class="badge bg-white text-primary fw-bold px-3 py-1 rounded-pill">8 Poin Kunci</span>
            </div>
            <div class="card-body p-4">
                <ul class="list-unstyled mb-0 d-flex flex-column gap-3">
                    <li class="d-flex align-items-start p-3 bg-light rounded-3 border-start border-4 border-primary">
                        <span class="badge bg-primary rounded-circle me-3 p-2 fw-bold" style="width: 28px; height: 28px; line-height: 14px;">1</span>
                        <div>
                            <strong class="text-dark d-block">Memastikan ibu hamil mengetahui jadwal pemeriksaan (ANC).</strong>
                            <small class="text-muted">Pemeriksaan antenatal minimal 6 kali selama kehamilan (2 kali di Trimester 1, 1 kali di Trimester 2, 3 kali di Trimester 3).</small>
                        </div>
                    </li>

                    <li class="d-flex align-items-start p-3 bg-light rounded-3 border-start border-4 border-primary">
                        <span class="badge bg-primary rounded-circle me-3 p-2 fw-bold" style="width: 28px; height: 28px; line-height: 14px;">2</span>
                        <div>
                            <strong class="text-dark d-block">Memastikan ibu hamil datang ke fasilitas kesehatan.</strong>
                            <small class="text-muted">Mendorong dan memfasilitasi kehadiran pemeriksaan di Puskesmas, Klinik, atau Bidan Desa.</small>
                        </div>
                    </li>

                    <li class="d-flex align-items-start p-3 bg-light rounded-3 border-start border-4 border-danger">
                        <span class="badge bg-danger rounded-circle me-3 p-2 fw-bold" style="width: 28px; height: 28px; line-height: 14px;">3</span>
                        <div>
                            <strong class="text-dark d-block">Memastikan ibu hamil memahami tanda bahaya kehamilan.</strong>
                            <small class="text-muted">Waspadai perdarahan, sakit kepala hebat, pandangan kabur, kejang, bengkak ekstrem, dan demam tinggi.</small>
                        </div>
                    </li>

                    <li class="d-flex align-items-start p-3 bg-light rounded-3 border-start border-4 border-warning">
                        <span class="badge bg-warning text-dark rounded-circle me-3 p-2 fw-bold" style="width: 28px; height: 28px; line-height: 14px;">4</span>
                        <div>
                            <strong class="text-dark d-block">Memastikan ibu hamil mendapatkan TTD dan patuh anjuran nakes.</strong>
                            <small class="text-muted">Konsumsi rutin minimal 90 butir Tablet Tambah Darah (TTD) selama kehamilan guna mencegah anemia.</small>
                        </div>
                    </li>

                    <li class="d-flex align-items-start p-3 bg-light rounded-3 border-start border-4 border-danger">
                        <span class="badge bg-danger rounded-circle me-3 p-2 fw-bold" style="width: 28px; height: 28px; line-height: 14px;">5</span>
                        <div>
                            <strong class="text-dark d-block">Memastikan ibu hamil dengan risiko tidak terlewat dalam pemantauan.</strong>
                            <small class="text-muted">Perhatian khusus untuk ibu hamil KEK (LiLA &lt; 23.5 cm), anemia (Hb &lt; 11 g/dL), dan usia berisiko.</small>
                        </div>
                    </li>

                    <li class="d-flex align-items-start p-3 bg-light rounded-3 border-start border-4 border-info">
                        <span class="badge bg-info text-dark rounded-circle me-3 p-2 fw-bold" style="width: 28px; height: 28px; line-height: 14px;">6</span>
                        <div>
                            <strong class="text-dark d-block">Memastikan bila ada masalah segera terhubung dengan Bidan / Puskesmas.</strong>
                            <small class="text-muted">Membantu kontak darurat dan pelaporan langsung kepada bidan pembina desa atau faskes terdekat.</small>
                        </div>
                    </li>

                    <li class="d-flex align-items-start p-3 bg-light rounded-3 border-start border-4 border-success">
                        <span class="badge bg-success rounded-circle me-3 p-2 fw-bold" style="width: 28px; height: 28px; line-height: 14px;">7</span>
                        <div>
                            <strong class="text-dark d-block">Memastikan keluarga ibu memiliki rencana persalinan dan rujukan (P4K).</strong>
                            <small class="text-muted">Menyiapkan donor darah, transportasi siaga, tabungan persalinan, dan penentuan penolong persalinan.</small>
                        </div>
                    </li>

                    <li class="d-flex align-items-start p-3 bg-light rounded-3 border-start border-4 border-success">
                        <span class="badge bg-success rounded-circle me-3 p-2 fw-bold" style="width: 28px; height: 28px; line-height: 14px;">8</span>
                        <div>
                            <strong class="text-dark d-block">Memastikan kondisi ibu dan bayi dipantau sampai masa nifas.</strong>
                            <small class="text-muted">Pengawalan kunjungan nifas (KF), inisiasi menyusu dini (IMD), dan pemberian ASI eksklusif sejak lahir.</small>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- ============================================================== -->
<!-- BAGIAN 3: KENALI STATUS GIZI BALITA & DEFINISI KLINIS          -->
<!-- ============================================================== -->
<div class="card card-custom border-0 shadow-sm mb-4" style="border-radius: 16px;">
    <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
        <h4 class="fw-bold text-dark m-0">
            <i class="bi bi-activity text-danger me-2"></i>Kenali Status Gizi Balita & Ibu Hamil
        </h4>
        <small class="text-muted">Panduan parameter klinis dan instrumen skrining yang perlu diketahui oleh ASN Pendamping</small>
    </div>
    <div class="card-body p-4">
        <div class="row g-4 align-items-center">
            <!-- Balita Gizi Kurang -->
            <div class="col-md-4">
                <div class="p-3 rounded-4 bg-warning bg-opacity-10 border border-warning h-100">
                    <div class="d-flex align-items-center mb-2">
                        <span class="badge bg-warning text-dark p-2 rounded-circle me-2 fs-6">⚠️</span>
                        <h6 class="fw-bold text-dark m-0">Apa Itu Balita Gizi Kurang?</h6>
                    </div>
                    <p class="small text-muted mb-2">
                        Balita dengan status gizi berdasarkan indeks <strong>BB/PB</strong> atau <strong>BB/TB</strong> berada pada:
                    </p>
                    <div class="bg-white p-2 rounded-3 border text-center mb-2">
                        <strong class="text-warning fs-6">Z-Skor -3 SD sampai dengan &lt; -2 SD</strong>
                    </div>
                    <div class="small text-muted">
                        <i class="bi bi-rulers me-1 text-warning"></i> Skrining LiLA (6-59 bln): <strong class="text-dark">11,5 - &lt; 12,5 cm</strong>
                    </div>
                </div>
            </div>

            <!-- Balita Gizi Buruk -->
            <div class="col-md-4">
                <div class="p-3 rounded-4 bg-danger bg-opacity-10 border border-danger h-100">
                    <div class="d-flex align-items-center mb-2">
                        <span class="badge bg-danger text-white p-2 rounded-circle me-2 fs-6">🚨</span>
                        <h6 class="fw-bold text-danger m-0">Apa Itu Balita Gizi Buruk?</h6>
                    </div>
                    <p class="small text-muted mb-2">
                        Balita dengan indeks <strong>BB/PB</strong> atau <strong>BB/TB</strong> berada pada:
                    </p>
                    <div class="bg-white p-2 rounded-3 border text-center mb-2">
                        <strong class="text-danger fs-6">Z-Skor &lt; -3 SD</strong>
                    </div>
                    <div class="small text-muted">
                        <i class="bi bi-exclamation-triangle-fill text-danger me-1"></i> LiLA: <strong class="text-danger">&lt; 11,5 cm</strong> atau terdapat <strong>edema minimal pada kedua punggung kaki</strong>.
                    </div>
                </div>
            </div>

            <!-- Ibu Hamil KEK -->
            <div class="col-md-4">
                <div class="p-3 rounded-4 bg-primary bg-opacity-10 border border-primary h-100">
                    <div class="d-flex align-items-center mb-2">
                        <span class="badge bg-primary text-white p-2 rounded-circle me-2 fs-6">🤰</span>
                        <h6 class="fw-bold text-primary m-0">Apa Itu Bumil KEK?</h6>
                    </div>
                    <p class="small text-muted mb-2">
                        Ibu hamil mengalami <strong>Kurang Energi Kronis (KEK)</strong> dengan batas indikator klinis utama:
                    </p>
                    <div class="bg-white p-2 rounded-3 border text-center mb-2">
                        <strong class="text-primary fs-6">LiLA &lt; 23,5 cm</strong>
                    </div>
                    <div class="small text-muted">
                        <i class="bi bi-droplet-fill text-danger me-1"></i> Waspadai risiko <strong>Anemia (Hb &lt; 11.0 g/dL)</strong> yang memperparah kondisi janin.
                    </div>
                </div>
            </div>
        </div>

        <div class="alert alert-light border mt-4 mb-0 p-3 rounded-3 small text-muted d-flex align-items-center">
            <i class="bi bi-info-circle-fill text-primary fs-5 me-2"></i>
            <div>
                <strong>Catatan Penting Pelaksanaan Pendampingan:</strong> Penilaian status gizi klinis resmi dilakukan oleh tenaga kesehatan (Dokter / Bidan / Nutrisionis Puskesmas). LiLA digunakan sebagai alat skrining awal deteksi cepat di masyarakat. Dipantau tinggi badan dan berat badan setiap bulan di Posyandu.
            </div>
        </div>
    </div>
</div>

<!-- ============================================================== -->
<!-- BAGIAN 4: FORM INPUT PELAKSANAAN PERAN PENDAMPINGAN MANDIRI   -->
<!-- ============================================================== -->
<div class="card card-custom p-4 shadow-sm border-0" style="border-radius: 16px;">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold brand-font text-dark m-0">
                <i class="bi bi-clipboard2-check-fill text-success me-2"></i>Lembar Kerja & Laporan Peran Pendampingan ASN
            </h5>
            <small class="text-muted">Pilih sasaran dampingan Anda dan catat pelaksanaan peran serta kendala untuk diteruskan ke Puskesmas (Tahap 4 Mekanisme)</small>
        </div>
    </div>

    <form action="{{ route('interventions.generate') }}" method="POST">
        @csrf
        <div class="mb-3">
            <label class="form-label fw-bold">Pilih Sasaran Dampingan Anda:</label>
            <select name="assignment_id" class="form-select form-select-lg fs-6 shadow-none" id="assignmentSelect" required>
                <option value="">-- Pilih Sasaran Dampingan Aktif --</option>
                @foreach($assignments as $assign)
                    @php
                        $targetItem = $assign->items->first();
                        $targetName = $targetItem?->target_type === 'child' ? ($targetItem->child->member->name ?? 'Anak') : ($targetItem->pregnantMother->member->name ?? 'Ibu Hamil');
                        $typeLabel = $targetItem?->target_type === 'child' ? 'Balita Gizi Kurang' : 'Ibu Hamil KEK';
                    @endphp
                    <option value="{{ $assign->id }}">
                        {{ $targetName }} ({{ $typeLabel }}) — {{ $assign->family->village->name ?? '-' }}, Kec. {{ $assign->family->village->subDistrict->name ?? '-' }} (Pendamping: {{ $assign->asnProfile->name ?? '-' }})
                    </option>
                @endforeach
            </select>
        </div>

        <div class="row g-4 my-2">
            <!-- Checklist Pelaksanaan Peran Bumil -->
            <div class="col-md-6">
                <div class="p-3 border rounded-3 bg-light h-100">
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="is_bumil" value="1" id="is_bumil_check">
                        <label class="form-check-label fw-bold text-dark" for="is_bumil_check">🤰 Pelaksanaan Peran Bumil</label>
                    </div>

                    <div class="ms-3 mt-2">
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="anc" value="1" id="chk_anc">
                            <label class="form-check-label small" for="chk_anc">1. Memastikan jadwal & kehadiran pemeriksaan ANC ke faskes</label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="anemia" value="1" id="chk_anemia">
                            <label class="form-check-label small" for="chk_anemia">2. Memastikan pemahaman tanda bahaya & kepatuhan TTD</label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="kek" value="1" id="chk_kek" checked>
                            <label class="form-check-label small" for="chk_kek">3. Memastikan pemantauan bumil risiko tinggi KEK tidak terlewat</label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="akses" value="1" id="chk_akses">
                            <label class="form-check-label small" for="chk_akses">4. Menyiapkan rencana persalinan (P4K) & rujukan ke Puskesmas</label>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Checklist Pelaksanaan Peran Balita -->
            <div class="col-md-6">
                <div class="p-3 border rounded-3 bg-light h-100">
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="is_child" value="1" id="is_child_check" checked>
                        <label class="form-check-label fw-bold text-dark" for="is_child_check">👶 Pelaksanaan Peran Balita</label>
                    </div>

                    <div class="ms-3 mt-2">
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="wasting" value="1" id="chk_wasting" checked>
                            <label class="form-check-label small" for="chk_wasting">1. Memastikan kehadiran rutin penimbangan Posyandu bulanan</label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="stunting" value="1" id="chk_stunting">
                            <label class="form-check-label small" for="chk_stunting">2. Memastikan konsumsi PMT Lokal Pemulihan 56 hari / telur</label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="bb_tidak_naik" value="1" id="chk_bb">
                            <label class="form-check-label small" for="chk_bb">3. Memantau berat badan balita setiap minggu bersama kader</label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="sakit" value="1" id="chk_sakit">
                            <label class="form-check-label small" for="chk_sakit">4. Memberikan edukasi KIE gizi & tatalaksana rujukan bila sakit</label>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label fw-bold">Catatan Kemajuan / Kendala untuk Dilaporkan ke Puskesmas:</label>
            <textarea name="faktor_sosial" class="form-control" rows="3" placeholder="Tuliskan perkembangan nafsu makan, kepatuhan PMT/TTD, kendala ekonomi, atau catatan kesehatan yang perlu ditindaklanjuti Puskesmas..."></textarea>
        </div>

        <div class="text-end">
            <button type="submit" class="btn btn-success rounded-pill px-4 fw-bold shadow-sm">
                <i class="bi bi-send-check-fill me-1"></i> Simpan & Kirim Laporan Pendampingan
            </button>
        </div>
    </form>
</div>
@endsection

