@extends('layouts.app')

@section('title', 'Dashboard Administrator & Analisis Eksekutif - SIPENDAMPING')

@section('content')
<div class="mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div>
        <h3 class="fw-bold brand-font text-dark m-0">
            <i class="bi bi-speedometer2 me-2" style="color: var(--kinerja-green);"></i>Dashboard Administrator & Analisis Eksekutif
        </h3>
        <p class="text-muted small m-0">Overview Komprehensif Master Data, Kinerja Pendampingan Seluruh OPD, dan Analisis Singkat Program</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('allocations.index') }}" class="btn btn-sm bg-white text-dark border border-light-subtle rounded-pill px-3.5 py-1.5 fw-semibold shadow-sm d-inline-flex align-items-center gap-1.5">
            <i class="bi bi-geo-alt-fill text-primary"></i>
            <span>Alokasi Wilayah</span>
        </a>
        <a href="{{ route('interventions.index') }}" class="btn btn-sm bg-white text-dark border border-light-subtle rounded-pill px-3.5 py-1.5 fw-semibold shadow-sm d-inline-flex align-items-center gap-1.5">
            <i class="bi bi-egg-fried text-warning"></i>
            <span>Rekap PMT & Telur</span>
        </a>
        <a href="{{ route('targets.index') }}" class="btn btn-sm bg-white text-dark border border-light-subtle rounded-pill px-3.5 py-1.5 fw-semibold shadow-sm d-inline-flex align-items-center gap-1.5">
            <i class="bi bi-people-fill text-success"></i>
            <span>Data Sasaran</span>
        </a>
    </div>
</div>

