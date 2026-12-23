@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h3 class="fw-bold text-dark m-0"><i class="bi bi-building-check text-success me-2"></i>Pemantauan Seluruh JPT Pemprov Jawa Barat</h3>
            <p class="text-muted m-0">Monitoring progres pendampingan pejabat Pimpinan Tinggi Pratama (JPT), kepatuhan distribusi telur, dan partisipasi ASN per OPD.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('jpt.monitoring.export', request()->query()) }}" class="btn btn-success rounded-pill px-4 fw-semibold shadow-sm">
                <i class="bi bi-filetype-csv me-1"></i> Ekspor CSV
            </a>
        </div>
    </div>

    <!-- 6 KPI Eksekutif -->
    <div class="row g-3 mb-4">
        <div class="col-md-4 col-xl-2">
            <div class="card card-custom border-0 shadow-sm p-3 h-100">
                <div class="text-muted small fw-semibold">Total Pejabat JPT</div>
                <div class="fs-3 fw-bold text-dark mt-1">{{ number_format($kpis['total_jpt']) }}</div>
                <small class="text-muted">Pejabat JPT & Sekda</small>
            </div>
        </div>
        <div class="col-md-4 col-xl-2">
            <div class="card card-custom border-0 shadow-sm p-3 h-100">
                <div class="text-muted small fw-semibold">JPT Aktif Mendampingi</div>
                <div class="fs-3 fw-bold text-success mt-1">{{ number_format($kpis['jpt_active']) }}</div>
                <small class="text-muted">Sudah memilih sasaran</small>
            </div>
        </div>
        <div class="col-md-4 col-xl-2">
            <div class="card card-custom border-0 shadow-sm p-3 h-100">
                <div class="text-muted small fw-semibold">Total Sasaran JPT</div>
                <div class="fs-3 fw-bold text-primary mt-1">{{ number_format($kpis['total_targets']) }}</div>
                <small class="text-muted">Balita & Bumil aktif</small>
            </div>
        </div>
        <div class="col-md-4 col-xl-2">
            <div class="card card-custom border-0 shadow-sm p-3 h-100">
                <div class="text-muted small fw-semibold">Realisasi Telur JPT</div>
                <div class="fs-3 fw-bold text-info mt-1">{{ number_format($kpis['total_egg_realization']) }}</div>
                <small class="text-muted">Butir bulan berjalan</small>
            </div>
        </div>
        <div class="col-md-4 col-xl-2">
            <div class="card card-custom border-0 shadow-sm p-3 h-100">
                <div class="text-muted small fw-semibold">JPT Defisit Telur</div>
                <div class="fs-3 fw-bold text-danger mt-1">{{ number_format($kpis['jpt_deficit']) }}</div>
                <small class="text-muted">Perlu percepatan distribusi</small>
            </div>
        </div>
        <div class="col-md-4 col-xl-2">
            <div class="card card-custom border-0 shadow-sm p-3 h-100">
                <div class="text-muted small fw-semibold">Rata-rata Partisipasi OPD</div>
                <div class="fs-3 fw-bold text-warning mt-1">{{ $kpis['opd_avg_participation'] }}%</div>
                <small class="text-muted">ASN aktif mendampingi</small>
            </div>
        </div>
    </div>

    <!-- Grafik Chart.js -->
    <div class="row g-4 mb-4">
        <div class="col-lg-4">
            <div class="card card-custom border-0 shadow-sm p-4 h-100">
                <h6 class="fw-bold text-dark mb-3"><i class="bi bi-pie-chart-fill text-primary me-2"></i>Status Pendampingan JPT</h6>
                <div style="height: 240px;">
                    <canvas id="jptStatusChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card card-custom border-0 shadow-sm p-4 h-100">
                <h6 class="fw-bold text-dark mb-3"><i class="bi bi-bar-chart-fill text-success me-2"></i>Top 10 Progres Pendampingan JPT (%)</h6>
                <div style="height: 240px;">
                    <canvas id="topJptChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter -->
    <div class="card card-custom border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <form method="GET" action="{{ route('jpt.monitoring.index') }}" class="row g-3">
                <div class="col-md-2">
                    <input type="text" name="search" class="form-control bg-light border-0" placeholder="Cari Nama, NIP, OPD, Biro..." value="{{ $search }}">
                </div>
                <div class="col-md-2">
                    <select name="category" class="form-select bg-light border-0">
                        <option value="">-- Semua Kategori JPT --</option>
                        <option value="sekda" {{ ($categoryFilter ?? '') === 'sekda' ? 'selected' : '' }}>Sekretaris Daerah</option>
                        <option value="kepala_dinas" {{ ($categoryFilter ?? '') === 'kepala_dinas' ? 'selected' : '' }}>Kepala Dinas / OPD</option>
                        <option value="kepala_badan" {{ ($categoryFilter ?? '') === 'kepala_badan' ? 'selected' : '' }}>Kepala Badan</option>
                        <option value="kepala_biro" {{ ($categoryFilter ?? '') === 'kepala_biro' ? 'selected' : '' }}>Kepala Biro</option>
                        <option value="asisten_staf_ahli" {{ ($categoryFilter ?? '') === 'asisten_staf_ahli' ? 'selected' : '' }}>Asisten &amp; Staf Ahli</option>
                        <option value="kepala_opd_lainnya" {{ ($categoryFilter ?? '') === 'kepala_opd_lainnya' ? 'selected' : '' }}>Inspektorat / Satpol PP / RSUD / Setwan</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="opd_id" class="form-select bg-light border-0">
                        <option value="">-- Semua OPD --</option>
                        @foreach($opds as $o)
                            <option value="{{ $o->id }}" {{ (string)$opdId === (string)$o->id ? 'selected' : '' }}>{{ $o->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-select bg-light border-0">
                        <option value="">-- Semua Status --</option>
                        <option value="lengkap" {{ $statusFilter === 'lengkap' ? 'selected' : '' }}>Kuota Terpenuhi</option>
                        <option value="sebagian" {{ $statusFilter === 'sebagian' ? 'selected' : '' }}>Sebagian</option>
                        <option value="belum" {{ $statusFilter === 'belum' ? 'selected' : '' }}>Belum Memilih</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="deficit" class="form-select bg-light border-0">
                        <option value="">-- Status Telur --</option>
                        <option value="deficit" {{ $deficitFilter === 'deficit' ? 'selected' : '' }}>Defisit Telur</option>
                        <option value="aman" {{ $deficitFilter === 'aman' ? 'selected' : '' }}>Aman / Terpenuhi</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary rounded-pill w-100"><i class="bi bi-filter me-1"></i> Filter</button>
                    @if($search || $opdId || ($categoryFilter ?? '') || $statusFilter || $deficitFilter)
                        <a href="{{ route('jpt.monitoring.index') }}" class="btn btn-outline-secondary rounded-pill"><i class="bi bi-arrow-counterclockwise"></i></a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Tabel JPT -->
    <div class="card card-custom border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-muted small text-uppercase">
                        <tr>
                            <th class="text-center ps-3" style="width: 55px;">No</th>
                            <th>Pejabat JPT &amp; NIP</th>
                            <th>Perangkat Daerah (OPD) / Biro</th>
                            <th class="text-center">Kuota / Aktif</th>
                            <th style="width: 170px;">Progres JPT</th>
                            <th class="text-center">Telur (Bulan Ini)</th>
                            <th class="text-center">Partisipasi ASN OPD</th>
                            <th class="text-center pe-4">Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rows as $idx => $row)
                            <tr>
                                <td class="text-center ps-3 fw-bold text-muted">{{ $idx + 1 }}</td>
                                <td>
                                    <div class="fw-bold text-dark">{{ $row['name'] }}</div>
                                    <div class="d-flex flex-wrap align-items-center gap-1 mt-1">
                                        <span class="badge {{ $row['jpt_badge_class'] }} rounded-pill" style="font-size: 0.72rem;">{{ $row['jpt_category_label'] }}</span>
                                        <small class="text-muted">NIP: {{ $row['nip'] }}</small>
                                    </div>
                                </td>
                                <td>
                                    @if(!empty($row['unit_kerja_name']))
                                        <div class="fw-bold text-dark">{{ $row['unit_kerja_name'] }}</div>
                                        <small class="text-muted">{{ $row['opd_name'] }}</small>
                                    @else
                                        <div class="fw-semibold text-dark">{{ $row['opd_name'] }}</div>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-1 rounded-pill fw-bold">
                                        {{ $row['active_families'] }} / {{ $row['quota'] }}
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="progress flex-grow-1" style="height: 8px;">
                                            <div class="progress-bar {{ $row['progress_pct'] >= 100 ? 'bg-success' : ($row['progress_pct'] > 0 ? 'bg-warning' : 'bg-secondary') }}" style="width: {{ $row['progress_pct'] }}%"></div>
                                        </div>
                                        <small class="fw-bold">{{ $row['progress_pct'] }}%</small>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <div class="fw-bold">{{ number_format($row['egg_realization']) }} / {{ number_format($row['egg_target']) }}</div>
                                    @if($row['has_deficit'])
                                        <span class="badge bg-danger bg-opacity-10 text-danger small">Defisit {{ number_format($row['egg_deficit']) }}</span>
                                    @else
                                        <span class="badge bg-success bg-opacity-10 text-success small">Aman</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <div class="fw-semibold">{{ $row['opd_active_asn'] }} / {{ $row['opd_total_asn'] }} ASN <span class="badge bg-light text-muted border fw-normal" style="font-size: 0.68rem;">{{ $row['staff_scope_label'] ?? 'OPD' }}</span></div>
                                    <small class="text-muted">({{ $row['opd_participation_pct'] }}%)</small>
                                </td>
                                <td class="text-center pe-4">
                                    <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#jptDetailModal{{ $idx }}">
                                        <i class="bi bi-eye me-1"></i> Detail
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">Tidak ada data pejabat JPT sesuai filter.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@foreach($rows as $idx => $row)
    <div class="modal fade" id="jptDetailModal{{ $idx }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold"><i class="bi bi-person-badge me-2"></i>Detail Sasaran: {{ $row['name'] }}</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <div class="fw-bold">{{ $row['opd_name'] }}</div>
                        <small class="text-muted">NIP: {{ $row['nip'] }} &bull; Kuota: {{ $row['active_families'] }}/{{ $row['quota'] }} &bull; Kunjungan: {{ $row['visit_count'] }}</small>
                    </div>
                    @if($row['assignments']->isEmpty())
                        <div class="alert alert-warning mb-0">Pejabat JPT ini belum memilih sasaran pendampingan.</div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Kepala Keluarga</th>
                                        <th>Anggota Sasaran</th>
                                        <th>Alamat</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($row['assignments'] as $assign)
                                        <tr>
                                            <td class="fw-semibold">{{ $assign->family->head_of_family_name ?? '-' }}</td>
                                            <td>
                                                @foreach($assign->items as $item)
                                                    <div class="small">
                                                        @if($item->child)
                                                            <span class="badge bg-info text-dark">Balita</span> {{ $item->child->member->name ?? '-' }}
                                                        @elseif($item->pregnantMother)
                                                            <span class="badge bg-danger">Bumil</span> {{ $item->pregnantMother->member->name ?? '-' }}
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </td>
                                            <td class="small">{{ $assign->family->address ?? '-' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endforeach

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    new Chart(document.getElementById('jptStatusChart'), {
        type: 'doughnut',
        data: {
            labels: ['Kuota Terpenuhi', 'Sebagian', 'Belum Memilih'],
            datasets: [{
                data: [{{ $statusChart['lengkap'] }}, {{ $statusChart['sebagian'] }}, {{ $statusChart['belum'] }}],
                backgroundColor: ['#198754', '#ffc107', '#6c757d']
            }]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });

    new Chart(document.getElementById('topJptChart'), {
        type: 'bar',
        data: {
            labels: {!! json_encode($top10Jpt->pluck('name')->map(fn($n) => \Illuminate\Support\Str::limit($n, 22))->values()) !!},
            datasets: [{
                label: 'Progres (%)',
                data: {!! json_encode($top10Jpt->pluck('progress_pct')->values()) !!},
                backgroundColor: '#0d6efd',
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
