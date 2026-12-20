@extends('layouts.app')

@section('title', 'Profil Saya & Update Wilayah Domisili - SIPENDAMPING')

@section('content')
<div class="container-fluid">
    <div class="mb-4">
        <h3 class="fw-bold text-dark m-0"><i class="bi bi-person-gear text-primary me-2"></i>Profil Saya & Pengaturan Domisili</h3>
        <p class="text-muted m-0">Lengkapi data wilayah domisili tempat tinggal Anda agar sistem dapat menyuguhkan balita dan ibu hamil sasaran terdekat dari rumah Anda.</p>
    </div>

    <div class="row g-4">
        <!-- Kolom Kiri: Ringkasan Profil Pegawai -->
        <div class="col-lg-4">
            <div class="card card-custom border-0 shadow-sm p-4 text-center">
                <div class="avatar-circle bg-success text-white fw-bold mx-auto mb-3 rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 80px; height: 80px; font-size: 2rem;">
                    {{ substr($user->name, 0, 1) }}
                </div>
                <h5 class="fw-bold text-dark m-0">{{ $user->name }}</h5>
                <p class="text-muted small mb-2">NIP: {{ $user->asnProfile->nip ?? '-' }}</p>
                <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-2 rounded-pill fw-semibold mb-3">
                    {{ $user->asnProfile->jabatan->name ?? 'Pegawai ASN' }} ({{ $user->asnProfile->jabatan->code ?? 'JF' }})
                </span>

                <ul class="list-group list-group-flush text-start border-top border-bottom small my-3">
                    <li class="list-group-item d-flex justify-content-between px-0 py-2">
                        <span class="text-muted">Unit Kerja / Bidang:</span>
                        <span class="fw-semibold text-end">{{ $user->asnProfile->unitKerja->name ?? '-' }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0 py-2">
                        <span class="text-muted">Pangkat / Golongan:</span>
                        <span class="fw-semibold">{{ $user->asnProfile->rank_group ?? '-' }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0 py-2">
                        <span class="text-muted">Kapasitas Kuota:</span>
                        <span class="badge bg-success fs-6">{{ $user->asnProfile->quota_target ?? 2 }} Sasaran</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0 py-2">
                        <span class="text-muted">Status Alamat Saat Ini:</span>
                        @if($user->asnProfile && $user->asnProfile->village_id)
                            <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i> Terpetakan Lengkap</span>
                        @else
                            <span class="badge bg-warning text-dark"><i class="bi bi-exclamation-triangle me-1"></i> Belum Lengkap</span>
                        @endif
                    </li>
                </ul>

                <div class="alert alert-info small text-start rounded-3 mb-0">
                    <i class="bi bi-info-circle-fill me-1"></i> Pemetaan sasaran pendampingan diprioritaskan pada balita gizi kurang di <strong>Desa/Kelurahan</strong> tempat tinggal Anda saat ini.
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Form Update Wilayah Domisili (Cascading Dropdown) -->
        <div class="col-lg-8">
            <div class="card card-custom border-0 shadow-sm p-4">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                    <h5 class="fw-bold text-dark m-0"><i class="bi bi-geo-alt-fill text-danger me-2"></i>Form Pembaruan Domisili Tinggal Riil</h5>
                    <span class="badge bg-success bg-opacity-10 text-success">Provinsi Jawa Barat</span>
                </div>

                <form action="{{ route('profile.update') }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-muted">Email Akun (Read-only)</label>
                            <input type="text" class="form-control bg-light" value="{{ $user->email }}" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-muted">Nomor Handphone / WhatsApp Aktif</label>
                            <input type="text" name="phone_number" class="form-control" value="{{ old('phone_number', $user->phone_number) }}" placeholder="Contoh: 081223344556" required>
                        </div>

                        <div class="col-12"><hr class="my-2"></div>

                        <div class="col-md-4">
                            <label class="form-label fw-bold text-dark">1. Kabupaten / Kota Tinggal <span class="text-danger">*</span></label>
                            <select id="district_select" name="district_id" class="form-select" required>
                                <option value="">-- Pilih Kab / Kota --</option>
                                @foreach($districts as $d)
                                    <option value="{{ $d->id }}" {{ (old('district_id', $user->asnProfile->district_id ?? '') == $d->id) ? 'selected' : '' }}>
                                        {{ $d->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-bold text-dark">2. Kecamatan Tinggal <span class="text-danger">*</span></label>
                            <select id="sub_district_select" name="sub_district_id" class="form-select" required {{ $subDistricts->isEmpty() ? 'disabled' : '' }}>
                                <option value="">-- Pilih Kecamatan --</option>
                                @foreach($subDistricts as $sd)
                                    <option value="{{ $sd->id }}" {{ (old('sub_district_id', $user->asnProfile->sub_district_id ?? '') == $sd->id) ? 'selected' : '' }}>
                                        {{ $sd->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-bold text-dark">3. Desa / Kelurahan Tinggal <span class="text-danger">*</span></label>
                            <select id="village_select" name="village_id" class="form-select" required {{ $villages->isEmpty() ? 'disabled' : '' }}>
                                <option value="">-- Pilih Desa / Kelurahan --</option>
                                @foreach($villages as $v)
                                    <option value="{{ $v->id }}" {{ (old('village_id', $user->asnProfile->village_id ?? '') == $v->id) ? 'selected' : '' }}>
                                        {{ $v->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-bold text-dark">4. Alamat Detail (Jalan, Nama Perumahan, No Rumah, RT/RW) <span class="text-danger">*</span></label>
                            <textarea name="domicile_address" rows="3" class="form-control" placeholder="Contoh: Jl. Sariwangi Asri No. 12, RT 02 / RW 08" required>{{ old('domicile_address', $user->asnProfile->domicile_address ?? '') }}</textarea>
                            <small class="text-muted">Masukkan detail jalan atau perumahan Anda agar memudahkan koordinasi dengan kader Posyandu dan Puskesmas setempat.</small>
                        </div>

                        <div class="col-12 mt-4 text-end">
                            <a href="{{ route('dashboard') }}" class="btn btn-light rounded-pill px-4 me-2">Batal</a>
                            <button type="submit" class="btn btn-success rounded-pill px-5 fw-bold shadow-sm">
                                <i class="bi bi-save-fill me-1"></i> Simpan & Perbarui Domisili
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Card Ubah Kata Sandi Mandiri -->
            <div class="card card-custom border-0 shadow-sm p-4 mt-4">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                    <h5 class="fw-bold text-dark m-0"><i class="bi bi-shield-lock-fill text-warning me-2"></i>Ubah Kata Sandi Akun</h5>
                    <span class="badge bg-warning bg-opacity-10 text-dark">Keamanan Akun</span>
                </div>

                @if($errors->has('current_password') || $errors->has('new_password'))
                    <div class="alert alert-danger alert-dismissible fade show small" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        <strong>Gagal memperbarui kata sandi:</strong>
                        <ul class="mb-0 mt-1">
                            @foreach($errors->get('current_password') as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                            @foreach($errors->get('new_password') as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <form action="{{ route('profile.password.update') }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="current_password" class="form-label fw-bold small text-dark">Kata Sandi Saat Ini <span class="text-danger">*</span></label>
                            <input type="password" name="current_password" id="current_password" class="form-control" required placeholder="Masukkan kata sandi lama">
                        </div>
                        <div class="col-md-4">
                            <label for="new_password" class="form-label fw-bold small text-dark">Kata Sandi Baru <span class="text-danger">*</span></label>
                            <input type="password" name="new_password" id="new_password" class="form-control" minlength="12" pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{12,}" title="Minimal 12 karakter, mengandung huruf besar, huruf kecil, angka, dan simbol." required placeholder="Min. 12 karakter kuat">
                        </div>
                        <div class="col-md-4">
                            <label for="new_password_confirmation" class="form-label fw-bold small text-dark">Konfirmasi Sandi Baru <span class="text-danger">*</span></label>
                            <input type="password" name="new_password_confirmation" id="new_password_confirmation" class="form-control" minlength="12" required placeholder="Ulangi kata sandi baru">
                        </div>
                        <div class="col-12">
                            <small class="text-muted"><i class="bi bi-info-circle me-1"></i>Ketentuan Strong Password: minimal <strong>12 karakter</strong>, harus mengandung <strong>huruf besar</strong>, <strong>huruf kecil</strong>, <strong>angka</strong>, dan <strong>simbol</strong> (misal: <code>@ ! # $</code>), serta tidak sama dengan 5 sandi terakhir.</small>
                        </div>
                        <div class="col-12 text-end mt-3">
                            <button type="submit" class="btn btn-warning rounded-pill px-4 fw-bold text-dark shadow-sm">
                                <i class="bi bi-key-fill me-1"></i> Simpan Kata Sandi Baru
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const districtSelect = document.getElementById('district_select');
    const subDistrictSelect = document.getElementById('sub_district_select');
    const villageSelect = document.getElementById('village_select');

    districtSelect.addEventListener('change', function () {
        const districtId = this.value;
        subDistrictSelect.innerHTML = '<option value="">-- Memuat Kecamatan... --</option>';
        subDistrictSelect.disabled = true;
        villageSelect.innerHTML = '<option value="">-- Pilih Desa / Kelurahan --</option>';
        villageSelect.disabled = true;

        if (!districtId) {
            subDistrictSelect.innerHTML = '<option value="">-- Pilih Kecamatan --</option>';
            return;
        }

        fetch(`/api/wilayah/kecamatan/${districtId}`)
            .then(res => res.json())
            .then(data => {
                subDistrictSelect.innerHTML = '<option value="">-- Pilih Kecamatan --</option>';
                data.forEach(item => {
                    const opt = document.createElement('option');
                    opt.value = item.id;
                    opt.textContent = item.name;
                    subDistrictSelect.appendChild(opt);
                });
                subDistrictSelect.disabled = false;
            })
            .catch(err => {
                console.error(err);
                subDistrictSelect.innerHTML = '<option value="">-- Gagal memuat data --</option>';
            });
    });

    subDistrictSelect.addEventListener('change', function () {
        const subDistrictId = this.value;
        villageSelect.innerHTML = '<option value="">-- Memuat Desa... --</option>';
        villageSelect.disabled = true;

        if (!subDistrictId) {
            villageSelect.innerHTML = '<option value="">-- Pilih Desa / Kelurahan --</option>';
            return;
        }

        fetch(`/api/wilayah/desa/${subDistrictId}`)
            .then(res => res.json())
            .then(data => {
                villageSelect.innerHTML = '<option value="">-- Pilih Desa / Kelurahan --</option>';
                data.forEach(item => {
                    const opt = document.createElement('option');
                    opt.value = item.id;
                    opt.textContent = item.name;
                    villageSelect.appendChild(opt);
                });
                villageSelect.disabled = false;
            })
            .catch(err => {
                console.error(err);
                villageSelect.innerHTML = '<option value="">-- Gagal memuat data --</option>';
            });
    });
});
</script>
@endpush