<!-- ======================================================== -->
<!-- PANEL ANALISIS SINGKAT & REKOMENDASI EKSEKUTIF (POIN 6) -->
<!-- KINERJA JABAR SIGNATURE EXECUTIVE PALETTE (EMERALD)     -->
<!-- ======================================================== -->
<div class="card card-custom p-4 mb-4 border-0 shadow-sm position-relative overflow-hidden" style="background: linear-gradient(135deg, #064e3b 0%, #065f46 35%, #059669 70%, #10b981 100%); color: #ffffff; border-radius: 20px; box-shadow: 0 16px 36px -10px rgba(6, 78, 59, 0.35) !important;">
    <!-- Subtle Ambient Glow -->
    <div style="position: absolute; top: -60px; right: -60px; width: 260px; height: 260px; background: radial-gradient(circle, rgba(255, 193, 7, 0.28) 0%, transparent 70%); border-radius: 50%; pointer-events: none;"></div>
    <div style="position: absolute; bottom: -80px; left: -80px; width: 300px; height: 300px; background: radial-gradient(circle, rgba(0, 163, 224, 0.22) 0%, transparent 70%); border-radius: 50%; pointer-events: none;"></div>

    <div class="d-flex align-items-center justify-content-between mb-3 border-bottom border-white border-opacity-15 pb-3 position-relative z-1">
        <div class="d-flex align-items-center">
            <div class="rounded-circle me-3 d-flex align-items-center justify-content-center shadow-sm" style="width: 44px; height: 44px; background: linear-gradient(135deg, #ffab00 0%, #f59e0b 100%); color: #082444; flex-shrink: 0; box-shadow: 0 4px 14px rgba(255, 171, 0, 0.35);">
                <i class="bi bi-lightbulb-fill fs-5"></i>
            </div>
            <div>
                <h5 class="fw-bold brand-font m-0 text-white" style="letter-spacing: -0.3px;">Analisis Singkat & Rekomendasi Eksekutif Program</h5>
                <small class="text-white text-opacity-85" style="font-size: 0.825rem;">Sintesis Otomatis Status Beban Target Stunting, Kapasitas ASN, & Wilayah Prioritas Jawa Barat</small>
            </div>
        </div>
        <span class="badge rounded-pill fw-bold px-3 py-2 shadow-sm d-inline-flex align-items-center gap-1" style="background: #ffab00; color: #082444; font-size: 0.8rem; box-shadow: 0 4px 12px rgba(255, 171, 0, 0.28);">
            <i class="bi bi-cpu-fill"></i> AI Analytical Insight
        </span>
    </div>

    <div class="row g-4 position-relative z-1">
        <!-- Kolom Analisis Kondisi Data -->
        <div class="col-lg-6">
            <h6 class="fw-bold text-warning mb-2.5 d-flex align-items-center gap-1.5" style="font-size: 0.925rem;">
                <i class="bi bi-clipboard-data-fill"></i> 1. Ringkasan Analisis Data & Kapasitas
            </h6>
            <div class="p-3 rounded-3 mb-2 text-white small lh-base" style="background: rgba(255, 255, 255, 0.09); border: 1px solid rgba(255, 255, 255, 0.16); backdrop-filter: blur(8px);">
                <i class="bi bi-check2-circle text-warning me-1.5 fs-6"></i> <strong>Keseimbangan Kuota:</strong> {{ $analysisSummary['capacity_analysis'] }}
            </div>
            <div class="p-3 rounded-3 mb-2 text-white small lh-base" style="background: rgba(255, 255, 255, 0.09); border: 1px solid rgba(255, 255, 255, 0.16); backdrop-filter: blur(8px);">
                <i class="bi bi-geo-alt-fill text-warning me-1.5 fs-6"></i> <strong>Cakupan Sasaran:</strong> {{ $analysisSummary['total_target_analysis'] }}
            </div>
            <div class="p-3 rounded-3 text-white small lh-base" style="background: rgba(255, 255, 255, 0.09); border: 1px solid rgba(255, 255, 255, 0.16); backdrop-filter: blur(8px);">
                <i class="bi bi-people-fill text-warning me-1.5 fs-6"></i> <strong>Serapan Partisipasi:</strong> {{ $analysisSummary['active_participation'] }}
            </div>
        </div>

        <!-- Kolom Rekomendasi Tindak Lanjut -->
        <div class="col-lg-6">
            <h6 class="fw-bold text-warning mb-2.5 d-flex align-items-center gap-1.5" style="font-size: 0.925rem;">
                <i class="bi bi-shield-check"></i> 2. Rekomendasi Tindak Lanjut Strategis
            </h6>
            <div class="d-flex flex-column gap-2">
                @foreach($analysisSummary['recommendations'] as $idx => $rec)
                    <div class="p-3 rounded-3 text-white small d-flex align-items-start" style="background: rgba(255, 255, 255, 0.09); border: 1px solid rgba(255, 255, 255, 0.16); backdrop-filter: blur(8px);">
                        <span class="rounded-circle me-2.5 d-flex align-items-center justify-content-center shadow-sm" style="width: 22px; height: 22px; background: #ffab00; color: #082444; font-weight: 800; font-size: 0.75rem; flex-shrink: 0; margin-top: 1px;">
                            {{ $idx + 1 }}
                        </span>
                        <span class="lh-base">{{ $rec }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

<!-- 4 Kotak KPI Utama -->
<div class="row g-3 mb-4">
    <div class="col-md-3 col-6">
        <div class="card card-custom p-3 border-0 shadow-sm border-start border-4 border-primary">
            <div class="text-muted small fw-semibold">Total ASN Terdaftar</div>
            <div class="fs-4 fw-bold text-dark mt-1">{{ number_format($totalAsn) }} <small class="fs-6 text-muted">Orang</small></div>
            <div class="small text-muted mt-1">
                Aktif Memilih: <strong class="text-primary">{{ number_format($totalAsnAssigned) }} ({{ $asnParticipationRate }}%)</strong>
            </div>
        </div>
    </div>

    <div class="col-md-3 col-6">
        <div class="card card-custom p-3 border-0 shadow-sm border-start border-4 border-success">
            <div class="text-muted small fw-semibold">Total Seluruh Sasaran</div>
            <div class="fs-4 fw-bold text-dark mt-1">{{ number_format($totalSasaranAll) }} <small class="fs-6 text-muted">Jiwa</small></div>
            <div class="small text-muted mt-1">
                <span class="badge bg-primary bg-opacity-10 text-primary">👶 {{ number_format($totalChildren) }} Gizi</span>
                <span class="badge bg-warning bg-opacity-10 text-dark">🤰 {{ number_format($totalPregnantMothers) }} KEK</span>
            </div>
        </div>
    </div>

    <div class="col-md-3 col-6">
        <div class="card card-custom p-3 border-0 shadow-sm border-start border-4 border-warning">
            <div class="text-muted small fw-semibold">Distribusi Telur & PMT</div>
            <div class="fs-4 fw-bold text-dark mt-1">{{ number_format($totalEggDistributed) }} <small class="fs-6 text-muted">Butir</small></div>
            <div class="small text-muted mt-1">
                Komitmen: <strong>2 Butir Telur / Hari</strong>
            </div>
        </div>
    </div>

    <div class="col-md-3 col-6">
        <div class="card card-custom p-3 border-0 shadow-sm border-start border-4 border-info">
            <div class="text-muted small fw-semibold">Daftar Tilik Terisi</div>
            <div class="fs-4 fw-bold text-dark mt-1">{{ number_format($totalChecklists) }} <small class="fs-6 text-muted">Form</small></div>
            <div class="small text-muted mt-1">
                Evaluasi <strong>28 Aspek Standar</strong>
            </div>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- DISTRIBUSI SASARAN & CAPAIAN PENDAMPINGAN ASN PER KABUPATEN / KOTA -->
<!-- ========================================================================= -->
<div class="card card-custom p-4 mb-4 shadow-sm border-0">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-danger bg-opacity-10 text-danger px-3 py-1 rounded-pill fw-bold">
                    <i class="bi bi-geo-alt-fill me-1"></i> Pemetaan Geografis Wilayah
                </span>
                <span class="badge bg-success bg-opacity-10 text-success px-3 py-1 rounded-pill fw-semibold">
                    Terdata: {{ number_format($totalSasaranAll) }} Sasaran
                </span>
            </div>
            <h5 class="fw-bold brand-font text-dark m-0 mt-2">
                <i class="bi bi-map-fill text-danger me-2"></i> Jumlah Sasaran & Capaian Pendampingan ASN per Kabupaten / Kota
            </h5>
            <p class="text-muted small m-0 mt-1">
                Rekapitulasi total sasaran (Balita Gizi Kurang & Ibu Hamil KEK) serta perbandingan sasaran yang <strong>sudah dipilih ASN</strong> vs <strong>belum didampingi</strong> per daerah.
            </p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <!-- Tab Filter Wilayah -->
            <ul class="nav nav-pills bg-light p-1 rounded-pill border" id="districtPillTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active rounded-pill px-3 py-1 fw-bold small text-nowrap" id="tab-active-districts" data-bs-toggle="pill" data-bs-target="#pane-active-districts" type="button" role="tab">
                        <i class="bi bi-pin-map-fill text-danger me-1"></i> Daerah Sasaran Aktif ({{ $districtStats->where('total_sasaran', '>', 0)->count() }})
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link rounded-pill px-3 py-1 fw-semibold small text-nowrap" id="tab-all-districts" data-bs-toggle="pill" data-bs-target="#pane-all-districts" type="button" role="tab">
                        <i class="bi bi-globe-asia-australia me-1"></i> Seluruh Jawa Barat ({{ $districtStats->count() }})
                    </button>
                </li>
            </ul>
            <a href="{{ route('targets.index') }}" class="btn btn-primary btn-sm rounded-pill px-3.5 py-1.5 fw-semibold shadow-sm d-inline-flex align-items-center gap-1.5">
                <i class="bi bi-arrow-right-circle-fill"></i>
                <span>Kelola Sasaran</span>
            </a>
        </div>
    </div>

    <!-- Mini KPI Banner Geografis -->
    <div class="row g-2 mb-3">
        <div class="col-md-3 col-6">
            <div class="p-2 px-3 border rounded-3 bg-light bg-opacity-50 d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted d-block small" style="font-size: 0.78rem;">Total Sasaran Terdata</span>
                    <strong class="text-dark fs-6">{{ number_format($totalSasaranAll) }} Jiwa</strong>
                </div>
                <div class="bg-primary bg-opacity-10 text-primary p-2 rounded-circle">
                    <i class="bi bi-people-fill"></i>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="p-2 px-3 border rounded-3 bg-light bg-opacity-50 d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted d-block small" style="font-size: 0.78rem;">Sudah Dipilih ASN</span>
                    <strong class="text-success fs-6">{{ number_format($totalAssignedSasaran) }} Jiwa <small class="text-success fw-normal">({{ $coverageRate }}%)</small></strong>
                </div>
                <div class="bg-success bg-opacity-10 text-success p-2 rounded-circle">
                    <i class="bi bi-person-check-fill"></i>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="p-2 px-3 border rounded-3 bg-light bg-opacity-50 d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted d-block small" style="font-size: 0.78rem;">Sisa Belum Memilih</span>
                    <strong class="text-warning text-dark fs-6">{{ number_format($totalUnassignedSasaran) }} Jiwa</strong>
                </div>
                <div class="bg-warning bg-opacity-10 text-warning p-2 rounded-circle">
                    <i class="bi bi-hourglass-split"></i>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="p-2 px-3 border rounded-3 bg-light bg-opacity-50 d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted d-block small" style="font-size: 0.78rem;">Kab/Kota Beban Aktif</span>
                    <strong class="text-danger fs-6">{{ $districtStats->where('total_sasaran', '>', 0)->count() }} Kab/Kota</strong>
                </div>
                <div class="bg-danger bg-opacity-10 text-danger p-2 rounded-circle">
                    <i class="bi bi-building-fill-exclamation"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Tab Content -->
    <div class="tab-content" id="districtPillTabsContent">
        <!-- PANE 1: Daerah Sasaran Aktif Saja -->
        <div class="tab-pane fade show active" id="pane-active-districts" role="tabpanel">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="small text-uppercase text-muted" style="letter-spacing: 0.5px;">
                            <th style="width: 5%;" class="text-center">No</th>
                            <th style="width: 25%;">Kabupaten / Kota</th>
                            <th style="width: 20%;">Rincian Sasaran</th>
                            <th style="width: 12%;" class="text-center">Total Sasaran</th>
                            <th style="width: 15%;" class="text-center">Sudah Dipilih ASN</th>
                            <th style="width: 13%;" class="text-center">Belum Dipilih</th>
                            <th style="width: 10%;" class="text-center">Ketercakupan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($districtStats->where('total_sasaran', '>', 0) as $idx => $d)
                            <tr>
                                <td class="text-center fw-bold text-muted">{{ $loop->iteration }}</td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="bg-primary bg-opacity-10 text-primary p-2 rounded-3 me-2">
                                            <i class="bi bi-geo-alt-fill fs-6"></i>
                                        </div>
                                        <div>
                                            <a href="{{ route('targets.index', ['district_id' => $d->id]) }}" class="fw-bold text-dark text-decoration-none hover-primary">
                                                {{ $d->name }}
                                            </a>
                                            <div class="small text-muted">Kode Wilayah: <code>{{ $d->code }}</code></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex flex-column gap-1">
                                        <div class="small d-flex justify-content-between align-items-center bg-light px-2 py-1 rounded">
                                            <span><span class="me-1">👶</span> Balita Gizi Kurang:</span>
                                            <strong class="text-primary">{{ number_format($d->total_balita) }}</strong>
                                        </div>
                                        <div class="small d-flex justify-content-between align-items-center bg-light px-2 py-1 rounded">
                                            <span><span class="me-1">🤰</span> Ibu Hamil KEK:</span>
                                            <strong class="text-warning text-dark">{{ number_format($d->total_bumil) }}</strong>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="fs-5 fw-bold text-dark">{{ number_format($d->total_sasaran) }}</span>
                                    <small class="d-block text-muted" style="font-size: 0.72rem;">Jiwa Sasaran</small>
                                </td>
                                <td class="text-center">
                                    @if($d->total_assigned > 0)
                                        <span class="badge bg-success bg-opacity-10 text-success px-3 py-2 fw-bold fs-6 border border-success border-opacity-25">
                                            <i class="bi bi-check2-circle me-1"></i> {{ number_format($d->total_assigned) }} Sasaran
                                        </span>
                                        <div class="small text-muted mt-1" style="font-size: 0.72rem;">
                                            👶 {{ $d->assigned_balita }} Balita &bull; 🤰 {{ $d->assigned_bumil }} Bumil
                                        </div>
                                    @else
                                        <span class="badge bg-secondary bg-opacity-10 text-secondary px-3 py-2 fw-normal">
                                            0 Sasaran
                                        </span>
                                        <div class="small text-danger mt-1" style="font-size: 0.72rem;">Belum ada ASN memilih</div>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-warning bg-opacity-15 text-dark px-3 py-2 fw-bold border border-warning border-opacity-25">
                                        {{ number_format($d->unassigned) }} Jiwa
                                    </span>
                                    <div class="small text-muted mt-1" style="font-size: 0.72rem;">Menunggu Dampingan</div>
                                </td>
                                <td class="text-center">
                                    <div class="d-flex flex-column align-items-center">
                                        <span class="fw-bold {{ $d->coverage_rate > 0 ? 'text-success' : 'text-muted' }}">
                                            {{ $d->coverage_rate }}%
                                        </span>
                                        <div class="progress w-100 mt-1" style="height: 6px; min-width: 65px;">
                                            <div class="progress-bar {{ $d->coverage_rate >= 50 ? 'bg-success' : ($d->coverage_rate > 0 ? 'bg-primary' : 'bg-secondary') }}" style="width: {{ max(4, $d->coverage_rate) }}%;"></div>
                                        </div>
                                        <a href="{{ route('targets.index', ['district_id' => $d->id]) }}" class="btn btn-link btn-sm p-0 text-decoration-none mt-1" style="font-size: 0.72rem;">
                                            Rincian &rarr;
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">
                                    Belum ada data sasaran yang diimpor ke dalam sistem.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="table-light border-top border-2">
                        <tr class="fw-bold text-dark">
                            <td colspan="2" class="text-center text-uppercase">Total Akumulasi Terdata</td>
                            <td>
                                <div class="small d-flex justify-content-between px-2">
                                    <span>👶 {{ number_format($totalChildren) }}</span>
                                    <span>🤰 {{ number_format($totalPregnantMothers) }}</span>
                                </div>
                            </td>
                            <td class="text-center fs-6 text-primary">{{ number_format($totalSasaranAll) }}</td>
                            <td class="text-center text-success fs-6">{{ number_format($totalAssignedSasaran) }}</td>
                            <td class="text-center text-warning text-dark fs-6">{{ number_format($totalUnassignedSasaran) }}</td>
                            <td class="text-center text-success fs-6">{{ $coverageRate }}%</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- PANE 2: Seluruh 27 Kab/Kota Jawa Barat -->
        <div class="tab-pane fade" id="pane-all-districts" role="tabpanel">
            <div class="table-responsive" style="max-height: 480px; overflow-y: auto;">
                <table class="table table-hover table-sm align-middle mb-0">
                    <thead class="table-light sticky-top">
                        <tr class="small text-uppercase text-muted" style="letter-spacing: 0.5px;">
                            <th style="width: 5%;" class="text-center">No</th>
                            <th style="width: 30%;">Kabupaten / Kota</th>
                            <th style="width: 15%;" class="text-center">Balita Gizi</th>
                            <th style="width: 15%;" class="text-center">Bumil KEK</th>
                            <th style="width: 15%;" class="text-center">Total Sasaran</th>
                            <th style="width: 20%;" class="text-center">Sudah Dipilih ASN</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($districtStats as $idx => $d)
                            <tr class="{{ $d->total_sasaran > 0 ? '' : 'text-muted opacity-75' }}">
                                <td class="text-center small">{{ $idx + 1 }}</td>
                                <td>
                                    <strong class="{{ $d->total_sasaran > 0 ? 'text-dark' : 'text-secondary' }}">{{ $d->name }}</strong>
                                    <small class="text-muted">({{ $d->code }})</small>
                                    @if($d->total_sasaran > 0)
                                        <span class="badge bg-danger bg-opacity-10 text-danger ms-1" style="font-size: 0.68rem;">Aktif</span>
                                    @endif
                                </td>
                                <td class="text-center small">{{ number_format($d->total_balita) }}</td>
                                <td class="text-center small">{{ number_format($d->total_bumil) }}</td>
                                <td class="text-center">
                                    @if($d->total_sasaran > 0)
                                        <span class="fw-bold text-dark">{{ number_format($d->total_sasaran) }}</span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if($d->total_assigned > 0)
                                        <span class="badge bg-success bg-opacity-10 text-success fw-bold">
                                            {{ number_format($d->total_assigned) }} Sasaran
                                        </span>
                                    @elseif($d->total_sasaran > 0)
                                        <span class="badge bg-light text-muted border">Belum Ada</span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-2 bg-light text-center border-top small text-muted">
                <i class="bi bi-info-circle me-1"></i> Data sasaran dapat ditambahkan melalui menu <strong>Data Sasaran &rarr; Upload Sasaran Balita & Ibu Hamil</strong> untuk kabupaten/kota lainnya di Jawa Barat.
            </div>
        </div>
    </div>
</div>

<!-- Distribusi Kuota ASN per Jenjang Jabatan Sesuai Poin 3 Rapat -->
<div class="card card-custom p-4 mb-4 shadow-sm border-0">
    <h5 class="fw-bold brand-font text-dark mb-3">
        <i class="bi bi-diagram-3-fill text-primary me-2"></i> Kapasitas Dampingan Berdasarkan Jenjang Jabatan (Aturan Hasil Rapat)
    </h5>
    <div class="row g-3">
        <div class="col-md-3 col-6">
            <div class="p-3 border rounded-3 bg-light">
                <div class="badge bg-primary px-2 py-1 mb-2">Eselon I & II (JPT)</div>
                <div class="fw-bold text-dark fs-5">{{ number_format($jptCount) }} ASN</div>
                <div class="small text-muted mt-1">Kuota: <strong>10 Sasaran</strong> (5 Gizi + 5 KEK)</div>
                <div class="small text-primary fw-semibold mt-1">Potensi: {{ number_format($jptCount * 10) }} Dampingan</div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="p-3 border rounded-3 bg-light">
                <div class="badge bg-info text-dark px-2 py-1 mb-2">JF Ahli Madya</div>
                <div class="fw-bold text-dark fs-5">{{ number_format($jfMadyaCount) }} ASN</div>
                <div class="small text-muted mt-1">Kuota: <strong>5 Sasaran</strong> (3 Gizi + 2 KEK)</div>
                <div class="small text-primary fw-semibold mt-1">Potensi: {{ number_format($jfMadyaCount * 5) }} Dampingan</div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="p-3 border rounded-3 bg-light">
                <div class="badge bg-warning text-dark px-2 py-1 mb-2">Sekdis / Kabid (JA)</div>
                <div class="fw-bold text-dark fs-5">{{ number_format($jaCount) }} ASN</div>
                <div class="small text-muted mt-1">Kuota: <strong>5 Sasaran</strong> (3 Gizi + 2 KEK)</div>
                <div class="small text-primary fw-semibold mt-1">Potensi: {{ number_format($jaCount * 5) }} Dampingan</div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="p-3 border rounded-3 bg-light">
                <div class="badge bg-secondary px-2 py-1 mb-2">JF Muda & Pengawas</div>
                <div class="fw-bold text-dark fs-5">{{ number_format($jfMudaCount) }} ASN</div>
                <div class="small text-muted mt-1">Kuota: <strong>1 Sasaran</strong> (Gizi atau KEK)</div>
                <div class="small text-primary fw-semibold mt-1">Potensi: {{ number_format($jfMudaCount * 1) }} Dampingan</div>
            </div>
        </div>
    </div>
</div>

<!-- Seluruh OPD Berdasarkan Partisipasi Pendampingan (Dengan Paginasi) -->
<div class="card card-custom p-4 shadow-sm border-0" id="tabel-opd">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h5 class="fw-bold brand-font text-dark m-0">
                <i class="bi bi-trophy-fill text-warning me-2"></i> Peringkat Keterlibatan OPD dalam Pendampingan
            </h5>
            <small class="text-muted">Peringkat keterlibatan seluruh {{ $opdsRanking->total() }} Perangkat Daerah, Badan &amp; Biro berdasarkan jumlah pegawai yang telah memilih sasaran</small>
        </div>
        <a href="{{ route('allocations.index') }}" class="btn btn-outline-primary btn-sm rounded-pill px-3.5 py-1.5 fw-semibold d-inline-flex align-items-center gap-1.5">
            <i class="bi bi-eye"></i>
            <span>Kelola Alokasi OPD</span>
        </a>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr class="small text-uppercase text-muted" style="letter-spacing: 0.5px;">
                    <th style="width: 8%;" class="text-center">Rank</th>
                    <th style="width: 45%;">Nama Dinas / Badan / Biro</th>
                    <th style="width: 17%;" class="text-center">Total Pegawai</th>
                    <th style="width: 15%;" class="text-center">Sudah Memilih</th>
                    <th style="width: 15%;" class="text-center">Persentase</th>
                </tr>
            </thead>
            <tbody>
                @foreach($opdsRanking as $idx => $opd)
                    @php
                        $rankNumber = ($opdsRanking->currentPage() - 1) * $opdsRanking->perPage() + $loop->iteration;
                    @endphp
                    <tr>
                        <td class="fw-bold text-center">
                            @if($rankNumber == 1)
                                <span class="badge bg-warning text-dark rounded-circle d-inline-flex align-items-center justify-content-center shadow-sm" style="width: 28px; height: 28px; font-weight: 800;">1</span>
                            @elseif($rankNumber == 2)
                                <span class="badge bg-secondary text-white rounded-circle d-inline-flex align-items-center justify-content-center shadow-sm" style="width: 28px; height: 28px; font-weight: 800;">2</span>
                            @elseif($rankNumber == 3)
                                <span class="badge bg-info text-white rounded-circle d-inline-flex align-items-center justify-content-center shadow-sm" style="width: 28px; height: 28px; font-weight: 800;">3</span>
                            @else
                                <span class="text-muted fw-bold">{{ $rankNumber }}</span>
                            @endif
                        </td>
                        <td>
                            <div class="fw-bold text-dark">{{ $opd->name }}</div>
                            @if(!empty($opd->is_biro))
                                <span class="badge bg-info bg-opacity-10 text-info border border-info-subtle rounded-pill me-1" style="font-size: 0.68rem;">Biro</span>
                                <small class="text-muted">{{ $opd->parent_opd_name }}</small>
                            @else
                                <small class="text-muted">Kode: <code>{{ $opd->code }}</code></small>
                            @endif
                        </td>
                        <td class="text-center fw-semibold text-dark">{{ number_format($opd->asn_profiles_count) }} ASN</td>
                        <td class="text-center">
                            <span class="badge bg-success bg-opacity-10 text-success px-3 py-1.5 fw-bold rounded-pill">
                                {{ number_format($opd->assigned_asn_count) }} ASN
                            </span>
                        </td>
                        <td class="text-center">
                            <div class="d-flex align-items-center justify-content-center">
                                <span class="fw-bold me-2">{{ $opd->rate }}%</span>
                                <div class="progress" style="width: 65px; height: 6px; border-radius: 4px;">
                                    <div class="progress-bar bg-success" style="width: {{ $opd->rate }}%;"></div>
                                </div>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <!-- Paginasi OPD Halaman Berikutnya / Sebelumnya -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mt-3 pt-3 border-top gap-2">
        <div class="small text-muted">
            Menampilkan <strong>{{ $opdsRanking->firstItem() ?? 0 }}</strong> sampai <strong>{{ $opdsRanking->lastItem() ?? 0 }}</strong> dari <strong>{{ $opdsRanking->total() }}</strong> OPD
        </div>
        <div>
            {{ $opdsRanking->fragment('tabel-opd')->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>
@endsection
