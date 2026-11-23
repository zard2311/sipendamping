@extends('layouts.app')

@section('title', 'Dashboard Petugas Kesehatan - SIPENDAMPING')

@section('content')
<div class="mb-4">
    <h3 class="fw-bold brand-font text-dark m-0">Dashboard Pelayanan & Validasi Medis</h3>
    <p class="text-muted small m-0">Triase Kasus Risiko Tinggi, Pemantauan Bumil KEK/Anemia, dan Rekomendasi Klinis</p>
</div>

<div class="row g-4 mb-4">
    <!-- Balita Risiko Tinggi -->
    <div class="col-lg-6">
        <div class="card card-custom p-4 h-100">
            <h5 class="fw-bold brand-font text-danger mb-3"><i class="bi bi-person-fill-exclamation me-2"></i> Balita Risiko Tinggi (Stunting / Gizi Buruk)</h5>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Nama Balita</th>
                            <th>Usia</th>
                            <th>Status Antropometri</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($highRiskChildren as $child)
                            <tr>
                                <td>
                                    <div class="fw-bold">{{ $child->member->name }}</div>
                                    <small class="text-muted">Desa: {{ $child->member->family->village->name ?? '-' }}</small>
                                </td>
                                <td>{{ $child->age_in_months }} bln</td>
                                <td>
                                    <span class="badge badge-danger-custom">{{ str_replace('_', ' ', $child->latest_stunting_status) }}</span>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary py-0 px-2">Evaluasi</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-3">Tidak ada balita risiko tinggi</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Bumil KEK & Anemia -->
    <div class="col-lg-6">
        <div class="card card-custom p-4 h-100">
            <h5 class="fw-bold brand-font text-warning text-dark mb-3"><i class="bi bi-heart-pulse-fill me-2 text-warning"></i> Ibu Hamil KEK & Anemia</h5>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Nama Ibu Hamil</th>
                            <th>Usia Hamil</th>
                            <th>LiLA / Hb</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($kekMothers as $mother)
                            <tr>
                                <td>
                                    <div class="fw-bold">{{ $mother->member->name }}</div>
                                    <small class="text-muted">Desa: {{ $mother->member->family->village->name ?? '-' }}</small>
                                </td>
                                <td>{{ $mother->gestational_age_weeks_init }} mg</td>
                                <td>
                                    <span class="badge badge-warning-custom">LiLA: {{ $mother->initial_lila }} cm</span>
                                    <span class="badge badge-danger-custom">Hb: {{ $mother->initial_hb }} g/dL</span>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-outline-success py-0 px-2">Validasi</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-3">Tidak ada ibu hamil KEK</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
