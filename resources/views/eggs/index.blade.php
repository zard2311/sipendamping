@extends('layouts.app')

@section('title', 'Program Monitoring Distribusi Telur - SIPENDAMPING')

@section('content')
<div class="mb-4 d-flex justify-content-between align-items-center">
    <div>
        <h3 class="fw-bold brand-font text-dark m-0">Program Distribusi Telur Nutrisi</h3>
        <p class="text-muted small m-0">Pemenuhan 2 Butir Telur / Hari untuk Balita Gizi Kurang &amp; Ibu Hamil KEK Sasaran Pendampingan ASN</p>
    </div>
    <button class="btn btn-warning text-dark fw-bold rounded-pill px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalCatatTelur">
        <i class="bi bi-plus-circle-fill me-1"></i> Catat Distribusi Telur
    </button>
</div>

<!-- Modal Form Catat Telur -->
<div class="modal fade" id="modalCatatTelur" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('eggs.store', [], false) }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title fw-bold"><i class="bi bi-egg-fried me-2"></i> Form Distribusi Telur</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Pilih Sasaran (Balita / Ibu Hamil KEK)</label>
                        <select class="form-select" id="selectTargetEggModal" required>
                            <option value="">-- Pilih Balita atau Ibu Hamil KEK --</option>
                            @php
                                $balitaOptions = [];
                                $bumilOptions = [];
                                foreach ($activeAssignments as $assign) {
                                    foreach ($assign->items as $item) {
                                        if ($item->target_type === 'child' && $item->child) {
                                            $balitaOptions[] = ['assign' => $assign, 'child' => $item->child];
                                        } elseif ($item->target_type === 'pregnant_mother' && $item->pregnantMother) {
                                            $bumilOptions[] = ['assign' => $assign, 'bumil' => $item->pregnantMother];
                                        }
                                    }
                                }
                            @endphp
                            @if(!empty($balitaOptions))
                                <optgroup label="👶 Balita Gizi Kurang">
                                    @foreach($balitaOptions as $opt)
                                        <option value="child_{{ $opt['child']->id }}" data-type="child" data-id="{{ $opt['child']->id }}" data-assign="{{ $opt['assign']->id }}">
                                            👶 {{ $opt['child']->member->name }} (KK: {{ $opt['assign']->family->head_of_family_name }})
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endif
                            @if(!empty($bumilOptions))
                                <optgroup label="🤰 Ibu Hamil KEK">
                                    @foreach($bumilOptions as $opt)
                                        <option value="bumil_{{ $opt['bumil']->id }}" data-type="pregnant_mother" data-id="{{ $opt['bumil']->id }}" data-assign="{{ $opt['assign']->id }}">
                                            🤰 {{ $opt['bumil']->member->name }} (KK: {{ $opt['assign']->family->head_of_family_name }})
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endif
                        </select>
                        <input type="hidden" name="assignment_id" id="inputAssignModal" value="">
                        <input type="hidden" name="child_id" id="inputChildIdModal" value="">
                        <input type="hidden" name="pregnant_mother_id" id="inputBumilIdModal" value="">
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Tanggal Distribusi</label>
                            <input type="date" name="distribution_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Jumlah Butir Telur</label>
                            <input type="number" name="quantity_given" class="form-control" value="2" min="1" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold"><i class="bi bi-truck me-1 text-primary"></i> Konfirmasi Pengiriman Telur</label>
                        <select name="delivery_method" class="form-select" required>
                            <option value="diantar_langsung">🛵 1. Diantar langsung ke sasaran</option>
                            <option value="melalui_kader">👥 2. Melalui kader posyandu</option>
                            <option value="kemitraan_umkm">🏪 3. Melalui kemitraan dengan UMKM lokal (warung setempat)</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold"><i class="bi bi-camera me-1 text-primary"></i> Bukti Upload Foto Pengiriman Telur</label>
                        <input type="file" name="proof_photo" class="form-control" accept="image/jpeg,image/png,image/webp">
                        <small class="text-muted" style="font-size: 0.75rem;">Unggah foto serah terima telur ke sasaran atau kader (JPG/PNG/WebP, maks 5MB)</small>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-bold">Catatan / Keterangan</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Contoh: Diberikan 1 tray untuk kebutuhan 15 hari..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning text-dark fw-bold"><i class="bi bi-save me-1"></i> Simpan Catatan Telur</button>
                </div>
            </form>
        </div>
    </div>
