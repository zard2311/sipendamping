@extends('layouts.app')

@section('title', 'Dashboard Kepala Dinas - SIPENDAMPING')

@section('content')
<!-- Header JPT / Pimpinan OPD -->
<div class="mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-1 rounded-pill fw-bold">
                <i class="bi bi-shield-shaded me-1"></i> Dashboard Jabatan Pimpinan Tinggi (JPT)
            </span>
            <span class="badge bg-success bg-opacity-10 text-success px-3 py-1 rounded-pill fw-bold">
                <i class="bi bi-building me-1"></i> {{ $selectedOpd->name ?? 'Dinas Terkait' }}
            </span>
        </div>
        <h3 class="fw-bold brand-font text-dark m-0">
            {{ $user->name }}
        </h3>
        <p class="text-muted small m-0">
            Pemantauan Kinerja Pendampingan Seluruh Pegawai ASN di Lingkungan <strong>{{ $selectedOpd->name ?? '-' }}</strong> & Akun Pendampingan Mandiri JPT
        </p>
    </div>

    <!-- OPD Switcher -->
    <div class="d-flex align-items-center gap-2 bg-white p-2 rounded-pill shadow-sm border">
        <label class="small text-muted fw-semibold ps-2 text-nowrap"><i class="bi bi-funnel me-1"></i>Dinas / OPD:</label>
        <form method="GET" action="{{ route('dashboard') }}" class="m-0">
            <select name="opd_id" class="form-select form-select-sm border-0 bg-light rounded-pill shadow-none fw-bold text-dark" style="min-width: 280px;" onchange="this.form.submit()">
                @foreach($allOpds as $opd)
                    <option value="{{ $opd->id }}" {{ $selectedOpd && $selectedOpd->id === $opd->id ? 'selected' : '' }}>
                        {{ $opd->name }} ({{ $opd->asn_profiles_count }} ASN)
                    </option>
                @endforeach
            </select>
        </form>
    </div>
</div>

@if(isset($deficitAssignments) && $deficitAssignments->isNotEmpty())
<!-- Defisit Telur Reminder Banner -->
<div class="alert alert-warning border-0 shadow-sm rounded-4 p-3 p-md-4 mb-4" style="background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%); border-left: 5px solid #f59e0b !important;">
    <div class="d-flex align-items-start gap-3">
        <div class="p-2 bg-warning bg-opacity-25 text-warning-emphasis rounded-circle flex-shrink-0 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
            <i class="bi bi-bell-fill fs-4 text-warning"></i>
        </div>
        <div class="flex-grow-1">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <h5 class="fw-bold text-dark m-0 d-flex align-items-center">
                    <span>Pengingat: Kekurangan Distribusi Telur Sasaran Dampingan</span>
                    <span class="badge bg-danger rounded-pill ms-2 fs-6">Kurang {{ $totalEggDeficit }} Butir</span>
                </h5>
                <span class="badge bg-warning text-dark px-3 py-1 rounded-pill fw-semibold">
                    <i class="bi bi-clock-history me-1"></i> Standar: 2 Butir / Hari
                </span>
            </div>
            <p class="text-secondary mb-3" style="font-size: 0.925rem;">
                Berdasarkan durasi pendampingan yang telah berjalan, sasaran di bawah ini belum menerima jumlah telur sesuai komitmen harian (2 butir/hari untuk setiap sasaran). Segera salurkan kekurangan telur agar nutrisi sasaran binaan Anda tetap optimal.
            </p>

            <div class="row g-2">
                @foreach($deficitAssignments as $defAssign)
                    @php
                        $defStatus = $defAssign->egg_compliance_status;
                        $remChild = $defAssign->items->firstWhere('target_type', 'child')?->child;
                        $remBumil = $defAssign->items->firstWhere('target_type', 'pregnant_mother')?->pregnantMother;
                        $remType = $remChild ? 'child' : ($remBumil ? 'pregnant_mother' : '');
                        $remId = $remChild ? $remChild->id : ($remBumil ? $remBumil->id : '');
                        $remName = $remChild 
                            ? '👶 ' . $remChild->member->name . ' (Balita - KK: ' . $defAssign->family->head_of_family_name . ')' 
                            : ($remBumil ? '🤰 ' . $remBumil->member->name . ' (Bumil KEK - KK: ' . $defAssign->family->head_of_family_name . ')' : $defAssign->family->head_of_family_name);
                        $remSelectVal = $remChild ? 'child_' . $remChild->id : ($remBumil ? 'bumil_' . $remBumil->id : '');
                    @endphp
                    <div class="col-md-6 col-12">
                        <div class="bg-white p-3 rounded-3 border border-warning border-opacity-50 d-flex justify-content-between align-items-center shadow-sm">
                            <div>
                                <strong class="text-dark d-block" style="font-size: 0.9rem;">{{ $remName }}</strong>
                                <small class="text-muted d-block" style="font-size: 0.8rem;">
                                    Seharusnya Diterima (2 butir/hari): <span class="fw-bold text-dark">{{ $defStatus['expected_eggs'] }} Butir</span> | Diberikan: <span class="fw-bold text-dark">{{ $defStatus['actual_eggs'] }} Butir</span>
                                </small>
                            </div>
                            <button type="button" class="btn btn-warning btn-sm fw-bold rounded-pill px-3 text-dark text-nowrap shadow-sm btn-row-telur"
                                data-bs-toggle="modal" data-bs-target="#modalTelur"
                                data-assignment-id="{{ $defAssign->id }}"
                                data-target-type="{{ $remType }}"
                                data-target-id="{{ $remId }}"
                                data-target-name="{{ $remName }}"
                                data-select-val="{{ $remSelectVal }}">
                                <i class="bi bi-egg-fried me-1"></i> Catat Telur
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endif

