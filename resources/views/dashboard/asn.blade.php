@extends('layouts.app')

@section('title', 'Dashboard ASN - Pendampingan Saya')

@section('content')
<div class="mb-4 d-flex justify-content-between align-items-center">
    <div>
        <h3 class="fw-bold brand-font text-dark m-0">Pendampingan Saya</h3>
        <p class="text-muted small m-0">ASN: <strong>{{ $asn->name }}</strong> (NIP: {{ $asn->nip }}) | Kuota Jabatan: <strong>{{ $asn->quota_target }} Sasaran</strong></p>
    </div>
    <div>
        <span class="badge bg-success px-3 py-2 fs-6 rounded-pill">
            <i class="bi bi-shield-check me-1"></i> Status Aktif
        </span>
    </div>
</div>

<!-- KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3 col-6">
        <div class="card card-custom p-3 border-start border-4 border-success">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-semibold">Keluarga Dampingan</div>
                    <div class="fs-3 fw-bold text-dark mt-1">{{ $totalFamilies }} <small class="text-muted fs-6">/ {{ $asn->quota_target }}</small></div>
                </div>
                <div class="p-3 bg-success bg-opacity-10 text-success rounded-circle">
                    <i class="bi bi-people fs-4"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3 col-6">
        <div class="card card-custom p-3 border-start border-4 border-primary">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-semibold">Anak Dampingan</div>
                    <div class="fs-3 fw-bold text-dark mt-1">{{ $totalChildren }}</div>
                </div>
                <div class="p-3 bg-primary bg-opacity-10 text-primary rounded-circle">
                    <i class="bi bi-emoji-smile fs-4"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3 col-6">
        <div class="card card-custom p-3 border-start border-4 border-warning">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-semibold">Ibu Hamil KEK/Anemia</div>
                    <div class="fs-3 fw-bold text-dark mt-1">{{ $totalPregnantMothers }}</div>
                </div>
                <div class="p-3 bg-warning bg-opacity-10 text-warning rounded-circle">
                    <i class="bi bi-heart-pulse fs-4"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3 col-6">
        <div class="card card-custom p-3 border-start border-4 border-info">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-semibold">Kunjungan Terlaksana</div>
                    <div class="fs-3 fw-bold text-dark mt-1">{{ $totalVisits }} <small class="text-muted fs-6">kunjungan</small></div>
                </div>
                <div class="p-3 bg-info bg-opacity-10 text-info rounded-circle">
                    <i class="bi bi-house-check-fill fs-4"></i>
                </div>
            </div>
        </div>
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
                        <div class="bg-white rounded-3 p-3 border border-warning-subtle shadow-sm h-100 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-start mb-1">
                                    <strong class="text-dark">{{ $defAssign->family->head_of_family_name }}</strong>
                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle rounded-pill">
                                        ⚠️ Kurang {{ $defStatus['deficit'] }} Butir
                                    </span>
                                </div>
                                <div class="text-muted small mb-2">
                                    @foreach($defAssign->items as $it)
                                        @if($it->target_type === 'child' && $it->child)
                                            <span>👶 Balita: <strong>{{ $it->child->member->name }}</strong></span>
                                        @elseif($it->target_type === 'pregnant_mother' && $it->pregnantMother)
                                            <span>🤰 Bumil: <strong>{{ $it->pregnantMother->member->name }}</strong></span>
                                        @endif
                                    @endforeach
                                </div>
                                <div class="p-2 bg-light rounded-2 mb-2" style="font-size: 0.8rem;">
                                    <div class="d-flex justify-content-between text-secondary mb-1">
                                        <span>Waktu Pendampingan Berjalan:</span>
                                        <span class="fw-semibold text-dark">{{ $defStatus['days_elapsed'] }} Hari</span>
                                    </div>
                                    <div class="d-flex justify-content-between text-secondary mb-1">
                                        <span>Seharusnya Diterima (2 butir/hari):</span>
                                        <span class="fw-semibold text-dark">{{ $defStatus['expected_eggs'] }} Butir</span>
                                    </div>
                                    <div class="d-flex justify-content-between text-secondary">
                                        <span>Realisasi Diberikan:</span>
                                        <span class="fw-semibold text-success">{{ $defStatus['actual_eggs'] }} Butir</span>
                                    </div>
                                </div>
                            </div>
                            <div class="text-end mt-1">
                                <button type="button" class="btn btn-sm btn-warning text-dark fw-bold rounded-pill px-3 py-1 btn-row-telur shadow-sm"
                                        data-assignment-id="{{ $defAssign->id }}"
                                        data-target-type="{{ $remType }}"
                                        data-target-id="{{ $remId }}"
                                        data-target-name="{{ $remName }}"
                                        data-select-val="{{ $remSelectVal }}"
                                        data-bs-toggle="modal" data-bs-target="#modalTelur">
                                    <i class="bi bi-egg-fried me-1"></i> Catat Telur Sekarang
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endif

<!-- Egg Monitoring Progress -->
<div class="row g-4 mb-4">
    <div class="col-12">
        <div class="card card-custom p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold m-0 brand-font text-dark"><i class="bi bi-egg-fried text-warning me-2"></i> Program Pemenuhan Telur (Bulan Ini)</h5>
                <span class="badge {{ $eggComplianceRate >= 90 ? 'badge-normal' : ($eggComplianceRate >= 70 ? 'badge-warning-custom' : 'badge-danger-custom') }} px-3 py-2 rounded-pill">
                    Kepatuhan: {{ $eggComplianceRate }}% ({{ $eggComplianceRate >= 90 ? 'Baik' : ($eggComplianceRate >= 70 ? 'Perlu Perhatian' : 'Rendah') }})
                </span>
            </div>

            <div class="row text-center mb-3">
                <div class="col-4 border-end">
                    <small class="text-muted">Target Bulanan</small>
                    <h4 class="fw-bold text-dark mt-1">{{ $eggTarget }} <small class="fs-6 text-muted">butir</small></h4>
                </div>
                <div class="col-4 border-end">
                    <small class="text-muted">Realisasi Tercatat</small>
                    <h4 class="fw-bold text-success mt-1">{{ $eggRealization }} <small class="fs-6 text-muted">butir</small></h4>
                </div>
                <div class="col-4">
                    <small class="text-muted">Sisa Target</small>
                    <h4 class="fw-bold text-secondary mt-1">{{ max(0, $eggTarget - $eggRealization) }} <small class="fs-6 text-muted">butir</small></h4>
                </div>
            </div>

            <div class="progress" style="height: 12px; border-radius: 6px;">
                <div class="progress-bar {{ $eggComplianceRate >= 90 ? 'bg-success' : ($eggComplianceRate >= 70 ? 'bg-warning' : 'bg-danger') }}" 
                     role="progressbar" 
                     style="width: {{ min(100, $eggComplianceRate) }}%;" 
                     aria-valuenow="{{ $eggComplianceRate }}" 
                     aria-valuemin="0" 
                     aria-valuemax="100"></div>
            </div>
            <small class="text-muted mt-2 d-block">*Formula perhitungan otomatis: {{ $totalChildren + $totalPregnantMothers }} sasaran ({{ $totalChildren }} balita, {{ $totalPregnantMothers }} bumil) × 2 butir × {{ \Carbon\Carbon::now()->daysInMonth }} hari.</small>
        </div>
    </div>
</div>

@include('dashboard.partials.active-targets-table', [
    'activeAssignments' => $activeAssignments,
    'asn' => $asn
])
@endsection