</div>

@if(isset($deficitAssignments) && $deficitAssignments->isNotEmpty())
<!-- Defisit Telur Reminder Banner -->
<div class="alert alert-warning border-0 shadow-sm rounded-4 p-3 p-md-4 mb-4" style="background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%); border-left: 5px solid #f59e0b !important;">
    <div class="d-flex align-items-start gap-3">
        <div class="p-2 bg-warning bg-opacity-25 text-warning-emphasis rounded-circle flex-shrink-0 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
            <i class="bi bi-bell-fill fs-4 text-warning"></i>
        </div>
        <div class="flex-grow-1">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <h5 class="fw-bold text-dark m-0 d-flex align-items-center">
                    <span>Pengingat: Terdapat Sasaran yang Masih Kekurangan Distribusi Telur</span>
                    <span class="badge bg-danger rounded-pill ms-2 fs-6">Total Defisit {{ $totalEggDeficit }} Butir</span>
                </h5>
                <span class="badge bg-warning text-dark px-3 py-1 rounded-pill fw-semibold">
                    <i class="bi bi-clock-history me-1"></i> Standar 2 Butir / Hari
                </span>
            </div>
            <p class="text-secondary mb-3" style="font-size: 0.925rem;">
                Berdasarkan hari pendampingan yang telah berjalan, berikut sasaran dampingan yang belum memenuhi target harian 2 butir telur/hari. Silakan catat distribusi telur untuk memperbarui realisasi.
            </p>

            <div class="row g-2">
                @foreach($deficitAssignments as $defAssign)
                    @php
                        $defStatus = $defAssign->egg_compliance_status;
                    @endphp
                    <div class="col-md-6 col-12">
                        <div class="bg-white rounded-3 p-3 border border-warning-subtle shadow-sm h-100">
                            <div class="d-flex justify-content-between align-items-start mb-1">
                                <strong class="text-dark">{{ $defAssign->family->head_of_family_name }}</strong>
                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle rounded-pill">
                                    ⚠️ Kurang {{ $defStatus['deficit'] }} Butir
                                </span>
                            </div>
                            <div class="text-muted small mb-2">
                                @foreach($defAssign->items as $it)
                                    @if($it->target_type === 'child' && $it->child)
                                        <span>👶 Balita: <strong>{{ $it->child->member->name }}</strong></span>
                                    @elseif($it->target_type === 'pregnant_mother' && $it->pregnantMother)
                                        <span>🤰 Bumil: <strong>{{ $it->pregnantMother->member->name }}</strong></span>
                                    @endif
                                @endforeach
                            </div>
                            <div class="p-2 bg-light rounded-2 text-secondary" style="font-size: 0.8rem;">
                                <div>Waktu Berjalan: <strong class="text-dark">{{ $defStatus['days_elapsed'] }} Hari</strong> | Target s/d hari ini: <strong class="text-dark">{{ $defStatus['expected_eggs'] }} Butir</strong> | Diterima: <strong class="text-success">{{ $defStatus['actual_eggs'] }} Butir</strong></div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endif

<!-- Card Statistik Kepatuhan Telur -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card card-custom p-4 text-center border-start border-4 border-info">
            <div class="text-muted small fw-semibold">Target Bulanan (2 Butir/Hari)</div>
            <div class="fs-2 fw-bold text-dark mt-1">{{ $targetMonthly }} <small class="fs-6 text-muted">butir</small></div>
            <small class="text-muted">{{ $totalTargets ?? $totalChildren }} Sasaran ({{ $totalChildren }} Balita, {{ $totalBumil ?? 0 }} Bumil) × 2 butir × {{ $daysInMonth ?? \Carbon\Carbon::now()->daysInMonth }} hari</small>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card card-custom p-4 text-center border-start border-4 border-success">
            <div class="text-muted small fw-semibold">Realisasi Tercatat</div>
            <div class="fs-2 fw-bold text-success mt-1">{{ $realizationMonthly }} <small class="fs-6 text-muted">butir</small></div>
            <small class="text-success">Terdokumentasi dalam sistem</small>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card card-custom p-4 text-center border-start border-4 {{ $complianceRate >= 90 ? 'border-success' : ($complianceRate >= 70 ? 'border-warning' : 'border-danger') }}">
            <div class="text-muted small fw-semibold">Persentase Kepatuhan</div>
            <div class="fs-2 fw-bold {{ $complianceRate >= 90 ? 'text-success' : ($complianceRate >= 70 ? 'text-warning' : 'text-danger') }} mt-1">
                {{ $complianceRate }}%
            </div>
            <span class="badge {{ $complianceRate >= 90 ? 'badge-normal' : ($complianceRate >= 70 ? 'badge-warning-custom' : 'badge-danger-custom') }} rounded-pill px-3 py-1">
                {{ $complianceRate >= 90 ? 'Kategori Baik (≥ 90%)' : ($complianceRate >= 70 ? 'Perlu Perhatian (70-89%)' : 'Kategori Rendah (< 70%)') }}
            </span>
        </div>
    </div>
