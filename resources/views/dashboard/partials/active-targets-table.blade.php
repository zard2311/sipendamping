<!-- Tabel Komprehensif: Daftar Sasaran Dampingan Aktif (Berlaku untuk seluruh ASN: Sekda, JPT, Madya, Utama, Muda, Pengawas) -->
<div class="card card-custom p-4 shadow-sm border-0 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h5 class="fw-bold brand-font text-dark m-0">
                <i class="bi bi-card-checklist me-2 text-primary"></i> Daftar Sasaran Dampingan Aktif
            </h5>
            <small class="text-muted">Keluarga binaan yang sedang Anda dampingi saat ini</small>
        </div>
        <a href="{{ route('allocations.index', ['tab' => 'mandiri']) }}" class="btn btn-outline-success btn-sm rounded-pill px-3 fw-semibold">
            <i class="bi bi-arrow-left-right me-1"></i> Pilih / Ganti Sasaran Dampingan
        </a>
    </div>
    
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="min-width: 250px;">Sasaran Terdata & Alamat</th>
                    <th class="text-center" style="min-width: 145px;">Validasi Sasaran</th>
                    <th style="min-width: 170px;">Periode Pendampingan</th>
                    <th style="min-width: 155px;">Input Kunjungan Rumah</th>
                    <th style="min-width: 165px;">Catat Pembagian Telur</th>
                    <th class="text-center" style="min-width: 130px;">Aksi & Pilihan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($activeAssignments as $assign)
                    @php
                        $progress = $assign->progress_info;
                        $totalTelurSasaran = $assign->eggDistributions->sum('quantity_given');
                        $firstBalita = $assign->items->firstWhere('target_type', 'child')?->child;
                        $firstBumil = $assign->items->firstWhere('target_type', 'pregnant_mother')?->pregnantMother;
                        $primaryType = $firstBalita ? 'child' : ($firstBumil ? 'pregnant_mother' : '');
                        $primaryId = $firstBalita ? $firstBalita->id : ($firstBumil ? $firstBumil->id : '');
                        $primaryName = $firstBalita 
                            ? '👶 ' . $firstBalita->member->name . ' (Balita - KK: ' . $assign->family->head_of_family_name . ')' 
                            : ($firstBumil ? '🤰 ' . $firstBumil->member->name . ' (Bumil KEK - KK: ' . $assign->family->head_of_family_name . ')' : $assign->family->head_of_family_name);
                        $primarySelectVal = $firstBalita ? 'child_' . $firstBalita->id : ($firstBumil ? 'bumil_' . $firstBumil->id : '');
                        $hasBumil = $assign->items->contains('target_type', 'pregnant_mother');
                        $hasChild = $assign->items->contains('target_type', 'child');
                    @endphp
                    <tr>
                        <!-- 1. Sasaran Terdata & Alamat -->
                        <td>
                            <div class="mb-2">
                                @forelse($assign->items as $item)
                                    @if($item->target_type === 'child' && $item->child)
                                        <div class="fw-bold text-dark fs-6">
                                            <span class="text-primary me-1">👶</span>{{ $item->child->member->name }}
                                        </div>
                                        <div class="mt-1">
                                            <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 py-1 px-2 fw-semibold">
                                                Balita Gizi Kurang ({{ $item->child->age_in_months }} Bulan)
                                            </span>
                                        </div>
                                    @elseif($item->target_type === 'pregnant_mother' && $item->pregnantMother)
                                        <div class="fw-bold text-dark fs-6">
                                            <span class="text-danger me-1">🤰</span>{{ $item->pregnantMother->member->name }}
                                        </div>
                                        <div class="mt-1">
                                            <span class="badge bg-warning bg-opacity-10 text-dark border border-warning border-opacity-25 py-1 px-2 fw-semibold">
                                                Ibu Hamil KEK @if($item->pregnantMother->initial_lila)<span class="fw-normal">(LiLA: {{ $item->pregnantMother->initial_lila }} cm)</span>@endif
                                            </span>
                                        </div>
                                    @endif
                                @empty
                                    <div class="fw-bold text-dark fs-6">
                                        <i class="bi bi-people me-1 text-secondary"></i>{{ $assign->family->head_of_family_name }}
                                    </div>
                                    <span class="badge bg-secondary bg-opacity-10 text-secondary border px-2 py-1">Keluarga Sasaran</span>
                                @endforelse
                            </div>

                            <div class="p-2 bg-light rounded-2 border text-muted small" style="font-size: 0.775rem;">
                                <div class="text-dark mb-1">
                                    <i class="bi bi-person-badge text-secondary me-1"></i>
                                    @if($hasBumil)
                                        Suami / KK:
                                    @elseif($hasChild)
                                        Orang Tua / KK:
                                    @else
                                        Kepala Keluarga:
                                    @endif
                                    <strong>{{ $assign->family->head_of_family_name }}</strong>
                                </div>
                                <div class="mb-1 text-dark">
                                    <i class="bi bi-geo-alt-fill text-danger me-1"></i>
                                    Desa {{ $assign->family->village->name ?? '-' }}, Kec. {{ $assign->family->village->subDistrict->name ?? '-' }}
                                </div>
                                @if($assign->family->address)
                                    <div class="text-secondary" style="font-size: 0.73rem;">
                                        {{ Str::limit($assign->family->clean_address ?: $assign->family->address, 65) }}
                                    </div>
                                @endif
                            </div>
                        </td>

                        <!-- 2. Validasi Sasaran (Validitas Balita / Bumil) -->
                        <td class="text-center">
                            <div class="d-flex flex-column align-items-center gap-1">
                                @if($assign->validation_status === 'valid')
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle px-2 py-1 rounded-pill fw-semibold" style="font-size: 0.75rem;">
                                        <i class="bi bi-patch-check-fill me-1"></i> Data Valid
                                    </span>
                                    <small class="text-muted d-block" style="font-size: 0.7rem;">
                                        <i class="bi bi-calendar-check me-1"></i>{{ $assign->validated_at ? $assign->validated_at->format('d/m/Y') : 'Terverifikasi' }}
                                    </small>
                                    @if($assign->validation_notes)
                                        <small class="text-secondary d-block fst-italic text-truncate" style="font-size: 0.68rem; max-width: 140px;" title="{{ $assign->validation_notes }}">
                                            "{{ Str::limit($assign->validation_notes, 25) }}"
                                        </small>
                                    @endif
                                    <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 rounded-pill mt-1" style="font-size: 0.68rem;" data-bs-toggle="modal" data-bs-target="#modalValidasi{{ $assign->id }}" title="Ubah Hasil Validasi">
                                        <i class="bi bi-pencil me-1"></i> Ubah
                                    </button>
                                @elseif($assign->validation_status === 'invalid')
                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle px-2 py-1 rounded-pill fw-semibold" style="font-size: 0.72rem;">
                                        <i class="bi bi-exclamation-triangle-fill me-1"></i> Tidak Sesuai
                                    </span>
                                    <div class="fw-semibold text-danger small mt-1" style="font-size: 0.72rem; line-height: 1.2;">
                                        {{ $assign->validation_reason_label }}
                                    </div>
                                    @if($assign->validation_notes)
                                        <small class="text-secondary d-block fst-italic text-truncate" style="font-size: 0.68rem; max-width: 140px;" title="{{ $assign->validation_notes }}">
                                            "{{ Str::limit($assign->validation_notes, 25) }}"
                                        </small>
                                    @endif
                                    <div class="d-flex align-items-center gap-1 mt-1 flex-wrap justify-content-center">
                                        <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 rounded-pill" style="font-size: 0.68rem;" data-bs-toggle="modal" data-bs-target="#modalValidasi{{ $assign->id }}" title="Ubah Validasi">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <form action="{{ route('allocations.release', $assign->id) }}" method="POST" onsubmit="return confirm('Lepas sasaran tidak valid ini dan pilih sasaran pengganti?');" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-danger btn-sm py-0 px-2 rounded-pill" style="font-size: 0.68rem;" title="Ganti Sasaran Pengganti">
                                                <i class="bi bi-arrow-repeat me-1"></i> Ganti
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <span class="badge bg-warning bg-opacity-25 text-dark border border-warning-subtle px-2 py-1 rounded-pill" style="font-size: 0.72rem;">
                                        <i class="bi bi-clock-history me-1"></i> Belum Divalidasi
                                    </span>
                                    <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-2 py-1 fw-semibold text-nowrap mt-1" style="font-size: 0.75rem;" data-bs-toggle="modal" data-bs-target="#modalValidasi{{ $assign->id }}">
                                        <i class="bi bi-shield-check me-1"></i> Validasi Data
                                    </button>
                                @endif
                            </div>
                        </td>

                        <!-- 3. Periode Pendampingan -->
                        <td>
                            <div class="d-flex flex-column gap-1" style="min-width: 165px;">
                                <div class="d-flex align-items-center" style="font-size: 0.8rem;">
                                    <i class="bi bi-calendar-event text-primary me-1" title="Tanggal Mulai Pendampingan"></i>
                                    <span class="fw-semibold text-dark">Mulai:</span>
                                    <span class="ms-1 text-secondary">{{ $progress['start_date_formatted'] }}</span>
                                </div>
                                <div class="d-flex align-items-center" style="font-size: 0.8rem;">
                                    <i class="bi bi-calendar-check text-danger me-1" title="Tanggal Selesai Pendampingan"></i>
                                    <span class="fw-semibold text-dark">Selesai:</span>
                                    <span class="ms-1 text-secondary">{{ $progress['end_date_formatted'] }}</span>
                                </div>
                                <div class="d-flex align-items-center gap-1 mt-1 flex-wrap">
                                    <span class="badge {{ $progress['badge_class'] }} px-2 py-1 rounded-pill" style="font-size: 0.725rem;">
                                        <i class="bi bi-clock-history me-1"></i>{{ $progress['badge_label'] }}
                                    </span>
                                    <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2 rounded-pill" style="font-size: 0.7rem;" data-bs-toggle="modal" data-bs-target="#modalPeriod{{ $assign->id }}" title="Ubah Tanggal Mulai & Selesai Pendampingan">
                                        <i class="bi bi-pencil-square me-1"></i> Atur Tanggal
                                    </button>
                                </div>
                            </div>
                        </td>

                        <!-- 4. Kolom Input Kunjungan Rumah -->
                        <td>
                            <div class="d-flex flex-column gap-1" style="min-width: 145px;">
                                <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3 py-1 fw-semibold text-nowrap btn-row-kunjungan" 
                                        data-assignment-id="{{ $assign->id }}" 
                                        data-bs-toggle="modal" data-bs-target="#modalKunjungan">
                                    <i class="bi bi-geo-alt-fill me-1"></i> Input Kunjungan
                                </button>
                                @if($assign->visits->isNotEmpty())
                                    <small class="text-muted mt-1" style="font-size: 0.75rem;">
                                        <i class="bi bi-check2-circle text-success me-1"></i>
                                        Terakhir: <strong>{{ $assign->visits->last()->visit_date->format('d/m/Y') }}</strong>
                                        <span class="badge bg-success bg-opacity-10 text-success rounded-pill ms-1">{{ $assign->visits->count() }}x</span>
                                    </small>
                                @else
                                    <small class="text-secondary mt-1" style="font-size: 0.75rem;">
                                        <i class="bi bi-clock me-1"></i> Belum ada kunjungan
                                    </small>
                                @endif
                            </div>
                        </td>

                        <!-- 5. Kolom Catat Pembagian Telur -->
                        <td>
                            @php
                                $eggStatus = $assign->egg_compliance_status;
                            @endphp
                            <div class="d-flex flex-column gap-1" style="min-width: 155px;">
                                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1 fw-semibold text-nowrap btn-row-telur" 
                                        data-assignment-id="{{ $assign->id }}" 
                                        data-target-type="{{ $primaryType }}"
                                        data-target-id="{{ $primaryId }}"
                                        data-target-name="{{ $primaryName }}"
                                        data-select-val="{{ $primarySelectVal }}"
                                        data-bs-toggle="modal" data-bs-target="#modalTelur">
                                    <i class="bi bi-egg-fried text-warning me-1"></i> Catat Telur
                                </button>
                                <div class="mt-1">
                                    @if($eggStatus['is_deficit'])
                                        <div class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle px-2 py-1 rounded-pill d-inline-flex align-items-center text-wrap text-start" style="font-size: 0.73rem;">
                                            <i class="bi bi-exclamation-triangle-fill text-danger me-1 flex-shrink-0"></i>
                                            <span>Kurang <strong>{{ $eggStatus['deficit'] }}</strong> Butir</span>
                                        </div>
                                        <div class="text-muted mt-1" style="font-size: 0.72rem;">
                                            Diterima: <strong>{{ $eggStatus['actual_eggs'] }}</strong> / Target: <strong>{{ $eggStatus['expected_eggs'] }}</strong> (Hari ke-{{ $eggStatus['days_elapsed'] }})
                                        </div>
                                    @elseif($eggStatus['days_elapsed'] > 0)
                                        <div class="badge bg-success bg-opacity-10 text-success border border-success-subtle px-2 py-1 rounded-pill d-inline-flex align-items-center text-wrap text-start" style="font-size: 0.73rem;">
                                            <i class="bi bi-check-circle-fill text-success me-1 flex-shrink-0"></i>
                                            <span>Terpenuhi ({{ $eggStatus['actual_eggs'] }}/{{ $eggStatus['expected_eggs'] }} butir)</span>
                                        </div>
                                        <div class="text-muted mt-1" style="font-size: 0.72rem;">
                                            Sesuai target berjalan (Hari ke-{{ $eggStatus['days_elapsed'] }})
                                        </div>
                                    @else
                                        <span class="badge bg-warning bg-opacity-25 text-dark border border-warning-subtle px-2 py-1 rounded-pill" style="font-size: 0.75rem;">
                                            🥚 <strong>{{ $totalTelurSasaran }}</strong> Butir Diberikan
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </td>

                        <!-- 6. Aksi & Pilihan (Skrining, Ganti, Dropdown Detail) -->
                        <td class="text-center">
                            <div class="d-flex justify-content-center align-items-center gap-1">
                                @php
                                    $allTilikRows = $assign->checklistAssessments ? $assign->checklistAssessments->sortByDesc('assessment_date') : collect();
                                    $tilikCount = $allTilikRows->count();
                                @endphp
                                <div class="d-flex flex-column align-items-center">
                                    <button type="button" class="btn btn-sm {{ $tilikCount > 0 ? 'btn-outline-success' : 'btn-outline-primary' }} rounded-pill px-3" 
                                            data-bs-toggle="modal" data-bs-target="#modalDaftarTilik{{ $assign->id }}" 
                                            title="{{ $tilikCount > 0 ? 'Buka atau Tambah Hasil Skrining' : 'Isi Form Ceklist Daftar Tilik' }}">
                                        <i class="bi {{ $tilikCount > 0 ? 'bi-clipboard2-check-fill' : 'bi-clipboard2-pulse' }} me-1"></i> Skrining
                                        @if($tilikCount > 1)
                                            <span class="badge bg-success text-white rounded-pill ms-1" style="font-size: 0.65rem;">{{ $tilikCount }}x</span>
                                        @endif
                                    </button>
                                    @if($tilikCount > 0)
                                        <div class="d-flex flex-column align-items-center gap-1 mt-1">
                                            @foreach($allTilikRows as $tilik)
                                                <span class="text-success" style="font-size: 0.72rem; line-height: 1.25; cursor: pointer;" 
                                                      data-bs-toggle="modal" data-bs-target="#modalDaftarTilik{{ $assign->id }}"
                                                      title="Hasil skrining tanggal {{ \Carbon\Carbon::parse($tilik->assessment_date)->format('d/m/Y') }}">
                                                    <i class="bi bi-calendar-check me-1"></i>{{ \Carbon\Carbon::parse($tilik->assessment_date)->format('d/m/Y') }}
                                                    <strong class="ms-1 text-dark">({{ $tilik->coverage_rate }}%)</strong>
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>

                                <div class="dropdown">
                                    <button class="btn btn-sm btn-outline-secondary rounded-pill px-2" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Pilihan Lainnya">
                                        <i class="bi bi-three-dots-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0" style="font-size: 0.85rem;">
                                        <li>
                                            <a class="dropdown-item" href="{{ route('allocations.index', ['tab' => 'mandiri']) }}">
                                                <i class="bi bi-arrow-repeat text-primary me-2"></i> Ganti Sasaran Dampingan
                                            </a>
                                        </li>
                                        <li>
                                            <button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#modalPeriod{{ $assign->id }}">
                                                <i class="bi bi-calendar-range text-info me-2"></i> Atur Masa Pendampingan
                                            </button>
                                        </li>
                                        <li>
                                            <button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#modalValidasi{{ $assign->id }}">
                                                <i class="bi bi-shield-check text-warning me-2"></i> Validasi Kesesuaian Data
                                            </button>
                                        </li>
                                        <li>
                                            <button type="button" class="dropdown-item text-success" data-bs-toggle="modal" data-bs-target="#modalComplete{{ $assign->id }}">
                                                <i class="bi bi-check-circle-fill text-success me-2"></i> Tandai Pendampingan Selesai
                                            </button>
                                        </li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li>
                                            <form action="{{ route('allocations.release', $assign->id) }}" method="POST" onsubmit="return confirm('PERINGATAN: Apakah Anda yakin ingin melepaskan keluarga sasaran ini dari daftar pendampingan Anda? Sasaran akan kembali berstatus belum ada pendamping.');">
                                                @csrf
                                                <button type="submit" class="dropdown-item text-danger">
                                                    <i class="bi bi-trash3 text-danger me-2"></i> Lepas Sasaran Ini
                                                </button>
                                            </form>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="bi bi-people fs-1 d-block mb-2 text-secondary"></i>
                            Belum ada keluarga dampingan yang dialokasikan ke akun Anda.<br>
                            <a href="{{ route('allocations.index', ['tab' => 'mandiri']) }}" class="btn btn-warning fw-bold text-dark btn-sm rounded-pill px-4 mt-2 shadow-sm">
                                <i class="bi bi-plus-circle me-1"></i> Pilih Sasaran Dampingan Sekarang
                            </a>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL-MODAL INTERAKTIF TERINTEGRASI -->
