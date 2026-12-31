@extends('layouts.app')

@section('title', 'Data Keluarga & Sasaran Pendampingan - SIPENDAMPING')

@push('styles')
<style>
    .nav-link-bumil.active {
        background: linear-gradient(135deg, #d63384 0%, #ad1457 100%) !important;
        color: #ffffff !important;
        box-shadow: 0 4px 12px rgba(214, 51, 132, 0.35);
    }
    .nav-link-bumil:not(.active):hover {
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

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h3 class="fw-bold brand-font text-dark m-0">
            <i class="bi bi-people-fill text-primary me-2"></i>Data Keluarga & Sasaran Pendampingan
        </h3>
        <p class="text-muted small m-0">Master Data Balita Gizi Kurang & Ibu Hamil KEK se-Bandung Raya Jawa Barat</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        @if(Auth::user()->asnProfile)
            <a href="{{ route('allocations.index', ['tab' => 'mandiri']) }}" class="btn btn-warning rounded-pill px-3 shadow-sm fw-bold text-dark">
                <i class="bi bi-geo-alt-fill me-1"></i> Pilih Sasaran Terdekat Domisili
            </a>
        @endif
        @if(Auth::user()->isSuperAdmin() || Auth::user()->isAdminProgram())
            <button class="btn btn-primary rounded-pill px-3 shadow-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#modalTambahSasaran">
                <i class="bi bi-plus-circle-fill me-1"></i> Tambah Sasaran Manual
            </button>
            <button class="btn btn-outline-success rounded-pill px-3 shadow-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#modalUploadExcel">
                <i class="bi bi-file-earmark-spreadsheet-fill me-1"></i> Upload Tambahan Data Sasaran (Excel)
            </button>
        @endif
    </div>
</div>

@if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show shadow-sm rounded-3 mb-3" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>
        <strong>Gagal menyimpan data:</strong>
        <ul class="mb-0 mt-1 small">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if(Auth::user()->asnProfile)
    @php
        $asnRules = Auth::user()->asnProfile->getQuotaRules();
        $asnActiveCount = Auth::user()->asnProfile->activeAssignments->count();
        $asnQuotaRemaining = max(0, ($asnRules['total'] ?? 0) - $asnActiveCount);
    @endphp
    @if($asnQuotaRemaining > 0)
        <div class="alert alert-warning border-0 shadow-sm rounded-3 d-flex flex-wrap justify-content-between align-items-center mb-3 p-3">
            <div class="d-flex align-items-center mb-2 mb-md-0">
                <i class="bi bi-info-circle-fill fs-3 text-warning me-3"></i>
                <div>
                    <div class="fw-bold text-dark">Ketentuan Kuota Pendampingan Anda: {{ $asnActiveCount }}/{{ $asnRules['total'] }} Sasaran (Sisa Kuota: {{ $asnQuotaRemaining }} Sasaran)</div>
                    <div class="small text-muted">
                        Pilih sasaran langsung melalui tombol <strong>Pilih Dampingan</strong> pada tabel di bawah, atau buka fitur rekomendasi terdekat domisili.
                    </div>
                </div>
            </div>
            <a href="{{ route('allocations.index', ['tab' => 'mandiri']) }}" class="btn btn-dark btn-sm rounded-pill px-3 fw-bold">
                <i class="bi bi-geo-alt me-1 text-warning"></i> Buka Rekomendasi Domisili
            </a>
        </div>
    @endif
@endif

@if(Auth::user()->isPuskesmas())
    <div class="alert alert-info border-0 shadow-sm rounded-3 d-flex align-items-center mb-3">
        <i class="bi bi-hospital-fill fs-3 text-info me-3"></i>
        <div>
            <div class="fw-bold text-dark">Wilayah Binaan: {{ Auth::user()->puskesmas_name ?? Auth::user()->name }}</div>
            <div class="small text-muted">
                Sistem mengunci dan menyaring khusus sasaran binaan <strong>{{ Auth::user()->puskesmas_name ?? Auth::user()->name }}</strong> ({{ Auth::user()->wilayah_kerja_name }}). Sasaran dari faskes / Puskesmas lain tidak ditampilkan.
            </div>
        </div>
    </div>
@endif

<!-- Tabs Pilihan: Balita Gizi Kurang & Ibu Hamil KEK (Poin 4 Rapat) -->
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
    <ul class="nav nav-pills p-1 bg-white rounded-pill shadow-sm border" id="sasaranTab" role="tablist">
        <li class="nav-item">
            <a class="nav-link rounded-pill px-4 py-2 fw-semibold {{ $tab === 'gizi_kurang' ? 'active' : '' }}" href="{{ route('targets.index', ['tab' => 'gizi_kurang']) }}">
                👶 Balita Gizi Kurang <span class="badge bg-light text-dark ms-1">{{ number_format($totalGiziKurang) }}</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link nav-link-bumil rounded-pill px-4 py-2 fw-semibold {{ $tab === 'bumil_kek' ? 'active' : '' }}" href="{{ route('targets.index', ['tab' => 'bumil_kek']) }}">
                🤰 Ibu Hamil KEK <span class="badge bg-light text-dark ms-1">{{ number_format($totalBumilKek) }}</span>
            </a>
        </li>
    </ul>

    <div class="small text-muted">
        @if($tab === 'gizi_kurang')
            Menampilkan data balita sasaran gizi kurang / stunting
        @else
            Menampilkan data ibu hamil dengan lingkar lengan atas (LiLA) &lt; 23.5 cm
        @endif
    </div>
</div>

<!-- Filter & Search Bar -->
<div class="card card-custom p-3 mb-4 shadow-sm border-0">
    <form method="GET" action="{{ route('targets.index') }}">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <div class="row g-2 align-items-center">
            <div class="col-md-3">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" class="form-control border-start-0" placeholder="Cari nama, NIK, alamat..." value="{{ request('q') }}">
                </div>
            </div>
            <div class="col-md-2">
                @if(Auth::user()->isPuskesmas())
                    <input type="text" class="form-control form-control-sm bg-light" value="{{ Auth::user()->district->name ?? 'Kabupaten Terkunci' }}" disabled title="Wilayah kerja terkunci">
                @else
                    <select name="district_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua Kab / Kota...</option>
                        @foreach($districts as $d)
                            <option value="{{ $d->id }}" {{ request('district_id') == $d->id ? 'selected' : '' }}>{{ $d->name }}</option>
                        @endforeach
                    </select>
                @endif
            </div>
            <div class="col-md-2">
                @if(Auth::user()->isPuskesmas())
                    <input type="text" class="form-control form-control-sm bg-light" value="{{ Auth::user()->subDistrict->name ?? 'Kecamatan Terkunci' }}" disabled title="Kecamatan wilayah kerja terkunci">
                @else
                    <select name="sub_district_id" class="form-select form-select-sm" onchange="this.form.submit()" {{ $subDistricts->isEmpty() ? 'disabled' : '' }}>
                        <option value="">{{ $subDistricts->isEmpty() ? '-- Semua Kecamatan --' : 'Semua Kecamatan...' }}</option>
                        @foreach($subDistricts as $sd)
                            <option value="{{ $sd->id }}" {{ request('sub_district_id') == $sd->id ? 'selected' : '' }}>{{ $sd->name }}</option>
                        @endforeach
                    </select>
                @endif
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">Status Dampingan...</option>
                    <option value="unassigned" {{ request('status') === 'unassigned' ? 'selected' : '' }}>Belum Dipilih (Tersedia)</option>
                    <option value="assigned" {{ request('status') === 'assigned' ? 'selected' : '' }}>Sudah Dipilih (Terkunci)</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm rounded-pill w-100 fw-semibold">
                    <i class="bi bi-funnel"></i> Terapkan
                </button>
                @if(request('q') || request('district_id') || request('sub_district_id') || request('status') || request('age_filter') || request('target_status'))
                    <a href="{{ route('targets.index', ['tab' => $tab]) }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3" title="Reset Filter">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                @endif
            </div>
        </div>

        @if($tab === 'gizi_kurang')
            <div class="row g-2 align-items-center mt-2 pt-2 border-top">
                <div class="col-md-3">
                    <div class="d-flex align-items-center">
                        <label class="small text-muted me-2 text-nowrap fw-semibold"><i class="bi bi-clock-history me-1 text-primary"></i>Usia Balita:</label>
                        <select name="age_filter" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">Semua Rentang Usia</option>
                            <option value="under_5" {{ request('age_filter') === 'under_5' ? 'selected' : '' }}>Balita Aktif (&lt; 5 Thn / &lt; 60 Bln)</option>
                            <option value="over_5" {{ request('age_filter') === 'over_5' ? 'selected' : '' }}>⚠️ Lewat Usia (≥ 5 Thn / ≥ 60 Bln)</option>
                            <option value="baduta" {{ request('age_filter') === 'baduta' ? 'selected' : '' }}>Baduta (0 - 23 Bulan)</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="d-flex align-items-center">
                        <label class="small text-muted me-2 text-nowrap fw-semibold"><i class="bi bi-shield-check me-1 text-success"></i>Status Sasaran:</label>
                        <select name="target_status" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="active" {{ ($targetStatusFilter ?? 'active') === 'active' ? 'selected' : '' }}>Sasaran Aktif ({{ number_format($totalActiveChildren ?? 0) }})</option>
                            <option value="excluded" {{ ($targetStatusFilter ?? '') === 'excluded' ? 'selected' : '' }}>Dikeluarkan dari Sasaran ({{ number_format($totalExcludedChildren ?? 0) }})</option>
                            <option value="all" {{ ($targetStatusFilter ?? '') === 'all' ? 'selected' : '' }}>Semua Status</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-6 text-md-end text-muted small">
                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 me-1">
                        <i class="bi bi-check-circle me-1"></i>Aktif: {{ number_format($totalActiveChildren ?? 0) }}
                    </span>
                    @if(($overAgeActiveCount ?? 0) > 0)
                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 me-1">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i>Lewat Usia: {{ number_format($overAgeActiveCount) }}
                        </span>
                    @endif
                    <span class="badge bg-secondary bg-opacity-10 text-secondary border me-1">
                        <i class="bi bi-archive me-1"></i>Dikeluarkan: {{ number_format($totalExcludedChildren ?? 0) }}
                    </span>
                </div>
            </div>
        @else
            <div class="row g-2 align-items-center mt-2 pt-2 border-top">
                <div class="col-md-4">
                    <div class="d-flex align-items-center">
                        <label class="small text-muted me-2 text-nowrap fw-semibold"><i class="bi bi-shield-check me-1 text-success"></i>Status Sasaran:</label>
                        <select name="target_status" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="active" {{ ($targetStatusFilter ?? 'active') === 'active' ? 'selected' : '' }}>Sasaran Aktif ({{ number_format($totalActiveBumil ?? 0) }})</option>
                            <option value="excluded" {{ ($targetStatusFilter ?? '') === 'excluded' ? 'selected' : '' }}>Dikeluarkan dari Sasaran ({{ number_format($totalExcludedBumil ?? 0) }})</option>
                            <option value="all" {{ ($targetStatusFilter ?? '') === 'all' ? 'selected' : '' }}>Semua Status</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-8 text-md-end text-muted small">
                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 me-1">
                        <i class="bi bi-check-circle me-1"></i>Aktif: {{ number_format($totalActiveBumil ?? 0) }}
                    </span>
                    <span class="badge bg-secondary bg-opacity-10 text-secondary border me-1">
                        <i class="bi bi-archive me-1"></i>Dikeluarkan: {{ number_format($totalExcludedBumil ?? 0) }}
                    </span>
                </div>
            </div>
        @endif
    </form>
</div>

<!-- ========================================== -->
<!-- TAB 1: DAFTAR BALITA GIZI KURANG -->
<!-- ========================================== -->
@if($tab === 'gizi_kurang')
    @if(($overAgeActiveCount ?? 0) > 0 && (Auth::user()->isSuperAdmin() || Auth::user()->isAdminProgram() || Auth::user()->isSekda() || Auth::user()->isPuskesmas()))
        <!-- Banner Deteksi Balita Lewat Usia 5 Tahun (>= 60 Bulan) -->
        <div class="alert alert-danger border-0 shadow-sm rounded-4 mb-4 p-3 bg-danger bg-opacity-10 border-start border-4 border-danger">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div class="d-flex align-items-center">
                    <div class="bg-danger text-white rounded-circle p-2 me-3 d-flex align-items-center justify-content-center shadow-sm" style="width: 48px; height: 48px; min-width: 48px;">
                        <i class="bi bi-exclamation-triangle-fill fs-4"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold text-danger mb-1">
                            <i class="bi bi-radar me-1"></i>Deteksi Usia: Ditemukan {{ number_format($overAgeActiveCount) }} Balita Telah Melewati Batas Usia 5 Tahun (≥ 60 Bulan)
                        </h6>
                        <p class="small text-secondary mb-0">
                            Sesuai standar pemantauan intervensi balita gizi kurang & stunting, anak berusia di atas 5 tahun tidak lagi masuk kriteria penerima PMT balita dan disarankan dikeluarkan dari sasaran aktif.
                        </p>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('targets.index', ['tab' => 'gizi_kurang', 'age_filter' => 'over_5', 'target_status' => 'active']) }}" class="btn btn-outline-danger btn-sm rounded-pill px-3 fw-bold">
                        <i class="bi bi-eye-fill me-1"></i> Lihat {{ number_format($overAgeActiveCount) }} Balita &gt; 5 Thn
                    </a>
                    @if(Auth::user()->isSuperAdmin() || Auth::user()->isAdminProgram() || Auth::user()->isPuskesmas())
                        <form method="POST" action="{{ route('targets.children.bulk-exclude-over-age') }}" onsubmit="return confirm('Apakah Anda yakin ingin mengeluarkan seluruh {{ $overAgeActiveCount }} balita yang berusia di atas 5 tahun dari sasaran aktif?\n\nStatus sasaran akan diubah menjadi lewat usia dan penugasan ASN terkait akan dibebaskan.');">
                            @csrf
                            <button type="submit" class="btn btn-danger btn-sm rounded-pill px-3 fw-bold shadow-sm">
                                <i class="bi bi-box-arrow-right me-1"></i> Keluarkan Semua ({{ number_format($overAgeActiveCount) }} Anak)
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    @elseif(($totalExcludedChildren ?? 0) > 0 && request('age_filter') !== 'over_5')
        <!-- Banner Deteksi Bersih -->
        <div class="alert alert-success border-0 shadow-sm rounded-4 mb-3 p-3 bg-success bg-opacity-10 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center">
                <i class="bi bi-shield-check text-success fs-3 me-3"></i>
                <div>
                    <strong class="text-success">Deteksi Bersih: Tidak ada balita aktif yang melebihi batas usia 5 tahun.</strong>
                    <div class="small text-muted">Sebanyak {{ number_format($totalExcludedChildren) }} balita telah dikeluarkan dari sasaran aktif dan tersimpan aman di riwayat sistem.</div>
                </div>
            </div>
            <a href="{{ route('targets.index', ['tab' => 'gizi_kurang', 'target_status' => 'excluded']) }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                <i class="bi bi-archive me-1"></i> Lihat Data Dikeluarkan ({{ number_format($totalExcludedChildren) }})
            </a>
        </div>
    @endif

    <div class="card card-custom p-4 shadow-sm border-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="table-layout: auto; width: 100%;">
                <thead class="table-light small">
                    <tr>
                        <th>Nama Balita &amp; Ortu</th>
                        <th>Jenis &amp; Usia</th>
                        <th>Wilayah &amp; Alamat</th>
                        <th>Posyandu / Puskesmas</th>
                        <th class="text-center">Status</th>
                        <th>ASN Pendamping</th>
                        @if(Auth::user()->isSuperAdmin() || Auth::user()->isAdminProgram())
                            <th class="text-center">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($children as $child)
                        @php
                            $member = $child->member;
                            $family = $member->family ?? null;
                            $assignedItem = $child->activeAssignmentItem;
                            $assignedAsn = $assignedItem ? $assignedItem->assignment->asnProfile : null;
                            $village = $family->village ?? null;
                            $subDistrict = $village->subDistrict ?? null;
                            $district = $subDistrict->district ?? null;
                        @endphp
                        <tr class="{{ $child->isExcluded() ? 'table-light opacity-75' : ($child->isOverFiveYears() ? 'bg-danger bg-opacity-10' : '') }}">
                            <td>
                                <div class="fw-bold text-dark">{{ $member->name ?? 'Tanpa Nama' }}</div>
                                <small class="text-muted d-block">NIK: {{ $member->nik ?? '-' }}</small>
                                <small class="text-secondary"><i class="bi bi-people me-1"></i>{{ $family->head_of_family_name ?? '-' }}</small>
                            </td>
                            <td>
                                <div>
                                    <span class="badge {{ ($member->gender ?? 'L') === 'L' ? 'bg-primary' : 'bg-danger' }} bg-opacity-10 {{ ($member->gender ?? 'L') === 'L' ? 'text-primary' : 'text-danger' }}">
                                        {{ ($member->gender ?? 'L') === 'L' ? 'Laki-laki' : 'Perempuan' }}
                                    </span>
                                </div>
                                <div class="mt-1">
                                    <small class="text-muted d-block">
                                        {{ $member->birth_date ? \Carbon\Carbon::parse($member->birth_date)->format('d M Y') : '-' }}
                                        <strong>({{ $child->age_in_months }} Bln)</strong>
                                    </small>
                                    @if($child->isOverFiveYears())
                                        <span class="badge bg-danger text-white rounded-pill px-2 py-1 mt-1 d-inline-block shadow-sm" style="font-size: 0.7rem;" title="Balita telah berusia 5 tahun ke atas (≥ 60 bulan)">
                                            <i class="bi bi-exclamation-triangle-fill me-1"></i>Lewat 5 Thn
                                        </span>
                                    @endif
                                </div>
                                <div class="mt-1">
                                    <span class="badge bg-warning bg-opacity-25 text-dark" style="font-size: 0.725rem;">
                                        {{ $child->nutrition_status_label }}
                                    </span>
                                </div>
                            </td>
                            <td>
                                <div class="fw-bold text-dark small">{{ $village->name ?? '-' }} <span class="fw-normal text-muted">/ Kec. {{ $subDistrict->name ?? '-' }}</span></div>
                                <div class="mt-1"><span class="badge bg-secondary bg-opacity-10 text-dark border" style="font-size: 0.72rem;">{{ $district->name ?? '-' }}</span></div>
                                <small class="text-muted d-block mt-1 text-wrap" style="font-size: 0.78rem; line-height: 1.35;">{{ $family->clean_address ?? '-' }}</small>
                            </td>
                            <td>
                                <div class="d-flex flex-column gap-1 align-items-start">
                                    <span class="badge bg-info bg-opacity-10 text-dark fw-normal text-wrap text-start" style="font-size: 0.72rem;"><i class="bi bi-geo-alt-fill text-primary me-1"></i>{{ $family->posyandu_name ?? '-' }}</span>
                                    <span class="badge bg-success bg-opacity-10 text-success fw-normal text-wrap text-start" style="font-size: 0.72rem;"><i class="bi bi-hospital me-1"></i>{{ $family->puskesmas_name ?? '-' }}</span>
                                </div>
                            </td>
                            <td class="text-center">
                                @if($child->isExcluded())
                                    <span class="badge bg-secondary p-2 rounded-2 fw-semibold">
                                        <i class="bi bi-x-circle me-1"></i> Dikeluarkan
                                    </span>
                                @elseif($assignedAsn)
                                    <span class="badge bg-danger bg-opacity-10 text-danger p-2 rounded-2 fw-semibold">
                                        <i class="bi bi-lock-fill me-1"></i> Terpilih
                                    </span>
                                @else
                                    <span class="badge bg-success bg-opacity-10 text-success p-2 rounded-2 fw-semibold">
                                        <i class="bi bi-check-circle me-1"></i> Tersedia
                                    </span>
                                @endif
                            </td>
                            <td>
                                @if($assignedAsn)
                                    <div class="d-flex flex-column gap-1">
                                        <div class="fw-bold text-dark d-flex align-items-center" style="font-size: 0.875rem;">
                                            <i class="bi bi-person-badge-fill text-primary me-1"></i>{{ $assignedAsn->name }}
                                        </div>
                                        <div class="text-muted" style="font-size: 0.775rem;">
                                            <i class="bi bi-building me-1 text-secondary"></i>{{ $assignedAsn->opd->name ?? 'OPD Pemprov Jabar' }}
                                        </div>
                                        @php
                                            $phone = $assignedAsn->user->phone_number ?? $assignedAsn->phone_number ?? null;
                                            $cleanPhone = $phone ? preg_replace('/[^0-9]/', '', $phone) : null;
                                            $waNumber = $cleanPhone ? (str_starts_with($cleanPhone, '0') ? '62' . substr($cleanPhone, 1) : $cleanPhone) : null;
                                        @endphp
                                        @if($phone)
                                            <div>
                                                <a href="https://wa.me/{{ $waNumber }}" target="_blank" class="btn btn-outline-success btn-sm py-0 px-2 rounded-pill fw-semibold d-inline-flex align-items-center" style="font-size: 0.75rem;" title="Hubungi via WhatsApp">
                                                    <i class="bi bi-whatsapp me-1 text-success"></i>{{ $phone }}
                                                </a>
                                            </div>
                                        @else
                                            <small class="text-muted fst-italic" style="font-size: 0.725rem;">
                                                <i class="bi bi-telephone-x me-1"></i>No. kontak belum ada
                                            </small>
                                        @endif
                                    </div>
                                @else
                                    <div class="d-flex flex-column gap-1">
                                        <span class="text-muted small fst-italic">
                                            <i class="bi bi-dash-circle text-secondary me-1"></i>Belum Ada Pendamping
                                        </span>
                                        @if(!$child->isExcluded())
                                            @if(Auth::user()->isSuperAdmin() || Auth::user()->isAdminProgram())
                                                <a href="{{ route('allocations.index') }}" class="btn btn-outline-primary btn-sm py-0 px-2 rounded-pill text-nowrap" style="font-size: 0.75rem; width: fit-content;">
                                                    <i class="bi bi-arrow-right-circle me-1"></i>Alokasikan
                                                </a>
                                            @elseif($selectedAsn && $selectedAsn->canSelectGiziKurang())
                                                <button type="button" class="btn btn-success btn-sm py-0 px-2 rounded-pill fw-semibold text-nowrap btn-open-assign-modal" 
                                                    style="font-size: 0.75rem;"
                                                    data-family-id="{{ $family->id }}"
                                                    data-target-type="child"
                                                    data-target-id="{{ $child->id }}"
                                                    data-target-name="👶 Balita: {{ $child->member->name }}"
                                                    data-target-address="{{ $family->village->name ?? '-' }}, Kec. {{ $family->village->subDistrict->name ?? '-' }}">
                                                    <i class="bi bi-plus-circle me-1"></i>Pilih Dampingan
                                                </button>
                                            @endif
                                        @endif
                                    </div>
                                @endif
                            </td>
                            @if(Auth::user()->isSuperAdmin() || Auth::user()->isAdminProgram())
                                @php
                                    $childNutritionVal = $child->latest_underweight_status === 'gizi_buruk'
                                        ? 'gizi_buruk'
                                        : ($child->latest_stunting_status === 'indikasi_stunting'
                                            ? 'stunting'
                                            : ($child->latest_underweight_status === 'indikasi_underweight' ? 'gizi_kurang' : 'normal'));
                                @endphp
                                <td class="text-center">
                                    <div class="d-flex flex-column gap-1 align-items-center">
                                        <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2 rounded-pill fw-semibold btn-open-edit-child-modal"
                                            style="font-size: 0.725rem;"
                                            data-update-url="{{ route('targets.children.update', $child->id) }}"
                                            data-name="{{ $member->name }}"
                                            data-nik="{{ $member->nik }}"
                                            data-gender="{{ $member->gender }}"
                                            data-birth-date="{{ $member->birth_date ? \Carbon\Carbon::parse($member->birth_date)->format('Y-m-d') : '' }}"
                                            data-head-name="{{ $family->head_of_family_name ?? '' }}"
                                            data-kk="{{ $family->family_card_number ?? '' }}"
                                            data-phone="{{ $family->phone_number ?? '' }}"
                                            data-district-id="{{ $district->id ?? '' }}"
                                            data-sub-district-id="{{ $subDistrict->id ?? '' }}"
                                            data-village-id="{{ $village->id ?? '' }}"
                                            data-address="{{ $family && $family->clean_address !== '-' ? $family->clean_address : ($family->address ?? '') }}"
                                            data-posyandu="{{ $family && $family->posyandu_name !== '-' ? $family->posyandu_name : '' }}"
                                            data-puskesmas="{{ $family && $family->puskesmas_name !== '-' ? $family->puskesmas_name : '' }}"
                                            data-asn-id="{{ $assignedAsn->id ?? '' }}"
                                            data-asn-name="{{ $assignedAsn->user->name ?? '' }}"
                                            data-asn-nip="{{ $assignedAsn->nip ?? '' }}"
                                            data-economic="{{ $family->economic_status ?? 'desil_1' }}"
                                            data-bpjs="{{ $family->bpjs_status ?? 'pbi_apbn' }}"
                                            data-weight="{{ $child->latestMeasurement->weight ?? '' }}"
                                            data-height="{{ $child->latestMeasurement->height ?? '' }}"
                                            data-nutrition="{{ $childNutritionVal }}">
                                            <i class="bi bi-pencil-square me-1"></i> Edit
                                        </button>
                                        @if($child->isExcluded())
                                            <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 rounded-pill px-2 py-1 d-inline-block text-truncate" style="max-width: 140px; font-size: 0.7rem;" title="{{ $child->exclusion_reason }}: {{ $child->exclusion_notes }}">
                                                <i class="bi bi-x-circle me-1"></i>{{ $child->exclusion_reason ?? 'Dikeluarkan' }}
                                            </span>
                                            <form method="POST" action="{{ route('targets.children.restore', $child->id) }}" onsubmit="return confirm('Pulihkan balita {{ addslashes($member->name) }} kembali ke sasaran aktif?');">
                                                @csrf
                                                <button type="submit" class="btn btn-outline-success btn-sm py-0 px-2 rounded-pill fw-semibold" style="font-size: 0.725rem;">
                                                    <i class="bi bi-arrow-counterclockwise me-1"></i> Pulihkan
                                                </button>
                                            </form>
                                        @else
                                            <button type="button" class="btn btn-outline-danger btn-sm py-0 px-2 rounded-pill fw-semibold btn-open-exclude-modal shadow-sm"
                                                style="font-size: 0.725rem;"
                                                data-child-id="{{ $child->id }}"
                                                data-child-name="{{ $member->name }}"
                                                data-child-age="{{ $child->age_in_months }}"
                                                data-is-over-age="{{ $child->isOverFiveYears() ? '1' : '0' }}"
                                                data-assigned-asn="{{ $assignedAsn ? $assignedAsn->name : '' }}">
                                                <i class="bi bi-box-arrow-right me-1"></i> Keluarkan
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ (Auth::user()->isSuperAdmin() || Auth::user()->isAdminProgram()) ? 7 : 6 }}" class="text-center py-5 text-muted">
                                <i class="bi bi-info-circle fs-2 d-block mb-2 text-secondary"></i>
                                Tidak ada data balita gizi kurang yang sesuai dengan kriteria filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if(method_exists($children, 'links'))
            <div class="mt-4">
                {{ $children->links() }}
            </div>
        @endif
    </div>

