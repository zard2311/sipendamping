@extends('layouts.app')

@section('title', 'Rekap Pemberian Telur oleh ASN - SIPENDAMPING')

@section('content')
<div class="mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div>
        <h3 class="fw-bold brand-font text-dark m-0 d-flex align-items-center flex-wrap gap-2">
            <span><i class="bi bi-egg-fried text-warning me-2"></i>Rekap Pemberian Telur oleh ASN</span>
            @if(Auth::user()->isJpt() && Auth::user()->asnProfile?->opd)
                <span class="fs-6 badge bg-primary bg-opacity-10 text-primary py-1 px-3 rounded-pill fw-semibold">
                    <i class="bi bi-building me-1"></i> {{ Auth::user()->asnProfile->opd->name }}
                </span>
            @endif
        </h3>
        <p class="text-muted small m-0">Monitoring rekapitulasi ASN yang telah melakukan pendampingan, distribusi telur, dan instrumen Daftar Tilik pemantauan.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('interventions.screening') }}" class="btn btn-outline-primary rounded-pill px-3 btn-sm fw-semibold">
            <i class="bi bi-person-heart me-1"></i> Peran ASN Pendamping
        </a>
    </div>
</div>

<!-- Form Search & Filter (Poin 1 Rapat: NIP, Dinas / Unit Kerja, Nama Sasaran, Alamat Sasaran) -->
<div class="card card-custom p-4 mb-4 shadow-sm border-0">
    <h6 class="fw-bold text-dark mb-3">
        <i class="bi bi-search text-primary me-2"></i> Pencarian Rekap Pendampingan ASN
    </h6>
    <form method="GET" action="{{ route('interventions.index') }}">
        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label small text-muted">Cari NIP ASN:</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-person-badge"></i></span>
                    <input type="text" name="search_nip" class="form-control border-start-0" placeholder="Ketik NIP ASN..." value="{{ request('search_nip') }}">
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted">Dinas / Unit Kerja:</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-building"></i></span>
                    <input type="text" name="search_dinas" class="form-control border-start-0" placeholder="Ketik nama dinas/unit..." value="{{ request('search_dinas') }}">
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted">Nama Sasaran (Balita/Bumil):</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-heart-pulse"></i></span>
                    <input type="text" name="search_sasaran" class="form-control border-start-0" placeholder="Nama sasaran..." value="{{ request('search_sasaran') }}">
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted">Alamat Sasaran (Desa/Kec/Kab):</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-geo-alt"></i></span>
                    <input type="text" name="search_alamat" class="form-control border-start-0" placeholder="Kecamatan, desa, alamat..." value="{{ request('search_alamat') }}">
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top">
            <div class="small text-muted">
                Ditemukan <strong>{{ $assignments->total() }}</strong> catatan pendampingan aktif.
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('interventions.index') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                    <i class="bi bi-arrow-counterclockwise me-1"></i> Reset
                </a>
                <button type="submit" class="btn btn-primary btn-sm rounded-pill px-4 shadow-sm fw-bold">
                    <i class="bi bi-funnel me-1"></i> Filter Data
                </button>
            </div>
        </div>
    </form>
</div>

