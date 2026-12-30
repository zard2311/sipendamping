@extends('layouts.app')

@push('styles')
<style>
    #bumil-tab.active {
        background: linear-gradient(135deg, #d63384 0%, #ad1457 100%) !important;
        color: #ffffff !important;
        box-shadow: 0 4px 12px rgba(214, 51, 132, 0.35);
    }
    #bumil-tab:not(.active):hover {
        background-color: #fdf2f8 !important;
        color: #be185d !important;
    }
    .table-bumil-pink thead th {
        background-color: #fce7f3 !important;
        color: #9d174d !important;
        border-color: #fbcfe8 !important;
    }
</style>
@endpush

@section('title', 'Import Data Excel Sasaran & ASN - SIPENDAMPING')

@section('content')
<div class="container-fluid">
    <!-- Header Page -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h3 class="fw-bold text-dark m-0">
                <i class="bi bi-file-earmark-spreadsheet-fill text-success me-2"></i>Import Data Sasaran & ASN Pendamping
            </h3>
            <p class="text-muted m-0">Fasilitas migrasi dan sinkronisasi data massal Excel untuk sasaran balita gizi kurang, ibu hamil KEK, serta ASN pendamping se-Jawa Barat.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.asn.index') }}" class="btn btn-outline-secondary rounded-pill px-3 shadow-sm">
                <i class="bi bi-person-badge me-1"></i> Kelola ASN
            </a>
            <a href="{{ route('targets.index') }}" class="btn btn-outline-primary rounded-pill px-3 shadow-sm">
                <i class="bi bi-people me-1"></i> Data Sasaran
            </a>
        </div>
    </div>

    <!-- Alert Notifikasi / Hasil Impor -->
    @if(session('status'))
        <div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm p-3 mb-4" role="alert">
            <div class="d-flex align-items-center">
                <i class="bi bi-check-circle-fill fs-3 text-success me-3"></i>
                <div>
                    <h6 class="fw-bold m-0">{{ session('status') }}</h6>
                    @if(session('import_result'))
                        @php $res = session('import_result'); @endphp
                        <small class="text-muted">
                            Total diproses: <strong>{{ $res['processed'] }}</strong> baris | 
                            Berhasil disimpan: <strong class="text-success">{{ $res['success'] }}</strong>
                            @if(!empty($res['errors']))
                                | Kendala: <strong class="text-danger">{{ count($res['errors']) }} baris</strong>
                            @endif
                        </small>
                    @endif
                </div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show rounded-4 border-0 shadow-sm p-3 mb-4" role="alert">
            <div class="d-flex align-items-center">
                <i class="bi bi-exclamation-triangle-fill fs-3 text-danger me-3"></i>
                <div>
                    <h6 class="fw-bold m-0">{{ session('error') }}</h6>
                    <small>Pastikan format kolom pada berkas Excel Anda telah sesuai dengan template yang disediakan.</small>
                </div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(session('import_result') && !empty(session('import_result')['errors']))
        <div class="card card-custom border-danger border-opacity-25 shadow-sm mb-4">
            <div class="card-header bg-danger bg-opacity-10 py-3 d-flex justify-content-between align-items-center">
                <span class="fw-bold text-danger"><i class="bi bi-exclamation-circle-fill me-1"></i> Catatan Kendala Pada Beberapa Baris Data</span>
                <span class="badge bg-danger text-white rounded-pill">{{ count(session('import_result')['errors']) }} Kendala</span>
            </div>
            <div class="card-body p-3">
                <div class="small text-muted mb-2">Baris berikut dilewati atau mengalami penyesuaian:</div>
                <div class="bg-light p-3 rounded-3 border" style="max-height: 180px; overflow-y: auto; font-family: monospace; font-size: 0.85rem;">
                    @foreach(session('import_result')['errors'] as $err)
                        <div class="text-danger mb-1"><i class="bi bi-dash-circle me-1"></i> {{ $err }}</div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    <!-- Kartu Metrik Database -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="card card-custom border-0 shadow-sm p-4 text-white h-100" style="background: linear-gradient(135deg, #198754 0%, #0d5f38 100%); border-radius: 16px;">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="fs-7 opacity-75 fw-semibold text-uppercase">Total Balita Sasaran</div>
                        <h2 class="fw-bold m-0 my-1">{{ number_format($totalChildren, 0, ',', '.') }}</h2>
                        <small class="opacity-75">Gizi Kurang & Stunting</small>
                    </div>
                    <div class="rounded-circle bg-white bg-opacity-25 p-3 d-flex align-items-center justify-content-center flex-shrink-0 ms-2" style="width: 56px; height: 56px;">
                        <i class="bi bi-person-hearts fs-3"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card card-custom border-0 shadow-sm p-4 text-white h-100" style="background: linear-gradient(135deg, #d63384 0%, #ad1457 100%); border-radius: 16px;">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="fs-7 opacity-75 fw-semibold text-uppercase">Total Ibu Hamil</div>
                        <h2 class="fw-bold m-0 my-1">{{ number_format($totalPregnant, 0, ',', '.') }}</h2>
                        <small class="opacity-75">Bumil KEK & Anemia</small>
                    </div>
                    <div class="rounded-circle bg-white bg-opacity-25 p-3 d-flex align-items-center justify-content-center flex-shrink-0 ms-2" style="width: 56px; height: 56px;">
                        <i class="bi bi-heart-pulse-fill fs-3"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card card-custom border-0 shadow-sm p-4 text-white h-100" style="background: linear-gradient(135deg, #0d6efd 0%, #0a58ca 100%); border-radius: 16px;">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="fs-7 opacity-75 fw-semibold text-uppercase">ASN Pendamping</div>
                        <h2 class="fw-bold m-0 my-1">{{ number_format($totalAsn, 0, ',', '.') }}</h2>
                        <small class="opacity-75">Pegawai Terdaftar</small>
                    </div>
                    <div class="rounded-circle bg-white bg-opacity-25 p-3 d-flex align-items-center justify-content-center flex-shrink-0 ms-2" style="width: 56px; height: 56px;">
                        <i class="bi bi-person-badge-fill fs-3"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card card-custom border-0 shadow-sm p-4 text-white h-100" style="background: linear-gradient(135deg, #0d9488 0%, #0f766e 100%); border-radius: 16px;">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="fs-7 opacity-75 fw-semibold text-uppercase">Desa / Kelurahan</div>
                        <h2 class="fw-bold m-0 my-1">{{ number_format($totalVillages, 0, ',', '.') }}</h2>
                        <small class="opacity-75">Wilayah Sasaran Masuk</small>
                    </div>
                    <div class="rounded-circle bg-white bg-opacity-25 p-3 d-flex align-items-center justify-content-center flex-shrink-0 ms-2" style="width: 56px; height: 56px;">
                        <i class="bi bi-geo-alt-fill fs-3"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Nav Tabs 3 Jendela Terpisah Sesuai Permintaan: 1. Balita, 2. Ibu Hamil KEK, 3. ASN -->
    @php
        $rawTab = request('tab', 'balita');
        $activeTab = in_array($rawTab, ['balita', 'bumil', 'asn']) ? $rawTab : 'balita';
    @endphp

    <ul class="nav nav-pills mb-4 bg-white p-2 rounded-4 shadow-sm border gap-2" id="importTab" role="tablist">
        <li class="nav-item flex-fill text-center" role="presentation">
            <button class="nav-link w-100 rounded-pill py-2 fw-bold {{ $activeTab === 'balita' ? 'active' : '' }}" id="balita-tab" data-bs-toggle="pill" data-bs-target="#tab-balita" type="button" role="tab" aria-controls="tab-balita" aria-selected="{{ $activeTab === 'balita' ? 'true' : 'false' }}">
                <i class="bi bi-person-hearts me-2"></i>1. Impor Sasaran Balita (Gizi Kurang & Stunting)
            </button>
        </li>
        <li class="nav-item flex-fill text-center" role="presentation">
            <button class="nav-link w-100 rounded-pill py-2 fw-bold {{ $activeTab === 'bumil' ? 'active' : '' }}" id="bumil-tab" data-bs-toggle="pill" data-bs-target="#tab-bumil" type="button" role="tab" aria-controls="tab-bumil" aria-selected="{{ $activeTab === 'bumil' ? 'true' : 'false' }}">
                <i class="bi bi-heart-pulse-fill me-2"></i>2. Impor Sasaran Ibu Hamil KEK & Anemia
            </button>
        </li>
        <li class="nav-item flex-fill text-center" role="presentation">
            <button class="nav-link w-100 rounded-pill py-2 fw-bold {{ $activeTab === 'asn' ? 'active' : '' }}" id="asn-tab" data-bs-toggle="pill" data-bs-target="#tab-asn" type="button" role="tab" aria-controls="tab-asn" aria-selected="{{ $activeTab === 'asn' ? 'true' : 'false' }}">
                <i class="bi bi-person-badge-fill me-2"></i>3. Impor Data ASN Pendamping & Kuota
            </button>
        </li>
    </ul>

    <div class="tab-content" id="importTabContent">
        <!-- ============================================================== -->
        <!-- JENDELA 1: UPLOAD & TEMPLATE KHUSUS BALITA                      -->
        <!-- ============================================================== -->
        <div class="tab-pane fade {{ $activeTab === 'balita' ? 'show active' : '' }}" id="tab-balita" role="tabpanel" aria-labelledby="balita-tab">
            <div class="row g-4">
                <!-- Kolom Kiri: Form Upload Berkas Balita -->
                <div class="col-lg-6">
                    <div class="card card-custom border-0 shadow-sm h-100" style="border-radius: 16px;">
                        <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
                            <div class="d-flex align-items-center justify-content-between">
                                <h5 class="fw-bold text-dark m-0">
                                    <i class="bi bi-cloud-arrow-up-fill text-success me-2"></i>Unggah Sasaran Balita Baru
                                </h5>
                                <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-3 py-2 fw-semibold">
                                    Khusus Balita Gizi Kurang
                                </span>
                            </div>
                            <p class="text-muted small mt-1 mb-0">Impor data balita sasaran stunting / gizi kurang beserta data berat & tinggi badan awal ke grafik KMS.</p>
                        </div>

                        <div class="card-body p-4">
                            <form action="{{ route('admin.import.balita') }}" method="POST" enctype="multipart/form-data">
                                @csrf

                                <!-- Download Template Balita Prominent -->
                                <div class="p-3 mb-4 rounded-3 border bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
                                    <div>
                                        <div class="fw-bold text-dark">
                                            <i class="bi bi-file-earmark-excel-fill text-success me-1"></i> Template Excel Balita
                                        </div>
                                        <small class="text-muted">Format resmi kolom NIK balita, BB, TB, status gizi, ortu & wilayah.</small>
                                    </div>
                                    <a href="{{ route('admin.import.template', ['type' => 'balita']) }}" class="btn btn-success rounded-pill px-3 fw-bold shadow-sm">
                                        <i class="bi bi-download me-1"></i> Unduh Template Balita (.xlsx)
                                    </a>
                                </div>

                                <div class="mb-4">
                                    <label class="form-label fw-bold text-dark">Pilih Berkas Excel / CSV Balita:</label>
                                    <input type="file" name="excel_file" class="form-control form-control-lg fs-6" accept=".xlsx,.xls,.csv" required>
                                    <small class="text-muted d-block mt-1">
                                        Mendukung format <code>.xlsx</code>, <code>.xls</code>, atau <code>.csv</code> (Maks. 25 MB).
                                    </small>
                                </div>

                                <div class="p-3 bg-light rounded-3 border small mb-4">
                                    <strong class="text-success"><i class="bi bi-check-circle-fill me-1"></i> Otomatisasi Sistem:</strong>
                                    <ul class="mb-0 ps-3 mt-1 text-muted">
                                        <li><strong class="text-dark">Tidak Menimpa Data Lama:</strong> Setiap baris yang diimpor akan disimpan sebagai baris (row) data baru yang menambah total sasaran.</li>
                                        <li>Data keluarga (KK) dan kepala keluarga akan otomatis dibuat jika belum terdaftar.</li>
                                        <li>Pengukuran berat & tinggi badan langsung dicatat ke log perkembangan gizi bulanan KMS.</li>
                                        <li>Balita langsung dapat dipilih oleh ASN pendamping sesuai domisili tempat tinggal.</li>
                                    </ul>
                                </div>

                                <div class="d-grid">
                                    <button type="submit" class="btn btn-success btn-lg rounded-pill fw-bold shadow-sm" onclick="this.innerHTML='<span class=\'spinner-border spinner-border-sm me-2\'></span>Sedang memproses data balita...';">
                                        <i class="bi bi-check2-circle me-1"></i> Mulai Impor Data Balita
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Kolom Kanan: Panduan Kolom Balita -->
                <div class="col-lg-6">
                    <div class="card card-custom border-0 shadow-sm h-100" style="border-radius: 16px;">
                        <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
                            <h5 class="fw-bold text-dark m-0">
                                <i class="bi bi-info-circle-fill text-success me-2"></i>Struktur Kolom Template Balita
                            </h5>
                            <p class="text-muted small mt-1 mb-0">Daftar kolom yang ada di dalam berkas <code>Template_Import_Sasaran_Balita.xlsx</code>.</p>
                        </div>

                        <div class="card-body p-4">
                            <div class="table-responsive" style="max-height: 380px; overflow-y: auto;">
                                <table class="table table-sm table-bordered align-middle mb-0 table-bumil-pink" style="font-size: 0.85rem;">
                                    <thead class="bg-light text-muted">
                                        <tr>
                                            <th>Nama Kolom Header</th>
                                            <th style="width: 80px;">Sifat</th>
                                            <th>Penjelasan & Contoh Nilai</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td class="fw-bold text-success">nik_balita</td>
                                            <td><span class="badge bg-danger">Wajib</span></td>
                                            <td>16 digit NIK Balita (contoh: <code>3217012405230001</code>).</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold text-success">nama_balita</td>
                                            <td><span class="badge bg-danger">Wajib</span></td>
                                            <td>Nama lengkap anak / balita.</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold text-success">jenis_kelamin</td>
                                            <td><span class="badge bg-danger">Wajib</span></td>
                                            <td><code>L</code> (Laki-laki) atau <code>P</code> (Perempuan).</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold text-success">tanggal_lahir</td>
                                            <td><span class="badge bg-danger">Wajib</span></td>
                                            <td>Format: <code>YYYY-MM-DD</code> (contoh: <code>2024-05-15</code>).</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold text-success">berat_badan_kg</td>
                                            <td><span class="badge bg-danger">Wajib</span></td>
                                            <td>Berat badan saat ukur dalam kg (contoh: <code>7.8</code>).</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold text-success">tinggi_badan_cm</td>
                                            <td><span class="badge bg-danger">Wajib</span></td>
                                            <td>Panjang / tinggi badan dalam cm (contoh: <code>74.5</code>).</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold text-success">status_gizi</td>
                                            <td><span class="badge bg-danger">Wajib</span></td>
                                            <td>Pilihan: <code>gizi_kurang</code>, <code>stunting</code>, <code>gizi_buruk</code>, <code>normal</code>.</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold text-success">no_kk</td>
                                            <td><span class="badge bg-danger">Wajib</span></td>
                                            <td>16 digit Nomor Kartu Keluarga.</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold text-success">nama_orang_tua</td>
                                            <td><span class="badge bg-danger">Wajib</span></td>
                                            <td>Nama Ayah / Ibu / Kepala Keluarga.</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold text-success">kab_kota</td>
                                            <td><span class="badge bg-danger">Wajib</span></td>
                                            <td>Contoh: <code>KABUPATEN BANDUNG BARAT</code>.</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold text-success">kecamatan</td>
                                            <td><span class="badge bg-danger">Wajib</span></td>
                                            <td>Contoh: <code>PARONGPONG</code>.</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold text-success">desa_kelurahan</td>
                                            <td><span class="badge bg-danger">Wajib</span></td>
                                            <td>Contoh: <code>CIHANJUANG</code>.</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold text-success">alamat_lengkap</td>
                                            <td><span class="badge bg-danger">Wajib</span></td>
                                            <td>Alamat rumah RT/RW / patokan domisili.</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold">posyandu & puskesmas</td>
                                            <td><span class="badge bg-secondary">Opsional</span></td>
                                            <td>Nama posyandu dan puskesmas pembina wilayah.</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold">status_ekonomi</td>
                                            <td><span class="badge bg-secondary">Opsional</span></td>
                                            <td>Pilihan: <code>desil_1</code>, <code>desil_2</code>, <code>desil_3</code>, <code>desil_4</code>, <code>non_desil</code>.</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold">bpjs_status</td>
                                            <td><span class="badge bg-secondary">Opsional</span></td>
                                            <td>Pilihan: <code>pbi_apbn</code>, <code>pbi_apbd</code>, <code>mandiri</code>, <code>non_bpjs</code>.</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ============================================================== -->
        <!-- JENDELA 2: UPLOAD & TEMPLATE KHUSUS IBU HAMIL KEK               -->
        <!-- ============================================================== -->
        <div class="tab-pane fade {{ $activeTab === 'bumil' ? 'show active' : '' }}" id="tab-bumil" role="tabpanel" aria-labelledby="bumil-tab">
            <div class="row g-4">
                <!-- Kolom Kiri: Form Upload Berkas Ibu Hamil KEK -->
                <div class="col-lg-6">
                    <div class="card card-custom border-0 shadow-sm h-100" style="border-radius: 16px;">
                        <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
                            <div class="d-flex align-items-center justify-content-between">
                                <h5 class="fw-bold text-dark m-0">
                                    <i class="bi bi-cloud-arrow-up-fill text-danger me-2"></i>Unggah Sasaran Ibu Hamil KEK
                                </h5>
                                <span class="badge bg-danger bg-opacity-10 text-danger rounded-pill px-3 py-2 fw-semibold">
                                    Khusus Bumil KEK & Anemia
                                </span>
                            </div>
                            <p class="text-muted small mt-1 mb-0">Impor data ibu hamil risiko tinggi KEK (LiLA &lt; 23.5 cm) dan Anemia beserta usia kehamilan & HPL.</p>
                        </div>

                        <div class="card-body p-4">
                            <form action="{{ route('admin.import.bumil') }}" method="POST" enctype="multipart/form-data">
                                @csrf

                                <!-- Download Template Bumil Prominent -->
                                <div class="p-3 mb-4 rounded-3 border bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
                                    <div>
                                        <div class="fw-bold text-dark">
                                            <i class="bi bi-file-earmark-excel-fill text-danger me-1"></i> Template Excel Ibu Hamil KEK
                                        </div>
                                        <small class="text-muted">Format resmi NIK ibu, LiLA, Hb, usia hamil, suami & wilayah.</small>
                                    </div>
                                    <a href="{{ route('admin.import.template', ['type' => 'bumil']) }}" class="btn btn-danger rounded-pill px-3 fw-bold shadow-sm" style="background-color: #d63384; border-color: #d63384;">
                                        <i class="bi bi-download me-1"></i> Unduh Template Bumil (.xlsx)
                                    </a>
                                </div>

                                <div class="mb-4">
                                    <label class="form-label fw-bold text-dark">Pilih Berkas Excel / CSV Ibu Hamil:</label>
                                    <input type="file" name="excel_file" class="form-control form-control-lg fs-6" accept=".xlsx,.xls,.csv" required>
                                    <small class="text-muted d-block mt-1">
                                        Mendukung format <code>.xlsx</code>, <code>.xls</code>, atau <code>.csv</code> (Maks. 25 MB).
                                    </small>
                                </div>

                                <div class="p-3 bg-light rounded-3 border small mb-4">
                                    <strong class="text-danger"><i class="bi bi-heart-pulse-fill me-1"></i> Parameter Deteksi Klinis Bumil:</strong>
                                    <ul class="mb-0 ps-3 mt-1 text-muted">
                                        <li><strong class="text-dark">Tidak Menimpa Data Lama:</strong> Setiap baris ibu hamil baru yang diimpor akan ditambahkan sebagai baris (row) sasaran baru tanpa menimpa data yang telah ada.</li>
                                        <li><strong>KEK (Kurang Energi Kronis):</strong> Lingkar Lengan Atas (LiLA) &lt; 23,5 cm.</li>
                                        <li><strong>Anemia:</strong> Kadar Hemoglobin (Hb) &lt; 11,0 g/dL.</li>
                                        <li>Perkiraan HPL (Hari Perkiraan Lahir) dihitung otomatis oleh sistem dari usia kehamilan.</li>
                                    </ul>
                                </div>

                                <div class="d-grid">
                                    <button type="submit" class="btn btn-danger btn-lg rounded-pill fw-bold shadow-sm" style="background-color: #d63384; border-color: #d63384;" onclick="this.innerHTML='<span class=\'spinner-border spinner-border-sm me-2\'></span>Sedang memproses data bumil...';">
                                        <i class="bi bi-check2-circle me-1"></i> Mulai Impor Data Ibu Hamil
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Kolom Kanan: Panduan Kolom Ibu Hamil KEK -->
                <div class="col-lg-6">
                    <div class="card card-custom border-0 shadow-sm h-100" style="border-radius: 16px;">
                        <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
                            <h5 class="fw-bold text-dark m-0">
                                <i class="bi bi-info-circle-fill text-danger me-2"></i>Struktur Kolom Template Ibu Hamil KEK
                            </h5>
                            <p class="text-muted small mt-1 mb-0">Daftar kolom yang ada di dalam berkas <code>Template_Import_Sasaran_Bumil_KEK.xlsx</code>.</p>
                        </div>

                        <div class="card-body p-4">
                            <div class="table-responsive" style="max-height: 380px; overflow-y: auto;">
                                <table class="table table-sm table-bordered align-middle mb-0 table-bumil-pink" style="font-size: 0.85rem;">
                                    <thead class="bg-light text-muted">
                                        <tr>
                                            <th>Nama Kolom Header</th>
                                            <th style="width: 80px;">Sifat</th>
                                            <th>Penjelasan & Contoh Nilai</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td class="fw-bold text-danger">nik_ibu</td>
                                            <td><span class="badge bg-danger">Wajib</span></td>
                                            <td>16 digit NIK Ibu Hamil (contoh: <code>3217016508980002</code>).</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold text-danger">nama_ibu_hamil</td>
                                            <td><span class="badge bg-danger">Wajib</span></td>
                                            <td>Nama lengkap ibu hamil sasaran.</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold text-danger">tanggal_lahir</td>
                                            <td><span class="badge bg-danger">Wajib</span></td>
                                            <td>Format: <code>YYYY-MM-DD</code> (contoh: <code>1998-08-25</code>).</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold text-danger">usia_kehamilan_minggu</td>
                                            <td><span class="badge bg-danger">Wajib</span></td>
                                            <td>Usia kehamilan dalam minggu saat ini (contoh: <code>16</code>).</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold text-danger">lila_cm</td>
                                            <td><span class="badge bg-danger">Wajib</span></td>
                                            <td>Lingkar Lengan Atas cm (contoh: <code>21.5</code> untuk KEK &lt; 23.5).</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold text-danger">hb_g_dl</td>
                                            <td><span class="badge bg-secondary">Opsional</span></td>
                                            <td>Kadar hemoglobin darah g/dL (contoh: <code>10.2</code> untuk Anemia &lt; 11.0).</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold text-danger">status_bumil</td>
                                            <td><span class="badge bg-danger">Wajib</span></td>
                                            <td>Pilihan: <code>kek</code>, <code>anemia</code>, <code>normal</code>.</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold text-danger">no_kk</td>
                                            <td><span class="badge bg-danger">Wajib</span></td>
                                            <td>16 digit Nomor Kartu Keluarga.</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold text-danger">nama_suami</td>
                                            <td><span class="badge bg-danger">Wajib</span></td>
                                            <td>Nama Suami / Kepala Keluarga.</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold text-danger">kab_kota</td>
                                            <td><span class="badge bg-danger">Wajib</span></td>
                                            <td>Contoh: <code>KABUPATEN BANDUNG BARAT</code>.</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold text-danger">kecamatan</td>
                                            <td><span class="badge bg-danger">Wajib</span></td>
                                            <td>Contoh: <code>PARONGPONG</code>.</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold text-danger">desa_kelurahan</td>
                                            <td><span class="badge bg-danger">Wajib</span></td>
                                            <td>Contoh: <code>CIHANJUANG</code>.</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold text-danger">alamat_lengkap</td>
                                            <td><span class="badge bg-danger">Wajib</span></td>
                                            <td>Alamat tempat tinggal / RT / RW lengkap.</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold">posyandu & puskesmas</td>
                                            <td><span class="badge bg-secondary">Opsional</span></td>
                                            <td>Nama posyandu dan puskesmas binaan.</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold">status_ekonomi</td>
                                            <td><span class="badge bg-secondary">Opsional</span></td>
                                            <td>Pilihan: <code>desil_1</code>, <code>desil_2</code>, <code>desil_3</code>, <code>desil_4</code>, <code>non_desil</code>.</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold">bpjs_status</td>
                                            <td><span class="badge bg-secondary">Opsional</span></td>
                                            <td>Pilihan: <code>pbi_apbn</code>, <code>pbi_apbd</code>, <code>mandiri</code>, <code>non_bpjs</code>.</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold">hpht &amp; hpl</td>
                                            <td><span class="badge bg-secondary">Opsional</span></td>
                                            <td>Format <code>YYYY-MM-DD</code> (otomatis dihitung dari usia kehamilan jika dikosongkan).</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ============================================================== -->
        <!-- JENDELA 3: UPLOAD & TEMPLATE KHUSUS ASN PENDAMPING              -->
        <!-- ============================================================== -->
        <div class="tab-pane fade {{ $activeTab === 'asn' ? 'show active' : '' }}" id="tab-asn" role="tabpanel" aria-labelledby="asn-tab">
            <div class="row g-4">
                <!-- Kolom Kiri: Form Upload Berkas ASN -->
                <div class="col-lg-6">
                    <div class="card card-custom border-0 shadow-sm h-100" style="border-radius: 16px;">
                        <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
                            <div class="d-flex align-items-center justify-content-between">
                                <h5 class="fw-bold text-dark m-0">
                                    <i class="bi bi-person-plus-fill text-primary me-2"></i>Unggah Berkas ASN Pendamping
                                </h5>
                                <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-3 py-2 fw-semibold">
                                    ASN & Kuota Dampingan
                                </span>
                            </div>
                            <p class="text-muted small mt-1 mb-0">Impor pegawai ASN, OPD, jabatan, alokasi kuota dampingan, dan domisili tempat tinggal sekaligus.</p>
                        </div>

                        <div class="card-body p-4">
                            <form action="{{ route('admin.import.asn') }}" method="POST" enctype="multipart/form-data">
                                @csrf

                                <!-- Download Template Button Prominent -->
                                <div class="p-3 mb-4 rounded-3 border bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
                                    <div>
                                        <div class="fw-bold text-dark">
                                            <i class="bi bi-file-earmark-excel-fill text-primary me-1"></i> Template Excel ASN
                                        </div>
                                        <small class="text-muted">Format resmi NIP, OPD, Jabatan, Kuota & Domisili.</small>
                                    </div>
                                    <a href="{{ route('admin.import.template', ['type' => 'asn']) }}" class="btn btn-primary rounded-pill px-3 fw-bold shadow-sm">
                                        <i class="bi bi-download me-1"></i> Unduh Template ASN (.xlsx)
                                    </a>
                                </div>

                                <div class="mb-4">
                                    <label class="form-label fw-bold text-dark">Pilih Berkas Excel / CSV ASN:</label>
                                    <input type="file" name="excel_file" class="form-control form-control-lg fs-6" accept=".xlsx,.xls,.csv" required>
                                    <small class="text-muted d-block mt-1">
                                        Mendukung format <code>.xlsx</code>, <code>.xls</code>, atau <code>.csv</code> (Maks. 25 MB).
                                    </small>
                                </div>

                                <div class="alert alert-info border-0 rounded-3 small text-muted mb-4">
                                    <i class="bi bi-key-fill text-primary me-1"></i>
                                    <strong>Kata Sandi Default:</strong> Setiap ASN baru yang diimpor akan dibuatkan akun otomatis dengan kata sandi bawaan: <code>password</code>.
                                </div>

                                <div class="d-grid">
                                    <button type="submit" class="btn btn-primary btn-lg rounded-pill fw-bold shadow-sm" onclick="this.innerHTML='<span class=\'spinner-border spinner-border-sm me-2\'></span>Sedang memproses pegawai ASN...';">
                                        <i class="bi bi-person-check-fill me-1"></i> Mulai Impor Data ASN
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Kolom Kanan: Panduan Kolom ASN & Daftar Jabatan / Kuota -->
                <div class="col-lg-6">
                    <div class="card card-custom border-0 shadow-sm h-100" style="border-radius: 16px;">
                        <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
                            <h5 class="fw-bold text-dark m-0">
                                <i class="bi bi-diagram-3-fill text-primary me-2"></i>Struktur Kolom & Ketentuan Kuota
                            </h5>
                            <p class="text-muted small mt-1 mb-0">Aturan kolom Excel ASN dan nilai kuota sasaran otomatis.</p>
                        </div>

                        <div class="card-body p-4">
                            <div class="table-responsive mb-3" style="max-height: 250px; overflow-y: auto;">
                                <table class="table table-sm table-bordered align-middle mb-0" style="font-size: 0.85rem;">
                                    <thead class="bg-light text-muted">
                                        <tr>
                                            <th>Nama Kolom Header</th>
                                            <th style="width: 80px;">Sifat</th>
                                            <th>Keterangan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td class="fw-bold text-primary">nip</td>
                                            <td><span class="badge bg-danger">Wajib</span></td>
                                            <td>18 digit NIP pegawai (unik).</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold text-primary">nama_lengkap</td>
                                            <td><span class="badge bg-danger">Wajib</span></td>
                                            <td>Nama lengkap ASN beserta gelar.</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold text-primary">opd</td>
                                            <td><span class="badge bg-danger">Wajib</span></td>
                                            <td>Nama Dinas / Badan / Biro Pemprov Jabar.</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold text-primary">jabatan</td>
                                            <td><span class="badge bg-danger">Wajib</span></td>
                                            <td>Pilihan: <code>JPT</code>, <code>Administrator</code>, <code>Pengawas</code>, <code>JF_MADYA</code>, <code>JF_MUDA</code>, <code>Pelaksana</code>.</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold">kuota_target</td>
                                            <td><span class="badge bg-secondary">Opsional</span></td>
                                            <td>Angka kuota 1-10. Jika dikosongkan, otomatis mengikuti standar jabatan.</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold">email & no_hp</td>
                                            <td><span class="badge bg-secondary">Opsional</span></td>
                                            <td>Email login & nomor WhatsApp aktif.</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold">kab_kota_domisili</td>
                                            <td><span class="badge bg-secondary">Opsional</span></td>
                                            <td>Kabupaten/Kota domisili tinggal ASN.</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold">kecamatan_domisili</td>
                                            <td><span class="badge bg-secondary">Opsional</span></td>
                                            <td>Kecamatan domisili tinggal ASN.</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold">desa_kelurahan_domisili</td>
                                            <td><span class="badge bg-secondary">Opsional</span></td>
                                            <td>Desa/Kelurahan domisili tinggal ASN.</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold">alamat_domisili</td>
                                            <td><span class="badge bg-secondary">Opsional</span></td>
                                            <td>Alamat jalan / kompleks / RT / RW.</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <div class="border rounded-3 p-3 bg-light">
                                <h6 class="fw-bold text-dark mb-2"><i class="bi bi-shield-check text-success me-1"></i> Standar Alokasi Kuota Sasaran:</h6>
                                <div class="row g-2 text-center small">
                                    <div class="col-4">
                                        <div class="p-2 bg-white rounded border">
                                            <strong class="d-block text-primary">JPT / Eselon II</strong>
                                            <span class="badge bg-primary">10 Sasaran</span>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="p-2 bg-white rounded border">
                                            <strong class="d-block text-success">Administrator / Eselon III</strong>
                                            <span class="badge bg-success">5 Sasaran</span>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="p-2 bg-white rounded border">
                                            <strong class="d-block text-info">Pengawas / JF / Pelaksana</strong>
                                            <span class="badge bg-info text-dark">1 - 2 Sasaran</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Status Basis Data Awal & Riwayat Impor Terakhir -->
    <div class="card card-custom border-0 shadow-sm mt-4" style="border-radius: 16px;">
        <div class="card-header bg-white border-bottom p-4 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold m-0 text-dark">
                <i class="bi bi-database-check me-2 text-success"></i>Status Berkas Excel & Sinkronisasi Database
            </h5>
            <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-3 py-1 fw-semibold">
                Sistem Aktif
            </span>
        </div>
        <div class="card-body p-4">
            <div class="alert alert-success d-flex align-items-center rounded-3 p-3 mb-3">
                <i class="bi bi-check-circle-fill fs-3 me-3 text-success"></i>
                <div>
                    <h6 class="fw-bold m-0">Sinkronisasi Database Utama Berhasil & Aktif</h6>
                    <small>Berkas dasar <code>9_10_26 Gizi Kurang Agustus.xls</code> berisi <strong>65.535 baris data</strong> telah terindeks dan terhubung penuh ke tabel sasaran, alokasi wilayah, KMS, dan distribusi telur.</small>
                </div>
            </div>

            @if(isset($recentImports) && $recentImports->isNotEmpty())
                <div class="mt-3">
                    <h6 class="fw-bold text-dark mb-2"><i class="bi bi-clock-history text-secondary me-1"></i> Log Aktivitas Impor Terakhir:</h6>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0" style="font-size: 0.85rem;">
                            <thead class="bg-light text-muted">
                                <tr>
                                    <th>Waktu</th>
                                    <th>Aksi</th>
                                    <th>Nama File</th>
                                    <th>Pengguna</th>
                                    <th>Keterangan</th>
                                    <th class="text-center">Rollback</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($recentImports as $log)
                                    @php
                                        $uploadedName = $log->new_values['filename'] ?? null;
                                        if (!$uploadedName && preg_match('/Impor Excel (?:Sasaran|ASN) \(([^)]+)\)/', (string) $log->description, $m)) {
                                            $uploadedName = $m[1];
                                        }
                                        $hasBatch = !empty($log->new_values['batch_id']);
                                        $isRolledBack = !empty($log->new_values['rolled_back_at']);
                                    @endphp
                                    <tr>
                                        <td>{{ $log->created_at->format('d/m/Y H:i') }} WIB</td>
                                        <td>
                                            @if($log->action === 'IMPORT_EXCEL_SASARAN')
                                                <span class="badge bg-success bg-opacity-10 text-success">Impor Sasaran</span>
                                            @else
                                                <span class="badge bg-primary bg-opacity-10 text-primary">Impor ASN</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($uploadedName)
                                                <span class="badge bg-light text-dark border fw-semibold">
                                                    <i class="bi bi-file-earmark-excel text-success me-1"></i>{{ $uploadedName }}
                                                </span>
                                            @else
                                                <span class="text-muted small">-</span>
                                            @endif
                                        </td>
                                        <td>{{ $log->user->name ?? 'Administrator' }}</td>
                                        <td class="text-muted">{{ $log->description }}</td>
                                        <td class="text-center">
                                            @if($log->action === 'IMPORT_EXCEL_SASARAN' && $isRolledBack)
                                                <span class="badge bg-secondary bg-opacity-10 text-secondary border">
                                                    <i class="bi bi-check2 me-1"></i>Sudah Di-rollback
                                                </span>
                                            @elseif($log->action === 'IMPORT_EXCEL_SASARAN' && $hasBatch)
                                                @if(Auth::user()->isSuperAdmin())
                                                    <form method="POST" action="{{ route('admin.import.rollback', $log->id) }}" class="d-inline" onsubmit="return confirm('PERINGATAN: Yakin ingin membatalkan & menghapus seluruh data sasaran dari impor {{ $uploadedName ?? 'ini' }}?');">
                                                        @csrf
                                                        <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3 fw-semibold">
                                                            <i class="bi bi-arrow-counterclockwise me-1"></i> Rollback
                                                        </button>
                                                    </form>
                                                @else
                                                    <span class="badge bg-light text-muted border small" title="Hanya Super Admin yang dapat melakukan rollback">
                                                        <i class="bi bi-lock-fill me-1"></i>Super Admin
                                                    </span>
                                                @endif
                                            @else
                                                <span class="text-muted small">-</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
