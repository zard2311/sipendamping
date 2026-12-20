@extends('layouts.app')

@section('title', 'Dashboard Puskesmas - SIPENDAMPING')

@section('content')
<!-- Header & Keterangan Wilayah Kerja -->
<div class="mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <span class="badge bg-success bg-opacity-10 text-success px-3 py-1 rounded-pill fw-bold">
                <i class="bi bi-hospital me-1"></i> Faskes Pembina Wilayah Kerja
            </span>
            <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-1 rounded-pill fw-semibold">
                {{ $subDistrict ? 'Kecamatan ' . $subDistrict->name : 'Semua Wilayah' }}
            </span>
        </div>
        <h3 class="fw-bold brand-font text-dark m-0">
            {{ $puskesmasName }}
        </h3>
        <p class="text-muted small m-0">
            Wilayah Binaan: <strong>{{ $subDistrict ? 'Kec. ' . $subDistrict->name . ', ' : '' }}{{ $district ? $district->name : 'Jawa Barat' }}</strong> &bull; Monitoring Khusus Sasaran Stunting Wilayah Kerja
        </p>
    </div>

    <div class="d-flex gap-2">
        <a href="{{ route('targets.index') }}" class="btn btn-primary rounded-pill px-3 btn-sm fw-semibold shadow-sm">
            <i class="bi bi-people-fill me-1"></i> Buka Sasaran Wilayah Kerja
        </a>
        <a href="{{ route('interventions.index') }}" class="btn btn-outline-success rounded-pill px-3 btn-sm fw-semibold">
            <i class="bi bi-egg-fried me-1"></i> Rekap PMT & Telur
        </a>
    </div>
</div>

<!-- Banner Privasi & Akses Wilayah -->
<div class="alert alert-success d-flex align-items-center mb-4 border-0 shadow-sm rounded-4 p-3" style="background: linear-gradient(135deg, #0b4f3a 0%, #00875a 100%); color: #ffffff;">
    <div class="bg-white bg-opacity-25 p-2 rounded-circle me-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px;">
        <i class="bi bi-shield-check text-warning fs-4"></i>
    </div>
    <div class="flex-grow-1">
        <div class="fw-bold fs-6">Kewenangan Akses Terbatas Wilayah Kerja</div>
        <div class="small text-white-50">
            Akun Puskesmas ini hanya berhak melihat, memantau, dan memvalidasi sasaran balita serta ibu hamil yang berdomisili di dalam wilayah kerja <strong>{{ $user->wilayah_kerja_name }}</strong>.
        </div>
    </div>
</div>

<!-- 4 Kotak KPI Utama Wilayah Puskesmas -->
<div class="row g-3 mb-4">
    <div class="col-md-3 col-6">
        <div class="card card-custom p-3 border-0 shadow-sm border-start border-4 border-primary">
            <div class="text-muted small fw-semibold">Total Sasaran Wilayah</div>
            <div class="fs-4 fw-bold text-dark mt-1">{{ number_format($totalSasaran) }} <small class="fs-6 text-muted">Jiwa</small></div>
            <div class="small text-muted mt-1">
                <span class="badge bg-primary bg-opacity-10 text-primary">👶 {{ number_format($totalChildren) }} Balita</span>
                <span class="badge bg-warning bg-opacity-10 text-dark">🤰 {{ number_format($totalPregnantMothers) }} Bumil</span>
            </div>
        </div>
    </div>

    <div class="col-md-3 col-6">
        <div class="card card-custom p-3 border-0 shadow-sm border-start border-4 border-success">
            <div class="text-muted small fw-semibold">Sudah Didampingi ASN</div>
            <div class="fs-4 fw-bold text-success mt-1">{{ number_format($totalAssigned) }} <small class="fs-6 text-muted">Jiwa</small></div>
            <div class="small text-muted mt-1 d-flex align-items-center gap-1">
                <span>Cakupan: <strong>{{ $coverageRate }}%</strong></span>
                <div class="progress flex-grow-1" style="height: 5px;">
                    <div class="progress-bar bg-success" style="width: {{ $coverageRate }}%;"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3 col-6">
        <div class="card card-custom p-3 border-0 shadow-sm border-start border-4 border-warning">
            <div class="text-muted small fw-semibold">PMT & Telur Diterima</div>
            <div class="fs-4 fw-bold text-dark mt-1">{{ number_format($totalEggsGiven) }} <small class="fs-6 text-muted">Butir</small></div>
            <div class="small text-muted mt-1">
                Penyaluran dari <strong>ASN Pemprov</strong>
            </div>
        </div>
    </div>

    <div class="col-md-3 col-6">
        <div class="card card-custom p-3 border-0 shadow-sm border-start border-4 border-info">
            <div class="text-muted small fw-semibold">Evaluasi Daftar Tilik</div>
            <div class="fs-4 fw-bold text-dark mt-1">{{ number_format($totalChecklists) }} <small class="fs-6 text-muted">Form</small></div>
            <div class="small text-info mt-1">
                <i class="bi bi-clipboard2-check me-1"></i> Terisi oleh Pendamping
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Kolom Kiri: Balita Gizi Kurang di Wilayah Kerja -->
    <div class="col-lg-6">
        <div class="card card-custom p-4 shadow-sm border-0 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h5 class="fw-bold brand-font text-dark m-0">
                        👶 Balita Sasaran di Wilayah Kerja
                    </h5>
                    <small class="text-muted">Total: {{ number_format($totalChildren) }} Balita Gizi Kurang</small>
                </div>
                <a href="{{ route('targets.index', ['tab' => 'gizi_kurang']) }}" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                    Lihat Semua <i class="bi bi-arrow-right"></i>
                </a>
            </div>

            <div class="d-flex flex-column gap-2">
                @forelse($highRiskChildren as $child)
                    <div class="p-3 border rounded-3 bg-light bg-opacity-50 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-bold text-dark">{{ $child->member->name }}</div>
                            <small class="text-muted">
                                Orang Tua: {{ $child->member->family->head_of_family_name ?? '-' }} &bull; Desa: {{ $child->member->family->village->name ?? '-' }}
                            </small>
                        </div>
                        <span class="badge bg-danger bg-opacity-10 text-danger px-2 py-1">
                            {{ str_replace('_', ' ', strtoupper($child->latest_underweight_status ?? 'Gizi Kurang')) }}
                        </span>
                    </div>
                @empty
                    <div class="text-center py-4 text-muted small">
                        Tidak ada data balita gizi kurang di wilayah ini.
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Kolom Kanan: Ibu Hamil KEK di Wilayah Kerja -->
    <div class="col-lg-6">
        <div class="card card-custom p-4 shadow-sm border-0 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h5 class="fw-bold brand-font text-dark m-0">
                        🤰 Ibu Hamil KEK di Wilayah Kerja
                    </h5>
                    <small class="text-muted">Total: {{ number_format($totalPregnantMothers) }} Ibu Hamil KEK</small>
                </div>
                <a href="{{ route('targets.index', ['tab' => 'bumil_kek']) }}" class="btn btn-outline-warning text-dark btn-sm rounded-pill px-3">
                    Lihat Semua <i class="bi bi-arrow-right"></i>
                </a>
            </div>

            <div class="d-flex flex-column gap-2">
                @forelse($kekMothers as $bumil)
                    <div class="p-3 border rounded-3 bg-light bg-opacity-50 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-bold text-dark">{{ $bumil->member->name }}</div>
                            <small class="text-muted">
                                LiLA: <strong>{{ $bumil->initial_lila }} cm</strong> &bull; Suami: {{ $bumil->member->family->head_of_family_name ?? '-' }} &bull; Desa: {{ $bumil->member->family->village->name ?? '-' }}
                            </small>
                        </div>
                        <span class="badge bg-warning bg-opacity-25 text-dark px-2 py-1">
                            Bumil KEK
                        </span>
                    </div>
                @empty
                    <div class="text-center py-4 text-muted small">
                        Tidak ada data ibu hamil KEK di wilayah ini.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<!-- Tabel Penugasan ASN Pemprov di Wilayah Puskesmas Ini -->