<!-- Tabel Rekapitulasi Pendampingan & Distribusi Telur PMT -->
<div class="card card-custom p-4 shadow-sm border-0">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width: 28%;">ASN Pendamping</th>
                    <th style="width: 24%;">Dinas / Unit Kerja</th>
                    <th style="width: 28%;">Sasaran & Alamat</th>
                    <th style="width: 20%;">Realisasi Telur</th>
                </tr>
            </thead>
            <tbody>
                @forelse($assignments as $assign)
                    @php
                        $asn = $assign->asnProfile;
                        $family = $assign->family;
                        $targetItem = $assign->items->first();
                        $child = $targetItem?->child;
                        $bumil = $targetItem?->pregnantMother;
                        $targetName = $child ? $child->member->name : ($bumil ? $bumil->member->name : $family->head_of_family_name);
                        $targetType = $child ? 'child' : 'pregnant_mother';
                        
                        $totalEggs = $assign->eggDistributions->sum('quantity_given');
                    @endphp
                    <tr>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="bg-primary bg-opacity-10 text-primary p-2 rounded-circle me-2 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                                    <i class="bi bi-person-badge-fill"></i>
                                </div>
                                <div>
                                    <div class="fw-bold text-dark">{{ $asn->name ?? '-' }}</div>
                                    <small class="text-muted d-block">NIP: {{ $asn->nip ?? '-' }}</small>
                                    <span class="badge bg-secondary bg-opacity-10 text-dark" style="font-size: 0.725rem;">
                                        {{ $asn->jabatan->name ?? '-' }}
                                    </span>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark small">{{ $asn->opd->name ?? '-' }}</div>
                            <small class="text-muted d-block">{{ $asn->unitKerja->name ?? '-' }}</small>
                        </td>
                        <td>
                            <div class="fw-bold text-dark">
                                @if($child)
                                    <span class="badge bg-primary bg-opacity-10 text-primary me-1">👶 Balita</span>
                                @else
                                    <span class="badge bg-warning bg-opacity-10 text-dark me-1">🤰 Bumil KEK</span>
                                @endif
                                {{ $targetName }}
                            </div>
                            <small class="text-muted d-block">
                                <i class="bi bi-geo-alt-fill text-danger me-1"></i>
                                {{ $family->village->name ?? '-' }}, Kec. {{ $family->village->subDistrict->name ?? '-' }}
                            </small>
                            <small class="text-secondary" style="font-size: 0.75rem;">
                                {{ Str::limit($family->address ?? '-', 35) }}
                            </small>
                        </td>
                        <td>
                            <div class="d-flex align-items-center mb-1">
                                <i class="bi bi-egg-fried text-warning fs-5 me-1"></i>
                                <span class="fw-bold text-dark fs-6">{{ $totalEggs }}</span>
                                <span class="text-muted small ms-1">Butir Telur</span>
                            </div>
                            <small class="text-muted d-block mb-1" style="font-size: 0.725rem;">
                                Target: 2 Butir / Hari
                            </small>
                            <div class="d-flex flex-wrap gap-1">
                                <button type="button" class="btn btn-outline-warning btn-sm rounded-pill py-0 px-2 text-dark fw-semibold" style="font-size: 0.75rem;" 
                                    data-bs-toggle="modal" data-bs-target="#modalTambahTelur{{ $assign->id }}">
                                    <i class="bi bi-plus-circle me-1"></i> Catat Telur
                                </button>
                                @if($assign->eggDistributions->count() > 0)
                                    <button type="button" class="btn btn-outline-danger btn-sm rounded-pill py-0 px-2 fw-semibold" style="font-size: 0.75rem;"
                                        data-bs-toggle="modal" data-bs-target="#modalRiwayatTelur{{ $assign->id }}"
                                        title="Lihat & hapus input telur yang ganda">
                                        <i class="bi bi-trash me-1"></i> Hapus ({{ $assign->eggDistributions->count() }})
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center py-5 text-muted">
                            <i class="bi bi-info-circle fs-2 d-block mb-2 text-secondary"></i>
                            Belum ada catatan pendampingan yang sesuai dengan filter pencarian.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Modals Tambah Telur diletakkan di luar tabel agar HTML valid dan tidak render otomatis -->
    @foreach($assignments as $assign)
        @php
            $targetItem = $assign->items->first();
            $child = $targetItem?->child;
            $bumil = $targetItem?->pregnantMother;
            $targetName = $child ? $child->member->name : ($bumil ? $bumil->member->name : ($assign->family?->head_of_family_name ?? '-'));
        @endphp
        <div class="modal fade" id="modalTambahTelur{{ $assign->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow">
                    <form action="{{ route('eggs.store', [], false) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="assignment_id" value="{{ $assign->id }}">
                        @if($child)
                            <input type="hidden" name="child_id" value="{{ $child->id }}">
                        @elseif($bumil)
                            <input type="hidden" name="pregnant_mother_id" value="{{ $bumil->id }}">
                        @endif
                        <div class="modal-header bg-warning text-dark">
                            <h6 class="modal-title fw-bold">
                                <i class="bi bi-egg-fried me-1"></i> Catat Distribusi Telur — {{ $targetName }}
                            </h6>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body p-4">
                            <div class="mb-3">
                                <label class="form-label small fw-bold">Tanggal Penyerahan Telur:</label>
                                <input type="date" name="distribution_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold">Jumlah Butir Telur Diberikan:</label>
                                <input type="number" name="quantity_given" class="form-control" value="2" min="1" max="500" required>
                                <small class="text-muted">Standar program: 2 butir telur / hari (atau 14 butir / paket mingguan).</small>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold">Metode Pengiriman Telur:</label>
                                <select name="delivery_method" class="form-select" required>
                                    <option value="diantar_langsung">Diantar langsung ke sasaran</option>
                                    <option value="melalui_kader">Melalui kader posyandu</option>
                                    <option value="kemitraan_umkm">Melalui kemitraan dengan UMKM lokal (warung setempat)</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold">Bukti Foto Pengiriman (Opsional):</label>
                                <input type="file" name="proof_photo" class="form-control" accept="image/jpeg,image/png,image/webp">
                                <small class="text-muted">Format JPG/PNG/WebP, maks 5MB.</small>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold">Catatan / Dokumentasi Telur:</label>
                                <textarea name="notes" class="form-control" rows="2" placeholder="Kondisi telur, intervensi tambahan biskuit/susu bila ada..."></textarea>
                            </div>
                        </div>
                        <div class="modal-footer bg-light">
                            <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill" data-bs-dismiss="modal">Tutup</button>
                            <button type="submit" class="btn btn-warning btn-sm rounded-pill px-4 fw-bold">Simpan Distribusi</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        @if($assign->eggDistributions->count() > 0)
            <div class="modal fade" id="modalRiwayatTelur{{ $assign->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                    <div class="modal-content border-0 shadow">
                        <div class="modal-header bg-danger text-white">
                            <h6 class="modal-title fw-bold">
                                <i class="bi bi-trash me-1"></i> Riwayat & Hapus Input Telur — {{ $targetName }}
                            </h6>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body p-3">
                            <p class="small text-muted mb-2">
                                Hapus catatan distribusi telur yang ganda atau salah input. Total saat ini: <strong>{{ $assign->eggDistributions->sum('quantity_given') }} butir</strong>.
                            </p>
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered align-middle mb-0">
                                    <thead class="table-light small">
                                        <tr>
                                            <th>Tanggal</th>
                                            <th>Jumlah</th>
                                            <th>Metode</th>
                                            <th>Catatan</th>
                                            <th class="text-center" style="width: 90px;">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="small">
                                        @foreach($assign->eggDistributions->sortByDesc('distribution_date') as $egg)
                                            <tr>
                                                <td class="text-nowrap">{{ $egg->distribution_date ? \Carbon\Carbon::parse($egg->distribution_date)->format('d M Y') : '-' }}</td>
                                                <td class="fw-bold text-nowrap">{{ $egg->quantity_given }} butir</td>
                                                <td>{{ $egg->delivery_method ? ucwords(str_replace('_', ' ', $egg->delivery_method)) : '-' }}</td>
                                                <td class="text-muted">{{ $egg->notes ?: '-' }}</td>
                                                <td class="text-center">
                                                    <form action="{{ route('eggs.destroy', $egg->id, false) }}" method="POST"
                                                        onsubmit="return confirm('Yakin ingin menghapus catatan {{ $egg->quantity_given }} butir telur tanggal {{ $egg->distribution_date ? \Carbon\Carbon::parse($egg->distribution_date)->format('d M Y') : '-' }}?');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-danger btn-sm py-0 px-2 rounded-pill" style="font-size: 0.72rem;">
                                                            <i class="bi bi-trash"></i> Hapus
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="modal-footer bg-light py-2">
                            <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Tutup</button>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    @endforeach

    <div class="mt-4">
        {{ $assignments->links() }}
    </div>
</div>
@endsection
