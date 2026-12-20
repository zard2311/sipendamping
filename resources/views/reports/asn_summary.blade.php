@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h3 class="fw-bold text-dark m-0"><i class="bi bi-file-earmark-text-fill text-primary me-2"></i>Report Summary Pendampingan ASN</h3>
            <p class="text-muted m-0">Unduh ringkasan laporan pendampingan per sasaran atau gabungan semua sasaran dalam format PDF dan Word (.docx).</p>
        </div>
        @if($assignments->count() > 0)
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('reports.asn.pdf') }}" class="btn btn-danger rounded-pill px-4 fw-semibold shadow-sm">
                    <i class="bi bi-file-earmark-pdf-fill me-1"></i> Unduh {{ $assignments->count() > 1 ? 'Gabungan ' : '' }}PDF
                </a>
                <a href="{{ route('reports.asn.docx') }}" class="btn btn-primary rounded-pill px-4 fw-semibold shadow-sm">
                    <i class="bi bi-file-earmark-word-fill me-1"></i> Unduh {{ $assignments->count() > 1 ? 'Gabungan ' : '' }}Word (.docx)
                </a>
            </div>
        @endif
    </div>

    <div class="card card-custom border-0 shadow-sm p-4 mb-4">
        <div class="row g-3">
            <div class="col-md-4">
                <div class="small text-muted">Nama ASN Pendamping</div>
                <div class="fw-bold text-dark">{{ $user->name }}</div>
            </div>
            <div class="col-md-4">
                <div class="small text-muted">NIP & Jabatan</div>
                <div class="fw-bold text-dark">{{ $asn?->nip ?? '-' }} &bull; {{ $asn?->jabatan?->name ?? '-' }}</div>
            </div>
            <div class="col-md-4">
                <div class="small text-muted">Perangkat Daerah (OPD)</div>
                <div class="fw-bold text-dark">{{ $asn?->opd?->name ?? '-' }}</div>
            </div>
        </div>
    </div>

    @if($assignments->isEmpty())
        <div class="alert alert-info border-0 shadow-sm">
            <i class="bi bi-info-circle-fill me-2"></i> Anda belum memiliki sasaran pendampingan aktif untuk dilaporkan.
        </div>
    @else
        <div class="row g-4">
            @foreach($assignments as $assign)
                <div class="col-lg-6">
                    <div class="card card-custom border-0 shadow-sm h-100 p-4">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <h5 class="fw-bold text-dark m-0">{{ $assign->family->head_of_family_name ?? 'Keluarga Sasaran' }}</h5>
                                <small class="text-muted">{{ $assign->family->village->name ?? '-' }}, Kec. {{ $assign->family->village->subDistrict->name ?? '-' }}</small>
                            </div>
                            <span class="badge bg-success bg-opacity-10 text-success px-3 py-1 rounded-pill">Aktif</span>
                        </div>

                        <div class="mb-3 small">
                            @foreach($assign->items as $item)
                                @if($item->child)
                                    <div><span class="badge bg-info text-dark me-1">Balita</span> {{ $item->child->member->name ?? '-' }}</div>
                                @elseif($item->pregnantMother)
                                    <div><span class="badge bg-danger me-1">Bumil</span> {{ $item->pregnantMother->member->name ?? '-' }}</div>
                                @endif
                            @endforeach
                        </div>

                        <div class="row text-center bg-light rounded-3 p-2 mb-3 small">
                            <div class="col-4">
                                <div class="text-muted">Telur</div>
                                <div class="fw-bold text-dark">{{ number_format($assign->eggDistributions->sum('quantity_given')) }} butir</div>
                            </div>
                            <div class="col-4">
                                <div class="text-muted">Kunjungan</div>
                                <div class="fw-bold text-dark">{{ $assign->visits->count() }}x</div>
                            </div>
                            <div class="col-4">
                                <div class="text-muted">Daftar Tilik</div>
                                <div class="fw-bold text-dark">{{ $assign->checklistAssessments->count() }}x</div>
                            </div>
                        </div>

                        <div class="d-flex gap-2 mt-auto">
                            <a href="{{ route('reports.asn.pdf', ['assignment_id' => $assign->id]) }}" class="btn btn-outline-danger btn-sm rounded-pill px-3 fw-semibold">
                                <i class="bi bi-file-earmark-pdf me-1"></i> PDF Per Sasaran
                            </a>
                            <a href="{{ route('reports.asn.docx', ['assignment_id' => $assign->id]) }}" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold">
                                <i class="bi bi-file-earmark-word me-1"></i> Word (.docx)
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
