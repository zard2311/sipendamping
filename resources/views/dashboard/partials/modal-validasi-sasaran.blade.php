<!-- Modal Validasi Sasaran oleh ASN Pendamping -->
<div class="modal fade" id="modalValidasi{{ $assign->id }}" tabindex="-1" aria-labelledby="modalValidasiLabel{{ $assign->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light border-bottom">
                <h6 class="modal-title fw-bold text-dark" id="modalValidasiLabel{{ $assign->id }}">
                    <i class="bi bi-patch-check-fill text-primary me-2"></i>Validasi Kelayakan & Kesesuaian Data Sasaran
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('allocations.validate-target', $assign->id) }}" method="POST">
                @csrf
                <div class="modal-body p-4 text-start">
                    <!-- Ringkasan Sasaran -->
                    <div class="p-3 bg-light rounded-3 mb-3 border">
                        <div class="row g-2 align-items-center">
                            <div class="col-md-7 col-12">
                                <div class="small text-muted mb-1">Sasaran Terdata:</div>
                                @forelse($assign->items as $item)
                                    @if($item->target_type === 'child' && $item->child)
                                        <div class="fw-bold text-dark fs-6">
                                            <span class="text-primary me-1">👶</span>{{ $item->child->member->name }}
                                            <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 ms-1 py-1 px-2 fw-semibold" style="font-size: 0.75rem;">
                                                Balita Gizi Kurang ({{ $item->child->age_in_months }} Bulan)
                                            </span>
                                        </div>
                                    @elseif($item->target_type === 'pregnant_mother' && $item->pregnantMother)
                                        <div class="fw-bold text-dark fs-6">
                                            <span class="text-danger me-1">🤰</span>{{ $item->pregnantMother->member->name }}
                                            <span class="badge bg-warning bg-opacity-10 text-dark border border-warning border-opacity-25 ms-1 py-1 px-2 fw-semibold" style="font-size: 0.75rem;">
                                                Ibu Hamil KEK @if($item->pregnantMother->initial_lila)(LiLA: {{ $item->pregnantMother->initial_lila }} cm)@endif
                                            </span>
                                        </div>
                                    @endif
                                @empty
                                    <div class="fw-bold text-dark">{{ $assign->family->head_of_family_name }}</div>
                                @endforelse
                                <div class="small text-muted mt-1">
                                    <i class="bi bi-person text-secondary me-1"></i>KK: <strong>{{ $assign->family->head_of_family_name }}</strong> (No. KK: {{ $assign->family->family_card_number }})
                                </div>
                            </div>
                            <div class="col-md-5 col-12 text-md-end border-start-md ps-md-3">
                                <div class="small text-muted mb-1">Alamat Domisili:</div>
                                <div class="small fw-semibold text-dark">{{ $assign->family->village->name ?? '-' }}, Kec. {{ $assign->family->village->subDistrict->name ?? '-' }}</div>
                                <div class="small text-secondary" style="font-size: 0.75rem;">{{ $assign->family->clean_address ?: $assign->family->address }}</div>
                            </div>
                        </div>
                    </div>

                    <!-- Panduan Validasi -->
                    <div class="alert alert-info py-2 px-3 small mb-3">
                        <i class="bi bi-info-circle-fill me-1"></i>
                        Validasi ini digunakan untuk memastikan kondisi riil sasaran di lapangan, seperti mengantisipasi ibu hamil yang sudah melahirkan, keluarga mampu secara ekonomi, atau sasaran yang telah pindah domisili.
                    </div>

                    <!-- Pilihan Status Validasi -->
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark mb-2">
                            <i class="bi bi-check2-circle text-primary me-1"></i>Pilih Status Validitas Data Lapangan:
                        </label>
                        <div class="row g-2">
                            <!-- Opsi 1: Data Valid -->
                            <div class="col-md-6 col-12">
                                <label class="border rounded-3 p-3 d-block cursor-pointer option-card h-100 {{ $assign->validation_status === 'valid' ? 'border-success bg-success bg-opacity-10' : '' }}" for="status_valid_{{ $assign->id }}" style="cursor: pointer;">
                                    <div class="form-check m-0">
                                        <input class="form-check-input" type="radio" name="validation_status" id="status_valid_{{ $assign->id }}" value="valid" 
                                            {{ ($assign->validation_status === 'valid' || empty($assign->validation_status)) ? 'checked' : '' }}
                                            onchange="toggleValidationReason('{{ $assign->id }}')">
                                        <div class="ms-2">
                                            <div class="fw-bold text-success">
                                                <i class="bi bi-patch-check-fill me-1"></i> Data Valid & Layak
                                            </div>
                                            <small class="text-muted d-block mt-1" style="font-size: 0.78rem;">
                                                Kondisi lapangan sesuai kriteria program. Sasaran berdomisili di tempat dan layak mendapatkan intervensi pendampingan & PMT telur.
                                            </small>
                                        </div>
                                    </div>
                                </label>
                            </div>

                            <!-- Opsi 2: Data Tidak Sesuai / Invalid -->
                            <div class="col-md-6 col-12">
                                <label class="border rounded-3 p-3 d-block cursor-pointer option-card h-100 {{ $assign->validation_status === 'invalid' ? 'border-danger bg-danger bg-opacity-10' : '' }}" for="status_invalid_{{ $assign->id }}" style="cursor: pointer;">
                                    <div class="form-check m-0">
                                        <input class="form-check-input" type="radio" name="validation_status" id="status_invalid_{{ $assign->id }}" value="invalid" 
                                            {{ $assign->validation_status === 'invalid' ? 'checked' : '' }}
                                            onchange="toggleValidationReason('{{ $assign->id }}')">
                                        <div class="ms-2">
                                            <div class="fw-bold text-danger">
                                                <i class="bi bi-exclamation-triangle-fill me-1"></i> Tidak Sesuai / Tidak Valid
                                            </div>
                                            <small class="text-muted d-block mt-1" style="font-size: 0.78rem;">
                                                Kondisi lapangan tidak sesuai syarat (misal: ibu sudah melahirkan, keluarga mampu, pindah domisili, atau tidak ditemukan).
                                            </small>
                                        </div>
                                    </div>
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Bagian Alasan Ketidaksesuaian (Muncul jika pilih Tidak Sesuai) -->
                    <div id="reason_container_{{ $assign->id }}" class="p-3 bg-danger bg-opacity-10 border border-danger border-opacity-25 rounded-3 mb-3" style="display: {{ $assign->validation_status === 'invalid' ? 'block' : 'none' }};">
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-danger mb-1">
                                <i class="bi bi-question-circle me-1"></i>Alasan Ketidaksesuaian Data:
                            </label>
                            <select class="form-select form-select-sm" name="validation_reason" id="validation_reason_{{ $assign->id }}">
                                <option value="">-- Pilih Alasan Ketidaksesuaian --</option>
                                <option value="ibu_sudah_melahirkan" {{ $assign->validation_reason === 'ibu_sudah_melahirkan' ? 'selected' : '' }}>
                                    🤰 Ibu Hamil Sudah Melahirkan (Bukan Bumil Aktif Lagi)
                                </option>
                                <option value="keluarga_mampu" {{ $assign->validation_reason === 'keluarga_mampu' ? 'selected' : '' }}>
                                    💰 Gizi Kurang tapi Keluarga Mampu (Ekonomi Mampu / Bukan Sasaran Bantuan)
                                </option>
                                <option value="pindah_domisili" {{ $assign->validation_reason === 'pindah_domisili' ? 'selected' : '' }}>
                                    🚚 Sasaran Sudah Pindah Domisili / Alamat Tidak di Wilayah Ini
                                </option>
                                <option value="meninggal" {{ $assign->validation_reason === 'meninggal' ? 'selected' : '' }}>
                                    🕊️ Sasaran Meninggal Dunia
                                </option>
                                <option value="tidak_ditemukan" {{ $assign->validation_reason === 'tidak_ditemukan' ? 'selected' : '' }}>
                                    🔍 Alamat / Sasaran Tidak Ditemukan di Lapangan
                                </option>
                                <option value="lainnya" {{ $assign->validation_reason === 'lainnya' ? 'selected' : '' }}>
                                    📝 Lainnya (Tuliskan pada Catatan)
                                </option>
                            </select>
                        </div>

                        <!-- Opsi Tindakan Lanjutan Jika Tidak Valid -->
                        <div>
                            <label class="form-label small fw-bold text-danger mb-1">
                                <i class="bi bi-arrow-repeat me-1"></i>Tindakan Setelah Validasi:
                            </label>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="action_after_invalid" id="action_release_{{ $assign->id }}" value="release" checked>
                                <label class="form-check-label small text-dark fw-semibold" for="action_release_{{ $assign->id }}">
                                    Lepaskan sasaran ini dari daftar & kembalikan kuota saya agar saya dapat memilih sasaran pengganti yang valid <span class="badge bg-success text-white ms-1">Disarankan</span>
                                </label>
                            </div>
                            <div class="form-check mt-1">
                                <input class="form-check-input" type="radio" name="action_after_invalid" id="action_keep_{{ $assign->id }}" value="keep">
                                <label class="form-check-label small text-muted" for="action_keep_{{ $assign->id }}">
                                    Simpan status validasi saja (sasaran tetap ada di daftar pendampingan saya dengan status Tidak Valid)
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Catatan Verifikasi Lapangan -->
                    <div class="mb-2">
                        <label class="form-label small fw-bold text-dark mb-1">
                            <i class="bi bi-pencil-square text-secondary me-1"></i>Catatan Verifikasi / Keterangan Tambahan: <span class="text-muted fw-normal">(Opsional)</span>
                        </label>
                        <textarea class="form-control" name="validation_notes" rows="2" placeholder="Contoh: Sudah melahirkan bayi perempuan sehat pada tanggal 20 Oktober 2026, atau telah pindah ke kabupaten lain...">{{ $assign->validation_notes }}</textarea>
                    </div>
                </div>

                <div class="modal-footer bg-light border-top py-2 px-4">
                    <button type="button" class="btn btn-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">
                        Batal
                    </button>
                    <button type="submit" class="btn btn-primary btn-sm rounded-pill px-4 fw-bold">
                        <i class="bi bi-check-lg me-1"></i> Simpan Hasil Validasi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