<div class="card card-custom p-4 shadow-sm border-0 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold brand-font text-dark m-0">
                <i class="bi bi-person-check-fill text-primary me-2"></i> Kolaborasi Pendamping ASN di Wilayah Puskesmas
            </h5>
            <small class="text-muted">Daftar pegawai ASN Pemerintah Provinsi Jawa Barat yang aktif mendampingi keluarga sasaran di wilayah kerja ini</small>
        </div>
        <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-2 rounded-pill fw-semibold">
            {{ $activeAssignments->total() }} Pendampingan Aktif
        </span>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr class="small text-uppercase text-muted">
                    <th style="width: 5%;" class="text-center">No</th>
                    <th style="width: 30%;">Pegawai ASN Pendamping</th>
                    <th style="width: 30%;">Keluarga & Sasaran Binaan</th>
                    <th style="width: 15%;" class="text-center">Telur Diberikan</th>
                    <th style="width: 20%;" class="text-center">Status Pemantauan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($activeAssignments as $idx => $asgn)
                    <tr>
                        <td class="text-center small">{{ $activeAssignments->firstItem() + $idx }}</td>
                        <td>
                            <strong class="text-dark d-block">{{ $asgn->asnProfile->name ?? '-' }}</strong>
                            <small class="text-muted">NIP: {{ $asgn->asnProfile->nip ?? '-' }}</small>
                            <span class="badge bg-light text-dark border d-block mt-1 text-truncate" style="max-width: 260px;">
                                {{ $asgn->asnProfile->opd->name ?? 'OPD Pemprov' }}
                            </span>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $asgn->family->head_of_family_name ?? '-' }}</div>
                            <small class="text-muted d-block">
                                <i class="bi bi-geo-alt text-danger"></i> Desa: {{ $asgn->family->village->name ?? '-' }}
                            </small>
                            <div class="mt-1">
                                @foreach($asgn->items as $item)
                                    @if($item->child)
                                        <span class="badge bg-primary bg-opacity-10 text-primary me-1">👶 {{ $item->child->member->name }}</span>
                                    @elseif($item->pregnantMother)
                                        <span class="badge bg-warning bg-opacity-10 text-dark me-1">🤰 {{ $item->pregnantMother->member->name }}</span>
                                    @endif
                                @endforeach
                            </div>
                        </td>
                        <td class="text-center">
                            <span class="badge bg-warning bg-opacity-25 text-dark fw-bold px-3 py-2">
                                🥚 {{ $asgn->eggDistributions->sum('quantity_given') }} Butir
                            </span>
                        </td>
                        <td class="text-center">
                            @if($asgn->checklistAssessments->count() > 0)
                                <span class="badge bg-success bg-opacity-10 text-success px-3 py-2 fw-semibold">
                                    <i class="bi bi-check2-circle me-1"></i> Tilik Terisi ({{ $asgn->checklistAssessments->count() }})
                                </span>
                            @else
                                <span class="badge bg-secondary bg-opacity-10 text-muted px-3 py-2">
                                    Belum Ada Tilik
                                </span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center py-5 text-muted">
                            Belum ada penugasan ASN aktif di wilayah kerja ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $activeAssignments->links() }}
    </div>
</div>
@endsection
