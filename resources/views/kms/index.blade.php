@extends('layouts.app')

@section('title', 'Digital KMS & Kurva Pertumbuhan Balita - SIPENDAMPING')

@section('content')
<div class="mb-4 d-flex justify-content-between align-items-center">
    <div>
        <h3 class="fw-bold brand-font text-dark m-0">Digital KMS & Monitoring Tumbuh Kembang</h3>
        <p class="text-muted small m-0">Kartu Menuju Sehat Elektronik, Kurva Antropometri (BB/U, TB/U), dan Deteksi Dini Stunting</p>
    </div>
    @if($selectedChild)
        <button class="btn btn-warning text-dark fw-bold rounded-pill px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalTambahPengukuran">
            <i class="bi bi-plus-circle-fill me-1"></i> Input Pengukuran KMS
        </button>
    @endif
</div>

<!-- Modal Input Pengukuran KMS -->
@if($selectedChild)
<div class="modal fade" id="modalTambahPengukuran" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('kms.store') }}" method="POST">
                @csrf
                <input type="hidden" name="child_id" value="{{ $selectedChild->id }}">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title fw-bold"><i class="bi bi-rulers me-2"></i> Input Pengukuran Antropometri KMS</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="p-2 bg-light rounded-3 mb-3 small">
                        <strong>Balita:</strong> {{ $selectedChild->member->name }} | Usia: {{ $selectedChild->age_in_months }} Bulan
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Tanggal Penimbangan / Pengukuran</label>
                        <input type="date" name="measurement_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Berat Badan (kg)</label>
                            <input type="number" step="0.05" name="weight" class="form-control" placeholder="Contoh: 8.5" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Tinggi/Panjang (cm)</label>
                            <input type="number" step="0.1" name="height" class="form-control" placeholder="Contoh: 74.0" required>
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Lingkar Kepala (cm)</label>
                            <input type="number" step="0.1" name="head_circumference" class="form-control" placeholder="Opsional">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">LiLA Balita (cm)</label>
                            <input type="number" step="0.1" name="arm_circumference" class="form-control" placeholder="Opsional">
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-bold">Catatan Penimbangan Posyandu</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Catatan asupan, kondisi kesehatan..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning text-dark fw-bold"><i class="bi bi-calculator me-1"></i> Simpan & Klasifikasikan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