<!-- ========================================== -->
<!-- TAB 2: DAFTAR IBU HAMIL KEK -->
<!-- ========================================== -->
@else
    <div class="card card-custom p-4 shadow-sm border-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 table-bumil-pink" style="table-layout: auto; width: 100%;">
                <thead class="small">
                    <tr>
                        <th>Nama Ibu Hamil &amp; Suami</th>
                        <th>Kondisi Klinis</th>
                        <th>Wilayah &amp; Alamat</th>
                        <th>Posyandu / Puskesmas</th>
                        <th class="text-center">Status</th>
                        <th>ASN Pendamping</th>
                        @if(Auth::user()->isSuperAdmin() || Auth::user()->isAdminProgram())
                            <th class="text-center">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($pregnantMothers as $bumil)
                        @php
                            $member = $bumil->member;
                            $family = $member->family ?? null;
                            $assignedItem = $bumil->activeAssignmentItem;
                            $assignedAsn = $assignedItem ? $assignedItem->assignment->asnProfile : null;
                            $village = $family->village ?? null;
                            $subDistrict = $village->subDistrict ?? null;
                            $district = $subDistrict->district ?? null;
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-bold text-dark">{{ $member->name ?? 'Tanpa Nama' }}</div>
                                <small class="text-muted d-block">NIK: {{ $member->nik ?? '-' }}</small>
                                <small class="text-secondary"><i class="bi bi-person-heart me-1"></i>Suami: {{ $family->head_of_family_name ?? '-' }}</small>
                            </td>
                            <td>
                                <span class="badge bg-danger bg-opacity-10 text-danger mb-1">
                                    LiLA: <strong>{{ $bumil->initial_lila ?? '-' }} cm</strong> (&lt; 23.5)
                                </span>
                                <small class="text-muted d-block">
                                    HPHT: {{ $bumil->hpht ? \Carbon\Carbon::parse($bumil->hpht)->format('d M Y') : '-' }}
                                </small>
                                <small class="text-muted d-block">
                                    HPL: {{ $bumil->hpl ? \Carbon\Carbon::parse($bumil->hpl)->format('d M Y') : '-' }}
                                </small>
                            </td>
                            <td>
                                <div class="fw-bold text-dark small">{{ $village->name ?? '-' }} <span class="fw-normal text-muted">/ Kec. {{ $subDistrict->name ?? '-' }}</span></div>
                                <div class="mt-1"><span class="badge bg-secondary bg-opacity-10 text-dark border" style="font-size: 0.72rem;">{{ $district->name ?? '-' }}</span></div>
                                <small class="text-muted d-block mt-1 text-wrap" style="font-size: 0.78rem; line-height: 1.35;">{{ $family->clean_address ?? '-' }}</small>
                            </td>
                            <td>
                                <div class="d-flex flex-column gap-1 align-items-start">
                                    <span class="badge bg-info bg-opacity-10 text-dark fw-normal text-wrap text-start" style="font-size: 0.72rem;"><i class="bi bi-geo-alt-fill text-primary me-1"></i>{{ $family->posyandu_name ?? '-' }}</span>
                                    <span class="badge bg-success bg-opacity-10 text-success fw-normal text-wrap text-start" style="font-size: 0.72rem;"><i class="bi bi-hospital me-1"></i>{{ $family->puskesmas_name ?? '-' }}</span>
                                </div>
                            </td>
                            <td class="text-center">
                                @if($bumil->isExcluded())
                                    <span class="badge bg-secondary p-2 rounded-2 fw-semibold">
                                        <i class="bi bi-x-circle me-1"></i> Dikeluarkan
                                    </span>
                                @elseif($assignedAsn)
                                    <span class="badge bg-danger bg-opacity-10 text-danger p-2 rounded-2 fw-semibold">
                                        <i class="bi bi-lock-fill me-1"></i> Terpilih
                                    </span>
                                @else
                                    <span class="badge bg-success bg-opacity-10 text-success p-2 rounded-2 fw-semibold">
                                        <i class="bi bi-check-circle me-1"></i> Tersedia
                                    </span>
                                @endif
                            </td>
                            <td>
                                @if($assignedAsn)
                                    <div class="d-flex flex-column gap-1">
                                        <div class="fw-bold text-dark d-flex align-items-center" style="font-size: 0.875rem;">
                                            <i class="bi bi-person-badge-fill text-primary me-1"></i>{{ $assignedAsn->name }}
                                        </div>
                                        <div class="text-muted" style="font-size: 0.775rem;">
                                            <i class="bi bi-building me-1 text-secondary"></i>{{ $assignedAsn->opd->name ?? 'OPD Pemprov Jabar' }}
                                        </div>
                                        @php
                                            $phone = $assignedAsn->user->phone_number ?? $assignedAsn->phone_number ?? null;
                                            $cleanPhone = $phone ? preg_replace('/[^0-9]/', '', $phone) : null;
                                            $waNumber = $cleanPhone ? (str_starts_with($cleanPhone, '0') ? '62' . substr($cleanPhone, 1) : $cleanPhone) : null;
                                        @endphp
                                        @if($phone)
                                            <div>
                                                <a href="https://wa.me/{{ $waNumber }}" target="_blank" class="btn btn-outline-success btn-sm py-0 px-2 rounded-pill fw-semibold d-inline-flex align-items-center" style="font-size: 0.75rem;" title="Hubungi via WhatsApp">
                                                    <i class="bi bi-whatsapp me-1 text-success"></i>{{ $phone }}
                                                </a>
                                            </div>
                                        @else
                                            <small class="text-muted fst-italic" style="font-size: 0.725rem;">
                                                <i class="bi bi-telephone-x me-1"></i>No. kontak belum ada
                                            </small>
                                        @endif
                                    </div>
                                @else
                                    <div class="d-flex flex-column gap-1">
                                        <span class="text-muted small fst-italic">
                                            <i class="bi bi-dash-circle text-secondary me-1"></i>Belum Ada Pendamping
                                        </span>
                                        @if(Auth::user()->isSuperAdmin() || Auth::user()->isAdminProgram())
                                            <a href="{{ route('allocations.index') }}" class="btn btn-outline-primary btn-sm py-0 px-2 rounded-pill text-nowrap" style="font-size: 0.75rem; width: fit-content;">
                                                <i class="bi bi-arrow-right-circle me-1"></i>Alokasikan
                                            </a>
                                        @elseif($selectedAsn && $selectedAsn->canSelectBumilKek())
                                            <button type="button" class="btn btn-success btn-sm py-0 px-2 rounded-pill fw-semibold text-nowrap btn-open-assign-modal" 
                                                style="font-size: 0.75rem;"
                                                data-family-id="{{ $family->id }}"
                                                data-target-type="pregnant_mother"
                                                data-target-id="{{ $bumil->id }}"
                                                data-target-name="🤰 Bumil: {{ $bumil->member->name }}"
                                                data-target-address="{{ $family->village->name ?? '-' }}, Kec. {{ $family->village->subDistrict->name ?? '-' }}">
                                                <i class="bi bi-plus-circle me-1"></i>Pilih Dampingan
                                            </button>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            @if(Auth::user()->isSuperAdmin() || Auth::user()->isAdminProgram())
                                <td class="text-center">
                                    <div class="d-flex flex-column gap-1 align-items-center">
                                        <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2 rounded-pill fw-semibold btn-open-edit-bumil-modal"
                                            style="font-size: 0.725rem;"
                                            data-update-url="{{ route('targets.bumil.update', $bumil->id) }}"
                                            data-name="{{ $member->name }}"
                                            data-nik="{{ $member->nik }}"
                                            data-birth-date="{{ $member->birth_date ? \Carbon\Carbon::parse($member->birth_date)->format('Y-m-d') : '' }}"
                                            data-head-name="{{ $family->head_of_family_name ?? '' }}"
                                            data-kk="{{ $family->family_card_number ?? '' }}"
                                            data-phone="{{ $family->phone_number ?? '' }}"
                                            data-district-id="{{ $district->id ?? '' }}"
                                            data-sub-district-id="{{ $subDistrict->id ?? '' }}"
                                            data-village-id="{{ $village->id ?? '' }}"
                                            data-address="{{ $family && $family->clean_address !== '-' ? $family->clean_address : ($family->address ?? '') }}"
                                            data-posyandu="{{ $family && $family->posyandu_name !== '-' ? $family->posyandu_name : '' }}"
                                            data-puskesmas="{{ $family && $family->puskesmas_name !== '-' ? $family->puskesmas_name : '' }}"
                                            data-asn-id="{{ $assignedAsn->id ?? '' }}"
                                            data-asn-name="{{ $assignedAsn->user->name ?? '' }}"
                                            data-asn-nip="{{ $assignedAsn->nip ?? '' }}"
                                            data-economic="{{ $family->economic_status ?? 'desil_1' }}"
                                            data-bpjs="{{ $family->bpjs_status ?? 'pbi_apbn' }}"
                                            data-weeks="{{ $bumil->gestational_age_weeks_init ?? '' }}"
                                            data-lila="{{ $bumil->initial_lila }}"
                                            data-hb="{{ $bumil->initial_hb }}"
                                            data-hpht="{{ $bumil->hpht ? \Carbon\Carbon::parse($bumil->hpht)->format('Y-m-d') : '' }}"
                                            data-hpl="{{ $bumil->hpl ? \Carbon\Carbon::parse($bumil->hpl)->format('Y-m-d') : '' }}">
                                            <i class="bi bi-pencil-square me-1"></i> Edit
                                        </button>
                                        @if($bumil->isExcluded())
                                            <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 rounded-pill px-2 py-1 d-inline-block text-truncate" style="max-width: 140px; font-size: 0.7rem;" title="{{ $bumil->exclusion_reason }}: {{ $bumil->exclusion_notes }}">
                                                <i class="bi bi-x-circle me-1"></i>{{ $bumil->exclusion_reason ?? 'Dikeluarkan' }}
                                            </span>
                                            <form method="POST" action="{{ route('targets.bumil.restore', $bumil->id) }}" onsubmit="return confirm('Pulihkan ibu hamil {{ addslashes($member->name) }} kembali ke sasaran aktif?');">
                                                @csrf
                                                <button type="submit" class="btn btn-outline-success btn-sm py-0 px-2 rounded-pill fw-semibold" style="font-size: 0.725rem;">
                                                    <i class="bi bi-arrow-counterclockwise me-1"></i> Pulihkan
                                                </button>
                                            </form>
                                        @else
                                            <button type="button" class="btn btn-outline-danger btn-sm py-0 px-2 rounded-pill fw-semibold btn-open-exclude-bumil-modal shadow-sm"
                                                style="font-size: 0.725rem;"
                                                data-exclude-url="{{ route('targets.bumil.exclude', $bumil->id) }}"
                                                data-bumil-name="{{ $member->name }}"
                                                data-assigned-asn="{{ $assignedAsn ? $assignedAsn->name : '' }}">
                                                <i class="bi bi-box-arrow-right me-1"></i> Keluarkan
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ (Auth::user()->isSuperAdmin() || Auth::user()->isAdminProgram()) ? 7 : 6 }}" class="text-center py-5 text-muted">
                                <i class="bi bi-info-circle fs-2 d-block mb-2 text-secondary"></i>
                                Tidak ada data ibu hamil KEK yang sesuai dengan kriteria filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if(method_exists($pregnantMothers, 'links'))
            <div class="mt-4">
                {{ $pregnantMothers->links() }}
            </div>
        @endif
    </div>