<!-- ========================================================================= -->

<!-- 1. Modal Input Kunjungan Rumah -->
<div class="modal fade" id="modalKunjungan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('asn.actions.visit') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title fw-bold"><i class="bi bi-geo-alt-fill me-2"></i> Input Kunjungan Pendampingan</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3 text-start">
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Pilih Keluarga Dampingan</label>
                        <select name="assignment_id" class="form-select" id="selectKunjunganAssign" required>
                            @foreach($activeAssignments as $assign)
                                <option value="{{ $assign->id }}">{{ $assign->family->head_of_family_name }} ({{ $assign->family->village->name ?? '-' }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Tanggal Kunjungan</label>
                            <input type="date" name="visit_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Jenis Kunjungan</label>
                            <select name="visit_type" class="form-select">
                                <option value="home_visit">Kunjungan Rumah</option>
                                <option value="health_facility">Puskesmas / Faskes</option>
                                <option value="online">Daring / Telepon</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Kondisi Umum Keluarga</label>
                        <textarea name="general_condition" class="form-control" rows="2" placeholder="Kondisi kesehatan balita/bumil saat dikunjungi" required></textarea>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Masalah yang Ditemukan</label>
                        <textarea name="identified_problems" class="form-control" rows="2" placeholder="Masalah asupan makan, keluhan sakit, sanitasi, dll."></textarea>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Tindakan / Solusi yang Diberikan</label>
                        <textarea name="action_taken" class="form-control" rows="2" placeholder="Pemberian telur, edukasi gizi, rujukan faskes"></textarea>
                    </div>
                    <div class="mb-1">
                        <label class="form-label small fw-bold"><i class="bi bi-camera-fill text-success me-1"></i> Upload Bukti Foto Kunjungan Rumah</label>
                        <input type="file" name="photo" id="inputFotoKunjunganModal" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp" onchange="previewFotoKunjunganModal(this)">
                        <div class="form-text text-muted" style="font-size: 0.74rem;">Format JPG, PNG, atau WebP (maks. 5 MB).</div>
                        <div id="previewFotoKunjunganWrap" class="mt-2 d-none">
                            <img id="previewFotoKunjunganImg" src="" alt="Preview Bukti Kunjungan" class="img-thumbnail rounded-3" style="max-height: 140px; object-fit: cover;">
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary rounded-pill px-3" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-success rounded-pill px-4 fw-bold"><i class="bi bi-save me-1"></i> Simpan Kunjungan</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
function previewFotoKunjunganModal(input) {
    const wrap = document.getElementById('previewFotoKunjunganWrap');
    const img = document.getElementById('previewFotoKunjunganImg');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function (e) {
            img.src = e.target.result;
            wrap.classList.remove('d-none');
        };
        reader.readAsDataURL(input.files[0]);
    } else {
        img.src = '';
        wrap.classList.add('d-none');
    }
}
</script>

<!-- 2. Modal Catat Pembagian Telur -->
<div class="modal fade" id="modalTelur" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('asn.actions.egg') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold"><i class="bi bi-egg-fried me-2"></i> Catat Pembagian Telur Harian</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3 text-start">
                    <!-- Alert Nama Sasaran Otomatis -->
                    <div class="alert alert-primary bg-primary bg-opacity-10 border-primary border-opacity-25 py-2 px-3 small rounded-3 mb-2 d-flex align-items-center">
                        <i class="bi bi-person-check-fill text-primary fs-5 me-2 flex-shrink-0"></i>
                        <div>
                            <span class="text-muted d-block" style="font-size: 0.725rem;">Sasaran Penerima Telur:</span>
                            <strong id="displayEggTargetName" class="text-dark fs-6">-</strong>
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-bold"><i class="bi bi-people me-1 text-primary"></i> Pilih / Ganti Sasaran Dampingan</label>
                        <select class="form-select" id="targetEggSelect">
                            @foreach($activeAssignments as $assign)
                                @php
                                    $itemChild = $assign->items->firstWhere('target_type', 'child')?->child;
                                    $itemBumil = $assign->items->firstWhere('target_type', 'pregnant_mother')?->pregnantMother;
                                @endphp
                                @if($itemChild)
                                    <option value="child_{{ $itemChild->id }}"
                                            data-assignment="{{ $assign->id }}"
                                            data-type="child"
                                            data-id="{{ $itemChild->id }}"
                                            data-name="👶 {{ $itemChild->member->name }} (Balita Gizi Kurang - KK: {{ $assign->family->head_of_family_name }})">
                                        👶 {{ $itemChild->member->name }} (Balita Gizi Kurang - KK: {{ $assign->family->head_of_family_name }})
                                    </option>
                                @endif
                                @if($itemBumil)
                                    <option value="bumil_{{ $itemBumil->id }}"
                                            data-assignment="{{ $assign->id }}"
                                            data-type="pregnant_mother"
                                            data-id="{{ $itemBumil->id }}"
                                            data-name="🤰 {{ $itemBumil->member->name }} (Ibu Hamil KEK - KK: {{ $assign->family->head_of_family_name }})">
                                        🤰 {{ $itemBumil->member->name }} (Ibu Hamil KEK - KK: {{ $assign->family->head_of_family_name }})
                                    </option>
                                @endif
                            @endforeach
                        </select>
                        <input type="hidden" name="assignment_id" id="assignmentEggId" value="{{ $activeAssignments->first()?->id }}">
                        <input type="hidden" name="child_id" id="childEggInput" value="">
                        <input type="hidden" name="pregnant_mother_id" id="pregnantMotherEggInput" value="">
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Tanggal Distribusi</label>
                            <input type="date" name="distribution_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Jumlah Telur (Butir)</label>
                            <input type="number" name="quantity_given" class="form-control" value="2" min="1" required>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold"><i class="bi bi-truck me-1 text-primary"></i> Konfirmasi Pengiriman Telur</label>
                        <select name="delivery_method" class="form-select" required>
                            <option value="diantar_langsung">🛵 1. Diantar langsung ke sasaran</option>
                            <option value="melalui_kader">👥 2. Dikirim melalui kader</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold"><i class="bi bi-camera me-1 text-primary"></i> Bukti Upload Foto Pengiriman Telur</label>
                        <input type="file" name="proof_photo" class="form-control" accept="image/*">
                        <small class="text-muted" style="font-size: 0.725rem;">Foto serah terima telur ke sasaran atau kader (JPG/PNG, maks 3MB)</small>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Catatan Tambahan</label>
                        <input type="text" name="notes" class="form-control" placeholder="Contoh: Diberikan 1 tray 30 butir untuk 15 hari">
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary rounded-pill px-3" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold"><i class="bi bi-save me-1"></i> Simpan Catatan Telur</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 3. Modal Validasi Kelayakan Data Sasaran oleh ASN -->
@foreach($activeAssignments as $assign)
    @include('dashboard.partials.modal-validasi-sasaran', ['assign' => $assign])
@endforeach

<!-- 4. Modal Form Ceklist Daftar Tilik Pemantauan ASN (28 Butir Baku TPPS Jabar) -->
@foreach($activeAssignments as $assign)
    @include('interventions.partials.modal-daftar-tilik', ['assign' => $assign])
@endforeach

<!-- 5. Modal Atur Periode Pendampingan Mandiri oleh ASN -->
@foreach($activeAssignments as $assign)
<div class="modal fade" id="modalPeriod{{ $assign->id }}" tabindex="-1" aria-labelledby="modalPeriodLabel{{ $assign->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <h6 class="modal-title fw-bold text-dark" id="modalPeriodLabel{{ $assign->id }}">
                    <i class="bi bi-calendar-event text-primary me-2"></i>Atur Tanggal Mulai & Selesai Pendampingan
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('allocations.update-period', $assign->id) }}" method="POST">
                @csrf
                <div class="modal-body p-4 text-start">
                    <div class="alert alert-info py-2 px-3 small mb-3">
                        <i class="bi bi-info-circle me-1"></i> Tentukan tanggal mulai dan tanggal selesai pendampingan sesuai rencana intervensi Anda.
                    </div>

                    <div class="p-3 bg-light rounded-3 mb-3 border">
                        <div class="small text-muted mb-1">Sasaran Dampingan:</div>
                        <div class="fw-bold text-dark">{{ $assign->family->head_of_family_name }}</div>
                        <small class="text-secondary d-block"><i class="bi bi-geo-alt text-danger me-1"></i>{{ $assign->family->village->name ?? '-' }}, Kec. {{ $assign->family->village->subDistrict->name ?? '-' }}</small>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="start_date_{{ $assign->id }}" class="form-label small fw-bold text-dark">
                                <i class="bi bi-calendar-plus text-primary me-1"></i>Tanggal Mulai:
                            </label>
                            <input type="date" class="form-control" id="start_date_{{ $assign->id }}" name="start_date" 
                                value="{{ $assign->start_date ? $assign->start_date->format('Y-m-d') : date('Y-m-d') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label for="end_date_{{ $assign->id }}" class="form-label small fw-bold text-dark">
                                <i class="bi bi-flag-fill text-danger me-1"></i>Tanggal Selesai:
                            </label>
                            <input type="date" class="form-control" id="end_date_{{ $assign->id }}" name="end_date" 
                                value="{{ $assign->effective_end_date ? $assign->effective_end_date->format('Y-m-d') : date('Y-m-d', strtotime('+3 months')) }}" required>
                        </div>
                    </div>

                    <!-- Shortcut Pilihan Cepat Durasi -->
                    <div class="mt-3">
                        <label class="form-label small text-muted mb-1 d-block">Pilihan Cepat Durasi Pendampingan:</label>
                        <div class="btn-group btn-group-sm w-100" role="group">
                            <button type="button" class="btn btn-outline-secondary" onclick="setQuickDuration('{{ $assign->id }}', 1)">1 Bulan</button>
                            <button type="button" class="btn btn-outline-secondary" onclick="setQuickDuration('{{ $assign->id }}', 3)">3 Bulan (Standar)</button>
                            <button type="button" class="btn btn-outline-secondary" onclick="setQuickDuration('{{ $assign->id }}', 6)">6 Bulan</button>
                        </div>
                        <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">*Atau pilih tanggal langsung melalui kalender di atas.</small>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-sm btn-secondary rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary rounded-pill px-4 fw-bold">
                        <i class="bi bi-check2-circle me-1"></i> Simpan Periode
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Tandai Pendampingan Selesai (Exclude & Bebaskan Kuota) -->
<div class="modal fade" id="modalComplete{{ $assign->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            <div class="modal-header bg-success text-white">
                <h6 class="modal-title fw-bold">
                    <i class="bi bi-check-circle-fill me-2"></i>Tandai Pendampingan Selesai
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('allocations.complete', $assign->id) }}" method="POST">
                @csrf
                <div class="modal-body p-4 text-start">
                    <div class="alert alert-light border mb-3">
                        <div class="small text-muted">Keluarga Sasaran:</div>
                        <div class="fw-bold text-dark">{{ $assign->family->head_of_family_name }}</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Alasan Penyelesaian <span class="text-danger">*</span></label>
                        <select name="completion_reason" class="form-select" required>
                            <option value="Periode pendampingan selesai / target tercapai">Periode pendampingan selesai / target tercapai</option>
                            <option value="Ibu hamil sudah melahirkan">Ibu hamil sudah melahirkan</option>
                            <option value="Ibu hamil lewat HPL">Ibu hamil lewat HPL</option>
                            <option value="Ibu hamil mengalami abortus / keguguran">Ibu hamil mengalami abortus / keguguran</option>
                            <option value="Balita lulus / status gizi membaik">Balita lulus / status gizi membaik</option>
                            <option value="Sasaran meninggal dunia">Sasaran meninggal dunia</option>
                            <option value="Sasaran pindah domisili">Sasaran pindah domisili</option>
                        </select>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-bold">Catatan Tambahan</label>
                        <textarea name="notes" rows="2" class="form-control" placeholder="Keterangan singkat (opsional)..."></textarea>
                    </div>
                    <small class="text-muted d-block">Sasaran yang ditandai selesai akan dikecualikan dari pool pemilihan ulang dan kuota Anda langsung terbuka kembali.</small>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-sm btn-secondary rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-success rounded-pill px-4 fw-bold">
                        <i class="bi bi-check2-circle me-1"></i> Konfirmasi Selesai
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach

