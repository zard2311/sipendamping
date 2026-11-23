@php
    $child = $assign->items?->firstWhere('target_type', 'child')?->child;
    $bumil = $assign->items?->firstWhere('target_type', 'pregnant_mother')?->pregnantMother;
    $isBumil = (bool) $bumil;
    $targetName = $child?->member?->name ?? ($bumil?->member?->name ?? ($assign->family?->head_of_family_name ?? '-'));
    $family = $assign->family;
    $asnProfile = $assign->asnProfile ?? Auth::user()?->asnProfile;
    $allHistories = $assign->checklistAssessments ? $assign->checklistAssessments->sortByDesc('assessment_date') : collect();
    $countHistories = $allHistories->count();
    $latestTilik = $allHistories->first();

    // 1. Instrumen Baku Balita Gizi Kurang (28 Butir - Format BAHAN DATABASE)
    $checklistBalita = [
        'I. KUNJUNGAN DAN PENDAMPINGAN KELUARGA' => [
            1 => 'ASN melakukan kunjungan atau kontak pendampingan dengan keluarga',
            2 => 'Kondisi dan kendala keluarga dalam memenuhi kebutuhan balita telah diidentifikasi',
            3 => 'Orang tua/wali memahami tujuan intervensi gizi yang diberikan',
            4 => 'Keluarga bersedia mengikuti pemantauan pertumbuhan dan tindak lanjut'
        ],
        'II. KEPATUHAN KONSUMSI INTERVENSI PANGAN' => [
            5 => 'Bantuan/intervensi pangan diterima sesuai jadwal yang ditetapkan',
            6 => 'Balita mengonsumsi pangan intervensi sesuai anjuran petugas',
            7 => 'Frekuensi dan keteraturan konsumsi dipantau',
            8 => 'Kendala konsumsi (menolak makanan, bosan, atau kesulitan makan) telah diidentifikasi',
            9 => 'Keluarga memahami penyimpanan dan pengolahan pangan yang aman'
        ],
        'III. POLA MAKAN DAN ASUPAN BALITA' => [
            10 => 'Jenis makanan yang dikonsumsi balita telah ditanyakan',
            11 => 'Frekuensi makan utama dan selingan telah ditanyakan',
            12 => 'Jumlah atau porsi makanan yang dikonsumsi telah dinilai secara sederhana',
            13 => 'Variasi makanan, termasuk sumber protein hewani/nabati, sayur, dan buah, ditinjau sesuai usia anak',
            14 => 'Keluarga mendapat edukasi pemberian makan sesuai usia dan anjuran tenaga kesehatan'
        ],
        'IV. PEMANTAUAN PERTUMBUHAN DAN STATUS KESEHATAN' => [
            15 => 'Balita mengikuti penimbangan berat badan sesuai jadwal',
            16 => 'Pengukuran panjang/tinggi badan dilakukan sesuai jadwal dan prosedur',
            17 => 'Hasil pengukuran tercatat dalam Buku KIA atau catatan pertumbuhan',
            18 => 'Perubahan berat badan dibandingkan dengan hasil pengukuran sebelumnya',
            19 => 'Keluhan atau gangguan kesehatan balita telah ditanyakan kepada keluarga',
            20 => 'Balita dengan masalah pertumbuhan/keluhan kesehatan diarahkan ke Puskesmas/tenaga kesehatan bila diperlukan'
        ],
        'V. POLA ASUH DAN PERILAKU HIDUP SEHAT' => [
            21 => 'Pengasuh menerapkan praktik pemberian makan sesuai usia dan kemampuan anak',
            22 => 'Keluarga memperhatikan kebersihan tangan, alat makan, dan pengolahan makanan',
            23 => 'Ketersediaan air bersih dan sanitasi dasar telah ditinjau',
            24 => 'Keluarga memahami pentingnya imunisasi, pemantauan kesehatan, dan pengobatan sesuai anjuran tenaga kesehatan'
        ],
        'VI. KOORDINASI DAN TINDAK LANJUT' => [
            25 => 'Hasil pendampingan dikoordinasikan dengan kader Posyandu/Puskesmas sesuai kebutuhan',
            26 => 'Kendala sosial/ekonomi yang membutuhkan dukungan lintas sektor telah diidentifikasi',
            27 => 'Tindak lanjut disepakati bersama keluarga dan pihak terkait',
            28 => 'Jadwal pemantauan atau kunjungan berikutnya telah ditetapkan'
        ]
    ];

    // 2. Instrumen Baku Ibu Hamil KEK / Risiko KEK (20 Butir - Format BAHAN DATABASE)
    $checklistBumil = [
        '1. DUKUNGAN DAN KONDISI KELUARGA' => [
            1 => 'Ibu/keluarga dapat ditemui dan bersedia berbincang.',
            2 => 'Ibu ditanya secara sederhana tentang kondisi dan kebutuhan yang sedang dihadapi.',
            3 => 'Keluarga mengetahui bahwa ibu perlu mendapat dukungan makanan bergizi selama kehamilan.',
            4 => 'Jika ada kendala biaya, akses makanan, atau dukungan keluarga, kendala dicatat untuk dibantu dicarikan solusi/koordinasi.'
        ],
        '2. DUKUNGAN KONSUMSI MAKANAN DAN TELUR PROGRAM' => [
            5 => 'Ibu/keluarga mengetahui cara memperoleh telur sesuai mekanisme Program Jabar Sadulur.',
            6 => 'Ibu/keluarga menyampaikan apakah telur yang diterima dikonsumsi oleh ibu sesuai anjuran program.',
            7 => 'Ditanyakan apakah telur dibagikan/dikonsumsi oleh anggota keluarga lain atau ada kendala sehingga ibu tidak mendapat bagian.',
            8 => 'Ibu didorong makan beragam sesuai kemampuan, termasuk sumber protein seperti telur, ikan, ayam, daging, tahu, atau tempe.',
            9 => 'Ditanyakan apakah ibu mengalami kesulitan makan, mual/muntah berat, atau tidak nafsu makan yang mengganggu asupan.'
        ],
        '3. PEMERIKSAAN KEHAMILAN DAN TINDAK LANJUT' => [
            10 => 'Ibu ditanya apakah sudah melakukan pemeriksaan kehamilan (ANC) sesuai jadwal dari bidan/Puskesmas.',
            11 => 'Ibu diingatkan untuk mengikuti jadwal kontrol dan arahan bidan/dokter.',
            12 => 'Ibu ditanya apakah sudah menerima dan mengonsumsi tablet tambah darah/suplemen yang diberikan tenaga kesehatan sesuai arahan.',
            13 => 'Jika ibu belum kontrol atau kesulitan mengakses layanan, pendamping membantu menghubungi bidan/Puskesmas.',
            14 => 'Jika ada keluhan atau tanda bahaya, pendamping segera mengarahkan ibu menghubungi bidan/Puskesmas atau layanan gawat darurat.'
        ],
        '4. DUKUNGAN KELUARGA DAN KEBIASAAN SEHAT' => [
            15 => 'Keluarga didorong membantu menyediakan makanan dan memberi kesempatan ibu beristirahat.',
            16 => 'Ibu/keluarga diingatkan menjaga kebersihan makanan dan minum air yang aman.',
            17 => 'Ibu/keluarga mengetahui siapa yang dapat dihubungi bila membutuhkan bantuan.'
        ],
        '5. KOORDINASI DAN PENCATATAN' => [
            18 => 'Kendala utama ibu dicatat secara singkat.',
            19 => 'Jika diperlukan, pendamping berkoordinasi dengan bidan/Puskesmas atau petugas program.',
            20 => 'Rencana tindak lanjut dan waktu pemantauan berikutnya disepakati.'
        ]
    ];

    $sections = $isBumil ? $checklistBumil : $checklistBalita;
