<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\AsnProfile;
use App\Models\Opd;
use App\Models\UnitKerja;
use App\Models\Jabatan;
use App\Models\Family;
use App\Models\Child;
use App\Models\PregnantMother;
use App\Models\InterventionCatalog;
use App\Models\DangerSignCatalog;
use App\Models\AuditLog;
use App\Models\PasswordHistory;
use App\Models\SubDistrict;
use App\Models\Village;
use App\Services\ExcelImportService;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class MasterAdminController extends Controller
{
    /**
     * Kelola Data ASN & Kuota Pendampingan
     * Dilengkapi Filter Berdasarkan Dinas / OPD
     */
    public function manageAsn(Request $request)
    {
        $search = $request->query('search');
        $opd = $request->query('opd');
        $jabatanId = $request->query('jabatan_id');

        $query = User::with([
            'asnProfile.unitKerja', 
            'asnProfile.jabatan', 
            'asnProfile.opd', 
            'asnProfile.village', 
            'asnProfile.subDistrict', 
            'asnProfile.district',
            'asnProfile.activeAssignments'
        ])->where('role', 'asn_pendamping');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%")
                  ->orWhereHas('asnProfile', function ($p) use ($search) {
                      $p->where('nip', 'LIKE', "%{$search}%");
                  });
            });
        }

        if ($opd) {
            $query->whereHas('asnProfile.opd', function ($p) use ($opd) {
                $p->where('name', 'LIKE', "%{$opd}%")
                  ->orWhere('code', 'LIKE', "%{$opd}%");
            });
        }

        if ($jabatanId) {
            $query->whereHas('asnProfile', function ($p) use ($jabatanId) {
                $p->where('jabatan_id', $jabatanId);
            });
        }

        $asnUsers = $query->latest('id')->paginate(15)->withQueryString();
        
        // Ambil Daftar Seluruh Dinas / OPD beserta Jumlah Pegawainya
        $opds = Opd::withCount('asnProfiles')->orderBy('name', 'asc')->get();
        $units = UnitKerja::orderBy('name', 'asc')->get();
        $jabatans = Jabatan::withCount('asnProfiles')->orderBy('id', 'asc')->get();

        return view('admin.manage_asn', compact('asnUsers', 'opds', 'units', 'jabatans', 'search', 'opd', 'jabatanId'));
    }

    /**
     * Simpan / Tambah Data ASN Baru
     */
    public function storeAsn(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'nip' => 'required|string|unique:asn_profiles,nip',
            'email' => 'required|email|unique:users,email',
            'phone_number' => 'nullable|string',
            'jabatan_id' => 'required|exists:jabatans,id',
            'opd_id' => 'required|exists:opds,id',
            'unit_kerja_name' => 'nullable|string',
            'rank_group' => 'nullable|string',
            'domicile_address' => 'required|string',
        ]);

        DB::beginTransaction();
        try {
            $tempPassword = Str::password(14, letters: true, numbers: true, symbols: true);
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone_number' => $validated['phone_number'] ?? '08123456789',
                'password' => Hash::make($tempPassword),
                'role' => 'asn_pendamping',
                'is_active' => true,
                'must_change_password' => true,
            ]);

            $jabatan = Jabatan::findOrFail($validated['jabatan_id']);
            $quota = $jabatan->default_quota ?? 1;

            // Unit Kerja
            $unitKerjaId = null;
            if (!empty($validated['unit_kerja_name'])) {
                $unit = UnitKerja::firstOrCreate(
                    ['opd_id' => $validated['opd_id'], 'name' => $validated['unit_kerja_name']]
                );
                $unitKerjaId = $unit->id;
            }

            AsnProfile::create([
                'user_id' => $user->id,
                'nip' => $validated['nip'],
                'name' => $validated['name'],
                'jabatan_id' => $validated['jabatan_id'],
                'rank_group' => $validated['rank_group'] ?? 'Penata',
                'opd_id' => $validated['opd_id'],
                'unit_kerja_id' => $unitKerjaId,
                'quota_target' => $quota,
                'status_asn' => 'pns',
                'domicile_address' => $validated['domicile_address'],
            ]);

            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'CREATE_ASN',
                'module' => 'Administrasi ASN',
                'description' => "Menambahkan ASN baru: {$validated['name']} (NIP: {$validated['nip']})",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            DB::commit();
            return redirect()->back()->with('status', "Data ASN berhasil ditambahkan. Kata sandi sementara (wajib diganti saat login pertama): {$tempPassword}");
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal menambahkan ASN', ['error' => $e->getMessage()]);
            return redirect()->back()->with('error', 'Gagal menambahkan ASN. Silakan periksa kembali data input atau hubungi Administrator.');
        }
    }

    /**
     * Perbarui / Edit Data Pegawai ASN & Kuota (Admin Program & Super Admin)
     */
    public function updateAsn(Request $request, User $user)
    {
        if ($user->role !== 'asn_pendamping') {
            return redirect()->back()->with('error', 'Hanya akun pegawai ASN yang dapat diedit melalui menu Kelola ASN.');
        }

        $profile = $user->asnProfile;
        $profileId = $profile?->id ?? 0;

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'nip' => 'required|string|max:30|unique:asn_profiles,nip,' . $profileId,
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'phone_number' => 'nullable|string|max:30',
            'jabatan_id' => 'required|exists:jabatans,id',
            'opd_id' => 'required|exists:opds,id',
            'unit_kerja_name' => 'nullable|string|max:255',
            'rank_group' => 'nullable|string|max:100',
            'quota_target' => 'nullable|integer|min:1|max:50',
            'domicile_address' => 'nullable|string|max:500',
            'is_active' => 'required|in:0,1',
        ]);

        DB::beginTransaction();
        try {
            $user->update([
                'name' => trim($validated['name']),
                'email' => trim($validated['email']),
                'phone_number' => $validated['phone_number'] ?? $user->phone_number,
                'is_active' => (bool) ((int) $validated['is_active']),
            ]);

            $jabatan = Jabatan::findOrFail($validated['jabatan_id']);
            $quota = !empty($validated['quota_target'])
                ? (int) $validated['quota_target']
                : (int) ($jabatan->default_quota ?? 1);

            $unitKerjaId = $profile?->unit_kerja_id;
            $unitName = trim((string) ($validated['unit_kerja_name'] ?? ''));
            if ($unitName !== '') {
                $unit = UnitKerja::firstOrCreate([
                    'opd_id' => $validated['opd_id'],
                    'name' => $unitName,
                ]);
                $unitKerjaId = $unit->id;
            } elseif ($profile && (int) $profile->opd_id !== (int) $validated['opd_id']) {
                $unitKerjaId = null;
            }

            if ($profile) {
                $profile->update([
                    'nip' => trim($validated['nip']),
                    'name' => trim($validated['name']),
                    'jabatan_id' => $validated['jabatan_id'],
                    'rank_group' => $validated['rank_group'] ?? $profile->rank_group,
                    'opd_id' => $validated['opd_id'],
                    'unit_kerja_id' => $unitKerjaId,
                    'quota_target' => $quota,
                    'domicile_address' => $validated['domicile_address'] ?? $profile->domicile_address,
                ]);
            } else {
                AsnProfile::create([
                    'user_id' => $user->id,
                    'nip' => trim($validated['nip']),
                    'name' => trim($validated['name']),
                    'jabatan_id' => $validated['jabatan_id'],
                    'rank_group' => $validated['rank_group'] ?? '-',
                    'opd_id' => $validated['opd_id'],
                    'unit_kerja_id' => $unitKerjaId,
                    'quota_target' => $quota,
                    'status_asn' => 'pns',
                    'domicile_address' => $validated['domicile_address'] ?? '-',
                ]);
            }

            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'UPDATE_ASN',
                'module' => 'Administrasi ASN',
                'description' => "Memperbarui data ASN: {$validated['name']} (NIP: {$validated['nip']}, Jabatan: {$jabatan->name}, Kuota: {$quota})",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            DB::commit();
            return redirect()->back()->with('status', "Data pegawai ASN {$validated['name']} berhasil diperbarui.");
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal memperbarui data ASN', ['error' => $e->getMessage(), 'user_id' => $user->id]);
            return redirect()->back()->with('error', 'Gagal memperbarui data ASN. Silakan coba lagi atau hubungi Administrator.');
        }
    }

    /**
     * Master Parameter & Intervensi
     */
    public function masterParameter()
    {
        $interventions = InterventionCatalog::latest()->get();
        $dangerSigns = DangerSignCatalog::latest()->get();

        return view('admin.master_parameter', compact('interventions', 'dangerSigns'));
    }

    /**
     * Audit Trail Log
     */
    public function auditTrail(Request $request)
    {
        $search = $request->query('search');

        $query = AuditLog::with('user')->latest();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('action', 'LIKE', "%{$search}%")
                  ->orWhere('module', 'LIKE', "%{$search}%")
                  ->orWhere('description', 'LIKE', "%{$search}%")
                  ->orWhereHas('user', function ($u) use ($search) {
                      $u->where('name', 'LIKE', "%{$search}%");
                  });
            });
        }

        $logs = $query->paginate(20);

        return view('admin.audit_trail', compact('logs', 'search'));
    }

    /**
     * Halaman Utama Import Data Excel Sasaran & ASN
     */
    public function importExcelIndex()
    {
        $totalChildren = Child::count();
        $totalPregnant = PregnantMother::count();
        // Disesuaikan hanya menghitung desa/kelurahan dari data sasaran yang masuk
        $totalVillages = Family::whereNotNull('village_id')->distinct('village_id')->count('village_id');
        $totalAsn = AsnProfile::count();
        $jabatans = Jabatan::all();
        $opds = Opd::orderBy('name')->get();

        $recentImports = AuditLog::whereIn('action', ['IMPORT_EXCEL_SASARAN', 'IMPORT_EXCEL_ASN'])
            ->with('user')
            ->latest()
            ->take(5)
            ->get();

        return view('admin.import_excel', compact(
            'totalChildren', 
            'totalPregnant', 
            'totalVillages', 
            'totalAsn',
            'jabatans',
            'opds',
            'recentImports'
        ));
    }

    /**
     * Unduh Template Excel Dinamis Sesuai Skema Database (Balita, Bumil KEK, ASN)
     */
    public function downloadTemplate(string $type, ExcelImportService $excelService)
    {
        if ($type === 'balita') {
            $spreadsheet = $excelService->generateBalitaTemplate();
            $filename = 'Template_Import_Sasaran_Balita_SIPENDAMPING.xlsx';
        } elseif ($type === 'bumil') {
            $spreadsheet = $excelService->generateBumilTemplate();
            $filename = 'Template_Import_Sasaran_Bumil_KEK_SIPENDAMPING.xlsx';
        } elseif ($type === 'asn') {
            $spreadsheet = $excelService->generateAsnTemplate();
            $filename = 'Template_Import_ASN_SIPENDAMPING.xlsx';
        } else {
            $spreadsheet = $excelService->generateBalitaTemplate();
            $filename = 'Template_Import_Sasaran_Balita_SIPENDAMPING.xlsx';
        }

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0, must-revalidate',
            'Pragma' => 'public',
        ]);
    }

    /**
     * Proses Unggah & Impor Excel Khusus Sasaran Balita
     */
    public function importBalita(Request $request, ExcelImportService $excelService)
    {
        $request->validate([
            'excel_file' => 'required|file|mimes:xlsx,xls,csv,txt|max:25600',
        ], [
            'excel_file.required' => 'Silakan pilih berkas Excel atau CSV Balita untuk diunggah.',
            'excel_file.mimes' => 'Format berkas harus berupa .xlsx, .xls, atau .csv.',
            'excel_file.max' => 'Ukuran berkas maksimal 25 MB.',
        ]);

        $file = $request->file('excel_file');
        $result = $excelService->importSasaran($file->getRealPath(), 'balita', $file->getClientOriginalName());

        if ($result['status']) {
            return redirect()->route('admin.import.index', ['tab' => 'balita'])
                ->with('status', $result['message'])
                ->with('import_result', $result);
        }

        return redirect()->route('admin.import.index', ['tab' => 'balita'])
            ->with('error', $result['message'] ?? 'Gagal memproses data Excel sasaran balita.')
            ->with('import_result', $result);
    }

    /**
     * Proses Unggah & Impor Excel Khusus Sasaran Ibu Hamil KEK
     */
    public function importBumil(Request $request, ExcelImportService $excelService)
    {
        $request->validate([
            'excel_file' => 'required|file|mimes:xlsx,xls,csv,txt|max:25600',
        ], [
            'excel_file.required' => 'Silakan pilih berkas Excel atau CSV Ibu Hamil KEK untuk diunggah.',
            'excel_file.mimes' => 'Format berkas harus berupa .xlsx, .xls, atau .csv.',
            'excel_file.max' => 'Ukuran berkas maksimal 25 MB.',
        ]);

        $file = $request->file('excel_file');
        $result = $excelService->importSasaran($file->getRealPath(), 'bumil_kek', $file->getClientOriginalName());

        if ($result['status']) {
            return redirect()->route('admin.import.index', ['tab' => 'bumil'])
                ->with('status', $result['message'])
                ->with('import_result', $result);
        }

        return redirect()->route('admin.import.index', ['tab' => 'bumil'])
            ->with('error', $result['message'] ?? 'Gagal memproses data Excel sasaran ibu hamil KEK.')
            ->with('import_result', $result);
    }

    /**
     * Proses Unggah & Impor Excel Data Sasaran (Fallback)
     */
    public function importSasaran(Request $request, ExcelImportService $excelService)
    {
        $request->validate([
            'excel_file' => 'required|file|mimes:xlsx,xls,csv,txt|max:25600',
            'force_target_type' => 'nullable|in:balita,bumil_kek',
        ], [
            'excel_file.required' => 'Silakan pilih berkas Excel atau CSV untuk diunggah.',
            'excel_file.mimes' => 'Format berkas harus berupa .xlsx, .xls, atau .csv.',
            'excel_file.max' => 'Ukuran berkas maksimal 25 MB.',
        ]);

        $file = $request->file('excel_file');
        $result = $excelService->importSasaran($file->getRealPath(), $request->force_target_type, $file->getClientOriginalName());

        $tab = ($request->force_target_type === 'bumil_kek') ? 'bumil' : 'balita';

        if ($result['status']) {
            return redirect()->route('admin.import.index', ['tab' => $tab])
                ->with('status', $result['message'])
                ->with('import_result', $result);
        }

        return redirect()->route('admin.import.index', ['tab' => $tab])
            ->with('error', $result['message'] ?? 'Gagal memproses data Excel sasaran.')
            ->with('import_result', $result);
    }

    /**
     * Proses Unggah & Impor Excel Data ASN Pendamping
     */
    public function importAsn(Request $request, ExcelImportService $excelService)
    {
        $request->validate([
            'excel_file' => 'required|file|mimes:xlsx,xls,csv,txt|max:25600',
        ], [
            'excel_file.required' => 'Silakan pilih berkas Excel atau CSV ASN untuk diunggah.',
            'excel_file.mimes' => 'Format berkas harus berupa .xlsx, .xls, atau .csv.',
            'excel_file.max' => 'Ukuran berkas maksimal 25 MB.',
        ]);

        $file = $request->file('excel_file');
        $result = $excelService->importAsn($file->getRealPath(), $file->getClientOriginalName());

        if ($result['status']) {
            return redirect()->route('admin.import.index', ['tab' => 'asn'])
                ->with('status', $result['message'])
                ->with('import_result', $result);
        }

        return redirect()->route('admin.import.index', ['tab' => 'asn'])
            ->with('error', $result['message'] ?? 'Gagal memproses data Excel ASN.')
            ->with('import_result', $result);
    }

    /**
     * Rollback / Batalkan Batch Impor Sasaran Terbaru
     */
    public function rollbackImport(Request $request, AuditLog $auditLog, ExcelImportService $excelService)
    {
        $actor = auth()->user();
        if (!$actor || !$actor->isSuperAdmin()) {
            abort(403, 'Untuk sementara, hanya Super Administrator yang dapat melakukan rollback database impor Excel.');
        }

        $result = $excelService->rollbackSasaranBatch($auditLog);

        if ($result['status']) {
            return redirect()->route('admin.import.index')
                ->with('status', $result['message']);
        }

        return redirect()->route('admin.import.index')
            ->with('error', $result['message'] ?? 'Gagal melakukan rollback batch impor.');
    }

    /**
     * Kelola Seluruh Akun User & Reset Password (Admin & Super Admin)
     */
    public function manageUsers(Request $request)
    {
        $search = $request->query('search');
        $role = $request->query('role');

        $query = User::with(['asnProfile.opd', 'asnProfile.jabatan']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%")
                  ->orWhere('phone_number', 'LIKE', "%{$search}%")
                  ->orWhereHas('asnProfile', function ($p) use ($search) {
                      $p->where('nip', 'LIKE', "%{$search}%");
                  });
            });
        }

        if ($role) {
            $query->where('role', $role);
        }

        $users = $query->latest('id')->paginate(20)->withQueryString();

        $roleCounts = User::select('role', DB::raw('count(*) as total'))
            ->groupBy('role')
            ->pluck('total', 'role');

        return view('admin.manage_users', compact('users', 'search', 'role', 'roleCounts'));
    }

    /**
     * Tambah Akun User Baru oleh Admin Program atau Super Admin
     */
    public function storeUser(Request $request)
    {
        $actor = auth()->user();
        $allowedRoles = $actor->isSuperAdmin()
            ? ['super_admin', 'admin_program', 'asn_pendamping', 'petugas_kesehatan', 'pimpinan']
            : ['admin_program', 'asn_pendamping', 'petugas_kesehatan', 'pimpinan'];

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone_number' => ['nullable', 'string', 'max:30'],
            'role' => ['required', 'in:' . implode(',', $allowedRoles)],
            'puskesmas_name' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'string', 'confirmed', Password::min(12)->mixedCase()->numbers()->symbols()],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email tersebut sudah terdaftar.',
            'role.required' => 'Role pengguna wajib dipilih.',
            'role.in' => 'Role pengguna tidak valid atau tidak diizinkan.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 12 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone_number' => $validated['phone_number'] ?? null,
            'role' => $validated['role'],
            'puskesmas_name' => $validated['role'] === 'petugas_kesehatan' ? ($validated['puskesmas_name'] ?? null) : null,
            'password' => Hash::make($validated['password']),
            'is_active' => $request->boolean('is_active', true),
        ]);

        AuditLog::create([
            'user_id' => $actor->id,
            'event' => 'admin_create_user',
            'auditable_type' => get_class($user),
            'auditable_id' => $user->id,
            'new_values' => [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'is_active' => $user->is_active,
            ],
            'url' => $request->fullUrl(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        return redirect()->route('admin.users.index')
            ->with('status', "Akun user {$user->name} ({$user->email}) berhasil ditambahkan.");
    }

    /**
     * Reset Password User oleh Admin Program atau Super Admin
     */
    public function resetUserPassword(Request $request, User $user)
    {
        $actor = auth()->user();

        if ($actor->isAdminProgram() && $user->isSuperAdmin()) {
            return back()->with('error', 'Admin Program tidak memiliki izin untuk mereset kata sandi akun Super Admin.');
        }

        $validated = $request->validate([
            'new_password' => ['required', 'string', 'confirmed', Password::min(12)->mixedCase()->numbers()->symbols()],
        ], [
            'new_password.required' => 'Kata sandi baru wajib diisi.',
            'new_password.min' => 'Kata sandi baru minimal 12 karakter.',
            'new_password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        if (PasswordHistory::wasRecentlyUsed($user, $validated['new_password'], 5)) {
            return back()->with('error', 'Kata sandi baru tidak boleh sama dengan 5 kata sandi terakhir pengguna.');
        }

        $hashed = Hash::make($validated['new_password']);
        $user->update([
            'password' => $hashed,
            'must_change_password' => false,
            'password_changed_at' => now(),
        ]);
        PasswordHistory::record($user, $hashed);

        AuditLog::create([
            'user_id' => $actor->id,
            'event' => 'admin_reset_password',
            'auditable_type' => get_class($user),
            'auditable_id' => $user->id,
            'new_values' => [
                'target_user_id' => $user->id,
                'target_user_email' => $user->email,
                'target_user_role' => $user->role,
            ],
            'url' => $request->fullUrl(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        return back()->with('status', "Kata sandi akun {$user->name} ({$user->email}) berhasil direset.");
    }

    /**
     * Hapus Akun User dari menu Kelola User (Khusus Super Admin)
     */
    public function destroyUser(Request $request, User $user)
    {
        $actor = auth()->user();
        if (!$actor || !$actor->isSuperAdmin()) {
            abort(403, 'Hanya Super Administrator yang dapat menghapus akun user.');
        }

        if ((int) $user->id === (int) $actor->id) {
            return redirect()->back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $deletedName = $user->name;
        $deletedEmail = $user->email;

        DB::beginTransaction();
        try {
            $asnProfile = $user->asnProfile;
            if ($asnProfile) {
                $activeAssignments = $asnProfile->activeAssignments()->get();
                foreach ($activeAssignments as $assign) {
                    $assign->update([
                        'status' => 'released',
                        'end_date' => now()->toDateString(),
                        'notes' => ($assign->notes ? $assign->notes . "\n" : '') . "Dilepas otomatis karena akun user dihapus oleh {$actor->name} pada " . now()->format('d/m/Y H:i'),
                    ]);
                }
                $asnProfile->delete();
            }

            $user->update(['is_active' => false]);
            $user->delete();

            AuditLog::create([
                'user_id' => $actor->id,
                'event' => 'super_admin_delete_user',
                'auditable_type' => get_class($user),
                'auditable_id' => $user->id,
                'new_values' => [
                    'deleted_user_name' => $deletedName,
                    'deleted_user_email' => $deletedEmail,
                    'deleted_user_role' => $user->role,
                ],
                'url' => $request->fullUrl(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);

            DB::commit();

            return redirect()->route('admin.users.index')
                ->with('status', "Akun user {$deletedName} ({$deletedEmail}) berhasil dihapus.");
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Gagal menghapus akun user', ['error' => $e->getMessage(), 'user_id' => $user->id]);
            return redirect()->back()->with('error', 'Gagal menghapus akun user. Silakan coba lagi atau hubungi Administrator.');
        }
    }

    /**
     * Hapus ASN dari Kelola ASN & Kuota (Khusus Super Admin)
     */
    public function destroyAsn(Request $request, User $user)
    {
        $actor = auth()->user();
        if (!$actor || !$actor->isSuperAdmin()) {
            abort(403, 'Hanya Super Administrator yang dapat menghapus akun ASN.');
        }

        $validated = $request->validate([
            'deletion_reason' => ['required', 'in:Pensiun,Naik Jenjang,Mutasi,Data Ganda,Lainnya'],
            'deletion_notes' => ['nullable', 'string', 'max:500'],
        ]);

        DB::beginTransaction();
        try {
            $asnProfile = $user->asnProfile;
            $releasedCount = 0;

            if ($asnProfile) {
                $activeAssignments = $asnProfile->activeAssignments()->get();
                foreach ($activeAssignments as $assign) {
                    $assign->update([
                        'status' => 'released',
                        'end_date' => now()->toDateString(),
                        'notes' => ($assign->notes ? $assign->notes . "\n" : '') . "Dilepas otomatis karena akun ASN dihapus ({$validated['deletion_reason']}) oleh {$actor->name} pada " . now()->format('d/m/Y H:i'),
                    ]);
                    $releasedCount++;
                }
                $asnProfile->delete();
            }

            $user->update(['is_active' => false]);
            $user->delete();

            AuditLog::create([
                'user_id' => $actor->id,
                'event' => 'super_admin_delete_asn',
                'auditable_type' => get_class($user),
                'auditable_id' => $user->id,
                'new_values' => [
                    'deleted_user_name' => $user->name,
                    'deleted_user_email' => $user->email,
                    'reason' => $validated['deletion_reason'],
                    'notes' => $validated['deletion_notes'] ?? null,
                    'released_assignments' => $releasedCount,
                ],
                'url' => $request->fullUrl(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);

            DB::commit();

            return back()->with('status', "Akun ASN {$user->name} berhasil dihapus ({$validated['deletion_reason']}). {$releasedCount} sasaran aktif dilepas kembali ke pool.");
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal menghapus akun ASN', ['error' => $e->getMessage(), 'user_id' => $user->id]);
            return back()->with('error', 'Gagal menghapus akun ASN. Silakan coba lagi atau hubungi Administrator.');
        }
    }
}
