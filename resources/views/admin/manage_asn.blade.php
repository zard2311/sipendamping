@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold text-dark m-0"><i class="bi bi-person-badge-fill text-success me-2"></i>Kelola ASN & Kuota Pendampingan</h3>
            <p class="text-muted m-0">Manajemen data profil pegawai ASN, unit kerja OPD, jabatan/eselon, serta alokasi kuota dampingan.</p>
        </div>
        @if(Auth::user()->isSuperAdmin() || Auth::user()->isAdminProgram())
            <div class="d-flex gap-2">
                <a href="{{ route('admin.import.index', ['tab' => 'asn']) }}" class="btn btn-outline-success rounded-pill px-3 shadow-sm fw-semibold">
                    <i class="bi bi-file-earmark-spreadsheet me-1"></i> Impor ASN (Excel)
                </a>
                <button class="btn btn-success rounded-pill px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#addAsnModal">
                    <i class="bi bi-person-plus-fill me-1"></i> Tambah ASN Baru
                </button>
            </div>
        @endif
    </div>

    <!-- Rekapitulasi Profil ASN Sesuai Kategori Jabatan & Kuota Sasaran -->
    <div class="card card-custom border-0 shadow-sm mb-4">
        <div class="card-header bg-white border-0 pt-4 px-4 pb-0 d-flex justify-content-between align-items-center">
            <div>
                <h5 class="fw-bold text-dark m-0"><i class="bi bi-pie-chart-fill text-primary me-2"></i>Distribusi Kuota & Jumlah ASN (Total: {{ number_format($jabatans->sum('asn_profiles_count')) }} Pegawai)</h5>
                <small class="text-muted">Komposisi alokasi kuota target sasaran pendampingan Balita Gizi Kurang dan Ibu Hamil KEK berdasarkan kelompok jabatan.</small>
            </div>
            <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-2 rounded-pill fw-semibold">
                {{ $jabatans->count() }} Kelompok Jabatan
            </span>
        </div>
        <div class="card-body p-4">
            <div class="table-responsive">
                <table class="table table-bordered table-sm align-middle mb-0 text-center">
                    <thead class="bg-light text-muted small text-uppercase">
                        <tr>
                            <th class="text-start ps-3">Kelompok Jabatan (Row Labels)</th>
                            <th style="width: 130px;">Jumlah ASN (NIP)</th>
                            <th style="width: 130px;">Total Kuota</th>
                            <th>Komposisi Sasaran</th>
                            <th style="width: 100px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($jabatans as $jb)
                            <tr class="{{ request('jabatan_id') == $jb->id ? 'table-primary' : '' }}">
                                <td class="text-start ps-3 fw-semibold">
                                    <span class="badge bg-secondary bg-opacity-10 text-dark me-2">{{ $jb->code }}</span>
                                    {{ $jb->name }}
                                </td>
                                <td>
                                    <span class="fw-bold text-dark">{{ number_format($jb->asn_profiles_count) }}</span>
                                </td>
                                <td>
                                    <span class="badge bg-success px-3 py-1 rounded-pill">{{ $jb->default_quota }} Sasaran</span>
                                </td>
                                <td class="text-start">
                                    @if($jb->default_quota == 10)
                                        <span class="badge bg-danger bg-opacity-10 text-danger me-1">5 KEK</span>
                                        <span class="badge bg-warning bg-opacity-10 text-dark">5 Gizi Kurang</span>
                                    @elseif($jb->default_quota == 5)
                                        <span class="badge bg-danger bg-opacity-10 text-danger me-1">2 KEK</span>
                                        <span class="badge bg-warning bg-opacity-10 text-dark">3 Gizi Kurang</span>
                                    @else
                                        <span class="badge bg-info bg-opacity-10 text-info">1 Sasaran (Salah Satu: KEK / Gizi Kurang)</span>
                                    @endif
                                    <small class="text-muted ms-2">({{ $jb->description }})</small>
                                </td>
                                <td>
                                    @if(request('jabatan_id') == $jb->id)
                                        <a href="{{ route('admin.asn.index', request()->except('jabatan_id')) }}" class="btn btn-xs btn-outline-danger rounded-pill px-2 py-1 small">
                                            <i class="bi bi-x-circle"></i> Reset
                                        </a>
                                    @else
                                        <a href="{{ route('admin.asn.index', array_merge(request()->query(), ['jabatan_id' => $jb->id])) }}" class="btn btn-xs btn-outline-primary rounded-pill px-2 py-1 small">
                                            <i class="bi bi-filter"></i> Filter
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td class="text-start ps-3">Grand Total</td>
                            <td>{{ number_format($jabatans->sum('asn_profiles_count')) }}</td>
                            <td colspan="3" class="text-muted small text-start ps-3">
                                Seluruh profil ASN Provinsi Jawa Barat telah sinkron sesuai database kepegawaian.
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <!-- Filter Pencarian & OPD / Jabatan -->
    <div class="card card-custom border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <form method="GET" action="{{ route('admin.asn.index') }}" class="row g-3">
                <div class="col-md-4">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-0"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" class="form-control bg-light border-0" placeholder="Cari Nama, NIP, atau Email..." value="{{ request('search') }}">
                    </div>
                </div>
                <div class="col-md-3">
                    <select name="opd" class="form-select bg-light border-0 shadow-none" onchange="this.form.submit()">
                        <option value="">-- Semua Dinas / OPD ({{ $opds->count() }}) --</option>
                        @foreach($opds as $o)
                            <option value="{{ $o->name }}" {{ request('opd') == $o->name ? 'selected' : '' }}>
                                {{ $o->name }} ({{ $o->asn_profiles_count }} ASN)
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="jabatan_id" class="form-select bg-light border-0 shadow-none" onchange="this.form.submit()">
                        <option value="">-- Semua Kelompok Jabatan --</option>
                        @foreach($jabatans as $jb)
                            <option value="{{ $jb->id }}" {{ request('jabatan_id') == $jb->id ? 'selected' : '' }}>
                                {{ $jb->name }} ({{ $jb->asn_profiles_count }} ASN)
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary rounded-pill w-100"><i class="bi bi-filter me-1"></i> Cari</button>
                    @if(request('search') || request('opd') || request('jabatan_id'))
                        <a href="{{ route('admin.asn.index') }}" class="btn btn-outline-secondary rounded-pill" title="Reset Filter">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <div class="card card-custom border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-muted small text-uppercase">
                        <tr>
                            <th class="ps-4">Nama & NIP Pegawai</th>
                            <th>Jabatan / Golongan</th>
                            <th>Unit Kerja / OPD</th>
                            <th>Domisili Tinggal</th>
                            <th class="text-center">Kuota / Aktif</th>
                            <th class="text-center">Status Akun</th>
                            <th class="text-center pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($asnUsers as $user)
                            <tr>
                                <td class="ps-4">
                                    <div class="d-flex align-items-center">
                                        <div class="avatar-circle bg-success text-white fw-bold me-3 rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                            {{ substr($user->name, 0, 1) }}
                                        </div>
                                        <div>
                                            <div class="fw-bold text-dark">{{ $user->name }}</div>
                                            <small class="text-muted"><i class="bi bi-card-text me-1"></i>NIP: {{ $user->asnProfile?->nip ?? '-' }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ $user->asnProfile?->jabatan?->name ?? 'Pegawai ASN' }}</div>
                                    <span class="badge bg-info bg-opacity-10 text-info fw-normal">Gol. {{ $user->asnProfile?->rank_group ?? '-' }} ({{ $user->asnProfile?->jabatan?->code ?? 'JF' }})</span>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $user->asnProfile?->unitKerja?->name ?? 'Dinas Kesehatan Jabar' }}</div>
                                    <small class="text-muted">{{ $user->asnProfile?->opd?->name ?? 'Dinas Kesehatan Prov. Jabar' }}</small>
                                </td>
                                <td>
                                    <small class="text-secondary d-block" style="max-width: 250px;">
                                        <i class="bi bi-geo-alt-fill text-danger me-1"></i>
                                        @if($user->asnProfile?->domicile_address)
                                            {{ $user->asnProfile->domicile_address }}
                                        @elseif($user->asnProfile?->subDistrict)
                                            Kec. {{ $user->asnProfile->subDistrict->name ?? '' }}, {{ $user->asnProfile->district->name ?? '' }}
                                        @else
                                            Provinsi Jawa Barat
                                        @endif
                                    </small>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-success fs-6 px-3 py-2 rounded-pill">
                                        {{ $user->asnProfile?->activeAssignments?->count() ?? 0 }} / {{ $user->asnProfile?->quota_target ?? 2 }} Sasaran
                                    </span>
                                </td>
                                <td class="text-center">
                                    @if($user->is_active)
                                        <span class="badge bg-success bg-opacity-10 text-success px-3 py-1 rounded-pill"><i class="bi bi-check-circle me-1"></i> Aktif</span>
                                    @else
                                        <span class="badge bg-danger bg-opacity-10 text-danger px-3 py-1 rounded-pill">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="text-center pe-4">
                                    <div class="d-flex justify-content-center gap-1">
                                        <button class="btn btn-outline-primary btn-sm rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#detailAsnModal{{ $user->id }}" title="Detail Profil ASN">
                                            <i class="bi bi-eye-fill me-1"></i> Detail
                                        </button>
                                        <button type="button"
                                            class="btn btn-outline-success btn-sm rounded-pill px-3 fw-semibold"
                                            data-bs-toggle="modal"
                                            data-bs-target="#editAsnModal"
                                            data-update-url="{{ route('admin.asn.update', $user->id) }}"
                                            data-name="{{ $user->name }}"
                                            data-nip="{{ $user->asnProfile?->nip ?? '' }}"
                                            data-email="{{ $user->email }}"
                                            data-phone="{{ $user->phone_number ?? '' }}"
                                            data-opd-id="{{ $user->asnProfile?->opd_id ?? '' }}"
                                            data-jabatan-id="{{ $user->asnProfile?->jabatan_id ?? '' }}"
                                            data-quota="{{ $user->asnProfile?->quota_target ?? 1 }}"
                                            data-rank="{{ $user->asnProfile?->rank_group ?? '' }}"
                                            data-unit="{{ $user->asnProfile?->unitKerja?->name ?? '' }}"
                                            data-domicile="{{ $user->asnProfile?->domicile_address ?? '' }}"
                                            data-active="{{ $user->is_active ? '1' : '0' }}"
                                            title="Edit Data Pegawai ASN">
                                            <i class="bi bi-pencil-square me-1"></i> Edit
                                        </button>
                                        <button type="button"
                                            class="btn btn-outline-warning btn-sm rounded-pill px-3 text-dark fw-semibold"
                                            data-bs-toggle="modal"
                                            data-bs-target="#resetAsnPasswordModal"
                                            data-user-name="{{ $user->name }}"
                                            data-user-email="{{ $user->email }}"
                                            data-reset-url="{{ route('admin.users.reset-password', $user->id) }}"
                                            title="Reset Password Akun">
                                            <i class="bi bi-key-fill"></i>
                                        </button>
                                        @if(Auth::user()->isSuperAdmin())
                                            <button type="button"
                                                class="btn btn-outline-danger btn-sm rounded-pill px-3 fw-semibold"
                                                data-bs-toggle="modal"
                                                data-bs-target="#deleteAsnModal"
                                                data-user-name="{{ $user->name }}"
                                                data-user-nip="{{ $user->asnProfile?->nip ?? '-' }}"
                                                data-delete-url="{{ route('admin.asn.destroy', $user->id) }}"
                                                title="Hapus Akun ASN">
                                                <i class="bi bi-trash3-fill"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="bi bi-person-x fs-1 d-block mb-2"></i> Belum ada data ASN yang terdaftar.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-3 border-top d-flex justify-content-between align-items-center">
                <div class="text-muted small">
                    Menampilkan <strong>{{ $asnUsers->firstItem() ?? 0 }}</strong> sampai <strong>{{ $asnUsers->lastItem() ?? 0 }}</strong> dari <strong>{{ $asnUsers->total() }}</strong> Pegawai ASN
                </div>
                <div>
                    {{ $asnUsers->appends(request()->query())->links() }}
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Detail ASN (Diletakkan di luar table) -->
@foreach($asnUsers as $user)
    <div class="modal fade" id="detailAsnModal{{ $user->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold"><i class="bi bi-person-lines-fill me-2"></i>Detail ASN Pendamping</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="text-center mb-4">
                        <div class="avatar-circle bg-success text-white fw-bold mx-auto mb-2 rounded-circle d-flex align-items-center justify-content-center" style="width: 60px; height: 60px; font-size: 1.5rem;">
                            {{ substr($user->name, 0, 1) }}
                        </div>
                        <h5 class="fw-bold m-0 text-dark">{{ $user->name }}</h5>
                        <small class="text-muted">NIP: {{ $user->asnProfile?->nip ?? '-' }}</small>
                    </div>

                    <ul class="list-group list-group-flush border-top border-bottom mb-3">
                        <li class="list-group-item d-flex justify-content-between px-0 py-2">
                            <span class="text-muted">Email / Akun:</span>
                            <span class="fw-semibold">{{ $user->email }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between px-0 py-2">
                            <span class="text-muted">Nomor WhatsApp:</span>
                            <span class="fw-semibold">{{ $user->phone_number ?? '-' }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between px-0 py-2">
                            <span class="text-muted">Kelompok Jabatan:</span>
                            <span class="fw-semibold text-primary">{{ $user->asnProfile?->jabatan?->name ?? '-' }} ({{ $user->asnProfile?->jabatan?->code ?? '-' }})</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between px-0 py-2">
                            <span class="text-muted">Pangkat / Golongan:</span>
                            <span class="fw-semibold">{{ $user->asnProfile?->rank_group ?? '-' }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between px-0 py-2">
                            <span class="text-muted">Unit Kerja / Bidang:</span>
                            <span class="fw-semibold text-end">{{ $user->asnProfile?->unitKerja?->name ?? '-' }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between px-0 py-2">
                            <span class="text-muted">Alamat Domisili:</span>
                            <span class="fw-semibold text-end" style="max-width: 250px;">{{ $user->asnProfile?->domicile_address ?? 'Jawa Barat' }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between px-0 py-2">
                            <span class="text-muted">Kuota Pendampingan:</span>
                            <span class="badge bg-success fs-6">{{ $user->asnProfile?->quota_target ?? 2 }} Sasaran</span>
                        </li>
                    </ul>
                </div>
                <div class="modal-footer bg-light p-3">
                    @if($user->asnProfile)
                        <a href="{{ route('allocations.index', ['asn_id' => $user->asnProfile->id]) }}" class="btn btn-success rounded-pill px-3">
                            <i class="bi bi-geo-alt-fill me-1"></i> Alokasikan Sasaran
                        </a>
                    @endif
                    <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endforeach

<!-- Modal Tambah ASN -->
<div class="modal fade" id="addAsnModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-person-plus-fill me-2"></i>Tambah ASN Pendamping Baru</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('admin.asn.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Nama Lengkap & Gelar</label>
                            <input type="text" name="name" class="form-control" placeholder="Contoh: Ani Kartini, ST., M.Kom" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Nomor Induk Pegawai (NIP)</label>
                            <input type="text" name="nip" class="form-control" placeholder="198010022006042015" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Email Dinas / Akun</label>
                            <input type="email" name="email" class="form-control" placeholder="pegawai@jabarprov.go.id" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Nomor WhatsApp / HP</label>
                            <input type="text" name="phone_number" class="form-control" placeholder="081234567890">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Dinas / OPD Induk</label>
                            <select name="opd_id" class="form-select" required>
                                <option value="">-- Pilih Dinas / OPD --</option>
                                @foreach($opds as $o)
                                    <option value="{{ $o->id }}">{{ $o->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Kelompok Jabatan & Kuota</label>
                            <select name="jabatan_id" class="form-select" required>
                                @foreach($jabatans as $j)
                                    <option value="{{ $j->id }}">{{ $j->name }} — Kuota {{ $j->default_quota }} Sasaran</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Pangkat / Golongan</label>
                            <input type="text" name="rank_group" class="form-control" placeholder="Contoh: Pembina / IV.a" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Unit Kerja / Bidang</label>
                            <input type="text" name="unit_kerja_name" class="form-control" placeholder="Contoh: Bidang Kesehatan Masyarakat">
                        </div>

                        <div class="col-md-12">
                            <label class="form-label fw-bold">Alamat Lengkap Domisili Tinggal</label>
                            <textarea name="domicile_address" class="form-control" rows="2" placeholder="Contoh: Desa Cihanjuang, Kec. Parongpong, Kab. Bandung Barat" required></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light p-3">
                    <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success rounded-pill px-4"><i class="bi bi-save me-1"></i> Simpan Pegawai ASN</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Reset Password ASN -->
<div class="modal fade" id="resetAsnPasswordModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title fw-bold"><i class="bi bi-key-fill me-2"></i>Reset Kata Sandi ASN</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="resetAsnPasswordForm" method="POST" action="">
                @csrf
                <div class="modal-body p-4">
                    <div class="alert alert-light border mb-3">
                        <div class="fw-bold text-dark" id="resetAsnModalUserName">-</div>
                        <div class="small text-muted" id="resetAsnModalUserEmail">-</div>
                    </div>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label for="asn_new_password" class="form-label fw-semibold mb-0">Kata Sandi Baru</label>
                            <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" id="fillDefaultAsnPasswordBtn">
                                Isi default (<code>Sipendamping@2026</code>)
                            </button>
                        </div>
                        <input type="password" name="new_password" id="asn_new_password" class="form-control" minlength="12" pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{12,}" title="Minimal 12 karakter, mengandung huruf besar, huruf kecil, angka, dan simbol." required placeholder="Min. 12 karakter kuat">
                        <small class="text-muted d-block mt-1">Minimal 12 karakter: huruf besar, huruf kecil, angka, dan simbol.</small>
                    </div>
                    <div class="mb-2">
                        <label for="asn_new_password_confirmation" class="form-label fw-semibold">Konfirmasi Kata Sandi Baru</label>
                        <input type="password" name="new_password_confirmation" id="asn_new_password_confirmation" class="form-control" minlength="12" required placeholder="Ulangi kata sandi baru">
                    </div>
                </div>
                <div class="modal-footer border-0 px-4 pb-4">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning fw-bold rounded-pill px-4">
                        <i class="bi bi-check-circle-fill me-1"></i> Simpan Kata Sandi Baru
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Hapus ASN (Khusus Super Admin) -->
<div class="modal fade" id="deleteAsnModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-trash3-fill me-2"></i>Hapus Akun ASN</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="deleteAsnForm" method="POST" action="">
                @csrf
                @method('DELETE')
                <div class="modal-body p-4">
                    <div class="alert alert-warning small">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        Seluruh sasaran pendampingan aktif milik ASN ini akan otomatis dilepas kembali ke pool.
                    </div>
                    <div class="alert alert-light border mb-3">
                        <div class="fw-bold text-dark" id="deleteAsnModalUserName">-</div>
                        <div class="small text-muted">NIP: <span id="deleteAsnModalUserNip">-</span></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Alasan Penghapusan <span class="text-danger">*</span></label>
                        <select name="deletion_reason" class="form-select" required>
                            <option value="Pensiun">Pensiun</option>
                            <option value="Naik Jenjang">Naik Jenjang</option>
                            <option value="Mutasi">Mutasi</option>
                            <option value="Data Ganda">Data Ganda</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-semibold small">Catatan Tambahan</label>
                        <textarea name="deletion_notes" rows="2" class="form-control" placeholder="Opsional..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 px-4 pb-4">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger fw-bold rounded-pill px-4">
                        <i class="bi bi-trash3 me-1"></i> Hapus ASN
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Pegawai ASN -->
<div class="modal fade" id="editAsnModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form id="editAsnForm" method="POST" action="" class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            @csrf
            @method('PUT')
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square me-2"></i>Edit Data Pegawai ASN</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold small">Nama Lengkap &amp; Gelar <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="edit_asn_name" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold small">Nomor Induk Pegawai (NIP) <span class="text-danger">*</span></label>
                        <input type="text" name="nip" id="edit_asn_nip" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold small">Email Dinas / Akun <span class="text-danger">*</span></label>
                        <input type="email" name="email" id="edit_asn_email" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold small">Nomor WhatsApp / HP</label>
                        <input type="text" name="phone_number" id="edit_asn_phone" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold small">Dinas / OPD Induk <span class="text-danger">*</span></label>
                        <select name="opd_id" id="edit_asn_opd_id" class="form-select" required>
                            <option value="">-- Pilih Dinas / OPD --</option>
                            @foreach($opds as $o)
                                <option value="{{ $o->id }}">{{ $o->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold small">Kelompok Jabatan <span class="text-danger">*</span></label>
                        <select name="jabatan_id" id="edit_asn_jabatan_id" class="form-select" required>
                            @foreach($jabatans as $j)
                                <option value="{{ $j->id }}" data-quota="{{ $j->default_quota }}">{{ $j->name }} — Kuota {{ $j->default_quota }} Sasaran</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold small">Kuota Sasaran <span class="text-danger">*</span></label>
                        <input type="number" name="quota_target" id="edit_asn_quota" class="form-control" min="1" max="50" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold small">Pangkat / Golongan</label>
                        <input type="text" name="rank_group" id="edit_asn_rank" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold small">Status Akun <span class="text-danger">*</span></label>
                        <select name="is_active" id="edit_asn_active" class="form-select" required>
                            <option value="1">Aktif</option>
                            <option value="0">Nonaktif</option>
                        </select>
                    </div>
                    <div class="col-md-12">
                        <label class="form-label fw-bold small">Unit Kerja / Bidang / Biro</label>
                        <input type="text" name="unit_kerja_name" id="edit_asn_unit" class="form-control" placeholder="Contoh: BIRO PEREKONOMIAN / Bidang Kesehatan Masyarakat">
                    </div>
                    <div class="col-md-12">
                        <label class="form-label fw-bold small">Alamat Lengkap Domisili Tinggal</label>
                        <textarea name="domicile_address" id="edit_asn_domicile" class="form-control" rows="2"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light p-3">
                <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-success rounded-pill px-4 fw-bold"><i class="bi bi-save me-1"></i> Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const editModal = document.getElementById('editAsnModal');
    const editJabatanSel = document.getElementById('edit_asn_jabatan_id');
    const editQuotaInput = document.getElementById('edit_asn_quota');
    if (editModal) {
        editModal.addEventListener('show.bs.modal', function (event) {
            const btn = event.relatedTarget;
            document.getElementById('editAsnForm').action = btn.getAttribute('data-update-url');
            document.getElementById('edit_asn_name').value = btn.getAttribute('data-name') || '';
            document.getElementById('edit_asn_nip').value = btn.getAttribute('data-nip') || '';
            document.getElementById('edit_asn_email').value = btn.getAttribute('data-email') || '';
            document.getElementById('edit_asn_phone').value = btn.getAttribute('data-phone') || '';
            document.getElementById('edit_asn_opd_id').value = btn.getAttribute('data-opd-id') || '';
            editJabatanSel.value = btn.getAttribute('data-jabatan-id') || '';
            editQuotaInput.value = btn.getAttribute('data-quota') || 1;
            document.getElementById('edit_asn_rank').value = btn.getAttribute('data-rank') || '';
            document.getElementById('edit_asn_unit').value = btn.getAttribute('data-unit') || '';
            document.getElementById('edit_asn_domicile').value = btn.getAttribute('data-domicile') || '';
            document.getElementById('edit_asn_active').value = btn.getAttribute('data-active') || '1';
        });
    }
    if (editJabatanSel && editQuotaInput) {
        editJabatanSel.addEventListener('change', function () {
            const opt = this.options[this.selectedIndex];
            const defQuota = opt?.getAttribute('data-quota');
            if (defQuota) {
                editQuotaInput.value = defQuota;
            }
        });
    }
    const modal = document.getElementById('resetAsnPasswordModal');
    const form = document.getElementById('resetAsnPasswordForm');
    const nameEl = document.getElementById('resetAsnModalUserName');
    const emailEl = document.getElementById('resetAsnModalUserEmail');
    const passInput = document.getElementById('asn_new_password');
    const confirmInput = document.getElementById('asn_new_password_confirmation');
    const fillBtn = document.getElementById('fillDefaultAsnPasswordBtn');

    modal.addEventListener('show.bs.modal', function (event) {
        const button = event.relatedTarget;
        form.action = button.getAttribute('data-reset-url');
        nameEl.textContent = button.getAttribute('data-user-name');
        emailEl.textContent = button.getAttribute('data-user-email');
        passInput.value = '';
        confirmInput.value = '';
    });

    fillBtn.addEventListener('click', function () {
        passInput.value = 'Sipendamping@2026';
        confirmInput.value = 'Sipendamping@2026';
    });

    const delModal = document.getElementById('deleteAsnModal');
    if (delModal) {
        delModal.addEventListener('show.bs.modal', function (event) {
            const btn = event.relatedTarget;
            document.getElementById('deleteAsnForm').action = btn.getAttribute('data-delete-url');
            document.getElementById('deleteAsnModalUserName').textContent = btn.getAttribute('data-user-name');
            document.getElementById('deleteAsnModalUserNip').textContent = btn.getAttribute('data-user-nip');
        });
    }
});
</script>
@endpush
@endsection
