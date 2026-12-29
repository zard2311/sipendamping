@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold text-dark m-0"><i class="bi bi-people-fill text-success me-2"></i>Kelola Akun User & Reset Password</h3>
            <p class="text-muted m-0">Manajemen seluruh akun pengguna SIPENDAMPING (Super Admin, Admin Program, ASN Pendamping, Petugas Kesehatan, dan Pimpinan) serta reset kata sandi.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.asn.index') }}" class="btn btn-outline-success rounded-pill px-4 shadow-sm fw-semibold">
                <i class="bi bi-person-badge-fill me-1"></i> Kelola ASN & Kuota
            </a>
            <button type="button" class="btn btn-success rounded-pill px-4 shadow-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#addUserModal">
                <i class="bi bi-person-plus-fill me-1"></i> Tambah User
            </button>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <strong>Gagal mereset kata sandi:</strong>
            <ul class="mb-0 mt-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @php
        $roleLabels = [
            'super_admin' => ['label' => 'Super Admin', 'badge' => 'bg-dark text-white'],
            'admin_program' => ['label' => 'Admin Program', 'badge' => 'bg-primary text-white'],
            'asn_pendamping' => ['label' => 'ASN Pendamping', 'badge' => 'bg-success text-white'],
            'petugas_kesehatan' => ['label' => 'Petugas Kesehatan', 'badge' => 'bg-info text-dark'],
            'pimpinan' => ['label' => 'Pimpinan (JPT)', 'badge' => 'bg-warning text-dark'],
        ];
    @endphp

    <!-- Filter Pencarian & Role -->
    <div class="card card-custom border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <form method="GET" action="{{ route('admin.users.index') }}" class="row g-3">
                <div class="col-md-6">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-0"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" class="form-control bg-light border-0" placeholder="Cari Nama, Email, No. HP, atau NIP ASN..." value="{{ request('search') }}">
                    </div>
                </div>
                <div class="col-md-4">
                    <select name="role" class="form-select bg-light border-0 shadow-none" onchange="this.form.submit()">
                        <option value="">-- Semua Role ({{ $roleCounts->sum() }} Akun) --</option>
                        @foreach($roleLabels as $key => $meta)
                            <option value="{{ $key }}" {{ request('role') == $key ? 'selected' : '' }}>
                                {{ $meta['label'] }} ({{ $roleCounts[$key] ?? 0 }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary rounded-pill w-100"><i class="bi bi-filter me-1"></i> Cari</button>
                    @if(request('search') || request('role'))
                        <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary rounded-pill" title="Reset Filter">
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
                            <th class="ps-4">Nama & Email</th>
                            <th>Role</th>
                            <th>NIP / OPD (Jika ASN)</th>
                            <th>No. Telepon</th>
                            <th class="text-center">Status Akun</th>
                            <th class="text-center pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($users as $user)
                            @php
                                $roleMeta = $roleLabels[$user->role] ?? ['label' => ucfirst(str_replace('_', ' ', $user->role)), 'badge' => 'bg-secondary text-white'];
                                $canReset = Auth::user()->isSuperAdmin() || !$user->isSuperAdmin();
                            @endphp
                            <tr>
                                <td class="ps-4">
                                    <div class="d-flex align-items-center">
                                        <div class="avatar-circle bg-success text-white fw-bold me-3 rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                            {{ strtoupper(substr($user->name, 0, 1)) }}
                                        </div>
                                        <div>
                                            <div class="fw-bold text-dark">{{ $user->name }}</div>
                                            <small class="text-muted"><i class="bi bi-envelope me-1"></i>{{ $user->email }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge {{ $roleMeta['badge'] }} px-3 py-1 rounded-pill">{{ $roleMeta['label'] }}</span>
                                </td>
                                <td>
                                    @if($user->asnProfile)
                                        <div class="fw-semibold text-dark">{{ $user->asnProfile->nip }}</div>
                                        <small class="text-muted">{{ $user->asnProfile->opd?->name ?? '-' }}</small>
                                    @else
                                        <span class="text-muted small">-</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="text-secondary small">{{ $user->phone_number ?? '-' }}</span>
                                </td>
                                <td class="text-center">
                                    @if($user->is_active)
                                        <span class="badge bg-success bg-opacity-10 text-success px-3 py-1 rounded-pill"><i class="bi bi-check-circle me-1"></i> Aktif</span>
                                    @else
                                        <span class="badge bg-danger bg-opacity-10 text-danger px-3 py-1 rounded-pill">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="text-center pe-4">
                                    <div class="d-inline-flex flex-wrap gap-1 justify-content-center align-items-center">
                                        @if($canReset)
                                            <button type="button"
                                                class="btn btn-outline-warning btn-sm rounded-pill px-3 fw-semibold text-dark"
                                                data-bs-toggle="modal"
                                                data-bs-target="#resetPasswordModal"
                                                data-user-id="{{ $user->id }}"
                                                data-user-name="{{ $user->name }}"
                                                data-user-email="{{ $user->email }}"
                                                data-user-role="{{ $roleMeta['label'] }}"
                                                data-reset-url="{{ route('admin.users.reset-password', $user->id) }}">
                                                <i class="bi bi-key-fill me-1"></i> Reset Password
                                            </button>
                                        @else
                                            <span class="text-muted small"><i class="bi bi-lock-fill me-1"></i>Terbatas</span>
                                        @endif
                                        @if(Auth::user()->isSuperAdmin() && Auth::id() !== $user->id)
                                            <form action="{{ route('admin.users.destroy', $user->id) }}" method="POST"
                                                onsubmit="return confirm('PERINGATAN: Yakin ingin menghapus akun user {{ addslashes($user->name) }} ({{ addslashes($user->email) }})?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3 fw-semibold" title="Hapus User">
                                                    <i class="bi bi-trash me-1"></i> Hapus
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="bi bi-person-x fs-1 d-block mb-2"></i> Tidak ada akun user yang ditemukan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-3 border-top d-flex justify-content-between align-items-center">
                <div class="text-muted small">
                    Menampilkan <strong>{{ $users->firstItem() ?? 0 }}</strong> sampai <strong>{{ $users->lastItem() ?? 0 }}</strong> dari <strong>{{ $users->total() }}</strong> Akun User
                </div>
                <div>
                    {{ $users->appends(request()->query())->links() }}
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah User Baru -->
<div class="modal fade" id="addUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-person-plus-fill me-2"></i>Tambah Akun User Baru</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="{{ route('admin.users.store') }}">
                @csrf
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="add_name" class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="add_name" class="form-control" value="{{ old('name') }}" required placeholder="Contoh: Budi Santoso">
                    </div>

                    <div class="mb-3">
                        <label for="add_email" class="form-label fw-semibold">Alamat Email <span class="text-danger">*</span></label>
                        <input type="email" name="email" id="add_email" class="form-control" value="{{ old('email') }}" required placeholder="nama@jabarprov.go.id">
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="add_phone" class="form-label fw-semibold">No. Telepon / HP</label>
                            <input type="text" name="phone_number" id="add_phone" class="form-control" value="{{ old('phone_number') }}" placeholder="0812xxxxxxxx">
                        </div>
                        <div class="col-md-6">
                            <label for="add_role" class="form-label fw-semibold">Role Pengguna <span class="text-danger">*</span></label>
                            <select name="role" id="add_role" class="form-select" required>
                                <option value="">-- Pilih Role --</option>
                                @foreach($roleLabels as $key => $meta)
                                    @if($key !== 'super_admin' || Auth::user()->isSuperAdmin())
                                        <option value="{{ $key }}" {{ old('role') == $key ? 'selected' : '' }}>{{ $meta['label'] }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mb-3 d-none" id="puskesmasFieldWrapper">
                        <label for="add_puskesmas" class="form-label fw-semibold">Nama Puskesmas / Faskes</label>
                        <input type="text" name="puskesmas_name" id="add_puskesmas" class="form-control" value="{{ old('puskesmas_name') }}" placeholder="Contoh: Puskesmas Sukajadi">
                    </div>

                    <div class="row g-3 mb-2">
                        <div class="col-md-6">
                            <label for="add_password" class="form-label fw-semibold">Kata Sandi <span class="text-danger">*</span></label>
                            <input type="password" name="password" id="add_password" class="form-control" minlength="12" pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{12,}" title="Minimal 12 karakter, mengandung huruf besar, huruf kecil, angka, dan simbol." required placeholder="Min. 12 karakter kuat">
                        </div>
                        <div class="col-md-6">
                            <label for="add_password_confirmation" class="form-label fw-semibold">Konfirmasi Sandi <span class="text-danger">*</span></label>
                            <input type="password" name="password_confirmation" id="add_password_confirmation" class="form-control" minlength="12" required placeholder="Ulangi kata sandi">
                        </div>
                    </div>
                    <div class="mb-3">
                        <small class="text-muted"><i class="bi bi-shield-check me-1"></i>Strong Password: min. 12 karakter (huruf besar, huruf kecil, angka &amp; simbol).</small>
                    </div>

                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="add_is_active" name="is_active" value="1" checked>
                        <label class="form-check-label fw-semibold" for="add_is_active">Aktifkan Akun</label>
                    </div>
                </div>
                <div class="modal-footer border-0 px-4 pb-4">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success fw-bold rounded-pill px-4">
                        <i class="bi bi-save me-1"></i> Simpan User
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Reset Password User -->
<div class="modal fade" id="resetPasswordModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title fw-bold"><i class="bi bi-key-fill me-2"></i>Reset Kata Sandi User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="resetPasswordForm" method="POST" action="">
                @csrf
                <div class="modal-body p-4">
                    <div class="alert alert-light border mb-3">
                        <div class="fw-bold text-dark" id="resetModalUserName">-</div>
                        <div class="small text-muted" id="resetModalUserEmail">-</div>
                        <span class="badge bg-secondary mt-1" id="resetModalUserRole">-</span>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label for="new_password" class="form-label fw-semibold mb-0">Kata Sandi Baru</label>
                            <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" id="fillDefaultPasswordBtn">
                                Isi default (<code>Sipendamping@2026</code>)
                            </button>
                        </div>
                        <input type="password" name="new_password" id="new_password" class="form-control" minlength="12" pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{12,}" title="Minimal 12 karakter, mengandung huruf besar, huruf kecil, angka, dan simbol." required placeholder="Min. 12 karakter kuat">
                        <small class="text-muted d-block mt-1">Minimal 12 karakter: huruf besar, huruf kecil, angka, dan simbol.</small>
                    </div>

                    <div class="mb-2">
                        <label for="new_password_confirmation" class="form-label fw-semibold">Konfirmasi Kata Sandi Baru</label>
                        <input type="password" name="new_password_confirmation" id="new_password_confirmation" class="form-control" minlength="12" required placeholder="Ulangi kata sandi baru">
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

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('resetPasswordModal');
    const form = document.getElementById('resetPasswordForm');
    const nameEl = document.getElementById('resetModalUserName');
    const emailEl = document.getElementById('resetModalUserEmail');
    const roleEl = document.getElementById('resetModalUserRole');
    const passInput = document.getElementById('new_password');
    const confirmInput = document.getElementById('new_password_confirmation');
    const fillDefaultBtn = document.getElementById('fillDefaultPasswordBtn');

    modal.addEventListener('show.bs.modal', function (event) {
        const button = event.relatedTarget;
        form.action = button.getAttribute('data-reset-url');
        nameEl.textContent = button.getAttribute('data-user-name');
        emailEl.textContent = button.getAttribute('data-user-email');
        roleEl.textContent = button.getAttribute('data-user-role');
        passInput.value = '';
        confirmInput.value = '';
    });

    fillDefaultBtn.addEventListener('click', function () {
        passInput.value = 'Sipendamping@2026';
        confirmInput.value = 'Sipendamping@2026';
    });

    const addRoleSelect = document.getElementById('add_role');
    const puskesmasWrapper = document.getElementById('puskesmasFieldWrapper');
    function togglePuskesmasField() {
        if (addRoleSelect && puskesmasWrapper) {
            puskesmasWrapper.classList.toggle('d-none', addRoleSelect.value !== 'petugas_kesehatan');
        }
    }
    if (addRoleSelect) {
        addRoleSelect.addEventListener('change', togglePuskesmasField);
        togglePuskesmasField();
    }
});
</script>
@endpush
@endsection