<!-- Tabs Pilihan: 1. Pemantauan ASN Dinas, 2. Pendampingan Mandiri Saya -->
<ul class="nav nav-pills mb-4 p-1 bg-white rounded-pill shadow-sm border d-inline-flex" id="jptDashboardTab" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active rounded-pill px-4 py-2 fw-semibold" id="tab-dinas-monitoring" data-bs-toggle="pill" data-bs-target="#pane-dinas-monitoring" type="button" role="tab">
            <i class="bi bi-building-check me-1"></i> 1. Pemantauan ASN {{ $selectedOpd->name ?? 'Dinas' }}
            <span class="badge bg-primary rounded-pill ms-2">{{ $totalAsnInOpd }} Pegawai</span>
        </button>
    </li>
    @if($myAsnProfile)
    <li class="nav-item" role="presentation">
        <button class="nav-link rounded-pill px-4 py-2 fw-semibold" id="tab-mandiri-jpt" data-bs-toggle="pill" data-bs-target="#pane-mandiri-jpt" type="button" role="tab">
            <i class="bi bi-person-heart me-1"></i> 2. Pendampingan Mandiri Saya (Kuota JPT)
            <span class="badge {{ $myActiveAssignments->count() >= 10 ? 'bg-success' : 'bg-warning text-dark' }} rounded-pill ms-2">
                {{ $myActiveAssignments->count() }}/{{ $myAsnProfile->getQuotaRules()['total'] ?? 10 }} Sasaran
            </span>
        </button>
    </li>
    @endif
</ul>

