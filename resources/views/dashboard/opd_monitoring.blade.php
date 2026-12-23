@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h3 class="fw-bold text-dark m-0"><i class="bi bi-diagram-3-fill text-primary me-2"></i>Pemantauan Capaian Perangkat Daerah (OPD)</h3>
            <p class="text-muted m-0">Rekapitulasi dan peringkat partisipasi ASN, kuota pendampingan, serta realisasi distribusi telur seluruh OPD Pemprov Jawa Barat.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <div class="dropdown">
                <button class="btn btn-primary btn-sm rounded-pill px-3 py-2 fw-semibold dropdown-toggle shadow-sm" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-download me-1"></i> Rekap Sudah Memilih
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 small">
                    <li><a class="dropdown-item" href="{{ route('opd.asn.export', ['type' => 'assigned', 'format' => 'excel']) }}"><i class="bi bi-file-earmark-excel-fill text-success me-2"></i> Semua OPD — Excel (.xlsx)</a></li>
                    <li><a class="dropdown-item" href="{{ route('opd.asn.export', ['type' => 'assigned', 'format' => 'pdf']) }}"><i class="bi bi-file-earmark-pdf-fill text-danger me-2"></i> Semua OPD — PDF (.pdf)</a></li>
                </ul>
            </div>
            <div class="dropdown">
                <button class="btn btn-outline-danger btn-sm rounded-pill px-3 py-2 fw-semibold dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-person-x me-1"></i> Rekap Belum Memilih
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 small">
                    <li><a class="dropdown-item" href="{{ route('opd.asn.export', ['type' => 'unassigned', 'format' => 'excel']) }}"><i class="bi bi-file-earmark-excel-fill text-success me-2"></i> Semua OPD — Excel (.xlsx)</a></li>
                    <li><a class="dropdown-item" href="{{ route('opd.asn.export', ['type' => 'unassigned', 'format' => 'pdf']) }}"><i class="bi bi-file-earmark-pdf-fill text-danger me-2"></i> Semua OPD — PDF (.pdf)</a></li>
                </ul>
            </div>
            <a href="{{ route('opd.monitoring.export', request()->query()) }}" class="btn btn-success btn-sm rounded-pill px-3 py-2 fw-semibold shadow-sm">
                <i class="bi bi-filetype-csv me-1"></i> Ekspor Ringkasan OPD
            </a>
        </div>
    </div>

    <!-- 6 KPI Global -->
    <div class="row g-3 mb-4">
        <div class="col-md-4 col-xl-2">
            <div class="card card-custom border-0 shadow-sm p-3 h-100">
                <div class="text-muted small fw-semibold">Total OPD</div>
                <div class="fs-3 fw-bold text-dark mt-1">{{ number_format($kpis['total_opd']) }}</div>
                <small class="text-muted">Perangkat Daerah</small>
            </div>
        </div>
        <div class="col-md-4 col-xl-2">
            <div class="card card-custom border-0 shadow-sm p-3 h-100">
                <div class="text-muted small fw-semibold">OPD Optimal (&ge;80%)</div>
                <div class="fs-3 fw-bold text-success mt-1">{{ number_format($kpis['opd_optimal']) }}</div>
                <small class="text-muted">Partisipasi tinggi</small>
            </div>
        </div>
        <div class="col-md-4 col-xl-2">
            <div class="card card-custom border-0 shadow-sm p-3 h-100">
                <div class="text-muted small fw-semibold">Total ASN Terdaftar</div>
                <div class="fs-3 fw-bold text-primary mt-1">{{ number_format($kpis['total_asn']) }}</div>
                <small class="text-muted">Seluruh OPD</small>
            </div>
        </div>
        <div class="col-md-4 col-xl-2">
            <div class="card card-custom border-0 shadow-sm p-3 h-100">
                <div class="text-muted small fw-semibold">ASN Aktif Mendampingi</div>
                <div class="fs-3 fw-bold text-info mt-1">{{ number_format($kpis['active_asn']) }}</div>
                <small class="text-muted">Sudah memilih sasaran</small>
            </div>
        </div>
        <div class="col-md-4 col-xl-2">
            <div class="card card-custom border-0 shadow-sm p-3 h-100">
                <div class="text-muted small fw-semibold">Total Sasaran Aktif</div>
                <div class="fs-3 fw-bold text-warning mt-1">{{ number_format($kpis['total_targets']) }}</div>
                <small class="text-muted">Balita &amp; Bumil</small>
            </div>
        </div>
        <div class="col-md-4 col-xl-2">
            <div class="card card-custom border-0 shadow-sm p-3 h-100">
                <div class="text-muted small fw-semibold">Realisasi Telur</div>
                <div class="fs-3 fw-bold text-danger mt-1">{{ number_format($kpis['total_egg_realization']) }}</div>
                <small class="text-muted">Butir bulan berjalan</small>
            </div>
        </div>
    </div>

    <!-- Grafik -->
    <div class="row g-4 mb-4">
        <div class="col-lg-4">
            <div class="card card-custom border-0 shadow-sm p-4 h-100">
                <h6 class="fw-bold text-dark mb-3"><i class="bi bi-pie-chart-fill text-primary me-2"></i>Distribusi Status OPD</h6>
                <div style="height: 240px;">
                    <canvas id="opdStatusChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card card-custom border-0 shadow-sm p-4 h-100">
                <h6 class="fw-bold text-dark mb-3"><i class="bi bi-bar-chart-fill text-success me-2"></i>Top 10 Partisipasi OPD (%)</h6>
                <div style="height: 240px;">
                    <canvas id="topOpdChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter -->
    <div class="card card-custom border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <form method="GET" action="{{ route('opd.monitoring.index') }}" class="row g-3">
                <div class="col-md-6">
                    <input type="text" name="search" class="form-control bg-light border-0" placeholder="Cari Nama atau Kode OPD..." value="{{ $search }}">
                </div>
                <div class="col-md-4">
                    <select name="status" class="form-select bg-light border-0">
                        <option value="">-- Semua Status --</option>
                        <option value="optimal" {{ $statusFilter === 'optimal' ? 'selected' : '' }}>Optimal (&ge; 80%)</option>
                        <option value="berjalan" {{ $statusFilter === 'berjalan' ? 'selected' : '' }}>Berjalan (1% - 79%)</option>
                        <option value="belum" {{ $statusFilter === 'belum' ? 'selected' : '' }}>Belum Ada Partisipasi</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary rounded-pill w-100"><i class="bi bi-filter me-1"></i> Filter</button>
                    @if($search || $statusFilter)
                        <a href="{{ route('opd.monitoring.index') }}" class="btn btn-outline-secondary rounded-pill"><i class="bi bi-arrow-counterclockwise"></i></a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Tabel OPD -->
    <div class="card card-custom border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-muted small text-uppercase">
                        <tr>
                            <th class="ps-4" style="width: 60px;">Rank</th>
                            <th>Perangkat Daerah (OPD)</th>
                            <th class="text-center">ASN Aktif / Total</th>
                            <th style="width: 170px;">Partisipasi</th>
                            <th class="text-center">Sasaran Aktif</th>
                            <th class="text-center">Telur (Butir)</th>
                            <th class="text-center pe-4">Rekap &amp; Download</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rows as $idx => $row)
                            <tr>
                                <td class="ps-4 fw-bold text-muted">#{{ $idx + 1 }}</td>
                                <td>
                                    <div class="fw-bold text-dark">{{ $row['name'] }}</div>
                                    @if(!empty($row['is_biro']))
                                        <span class="badge bg-info bg-opacity-10 text-info border border-info-subtle rounded-pill me-1" style="font-size: 0.68rem;">Biro</span>
                                        <small class="text-muted">{{ $row['parent_opd_name'] }}</small>
                                    @else
                                        <small class="text-muted">{{ $row['code'] }}</small>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="fw-bold text-dark">{{ number_format($row['active_asn']) }}</span> / {{ number_format($row['total_asn']) }}
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="progress flex-grow-1" style="height: 8px;">
                                            <div class="progress-bar {{ $row['participation_pct'] >= 80 ? 'bg-success' : ($row['participation_pct'] > 0 ? 'bg-warning' : 'bg-secondary') }}" style="width: {{ $row['participation_pct'] }}%"></div>
                                        </div>
                                        <small class="fw-bold">{{ $row['participation_pct'] }}%</small>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-1 rounded-pill">{{ number_format($row['total_targets']) }}</span>
                                </td>
                                <td class="text-center fw-semibold">{{ number_format($row['egg_realization']) }}</td>
                                <td class="text-center pe-4">
                                    <div class="d-inline-flex align-items-center gap-1">
                                        <a href="{{ route('admin.asn.index', ['opd' => $row['name']]) }}" class="btn btn-outline-primary btn-sm rounded-pill px-2.5">
                                            <i class="bi bi-box-arrow-up-right me-1"></i> ASN
                                        </a>
                                        <div class="dropdown">
                                            <button class="btn btn-outline-success btn-sm rounded-pill px-2.5 dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Unduh Rekap Pegawai OPD ini">
                                                <i class="bi bi-download"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 small">
                                                <li class="dropdown-header fw-bold text-success">Sudah Memilih + Sasaran</li>
                                                <li><a class="dropdown-item" href="{{ route('opd.asn.export', array_filter(['type' => 'assigned', 'format' => 'excel', 'opd_id' => $row['id'], 'unit_kerja_id' => $row['unit_kerja_id'] ?? null])) }}"><i class="bi bi-file-earmark-excel-fill text-success me-2"></i> Excel (.xlsx)</a></li>
                                                <li><a class="dropdown-item" href="{{ route('opd.asn.export', array_filter(['type' => 'assigned', 'format' => 'pdf', 'opd_id' => $row['id'], 'unit_kerja_id' => $row['unit_kerja_id'] ?? null])) }}"><i class="bi bi-file-earmark-pdf-fill text-danger me-2"></i> PDF (.pdf)</a></li>
                                                <li><hr class="dropdown-divider"></li>
                                                <li class="dropdown-header fw-bold text-danger">Belum Memilih Sasaran</li>
                                                <li><a class="dropdown-item" href="{{ route('opd.asn.export', array_filter(['type' => 'unassigned', 'format' => 'excel', 'opd_id' => $row['id'], 'unit_kerja_id' => $row['unit_kerja_id'] ?? null])) }}"><i class="bi bi-file-earmark-excel-fill text-success me-2"></i> Excel (.xlsx)</a></li>
                                                <li><a class="dropdown-item" href="{{ route('opd.asn.export', array_filter(['type' => 'unassigned', 'format' => 'pdf', 'opd_id' => $row['id'], 'unit_kerja_id' => $row['unit_kerja_id'] ?? null])) }}"><i class="bi bi-file-earmark-pdf-fill text-danger me-2"></i> PDF (.pdf)</a></li>
                                            </ul>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">Tidak ada data OPD sesuai filter.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    new Chart(document.getElementById('opdStatusChart'), {
        type: 'doughnut',
        data: {
            labels: ['Optimal (>=80%)', 'Berjalan', 'Belum Ada'],
            datasets: [{
                data: [{{ $statusChart['optimal'] }}, {{ $statusChart['berjalan'] }}, {{ $statusChart['belum'] }}],
                backgroundColor: ['#198754', '#ffc107', '#6c757d']
            }]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });

    new Chart(document.getElementById('topOpdChart'), {
        type: 'bar',
        data: {
            labels: {!! json_encode($top10Opd->pluck('name')->map(fn($n) => \Illuminate\Support\Str::limit($n, 22))->values()) !!},
            datasets: [{
                label: 'Partisipasi (%)',
                data: {!! json_encode($top10Opd->pluck('participation_pct')->values()) !!},
                backgroundColor: '#198754',
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: { y: { beginAtZero: true, max: 100 } }
        }
    });
});
</script>
@endpush
@endsection
