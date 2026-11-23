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
use App\Models\SubDistrict;
use App\Models\Village;
use App\Services\ExcelImportService;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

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
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone_number' => $validated['phone_number'] ?? '08123456789',
                'password' => Hash::make('asnpendamping'),
                'role' => 'asn_pendamping',
                'is_active' => true,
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
            return redirect()->back()->with('status', 'Data ASN berhasil ditambahkan dengan password default: password');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal menambahkan ASN: ' . $e->getMessage());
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
        $result = $excelService->importSasaran($file->getRealPath(), 'balita');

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
        $result = $excelService->importSasaran($file->getRealPath(), 'bumil_kek');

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
        $result = $excelService->importSasaran($file->getRealPath(), $request->force_target_type);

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
        $result = $excelService->importAsn($file->getRealPath());

        if ($result['status']) {
            return redirect()->route('admin.import.index', ['tab' => 'asn'])
                ->with('status', $result['message'])
                ->with('import_result', $result);
        }

        return redirect()->route('admin.import.index', ['tab' => 'asn'])
            ->with('error', $result['message'] ?? 'Gagal memproses data Excel ASN.')
            ->with('import_result', $result);
    }
}
