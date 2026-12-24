@extends('layouts.app')

@section('title', 'Report ASN Pendamping - SIPENDAMPING')

@section('content')
<div class="mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div>
        <h3 class="fw-bold brand-font text-dark m-0">
            <i class="bi bi-geo-alt-fill text-success me-2"></i>
            @if(Auth::user()->isAsnPendamping())
                Pilih Sasaran Dampingan
            @else
                Report ASN Pendamping
            @endif
        </h3>
        <p class="text-muted small m-0">
            @if(Auth::user()->isAsnPendamping())
                Pilih sasaran keluarga balita gizi kurang atau ibu hamil KEK terdekat dari tempat tinggal Anda sesuai kuota jabatan.
            @else
                Rekapitulasi &amp; unduh laporan (Excel / PDF) ASN yang sudah memilih maupun belum memilih sasaran berdasarkan Perangkat Daerah, Badan, dan Biro.
            @endif
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('panduan.pendampingan') }}" class="btn btn-outline-success rounded-pill px-3 btn-sm fw-semibold">
            <i class="bi bi-journal-check me-1"></i> SOP & Alur Pendampingan
        </a>

        <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary rounded-pill px-3 btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Dashboard
        </a>
    </div>
</div>


@if(!Auth::user()->isAsnPendamping())
@php
    $formatPercent = function ($count, $total) {
        if ($total <= 0 || $count <= 0) return '0%';
        if ($count >= $total) return '100%';
        
        $pct = ($count / $total) * 100;
        
        // Jika sangat kecil (< 1%) atau mendekati 100% (> 99%), gunakan 2 desimal agar perubahan sekecil apapun terlihat
        if ($pct < 1 || $pct > 99) {
            return number_format($pct, 2) . '%';
        }
        
        // Nilai umum gunakan 1 desimal
        return number_format($pct, 1) . '%';
    };

    $pctAssignedText = $formatPercent($totalAssigned, $totalAsn);
    $pctUnassignedText = $formatPercent($totalUnassigned, $totalAsn);
@endphp
<!-- Card Ringkasan Capaian Pemilihan Sasaran (Khusus Admin / Pimpinan) -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card card-custom border-0 shadow-sm p-3 bg-white">
            <div class="d-flex align-items-center">
                <div class="bg-primary bg-opacity-10 text-primary p-3 rounded-4 me-3">
                    <i class="bi bi-people-fill fs-3"></i>
                </div>
                <div>
                    <div class="text-muted small">
                        @if($isLeader ?? (Auth::user()->isPimpinan() || Auth::user()->isJpt()))
                            Total Pegawai ({{ $leaderOpdName ?? Auth::user()->asnProfile?->opd?->name ?? 'Dinas' }})
                        @else
                            Total Pegawai ASN (Jabar)
                        @endif
                    </div>
                    <h4 class="fw-bold text-dark m-0">{{ number_format($totalAsn) }}</h4>
                    <small class="text-secondary" style="font-size: 0.75rem;">
                        @if($isLeader ?? (Auth::user()->isPimpinan() || Auth::user()->isJpt()))
                            Seluruh pegawai ASN di lingkup dinas/badan ini
                        @else
                            Sesuai kuota pemetaan jabatan
                        @endif
                    </small>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card card-custom border-0 shadow-sm p-3 bg-white">
            <div class="d-flex align-items-center">
                <div class="bg-success bg-opacity-10 text-success p-3 rounded-4 me-3">
                    <i class="bi bi-check-circle-fill fs-3"></i>
                </div>
                <div>
                    <div class="text-muted small">Sudah Memilih Sasaran</div>
                    <h4 class="fw-bold text-success m-0">{{ number_format($totalAssigned) }} <small class="text-muted fs-6 fw-normal">({{ $pctAssignedText }})</small></h4>
                    <small class="text-muted" style="font-size: 0.75rem;">ASN aktif mendampingi</small>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card card-custom border-0 shadow-sm p-3 bg-white">
            <div class="d-flex align-items-center">
                <div class="bg-danger bg-opacity-10 text-danger p-3 rounded-4 me-3">
                    <i class="bi bi-exclamation-circle-fill fs-3"></i>
                </div>
                <div>
                    <div class="text-muted small">Belum Memilih Sasaran</div>
                    <h4 class="fw-bold text-danger m-0">{{ number_format($totalUnassigned) }} <small class="text-muted fs-6 fw-normal">({{ $pctUnassignedText }})</small></h4>
                    <small class="text-danger" style="font-size: 0.75rem;">Perlu segera memilih sasaran</small>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    #alokasiTab .nav-link {
        color: #1e293b !important;
        font-weight: 600;
        transition: all 0.2s ease;
    }
    #alokasiTab .nav-link i {
        color: inherit !important;
        margin-right: 6px;
    }
    #alokasiTab .nav-link:hover:not(.active) {
        color: #0d6efd !important;
        background-color: #f1f5f9 !important;
    }
    #alokasiTab .nav-link.active {
        color: #ffffff !important;
        background-color: #0d6efd !important;
    }
</style>

<!-- Tabs Navigasi Utama (Khusus Admin / Pimpinan) -->
<ul class="nav nav-pills mb-4 p-1 bg-white rounded-pill shadow-sm border d-inline-flex" id="alokasiTab" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link {{ $activeTab === 'assigned' ? 'active' : '' }} rounded-pill px-4 py-2 fw-semibold" id="tab-rekap-asn" data-bs-toggle="pill" data-bs-target="#content-rekap-asn" type="button" role="tab">
            <i class="bi bi-card-checklist me-1"></i> 1. Daftar ASN yang Sudah Memilih Sasaran
            <span class="badge {{ $totalAssigned > 0 ? 'bg-success' : 'bg-secondary' }} rounded-pill ms-2">{{ number_format($totalAssigned) }}</span>
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link {{ $activeTab === 'unassigned' ? 'active' : '' }} rounded-pill px-4 py-2 fw-semibold" id="tab-belum-memilih" data-bs-toggle="pill" data-bs-target="#content-belum-memilih" type="button" role="tab">
            <i class="bi bi-person-x-fill me-1"></i> 2. Daftar ASN yang Belum Memilih Sasaran
            <span class="badge bg-danger rounded-pill ms-2">{{ number_format($totalUnassigned) }}</span>
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link {{ $activeTab === 'mandiri' ? 'active' : '' }} rounded-pill px-4 py-2 fw-semibold" id="tab-pilih-mandiri" data-bs-toggle="pill" data-bs-target="#content-pilih-mandiri" type="button" role="tab">
            <i class="bi bi-person-plus-fill me-1"></i> 3. Form Pemilihan Sasaran Mandiri ASN
        </button>
    </li>
</ul>
@endif