<div class="tab-content" id="jptDashboardTabContent">
    <!-- ======================================================== -->
    <!-- TAB 1: PEMANTAUAN KINERJA SELURUH ASN DI LINGKUP DINAS  -->
    <!-- ======================================================== -->
    <div class="tab-pane fade show active" id="pane-dinas-monitoring" role="tabpanel">
        <!-- Banner Capaian Dinas -->
        <div class="card card-custom p-4 mb-4 text-white border-0 shadow-sm" style="background: linear-gradient(135deg, #0b4f3a 0%, #00875a 100%);">
            <div class="row align-items-center g-3">
                <div class="col-lg-8">
                    <span class="badge bg-warning text-dark fw-bold px-3 py-1 rounded-pill mb-2">
                        <i class="bi bi-graph-up-arrow me-1"></i> Rekapitulasi Dinas
                    </span>
                    <h4 class="fw-bold brand-font m-0 mb-2">Progres Pendampingan: {{ $selectedOpd->name ?? 'Dinas Terkait' }}</h4>
                    <p class="mb-3 text-white-50 small">
                        Dari total <strong>{{ $totalAsnInOpd }} pegawai ASN</strong> di dinas ini, sebanyak <strong>{{ $asnWithTargetCount }} ASN ({{ $participationRate }}%)</strong> telah aktif memilih keluarga sasaran balita gizi kurang dan ibu hamil KEK terdekat.
                    </p>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('allocations.index', ['search_opd' => $selectedOpd->name ?? '']) }}" class="btn btn-warning btn-sm rounded-pill px-3 fw-bold text-dark shadow-sm">
                            <i class="bi bi-person-check me-1"></i> Alokasikan Pegawai Dinas Ini
                        </a>
                        <a href="{{ route('interventions.index', ['search_dinas' => $selectedOpd->name ?? '']) }}" class="btn btn-outline-light btn-sm rounded-pill px-3 fw-semibold">
                            <i class="bi bi-egg-fried me-1"></i> Rekap PMT & Telur Dinas
                        </a>
                    </div>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <div class="bg-white bg-opacity-10 p-3 rounded-4 d-inline-block text-center border border-white border-opacity-25" style="min-width: 220px;">
                        <div class="text-white-50 small fw-semibold">Tingkat Partisipasi ASN</div>
                        <div class="display-6 fw-bold brand-font text-warning mt-1">{{ $participationRate }}%</div>
                        <div class="progress mt-2" style="height: 6px;">
                            <div class="progress-bar bg-warning" style="width: {{ max(4, $participationRate) }}%;"></div>
                        </div>
                        <small class="text-white-50 d-block mt-2">{{ $asnWithTargetCount }} dari {{ $totalAsnInOpd }} Pegawai Telah Memilih</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- 5 Kotak KPI Utama Dinas -->
        <div class="row g-3 mb-4">
            <div class="col-xl col-md-4 col-6">
                <div class="card card-custom p-3 border-0 shadow-sm border-start border-4 border-primary h-100">
                    <div class="text-muted small fw-semibold">Total ASN Dinas</div>
                    <div class="fs-4 fw-bold text-dark mt-1">{{ number_format($totalAsnInOpd) }} <small class="fs-6 text-muted">Orang</small></div>
                    <div class="small text-primary mt-1">
                        <i class="bi bi-check2-circle me-1"></i> {{ number_format($asnWithTargetCount) }} Sudah Memilih ({{ $participationRate }}%)
                    </div>
                </div>
            </div>

            <div class="col-xl col-md-4 col-6">
                <div class="card card-custom p-3 border-0 shadow-sm border-start border-4 border-success h-100">
                    <div class="text-muted small fw-semibold">Total Sasaran Dampingan</div>
                    <div class="fs-4 fw-bold text-dark mt-1">{{ number_format($totalSasaranOpd) }} <small class="fs-6 text-muted">Keluarga</small></div>
                    <div class="small text-muted mt-1">
                        <span class="badge bg-primary bg-opacity-10 text-primary">👶 {{ number_format($totalChildOpd) }} Balita</span>
                        <span class="badge bg-warning bg-opacity-10 text-dark">🤰 {{ number_format($totalBumilOpd) }} Bumil</span>
                    </div>
                </div>
            </div>

            <div class="col-xl col-md-4 col-6">
                <div class="card card-custom p-3 border-0 shadow-sm border-start border-4 border-warning h-100">
                    <div class="text-muted small fw-semibold">Distribusi Telur Dinas</div>
                    <div class="fs-4 fw-bold text-dark mt-1">{{ number_format($eggRealizationOpd) }} <small class="fs-6 text-muted">Butir</small></div>
                    <div class="small text-muted mt-1">
                        Kepatuhan: <strong class="{{ $eggComplianceOpd >= 80 ? 'text-success' : 'text-warning' }}">{{ $eggComplianceOpd }}%</strong>
                    </div>
                </div>
            </div>

            <div class="col-xl col-md-6 col-6">
                <div class="card card-custom p-3 border-0 shadow-sm border-start border-4 border-info h-100">
                    <div class="text-muted small fw-semibold">Log Kunjungan Rumah</div>
                    <div class="fs-4 fw-bold text-dark mt-1">{{ number_format($totalVisitsOpd ?? 0) }} <small class="fs-6 text-muted">Kunjungan</small></div>
                    <div class="small text-info mt-1">
                        <i class="bi bi-house-door-fill me-1"></i> Pemantauan Rumah Sasaran
                    </div>
                </div>
            </div>

            <div class="col-xl col-md-6 col-12">
                <div class="card card-custom p-3 border-0 shadow-sm border-start border-4 border-secondary h-100">
                    <div class="text-muted small fw-semibold">Daftar Tilik Terisi</div>
                    <div class="fs-4 fw-bold text-dark mt-1">{{ number_format($totalTilikOpd) }} <small class="fs-6 text-muted">Instrumen</small></div>
                    <div class="small text-secondary mt-1">
                        <i class="bi bi-clipboard-check me-1"></i> Skrining 28 Butir Indikator
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabel Pegawai ASN Dinas & Status Pendampingan -->
        <div class="card card-custom p-4 shadow-sm border-0 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h5 class="fw-bold brand-font text-dark m-0">
                        <i class="bi bi-people-fill text-primary me-2"></i> Daftar Pegawai ASN {{ $selectedOpd->name ?? '-' }}
                    </h5>
                    <small class="text-muted">Pantau status pemilihan sasaran, distribusi telur harian, serta log kunjungan rumah masing-masing pegawai</small>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="badge bg-light text-dark px-3 py-2 border rounded-pill">{{ number_format($totalAsnInOpd) }} Pegawai Terdaftar</span>

                    <!-- Dropdown Unduh Rekap ASN Sudah Memilih + Daftar Sasaran -->
                    <div class="dropdown">
                        <button class="btn btn-success btn-sm rounded-pill px-3 fw-semibold dropdown-toggle shadow-sm" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-download me-1"></i> Rekap Sudah Memilih
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 small">
                            <li>
                                <a class="dropdown-item" href="{{ route('opd.asn.export', array_filter(['type' => 'assigned', 'format' => 'excel', 'opd_id' => $selectedOpd->id ?? null, 'search_asn' => request('search_asn')])) }}">
                                    <i class="bi bi-file-earmark-excel-fill text-success me-2"></i> Download Excel (.xlsx)
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="{{ route('opd.asn.export', array_filter(['type' => 'assigned', 'format' => 'pdf', 'opd_id' => $selectedOpd->id ?? null, 'search_asn' => request('search_asn')])) }}">
                                    <i class="bi bi-file-earmark-pdf-fill text-danger me-2"></i> Download PDF (.pdf)
                                </a>
                            </li>
                        </ul>
                    </div>

                    <!-- Dropdown Unduh Rekap ASN Belum Memilih -->
                    <div class="dropdown">
                        <button class="btn btn-outline-danger btn-sm rounded-pill px-3 fw-semibold dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-x me-1"></i> Rekap Belum Memilih
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 small">
                            <li>
                                <a class="dropdown-item" href="{{ route('opd.asn.export', array_filter(['type' => 'unassigned', 'format' => 'excel', 'opd_id' => $selectedOpd->id ?? null, 'search_asn' => request('search_asn')])) }}">
                                    <i class="bi bi-file-earmark-excel-fill text-success me-2"></i> Download Excel (.xlsx)
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="{{ route('opd.asn.export', array_filter(['type' => 'unassigned', 'format' => 'pdf', 'opd_id' => $selectedOpd->id ?? null, 'search_asn' => request('search_asn')])) }}">
                                    <i class="bi bi-file-earmark-pdf-fill text-danger me-2"></i> Download PDF (.pdf)
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Filter Pencarian ASN Dinas -->
            <form method="GET" action="{{ route('dashboard') }}" class="row g-2 mb-3 bg-light p-3 rounded-3 border">
                <input type="hidden" name="opd_id" value="{{ $selectedOpd->id ?? '' }}">
                <div class="col-md-5">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search"></i></span>
                        <input type="text" name="search_asn" class="form-control border-start-0" placeholder="Cari nama atau NIP pegawai dinas..." value="{{ request('search_asn', $searchAsn ?? '') }}">
                    </div>
                </div>
                <div class="col-md-4">
                    <select name="status_filter" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua Status Pegawai ({{ $totalAsnInOpd }})</option>
                        <option value="assigned" {{ request('status_filter', $statusFilter ?? '') === 'assigned' ? 'selected' : '' }}>
                            Sudah Memilih Sasaran ({{ $asnWithTargetCount }})
                        </option>
                        <option value="unassigned" {{ request('status_filter', $statusFilter ?? '') === 'unassigned' ? 'selected' : '' }}>
                            Belum Memilih Sasaran ({{ max(0, $totalAsnInOpd - $asnWithTargetCount) }})
                        </option>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-1">
                    <button type="submit" class="btn btn-primary btn-sm rounded-pill w-100 fw-semibold">
                        <i class="bi bi-funnel"></i> Filter
                    </button>
                    @if(request('search_asn') || request('status_filter'))
                        <a href="{{ route('dashboard', ['opd_id' => $selectedOpd->id ?? '']) }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3" title="Reset">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    @endif
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 24%;">Pegawai ASN & NIP</th>
                            <th style="width: 20%;">Jabatan & Sasaran</th>
                            <th style="width: 18%;">Distribusi Telur</th>
                            <th style="width: 20%;">Log Kunjungan Rumah</th>
                            <th style="width: 18%;" class="text-center">Status & Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($asnInOpdList as $asn)
                            @php
                                $rules = $asn->getQuotaRules();
                                $activeCount = $asn->activeAssignments->count();
                                $allEggDists = $asn->activeAssignments->flatMap->eggDistributions->sortByDesc('distribution_date');
                                $totalEggsGiven = $allEggDists->sum('quantity_given');
                                $totalTargets = $asn->activeAssignments->flatMap->items->count();
                                $asnEggTarget = $totalTargets * 2 * ($currentMonthDays ?? 30);
                                $asnEggCompliance = $asnEggTarget > 0 ? round(($totalEggsGiven / $asnEggTarget) * 100, 1) : 0;
                                
                                $allVisits = $asn->activeAssignments->flatMap->visits->sortByDesc('visit_date');
                                $totalVisits = $allVisits->count();
                                $latestVisit = $allVisits->first();
                            @endphp
                            <tr>
                                <td>
                                    <div class="fw-bold text-dark d-flex align-items-center">
                                        {{ $asn->name }}
                                        @if($asn->user_id === $user->id)
                                            <span class="badge bg-warning text-dark ms-2" style="font-size: 0.65rem;">Akun Anda</span>
                                        @endif
                                    </div>
                                    <small class="text-muted d-block">NIP: {{ $asn->nip }}</small>
                                    <small class="text-secondary" style="font-size: 0.75rem;">{{ $asn->unitKerja->name ?? '-' }}</small>
                                </td>
                                <td>
                                    <span class="badge bg-primary bg-opacity-10 text-primary mb-1">{{ $rules['label'] }}</span>
                                    <div class="small text-muted mb-1">
                                        Kuota: <strong>{{ $activeCount }} / {{ $rules['total'] }}</strong>
                                    </div>
                                    @if($activeCount > 0)
                                        <div class="d-flex flex-column gap-1">
                                            @foreach($asn->activeAssignments as $asgn)
                                                <div class="p-1 px-2 border rounded bg-light" style="font-size: 0.725rem;">
                                                    @foreach($asgn->items as $it)
                                                        @if($it->child)
                                                            <span class="badge bg-primary me-1" style="font-size: 0.65rem;">👶 Balita</span> {{ $it->child->member->name }}
                                                        @elseif($it->pregnantMother)
                                                            <span class="badge bg-warning text-dark me-1" style="font-size: 0.65rem;">🤰 Bumil</span> {{ $it->pregnantMother->member->name }}
                                                        @endif
                                                    @endforeach
                                                </div>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="text-muted" style="font-size: 0.725rem;">Belum memilih sasaran</span>
                                    @endif
                                </td>
                                <td>
                                    @if($totalEggsGiven > 0)
                                        <div class="fw-bold text-dark">
                                            <i class="bi bi-egg-fried text-warning me-1"></i> {{ $totalEggsGiven }} Butir
                                        </div>
                                        <div class="text-muted small" style="font-size: 0.72rem;">
                                            Target: {{ $asnEggTarget }} ({{ $asnEggCompliance }}%)
                                        </div>
                                        <button type="button" class="btn btn-xs btn-outline-warning text-dark rounded-pill py-0 px-2 mt-1" style="font-size: 0.72rem;" data-bs-toggle="modal" data-bs-target="#modalAsnDetail-{{ $asn->id }}" onclick="activateAsnTab('{{ $asn->id }}', 'egg')">
                                            <i class="bi bi-clock-history me-1"></i>Detail ({{ $allEggDists->count() }})
                                        </button>
                                    @else
                                        <span class="badge bg-secondary bg-opacity-10 text-muted">0 Butir</span>
                                        <div class="text-muted" style="font-size: 0.72rem;">Belum ada distribusi</div>
                                    @endif
                                </td>
                                <td>
                                    @if($totalVisits > 0)
                                        <div class="fw-bold text-primary">
                                            <i class="bi bi-house-door-fill me-1"></i> {{ $totalVisits }}x Kunjungan
                                        </div>
                                        <div class="text-muted small" style="font-size: 0.72rem;">
                                            Terakhir: {{ $latestVisit->visit_date ? $latestVisit->visit_date->translatedFormat('d M Y') : '-' }}
                                        </div>
                                        <button type="button" class="btn btn-xs btn-outline-primary rounded-pill py-0 px-2 mt-1" style="font-size: 0.72rem;" data-bs-toggle="modal" data-bs-target="#modalAsnDetail-{{ $asn->id }}" onclick="activateAsnTab('{{ $asn->id }}', 'visit')">
                                            <i class="bi bi-journal-text me-1"></i>Log Kunjungan ({{ $totalVisits }})
                                        </button>
                                    @else
                                        <span class="badge bg-secondary bg-opacity-10 text-muted">Belum ada</span>
                                        <div class="text-muted" style="font-size: 0.72rem;">0 kunjungan tercatat</div>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if($activeCount >= $rules['total'])
                                        <span class="badge bg-success rounded-pill px-2 py-1 mb-1"><i class="bi bi-check-circle-fill me-1"></i> Lengkap</span>
                                    @elseif($activeCount > 0)
                                        <span class="badge bg-warning text-dark rounded-pill px-2 py-1 mb-1">Sebagian</span>
                                    @else
                                        <span class="badge bg-danger bg-opacity-10 text-danger rounded-pill px-2 py-1 mb-1">Belum Ada</span>
                                    @endif

                                    <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill px-2 py-1 d-block mx-auto mt-1" style="font-size: 0.72rem;" data-bs-toggle="modal" data-bs-target="#modalAsnDetail-{{ $asn->id }}" onclick="activateAsnTab('{{ $asn->id }}', 'visit')">
                                        <i class="bi bi-eye me-1"></i> Rincian Kinerja
                                    </button>
                                </td>
                            </tr>

                            <!-- MODAL DETAIL KINERJA ASN (LOG KUNJUNGAN RUMAH & DISTRIBUSI TELUR) -->
                            <div class="modal fade" id="modalAsnDetail-{{ $asn->id }}" tabindex="-1" aria-labelledby="modalLabel-{{ $asn->id }}" aria-hidden="true">
                                <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                                    <div class="modal-content border-0 shadow">
                                        <div class="modal-header text-white" style="background: linear-gradient(135deg, #0b4f3a 0%, #00875a 100%);">
                                            <div>
                                                <h6 class="modal-title fw-bold m-0" id="modalLabel-{{ $asn->id }}">
                                                    <i class="bi bi-person-badge me-2"></i> Log Kinerja ASN: {{ $asn->name }}
                                                </h6>
                                                <small class="text-white-50">NIP: {{ $asn->nip }} | {{ $asn->unitKerja->name ?? '-' }} ({{ $rules['label'] }})</small>
                                            </div>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        
                                        <div class="modal-body p-0">
                                            <!-- Nav Tabs Modal -->
                                            <ul class="nav nav-tabs nav-fill bg-light px-3 pt-2 border-bottom" id="tabAsnDetail-{{ $asn->id }}" role="tablist">
                                                <li class="nav-item" role="presentation">
                                                    <button class="nav-link active fw-semibold text-primary py-2" id="btn-tab-visit-{{ $asn->id }}" data-bs-toggle="tab" data-bs-target="#pane-tab-visit-{{ $asn->id }}" type="button" role="tab">
                                                        <i class="bi bi-house-door-fill me-1"></i> Log Kunjungan Rumah ({{ $totalVisits }})
                                                    </button>
                                                </li>
                                                <li class="nav-item" role="presentation">
                                                    <button class="nav-link fw-semibold text-warning text-dark py-2" id="btn-tab-egg-{{ $asn->id }}" data-bs-toggle="tab" data-bs-target="#pane-tab-egg-{{ $asn->id }}" type="button" role="tab">
                                                        <i class="bi bi-egg-fried me-1"></i> Distribusi Telur ({{ $totalEggsGiven }} Butir)
                                                    </button>
                                                </li>
                                                <li class="nav-item" role="presentation">
                                                    <button class="nav-link fw-semibold text-secondary py-2" id="btn-tab-target-{{ $asn->id }}" data-bs-toggle="tab" data-bs-target="#pane-tab-target-{{ $asn->id }}" type="button" role="tab">
                                                        <i class="bi bi-people-fill me-1"></i> Sasaran Dampingan ({{ $activeCount }})
                                                    </button>
                                                </li>
                                            </ul>

                                            <div class="tab-content p-3">
                                                <!-- Tab Pane 1: Log Kunjungan Rumah -->
                                                <div class="tab-pane fade show active" id="pane-tab-visit-{{ $asn->id }}" role="tabpanel">
                                                    @if($totalVisits > 0)
                                                        <div class="table-responsive">
                                                            <table class="table table-sm table-hover align-middle mb-0" style="font-size: 0.85rem;">
                                                                <thead class="table-light">
                                                                    <tr>
                                                                        <th>Tanggal</th>
                                                                        <th>Jenis & Sasaran</th>
                                                                        <th>Kondisi Umum</th>
                                                                        <th>Masalah & Intervensi</th>
                                                                        <th class="text-center">Foto Bukti</th>
                                                                    </tr>
                                                                </thead>
                                                                <tbody>
                                                                    @foreach($allVisits as $vst)
                                                                        <tr>
                                                                            <td class="text-nowrap fw-semibold">
                                                                                {{ $vst->visit_date ? $vst->visit_date->translatedFormat('d M Y') : '-' }}
                                                                            </td>
                                                                            <td>
                                                                                <span class="badge bg-primary bg-opacity-10 text-primary mb-1">
                                                                                    {{ $vst->visit_type === 'home_visit' ? 'Kunjungan Rumah' : ucfirst(str_replace('_', ' ', $vst->visit_type)) }}
                                                                                </span>
                                                                                <div class="small fw-semibold text-dark">
                                                                                    @foreach($vst->assignment?->items ?? [] as $item)
                                                                                        @if($item->child)
                                                                                            👶 {{ $item->child->member->name }}
                                                                                        @elseif($item->pregnantMother)
                                                                                            🤰 {{ $item->pregnantMother->member->name }}
                                                                                        @endif
                                                                                    @endforeach
                                                                                </div>
                                                                            </td>
                                                                            <td>
                                                                                <span class="text-muted">{{ $vst->general_condition ?: '-' }}</span>
                                                                            </td>
                                                                            <td>
                                                                                @if($vst->identified_problems)
                                                                                    <div class="text-danger small"><strong>Masalah:</strong> {{ $vst->identified_problems }}</div>
                                                                                @endif
                                                                                @if($vst->action_taken)
                                                                                    <div class="text-success small"><strong>Tindakan:</strong> {{ $vst->action_taken }}</div>
                                                                                @endif
                                                                                @if(!$vst->identified_problems && !$vst->action_taken)
                                                                                    <span class="text-muted">-</span>
                                                                                @endif
                                                                            </td>
                                                                            <td class="text-center">
                                                                                @if($vst->photo_path)
                                                                                    <a href="{{ asset('storage/' . $vst->photo_path) }}" target="_blank" class="btn btn-xs btn-outline-info rounded-pill py-0 px-2" style="font-size: 0.75rem;">
                                                                                        <i class="bi bi-image"></i> Lihat
                                                                                    </a>
                                                                                @else
                                                                                    <span class="text-muted small">-</span>
                                                                                @endif
                                                                            </td>
                                                                        </tr>
                                                                    @endforeach
                                                                </tbody>
                                                            </table>
                                                        </div>
                                                    @else
                                                        <div class="text-center py-4 text-muted">
                                                            <i class="bi bi-journal-x fs-2 d-block mb-2 text-secondary"></i>
                                                            Belum ada log kunjungan rumah yang dicatat oleh pegawai ini.
                                                        </div>
                                                    @endif
                                                </div>

                                                <!-- Tab Pane 2: Distribusi Telur -->
                                                <div class="tab-pane fade" id="pane-tab-egg-{{ $asn->id }}" role="tabpanel">
                                                    <div class="d-flex justify-content-between align-items-center mb-3 bg-light p-2 rounded border">
                                                        <div class="small">
                                                            Target Bulanan: <strong>{{ $asnEggTarget }} Butir</strong> (2 butir/hari x {{ $totalTargets }} sasaran)
                                                        </div>
                                                        <div class="small">
                                                            Realisasi: <strong class="text-warning">{{ $totalEggsGiven }} Butir</strong> ({{ $asnEggCompliance }}%)
                                                        </div>
                                                    </div>

                                                    @if($allEggDists->count() > 0)
                                                        <div class="table-responsive">
                                                            <table class="table table-sm table-hover align-middle mb-0" style="font-size: 0.85rem;">
                                                                <thead class="table-light">
                                                                    <tr>
                                                                        <th>Tanggal</th>
                                                                        <th>Sasaran Penerima</th>
                                                                        <th>Jumlah</th>
                                                                        <th>Metode Penyerahan</th>
                                                                        <th>Catatan / Keterangan</th>
                                                                        <th class="text-center">Bukti Foto</th>
                                                                    </tr>
                                                                </thead>
                                                                <tbody>
                                                                    @foreach($allEggDists as $egg)
                                                                        <tr>
                                                                            <td class="text-nowrap fw-semibold">
                                                                                {{ $egg->distribution_date ? $egg->distribution_date->translatedFormat('d M Y') : '-' }}
                                                                            </td>
                                                                            <td>
                                                                                <span class="fw-semibold text-dark">{{ $egg->recipient_name }}</span>
                                                                            </td>
                                                                            <td>
                                                                                <span class="badge bg-warning text-dark fw-bold px-2 py-1">
                                                                                    🥚 {{ $egg->quantity_given }} Butir
                                                                                </span>
                                                                            </td>
                                                                            <td>
                                                                                <span class="badge bg-light text-dark border">
                                                                                    {{ $egg->delivery_method_label }}
                                                                                </span>
                                                                            </td>
                                                                            <td>
                                                                                <small class="text-muted">{{ $egg->notes ?: '-' }}</small>
                                                                            </td>
                                                                            <td class="text-center">
                                                                                @if($egg->proof_photo_path)
                                                                                    <a href="{{ asset('storage/' . $egg->proof_photo_path) }}" target="_blank" class="btn btn-xs btn-outline-warning text-dark rounded-pill py-0 px-2" style="font-size: 0.75rem;">
                                                                                        <i class="bi bi-camera"></i> Bukti
                                                                                    </a>
                                                                                @else
                                                                                    <span class="text-muted small">-</span>
                                                                                @endif
                                                                            </td>
                                                                        </tr>
                                                                    @endforeach
                                                                </tbody>
                                                            </table>
                                                        </div>
                                                    @else
                                                        <div class="text-center py-4 text-muted">
                                                            <i class="bi bi-egg fs-2 d-block mb-2 text-secondary"></i>
                                                            Belum ada riwayat distribusi telur yang dicatat oleh pegawai ini.
                                                        </div>
                                                    @endif
                                                </div>

                                                <!-- Tab Pane 3: Sasaran Dampingan Aktif -->
                                                <div class="tab-pane fade" id="pane-tab-target-{{ $asn->id }}" role="tabpanel">
                                                    @if($activeCount > 0)
                                                        <div class="row g-2">
                                                            @foreach($asn->activeAssignments as $asgn)
                                                                <div class="col-md-6">
                                                                    <div class="p-3 border rounded-3 bg-light h-100">
                                                                        @foreach($asgn->items as $it)
                                                                            <div class="d-flex align-items-center justify-content-between mb-2">
                                                                                <div>
                                                                                    @if($it->child)
                                                                                        <span class="badge bg-primary me-1">👶 Balita Gizi Kurang</span>
                                                                                        <h6 class="fw-bold m-0 mt-1 text-dark">{{ $it->child->member->name }}</h6>
                                                                                    @elseif($it->pregnantMother)
                                                                                        <span class="badge bg-warning text-dark me-1">🤰 Ibu Hamil KEK</span>
                                                                                        <h6 class="fw-bold m-0 mt-1 text-dark">{{ $it->pregnantMother->member->name }}</h6>
                                                                                    @endif
                                                                                </div>
                                                                                <span class="badge bg-white text-dark border">
                                                                                    🥚 {{ $asgn->eggDistributions->sum('quantity_given') }} Butir
                                                                                </span>
                                                                            </div>
                                                                        @endforeach
                                                                        <div class="small text-muted mb-2">
                                                                            <i class="bi bi-geo-alt text-danger me-1"></i>
                                                                            {{ $asgn->family->village->name ?? '-' }}, Kec. {{ $asgn->family->village->subDistrict->name ?? '-' }}
                                                                        </div>
                                                                        <div class="small text-secondary">
                                                                            <i class="bi bi-clipboard-check text-info me-1"></i>
                                                                            {{ $asgn->checklistAssessments->count() }}x Pengisian Daftar Tilik
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            @endforeach
                                                        </div>
                                                    @else
                                                        <div class="text-center py-4 text-muted">
                                                            <i class="bi bi-person-x fs-2 d-block mb-2 text-secondary"></i>
                                                            Pegawai ini belum memilih keluarga sasaran dampingan.
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="modal-footer bg-light py-2">
                                            <button type="button" class="btn btn-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Tutup</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted">
                                    <i class="bi bi-info-circle fs-2 d-block mb-2 text-secondary"></i>
                                    Tidak ada data pegawai ASN di dinas ini yang sesuai kriteria pencarian.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $asnInOpdList->links() }}
            </div>
        </div>

        <!-- Pemetaan Sasaran Stunting per Kabupaten / Kota Jawa Barat -->
        @if(isset($districtStats))
        <div class="card card-custom p-4 shadow-sm border-0 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h5 class="fw-bold brand-font text-dark m-0">
                        <i class="bi bi-geo-alt-fill text-danger me-2"></i> Distribusi Sasaran & Capaian Pendampingan ASN per Kab/Kota
                    </h5>
                    <small class="text-muted">Overview sasaran stunting Jawa Barat dan progres pemilihan sasaran oleh ASN</small>
                </div>
                <a href="{{ route('targets.index') }}" class="btn btn-outline-success btn-sm rounded-pill px-3">
                    <i class="bi bi-people me-1"></i> Lihat Data Sasaran
                </a>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="small text-uppercase text-muted">
                            <th style="width: 5%;" class="text-center">No</th>
                            <th style="width: 30%;">Kabupaten / Kota</th>
                            <th style="width: 20%;">Rincian Sasaran</th>
                            <th style="width: 15%;" class="text-center">Total Sasaran</th>
                            <th style="width: 15%;" class="text-center">Sudah Dipilih ASN</th>
                            <th style="width: 15%;" class="text-center">Ketercakupan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($districtStats->where('total_sasaran', '>', 0) as $idx => $d)
                            <tr>
                                <td class="text-center fw-bold text-muted">{{ $loop->iteration }}</td>
                                <td>
                                    <strong class="text-dark">{{ $d->name }}</strong>
                                    <small class="text-muted d-block">Kode: <code>{{ $d->code }}</code></small>
                                </td>
                                <td>
                                    <div class="small">
                                        <span class="badge bg-primary bg-opacity-10 text-primary">👶 {{ number_format($d->total_balita) }} Balita</span>
                                        <span class="badge bg-warning bg-opacity-10 text-dark">🤰 {{ number_format($d->total_bumil) }} Bumil</span>
                                    </div>
                                </td>
                                <td class="text-center fw-bold fs-6 text-dark">
                                    {{ number_format($d->total_sasaran) }} Jiwa
                                </td>
                                <td class="text-center">
                                    @if($d->total_assigned > 0)
                                        <span class="badge bg-success bg-opacity-10 text-success px-3 py-2 fw-bold">
                                            <i class="bi bi-check2-circle me-1"></i> {{ number_format($d->total_assigned) }} Sasaran
                                        </span>
                                    @else
                                        <span class="badge bg-light text-muted border px-2 py-1">0 Sasaran</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="fw-bold {{ $d->coverage_rate > 0 ? 'text-success' : 'text-muted' }}">
                                        {{ $d->coverage_rate }}%
                                    </span>
                                    <div class="progress mt-1" style="height: 5px;">
                                        <div class="progress-bar {{ $d->coverage_rate > 0 ? 'bg-success' : 'bg-secondary' }}" style="width: {{ max(5, $d->coverage_rate) }}%;"></div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>

    <!-- ======================================================== -->
    <!-- TAB 2: PENDAMPINGAN MANDIRI SAYA (KUOTA JPT: 10 SASARAN) -->
    <!-- ======================================================== -->
    @if($myAsnProfile)
    <div class="tab-pane fade" id="pane-mandiri-jpt" role="tabpanel">
        <!-- Banner Tugas JPT -->
        <div class="card card-custom p-4 mb-4 text-white border-0 shadow-sm" style="background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);">
            <div class="row align-items-center g-3">
                <div class="col-lg-8">
                    <span class="badge bg-warning text-dark fw-bold px-3 py-1 rounded-pill mb-2">
                        <i class="bi bi-star-fill me-1"></i> Ketentuan Kuota JPT / Eselon II
                    </span>
                    <h4 class="fw-bold brand-font m-0 mb-2">Pendampingan Pribadi: {{ $user->name }}</h4>
                    <p class="mb-3 text-white-50 small">
                        Sebagai Pejabat Pimpinan Tinggi (JPT), kuota wajib pendampingan Anda adalah <strong>10 Sasaran (5 Balita Gizi Kurang & 5 Ibu Hamil KEK)</strong> di sekitar wilayah domisili tempat tinggal Anda.
                    </p>
                    <div class="d-flex flex-wrap gap-2">
                        @if($myActiveAssignments->count() < 10)
                            <a href="{{ route('allocations.index', ['tab' => 'mandiri']) }}" class="btn btn-warning btn-sm rounded-pill px-3 fw-bold text-dark shadow-sm">
                                <i class="bi bi-plus-circle me-1"></i> Pilih Sasaran Dampingan (Kurang {{ 10 - $myActiveAssignments->count() }})
                            </a>
                        @endif
                        <a href="{{ route('eggs.index') }}" class="btn btn-outline-light btn-sm rounded-pill px-3 fw-semibold">
                            <i class="bi bi-egg-fried me-1"></i> Catat Distribusi Telur
                        </a>
                        <a href="{{ route('interventions.screening') }}" class="btn btn-outline-light btn-sm rounded-pill px-3 fw-semibold">
                            <i class="bi bi-clipboard2-check me-1"></i> Isi Daftar Tilik
                        </a>
                        <a href="{{ route('visits.index') }}" class="btn btn-outline-light btn-sm rounded-pill px-3 fw-semibold">
                            <i class="bi bi-geo-alt me-1"></i> Log Kunjungan
                        </a>
                    </div>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <div class="bg-white bg-opacity-10 p-3 rounded-4 d-inline-block text-center border border-white border-opacity-25" style="min-width: 220px;">
                        <div class="text-white-50 small fw-semibold">Progres Kuota JPT</div>
                        <div class="display-6 fw-bold brand-font text-warning mt-1">{{ $myActiveAssignments->count() }} / 10</div>
                        <div class="progress mt-2" style="height: 6px;">
                            <div class="progress-bar bg-warning" style="width: {{ ($myActiveAssignments->count() / 10) * 100 }}%;"></div>
                        </div>
                        <small class="text-white-50 d-block mt-2">
                            {{ $myTotalChildren }}/5 Balita &bull; {{ $myTotalPregnantMothers }}/5 Bumil
                        </small>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4 KPI Pribadi JPT -->
        <div class="row g-3 mb-4">
            <div class="col-md-3 col-6">
                <div class="card card-custom p-3 border-0 shadow-sm border-start border-4 border-primary">
                    <div class="text-muted small fw-semibold">Sasaran Balita Gizi Kurang</div>
                    <div class="fs-4 fw-bold text-dark mt-1">{{ $myTotalChildren }} <small class="fs-6 text-muted">/ 5 Anak</small></div>
                    <div class="small text-primary mt-1">
                        {{ $myTotalChildren >= 5 ? 'Kuota Terpenuhi' : 'Kurang ' . (5 - $myTotalChildren) . ' Balita' }}
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card card-custom p-3 border-0 shadow-sm border-start border-4 border-warning">
                    <div class="text-muted small fw-semibold">Sasaran Ibu Hamil KEK</div>
                    <div class="fs-4 fw-bold text-dark mt-1">{{ $myTotalPregnantMothers }} <small class="fs-6 text-muted">/ 5 Ibu</small></div>
                    <div class="small text-warning mt-1">
                        {{ $myTotalPregnantMothers >= 5 ? 'Kuota Terpenuhi' : 'Kurang ' . (5 - $myTotalPregnantMothers) . ' Bumil' }}
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card card-custom p-3 border-0 shadow-sm border-start border-4 border-success">
                    <div class="text-muted small fw-semibold">Realisasi Telur Pribadi</div>
                    <div class="fs-4 fw-bold text-dark mt-1">{{ number_format($myEggRealization) }} <small class="fs-6 text-muted">Butir</small></div>
                    <div class="small text-muted mt-1">
                        Kepatuhan: <strong class="{{ $myEggComplianceRate >= 80 ? 'text-success' : 'text-warning' }}">{{ $myEggComplianceRate }}%</strong>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card card-custom p-3 border-0 shadow-sm border-start border-4 border-info">
                    <div class="text-muted small fw-semibold">Daftar Tilik Pemantauan</div>
                    <div class="fs-4 fw-bold text-dark mt-1">{{ number_format($myChecklistCount) }} <small class="fs-6 text-muted">Instrumen</small></div>
                    <div class="small text-info mt-1">
                        Pemantauan Berkala
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabel Komprehensif: Daftar Sasaran Dampingan Aktif Mandiri (JPT / Sekda) -->
        @include('dashboard.partials.active-targets-table', [
            'activeAssignments' => $myActiveAssignments,
            'asn' => $myAsnProfile
        ])
    </div>
    @endif
</div>

<script>

function activateAsnTab(asnId, tabType) {
    setTimeout(function() {
        var tabBtnId = tabType === 'egg' ? 'btn-tab-egg-' + asnId : (tabType === 'target' ? 'btn-tab-target-' + asnId : 'btn-tab-visit-' + asnId);
        var triggerEl = document.getElementById(tabBtnId);
        if (triggerEl) {
            var tab = new bootstrap.Tab(triggerEl);
            tab.show();
        }
    }, 150);
}
</script>
@endsection