<div class="row g-4">
    <!-- Kolom Kiri: Daftar Balita & Kartu Identitas Anak -->
    <div class="col-lg-4">
        <div class="card card-custom p-4 mb-4">
            <h5 class="fw-bold brand-font text-dark mb-3"><i class="bi bi-people-fill text-primary me-2"></i> Pilih Balita Dampingan</h5>
            <div class="list-group list-group-flush mb-3">
                @foreach($children as $ch)
                    <a href="{{ route('kms.index', ['child_id' => $ch->id]) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center {{ $selectedChild && $selectedChild->id === $ch->id ? 'active' : '' }} rounded-3 mb-1">
                        <div>
                            <div class="fw-bold">👶 {{ $ch->member->name }}</div>
                            <small class="{{ $selectedChild && $selectedChild->id === $ch->id ? 'text-white-50' : 'text-muted' }}">
                                Usia: {{ $ch->age_in_months }} bln ({{ $ch->member->family->village->name ?? '-' }})
                            </small>
                        </div>
                        @if($ch->latest_stunting_status === 'indikasi_stunting')
                            <span class="badge bg-danger rounded-pill">Stunting</span>
                        @else
                            <span class="badge bg-success rounded-pill">Normal</span>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>

        @if($selectedChild)
            <div class="card card-custom p-4">
                <h5 class="fw-bold brand-font text-dark mb-3"><i class="bi bi-person-vcard text-success me-2"></i> Identitas Balita (KMS)</h5>
                <ul class="list-unstyled small mb-0">
                    <li class="mb-2"><strong>Nama:</strong> {{ $selectedChild->member->name }}</li>
                    <li class="mb-2"><strong>Tanggal Lahir:</strong> {{ $selectedChild->member->birth_date->format('d/m/Y') }} ({{ $selectedChild->age_in_months }} Bulan)</li>
                    <li class="mb-2"><strong>Jenis Kelamin:</strong> {{ $selectedChild->member->gender === 'L' ? 'Laki-laki' : 'Perempuan' }}</li>
                    <li class="mb-2"><strong>Berat/Panjang Lahir:</strong> {{ $selectedChild->birth_weight }} kg / {{ $selectedChild->birth_length }} cm</li>
                    <li class="mb-2"><strong>Kepala Keluarga:</strong> {{ $selectedChild->member->family->head_of_family_name }}</li>
                    <li class="mb-2"><strong>Alamat:</strong> {{ $selectedChild->member->family->address }}</li>
                </ul>
            </div>
        @endif
    </div>

    <!-- Kolom Kanan: Kurva KMS & Riwayat Pengukuran -->
    <div class="col-lg-8">
        @if($selectedChild)
            <div class="card card-custom p-4 mb-4">
                <h5 class="fw-bold brand-font text-dark mb-3"><i class="bi bi-graph-up text-primary me-2"></i> Kurva Pertumbuhan Berat & Tinggi Badan</h5>
                <div style="height: 280px;">
                    <canvas id="kmsChart"></canvas>
                </div>
            </div>

            <!-- Tabel Riwayat Penimbangan KMS -->
            <div class="card card-custom p-4">
                <h5 class="fw-bold brand-font text-dark mb-3"><i class="bi bi-clock-history me-2 text-warning"></i> Riwayat Pengukuran Antropometri</h5>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Tanggal</th>
                                <th>Usia</th>
                                <th>Berat (kg)</th>
                                <th>Tinggi (cm)</th>
                                <th>Status TB/U</th>
                                <th>Status BB/TB</th>
                                <th>Pencatat</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($selectedChild->measurements as $m)
                                <tr>
                                    <td>{{ $m->measurement_date->format('d/m/Y') }}</td>
                                    <td>{{ $m->age_in_months }} bln</td>
                                    <td class="fw-bold">{{ $m->weight }} kg</td>
                                    <td class="fw-bold">{{ $m->height }} cm</td>
                                    <td>
                                        @if($m->stunting_risk_indication)
                                            <span class="badge badge-danger-custom">Indikasi Stunting</span>
                                        @else
                                            <span class="badge badge-normal">Normal</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($m->wasting_risk_indication)
                                            <span class="badge badge-warning-custom">Gizi Kurang</span>
                                        @else
                                            <span class="badge badge-normal">Gizi Baik</span>
                                        @endif
                                    </td>
                                    <td><small class="text-muted">{{ $m->recordedBy->name ?? 'Petugas' }}</small></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">
                                        Belum ada data pengukuran KMS untuk balita ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            <div class="card card-custom p-5 text-center text-muted">
                <i class="bi bi-info-circle fs-2 text-primary d-block mb-2"></i>
                Pilih salah satu balita di sebelah kiri untuk melihat Kartu KMS Digital dan grafik pertumbuhan.
            </div>
        @endif
    </div>
</div>

@if($selectedChild && $selectedChild->measurements->isNotEmpty())
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const ctx = document.getElementById('kmsChart');
    const labels = @json($selectedChild->measurements->pluck('measurement_date')->map(fn($d) => \Carbon\Carbon::parse($d)->format('d/m/Y')));
    const weightData = @json($selectedChild->measurements->pluck('weight'));
    const heightData = @json($selectedChild->measurements->pluck('height'));

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Berat Badan (kg)',
                    data: weightData,
                    borderColor: '#00875a',
                    backgroundColor: 'rgba(0, 135, 90, 0.1)',
                    yAxisID: 'y',
                    tension: 0.3,
                    fill: true
                },
                {
                    label: 'Tinggi Badan (cm)',
                    data: heightData,
                    borderColor: '#ffab00',
                    backgroundColor: 'rgba(255, 171, 0, 0.1)',
                    yAxisID: 'y1',
                    tension: 0.3,
                    borderDash: [5, 5]
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    type: 'linear',
                    display: true,
                    position: 'left',
                    title: { display: true, text: 'Berat Badan (kg)' }
                },
                y1: {
                    type: 'linear',
                    display: true,
                    position: 'right',
                    grid: { drawOnChartArea: false },
                    title: { display: true, text: 'Tinggi Badan (cm)' }
                }
            }
        }
    });
</script>
@endpush
@endif
@endsection