<div class="tab-content" id="alokasiTabContent">
    @if(!Auth::user()->isAsnPendamping())
    <!-- ========================================== -->
    <!-- TAB 1: REKAP ASN YANG SUDAH MEMILIH SASARAN -->
    <!-- ========================================== -->
    <div class="tab-pane fade {{ $activeTab === 'assigned' ? 'show active' : '' }}" id="content-rekap-asn" role="tabpanel">
        <!-- Form Filter & Pencarian Lengkap (Poin 2 Rapat) -->
        <div class="card card-custom p-4 mb-4 shadow-sm border-0">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <h6 class="fw-bold text-dark m-0">
                    <i class="bi bi-search text-primary me-2"></i> Pencarian Rekap ASN &amp; Sasaran Dampingan
                </h6>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('opd.asn.export', array_merge(['type' => 'assigned', 'format' => 'excel'], request()->only(['opd_id', 'opd_filter', 'search_nip', 'search_opd', 'search_sasaran']))) }}" class="btn btn-success btn-sm rounded-pill px-3 fw-semibold shadow-sm">
                        <i class="bi bi-file-earmark-excel-fill me-1"></i> Download Excel (.xlsx)
                    </a>
                    <a href="{{ route('opd.asn.export', array_merge(['type' => 'assigned', 'format' => 'pdf'], request()->only(['opd_id', 'opd_filter', 'search_nip', 'search_opd', 'search_sasaran']))) }}" class="btn btn-danger btn-sm rounded-pill px-3 fw-semibold shadow-sm">
                        <i class="bi bi-file-earmark-pdf-fill me-1"></i> Download PDF
                    </a>
                </div>
            </div>
            <form method="GET" action="{{ route('allocations.index') }}">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label small text-muted">Cari NIP ASN:</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light border-end-0"><i class="bi bi-person-badge"></i></span>
                            <input type="text" name="search_nip" class="form-control border-start-0" placeholder="Contoh: 19830914..." value="{{ request('search_nip') }}">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small text-muted">Perangkat Daerah / Badan / Biro:</label>
                        @if($isLeader ?? (Auth::user()->isPimpinan() || Auth::user()->isJpt()))
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-light border-end-0"><i class="bi bi-building"></i></span>
                                <input type="text" class="form-control border-start-0 bg-light text-dark fw-semibold" value="{{ $leaderOpdName ?? Auth::user()->asnProfile?->opd?->name }}" readonly>
                            </div>
                        @else
                            <select name="opd_filter" class="form-select form-select-sm" onchange="this.form.submit()">
                                <option value="">-- Semua Dinas / Badan / Biro --</option>
                                @if(!empty($opdGroups['dinas']) && $opdGroups['dinas']->isNotEmpty())
                                    <optgroup label="Perangkat Daerah (Dinas)">
                                        @foreach($opdGroups['dinas'] as $o)
                                            <option value="opd:{{ $o->id }}" {{ request('opd_filter') === 'opd:' . $o->id ? 'selected' : '' }}>{{ $o->name }}</option>
                                        @endforeach
                                    </optgroup>
                                @endif
                                @if(!empty($opdGroups['badan']) && $opdGroups['badan']->isNotEmpty())
                                    <optgroup label="Badan">
                                        @foreach($opdGroups['badan'] as $o)
                                            <option value="opd:{{ $o->id }}" {{ request('opd_filter') === 'opd:' . $o->id ? 'selected' : '' }}>{{ $o->name }}</option>
                                        @endforeach
                                    </optgroup>
                                @endif
                                @if(!empty($opdGroups['biro']) && $opdGroups['biro']->isNotEmpty())
                                    <optgroup label="Biro (Sekretariat Daerah)">
                                        @foreach($opdGroups['biro'] as $b)
                                            <option value="biro:{{ $b->id }}" {{ request('opd_filter') === 'biro:' . $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                                        @endforeach
                                    </optgroup>
                                @endif
                                @if(!empty($opdGroups['lainnya']) && $opdGroups['lainnya']->isNotEmpty())
                                    <optgroup label="Perangkat Daerah Lainnya">
                                        @foreach($opdGroups['lainnya'] as $o)
                                            <option value="opd:{{ $o->id }}" {{ request('opd_filter') === 'opd:' . $o->id ? 'selected' : '' }}>{{ $o->name }}</option>
                                        @endforeach
                                    </optgroup>
                                @endif
                            </select>
                        @endif
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small text-muted">Nama Sasaran (Balita/Bumil):</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light border-end-0"><i class="bi bi-heart-pulse"></i></span>
                            <input type="text" name="search_sasaran" class="form-control border-start-0" placeholder="Nama balita atau bumil..." value="{{ request('search_sasaran') }}">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small text-muted">Alamat Sasaran (Desa/Kec/Kab):</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light border-end-0"><i class="bi bi-geo-alt"></i></span>
                            <input type="text" name="search_alamat" class="form-control border-start-0" placeholder="Kecamatan, desa, kota..." value="{{ request('search_alamat') }}">
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top">
                    <div class="small text-muted">
                        Ditemukan <strong>{{ $asnWithAssignments->total() }}</strong> ASN yang telah memilih sasaran pendampingan.
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('allocations.index') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                            <i class="bi bi-arrow-counterclockwise me-1"></i> Reset Filter
                        </a>
                        <button type="submit" class="btn btn-primary btn-sm rounded-pill px-4 shadow-sm fw-bold">
                            <i class="bi bi-funnel me-1"></i> Terapkan Pencarian
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Tabel Rekapitulasi ASN -->
        <div class="card card-custom p-4 shadow-sm border-0">
            <div class="table-responsive">
                <table class="table table-hover align-top mb-0" style="vertical-align: top;">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 24%;">Data Pegawai ASN</th>
                            <th style="width: 20%;">Dinas / Unit Kerja</th>
                            <th style="width: 14%;">Status Kuota</th>
                            <th style="width: 42%;">Daftar Sasaran yang Telah Dipilih</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($asnWithAssignments as $asn)
                            @php
                                $rules = $asn->getQuotaRules();
                                $activeCount = $asn->activeAssignments->count();
                                $giziCount = $asn->getActiveGiziKurangCount();
                                $bumilCount = $asn->getActiveBumilKekCount();
                            @endphp
                            <tr class="align-top border-bottom">
                                <td class="align-top py-3">
                                    <div class="d-flex align-items-center">
                                        <div class="bg-success bg-opacity-10 text-success p-2 rounded-circle me-2 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                                            <i class="bi bi-person-fill fs-5"></i>
                                        </div>
                                        <div>
                                            <div class="fw-bold text-dark">{{ $asn->name }}</div>
                                            <div class="small text-muted">NIP: <span class="text-dark fw-semibold">{{ $asn->nip }}</span></div>
                                            <span class="badge bg-primary bg-opacity-10 text-primary mt-1">{{ $rules['label'] }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="align-top py-3">
                                    <div class="fw-semibold text-dark small">{{ $asn->opd->name ?? 'Dinas Terkait' }}</div>
                                    <div class="text-muted" style="font-size: 0.775rem;">{{ $asn->unitKerja->name ?? '-' }}</div>
                                    <div class="mt-1" style="font-size: 0.75rem;">
                                        <i class="bi bi-house-door text-secondary me-1"></i>
                                        <span class="text-muted">{{ Str::limit($asn->domicile_address ?? 'Domisili belum diisi', 35) }}</span>
                                    </div>
                                </td>
                                <td class="align-top py-3">
                                    <div class="d-flex align-items-center mb-1">
                                        <strong class="fs-6 text-dark me-2">{{ $activeCount }}/{{ $rules['total'] }}</strong>
                                        @if($activeCount >= $rules['total'])
                                            <span class="badge bg-success rounded-pill px-2 py-1"><i class="bi bi-check-circle-fill"></i> Lengkap</span>
                                        @else
                                            <span class="badge bg-warning text-dark rounded-pill px-2 py-1">Kurang {{ $rules['total'] - $activeCount }}</span>
                                        @endif
                                    </div>
                                    <div class="small" style="font-size: 0.75rem;">
                                        <span class="badge bg-info bg-opacity-10 text-dark me-1">👶 {{ $giziCount }} Balita</span>
                                        <span class="badge bg-warning bg-opacity-10 text-dark">🤰 {{ $bumilCount }} Bumil</span>
                                    </div>
                                </td>
                                <td class="align-top py-3">
                                    <div class="row g-2">
                                        @foreach($asn->activeAssignments as $index => $asgn)
                                            <div class="{{ $activeCount >= 4 ? 'col-lg-6 col-12' : 'col-12' }}">
                                                <div class="p-2 border rounded-3 bg-white shadow-sm d-flex justify-content-between align-items-center h-100">
                                                    <div class="d-flex align-items-start gap-2">
                                                        <span class="badge bg-light text-secondary border rounded-pill mt-1" style="font-size: 0.675rem;">
                                                            #{{ $index + 1 }}
                                                        </span>
                                                        <div>
                                                            <div class="fw-bold text-dark small">
                                                                @foreach($asgn->items as $item)
                                                                    @if($item->child)
                                                                        <span class="badge bg-primary me-1" style="font-size: 0.7rem;">👶 Balita</span>
                                                                        {{ $item->child->member->name }}
                                                                    @elseif($item->pregnantMother)
                                                                        <span class="badge bg-warning text-dark me-1" style="font-size: 0.7rem;">🤰 Bumil</span>
                                                                        {{ $item->pregnantMother->member->name }}
                                                                    @endif
                                                                @endforeach
                                                            </div>
                                                            <div class="text-muted" style="font-size: 0.725rem;">
                                                                <i class="bi bi-geo-alt-fill text-danger me-1"></i>
                                                                {{ Str::limit($asgn->family->address ?? '-', 35) }}
                                                                <span class="text-secondary d-block">({{ $asgn->family->village->name ?? '-' }}, Kec. {{ $asgn->family->village->subDistrict->name ?? '-' }})</span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    @if(Auth::user()->isSuperAdmin() || Auth::user()->isAdminProgram() || (Auth::user()->asnProfile && Auth::user()->asnProfile->id === $asn->id))
                                                        <form action="{{ route('allocations.release', $asgn->id) }}" method="POST" onsubmit="return confirm('Lepas sasaran ini agar dapat dipilih oleh ASN lain?');" class="ms-1">
                                                            @csrf
                                                            <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2 rounded-pill" title="Lepas Sasaran" style="font-size: 0.7rem;">
                                                                <i class="bi bi-x"></i> Lepas
                                                            </button>
                                                        </form>
                                                    @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center py-5 text-muted">
                                    <i class="bi bi-info-circle fs-2 d-block mb-2 text-secondary"></i>
                                    Tidak ada data ASN yang sesuai dengan kriteria pencarian saat ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $asnWithAssignments->links() }}
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- TAB 2: REKAP ASN YANG BELUM MEMILIH SASARAN -->
    <!-- ========================================== -->
    <div class="tab-pane fade {{ $activeTab === 'unassigned' ? 'show active' : '' }}" id="content-belum-memilih" role="tabpanel">
        <!-- Form Filter & Pencarian Lengkap ASN Belum Memilih Sasaran -->
        <div class="card card-custom p-4 mb-4 shadow-sm border-0">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <div>
                    <h6 class="fw-bold text-dark m-0">
                        <i class="bi bi-search text-danger me-2"></i> Filter & Pencarian ASN Belum Memilih Sasaran
                    </h6>
                    <small class="text-muted">
                        @if($isLeader ?? (Auth::user()->isPimpinan() || Auth::user()->isJpt()))
                            Daftar pegawai ASN {{ $leaderOpdName ?? Auth::user()->asnProfile?->opd?->name }} yang belum terhubung dengan sasaran balita / ibu hamil dampingan
                        @else
                            Daftar pegawai ASN Jawa Barat yang belum terhubung dengan sasaran balita / ibu hamil dampingan
                        @endif
                    </small>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('opd.asn.export', array_merge(['type' => 'unassigned', 'format' => 'excel'], request()->only(['opd_id', 'unassigned_opd_filter', 'unassigned_nip', 'unassigned_opd', 'unassigned_name']))) }}" class="btn btn-success btn-sm rounded-pill px-3 fw-semibold shadow-sm">
                        <i class="bi bi-file-earmark-excel-fill me-1"></i> Download Excel (.xlsx)
                    </a>
                    <a href="{{ route('opd.asn.export', array_merge(['type' => 'unassigned', 'format' => 'pdf'], request()->only(['opd_id', 'unassigned_opd_filter', 'unassigned_nip', 'unassigned_opd', 'unassigned_name']))) }}" class="btn btn-danger btn-sm rounded-pill px-3 fw-semibold shadow-sm">
                        <i class="bi bi-file-earmark-pdf-fill me-1"></i> Download PDF
                    </a>
                </div>
            </div>
            <form method="GET" action="{{ route('allocations.index') }}">
                <input type="hidden" name="tab" value="unassigned">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label small text-muted">NIP Pegawai:</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light border-end-0"><i class="bi bi-person-badge"></i></span>
                            <input type="text" name="unassigned_nip" class="form-control border-start-0" placeholder="Ketik NIP..." value="{{ request('unassigned_nip') }}">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small text-muted">Nama Pegawai:</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light border-end-0"><i class="bi bi-person"></i></span>
                            <input type="text" name="unassigned_name" class="form-control border-start-0" placeholder="Ketik nama pegawai..." value="{{ request('unassigned_name') }}">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small text-muted">Dinas / Badan / Biro:</label>
                        @if($isLeader ?? (Auth::user()->isPimpinan() || Auth::user()->isJpt()))
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-light border-end-0"><i class="bi bi-building"></i></span>
                                <input type="text" class="form-control border-start-0 bg-light text-dark fw-semibold" value="{{ $leaderOpdName ?? Auth::user()->asnProfile?->opd?->name }}" readonly>
                            </div>
                        @else
                            <select name="unassigned_opd_filter" class="form-select form-select-sm" onchange="this.form.submit()">
                                <option value="">-- Semua Dinas / Badan / Biro --</option>
                                @if(!empty($opdGroups['dinas']) && $opdGroups['dinas']->isNotEmpty())
                                    <optgroup label="Perangkat Daerah (Dinas)">
                                        @foreach($opdGroups['dinas'] as $o)
                                            <option value="opd:{{ $o->id }}" {{ request('unassigned_opd_filter') === 'opd:' . $o->id ? 'selected' : '' }}>{{ $o->name }}</option>
                                        @endforeach
                                    </optgroup>
                                @endif
                                @if(!empty($opdGroups['badan']) && $opdGroups['badan']->isNotEmpty())
                                    <optgroup label="Badan">
                                        @foreach($opdGroups['badan'] as $o)
                                            <option value="opd:{{ $o->id }}" {{ request('unassigned_opd_filter') === 'opd:' . $o->id ? 'selected' : '' }}>{{ $o->name }}</option>
                                        @endforeach
                                    </optgroup>
                                @endif
                                @if(!empty($opdGroups['biro']) && $opdGroups['biro']->isNotEmpty())
                                    <optgroup label="Biro (Sekretariat Daerah)">
                                        @foreach($opdGroups['biro'] as $b)
                                            <option value="biro:{{ $b->id }}" {{ request('unassigned_opd_filter') === 'biro:' . $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                                        @endforeach
                                    </optgroup>
                                @endif
                                @if(!empty($opdGroups['lainnya']) && $opdGroups['lainnya']->isNotEmpty())
                                    <optgroup label="Perangkat Daerah Lainnya">
                                        @foreach($opdGroups['lainnya'] as $o)
                                            <option value="opd:{{ $o->id }}" {{ request('unassigned_opd_filter') === 'opd:' . $o->id ? 'selected' : '' }}>{{ $o->name }}</option>
                                        @endforeach
                                    </optgroup>
                                @endif
                            </select>
                        @endif
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small text-muted">Jabatan / Golongan:</label>
                        <select name="unassigned_jabatan" class="form-select form-select-sm">
                            <option value="">Semua Jabatan</option>
                            @foreach($allJabatans as $jb)
                                <option value="{{ $jb->id }}" {{ request('unassigned_jabatan') == $jb->id ? 'selected' : '' }}>
                                    {{ $jb->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small text-muted">Domisili Tempat Tinggal:</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light border-end-0"><i class="bi bi-geo-alt"></i></span>
                            <input type="text" name="unassigned_domisili" class="form-control border-start-0" placeholder="Alamat/Kec/Kab..." value="{{ request('unassigned_domisili') }}">
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top">
                    <div class="small text-muted">
                        Menampilkan <strong>{{ number_format($asnWithoutAssignments->total()) }}</strong> dari total <strong>{{ number_format($totalUnassigned) }}</strong> ASN yang belum memilih sasaran.
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('allocations.index', ['tab' => 'unassigned']) }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                            <i class="bi bi-arrow-counterclockwise me-1"></i> Reset Filter
                        </a>
                        <button type="submit" class="btn btn-danger btn-sm rounded-pill px-4 shadow-sm fw-bold">
                            <i class="bi bi-funnel me-1"></i> Terapkan Filter
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Tabel Rekapitulasi ASN Belum Memilih Sasaran -->
        <div class="card card-custom p-4 shadow-sm border-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 5%;">No</th>
                            <th style="width: 25%;">Data Pegawai ASN</th>
                            <th style="width: 20%;">Jabatan & Kuota</th>
                            <th style="width: 20%;">Dinas / Unit Kerja</th>
                            <th style="width: 15%;">Domisili Tinggal</th>
                            <th style="width: 15%;" class="text-center">Aksi / Pilihan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($asnWithoutAssignments as $asn)
                            @php
                                $rules = $asn->getQuotaRules();
                            @endphp
                            <tr>
                                <td class="text-muted small fw-semibold">
                                    {{ $asnWithoutAssignments->firstItem() + $loop->index }}
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="bg-danger bg-opacity-10 text-danger p-2 rounded-circle me-2 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                                            <i class="bi bi-person-x-fill fs-5"></i>
                                        </div>
                                        <div>
                                            <div class="fw-bold text-dark">{{ $asn->name }}</div>
                                            <div class="small text-muted">NIP: <span class="text-dark fw-semibold">{{ $asn->nip }}</span></div>
                                            <div class="small text-secondary" style="font-size: 0.75rem;">Golongan: <span class="badge bg-secondary bg-opacity-10 text-dark">{{ $asn->rank_group ?? '-' }}</span></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark small mb-1">{{ $asn->jabatan->name ?? '-' }}</div>
                                    <span class="badge bg-warning bg-opacity-10 text-dark border border-warning border-opacity-50 text-wrap text-start lh-base small">
                                        <i class="bi bi-bullseye me-1"></i> Target: {{ $rules['description'] }}
                                    </span>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark small">{{ $asn->opd->name ?? 'Dinas Terkait' }}</div>
                                    <div class="text-muted" style="font-size: 0.775rem;">{{ $asn->unitKerja->name ?? '-' }}</div>
                                </td>
                                <td>
                                    <div class="small text-dark fw-semibold">
                                        {{ $asn->district->name ?? '' }}
                                    </div>
                                    <div class="text-muted" style="font-size: 0.75rem;">
                                        {{ $asn->subDistrict ? 'Kec. ' . $asn->subDistrict->name : '' }}
                                    </div>
                                    <div class="text-secondary text-truncate" style="font-size: 0.75rem; max-width: 180px;" title="{{ $asn->domicile_address }}">
                                        {{ $asn->domicile_address ?? 'Alamat belum diisi' }}
                                    </div>
                                </td>
                                <td class="text-center">
                                    <a href="{{ route('allocations.index', ['tab' => 'mandiri', 'asn_id' => $asn->id]) }}" class="btn btn-primary btn-sm rounded-pill px-3 shadow-sm fw-bold" style="font-size: 0.8rem;">
                                        <i class="bi bi-person-check me-1"></i> Pilih Sasaran
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="bi bi-check2-all fs-1 text-success d-block mb-2"></i>
                                    <strong>Semua Pegawai ASN Telah Memilih Sasaran Dampingan!</strong>
                                    <p class="small text-muted mb-0">Tidak ada ASN yang belum memilih sasaran sesuai kriteria pencarian.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $asnWithoutAssignments->links() }}
            </div>
        </div>
    </div>
    @endif

    <!-- ====================================================== -->
    <!-- TAB 3: FORM PILIH MANDIRI SASARAN (POIN 3 ATURAN KUOTA) -->
    <!-- ====================================================== -->
    <div class="tab-pane fade {{ $activeTab === 'mandiri' || Auth::user()->isAsnPendamping() ? 'show active' : '' }}" id="content-pilih-mandiri" role="tabpanel">
        <div class="row g-4">
            <!-- Kolom Kiri: Profil ASN & Ringkasan Aturan Kuota Rapat -->
            <div class="col-lg-4">
                <div class="card card-custom p-4 mb-4 shadow-sm border-0">
                    <h5 class="fw-bold brand-font text-dark mb-3">
                        <i class="bi bi-person-badge text-primary me-2"></i>
                        @if(Auth::user()->isAsnPendamping())
                            Profil dan Ketentuan Kuota Anda
                        @else
                            Pegawai yang Memilih
                        @endif
                    </h5>
                    
                    @if(!Auth::user()->isAsnPendamping())
                        <form method="GET" action="{{ route('allocations.index') }}" class="mb-3">
                            <label class="form-label small text-muted">Pilih Pegawai ASN:</label>
                            <select name="asn_id" class="form-select mb-2 shadow-none" onchange="this.form.submit()">
                                @foreach($asnList as $asn)
                                    <option value="{{ $asn->id }}" {{ $selectedAsn && $selectedAsn->id === $asn->id ? 'selected' : '' }}>
                                        {{ $asn->name }} ({{ $asn->jabatan->name ?? '-' }})
                                    </option>
                                @endforeach
                            </select>
                        </form>
                    @endif

                    @if($selectedAsn)
                        @php
                            $rules = $selectedAsn->getQuotaRules();
                            $activeCount = $selectedAsn->activeAssignments->count();
                            $giziCount = $selectedAsn->getActiveGiziKurangCount();
                            $bumilCount = $selectedAsn->getActiveBumilKekCount();
                        @endphp

                        <div class="p-3 bg-light rounded-3 mb-3 border">
                            <div class="fw-bold text-dark fs-6">{{ $selectedAsn->name }}</div>
                            <div class="text-muted small mb-1">NIP: {{ $selectedAsn->nip }}</div>
                            <span class="badge bg-primary bg-opacity-10 text-primary mb-2">{{ $rules['label'] }}</span>
                            
                            <hr class="my-2">
                            <div class="small mb-1"><strong>Dinas / OPD:</strong> {{ $selectedAsn->opd->name ?? 'Dinas Terkait' }}</div>
                            <div class="small mb-1"><strong>Domisili Tinggal:</strong></div>
                            <div class="badge bg-success bg-opacity-10 text-success p-2 w-100 text-start text-wrap lh-base">
                                <i class="bi bi-geo-alt-fill me-1 text-danger"></i>
                                {{ $selectedAsn->domicile_address ?? 'Provinsi Jawa Barat' }}
                            </div>
                        </div>

                        <!-- Card Aturan Kuota Hasil Rapat (Poin 3) -->
                        <div class="p-3 border rounded-3 mb-3 bg-white shadow-sm">
                            <h6 class="fw-bold text-dark mb-2"><i class="bi bi-diagram-3-fill text-warning me-1"></i> Ketentuan Kuota Sesuai Jabatan:</h6>
                            <div class="p-2 bg-warning bg-opacity-10 rounded-2 text-dark small mb-3">
                                <strong>{{ $rules['label'] }}</strong>: {{ $rules['description'] }}
                            </div>

                            <div class="d-flex justify-content-between align-items-center mb-1 small">
                                <span>Total Sasaran Terpilih:</span>
                                <strong class="fs-6 {{ $activeCount >= $rules['total'] ? 'text-success' : 'text-primary' }}">{{ $activeCount }} / {{ $rules['total'] }}</strong>
                            </div>
                            <div class="progress mb-3" style="height: 8px;">
                                <div class="progress-bar bg-success" style="width: {{ $rules['total'] > 0 ? ($activeCount / $rules['total']) * 100 : 0 }}%;"></div>
                            </div>

                            <div class="row g-2 text-center small">
                                <div class="col-6">
                                    <div class="p-2 border rounded-2 {{ $selectedAsn->canSelectGiziKurang() ? 'border-primary' : 'bg-light text-muted' }}">
                                        <div class="fw-bold">Balita Gizi</div>
                                        <div class="fs-6 fw-bold text-primary">{{ $giziCount }} / {{ $rules['gizi_kurang'] }}</div>
                                        <small>{{ $selectedAsn->canSelectGiziKurang() ? 'Bisa Dipilih' : 'Penuh' }}</small>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="p-2 border rounded-2 {{ $selectedAsn->canSelectBumilKek() ? 'border-warning' : 'bg-light text-muted' }}">
                                        <div class="fw-bold">Bumil KEK</div>
                                        <div class="fs-6 fw-bold text-warning">{{ $bumilCount }} / {{ $rules['bumil_kek'] }}</div>
                                        <small>{{ $selectedAsn->canSelectBumilKek() ? 'Bisa Dipilih' : 'Penuh' }}</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        @if($activeCount < $rules['total'])
                            <div class="p-3 bg-light rounded-3 border text-center small text-muted mb-3">
                                <i class="bi bi-hand-index-thumb text-primary fs-5 d-block mb-1"></i>
                                <span>Silakan pilih sasaran secara manual pada daftar rekomendasi wilayah di samping.</span>
                            </div>
                        @else
                            <div class="p-3 bg-success bg-opacity-10 text-success rounded-3 border border-success border-opacity-25 text-center small fw-semibold mb-3">
                                <i class="bi bi-check-circle-fill me-1"></i> Kuota pendampingan ASN ini telah terpenuhi lengkap.
                            </div>
                        @endif
                    @endif
                </div>
            </div>

            <!-- Kolom Kanan: Daftar Rekomendasi Terdekat & Tombol Pilih Mandiri -->
            <div class="col-lg-8">
                <div class="card card-custom p-4 shadow-sm border-0">
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                        <div>
                            <h5 class="fw-bold brand-font text-dark m-0">
                                @if($isSearchingSasaran)
                                    <i class="bi bi-search me-2 text-primary"></i> Hasil Pencarian Sasaran
                                @else
                                    <i class="bi bi-crosshair me-2 text-danger"></i> Rekomendasi Sasaran Terdekat
                                @endif
                            </h5>
                            <small class="text-muted">
                                @if($isSearchingSasaran)
                                    Menampilkan sasaran yang sesuai dengan kriteria pencarian nama, alamat, atau wilayah
                                @else
                                    Sasaran Balita Gizi Kurang & Ibu Hamil KEK diurutkan berdasarkan kedekatan wilayah domisili tempat tinggal Anda
                                @endif
                            </small>
                        </div>
                        <div>
                            @if($isSearchingSasaran)
                                <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-2 rounded-pill fw-bold">
                                    <i class="bi bi-check2-circle me-1"></i> Ditemukan {{ $recommendations instanceof \Illuminate\Pagination\LengthAwarePaginator ? number_format($recommendations->total()) : count($recommendations) }} Sasaran
                                </span>
                            @else
                                <span class="badge bg-success bg-opacity-10 text-success px-3 py-2 rounded-pill fw-bold">
                                    <i class="bi bi-people-fill me-1"></i> Tersedia {{ $recommendations instanceof \Illuminate\Pagination\LengthAwarePaginator ? number_format($recommendations->total()) : count($recommendations) }} Calon Sasaran Belum Dipilih
                                </span>
                            @endif
                        </div>
                    </div>

                    @if($selectedAsn && $selectedAsn->activeAssignments->isNotEmpty())
                        <!-- ======================================================== -->
                        <!-- PANEL SASARAN AKTIF SAAT INI (GANTI / BATALKAN)         -->
                        <!-- ======================================================== -->
                        <div class="card border border-success border-opacity-25 bg-success bg-opacity-10 rounded-3 p-3 mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-bold small text-success">
                                    <i class="bi bi-check-circle-fill me-1"></i> Sasaran Aktif Saat Ini ({{ $selectedAsn->activeAssignments->count() }} Keluarga)
                                </span>
                                <small class="text-muted">Klik Ganti / Batal untuk melepas atau mengganti sasaran</small>
                            </div>
                            <div class="table-responsive bg-white rounded-2 border">
                                <table class="table table-sm align-middle mb-0">
                                    <thead class="table-light small">
                                        <tr>
                                            <th class="ps-3">Sasaran / Keluarga</th>
                                            <th>Wilayah & RT/RW</th>
                                            <th class="text-center pe-3" style="width: 150px;">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($selectedAsn->activeAssignments as $act)
                                            @php
                                                $actChild = $act->items->firstWhere('target_type', 'child')?->child;
                                                $actBumil = $act->items->firstWhere('target_type', 'pregnant_mother')?->pregnantMother;
                                                $actName = $actChild?->member?->name ?? $actBumil?->member?->name ?? ($act->family->head_of_family_name ?? 'Sasaran');
                                            @endphp
                                            <tr>
                                                <td class="ps-3">
                                                    <div class="fw-bold text-dark small">{{ $actName }}</div>
                                                    <small class="text-muted">KK: {{ $act->family->head_of_family_name ?? '-' }}</small>
                                                </td>
                                                <td class="small">
                                                    {{ $act->family->village->name ?? '-' }}, Kec. {{ $act->family->village->subDistrict->name ?? '-' }}
                                                    @if($act->family?->rt_rw_badge)
                                                        <span class="badge bg-secondary bg-opacity-10 text-dark ms-1">{{ $act->family->rt_rw_badge }}</span>
                                                    @endif
                                                </td>
                                                <td class="text-center pe-3">
                                                    <button type="button"
                                                        class="btn btn-outline-danger btn-sm rounded-pill px-2 py-0 btn-open-release-modal"
                                                        style="font-size: 0.75rem;"
                                                        data-release-url="{{ route('allocations.release', $act->id) }}"
                                                        data-target-name="{{ $actName }}">
                                                        <i class="bi bi-arrow-left-right me-1"></i> Ganti / Batal
                                                    </button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif

                    <!-- ======================================================== -->
                    <!-- FORM FILTER PENCARIAN SASARAN (NAMA, ALAMAT, KEL, KEC, KAB) -->
                    <!-- ======================================================== -->
                    <div class="card bg-light border-0 rounded-3 p-3 mb-3">
                        <form method="GET" action="{{ route('allocations.index') }}">
                            <input type="hidden" name="tab" value="mandiri">
                            @if($selectedAsn)
                                <input type="hidden" name="asn_id" value="{{ $selectedAsn->id }}">
                            @endif

                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="fw-bold small text-dark">
                                    <i class="bi bi-search text-primary me-1"></i> Filter Pencarian Sasaran
                                </span>
                                @if($isSearchingSasaran)
                                    <a href="{{ route('allocations.index', ['tab' => 'mandiri', 'asn_id' => $selectedAsn->id ?? '']) }}" class="btn btn-outline-secondary btn-sm rounded-pill px-2 py-0" style="font-size: 0.75rem;">
                                        <i class="bi bi-arrow-counterclockwise me-1"></i> Reset / Rekomendasi Terdekat
                                    </a>
                                @endif
                            </div>

                            <div class="row g-2">
                                <!-- 1. Nama Sasaran (Balita, Bumil, atau Kepala Keluarga) -->
                                <div class="col-md-6 col-12">
                                    <label class="form-label small text-muted mb-1" style="font-size: 0.75rem;">
                                        <i class="bi bi-person-fill text-primary"></i> Nama Sasaran / Anak / Ibu / KK:
                                    </label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                                        <input type="text" name="search_name" class="form-control border-start-0" placeholder="Ketik nama sasaran..." value="{{ $searchName }}">
                                    </div>
                                </div>

                                <!-- 2. Alamat -->
                                <div class="col-md-3 col-12">
                                    <label class="form-label small text-muted mb-1" style="font-size: 0.75rem;">
                                        <i class="bi bi-geo-alt-fill text-danger"></i> Alamat / RT / RW:
                                    </label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-house text-muted"></i></span>
                                        <input type="text" name="search_address" class="form-control border-start-0" placeholder="Ketik jalan, RT/RW..." value="{{ $searchAddress }}">
                                    </div>
                                </div>

                                <!-- 2b. Puskesmas -->
                                <div class="col-md-3 col-12">
                                    <label class="form-label small text-muted mb-1" style="font-size: 0.75rem;">
                                        <i class="bi bi-hospital text-danger"></i> Puskesmas:
                                    </label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-hospital text-muted"></i></span>
                                        <input type="text" name="search_puskesmas" class="form-control border-start-0" placeholder="Nama Puskesmas..." value="{{ $searchPuskesmas ?? '' }}">
                                    </div>
                                </div>

                                <!-- 3. Kabupaten / Kota -->
                                <div class="col-md-4 col-12">
                                    <label class="form-label small text-muted mb-1" style="font-size: 0.75rem;">
                                        <i class="bi bi-building text-warning"></i> Kabupaten / Kota:
                                    </label>
                                    <select id="filter_district_select" name="search_district" class="form-select form-select-sm">
                                        <option value="">-- Semua Kab / Kota --</option>
                                        @foreach($allDistricts as $dist)
                                            <option value="{{ $dist->id }}" {{ $searchDistrict == $dist->id || $searchDistrict == $dist->name ? 'selected' : '' }}>
                                                {{ $dist->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <!-- 4. Kecamatan -->
                                <div class="col-md-4 col-12">
                                    <label class="form-label small text-muted mb-1" style="font-size: 0.75rem;">
                                        <i class="bi bi-signpost-2 text-info"></i> Kecamatan (Kec):
                                    </label>
                                    <select id="filter_sub_district_select" name="search_kecamatan" class="form-select form-select-sm" data-selected="{{ $searchKecamatan }}">
                                        <option value="">-- Semua Kecamatan --</option>
                                    </select>
                                </div>

                                <!-- 5. Kelurahan / Desa -->
                                <div class="col-md-4 col-12">
                                    <label class="form-label small text-muted mb-1" style="font-size: 0.75rem;">
                                        <i class="bi bi-pin-map text-success"></i> Kelurahan / Desa (Kel):
                                    </label>
                                    <select id="filter_village_select" name="search_kelurahan" class="form-select form-select-sm" data-selected="{{ $searchKelurahan }}">
                                        <option value="">-- Semua Kelurahan / Desa --</option>
                                    </select>
                                </div>
                            </div>

                            <div class="mt-2 d-flex justify-content-end gap-2">
                                @if($isSearchingSasaran)
                                    <a href="{{ route('allocations.index', ['tab' => 'mandiri', 'asn_id' => $selectedAsn->id ?? '']) }}" class="btn btn-light btn-sm rounded-pill px-3 border text-muted">
                                        Batal Filter
                                    </a>
                                @endif
                                <button type="submit" class="btn btn-primary btn-sm rounded-pill px-4 fw-bold shadow-sm">
                                    <i class="bi bi-search me-1"></i> Cari Sasaran
                                </button>
                            </div>
                        </form>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Sasaran & Jenis Kasus</th>
                                    <th>Alamat & Wilayah</th>
                                    <th>Wilayah Kerja Puskesmas / Posyandu</th>
                                    <th class="text-center">Aksi Pilihan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recommendations as $rec)
                                    @php
                                        $child = $rec->members->firstWhere('child', '!=', null)?->child;
                                        $bumil = $rec->members->firstWhere('pregnantMother', '!=', null)?->pregnantMother;
                                        $targetType = $child ? 'child' : ($bumil ? 'pregnant_mother' : null);
                                        $targetId = $child ? $child->id : ($bumil ? $bumil->id : null);
                                        $targetLabel = $child 
                                            ? ($child->member->name ?? 'Anak') . ' (Balita Gizi Kurang - Orang Tua: ' . ($rec->head_of_family_name ?? '-') . ')' 
                                            : ($bumil ? ($bumil->member->name ?? 'Ibu Hamil') . ' (Ibu Hamil KEK - Suami: ' . ($rec->head_of_family_name ?? '-') . ')' : ($rec->head_of_family_name ?? 'Keluarga Sasaran'));
                                        
                                        $canSelectThis = false;
                                        if ($selectedAsn) {
                                            if ($targetType === 'child') $canSelectThis = $selectedAsn->canSelectGiziKurang();
                                            if ($targetType === 'pregnant_mother') $canSelectThis = $selectedAsn->canSelectBumilKek();
                                        }
                                    @endphp
                                    <tr>
                                        <td>
                                            @if($child)
                                                <div class="fw-bold text-dark fs-6 mb-1">
                                                    <span class="text-primary me-1">👶</span>{{ $child->member->name }}
                                                </div>
                                                <div class="small text-muted d-flex flex-wrap align-items-center gap-1">
                                                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-2 py-1 fw-semibold">
                                                        Balita Gizi Kurang
                                                    </span>
                                                    <span class="text-muted fw-bold">/</span>
                                                    <span class="text-dark">
                                                        <i class="bi bi-people text-secondary me-1"></i>Orang Tua: <strong>{{ $rec->head_of_family_name }}</strong>
                                                    </span>
                                                </div>
                                            @elseif($bumil)
                                                <div class="fw-bold text-dark fs-6 mb-1">
                                                    <span class="text-danger me-1">🤰</span>{{ $bumil->member->name }}
                                                </div>
                                                <div class="small text-muted d-flex flex-wrap align-items-center gap-1">
                                                    <span class="badge bg-warning bg-opacity-10 text-dark border border-warning border-opacity-25 px-2 py-1 fw-semibold">
                                                        Ibu Hamil KEK @if($bumil->initial_lila)<span class="fw-normal">(LiLA: {{ $bumil->initial_lila }} cm)</span>@endif
                                                    </span>
                                                    <span class="text-muted fw-bold">/</span>
                                                    <span class="text-dark">
                                                        <i class="bi bi-person text-secondary me-1"></i>Suami: <strong>{{ $rec->head_of_family_name }}</strong>
                                                    </span>
                                                </div>
                                            @else
                                                <div class="fw-bold text-dark fs-6 mb-1">
                                                    <i class="bi bi-house-door-fill text-secondary me-1"></i>{{ $rec->head_of_family_name }}
                                                </div>
                                                <div class="small text-muted">
                                                    <span class="badge bg-secondary bg-opacity-10 text-secondary border px-2 py-1">Keluarga Sasaran</span>
                                                </div>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="small fw-semibold text-dark">
                                                {{ $rec->village->name ?? '-' }}
                                                @if($rec->rt_rw_badge)
                                                    <span class="badge bg-secondary bg-opacity-10 text-dark border ms-1" style="font-size: 0.7rem;">{{ $rec->rt_rw_badge }}</span>
                                                @endif
                                            </div>
                                            <small class="text-muted d-block">Kec. {{ $rec->village->subDistrict->name ?? '-' }}, {{ $rec->village->subDistrict->district->name ?? '-' }}</small>
                                            <small class="text-secondary d-block" style="font-size: 0.75rem;">{{ Str::limit($rec->address, 40) }}</small>
                                            @if(!empty($rec->match_level) && ($rec->proximity_score ?? 0) > 0)
                                                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-0 mt-1" style="font-size: 0.7rem;">
                                                    <i class="bi bi-geo-alt-fill me-1"></i>{{ $rec->match_level }}
                                                </span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="d-flex flex-column gap-1">
                                                <div>
                                                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-2 py-1 text-wrap text-start">
                                                        <i class="bi bi-hospital me-1 text-danger"></i> {{ $rec->formatted_puskesmas }}
                                                    </span>
                                                </div>
                                                <div>
                                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1 text-wrap text-start">
                                                        <i class="bi bi-geo-alt-fill me-1 text-success"></i> {{ $rec->formatted_posyandu }}
                                                    </span>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            @if($selectedAsn && $canSelectThis)
                                                <button type="button" class="btn btn-success btn-sm rounded-pill px-3 shadow-sm fw-bold btn-open-assign-modal"
                                                    data-family-id="{{ $rec->id }}"
                                                    data-target-type="{{ $targetType }}"
                                                    data-target-id="{{ $targetId }}"
                                                    data-target-name="{{ $targetLabel }}"
                                                    data-target-address="{{ $rec->address ?? '-' }} (Desa: {{ $rec->village->name ?? '-' }})">
                                                    <i class="bi bi-plus-circle me-1"></i> Pilih Sasaran Ini
                                                </button>
                                            @else
                                                <button class="btn btn-light btn-sm rounded-pill px-3 text-muted" disabled>
                                                    <i class="bi bi-lock me-1"></i> Kuota Komposisi Penuh
                                                </button>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center py-5 text-muted">
                                            @if($isSearchingSasaran)
                                                <i class="bi bi-search fs-1 text-secondary d-block mb-2"></i>
                                                <strong>Tidak Ada Sasaran yang Cocok</strong>
                                                <p class="small text-muted mb-2">Tidak ditemukan data sasaran yang sesuai dengan kriteria pencarian.</p>
                                                <a href="{{ route('allocations.index', ['tab' => 'mandiri', 'asn_id' => $selectedAsn->id ?? '']) }}" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                                                    <i class="bi bi-arrow-counterclockwise me-1"></i> Kembalikan ke Rekomendasi Terdekat
                                                </a>
                                            @else
                                                <i class="bi bi-check-circle fs-1 text-success d-block mb-2"></i>
                                                Tidak ada sasaran baru yang belum teralokasi di sekitar wilayah domisili ini.
                                            @endif
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($recommendations instanceof \Illuminate\Pagination\LengthAwarePaginator && $recommendations->hasPages())
                        <div class="mt-4 pt-2 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <small class="text-muted">
                                Menampilkan <strong>{{ number_format($recommendations->firstItem() ?? 0) }}</strong> - <strong>{{ number_format($recommendations->lastItem() ?? 0) }}</strong> dari <strong>{{ number_format($recommendations->total()) }}</strong> calon sasaran
                            </small>
                            <div>
                                {{ $recommendations->links() }}
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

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
                <input type="hidden" name="asn_profile_id" value="{{ $selectedAsn->id ?? '' }}">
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

                    <!-- Shortcut Pilihan Cepat Durasi (Sesuai SE) -->
                    <div class="mt-3">
                        <label class="form-label small text-muted mb-1 d-block">Pilihan Cepat Durasi Pendampingan (SE):</label>
                        <div class="btn-group btn-group-sm w-100" role="group">
                            <button type="button" id="btnQuick56" class="btn btn-outline-secondary" onclick="setQuickAssignDays(56)">56 Hari (Balita)</button>
                            <button type="button" id="btnQuick90" class="btn btn-outline-secondary active" onclick="setQuickAssignDays(90)">90 Hari (Bumil KEK)</button>
                            <button type="button" id="btnQuick6m" class="btn btn-outline-secondary" onclick="setQuickAssignDuration(6)">6 Bulan</button>
                        </div>
                        <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">*Standar SE: 56 hari untuk Balita Gizi Kurang dan 90 hari untuk Ibu Hamil KEK.</small>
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

<!-- Modal Ganti / Batalkan Sasaran -->
<div class="modal fade" id="modalReleaseTarget" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-arrow-left-right me-2"></i>Ganti / Batalkan Sasaran</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="releaseTargetForm" method="POST" action="">
                @csrf
                <div class="modal-body p-4">
                    <div class="alert alert-light border mb-3">
                        <div class="small text-muted">Sasaran Aktif:</div>
                        <div class="fw-bold text-dark" id="releaseTargetName">-</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Pilih Tindakan <span class="text-danger">*</span></label>
                        <select name="action_mode" class="form-select" required>
                            <option value="replace">Ganti Sasaran (Lepas sasaran lama &amp; pilih sasaran baru)</option>
                            <option value="cancel">Batalkan Sasaran (Lepas sasaran agar bisa dipilih ASN lain)</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Alasan <span class="text-danger">*</span></label>
                        <select name="reason" class="form-select" required>
                            <option value="Jarak domisili terlalu jauh">Jarak domisili terlalu jauh</option>
                            <option value="Sasaran pindah domisili / tidak ditemukan">Sasaran pindah domisili / tidak ditemukan</option>
                            <option value="Duplikasi data sasaran">Duplikasi data sasaran</option>
                            <option value="Penyesuaian beban pendampingan">Penyesuaian beban pendampingan</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-bold">Catatan Tambahan</label>
                        <textarea name="notes" rows="2" class="form-control" placeholder="Keterangan singkat (opsional)..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 px-4 pb-4">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger rounded-pill px-4 fw-bold">
                        <i class="bi bi-check-circle me-1"></i> Konfirmasi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const triggerTabList = [].slice.call(document.querySelectorAll('#alokasiTab button'));
        triggerTabList.forEach(function (triggerEl) {
            triggerEl.addEventListener('shown.bs.tab', function (event) {
                const targetId = event.target.getAttribute('data-bs-target');
                let tabName = 'assigned';
                if (targetId === '#content-belum-memilih') tabName = 'unassigned';
                if (targetId === '#content-pilih-mandiri') tabName = 'mandiri';
                
                const url = new URL(window.location);
                url.searchParams.set('tab', tabName);
                window.history.replaceState({}, '', url);
            });
        });

        // Event listener modal alokasi sasaran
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
                    const tType = this.getAttribute('data-target-type') || '';
                    setQuickAssignDays(tType === 'child' ? 56 : 90);

                    assignModal.show();
                });
            });
        }

        // Cascading filter wilayah (Kabupaten/Kota -> Kecamatan -> Kelurahan/Desa)
        const distSel = document.getElementById('filter_district_select');
        const subSel = document.getElementById('filter_sub_district_select');
        const vilSel = document.getElementById('filter_village_select');

        function loadFilterVillages(subId, preselectVil) {
            if (!vilSel) return;
            vilSel.innerHTML = '<option value="">-- Semua Kelurahan / Desa --</option>';
            if (!subId) return;
            fetch(`/api/wilayah/desa/${subId}`)
                .then(r => r.json())
                .then(items => {
                    items.forEach(item => {
                        const opt = document.createElement('option');
                        opt.value = item.id;
                        opt.textContent = item.name;
                        if (preselectVil && (String(preselectVil) === String(item.id) || String(preselectVil).toLowerCase() === item.name.toLowerCase())) {
                            opt.selected = true;
                        }
                        vilSel.appendChild(opt);
                    });
                });
        }

        function loadFilterSubDistricts(distId, preselectSub, preselectVil) {
            if (!subSel) return;
            subSel.innerHTML = '<option value="">-- Semua Kecamatan --</option>';
            if (vilSel) vilSel.innerHTML = '<option value="">-- Semua Kelurahan / Desa --</option>';
            if (!distId) return;
            fetch(`/api/wilayah/kecamatan/${distId}`)
                .then(r => r.json())
                .then(items => {
                    let matchedSubId = '';
                    items.forEach(item => {
                        const opt = document.createElement('option');
                        opt.value = item.id;
                        opt.textContent = item.name;
                        if (preselectSub && (String(preselectSub) === String(item.id) || String(preselectSub).toLowerCase() === item.name.toLowerCase())) {
                            opt.selected = true;
                            matchedSubId = item.id;
                        }
                        subSel.appendChild(opt);
                    });
                    if (matchedSubId) {
                        loadFilterVillages(matchedSubId, preselectVil);
                    }
                });
        }

        if (distSel && subSel && vilSel) {
            const initSub = subSel.getAttribute('data-selected') || '';
            const initVil = vilSel.getAttribute('data-selected') || '';
            if (distSel.value) {
                loadFilterSubDistricts(distSel.value, initSub, initVil);
            }
            distSel.addEventListener('change', function () {
                loadFilterSubDistricts(this.value, '', '');
            });
            subSel.addEventListener('change', function () {
                loadFilterVillages(this.value, '');
            });
        }

        // Modal Ganti / Batalkan Sasaran
        const releaseModalEl = document.getElementById('modalReleaseTarget');
        if (releaseModalEl) {
            const releaseModal = new bootstrap.Modal(releaseModalEl);
            const releaseForm = document.getElementById('releaseTargetForm');
            const releaseTargetName = document.getElementById('releaseTargetName');
            document.querySelectorAll('.btn-open-release-modal').forEach(function(btn) {
                btn.addEventListener('click', function () {
                    releaseForm.action = this.getAttribute('data-release-url');
                    releaseTargetName.textContent = this.getAttribute('data-target-name') || 'Sasaran';
                    releaseModal.show();
                });
            });
        }
    });

    function updateQuickDurationActive(activeId) {
        ['btnQuick56', 'btnQuick90', 'btnQuick6m'].forEach(function (id) {
            const btn = document.getElementById(id);
            if (!btn) return;
            if (id === activeId) {
                btn.classList.add('active');
            } else {
                btn.classList.remove('active');
            }
        });
    }

    function setQuickAssignDays(days) {
        const startInput = document.getElementById('assign_start_date');
        const endInput = document.getElementById('assign_end_date');
        if (!startInput || !endInput) return;

        let startDate = startInput.value ? new Date(startInput.value) : new Date();
        let endDate = new Date(startDate);
        endDate.setDate(endDate.getDate() + parseInt(days));

        const yyyy = endDate.getFullYear();
        const mm = String(endDate.getMonth() + 1).padStart(2, '0');
        const dd = String(endDate.getDate()).padStart(2, '0');
        endInput.value = `${yyyy}-${mm}-${dd}`;

        if (parseInt(days) === 56) {
            updateQuickDurationActive('btnQuick56');
        } else if (parseInt(days) === 90) {
            updateQuickDurationActive('btnQuick90');
        } else {
            updateQuickDurationActive('');
        }
    }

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

        updateQuickDurationActive(parseInt(months) === 6 ? 'btnQuick6m' : '');
    }
</script>
@endpush
