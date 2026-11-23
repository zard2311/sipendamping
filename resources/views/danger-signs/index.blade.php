@extends('layouts.app')

@section('title', 'Sistem Early Warning Tanda Bahaya Kegawatan - SIPENDAMPING')

@section('content')
<div class="mb-4 d-flex justify-content-between align-items-center">
    <div>
        <h3 class="fw-bold brand-font text-dark m-0"><i class="bi bi-exclamation-octagon-fill text-danger me-2"></i> Sistem Early Warning Tanda Bahaya</h3>
        <p class="text-muted small m-0">Deteksi Dini Kegawatan Ibu Hamil & Balita untuk Respon Cepat Medis dan Rujukan Darurat</p>
    </div>
    <button class="btn btn-danger rounded-pill px-4 shadow-sm fw-bold" data-bs-toggle="modal" data-bs-target="#modalLaporBahaya">
        <i class="bi bi-exclamation-triangle-fill me-1"></i> Lapor Tanda Bahaya Baru
    </button>
</div>

<!-- Modal Form Lapor Tanda Bahaya -->
<div class="modal fade" id="modalLaporBahaya" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-danger">
            <form action="{{ route('danger-signs.store') }}" method="POST">
                @csrf
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title fw-bold"><i class="bi bi-exclamation-triangle me-2"></i> Lapor Tanda Bahaya Pasien</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="alert alert-danger p-2 small mb-3">
                        <i class="bi bi-info-circle-fill me-1"></i> Form ini akan langsung memicu <strong>Alert Merah</strong> kepada Bidan Desa, Puskesmas, dan Pimpinan!
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Pilih Sasaran</label>
                        <select name="assignment_id" class="form-select" required>
                            <option value="">-- Pilih Sasaran Dampingan --</option>
                            @foreach($activeAssignments as $assign)
                                <option value="{{ $assign->id }}">{{ $assign->family->head_of_family_name }} ({{ $assign->family->address }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Kategori Sasaran</label>
                            <select name="target_type" class="form-select" required>
                                <option value="child">👶 Balita</option>
                                <option value="mother">🤰 Ibu Hamil</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Gejala Bahaya</label>
                            <select name="catalog_id" class="form-select" required>
                                @foreach($catalogs as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->sign_name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-bold">Deskripsi Gejala & Situasi Terkini</label>
                        <textarea name="notes" class="form-control" rows="3" placeholder="Sebutkan detail kondisi fisik, demam tinggi, muntah berulang, lemas, pusing hebat..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger fw-bold"><i class="bi bi-send-fill me-1"></i> Kirim Alert Darurat</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Katalog Tanda Bahaya Acuan -->
<div class="card card-custom p-4 mb-4 bg-light border-0">
    <h5 class="fw-bold brand-font text-dark mb-3"><i class="bi bi-book-half me-2 text-danger"></i> Panduan Protokol Tanda Bahaya (Standar Kemenkes)</h5>
    <div class="row g-3">
        <div class="col-md-6">
            <div class="p-3 bg-white rounded-3 border-start border-4 border-danger h-100">
                <div class="fw-bold text-danger mb-1">🤰 Tanda Bahaya Ibu Hamil:</div>
                <ul class="small text-muted ps-3 mb-0">
                    <li>Perdarahan jalan lahir sebelum waktu melahirkan.</li>
                    <li>Kejang / penurunan kesadaran (Indikasi Eklampsia).</li>
                    <li>Sakit kepala berat disertai pandangan kabur.</li>
                    <li>Gerakan janin berkurang drastis atau tidak terasa.</li>
                </ul>
            </div>
        </div>
        <div class="col-md-6">
            <div class="p-3 bg-white rounded-3 border-start border-4 border-danger h-100">
                <div class="fw-bold text-danger mb-1">👶 Tanda Bahaya Bayi / Balita:</div>
                <ul class="small text-muted ps-3 mb-0">
                    <li>Sesak napas / tarikan dinding dada ke dalam.</li>
                    <li>Muntah terus-menerus dan menolak minum/makan.</li>
                    <li>Kejang atau sangat lemas tidak responsif.</li>
                    <li>Diare akut disertai mata cekung (dehidrasi berat).</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- Riwayat Laporan Tanda Bahaya -->
<div class="card card-custom p-4">
    <h5 class="fw-bold brand-font text-dark mb-3"><i class="bi bi-clock-history me-2 text-primary"></i> Riwayat Laporan Tanda Bahaya Kegawatan</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>Waktu Lapor</th>
                    <th>Sasaran & Lokasi</th>
                    <th>Gejala Tanda Bahaya</th>
                    <th>Deskripsi Kejadian</th>
                    <th>Status Triase</th>
                    <th>Pelapor</th>
                </tr>
            </thead>
            <tbody>
                @forelse($dangerSigns as $ds)
                    <tr>
                        <td>
                            <div class="fw-bold text-danger">{{ $ds->reported_at->format('d/m/Y H:i') }}</div>
                            <small class="text-muted">{{ $ds->reported_at->diffForHumans() }}</small>
                        </td>
                        <td>
                            <div class="fw-bold text-dark">{{ $ds->assignment->family->head_of_family_name ?? '-' }}</div>
                            <small class="text-muted"><i class="bi bi-geo-alt"></i> {{ $ds->assignment->family->village->name ?? '-' }}</small>
                        </td>
                        <td>
                            <span class="badge badge-danger-custom px-2 py-1">
                                {{ $ds->catalog->sign_name ?? '-' }}
                            </span>
                        </td>
                        <td>
                            <span class="small text-dark">{{ $ds->notes }}</span>
                        </td>
                        <td>
                            @if($ds->status === 'handled')
                                <span class="badge badge-normal">Ditangani Nakes</span>
                            @else
                                <span class="badge badge-danger-custom">🔴 Belum Ditangani</span>
                            @endif
                        </td>
                        <td>
                            <div class="small fw-semibold">{{ $ds->reportedBy->name ?? '-' }}</div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">
                            <i class="bi bi-shield-check fs-2 text-success d-block mb-1"></i>
                            Tidak ada laporan tanda bahaya kegawatan saat ini. Seluruh sasaran dalam kondisi stabil.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-3">
        {{ $dangerSigns->links() }}
    </div>
</div>
@endsection
