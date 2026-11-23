@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="mb-4">
        <h3 class="fw-bold text-dark m-0"><i class="bi bi-journal-text text-secondary me-2"></i>Audit Trail & Rekam Jejak Sistem</h3>
        <p class="text-muted m-0">Catatan log aktivitas pengguna, mutasi data sasaran, intervensi, serta autentikasi keamanan sistem.</p>
    </div>

    <div class="card card-custom border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <form method="GET" action="{{ route('admin.audit.index') }}" class="row g-3">
                <div class="col-md-10">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-0"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" class="form-control bg-light border-0" placeholder="Cari aksi log, modul, pengguna, atau deskripsi aktivitas..." value="{{ request('search') }}">
                    </div>
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-primary rounded-3"><i class="bi bi-filter me-1"></i> Cari Log</button>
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
                            <th class="ps-4">Waktu Kejadian</th>
                            <th>Pengguna (User)</th>
                            <th>Modul</th>
                            <th>Aksi</th>
                            <th>Deskripsi Aktivitas</th>
                            <th class="pe-4">IP / User Agent</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $log)
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-bold text-dark">{{ $log->created_at->format('d M Y') }}</div>
                                    <small class="text-muted">{{ $log->created_at->format('H:i:s') }} WIB</small>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $log->user->name ?? 'Sistem' }}</div>
                                    <small class="badge bg-secondary bg-opacity-10 text-secondary">{{ $log->user->email ?? 'System Engine' }}</small>
                                </td>
                                <td>
                                    <span class="badge bg-primary bg-opacity-10 text-primary">{{ $log->module ?? 'Sistem' }}</span>
                                </td>
                                <td>
                                    <span class="badge bg-dark">{{ $log->action }}</span>
                                </td>
                                <td>
                                    <span class="text-secondary" style="font-size: 0.9rem;">{{ $log->description }}</span>
                                </td>
                                <td class="pe-4">
                                    <small class="text-muted d-block">{{ $log->ip_address ?? '127.0.0.1' }}</small>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="bi bi-clock-history fs-1 d-block mb-2"></i> Belum ada rekaman audit log.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-3 border-top">
                {{ $logs->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