<script>
function setQuickDuration(assignmentId, months) {
    const startInput = document.getElementById('start_date_' + assignmentId);
    const endInput = document.getElementById('end_date_' + assignmentId);
    if (!startInput || !endInput) return;
    
    let startDate = startInput.value ? new Date(startInput.value) : new Date();
    let endDate = new Date(startDate);
    endDate.setMonth(endDate.getMonth() + parseInt(months));
    
    const yyyy = endDate.getFullYear();
    const mm = String(endDate.getMonth() + 1).padStart(2, '0');
    const dd = String(endDate.getDate()).padStart(2, '0');
    endInput.value = `${yyyy}-${mm}-${dd}`;
}

function toggleValidationReason(assignId) {
    const isInvalid = document.getElementById('status_invalid_' + assignId)?.checked;
    const reasonContainer = document.getElementById('reason_container_' + assignId);
    if (reasonContainer) {
        reasonContainer.style.display = isInvalid ? 'block' : 'none';
    }
}

document.addEventListener('DOMContentLoaded', function() {
    // Sinkronisasi otomatis saat ASN klik tombol kunjungan pada baris tertentu di tabel
    document.querySelectorAll('.btn-row-kunjungan').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const assignId = this.getAttribute('data-assignment-id');
            const select = document.getElementById('selectKunjunganAssign');
            if (select && assignId) {
                select.value = assignId;
            }
        });
    });

    // Sinkronisasi otomatis saat ASN klik tombol bagi telur pada baris tertentu di tabel
    const targetSelect = document.getElementById('targetEggSelect');
    const displayTarget = document.getElementById('displayEggTargetName');
    const hiddenAssign = document.getElementById('assignmentEggId');
    const hiddenChild = document.getElementById('childEggInput');
    const hiddenBumil = document.getElementById('pregnantMotherEggInput');

    function syncEggTarget(type, id, assignId, name, selectVal) {
        if (hiddenAssign && assignId) hiddenAssign.value = assignId;
        if (displayTarget && name) displayTarget.textContent = name;

        if (type === 'child') {
            if (hiddenChild) hiddenChild.value = id;
            if (hiddenBumil) hiddenBumil.value = '';
        } else if (type === 'pregnant_mother') {
            if (hiddenBumil) hiddenBumil.value = id;
            if (hiddenChild) hiddenChild.value = '';
        }

        if (targetSelect && selectVal) {
            targetSelect.value = selectVal;
        }
    }

    if (targetSelect) {
        targetSelect.addEventListener('change', function() {
            const opt = this.options[this.selectedIndex];
            if (!opt) return;
            const type = opt.getAttribute('data-type');
            const id = opt.getAttribute('data-id');
            const assign = opt.getAttribute('data-assignment');
            const name = opt.getAttribute('data-name');
            syncEggTarget(type, id, assign, name, this.value);
        });

        // Inisialisasi awal jika ada sasaran
        if (targetSelect.options.length > 0) {
            const firstOpt = targetSelect.options[0];
            syncEggTarget(
                firstOpt.getAttribute('data-type'),
                firstOpt.getAttribute('data-id'),
                firstOpt.getAttribute('data-assignment'),
                firstOpt.getAttribute('data-name'),
                firstOpt.value
            );
        }
    }

    document.querySelectorAll('.btn-row-telur').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const assignId = this.getAttribute('data-assignment-id');
            const type = this.getAttribute('data-target-type');
            const id = this.getAttribute('data-target-id');
            const name = this.getAttribute('data-target-name');
            const selectVal = this.getAttribute('data-select-val');
            syncEggTarget(type, id, assignId, name, selectVal);
        });
    });
});
</script>
