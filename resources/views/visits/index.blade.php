@extends('layouts.app')

@section('title', 'Log Kunjungan Pendampingan - SIPENDAMPING')

@section('content')
<div class="mb-4 d-flex justify-content-between align-items-center">
    <div>
        <h3 class="fw-bold brand-font text-dark m-0">Log Kunjungan Pendampingan</h3>
        <p class="text-muted small m-0">Catatan Pemantauan Langsung, Kondisi Kesehatan Keluarga, dan Tindak Lanjut</p>
    </div>
    <button class="btn btn-success rounded-pill px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalCatatKunjungan">
        <i class="bi bi-plus-circle me-1"></i> Catat Kunjungan Baru
    </button>
</div>

<!-- Modal Form Catat Kunjungan -->
<div class="modal fade" id="modalCatatKunjungan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="{{ route('visits.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title fw-bold"><i class="bi bi-geo-alt-fill me-2"></i> Form Log Kunjungan Pendampingan</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Pilih Keluarga Dampingan</label>
                            <select name="assignment_id" class="form-select" required>
                                <option value="">-- Pilih Keluarga --</option>
                                @foreach($activeAssignments as $assign)
                                    <option value="{{ $assign->id }}">
                                        {{ $assign->family->head_of_family_name }} ({{ $assign->family->village->name ?? '-' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Tanggal Kunjungan</label>
                            <input type="date" name="visit_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Jenis Kunjungan</label>
                            <select name="visit_type" class="form-select">
                                <option value="home_visit">Kunjungan Rumah</option>
                                <option value="health_facility">Puskesmas / Faskes</option>
                                <option value="online">Daring / Telepon</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-bold">Kondisi Umum Pasien / Keluarga</label>
                            <textarea name="general_condition" class="form-control" rows="2" placeholder="Catat kondisi fisik balita/bumil, nafsu makan, keluhan kesehatan saat ini..." required></textarea>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Masalah yang Ditemukan</label>
                            <textarea name="identified_problems" class="form-control" rows="2" placeholder="Contoh: BB tidak naik, sanitasi kurang, konsumsi TTD terputus..."></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Tindakan / Solusi yang Diberikan</label>
                            <textarea name="action_taken" class="form-control" rows="2" placeholder="Contoh: Bantuan telur, edukasi gizi seimbang, rujukan Posyandu..."></textarea>
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-bold"><i class="bi bi-camera-fill text-success me-1"></i> Upload Bukti Foto Kunjungan Rumah (Opsional)</label>
                            <input type="file" name="photo" class="form-control" accept="image/jpeg,image/png,image/webp">
                            <div class="form-text text-muted small">Format JPG, PNG, atau WebP (maks. 5 MB).</div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success fw-bold"><i class="bi bi-save me-1"></i> Simpan Log Kunjungan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Daftar Riwayat Kunjungan -->
<div class="card card-custom p-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>Tanggal & Jenis</th>
                    <th>Keluarga Dampingan</th>
                    <th>Sasaran di Rumah</th>
                    <th>Hasil & Masalah</th>
                    <th>Tindakan / Intervensi</th>
                    <th class="text-center">Bukti Foto</th>
                    <th>ASN Pendamping</th>
                </tr>
            </thead>
            <tbody>
                @forelse($visits as $v)
                    <tr>
                        <td>
                            <div class="fw-bold text-dark"><i class="bi bi-calendar-check me-1 text-success"></i> {{ $v->visit_date->format('d/m/Y') }}</div>
                            <span class="badge bg-success bg-opacity-10 text-success text-capitalize">
                                {{ str_replace('_', ' ', $v->visit_type) }}
                            </span>
                        </td>
                        <td>
                            <div class="fw-bold text-dark">{{ $v->assignment->family->head_of_family_name ?? '-' }}</div>
                            <small class="text-muted"><i class="bi bi-geo-alt"></i> {{ $v->assignment->family->village->name ?? '-' }}</small>
                        </td>
                        <td>
                            @foreach($v->assignment->items as $it)
                                @if($it->target_type === 'child' && $it->child)
                                    <span class="badge bg-primary bg-opacity-10 text-primary me-1">👶 {{ $it->child->member->name }}</span>
                                @elseif($it->target_type === 'pregnant_mother' && $it->pregnantMother)
                                    <span class="badge bg-warning bg-opacity-10 text-dark me-1">🤰 {{ $it->pregnantMother->member->name }}</span>
                                @endif
                            @endforeach
                        </td>
                        <td>
                            <div class="small fw-semibold text-dark">{{ $v->general_condition }}</div>
                            @if($v->identified_problems)
                                <small class="text-danger d-block mt-1"><i class="bi bi-exclamation-circle me-1"></i> {{ $v->identified_problems }}</small>
                            @endif
                        </td>
                        <td>
                            <span class="small text-muted">{{ $v->action_taken ?? 'Tidak ada tindakan khusus.' }}</span>
                        </td>
                        <td class="text-center">
                            @if($v->photo_path)
                                <a href="{{ asset('storage/' . $v->photo_path) }}" target="_blank" rel="noopener noreferrer" class="d-inline-block" title="Lihat Bukti Foto Kunjungan">
                                    <img src="{{ asset('storage/' . $v->photo_path) }}" alt="Bukti Kunjungan" class="rounded-2 border shadow-sm" style="width: 52px; height: 52px; object-fit: cover;">
                                </a>
                            @else
                                <span class="badge bg-light text-muted border fw-normal">Belum ada</span>
                            @endif
                        </td>
                        <td>
                            <div class="small fw-semibold">{{ $v->assignment->asnProfile->name ?? '-' }}</div>
                            <small class="text-muted">{{ $v->assignment->asnProfile->opd->code ?? '-' }}</small>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                            Belum ada riwayat kunjungan yang tercatat. Silakan klik tombol "Catat Kunjungan Baru".
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-3">
        {{ $visits->links() }}
    </div>
</div>
@endsection