@endphp

<!-- Modal Lengkap Daftar Tilik Pemantauan Pendampingan ASN Sesuai Bahan Database -->
<div class="modal fade" id="modalDaftarTilik{{ $assign->id }}" tabindex="-1" aria-labelledby="modalDaftarTilikLabel{{ $assign->id }}" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <form action="{{ route('checklist.store') }}" method="POST" class="modal-content border-0 shadow">
            @csrf
            <input type="hidden" name="assignment_id" value="{{ $assign->id }}">

            <!-- Modal Header -->
            <div class="modal-header {{ $isBumil ? 'bg-success' : 'bg-primary' }} text-white sticky-top">
                <div>
                    <h5 class="modal-title fw-bold m-0" id="modalDaftarTilikLabel{{ $assign->id }}">
                        <i class="bi bi-clipboard2-check-fill me-2"></i>
                        @if($isBumil)
                            DAFTAR TILIK PEMANTAUAN PENDAMPINGAN ASN — IBU HAMIL KEK / RISIKO KEK
                        @else
                            DAFTAR TILIK PEMANTAUAN PENDAMPINGAN ASN — BALITA GIZI KURANG
                        @endif
                    </h5>
                    <div class="d-flex align-items-center gap-2 mt-1">
                        <small class="text-white-50">Instrumen Baku Dokumen Pendampingan TPPS Provinsi Jawa Barat</small>
                        @if($countHistories > 0)
                            <span class="badge bg-warning text-dark px-2 py-0" style="font-size: 0.725rem;">
                                <i class="bi bi-clock-history me-1"></i> {{ $countHistories }}x Skrining Tersimpan (Terakhir: {{ \Carbon\Carbon::parse($latestTilik->assessment_date)->format('d/m/Y') }})
                            </span>
                        @endif
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="submit" class="btn btn-warning text-dark btn-sm rounded-pill px-3 fw-bold shadow-sm">
                        <i class="bi bi-save me-1"></i> Simpan
                    </button>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>

            <!-- Modal Body Scrollable -->
            <div class="modal-body p-4 text-start">
                
                @if($countHistories > 0)
                    <div class="card border border-success-subtle bg-success bg-opacity-10 mb-4 shadow-sm">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-bold text-success" style="font-size: 0.875rem;">
                                    <i class="bi bi-journal-check me-1"></i> Riwayat Hasil Skrining ({{ $countHistories }} Kali Pemantauan):
                                </span>
                                <span class="badge bg-success text-white" style="font-size: 0.725rem;">
                                    {{ $countHistories }}x Tersimpan
                                </span>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach($allHistories as $idx => $hist)
                                    <div class="badge bg-white text-dark border px-3 py-2 rounded-3 text-start shadow-xs" style="font-size: 0.75rem;">
                                        <div class="d-flex align-items-center gap-1 text-success fw-bold">
                                            <i class="bi bi-calendar-check-fill"></i>
                                            {{ \Carbon\Carbon::parse($hist->assessment_date)->format('d/m/Y') }}
                                            @if(isset($hist->rekapitulasi['kunjungan_ke']))
                                                <span class="badge bg-light text-secondary border ms-1">Kunjungan ke-{{ $hist->rekapitulasi['kunjungan_ke'] }}</span>
                                            @endif
                                        </div>
                                        @if($isBumil && !empty($hist->rekapitulasi['lila_akhir']))
                                            <div class="text-muted mt-1">
                                                LiLA: <strong>{{ $hist->rekapitulasi['lila_akhir'] }} cm</strong>
                                                @if(!empty($hist->rekapitulasi['kepatuhan_konsumsi']))
                                                    | {{ $hist->rekapitulasi['kepatuhan_konsumsi'] }}
                                                @endif
                                            </div>
                                        @elseif(!$isBumil && !empty($hist->rekapitulasi['bb_akhir']))
                                            <div class="text-muted mt-1">
                                                BB: <strong>{{ $hist->rekapitulasi['bb_akhir'] }} kg</strong>
                                                @if(!empty($hist->rekapitulasi['tb_akhir']))
                                                    | TB: <strong>{{ $hist->rekapitulasi['tb_akhir'] }} cm</strong>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                            <div class="small text-muted mt-2 fst-italic">
                                <i class="bi bi-info-circle me-1"></i> Untuk mencatat hasil skrining baru, sesuaikan <strong>Tanggal Kunjungan / Pemantauan</strong> pada formulir di bawah ini lalu klik <strong>Simpan</strong>.
                            </div>
                        </div>
                    </div>
                @endif
                
                @if($isBumil)
                    <!-- ========================================================================= -->
                    <!-- FORMAT 1: IBU HAMIL KEK / RISIKO KEK (Sesuai BAHAN DATABASE DOCX)          -->
                    <!-- ========================================================================= -->
                    <div class="p-3 bg-light rounded-3 mb-4 border">
                        <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">
                            <i class="bi bi-person-heart text-success me-2"></i>A. IDENTITAS PEMANTAUAN IBU HAMIL
                        </h6>
                        <div class="row g-3 small">
                            <div class="col-md-3">
                                <label class="text-muted fw-semibold d-block">Nama Ibu Hamil:</label>
                                <div class="text-dark fw-bold fs-6">
                                    🤰 {{ $targetName }}
                                    <span class="badge bg-warning text-dark ms-1" style="font-size: 0.7rem;">Ibu Hamil KEK</span>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label class="text-muted fw-semibold d-block">Usia Kehamilan (Minggu):</label>
                                <input type="number" name="usia_kehamilan" class="form-control form-control-sm mt-1" 
                                    placeholder="Contoh: 16" 
                                    value="{{ $latestTilik?->rekapitulasi['usia_kehamilan'] ?? ($bumil?->gestational_age_weeks_init ?? '') }}">
                            </div>
                            <div class="col-md-3">
                                <label class="text-muted fw-semibold d-block">Alamat / Desa:</label>
                                <div class="text-dark">{{ $family?->address ?? '-' }}</div>
                            </div>
                            <div class="col-md-3">
                                <label class="text-muted fw-semibold d-block">Tanggal Kunjungan / Pemantauan:</label>
                                <input type="date" name="assessment_date" class="form-control form-control-sm mt-1" value="{{ date('Y-m-d') }}" required>
                            </div>

                            <div class="col-md-3">
                                <label class="text-muted fw-semibold d-block">Nama Pendamping ASN:</label>
                                <div class="text-dark fw-semibold">{{ $asnProfile?->name ?? '-' }}</div>
                                <small class="text-muted">NIP: {{ $asnProfile?->nip ?? '-' }} ({{ $asnProfile?->opd?->name ?? '-' }})</small>
                            </div>
                            <div class="col-md-3">
                                <label class="text-muted fw-semibold d-block">Kontak Bidan / Puskesmas:</label>
                                <input type="text" name="kontak_faskes" class="form-control form-control-sm mt-1" 
                                    placeholder="Nama Puskesmas / Bidan Desa..." 
                                    value="{{ $latestTilik?->rekapitulasi['kontak_faskes'] ?? ($family?->work_area_text ?: '') }}">
                            </div>
                            <div class="col-md-3">
                                <label class="text-muted fw-semibold d-block">Periode Pemantauan:</label>
                                <div class="text-dark fw-semibold mt-1">
                                    <span class="badge bg-info bg-opacity-10 text-primary border border-primary-subtle">
                                        {{ $assign->progress_info['badge_label'] ?? 'Standar 3 Bulan' }}
                                    </span>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label class="text-muted fw-semibold d-block">Kunjungan ke-:</label>
                                <input type="number" name="kunjungan_ke" class="form-control form-control-sm mt-1" 
                                    value="{{ $countHistories > 0 ? ($countHistories + 1) : 1 }}" min="1">
                            </div>
                        </div>
                    </div>

                    <!-- B. DAFTAR TILIK PENDAMPINGAN BUMIL (20 Hal yang Dipantau) -->
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="fw-bold text-dark m-0">B. DAFTAR TILIK PENDAMPINGAN IBU HAMIL KEK</h6>
                        <small class="text-muted fst-italic">Beri tanda centang pada satu pilihan. N/A = tidak berlaku/tidak relevan pada kunjungan ini.</small>
                    </div>

                    <div class="table-responsive mb-4">
                        <table class="table table-bordered table-sm align-middle">
                            <thead class="table-secondary small text-center">
                                <tr>
                                    <th style="width: 5%;">No.</th>
                                    <th style="width: 60%;">Hal yang Dipantau</th>
                                    <th style="width: 15%;">Penilaian</th>
                                    <th style="width: 20%;">Catatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($checklistBumil as $sectionTitle => $items)
                                    <tr class="table-light">
                                        <td colspan="4" class="fw-bold text-dark py-2">{{ $sectionTitle }}</td>
                                    </tr>
                                    @foreach($items as $no => $question)
                                        @php
                                            $prevStatus = $latestTilik?->answers[$no]['status'] ?? 'ya';
                                            $prevNote = $latestTilik?->answers[$no]['notes'] ?? '';
                                        @endphp
                                        <tr>
                                            <td class="text-center fw-bold">{{ $no }}</td>
                                            <td class="small">{{ $question }}</td>
                                            <td class="text-center">
                                                <div class="btn-group btn-group-sm" role="group">
                                                    <input type="radio" class="btn-check" name="answers[{{ $no }}][status]" id="ya_b_{{ $assign->id }}_{{ $no }}" value="ya" {{ $prevStatus === 'ya' ? 'checked' : '' }}>
                                                    <label class="btn btn-outline-success px-2 py-0" for="ya_b_{{ $assign->id }}_{{ $no }}">Ya</label>

                                                    <input type="radio" class="btn-check" name="answers[{{ $no }}][status]" id="tidak_b_{{ $assign->id }}_{{ $no }}" value="tidak" {{ $prevStatus === 'tidak' ? 'checked' : '' }}>
                                                    <label class="btn btn-outline-danger px-2 py-0" for="tidak_b_{{ $assign->id }}_{{ $no }}">Tidak</label>

                                                    <input type="radio" class="btn-check" name="answers[{{ $no }}][status]" id="na_b_{{ $assign->id }}_{{ $no }}" value="na" {{ $prevStatus === 'na' ? 'checked' : '' }}>
                                                    <label class="btn btn-outline-secondary px-2 py-0" for="na_b_{{ $assign->id }}_{{ $no }}">N/A</label>
                                                </div>
                                            </td>
                                            <td>
                                                <input type="text" name="answers[{{ $no }}][notes]" class="form-control form-control-sm" placeholder="Catatan opsional..." value="{{ $prevNote }}">
                                            </td>
                                        </tr>
                                    @endforeach
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- Pengukuran Fisik Ibu Hamil KEK (LiLA & Kepatuhan PMT/TTD) -->
                    <div class="p-3 bg-light rounded-3 mb-4 border">
                        <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">PENGUKURAN LILA & EVALUASI GIZI BUMIL</h6>
                        <div class="row g-3 small">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">LiLA Awal Pendampingan (cm):</label>
                                <input type="number" step="0.1" name="rekap_lila_awal" class="form-control form-control-sm" value="{{ $latestTilik?->rekapitulasi['lila_awal'] ?? ($bumil?->initial_lila ?? 21.0) }}">
                                <small class="text-muted">*Batas KEK: LiLA &lt; 23,5 cm</small>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">LiLA Terakhir / Terkini (cm):</label>
                                <input type="number" step="0.1" name="rekap_lila_akhir" class="form-control form-control-sm" placeholder="Contoh: 23.5" value="{{ $latestTilik?->rekapitulasi['lila_akhir'] ?? '' }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Kepatuhan Konsumsi Telur & TTD:</label>
                                @php $kepBumil = $latestTilik?->rekapitulasi['kepatuhan_konsumsi'] ?? 'Sangat Patuh'; @endphp
                                <select name="rekap_kepatuhan_konsumsi" class="form-select form-select-sm">
                                    <option value="Sangat Patuh" {{ $kepBumil === 'Sangat Patuh' ? 'selected' : '' }}>Sangat Patuh (Setiap Hari)</option>
                                    <option value="Cukup Patuh" {{ $kepBumil === 'Cukup Patuh' ? 'selected' : '' }}>Cukup Patuh</option>
                                    <option value="Kurang Patuh" {{ $kepBumil === 'Kurang Patuh' ? 'selected' : '' }}>Kurang Patuh / Jarang</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- C. CATATAN SINGKAT DAN TINDAK LANJUT IBU HAMIL (Sesuai BAHAN DATABASE DOCX) -->
                    <div class="p-3 border rounded-3 mb-3 bg-white">
                        <h6 class="fw-bold text-dark mb-3">C. CATATAN SINGKAT DAN TINDAK LANJUT</h6>
                        
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Kendala / Kebutuhan Ibu yang Ditemukan:</label>
                            <textarea name="kendala_ibu" class="form-control form-control-sm" rows="2" placeholder="Tuliskan kendala mual/muntah, nafsu makan, ekonomi, atau dukungan keluarga...">{{ $latestTilik?->temuan_utama ?? ($latestTilik?->rekapitulasi['kendala_ibu'] ?? '') }}</textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-bold">Bantuan atau Koordinasi yang Dilakukan:</label>
                            <textarea name="bantuan_koordinasi" class="form-control form-control-sm" rows="2" placeholder="Bantuan pemberian 2 butir telur, edukasi gizi, kontak bidan/Puskesmas...">{{ $latestTilik?->rekapitulasi['bantuan_koordinasi'] ?? '' }}</textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-bold">Hal yang Perlu Ditindaklanjuti dan Oleh Siapa:</label>
                            <textarea name="tindak_lanjut" class="form-control form-control-sm" rows="2" placeholder="Rencana aksi dan pihak penanggung jawab (Bidan/Puskesmas/Keluarga/ASN)...">{{ $latestTilik?->tindak_lanjut ?? '' }}</textarea>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Rencana Tanggal Pemantauan Berikutnya:</label>
                                <input type="date" name="jadwal_berikutnya" class="form-control form-control-sm" value="{{ $latestTilik?->jadwal_berikutnya ? \Carbon\Carbon::parse($latestTilik->jadwal_berikutnya)->format('Y-m-d') : date('Y-m-d', strtotime('+7 days')) }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">D. Konfirmasi Pendampingan:</label>
                                <div class="p-2 bg-light rounded border text-muted small">
                                    ASN Pendamping: <strong>{{ $asnProfile?->name ?? '-' }}</strong> | Sasaran: <strong>{{ $targetName }}</strong>
                                </div>
                            </div>
                        </div>
                    </div>

                @else
                    <!-- ========================================================================= -->
                    <!-- FORMAT 2: BALITA GIZI KURANG (Sesuai BAHAN DATABASE DOCX)                  -->
                    <!-- ========================================================================= -->
                    <div class="p-3 bg-light rounded-3 mb-4 border">
                        <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">
                            <i class="bi bi-person-badge text-primary me-2"></i>A. IDENTITAS SASARAN BALITA
                        </h6>
                        <div class="row g-3 small">
                            <div class="col-md-3">
                                <label class="text-muted fw-semibold d-block">Nama Balita:</label>
                                <div class="text-dark fw-bold fs-6">
                                    👶 {{ $targetName }}
                                    <span class="badge bg-primary ms-1" style="font-size: 0.7rem;">Gizi Kurang</span>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label class="text-muted fw-semibold d-block">Tanggal Lahir / Usia:</label>
                                <div class="text-dark">
                                    {{ $child?->member?->birth_date ? \Carbon\Carbon::parse($child->member->birth_date)->format('d/m/Y') : '-' }}
                                    <span class="text-muted">({{ $child?->age_in_months ?? '-' }} Bulan)</span>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label class="text-muted fw-semibold d-block">Nama Orang Tua / Wali:</label>
                                <div class="text-dark fw-semibold">{{ $family?->head_of_family_name ?? '-' }}</div>
                            </div>
                            <div class="col-md-3">
                                <label class="text-muted fw-semibold d-block">Alamat / Desa / Kelurahan:</label>
                                <div class="text-dark">{{ $family?->address ?? '-' }}</div>
                            </div>

                            <div class="col-md-3">
                                <label class="text-muted fw-semibold d-block">Puskesmas / Posyandu:</label>
                                <div class="text-primary fw-semibold">{{ $family?->work_area_text ?: ($family?->village?->name ?? '-') }}</div>
                            </div>
                            <div class="col-md-3">
                                <label class="text-muted fw-semibold d-block">Kategori Sasaran:</label>
                                <div class="text-danger fw-bold">Balita Gizi Kurang</div>
                            </div>
                            <div class="col-md-3">
                                <label class="text-muted fw-semibold d-block">Tanggal Pendampingan:</label>
                                <input type="date" name="assessment_date" class="form-control form-control-sm mt-1" value="{{ date('Y-m-d') }}" required>
                            </div>
                            <div class="col-md-3">
                                <label class="text-muted fw-semibold d-block">Kunjungan ke-:</label>
                                <input type="number" name="kunjungan_ke" class="form-control form-control-sm mt-1" 
                                    value="{{ $countHistories > 0 ? ($countHistories + 1) : 1 }}" min="1">
                            </div>
                            <div class="col-md-6">
                                <label class="text-muted fw-semibold d-block">Nama ASN Pendamping:</label>
                                <div class="text-dark fw-semibold">{{ $asnProfile?->name ?? '-' }} (NIP: {{ $asnProfile?->nip ?? '-' }})</div>
                                <small class="text-muted">{{ $asnProfile?->opd?->name ?? '-' }}</small>
                            </div>
                        </div>
                    </div>

                    <!-- B. DAFTAR TILIK PEMANTAUAN BALITA (28 Aspek Standar dalam 6 Bagian) -->
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="fw-bold text-dark m-0">B. DAFTAR TILIK PEMANTAUAN BALITA GIZI KURANG (28 ASPEK STANDAR)</h6>
                        <small class="text-muted fst-italic">Petunjuk: Beri tanda centang (✓) pada kolom Ya, Tidak, atau N/A. Tuliskan catatan bila diperlukan.</small>
                    </div>

                    <div class="table-responsive mb-4">
                        <table class="table table-bordered table-sm align-middle">
                            <thead class="table-secondary small text-center">
                                <tr>
                                    <th style="width: 5%;">No.</th>
                                    <th style="width: 55%;">Aspek yang Dipantau</th>
                                    <th style="width: 15%;">Penilaian</th>
                                    <th style="width: 25%;">Catatan / Tindak Lanjut</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($checklistBalita as $sectionTitle => $items)
                                    <tr class="table-light">
                                        <td colspan="4" class="fw-bold text-dark py-2">{{ $sectionTitle }}</td>
                                    </tr>
                                    @foreach($items as $no => $question)
                                        @php
                                            $prevStatus = $latestTilik?->answers[$no]['status'] ?? 'ya';
                                            $prevNote = $latestTilik?->answers[$no]['notes'] ?? '';
                                        @endphp
                                        <tr>
                                            <td class="text-center fw-bold">{{ $no }}</td>
                                            <td class="small">{{ $question }}</td>
                                            <td class="text-center">
                                                <div class="btn-group btn-group-sm" role="group">
                                                    <input type="radio" class="btn-check" name="answers[{{ $no }}][status]" id="ya_c_{{ $assign->id }}_{{ $no }}" value="ya" {{ $prevStatus === 'ya' ? 'checked' : '' }}>
                                                    <label class="btn btn-outline-success px-2 py-0" for="ya_c_{{ $assign->id }}_{{ $no }}">Ya</label>

                                                    <input type="radio" class="btn-check" name="answers[{{ $no }}][status]" id="tidak_c_{{ $assign->id }}_{{ $no }}" value="tidak" {{ $prevStatus === 'tidak' ? 'checked' : '' }}>
                                                    <label class="btn btn-outline-danger px-2 py-0" for="tidak_c_{{ $assign->id }}_{{ $no }}">Tidak</label>

                                                    <input type="radio" class="btn-check" name="answers[{{ $no }}][status]" id="na_c_{{ $assign->id }}_{{ $no }}" value="na" {{ $prevStatus === 'na' ? 'checked' : '' }}>
                                                    <label class="btn btn-outline-secondary px-2 py-0" for="na_c_{{ $assign->id }}_{{ $no }}">N/A</label>
                                                </div>
                                            </td>
                                            <td>
                                                <input type="text" name="answers[{{ $no }}][notes]" class="form-control form-control-sm" placeholder="Catatan opsional..." value="{{ $prevNote }}">
                                            </td>
                                        </tr>
                                    @endforeach
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- C. REKAPITULASI PERKEMBANGAN BALITA (Tabel Indikator Awal & Terakhir) -->
                    <div class="p-3 bg-light rounded-3 mb-4 border">
                        <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">C. REKAPITULASI PERKEMBANGAN BALITA</h6>
                        <div class="table-responsive mb-3">
                            <table class="table table-bordered table-sm bg-white small align-middle">
                                <thead class="table-secondary text-center">
                                    <tr>
                                        <th style="width: 35%;">Indikator</th>
                                        <th style="width: 25%;">Hasil Awal</th>
                                        <th style="width: 25%;">Hasil Terakhir</th>
                                        <th style="width: 15%;">Satuan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td class="fw-semibold">Berat Badan</td>
                                        <td>
                                            <input type="number" step="0.1" name="rekap_bb_awal" class="form-control form-control-sm" value="{{ $latestTilik?->rekapitulasi['bb_awal'] ?? ($child?->birth_weight ?? 2.9) }}">
                                        </td>
                                        <td>
                                            <input type="number" step="0.1" name="rekap_bb_akhir" class="form-control form-control-sm" placeholder="Contoh: 8.5" value="{{ $latestTilik?->rekapitulasi['bb_akhir'] ?? '' }}">
                                        </td>
                                        <td class="text-center text-muted">kg</td>
                                    </tr>
                                    <tr>
                                        <td class="fw-semibold">Panjang / Tinggi Badan</td>
                                        <td>
                                            <input type="number" step="0.1" name="rekap_tb_awal" class="form-control form-control-sm" placeholder="Contoh: 70.0" value="{{ $latestTilik?->rekapitulasi['tb_awal'] ?? '' }}">
                                        </td>
                                        <td>
                                            <input type="number" step="0.1" name="rekap_tb_akhir" class="form-control form-control-sm" placeholder="Contoh: 76.0" value="{{ $latestTilik?->rekapitulasi['tb_akhir'] ?? '' }}">
                                        </td>
                                        <td class="text-center text-muted">cm</td>
                                    </tr>
                                    <tr>
                                        <td class="fw-semibold">Status Pertumbuhan Menurut Tenaga Kesehatan</td>
                                        <td colspan="3">
                                            @php $statusGz = $latestTilik?->rekapitulasi['status_gizi'] ?? 'Gizi Kurang'; @endphp
                                            <select name="rekap_status_gizi" class="form-select form-select-sm">
                                                <option value="Gizi Kurang" {{ $statusGz === 'Gizi Kurang' ? 'selected' : '' }}>Gizi Kurang</option>
                                                <option value="Ada Perbaikan / Kenaikan BB" {{ $statusGz === 'Ada Perbaikan / Kenaikan BB' ? 'selected' : '' }}>Ada Perbaikan / Kenaikan BB</option>
                                                <option value="Normal / Baik" {{ $statusGz === 'Normal / Baik' ? 'selected' : '' }}>Normal / Baik</option>
                                            </select>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="fw-semibold">Kepatuhan Konsumsi Intervensi Telur</td>
                                        <td colspan="3">
                                            @php $kepChild = $latestTilik?->rekapitulasi['kepatuhan_konsumsi'] ?? 'Sangat Patuh'; @endphp
                                            <select name="rekap_kepatuhan_konsumsi" class="form-select form-select-sm">
                                                <option value="Sangat Patuh" {{ $kepChild === 'Sangat Patuh' ? 'selected' : '' }}>Sangat Patuh (Setiap Hari)</option>
                                                <option value="Cukup Patuh" {{ $kepChild === 'Cukup Patuh' ? 'selected' : '' }}>Cukup Patuh</option>
                                                <option value="Kurang Patuh" {{ $kepChild === 'Kurang Patuh' ? 'selected' : '' }}>Kurang Patuh / Jarang</option>
                                            </select>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="fw-semibold">Kendala Utama Keluarga</td>
                                        <td colspan="3">
                                            <input type="text" name="kendala_utama_keluarga" class="form-control form-control-sm" placeholder="Tuliskan kendala utama keluarga bila ada..." value="{{ $latestTilik?->rekapitulasi['kendala_utama_keluarga'] ?? '' }}">
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- D. HASIL PENDAMPINGAN DAN TINDAK LANJUT BALITA (Sesuai BAHAN DATABASE DOCX) -->
                    <div class="p-3 border rounded-3 mb-3 bg-white">
                        <h6 class="fw-bold text-dark mb-3">D. HASIL PENDAMPINGAN DAN TINDAK LANJUT</h6>
                        
                        <div class="mb-3">
                            <label class="form-label small fw-bold">1. Temuan Utama:</label>
                            <textarea name="temuan_utama" class="form-control form-control-sm" rows="2" placeholder="Tuliskan temuan perkembangan kondisi balita saat dikunjungi...">{{ $latestTilik?->temuan_utama ?? '' }}</textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-bold">2. Kendala (Beri tanda pada pilihan yang sesuai):</label>
                            @php $selKendala = $latestTilik?->kendala_options ?? []; @endphp
                            <div class="row g-2 small">
                                <div class="col-md-3 col-6">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="kendala_options[]" value="Keterbatasan pangan" id="knd1_{{ $assign->id }}" {{ in_array('Keterbatasan pangan', $selKendala) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="knd1_{{ $assign->id }}">Keterbatasan pangan</label>
                                    </div>
                                </div>
                                <div class="col-md-3 col-6">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="kendala_options[]" value="Balita sulit makan" id="knd2_{{ $assign->id }}" {{ in_array('Balita sulit makan', $selKendala) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="knd2_{{ $assign->id }}">Balita sulit makan</label>
                                    </div>
                                </div>
                                <div class="col-md-3 col-6">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="kendala_options[]" value="Ketidakpatuhan konsumsi" id="knd3_{{ $assign->id }}" {{ in_array('Ketidakpatuhan konsumsi', $selKendala) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="knd3_{{ $assign->id }}">Ketidakpatuhan konsumsi</label>
                                    </div>
                                </div>
                                <div class="col-md-3 col-6">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="kendala_options[]" value="Gangguan kesehatan" id="knd4_{{ $assign->id }}" {{ in_array('Gangguan kesehatan', $selKendala) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="knd4_{{ $assign->id }}">Gangguan kesehatan</label>
                                    </div>
                                </div>
                                <div class="col-md-3 col-6">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="kendala_options[]" value="Tidak hadir Posyandu" id="knd5_{{ $assign->id }}" {{ in_array('Tidak hadir Posyandu', $selKendala) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="knd5_{{ $assign->id }}">Tidak hadir Posyandu</label>
                                    </div>
                                </div>
                                <div class="col-md-3 col-6">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="kendala_options[]" value="Kendala ekonomi/sosial" id="knd6_{{ $assign->id }}" {{ in_array('Kendala ekonomi/sosial', $selKendala) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="knd6_{{ $assign->id }}">Kendala ekonomi/sosial</label>
                                    </div>
                                </div>
                                <div class="col-md-6 col-12">
                                    <input type="text" name="kendala_lainnya" class="form-control form-control-sm" placeholder="Lainnya: tuliskan kendala lain..." value="{{ $latestTilik?->kendala_lainnya ?? '' }}">
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-bold">3. Tindak Lanjut yang Disepakati:</label>
                            <textarea name="tindak_lanjut" class="form-control form-control-sm" rows="2" placeholder="Rencana aksi yang disepakati bersama keluarga sasaran...">{{ $latestTilik?->tindak_lanjut ?? '' }}</textarea>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-8">
                                <label class="form-label small fw-bold">4. Pihak yang Dilibatkan:</label>
                                @php $selPihak = $latestTilik?->pihak_terlibat ?? ['Keluarga', 'Kader Posyandu', 'Puskesmas']; @endphp
                                <div class="d-flex flex-wrap gap-3 small">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="pihak_terlibat[]" value="Keluarga" id="phk1_{{ $assign->id }}" {{ in_array('Keluarga', $selPihak) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="phk1_{{ $assign->id }}">Keluarga</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="pihak_terlibat[]" value="Kader Posyandu" id="phk2_{{ $assign->id }}" {{ in_array('Kader Posyandu', $selPihak) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="phk2_{{ $assign->id }}">Kader Posyandu</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="pihak_terlibat[]" value="Puskesmas" id="phk3_{{ $assign->id }}" {{ in_array('Puskesmas', $selPihak) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="phk3_{{ $assign->id }}">Puskesmas</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="pihak_terlibat[]" value="Pemdes/Kelurahan" id="phk4_{{ $assign->id }}" {{ in_array('Pemdes/Kelurahan', $selPihak) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="phk4_{{ $assign->id }}">Pemdes/Kelurahan</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="pihak_terlibat[]" value="TP PKK" id="phk5_{{ $assign->id }}" {{ in_array('TP PKK', $selPihak) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="phk5_{{ $assign->id }}">TP PKK</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="pihak_terlibat[]" value="Dinas/instansi terkait" id="phk6_{{ $assign->id }}" {{ in_array('Dinas/instansi terkait', $selPihak) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="phk6_{{ $assign->id }}">Dinas/instansi terkait</label>
                                    </div>
                                </div>
                                <div class="mt-2">
                                    <input type="text" name="pihak_lainnya" class="form-control form-control-sm" placeholder="Lainnya: tuliskan pihak lain bila ada..." value="{{ $latestTilik?->pihak_lainnya ?? '' }}">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">5. Jadwal Pemantauan Berikutnya:</label>
                                <input type="date" name="jadwal_berikutnya" class="form-control form-control-sm" value="{{ $latestTilik?->jadwal_berikutnya ? \Carbon\Carbon::parse($latestTilik->jadwal_berikutnya)->format('Y-m-d') : date('Y-m-d', strtotime('+7 days')) }}">
                            </div>
                        </div>
                    </div>
                @endif

            </div>

            <!-- Modal Footer (Sticky Bottom) -->
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal">Tutup</button>
                <button type="submit" class="btn {{ $isBumil ? 'btn-success' : 'btn-primary' }} rounded-pill px-4 fw-bold shadow-sm">
                    <i class="bi bi-check-circle-fill me-1"></i> Simpan Daftar Tilik
                </button>
            </div>
        </form>
    </div>
</div>