</div>

<!-- Tabel Riwayat Distribusi Telur -->
<div class="card card-custom p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h5 class="fw-bold brand-font text-dark m-0"><i class="bi bi-clock-history me-2 text-primary"></i> Log Riwayat Penyerahan Telur</h5>
        <form method="GET" action="{{ route('eggs.index', [], false) }}" class="d-flex flex-wrap align-items-center gap-2">
            @php
                $curMonth = $selectedMonth ?? \Carbon\Carbon::now()->month;
                $curYear = $selectedYear ?? \Carbon\Carbon::now()->year;
                $months = [
                    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
                ];
            @endphp
            <select name="month" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                @foreach($months as $mNum => $mLabel)
                    <option value="{{ $mNum }}" {{ (int) $curMonth === $mNum ? 'selected' : '' }}>{{ $mLabel }}</option>
                @endforeach
            </select>
            <select name="year" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                @for($y = \Carbon\Carbon::now()->year + 1; $y >= 2024; $y--)
                    <option value="{{ $y }}" {{ (int) $curYear === $y ? 'selected' : '' }}>{{ $y }}</option>
                @endfor
            </select>
        </form>
    </div>

    @if(isset($orphanDistributionCount) && $orphanDistributionCount > 0)
        <div class="alert alert-warning border-warning-subtle small py-2 px-3 rounded-3 mb-3">
            <i class="bi bi-exclamation-triangle-fill me-1 text-warning"></i>
            Terdapat <strong>{{ $orphanDistributionCount }}</strong> catatan distribusi telur yang masih terhubung ke penugasan lama (dilepas/selesai). Klik <strong>Edit</strong> lalu <strong>Simpan Perubahan</strong> pada baris tersebut untuk menyinkronkannya ke sasaran aktif Anda di Dashboard.
        </div>
    @endif

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>Tanggal Penyerahan</th>
                    <th>Sasaran Penerima & KK</th>
                    <th>Jumlah Telur</th>
                    <th>Pengiriman & Bukti</th>
                    <th>Catatan / Keterangan</th>
                    <th>ASN Pendamping</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($distributions as $dist)
                    <tr>
                        <td>
                            <div class="fw-bold text-dark"><i class="bi bi-calendar-event me-1 text-primary"></i> {{ $dist->distribution_date->format('d/m/Y') }}</div>
                            <small class="text-muted">{{ $dist->distribution_date->diffForHumans() }}</small>
                        </td>
                        <td>
                            <div class="fw-bold text-dark">{{ $dist->recipient_name }}</div>
                            <small class="text-muted d-block"><i class="bi bi-geo-alt"></i> {{ $dist->assignment->family->village->name ?? '-' }} (KK: {{ $dist->assignment->family->head_of_family_name ?? '-' }})</small>
                            @if($dist->assignment && $dist->assignment->status !== 'active')
                                <span class="badge bg-warning bg-opacity-25 text-dark border border-warning-subtle mt-1" style="font-size: 0.7rem;" title="Catatan ini menempel pada penugasan lama ({{ $dist->assignment->status }}). Klik Edit lalu Simpan untuk menyinkronkan ke penugasan aktif.">
                                    <i class="bi bi-link-45deg"></i> Penugasan Lama ({{ ucfirst($dist->assignment->status) }})
                                </span>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-warning bg-opacity-25 text-dark fs-6 px-3 py-1 fw-bold">
                                🥚 {{ $dist->quantity_given }} Butir
                            </span>
                        </td>
                        <td>
                            <div>
                                @if($dist->delivery_method === 'melalui_kader')
                                    <span class="badge bg-info bg-opacity-10 text-info border border-info-subtle px-2 py-1 rounded-pill" style="font-size: 0.775rem;">
                                        <i class="bi bi-people-fill me-1"></i> Melalui Kader Posyandu
                                    </span>
                                @elseif($dist->delivery_method === 'kemitraan_umkm')
                                    <span class="badge bg-warning bg-opacity-15 text-dark border border-warning-subtle px-2 py-1 rounded-pill" style="font-size: 0.775rem;">
                                        <i class="bi bi-shop me-1 text-warning"></i> Kemitraan UMKM Lokal
                                    </span>
                                @else
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle px-2 py-1 rounded-pill" style="font-size: 0.775rem;">
                                        <i class="bi bi-geo-alt-fill me-1"></i> Diantar Langsung
                                    </span>
                                @endif
                            </div>
                            @if($dist->proof_photo_path)
                                <div class="mt-1">
                                    <a href="{{ asset('storage/' . $dist->proof_photo_path) }}" target="_blank" class="badge bg-primary bg-opacity-10 text-primary border border-primary-subtle text-decoration-none px-2 py-1" style="font-size: 0.725rem;" title="Lihat Foto Bukti Serah Terima">
                                        <i class="bi bi-image me-1"></i> Bukti Foto
                                    </a>
                                </div>
                            @endif
                        </td>
                        <td>
                            <span class="small text-muted">{{ $dist->notes ?? 'Tidak ada catatan khusus.' }}</span>
                        </td>
                        <td>
                            <div class="small fw-semibold text-dark">{{ $dist->assignment->asnProfile->name ?? '-' }}</div>
                            <small class="text-muted">{{ $dist->assignment->asnProfile->opd->code ?? '-' }}</small>
                        </td>
                        <td class="text-center">
                            @php
                                $currentUser = Auth::user();
                                $canEditDist = $currentUser->isSuperAdmin()
                                    || $currentUser->isAdminProgram()
                                    || ($currentUser->asnProfile && (int) $dist->assignment?->asn_profile_id === (int) $currentUser->asnProfile->id);
                            @endphp
                            @if($canEditDist)
                                <div class="d-inline-flex gap-1 align-items-center">
                                    <button type="button"
                                        class="btn btn-outline-primary btn-sm rounded-pill px-3 btn-edit-telur"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalEditTelur"
                                        data-update-url="{{ route('eggs.update', $dist->id, false) }}"
                                        data-recipient="{{ $dist->recipient_name }}"
                                        data-date="{{ $dist->distribution_date->format('Y-m-d') }}"
                                        data-quantity="{{ $dist->quantity_given }}"
                                        data-method="{{ in_array($dist->delivery_method, ['diantar_langsung', 'melalui_kader', 'kemitraan_umkm'], true) ? $dist->delivery_method : 'diantar_langsung' }}"
                                        data-notes="{{ $dist->notes ?? '' }}"
                                        data-has-photo="{{ $dist->proof_photo_path ? '1' : '0' }}"
                                        title="Edit Catatan Telur">
                                        <i class="bi bi-pencil-square me-1"></i> Edit
                                    </button>
                                    <form action="{{ route('eggs.destroy', $dist->id, false) }}" method="POST"
                                        onsubmit="return confirm('Yakin ingin menghapus catatan {{ $dist->quantity_given }} butir telur tanggal {{ $dist->distribution_date->format('d M Y') }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3" title="Hapus Catatan Telur">
                                            <i class="bi bi-trash me-1"></i> Hapus
                                        </button>
                                    </form>
                                </div>
                            @else
                                <span class="text-muted small">-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                            Belum ada riwayat distribusi telur yang tercatat pada bulan ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-3">
        {{ $distributions->links() }}
    </div>