@endif

<!-- Modal Upload Tambahan Data Sasaran Excel (Poin 4 Rapat) -->
<div class="modal fade" id="modalUploadExcel" tabindex="-1" aria-labelledby="modalUploadExcelLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('targets.upload-excel') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title fw-bold" id="modalUploadExcelLabel">
                        <i class="bi bi-file-earmark-arrow-up me-2"></i> Upload Tambahan Data Sasaran
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="p-3 mb-3 bg-light rounded-3 border">
                        <strong class="d-block text-dark mb-1"><i class="bi bi-file-earmark-excel text-success me-1"></i> Unduh Format Template Excel:</strong>
                        <div class="small text-muted mb-2">Pilih template sesuai sasaran yang akan Anda input ke database:</div>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="{{ route('admin.import.template', ['type' => 'balita']) }}" class="btn btn-outline-success btn-sm rounded-pill px-3 fw-bold">
                                <i class="bi bi-download me-1"></i> Template Balita (.xlsx)
                            </a>
                            <a href="{{ route('admin.import.template', ['type' => 'bumil']) }}" class="btn btn-outline-danger btn-sm rounded-pill px-3 fw-bold">
                                <i class="bi bi-download me-1"></i> Template Bumil KEK (.xlsx)
                            </a>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold text-dark">Pilih Kategori Sasaran Excel:</label>
                        <select name="target_type" class="form-select" required>
                            <option value="gizi_kurang" {{ $tab === 'gizi_kurang' ? 'selected' : '' }}>👶 Balita Gizi Kurang</option>
                            <option value="bumil_kek" {{ $tab === 'bumil_kek' ? 'selected' : '' }}>🤰 Ibu Hamil KEK (Kurang Energi Kronis)</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold text-dark">Pilih File Excel / CSV (.xlsx / .xls / .csv):</label>
                        <input type="file" name="excel_file" class="form-control" accept=".xlsx,.xls,.csv" required>
                        <small class="text-muted d-block mt-1">
                            *Format kolom otomatis mengenali: Nama, NIK, Tgl Lahir/HPHT, Kab/Kota, Kec, Desa, Alamat.
                        </small>
                    </div>

                    <div class="p-3 bg-light rounded-3 border small">
                        <strong><i class="bi bi-info-circle text-primary me-1"></i> Catatan Integrasi:</strong>
                        <ul class="mb-0 ps-3 mt-1 text-muted">
                            <li>Data yang diunggah akan otomatis terhubung ke sistem wilayah Jawa Barat.</li>
                            <li>Keluarga dan sasaran baru dapat langsung dipilih oleh ASN sesuai domisili tempat tinggalnya.</li>
                        </ul>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success rounded-pill px-4 fw-bold shadow-sm">
                        <i class="bi bi-cloud-arrow-up me-1"></i> Mulai Impor Data
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Keluarkan Balita dari Sasaran (Single Action) -->
<div class="modal fade" id="modalExcludeChild" tabindex="-1" aria-labelledby="modalExcludeChildLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form id="formExcludeChild" method="POST" action="">
                @csrf
                <div class="modal-header bg-danger text-white py-3">
                    <h6 class="modal-title fw-bold" id="modalExcludeChildLabel">
                        <i class="bi bi-box-arrow-right me-2"></i>Keluarkan dari Sasaran Aktif
                    </h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4 text-start">
                    <div class="p-3 bg-light rounded-3 mb-3 border">
                        <div class="d-flex align-items-center mb-1">
                            <span class="fs-4 me-2">👶</span>
                            <div>
                                <strong id="exclude_child_name" class="text-dark fs-6">-</strong>
                                <div class="text-muted small" id="exclude_child_age_label">-</div>
                            </div>
                        </div>
                        <div id="exclude_over_age_alert" class="alert alert-danger border-0 p-2 mt-2 mb-0 small d-none">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i>
                            <strong>Deteksi Usia (≥ 5 Tahun):</strong> Balita ini telah berusia ≥ 60 bulan sehingga tidak lagi memenuhi kriteria sasaran balita dampingan PMT.
                        </div>
                        <div id="exclude_assigned_asn_alert" class="alert alert-info border-0 p-2 mt-2 mb-0 small d-none">
                            <i class="bi bi-info-circle-fill me-1 text-primary"></i>
                            <strong>Perhatian:</strong> Balita ini sedang didampingi ASN: <span id="exclude_assigned_asn_name" class="fw-bold">-</span>. Mengeluarkan sasaran ini akan otomatis menyelesaikan penugasan terkait.
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark small">Alasan Dikeluarkan dari Sasaran <span class="text-danger">*</span></label>
                        <select name="reason" id="exclude_reason_select" class="form-select form-select-sm" required>
                            <option value="Telah melewati batas usia balita 5 tahun (≥ 60 bulan)">Telah melewati batas usia balita 5 tahun (≥ 60 bulan)</option>
                            <option value="Lulus / Kondisi Gizi Sudah Normal / Mandiri">Lulus / Kondisi Gizi Sudah Normal / Mandiri</option>
                            <option value="Pindah Domisili ke Luar Daerah">Pindah Domisili ke Luar Daerah</option>
                            <option value="Meninggal Dunia">Meninggal Dunia</option>
                            <option value="Data Duplikat / Tidak Ditemukan">Data Duplikat / Tidak Ditemukan</option>
                            <option value="Menolak Pendampingan">Menolak Pendampingan</option>
                            <option value="Lainnya">Alasan Lainnya</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark small">Catatan Tambahan (Opsional)</label>
                        <textarea name="notes" class="form-control form-control-sm" rows="3" placeholder="Tambahkan keterangan atau nomor verifikasi jika ada..."></textarea>
                    </div>

                    <div class="alert alert-light border small text-muted mb-0">
                        <i class="bi bi-shield-check text-success me-1"></i> Data yang dikeluarkan tetap tercatat di sistem riwayat audit dan dapat dipulihkan sewaktu-waktu.
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-sm btn-secondary rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-danger rounded-pill px-4 fw-bold">
                        <i class="bi bi-box-arrow-right me-1"></i> Ya, Keluarkan Sasaran
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@if($selectedAsn)
<!-- Modal Konfirmasi Pemilihan Sasaran & Penentuan Tanggal Mulai dan Selesai oleh ASN -->
<div class="modal fade" id="modalAssignWithDates" tabindex="-1" aria-labelledby="modalAssignWithDatesLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <h6 class="modal-title fw-bold" id="modalAssignWithDatesLabel">
                    <i class="bi bi-calendar-check text-success me-2"></i>Tentukan Periode Pendampingan
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('allocations.manual-assign') }}" method="POST">
                @csrf
                <input type="hidden" name="asn_profile_id" value="{{ $selectedAsn->id }}">
                <input type="hidden" name="family_id" id="assign_family_id">
                <input type="hidden" name="target_type" id="assign_target_type">
                <input type="hidden" name="target_id" id="assign_target_id">

                <div class="modal-body p-4 text-start">
                    <div class="alert alert-info py-2 px-3 small mb-3">
                        <i class="bi bi-info-circle me-1"></i> Sebagai ASN Pendamping, Anda dapat menentukan sendiri tanggal mulai dan tanggal selesai pendampingan sasaran ini.
                    </div>

                    <div class="p-3 bg-light rounded-3 mb-3 border">
                        <div class="small text-muted mb-1">Sasaran yang Dipilih:</div>
                        <div class="fw-bold text-dark" id="assign_target_name">-</div>
                        <small class="text-secondary d-block" id="assign_target_address"><i class="bi bi-geo-alt text-danger me-1"></i>-</small>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="assign_start_date" class="form-label small fw-bold text-dark">
                                <i class="bi bi-calendar-plus text-primary me-1"></i>Tanggal Mulai:
                            </label>
                            <input type="date" class="form-control" id="assign_start_date" name="start_date" 
                                value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label for="assign_end_date" class="form-label small fw-bold text-dark">
                                <i class="bi bi-flag-fill text-danger me-1"></i>Tanggal Selesai:
                            </label>
                            <input type="date" class="form-control" id="assign_end_date" name="end_date" 
                                value="{{ date('Y-m-d', strtotime('+3 months')) }}" required>
                        </div>
                    </div>

                    <!-- Shortcut Pilihan Cepat Durasi -->
                    <div class="mt-3">
                        <label class="form-label small text-muted mb-1 d-block">Pilihan Cepat Durasi Pendampingan:</label>
                        <div class="btn-group btn-group-sm w-100" role="group">
                            <button type="button" class="btn btn-outline-secondary" onclick="setQuickAssignDuration(1)">1 Bulan</button>
                            <button type="button" class="btn btn-outline-secondary active" onclick="setQuickAssignDuration(3)">3 Bulan (Standar)</button>
                            <button type="button" class="btn btn-outline-secondary" onclick="setQuickAssignDuration(6)">6 Bulan</button>
                        </div>
                        <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">*Atau pilih tanggal langsung melalui kalender di atas.</small>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-sm btn-secondary rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-success rounded-pill px-4 fw-bold">
                        <i class="bi bi-check2-circle me-1"></i> Kunci Pendampingan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Modal Assign Dates
    const assignModalEl = document.getElementById('modalAssignWithDates');
    if (assignModalEl) {
        const assignModal = new bootstrap.Modal(assignModalEl);
        document.querySelectorAll('.btn-open-assign-modal').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                document.getElementById('assign_family_id').value = this.getAttribute('data-family-id') || '';
                document.getElementById('assign_target_type').value = this.getAttribute('data-target-type') || '';
                document.getElementById('assign_target_id').value = this.getAttribute('data-target-id') || '';
                document.getElementById('assign_target_name').innerText = this.getAttribute('data-target-name') || '-';
                document.getElementById('assign_target_address').innerText = this.getAttribute('data-target-address') || '-';
                
                const today = new Date();
                const yyyy = today.getFullYear();
                const mm = String(today.getMonth() + 1).padStart(2, '0');
                const dd = String(today.getDate()).padStart(2, '0');
                document.getElementById('assign_start_date').value = `${yyyy}-${mm}-${dd}`;
                setQuickAssignDuration(3);

                assignModal.show();
            });
        });
    }

    // Modal Exclude Child Target
    const excludeModalEl = document.getElementById('modalExcludeChild');
    if (excludeModalEl) {
        const excludeModal = new bootstrap.Modal(excludeModalEl);
        document.querySelectorAll('.btn-open-exclude-modal').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const childId = this.getAttribute('data-child-id');
                const childName = this.getAttribute('data-child-name') || '-';
                const childAge = this.getAttribute('data-child-age') || '0';
                const isOverAge = this.getAttribute('data-is-over-age') === '1';
                const assignedAsn = this.getAttribute('data-assigned-asn') || '';

                document.getElementById('formExcludeChild').action = `{{ url('/sasaran/balita') }}/${childId}/keluarkan`;
                document.getElementById('exclude_child_name').innerText = childName;
                document.getElementById('exclude_child_age_label').innerText = `Usia saat ini: ${childAge} Bulan`;

                const overAgeAlert = document.getElementById('exclude_over_age_alert');
                const reasonSelect = document.getElementById('exclude_reason_select');
                if (isOverAge) {
                    overAgeAlert.classList.remove('d-none');
                    reasonSelect.value = 'Telah melewati batas usia balita 5 tahun (≥ 60 bulan)';
                } else {
                    overAgeAlert.classList.add('d-none');
                    reasonSelect.value = 'Lulus / Kondisi Gizi Sudah Normal / Mandiri';
                }

                const asnAlert = document.getElementById('exclude_assigned_asn_alert');
                const asnNameSpan = document.getElementById('exclude_assigned_asn_name');
                if (assignedAsn) {
                    asnAlert.classList.remove('d-none');
                    asnNameSpan.innerText = assignedAsn;
                } else {
                    asnAlert.classList.add('d-none');
                }

                excludeModal.show();
            });
        });
    }

    @if(Auth::user()->isSuperAdmin() || Auth::user()->isAdminProgram())
    // Modal Exclude Bumil Target
    const excludeBumilModalEl = document.getElementById('modalExcludeBumil');
    if (excludeBumilModalEl) {
        const excludeBumilModal = new bootstrap.Modal(excludeBumilModalEl);
        document.querySelectorAll('.btn-open-exclude-bumil-modal').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                document.getElementById('formExcludeBumil').action = this.getAttribute('data-exclude-url');
                document.getElementById('exclude_bumil_name').innerText = this.getAttribute('data-bumil-name') || '-';
                const assignedAsn = this.getAttribute('data-assigned-asn') || '';
                const asnAlert = document.getElementById('exclude_bumil_asn_alert');
                const asnNameSpan = document.getElementById('exclude_bumil_asn_name');
                if (assignedAsn) {
                    asnAlert.classList.remove('d-none');
                    asnNameSpan.innerText = assignedAsn;
                } else {
                    asnAlert.classList.add('d-none');
                }
                excludeBumilModal.show();
            });
        });
    }

    // Modal Edit Sasaran (Balita & Bumil)
    const editModalEl = document.getElementById('modalEditSasaran');
    if (editModalEl) {
        const editModal = new bootstrap.Modal(editModalEl);
        const editForm = document.getElementById('formEditSasaran');
        const editTitle = document.getElementById('editModalTitleText');
        const editBalitaWrap = document.getElementById('editBalitaFields');
        const editBumilWrap = document.getElementById('editBumilFields');
        const editGenderWrap = document.getElementById('editGenderWrap');

        document.querySelectorAll('.btn-open-edit-child-modal').forEach(function(btn) {
            btn.addEventListener('click', function() {
                editForm.action = this.getAttribute('data-update-url');
                editTitle.textContent = 'Edit Data Sasaran Balita';
                document.getElementById('edit_name').value = this.getAttribute('data-name') || '';
                document.getElementById('edit_nik').value = this.getAttribute('data-nik') || '';
                document.getElementById('edit_gender').value = this.getAttribute('data-gender') || 'L';
                document.getElementById('edit_birth_date').value = this.getAttribute('data-birth-date') || '';
                document.getElementById('edit_birth_date').required = true;
                document.getElementById('edit_head_name').value = this.getAttribute('data-head-name') || '';
                document.getElementById('edit_kk').value = this.getAttribute('data-kk') || '';
                document.getElementById('edit_phone').value = this.getAttribute('data-phone') || '';
                document.getElementById('edit_address').value = this.getAttribute('data-address') || '';
                document.getElementById('edit_posyandu').value = this.getAttribute('data-posyandu') || '';
                document.getElementById('edit_puskesmas').value = this.getAttribute('data-puskesmas') || '';
                document.getElementById('edit_economic').value = this.getAttribute('data-economic') || 'desil_1';
                document.getElementById('edit_bpjs').value = this.getAttribute('data-bpjs') || 'pbi_apbn';
                document.getElementById('edit_weight').value = this.getAttribute('data-weight') || '';
                document.getElementById('edit_height').value = this.getAttribute('data-height') || '';
                document.getElementById('edit_nutrition').value = this.getAttribute('data-nutrition') || 'gizi_kurang';
                setAsnSelection('edit', this.getAttribute('data-asn-id') || '', this.getAttribute('data-asn-name') || '', this.getAttribute('data-asn-nip') || '');

                loadModalWilayah(
                    'edit_district_id', 'edit_sub_district_id', 'edit_village_id',
                    this.getAttribute('data-district-id') || '',
                    this.getAttribute('data-sub-district-id') || '',
                    this.getAttribute('data-village-id') || ''
                );

                editGenderWrap.classList.remove('d-none');
                editBalitaWrap.classList.remove('d-none');
                editBumilWrap.classList.add('d-none');
                editModal.show();
            });
        });

        document.querySelectorAll('.btn-open-edit-bumil-modal').forEach(function(btn) {
            btn.addEventListener('click', function() {
                editForm.action = this.getAttribute('data-update-url');
                editTitle.textContent = 'Edit Data Sasaran Ibu Hamil KEK';
                document.getElementById('edit_name').value = this.getAttribute('data-name') || '';
                document.getElementById('edit_nik').value = this.getAttribute('data-nik') || '';
                document.getElementById('edit_birth_date').value = this.getAttribute('data-birth-date') || '';
                document.getElementById('edit_birth_date').required = false;
                document.getElementById('edit_head_name').value = this.getAttribute('data-head-name') || '';
                document.getElementById('edit_kk').value = this.getAttribute('data-kk') || '';
                document.getElementById('edit_phone').value = this.getAttribute('data-phone') || '';
                document.getElementById('edit_address').value = this.getAttribute('data-address') || '';
                document.getElementById('edit_posyandu').value = this.getAttribute('data-posyandu') || '';
                document.getElementById('edit_puskesmas').value = this.getAttribute('data-puskesmas') || '';
                document.getElementById('edit_economic').value = this.getAttribute('data-economic') || 'desil_1';
                document.getElementById('edit_bpjs').value = this.getAttribute('data-bpjs') || 'pbi_apbn';
                document.getElementById('edit_weeks').value = this.getAttribute('data-weeks') || '';
                document.getElementById('edit_lila').value = this.getAttribute('data-lila') || '';
                document.getElementById('edit_hb').value = this.getAttribute('data-hb') || '';
                document.getElementById('edit_hpht').value = this.getAttribute('data-hpht') || '';
                document.getElementById('edit_hpl').value = this.getAttribute('data-hpl') || '';
                setAsnSelection('edit', this.getAttribute('data-asn-id') || '', this.getAttribute('data-asn-name') || '', this.getAttribute('data-asn-nip') || '');

                loadModalWilayah(
                    'edit_district_id', 'edit_sub_district_id', 'edit_village_id',
                    this.getAttribute('data-district-id') || '',
                    this.getAttribute('data-sub-district-id') || '',
                    this.getAttribute('data-village-id') || ''
                );

                editGenderWrap.classList.add('d-none');
                editBalitaWrap.classList.add('d-none');
                editBumilWrap.classList.remove('d-none');
                editModal.show();
            });
        });
    }

    const wilayahKecamatanUrl = "{{ url('/api/wilayah/kecamatan') }}";
    const wilayahDesaUrl = "{{ url('/api/wilayah/desa') }}";

    function loadModalWilayah(distIdEl, subIdEl, vilIdEl, distVal, subVal, vilVal) {
        const dEl = document.getElementById(distIdEl);
        const sEl = document.getElementById(subIdEl);
        const vEl = document.getElementById(vilIdEl);
        if (!dEl || !sEl || !vEl) return;

        dEl.value = distVal || '';
        sEl.innerHTML = '<option value="">-- Pilih Kecamatan --</option>';
        vEl.innerHTML = '<option value="">-- Pilih Desa / Kelurahan --</option>';
        if (!distVal) return;

        sEl.innerHTML = '<option value="">Memuat kecamatan...</option>';
        sEl.disabled = true;

        fetch(`${wilayahKecamatanUrl}/${encodeURIComponent(distVal)}`)
            .then(r => {
                if (!r.ok) throw new Error('Gagal memuat kecamatan');
                return r.json();
            })
            .then(subs => {
                sEl.innerHTML = '<option value="">-- Pilih Kecamatan --</option>';
                subs.forEach(item => {
                    const opt = document.createElement('option');
                    opt.value = item.id;
                    opt.textContent = item.name;
                    if (String(subVal) === String(item.id)) opt.selected = true;
                    sEl.appendChild(opt);
                });
                sEl.disabled = false;

                if (subVal) {
                    vEl.innerHTML = '<option value="">Memuat desa / kelurahan...</option>';
                    vEl.disabled = true;
                    fetch(`${wilayahDesaUrl}/${encodeURIComponent(subVal)}`)
                        .then(r => {
                            if (!r.ok) throw new Error('Gagal memuat desa/kelurahan');
                            return r.json();
                        })
                        .then(vils => {
                            vEl.innerHTML = '<option value="">-- Pilih Desa / Kelurahan --</option>';
                            vils.forEach(item => {
                                const opt = document.createElement('option');
                                opt.value = item.id;
                                opt.textContent = item.name;
                                if (String(vilVal) === String(item.id)) opt.selected = true;
                                vEl.appendChild(opt);
                            });
                            vEl.disabled = false;
                        })
                        .catch(() => {
                            vEl.innerHTML = '<option value="">-- Pilih Desa / Kelurahan --</option>';
                            vEl.disabled = false;
                        });
                }
            })
            .catch(() => {
                sEl.innerHTML = '<option value="">-- Pilih Kecamatan --</option>';
                sEl.disabled = false;
            });
    }

    ['edit', 'manual'].forEach(function (prefix) {
        const dEl = document.getElementById(`${prefix}_district_id`);
        const sEl = document.getElementById(`${prefix}_sub_district_id`);
        const vEl = document.getElementById(`${prefix}_village_id`);
        if (dEl && sEl && vEl) {
            dEl.addEventListener('change', function () {
                loadModalWilayah(`${prefix}_district_id`, `${prefix}_sub_district_id`, `${prefix}_village_id`, this.value, '', '');
            });
            sEl.addEventListener('change', function () {
                vEl.innerHTML = '<option value="">-- Pilih Desa / Kelurahan --</option>';
                if (!this.value) return;
                vEl.innerHTML = '<option value="">Memuat desa / kelurahan...</option>';
                vEl.disabled = true;
                fetch(`${wilayahDesaUrl}/${encodeURIComponent(this.value)}`)
                    .then(r => {
                        if (!r.ok) throw new Error('Gagal memuat desa/kelurahan');
                        return r.json();
                    })
                    .then(vils => {
                        vEl.innerHTML = '<option value="">-- Pilih Desa / Kelurahan --</option>';
                        vils.forEach(item => {
                            const opt = document.createElement('option');
                            opt.value = item.id;
                            opt.textContent = item.name;
                            vEl.appendChild(opt);
                        });
                        vEl.disabled = false;
                    })
                    .catch(() => {
                        vEl.innerHTML = '<option value="">-- Pilih Desa / Kelurahan --</option>';
                        vEl.disabled = false;
                    });
            });
        }
    });
    @endif
});

