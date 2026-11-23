@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="mb-4">
        <h3 class="fw-bold text-dark m-0"><i class="bi bi-sliders text-primary me-2"></i>Master Parameter & Intervensi</h3>
        <p class="text-muted m-0">Katalog standar intervensi spesifik/sensitif stunting dan katalog tanda bahaya klinis.</p>
    </div>

    <div class="row g-4">
        <!-- Katalog Intervensi -->
        <div class="col-lg-6">
            <div class="card card-custom border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom p-4 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold m-0 text-success"><i class="bi bi-heart-pulse-fill me-2"></i>Katalog Intervensi Stunting</h5>
                    <span class="badge bg-success bg-opacity-10 text-success px-3 py-1 rounded-pill">{{ count($interventions) }} Intervensi</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light text-muted small text-uppercase">
                                <tr>
                                    <th class="ps-4">Kode & Nama Intervensi</th>
                                    <th>Kategori</th>
                                    <th>Sasaran</th>
                                    <th class="text-center pe-4">Frekuensi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($interventions as $item)
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-bold text-dark">{{ $item->name }}</div>
                                            <small class="badge bg-secondary bg-opacity-10 text-secondary">{{ $item->code }}</small>
                                        </td>
                                        <td>
                                            @if($item->category == 'spesifik')
                                                <span class="badge bg-primary bg-opacity-10 text-primary">Spesifik</span>
                                            @else
                                                <span class="badge bg-warning bg-opacity-10 text-warning">Sensitif</span>
                                            @endif
                                        </td>
                                        <td>
                                            <small class="fw-semibold text-capitalize">{{ $item->target_group }}</small>
                                        </td>
                                        <td class="text-center pe-4">
                                            <small class="text-muted">{{ $item->default_frequency }}</small>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center py-4 text-muted">Belum ada katalog intervensi.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Katalog Tanda Bahaya -->
        <div class="col-lg-6">
            <div class="card card-custom border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom p-4 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold m-0 text-danger"><i class="bi bi-exclamation-octagon-fill me-2"></i>Katalog Tanda Bahaya (EWS)</h5>
                    <span class="badge bg-danger bg-opacity-10 text-danger px-3 py-1 rounded-pill">{{ count($dangerSigns) }} Gejala</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light text-muted small text-uppercase">
                                <tr>
                                    <th class="ps-4">Kode & Gejala Bahaya</th>
                                    <th>Tingkat Bahaya</th>
                                    <th>Kategori</th>
                                    <th class="pe-4">Protokol Respon</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($dangerSigns as $item)
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-bold text-dark">{{ $item->sign_name }}</div>
                                            <small class="badge bg-secondary bg-opacity-10 text-secondary">{{ $item->sign_code }}</small>
                                        </td>
                                        <td>
                                            @if($item->severity_level == 'darurat' || $item->severity_level == 'critical')
                                                <span class="badge bg-danger">Darurat</span>
                                            @elseif($item->severity_level == 'tinggi' || $item->severity_level == 'high')
                                                <span class="badge bg-warning text-dark">Tinggi</span>
                                            @else
                                                <span class="badge bg-info">Sedang</span>
                                            @endif
                                        </td>
                                        <td>
                                            <small class="text-capitalize">{{ $item->category }}</small>
                                        </td>
                                        <td class="pe-4">
                                            <small class="text-muted d-block" style="max-width: 200px;">{{ $item->recommended_action }}</small>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center py-4 text-muted">Belum ada katalog tanda bahaya.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