</div>

<!-- Modal Edit Catatan Distribusi Telur -->
<div class="modal fade" id="modalEditTelur" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="formEditTelur" method="POST" enctype="multipart/form-data" class="modal-content border-0 shadow">
            @csrf
            @method('PUT')
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square me-2"></i> Edit Catatan Distribusi Telur</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="alert alert-primary bg-primary bg-opacity-10 border-primary border-opacity-25 py-2 px-3 small rounded-3 mb-3">
                    <div class="text-muted" style="font-size: 0.74rem;">Sasaran Penerima Telur:</div>
                    <strong id="editTelurRecipient" class="text-dark">-</strong>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-bold">Tanggal Distribusi</label>
                        <input type="date" name="distribution_date" id="editTelurDate" class="form-control" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-bold">Jumlah Butir Telur</label>
                        <input type="number" name="quantity_given" id="editTelurQuantity" class="form-control" min="1" max="500" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold"><i class="bi bi-truck me-1 text-primary"></i> Konfirmasi Pengiriman Telur</label>
                    <select name="delivery_method" id="editTelurMethod" class="form-select" required>
                        <option value="diantar_langsung">🛵 1. Diantar langsung ke sasaran</option>
                        <option value="melalui_kader">👥 2. Melalui kader posyandu</option>
                        <option value="kemitraan_umkm">🏪 3. Melalui kemitraan dengan UMKM lokal (warung setempat)</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold"><i class="bi bi-camera me-1 text-primary"></i> Ganti Foto Bukti Pengiriman (Opsional)</label>
                    <input type="file" name="proof_photo" class="form-control" accept="image/jpeg,image/png,image/webp">
                    <small id="editTelurPhotoHint" class="text-muted d-block mt-1" style="font-size: 0.75rem;">Kosongkan jika tidak ingin mengganti foto bukti (JPG/PNG/WebP, maks 5MB).</small>
                </div>

                <div class="mb-0">
                    <label class="form-label small fw-bold">Catatan / Keterangan</label>
                    <textarea name="notes" id="editTelurNotes" class="form-control" rows="2" placeholder="Contoh: Koreksi jumlah telur yang diserahkan..."></textarea>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold"><i class="bi bi-save me-1"></i> Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    (function () {
        const ALLOWED_METHODS = ['diantar_langsung', 'melalui_kader', 'kemitraan_umkm'];

        const targetSelect = document.getElementById('selectTargetEggModal');
        function syncAddEggModal() {
            if (!targetSelect) return;
            const selected = targetSelect.options[targetSelect.selectedIndex];
            const assignId = selected?.getAttribute('data-assign') || '';
            const targetType = selected?.getAttribute('data-type') || '';
            const targetId = selected?.getAttribute('data-id') || '';

            const assignInput = document.getElementById('inputAssignModal');
            const childInput = document.getElementById('inputChildIdModal');
            const bumilInput = document.getElementById('inputBumilIdModal');
            if (assignInput) assignInput.value = assignId;
            if (childInput) childInput.value = targetType === 'child' ? targetId : '';
            if (bumilInput) bumilInput.value = targetType === 'pregnant_mother' ? targetId : '';
        }

        if (targetSelect) {
            targetSelect.addEventListener('change', syncAddEggModal);
            syncAddEggModal();
        }

        const editModalEl = document.getElementById('modalEditTelur');
        const editForm = document.getElementById('formEditTelur');

        function populateEditModal(trigger) {
            if (!trigger || !editForm) return;
            editForm.setAttribute('action', trigger.getAttribute('data-update-url') || '');
            document.getElementById('editTelurRecipient').textContent = trigger.getAttribute('data-recipient') || '-';
            document.getElementById('editTelurDate').value = trigger.getAttribute('data-date') || '';
            document.getElementById('editTelurQuantity').value = trigger.getAttribute('data-quantity') || 1;
            const rawMethod = trigger.getAttribute('data-method') || 'diantar_langsung';
            document.getElementById('editTelurMethod').value = ALLOWED_METHODS.includes(rawMethod) ? rawMethod : 'diantar_langsung';
            document.getElementById('editTelurNotes').value = trigger.getAttribute('data-notes') || '';
            document.getElementById('editTelurPhotoHint').textContent = trigger.getAttribute('data-has-photo') === '1'
                ? 'Foto bukti sudah tersimpan. Kosongkan jika tidak ingin mengganti foto (JPG/PNG/WebP, maks 5MB).'
                : 'Belum ada foto bukti. Unggah foto baru jika diperlukan (JPG/PNG/WebP, maks 5MB).';
        }

        if (editModalEl) {
            editModalEl.addEventListener('show.bs.modal', function (event) {
                if (event.relatedTarget) {
                    populateEditModal(event.relatedTarget);
                }
            });
        }

        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.btn-edit-telur');
            if (btn) {
                populateEditModal(btn);
            }
        });

        if (editForm) {
            editForm.addEventListener('submit', function (e) {
                const action = editForm.getAttribute('action') || '';
                if (!action || action.endsWith('/telur')) {
                    e.preventDefault();
                    alert('Gagal menentukan data distribusi telur yang akan diubah. Silakan muat ulang halaman dan klik tombol Edit kembali.');
                }
            });
        }
    })();
</script>
@endpush
@endsection
