<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TargetAndInterventionController;
use App\Http\Controllers\AllocationController;

// Authentication Routes
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.post');
Route::get('/auth/sso/redirect', [AuthController::class, 'redirectToSso'])->middleware('throttle:20,1')->name('sso.redirect');
Route::get('/auth/sso/callback', [AuthController::class, 'handleSsoCallback'])->middleware('throttle:20,1')->name('sso.callback');
Route::match(['get', 'post'], '/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/lupa-password', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
Route::post('/lupa-password', [PasswordResetController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');

// Filosofi Logo SIPENDAMPING (Dapat diakses publik & ASN terotentikasi)
Route::get('/filosofi-logo', [\App\Http\Controllers\FilosofiLogoController::class, 'index'])->name('filosofi.logo');

// Root redirect
Route::get('/', function () {
    return redirect()->route('login');
});

// Authenticated Routes
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Halaman Panduan & Langkah Terstruktur Pendampingan ASN
    Route::get('/panduan-pendampingan', [DashboardController::class, 'panduanPendampingan'])->name('panduan.pendampingan');
    Route::get('/faq', [DashboardController::class, 'faq'])->name('faq.index');

    // Dashboard Pemantauan Seluruh JPT Pemprov Jabar (Sekda & Super Admin)
    Route::get('/monitoring-jpt', [\App\Http\Controllers\JptMonitoringController::class, 'index'])->name('jpt.monitoring.index');
    Route::get('/monitoring-jpt/export', [\App\Http\Controllers\JptMonitoringController::class, 'exportCsv'])->name('jpt.monitoring.export');
    Route::get('/monitoring-jpt/export-csv', [\App\Http\Controllers\JptMonitoringController::class, 'exportCsv']);

    // Dashboard Pemantauan Capaian OPD (Sekda, Super Admin & Admin Program)
    Route::get('/monitoring-opd', [\App\Http\Controllers\OpdMonitoringController::class, 'index'])->name('opd.monitoring.index');
    Route::get('/monitoring-opd/export', [\App\Http\Controllers\OpdMonitoringController::class, 'exportCsv'])->name('opd.monitoring.export');

    // Ekspor Rekap Pegawai ASN Dinas (Sudah Memilih + Daftar Sasaran & Belum Memilih) — Excel (.xlsx) & PDF
    Route::get('/ekspor/rekap-asn-dinas/{type}/{format}', [\App\Http\Controllers\OpdAsnExportController::class, 'export'])
        ->whereIn('type', ['assigned', 'unassigned'])
        ->whereIn('format', ['excel', 'pdf'])
        ->name('opd.asn.export');

    // Report Summary Pendampingan ASN (PDF & Word .docx)
    Route::get('/laporan-pendampingan', [\App\Http\Controllers\AsnReportController::class, 'index'])->name('reports.asn.index');
    Route::get('/laporan-pendampingan/pdf', [\App\Http\Controllers\AsnReportController::class, 'downloadPdf'])->name('reports.asn.pdf');
    Route::get('/laporan-pendampingan/docx', [\App\Http\Controllers\AsnReportController::class, 'downloadDocx'])->name('reports.asn.docx');


    // Modul Profil & Pembaruan Domisili Mandiri ASN
    Route::get('/profil', [\App\Http\Controllers\ProfileController::class, 'index'])->name('profile.index');
    Route::put('/profil', [\App\Http\Controllers\ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/password', [\App\Http\Controllers\ProfileController::class, 'updatePassword'])->name('profile.password.update');
    Route::get('/api/wilayah/kecamatan/{districtId}', [\App\Http\Controllers\ProfileController::class, 'getSubDistricts'])->name('api.wilayah.kecamatan');
    Route::get('/api/wilayah/desa/{subDistrictId}', [\App\Http\Controllers\ProfileController::class, 'getVillages'])->name('api.wilayah.desa');
    Route::get('/api/asn/search', [TargetAndInterventionController::class, 'searchAsn'])->name('targets.asn.search');

    // Modul Data Sasaran (Ibu Hamil & Balita)
    Route::get('/sasaran', [TargetAndInterventionController::class, 'dataSasaranIndex'])->name('targets.index');
    Route::post('/sasaran', [TargetAndInterventionController::class, 'storeSasaran'])->name('targets.store');
    Route::post('/sasaran/upload-excel', [TargetAndInterventionController::class, 'uploadExcelSasaran'])->name('targets.upload-excel');
    Route::put('/sasaran/balita/{id}', [TargetAndInterventionController::class, 'updateChildTarget'])->name('targets.children.update');
    Route::post('/sasaran/balita/{id}/keluarkan', [TargetAndInterventionController::class, 'excludeChildTarget'])->name('targets.children.exclude');
    Route::post('/sasaran/balita/{id}/pulihkan', [TargetAndInterventionController::class, 'restoreChildTarget'])->name('targets.children.restore');
    Route::post('/sasaran/balita/keluarkan-over-age', [TargetAndInterventionController::class, 'bulkExcludeOverAgeChildren'])->name('targets.children.bulk-exclude-over-age');
    Route::put('/sasaran/bumil/{id}', [TargetAndInterventionController::class, 'updateBumilTarget'])->name('targets.bumil.update');
    Route::post('/sasaran/bumil/{id}/keluarkan', [TargetAndInterventionController::class, 'excludeBumilTarget'])->name('targets.bumil.exclude');
    Route::post('/sasaran/bumil/{id}/pulihkan', [TargetAndInterventionController::class, 'restoreBumilTarget'])->name('targets.bumil.restore');

    // Modul Peran ASN Pendamping (Poin 1 Rapat)
    Route::get('/peran-asn', [TargetAndInterventionController::class, 'skriningIndex'])->name('interventions.screening');
    Route::post('/peran-asn/generate', [TargetAndInterventionController::class, 'generateInterventionPlan'])->name('interventions.generate');
    Route::get('/skrining', [TargetAndInterventionController::class, 'skriningIndex']); // legacy redirect / alias
    Route::post('/skrining/generate', [TargetAndInterventionController::class, 'generateInterventionPlan']);

    // Modul Rekap Pemberian PMT & Telur oleh ASN & Daftar Tilik (Poin 1 Rapat)
    Route::get('/intervensi', [TargetAndInterventionController::class, 'monitoringIntervensiIndex'])->name('interventions.index');
    Route::post('/daftar-tilik', [TargetAndInterventionController::class, 'storeChecklistAssessment'])->name('checklist.store');
    Route::get('/daftar-tilik/{id}', [TargetAndInterventionController::class, 'showChecklistAssessment'])->name('checklist.show');

    // Modul Alokasi Sasaran Berbasis Kedekatan Wilayah Domisili (Poin 2 & 3 Rapat)
    Route::get('/alokasi-wilayah', [AllocationController::class, 'index'])->name('allocations.index');
    Route::get('/alokasi-wilayah/export-unassigned', [AllocationController::class, 'exportUnassigned'])->name('allocations.export-unassigned');
    Route::post('/alokasi-wilayah/manual', [AllocationController::class, 'manualAssign'])->name('allocations.manual-assign');
    Route::post('/alokasi-wilayah/{assignmentId}/release', [AllocationController::class, 'releaseAssignment'])->name('allocations.release');
    Route::post('/alokasi-wilayah/{assignmentId}/extend', [AllocationController::class, 'extendAssignment'])->name('allocations.extend');
    Route::post('/alokasi-wilayah/{assignmentId}/complete', [AllocationController::class, 'completeAssignment'])->name('allocations.complete');
    Route::post('/alokasi-wilayah/{assignmentId}/update-period', [AllocationController::class, 'updatePeriod'])->name('allocations.update-period');
    Route::post('/alokasi-wilayah/{assignmentId}/validate-target', [AllocationController::class, 'validateTarget'])->name('allocations.validate-target');


    // Modul Distribusi Telur
    Route::get('/telur', [\App\Http\Controllers\EggDistributionController::class, 'index'])->name('eggs.index');
    Route::post('/telur', [\App\Http\Controllers\EggDistributionController::class, 'store'])->name('eggs.store');
    Route::put('/telur/{eggDistribution}', [\App\Http\Controllers\EggDistributionController::class, 'update'])->name('eggs.update');
    Route::delete('/telur/{eggDistribution}', [\App\Http\Controllers\EggDistributionController::class, 'destroy'])->name('eggs.destroy');

    // Modul Log Kunjungan
    Route::get('/kunjungan', [\App\Http\Controllers\VisitController::class, 'index'])->name('visits.index');
    Route::post('/kunjungan', [\App\Http\Controllers\VisitController::class, 'store'])->name('visits.store');

    // Modul Digital KMS & Tumbuh Kembang
    Route::get('/kms', [\App\Http\Controllers\KmsDigitalController::class, 'index'])->name('kms.index');
    Route::post('/kms', [\App\Http\Controllers\KmsDigitalController::class, 'storeMeasurement'])->name('kms.store');

    // Modul Early Warning Tanda Bahaya
    Route::get('/tanda-bahaya', [\App\Http\Controllers\DangerSignController::class, 'index'])->name('danger-signs.index');
    Route::post('/tanda-bahaya', [\App\Http\Controllers\DangerSignController::class, 'store'])->name('danger-signs.store');

    // Modul 4 Aksi Cepat ASN
    Route::post('/aksi-asn/kunjungan', [\App\Http\Controllers\AsnActionController::class, 'storeVisit'])->name('asn.actions.visit');
    Route::post('/aksi-asn/telur', [\App\Http\Controllers\AsnActionController::class, 'storeEggDistribution'])->name('asn.actions.egg');
    Route::post('/aksi-asn/kms', [\App\Http\Controllers\AsnActionController::class, 'storeMeasurement'])->name('asn.actions.kms');
    Route::post('/aksi-asn/tanda-bahaya', [\App\Http\Controllers\AsnActionController::class, 'storeDangerSign'])->name('asn.actions.danger');

    // ASN Routes
    Route::middleware(['role:asn_pendamping'])->prefix('asn')->name('asn.')->group(function () {
        // Aksi pendampingan ASN lanjutan
    });

    // Leader Routes
    Route::middleware(['role:pimpinan'])->prefix('pimpinan')->name('pimpinan.')->group(function () {
        // Monitoring eksekutif lanjutan
    });

    // Health Routes
    Route::middleware(['role:petugas_kesehatan'])->prefix('kesehatan')->name('health.')->group(function () {
        // Validasi klinis lanjutan
    });

    // Admin Routes
    Route::middleware(['role:admin_program,super_admin'])->prefix('admin')->name('admin.')->group(function () {
        Route::get('/users', [\App\Http\Controllers\Admin\MasterAdminController::class, 'manageUsers'])->name('users.index');
        Route::post('/users', [\App\Http\Controllers\Admin\MasterAdminController::class, 'storeUser'])->name('users.store');
        Route::post('/users/{user}/reset-password', [\App\Http\Controllers\Admin\MasterAdminController::class, 'resetUserPassword'])->name('users.reset-password');
        Route::delete('/users/{user}', [\App\Http\Controllers\Admin\MasterAdminController::class, 'destroyUser'])->name('users.destroy');
        Route::get('/asn', [\App\Http\Controllers\Admin\MasterAdminController::class, 'manageAsn'])->name('asn.index');
        Route::post('/asn', [\App\Http\Controllers\Admin\MasterAdminController::class, 'storeAsn'])->name('asn.store');
        Route::put('/asn/{user}', [\App\Http\Controllers\Admin\MasterAdminController::class, 'updateAsn'])->name('asn.update');
        Route::delete('/asn/{user}', [\App\Http\Controllers\Admin\MasterAdminController::class, 'destroyAsn'])->name('asn.destroy');
        Route::get('/master-parameter', [\App\Http\Controllers\Admin\MasterAdminController::class, 'masterParameter'])->name('parameter.index');
        Route::get('/audit-trail', [\App\Http\Controllers\Admin\MasterAdminController::class, 'auditTrail'])->name('audit.index');
        Route::get('/import-excel', [\App\Http\Controllers\Admin\MasterAdminController::class, 'importExcelIndex'])->name('import.index');
        Route::get('/import-excel/template/{type}', [\App\Http\Controllers\Admin\MasterAdminController::class, 'downloadTemplate'])->name('import.template');
        Route::post('/import-excel/balita', [\App\Http\Controllers\Admin\MasterAdminController::class, 'importBalita'])->name('import.balita');
        Route::post('/import-excel/bumil', [\App\Http\Controllers\Admin\MasterAdminController::class, 'importBumil'])->name('import.bumil');
        Route::post('/import-excel/sasaran', [\App\Http\Controllers\Admin\MasterAdminController::class, 'importSasaran'])->name('import.sasaran');
        Route::post('/import-excel/asn', [\App\Http\Controllers\Admin\MasterAdminController::class, 'importAsn'])->name('import.asn');
        Route::post('/import-excel/rollback/{auditLog}', [\App\Http\Controllers\Admin\MasterAdminController::class, 'rollbackImport'])->name('import.rollback');
    });
});