function setQuickAssignDuration(months) {
    const startInput = document.getElementById('assign_start_date');
    const endInput = document.getElementById('assign_end_date');
    if (!startInput || !endInput) return;
    
    let startDate = startInput.value ? new Date(startInput.value) : new Date();
    let endDate = new Date(startDate);
    endDate.setMonth(endDate.getMonth() + parseInt(months));
    
    const yyyy = endDate.getFullYear();
    const mm = String(endDate.getMonth() + 1).padStart(2, '0');
    const dd = String(endDate.getDate()).padStart(2, '0');
    endInput.value = `${yyyy}-${mm}-${dd}`;
}
</script>
@if(Auth::user()->isSuperAdmin() || Auth::user()->isAdminProgram())
<!-- Modal Keluarkan Ibu Hamil KEK -->
<div class="modal fade" id="modalExcludeBumil" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            <form id="formExcludeBumil" method="POST" action="">
                @csrf
                <div class="modal-header bg-danger text-white">
                    <h6 class="modal-title fw-bold">
                        <i class="bi bi-box-arrow-right me-2"></i>Keluarkan Ibu Hamil dari Sasaran Aktif
                    </h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4 text-start">
                    <div class="p-3 bg-light rounded-3 mb-3 border">
                        <div class="d-flex align-items-center mb-1">
                            <span class="fs-4 me-2">🤰</span>
                            <strong id="exclude_bumil_name" class="text-dark fs-6">-</strong>
                        </div>
                        <div id="exclude_bumil_asn_alert" class="alert alert-info border-0 p-2 mt-2 mb-0 small d-none">
                            <i class="bi bi-info-circle-fill me-1 text-primary"></i>
                            <strong>Perhatian:</strong> Ibu hamil ini sedang didampingi ASN: <span id="exclude_bumil_asn_name" class="fw-bold">-</span>. Mengeluarkan sasaran ini akan otomatis membebaskan penugasan terkait.
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark small">Alasan Dikeluarkan <span class="text-danger">*</span></label>
                        <select name="reason" class="form-select form-select-sm" required>
                            <option value="Sudah Melahirkan / Lewat HPL">Sudah Melahirkan / Lewat HPL</option>
                            <option value="Mengalami Abortus / Keguguran">Mengalami Abortus / Keguguran</option>
                            <option value="LiLA / Hb Sudah Normal">LiLA / Hb Sudah Normal</option>
                            <option value="Pindah Domisili / Tidak Ditemukan">Pindah Domisili / Tidak Ditemukan</option>
                            <option value="Data Duplikat / Tidak Valid">Data Duplikat / Tidak Valid</option>
                            <option value="Meninggal Dunia">Meninggal Dunia</option>
                            <option value="Lainnya">Alasan Lainnya</option>
                        </select>
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-bold text-dark small">Catatan Tambahan (Opsional)</label>
                        <textarea name="notes" class="form-control form-control-sm" rows="2" placeholder="Tambahkan keterangan jika ada..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-sm btn-secondary rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-danger rounded-pill px-4 fw-bold">
                        <i class="bi bi-box-arrow-right me-1"></i> Ya, Keluarkan Sasaran
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Data Sasaran (Scrollable, Khusus Admin & Super Admin) -->
<div class="modal fade" id="modalEditSasaran" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <form id="formEditSasaran" method="POST" action="" class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            @csrf
            @method('PUT')
            <div class="modal-header bg-primary text-white py-3 px-4">
                <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square me-2"></i><span id="editModalTitleText">Edit Data Sasaran</span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 bg-light bg-opacity-50">
                <!-- Section 1: Identitas Sasaran -->
                <div class="card border-0 shadow-sm rounded-3 mb-3">
                    <div class="card-body p-3 p-md-4">
                        <div class="d-flex align-items-center mb-3 pb-2 border-bottom">
                            <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-2 py-1 me-2 fw-bold">1</span>
                            <h6 class="fw-bold mb-0 text-dark">Identitas Sasaran</h6>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Nama Lengkap Sasaran <span class="text-danger">*</span></label>
                                <input type="text" name="name" id="edit_name" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">NIK (16 Digit)</label>
                                <input type="text" name="nik" id="edit_nik" class="form-control" maxlength="30">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Tanggal Lahir</label>
                                <input type="date" name="birth_date" id="edit_birth_date" class="form-control">
                            </div>
                            <div class="col-md-4" id="editGenderWrap">
                                <label class="form-label fw-semibold small">Jenis Kelamin</label>
                                <select name="gender" id="edit_gender" class="form-select">
                                    <option value="L">Laki-laki (L)</option>
                                    <option value="P">Perempuan (P)</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Nomor KK (16 Digit)</label>
                                <input type="text" name="kk_number" id="edit_kk" class="form-control" maxlength="30">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section 2: Data Keluarga & Wilayah Domisili -->
                <div class="card border-0 shadow-sm rounded-3 mb-3">
                    <div class="card-body p-3 p-md-4">
                        <div class="d-flex align-items-center mb-3 pb-2 border-bottom">
                            <span class="badge bg-info bg-opacity-10 text-info rounded-pill px-2 py-1 me-2 fw-bold">2</span>
                            <h6 class="fw-bold mb-0 text-dark">Data Keluarga &amp; Wilayah Domisili</h6>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Nama Orang Tua / Suami / KK <span class="text-danger">*</span></label>
                                <input type="text" name="head_of_family_name" id="edit_head_name" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">No. HP / WhatsApp Keluarga</label>
                                <input type="text" name="phone_number" id="edit_phone" class="form-control" maxlength="30" placeholder="08xxxxxxxxxx">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Kabupaten / Kota</label>
                                <select name="district_id" id="edit_district_id" class="form-select">
                                    <option value="">-- Pilih Kab/Kota --</option>
                                    @foreach($districts as $d)
                                        <option value="{{ $d->id }}">{{ $d->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Kecamatan</label>
                                <select name="sub_district_id" id="edit_sub_district_id" class="form-select">
                                    <option value="">-- Pilih Kecamatan --</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Desa / Kelurahan</label>
                                <select name="village_id" id="edit_village_id" class="form-select">
                                    <option value="">-- Pilih Desa / Kelurahan --</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Alamat Lengkap (Jalan, RT/RW) <span class="text-danger">*</span></label>
                                <input type="text" name="address" id="edit_address" class="form-control" required placeholder="Contoh: Jl. Merdeka RT 01/RW 02">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold small">Nama Posyandu</label>
                                <input type="text" name="posyandu" id="edit_posyandu" class="form-control" placeholder="Posyandu Melati">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold small">Nama Puskesmas</label>
                                <input type="text" name="puskesmas" id="edit_puskesmas" class="form-control" placeholder="Puskesmas ...">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Status Ekonomi (Desil)</label>
                                <select name="economic_status" id="edit_economic" class="form-select">
                                    <option value="desil_1">Desil 1</option>
                                    <option value="desil_2">Desil 2</option>
                                    <option value="desil_3">Desil 3</option>
                                    <option value="desil_4">Desil 4</option>
                                    <option value="non_desil">Non Desil</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Status BPJS</label>
                                <select name="bpjs_status" id="edit_bpjs" class="form-select">
                                    <option value="pbi_apbn">PBI APBN</option>
                                    <option value="pbi_apbd">PBI APBD</option>
                                    <option value="mandiri">Mandiri</option>
                                    <option value="non_bpjs">Non BPJS</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section 3: Data Klinis & Pengukuran -->
                <div class="card border-0 shadow-sm rounded-3 mb-3">
                    <div class="card-body p-3 p-md-4">
                        <div class="d-flex align-items-center mb-3 pb-2 border-bottom">
                            <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-2 py-1 me-2 fw-bold">3</span>
                            <h6 class="fw-bold mb-0 text-dark">Data Klinis &amp; Pengukuran</h6>
                        </div>

                        <div id="editBalitaFields">
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small">Berat Badan (kg)</label>
                                    <input type="number" step="0.1" name="weight_kg" id="edit_weight" class="form-control">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small">Tinggi / Panjang Badan (cm)</label>
                                    <input type="number" step="0.1" name="height_cm" id="edit_height" class="form-control">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small">Status Gizi Balita</label>
                                    <select name="nutrition_status" id="edit_nutrition" class="form-select">
                                        <option value="gizi_kurang">Gizi Kurang</option>
                                        <option value="stunting">Stunting</option>
                                        <option value="gizi_buruk">Gizi Buruk</option>
                                        <option value="normal">Normal</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="d-none" id="editBumilFields">
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small">Usia Kehamilan (Minggu)</label>
                                    <input type="number" name="gestational_age_weeks" id="edit_weeks" class="form-control" min="0" max="45">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small">LiLA (cm)</label>
                                    <input type="number" step="0.1" name="initial_lila" id="edit_lila" class="form-control">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small">Kadar Hb (g/dL)</label>
                                    <input type="number" step="0.1" name="initial_hb" id="edit_hb" class="form-control">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">HPHT</label>
                                    <input type="date" name="hpht" id="edit_hpht" class="form-control">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">HPL</label>
                                    <input type="date" name="hpl" id="edit_hpl" class="form-control">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section 4: Alokasi ASN Pendamping (Opsional) -->
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-body p-3 p-md-4">
                        <div class="d-flex align-items-center mb-3 pb-2 border-bottom">
                            <span class="badge bg-warning bg-opacity-10 text-warning rounded-pill px-2 py-1 me-2 fw-bold">4</span>
                            <h6 class="fw-bold mb-0 text-dark">Alokasi ASN Pendamping (Opsional)</h6>
                        </div>
                        <label for="editAsnSearch" class="form-label fw-semibold small">
                            <i class="bi bi-person-badge-fill text-success me-1"></i>Cari / Ubah ASN Pendamping (Auto Search Nama / NIP)
                        </label>
                        <div class="position-relative">
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-search text-muted"></i></span>
                                <input type="text" id="editAsnSearch" class="form-control" placeholder="Ketik minimal 2 huruf Nama ASN atau NIP..." autocomplete="off">
                                <button type="button" id="editAsnClearBtn" class="btn btn-outline-secondary d-none" title="Hapus Pilihan ASN">
                                    <i class="bi bi-x-lg"></i>
                                </button>
                            </div>
                            <div id="editAsnDropdown" class="list-group position-absolute w-100 shadow-sm d-none" style="z-index: 1060; max-height: 220px; overflow-y: auto;"></div>
                        </div>
                        <input type="hidden" name="asn_profile_id" id="editAsnProfileId">

                        <div class="row g-3 mt-1">
                            <div class="col-md-6">
                                <label class="form-label small text-muted mb-1">Nama ASN Terpilih</label>
                                <input type="text" id="editAsnName" class="form-control form-control-sm bg-light" readonly placeholder="Belum ada ASN terpilih">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small text-muted mb-1">NIP ASN Terpilih</label>
                                <input type="text" id="editAsnNip" class="form-control form-control-sm bg-light" readonly placeholder="-">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-white border-top px-4 py-3">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">
                    <i class="bi bi-save me-1"></i> Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Tambah Sasaran Manual (Scrollable) -->
<div class="modal fade" id="modalTambahSasaran" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <form method="POST" action="{{ route('targets.store') }}" class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            @csrf
            <div class="modal-header bg-primary text-white py-3 px-4">
                <h5 class="modal-title fw-bold"><i class="bi bi-person-plus-fill me-2"></i>Tambah Sasaran Manual (Balita / Ibu Hamil KEK)</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 bg-light bg-opacity-50">
                <!-- Section 1: Jenis & Identitas Sasaran -->
                <div class="card border-0 shadow-sm rounded-3 mb-3">
                    <div class="card-body p-3 p-md-4">
                        <div class="d-flex align-items-center mb-3 pb-2 border-bottom">
                            <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-2 py-1 me-2 fw-bold">1</span>
                            <h6 class="fw-bold mb-0 text-dark">Jenis &amp; Identitas Sasaran</h6>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Jenis Sasaran <span class="text-danger">*</span></label>
                                <select name="target_type" id="manualTargetType" class="form-select" required>
                                    <option value="balita" {{ ($tab ?? 'gizi_kurang') !== 'bumil_kek' ? 'selected' : '' }}>Balita Gizi Kurang / Stunting</option>
                                    <option value="bumil_kek" {{ ($tab ?? 'gizi_kurang') === 'bumil_kek' ? 'selected' : '' }}>Ibu Hamil KEK / Anemia</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Nama Lengkap Sasaran <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control" required placeholder="Nama anak atau ibu hamil">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">NIK (16 Digit)</label>
                                <input type="text" name="nik" class="form-control" maxlength="20" placeholder="Opsional (otomatis jika kosong)">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Tanggal Lahir <span class="text-danger" id="manualBirthRequiredStar">*</span></label>
                                <input type="date" name="birth_date" id="manualBirthDate" class="form-control" required>
                            </div>
                            <div class="col-md-4" id="manualGenderWrap">
                                <label class="form-label fw-semibold small">Jenis Kelamin</label>
                                <select name="gender" class="form-select">
                                    <option value="L">Laki-laki (L)</option>
                                    <option value="P">Perempuan (P)</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section 2: Data Keluarga & Wilayah Domisili -->
                <div class="card border-0 shadow-sm rounded-3 mb-3">
                    <div class="card-body p-3 p-md-4">
                        <div class="d-flex align-items-center mb-3 pb-2 border-bottom">
                            <span class="badge bg-info bg-opacity-10 text-info rounded-pill px-2 py-1 me-2 fw-bold">2</span>
                            <h6 class="fw-bold mb-0 text-dark">Data Keluarga &amp; Wilayah Domisili</h6>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Nama Kepala Keluarga / Orang Tua / Suami <span class="text-danger">*</span></label>
                                <input type="text" name="head_of_family_name" class="form-control" required placeholder="Nama orang tua / suami">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Nomor KK (16 Digit)</label>
                                <input type="text" name="kk_number" class="form-control" maxlength="30" placeholder="Opsional">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">No. HP / WhatsApp</label>
                                <input type="text" name="phone_number" class="form-control" maxlength="30" placeholder="08xxxxxxxxxx">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Kabupaten / Kota <span class="text-danger">*</span></label>
                                <select name="district_id" id="manual_district_id" class="form-select" required>
                                    <option value="">-- Pilih Kab/Kota --</option>
                                    @foreach($districts as $d)
                                        <option value="{{ $d->id }}">{{ $d->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Kecamatan</label>
                                <select name="sub_district_id" id="manual_sub_district_id" class="form-select">
                                    <option value="">-- Pilih Kecamatan --</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Desa / Kelurahan</label>
                                <select name="village_id" id="manual_village_id" class="form-select">
                                    <option value="">-- Pilih Desa / Kelurahan --</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Alamat Lengkap (Jalan, RT/RW) <span class="text-danger">*</span></label>
                                <input type="text" name="address" class="form-control" required placeholder="Contoh: Jl. Merdeka RT 01/RW 02">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold small">Nama Posyandu</label>
                                <input type="text" name="posyandu" class="form-control" placeholder="Posyandu Melati">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold small">Nama Puskesmas</label>
                                <input type="text" name="puskesmas" class="form-control" placeholder="Puskesmas ...">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Status Ekonomi (Desil)</label>
                                <select name="economic_status" class="form-select">
                                    <option value="desil_1">Desil 1</option>
                                    <option value="desil_2">Desil 2</option>
                                    <option value="desil_3">Desil 3</option>
                                    <option value="desil_4">Desil 4</option>
                                    <option value="non_desil">Non Desil</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Status BPJS</label>
                                <select name="bpjs_status" class="form-select">
                                    <option value="pbi_apbn">PBI APBN</option>
                                    <option value="pbi_apbd">PBI APBD</option>
                                    <option value="mandiri">Mandiri</option>
                                    <option value="non_bpjs">Non BPJS</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section 3: Data Klinis & Pengukuran -->
                <div class="card border-0 shadow-sm rounded-3 mb-3">
                    <div class="card-body p-3 p-md-4">
                        <div class="d-flex align-items-center mb-3 pb-2 border-bottom">
                            <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-2 py-1 me-2 fw-bold">3</span>
                            <h6 class="fw-bold mb-0 text-dark">Data Klinis &amp; Pengukuran</h6>
                        </div>

                        <div id="manualBalitaFields">
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small">Berat Badan (kg)</label>
                                    <input type="number" step="0.1" name="weight_kg" class="form-control" value="8.5">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small">Tinggi / Panjang Badan (cm)</label>
                                    <input type="number" step="0.1" name="height_cm" class="form-control" value="75.0">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small">Status Gizi</label>
                                    <select name="nutrition_status" class="form-select">
                                        <option value="gizi_kurang">Gizi Kurang</option>
                                        <option value="stunting">Stunting</option>
                                        <option value="gizi_buruk">Gizi Buruk</option>
                                        <option value="normal">Normal</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="d-none" id="manualBumilFields">
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small">Usia Kehamilan (Minggu)</label>
                                    <input type="number" name="gestational_age_weeks" class="form-control" value="16" min="1" max="45">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small">LiLA (cm) <small class="text-muted">(KEK &lt; 23.5)</small></label>
                                    <input type="number" step="0.1" name="lila" class="form-control" value="21.5">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small">Kadar Hb (g/dL) <small class="text-muted">(Anemia &lt; 11)</small></label>
                                    <input type="number" step="0.1" name="hb" class="form-control" value="10.5">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">HPHT (Opsional)</label>
                                    <input type="date" name="hpht" class="form-control">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">HPL (Opsional)</label>
                                    <input type="date" name="hpl" class="form-control">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section 4: Alokasi ASN Pendamping (Opsional) -->
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-body p-3 p-md-4">
                        <div class="d-flex align-items-center mb-3 pb-2 border-bottom">
                            <span class="badge bg-warning bg-opacity-10 text-warning rounded-pill px-2 py-1 me-2 fw-bold">4</span>
                            <h6 class="fw-bold mb-0 text-dark">Alokasi ASN Pendamping (Opsional)</h6>
                        </div>
                        <label for="manualAsnSearch" class="form-label fw-semibold small">
                            <i class="bi bi-person-badge-fill text-success me-1"></i>Cari ASN Pendamping (Auto Search Nama / NIP)
                        </label>
                        <div class="position-relative">
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-search text-muted"></i></span>
                                <input type="text" id="manualAsnSearch" class="form-control" placeholder="Ketik minimal 2 huruf Nama ASN atau NIP..." autocomplete="off">
                                <button type="button" id="manualAsnClearBtn" class="btn btn-outline-secondary d-none" title="Hapus Pilihan ASN">
                                    <i class="bi bi-x-lg"></i>
                                </button>
                            </div>
                            <div id="manualAsnDropdown" class="list-group position-absolute w-100 shadow-sm d-none" style="z-index: 1060; max-height: 220px; overflow-y: auto;"></div>
                        </div>
                        <input type="hidden" name="asn_profile_id" id="manualAsnProfileId">

                        <div class="row g-3 mt-1">
                            <div class="col-md-6">
                                <label class="form-label small text-muted mb-1">Nama ASN Terpilih</label>
                                <input type="text" id="manualAsnName" class="form-control form-control-sm bg-light" readonly placeholder="Otomatis terisi saat ASN dipilih">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small text-muted mb-1">NIP ASN Terpilih</label>
                                <input type="text" id="manualAsnNip" class="form-control form-control-sm bg-light" readonly placeholder="Otomatis terisi saat ASN dipilih">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-white border-top px-4 py-3">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">
                    <i class="bi bi-save me-1"></i> Simpan Sasaran
                </button>
                </div>
        </form>
    </div>
</div>
<script>
window.setAsnSelection = function (prefix, id, name, nip) {
    const asnIdInput = document.getElementById(`${prefix}AsnProfileId`);
    const asnNameInput = document.getElementById(`${prefix}AsnName`);
    const asnNipInput = document.getElementById(`${prefix}AsnNip`);
    const asnSearchInput = document.getElementById(`${prefix}AsnSearch`);
    const asnClearBtn = document.getElementById(`${prefix}AsnClearBtn`);
    const asnDropdown = document.getElementById(`${prefix}AsnDropdown`);
    if (!asnIdInput || !asnNameInput || !asnNipInput || !asnSearchInput || !asnClearBtn) return;

    asnIdInput.value = id || '';
    asnNameInput.value = name || '';
    asnNipInput.value = nip || '';
    asnSearchInput.value = id ? `${name} (${nip})` : '';
    if (id) {
        asnClearBtn.classList.remove('d-none');
    } else {
        asnClearBtn.classList.add('d-none');
    }
    if (asnDropdown) asnDropdown.classList.add('d-none');
};

document.addEventListener('DOMContentLoaded', function () {
    const typeSel = document.getElementById('manualTargetType');
    const balitaWrap = document.getElementById('manualBalitaFields');
    const bumilWrap = document.getElementById('manualBumilFields');
    const genderWrap = document.getElementById('manualGenderWrap');
    const birthInput = document.getElementById('manualBirthDate');
    const birthStar = document.getElementById('manualBirthRequiredStar');
    const tambahModalEl = document.getElementById('modalTambahSasaran');

    function syncManualTargetFields() {
        if (!typeSel) return;
        const isBumil = typeSel.value === 'bumil_kek';
        balitaWrap.classList.toggle('d-none', isBumil);
        bumilWrap.classList.toggle('d-none', !isBumil);
        genderWrap.classList.toggle('d-none', isBumil);
        if (birthInput) birthInput.required = !isBumil;
        if (birthStar) birthStar.classList.toggle('d-none', isBumil);
    }

    if (typeSel) {
        typeSel.addEventListener('change', syncManualTargetFields);
        syncManualTargetFields();
    }
    if (tambahModalEl) {
        tambahModalEl.addEventListener('show.bs.modal', syncManualTargetFields);
    }

    function initAsnAutoSearch(prefix) {
        const asnSearchInput = document.getElementById(`${prefix}AsnSearch`);
        const asnDropdown = document.getElementById(`${prefix}AsnDropdown`);
        const asnClearBtn = document.getElementById(`${prefix}AsnClearBtn`);
        let asnDebounceTimer = null;

        if (!asnSearchInput || !asnDropdown) return;

        asnSearchInput.addEventListener('input', function () {
            const q = this.value.trim();
            clearTimeout(asnDebounceTimer);

            if (q.length < 2) {
                asnDropdown.classList.add('d-none');
                asnDropdown.innerHTML = '';
                return;
            }

            asnDebounceTimer = setTimeout(function () {
                fetch(`{{ route('targets.asn.search') }}?q=${encodeURIComponent(q)}`)
                    .then(res => res.json())
                    .then(items => {
                        asnDropdown.innerHTML = '';
                        if (!items || items.length === 0) {
                            asnDropdown.innerHTML = '<div class="list-group-item small text-muted">ASN tidak ditemukan.</div>';
                        } else {
                            items.forEach(item => {
                                const btn = document.createElement('button');
                                btn.type = 'button';
                                btn.className = 'list-group-item list-group-item-action py-2 text-start';

                                const topRow = document.createElement('div');
                                topRow.className = 'd-flex justify-content-between align-items-center';

                                const nameEl = document.createElement('strong');
                                nameEl.className = 'small text-dark';
                                nameEl.textContent = item.name || '-';

                                const badgeEl = document.createElement('span');
                                badgeEl.className = 'badge bg-success bg-opacity-10 text-success';
                                badgeEl.style.fontSize = '0.7rem';
                                badgeEl.textContent = `Kuota: ${item.active_count ?? 0}/${item.quota_total ?? 0}`;

                                topRow.append(nameEl, badgeEl);

                                const subRow = document.createElement('div');
                                subRow.className = 'text-muted';
                                subRow.style.fontSize = '0.75rem';
                                subRow.textContent = `NIP: ${item.nip || '-'} • ${item.opd || '-'}`;

                                btn.append(topRow, subRow);
                                btn.addEventListener('click', function () {
                                    setAsnSelection(prefix, item.id, item.name, item.nip);
                                });
                                asnDropdown.appendChild(btn);
                            });
                        }
                        asnDropdown.classList.remove('d-none');
                    })
                    .catch(() => {
                        asnDropdown.classList.add('d-none');
                    });
            }, 250);
        });

        if (asnClearBtn) {
            asnClearBtn.addEventListener('click', function () {
                setAsnSelection(prefix, '', '', '');
            });
        }

        document.addEventListener('click', function (e) {
            if (!asnSearchInput.contains(e.target) && !asnDropdown.contains(e.target)) {
                asnDropdown.classList.add('d-none');
            }
        });
    }

    initAsnAutoSearch('manual');
    initAsnAutoSearch('edit');
});
</script>
@endif
@endsection
