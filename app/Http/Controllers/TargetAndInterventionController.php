<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Assignment;
use App\Models\AssignmentItem;
use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\Child;
use App\Models\ChildMeasurement;
use App\Models\PregnantMother;
use App\Models\AuditLog;
use App\Models\FollowUp;
use App\Models\AsnProfile;
use App\Models\Village;
use App\Models\District;
use App\Models\SubDistrict;
use App\Models\ChecklistAssessment;
use App\Models\EggDistribution;
use App\Models\Opd;
use App\Services\EarlyWarningService;
use App\Services\AuditLogService;
use App\Services\ExcelImportService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TargetAndInterventionController extends Controller
{
    /**
     * Halaman Data Sasaran (Poin 4 Rapat: 2 Tab Pilihan Ibu Hamil KEK & Balita Gizi Kurang)
     */
    public function dataSasaranIndex(Request $request)
    {
        $user = Auth::user();
        if ($user->isAsnPendamping()) {
            abort(403, 'Menu Data Semua Sasaran hanya untuk Admin, Sekda, dan Petugas Puskesmas.');
        }

        $tab = $request->query('tab', 'gizi_kurang'); // 'gizi_kurang' or 'bumil_kek'
        $search = $request->query('q');
        $statusFilter = $request->query('status'); // 'assigned', 'unassigned', or all
        $districtFilter = $request->query('district_id');
        $subDistrictFilter = $request->query('sub_district_id');
        $ageFilter = $request->query('age_filter'); // 'all', 'under_5', 'over_5', 'baduta'
        $targetStatusFilter = $request->query('target_status', 'active'); // 'all', 'active', 'excluded'

        $selectedAsn = $user->asnProfile ?? null;

        // Kunci wilayah kerja jika login sebagai Puskesmas (tidak bisa melihat di luar wilayah kerja)
        if ($user->isPuskesmas()) {
            $districtFilter = $user->district_id;
            $subDistrictFilter = $user->sub_district_id;
        }

        $cutoff5Years = now()->subMonths(60)->toDateString();
        $cutoff2Years = now()->subMonths(24)->toDateString();

        $children = collect();
        $pregnantMothers = collect();

        if ($tab === 'gizi_kurang') {
            $query = Child::with([
                'member.family.village.subDistrict.district',
                'activeAssignmentItem.assignment.asnProfile.opd',
                'activeAssignmentItem.assignment.asnProfile.user',
                'latestMeasurement',
                'excludedByUser'
            ]);

            if ($user->isPuskesmas()) {
                $this->applyPuskesmasScope($query, $user);
            }

            // Filter Status Sasaran (Aktif / Dikeluarkan / Semua)
            if ($targetStatusFilter === 'active') {
                $query->where('status', 'active');
            } elseif ($targetStatusFilter === 'excluded') {
                $query->whereIn('status', ['over_5_years', 'graduated_age', 'excluded']);
            }

            // Filter Rentang Usia Balita
            if ($ageFilter === 'over_5') {
                $query->whereHas('member', fn($m) => $m->where('birth_date', '<=', $cutoff5Years));
            } elseif ($ageFilter === 'under_5') {
                $query->whereHas('member', fn($m) => $m->where('birth_date', '>', $cutoff5Years));
            } elseif ($ageFilter === 'baduta') {
                $query->whereHas('member', fn($m) => $m->where('birth_date', '>', $cutoff2Years));
            }

            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->whereHas('member', function ($m) use ($search) {
                        $m->where('name', 'like', "%{$search}%")
                          ->orWhere('nik', 'like', "%{$search}%");
                    })->orWhereHas('member.family', function ($f) use ($search) {
                        $f->where('head_of_family_name', 'like', "%{$search}%")
                          ->orWhere('address', 'like', "%{$search}%");
                    });
                });
            }

            if ($districtFilter && !$user->isPuskesmas()) {
                $query->whereHas('member.family.village.subDistrict', function ($sd) use ($districtFilter) {
                    $sd->where('district_id', $districtFilter);
                });
            }

            if ($subDistrictFilter && !$user->isPuskesmas()) {
                $query->whereHas('member.family.village', function ($v) use ($subDistrictFilter) {
                    $v->where('sub_district_id', $subDistrictFilter);
                });
            }

            if ($statusFilter === 'assigned') {
                $query->whereHas('activeAssignmentItem');
            } elseif ($statusFilter === 'unassigned') {
                $query->whereDoesntHave('activeAssignmentItem');
            }

            $children = $query->latest('id')->paginate(15)->withQueryString();
        } else {
            $query = PregnantMother::with([
                'member.family.village.subDistrict.district',
                'activeAssignmentItem.assignment.asnProfile.opd',
                'activeAssignmentItem.assignment.asnProfile.user',
                'latestMonitoring',
                'excludedByUser',
            ]);

            if ($user->isPuskesmas()) {
                $this->applyPuskesmasScope($query, $user);
            }

            if ($targetStatusFilter === 'active') {
                $query->where('status', 'pregnant')->whereNull('excluded_at');
            } elseif ($targetStatusFilter === 'excluded') {
                $query->where(function ($q) {
                    $q->whereNotNull('excluded_at')
                      ->orWhereIn('status', ['delivered', 'aborted', 'moved']);
                });
            }

            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->whereHas('member', function ($m) use ($search) {
                        $m->where('name', 'like', "%{$search}%")
                          ->orWhere('nik', 'like', "%{$search}%");
                    })->orWhereHas('member.family', function ($f) use ($search) {
                        $f->where('head_of_family_name', 'like', "%{$search}%")
                          ->orWhere('address', 'like', "%{$search}%");
                    });
                });
            }

            if ($districtFilter && !$user->isPuskesmas()) {
                $query->whereHas('member.family.village.subDistrict', function ($sd) use ($districtFilter) {
                    $sd->where('district_id', $districtFilter);
                });
            }

            if ($subDistrictFilter && !$user->isPuskesmas()) {
                $query->whereHas('member.family.village', function ($v) use ($subDistrictFilter) {
                    $v->where('sub_district_id', $subDistrictFilter);
                });
            }

            if ($statusFilter === 'assigned') {
                $query->whereHas('activeAssignmentItem');
            } elseif ($statusFilter === 'unassigned') {
                $query->whereDoesntHave('activeAssignmentItem');
            }

            $pregnantMothers = $query->latest('id')->paginate(15)->withQueryString();
        }

        // Hitung Deteksi Balita Lewat Usia 5 Tahun (>= 60 Bulan) & Status Aktif/Dikeluarkan
        $qOverAge = Child::where('status', 'active')
            ->whereHas('member', fn($m) => $m->where('birth_date', '<=', $cutoff5Years));
        $qActiveChildren = Child::where('status', 'active');
        $qExcludedChildren = Child::whereIn('status', ['over_5_years', 'graduated_age', 'excluded']);
        $qActiveBumil = PregnantMother::where('status', 'pregnant')->whereNull('excluded_at');
        $qExcludedBumil = PregnantMother::where(function ($q) {
            $q->whereNotNull('excluded_at')->orWhereIn('status', ['delivered', 'aborted', 'moved']);
        });

        if ($user->isPuskesmas()) {
            $this->applyPuskesmasScope($qOverAge, $user);
            $this->applyPuskesmasScope($qActiveChildren, $user);
            $this->applyPuskesmasScope($qExcludedChildren, $user);
            $this->applyPuskesmasScope($qActiveBumil, $user);
            $this->applyPuskesmasScope($qExcludedBumil, $user);

            $qBalita = Child::query();
            $this->applyPuskesmasScope($qBalita, $user);
            $totalGiziKurang = $qBalita->count();

            $qBumil = PregnantMother::query();
            $this->applyPuskesmasScope($qBumil, $user);
            $totalBumilKek = $qBumil->count();

            $districts = $user->district ? collect([$user->district]) : collect();
            $subDistricts = $user->subDistrict ? collect([$user->subDistrict]) : collect();
        } else {
            $totalGiziKurang = Child::count();
            $totalBumilKek = PregnantMother::count();
            $districts = District::orderBy('name')->get();
            $subDistricts = $districtFilter ? SubDistrict::where('district_id', $districtFilter)->orderBy('name')->get() : collect();
        }

        $overAgeActiveCount = $qOverAge->count();
        $totalActiveChildren = $qActiveChildren->count();
        $totalExcludedChildren = $qExcludedChildren->count();
        $totalActiveBumil = $qActiveBumil->count();
        $totalExcludedBumil = $qExcludedBumil->count();

        return view('targets.index', compact(
            'tab', 'children', 'pregnantMothers', 'totalGiziKurang', 'totalBumilKek',
            'districts', 'subDistricts', 'selectedAsn', 'overAgeActiveCount',
            'totalActiveChildren', 'totalExcludedChildren', 'totalActiveBumil', 'totalExcludedBumil',
            'ageFilter', 'targetStatusFilter'
        ));
    }

    /**
     * Terapkan Filter Wilayah Kerja Khusus Role Puskesmas
     */
    private function applyPuskesmasScope($query, $user)
    {
        $query->whereHas('member.family', function ($f) use ($user) {
            $user->scopePuskesmasFamilyQuery($f);
        });
    }

    /**
     * API Auto-Search ASN Pendamping (Nama / NIP) untuk Modal Tambah Sasaran Manual
     */
    public function searchAsn(Request $request)
    {
        $this->authorizeAdminAction();

        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        $results = AsnProfile::with(['opd', 'jabatan'])
            ->withCount('activeAssignments')
            ->where(function ($query) use ($q) {
                $query->where('name', 'like', "%{$q}%")
                      ->orWhere('nip', 'like', "%{$q}%");
            })
            ->orderBy('name', 'asc')
            ->limit(15)
            ->get()
            ->map(function ($asn) {
                $rules = $asn->getQuotaRules();
                return [
                    'id' => $asn->id,
                    'name' => $asn->name,
                    'nip' => $asn->nip,
                    'opd' => $asn->opd?->name ?? '-',
                    'jabatan' => $asn->jabatan?->name ?? 'ASN',
                    'active_count' => $asn->active_assignments_count,
                    'quota_total' => $rules['total'] ?? (int) ($asn->quota_target ?? 1),
                ];
            });

        return response()->json($results);
    }

    /**
     * Input Manual Tambah Sasaran (Balita / Ibu Hamil KEK) — Khusus Admin & Super Admin
     */
    public function storeSasaran(Request $request)
    {
        $user = Auth::user();
        if (!$user->isSuperAdmin() && !$user->isAdminProgram()) {
            abort(403, 'Hanya Admin Program atau Super Admin yang dapat menambah sasaran secara manual.');
        }

        $validated = $request->validate([
            'target_type' => 'required|in:balita,bumil_kek',
            'name' => 'required|string|max:255',
            'nik' => 'nullable|string|max:20',
            'gender' => 'nullable|in:L,P',
            'birth_date' => 'nullable|date',
            'head_of_family_name' => 'required|string|max:255',
            'kk_number' => 'nullable|string|max:30',
            'phone_number' => 'nullable|string|max:30',
            'district_id' => 'required|exists:districts,id',
            'sub_district_id' => 'nullable|exists:sub_districts,id',
            'village_id' => 'nullable|exists:villages,id',
            'address' => 'nullable|string|max:500',
            'posyandu' => 'nullable|string|max:120',
            'puskesmas' => 'nullable|string|max:120',
            'economic_status' => 'nullable|in:desil_1,desil_2,desil_3,desil_4,non_desil',
            'bpjs_status' => 'nullable|in:pbi_apbn,pbi_apbd,mandiri,non_bpjs',
            'weight_kg' => 'nullable|numeric|min:0.5|max:60',
            'height_cm' => 'nullable|numeric|min:20|max:160',
            'nutrition_status' => 'nullable|in:gizi_kurang,gizi_buruk,stunting,normal',
            'gestational_age_weeks' => 'nullable|integer|min:1|max:45',
            'lila' => 'nullable|numeric|min:0|max:100',
            'hb' => 'nullable|numeric|min:0|max:30',
            'hpht' => 'nullable|date',
            'hpl' => 'nullable|date',
            'asn_profile_id' => 'nullable|exists:asn_profiles,id',
        ]);

        DB::beginTransaction();
        try {
            $villageId = $validated['village_id'] ?? null;
            if (!$villageId && !empty($validated['sub_district_id'])) {
                $villageId = Village::where('sub_district_id', $validated['sub_district_id'])->value('id');
            }
            if (!$villageId) {
                $subId = SubDistrict::where('district_id', $validated['district_id'])->value('id');
                $villageId = $subId ? Village::where('sub_district_id', $subId)->value('id') : Village::value('id');
            }

            $kkNumber = preg_replace('/[^0-9]/', '', (string) ($validated['kk_number'] ?? ''));
            if ($kkNumber === '') {
                $kkNumber = '32' . date('ym') . str_pad((string) mt_rand(1, 9999999999), 10, '0', STR_PAD_LEFT);
            }

            $fullAddress = trim($validated['address']);
            if (!empty($validated['posyandu']) && !str_contains(strtolower($fullAddress), 'posyandu')) {
                $fullAddress .= ' (Posyandu: ' . trim($validated['posyandu']) . ')';
            }
            if (!empty($validated['puskesmas']) && !str_contains(strtolower($fullAddress), 'pusk')) {
                $fullAddress .= ' (Pusk: ' . trim($validated['puskesmas']) . ')';
            }

            $economicStatus = $validated['economic_status'] ?? 'desil_1';
            $bpjsStatus = $validated['bpjs_status'] ?? 'pbi_apbn';

            $family = Family::create([
                'family_card_number' => $kkNumber,
                'head_of_family_name' => $validated['head_of_family_name'],
                'phone_number' => $validated['phone_number'] ?? null,
                'village_id' => $villageId,
                'address' => $fullAddress,
                'economic_status' => $economicStatus,
                'is_poor_family' => $economicStatus !== 'non_desil',
                'bpjs_status' => $bpjsStatus,
            ]);

            $rawNikInput = trim((string) ($validated['nik'] ?? ''));
            $nik = ($rawNikInput === '' || $rawNikInput === '-')
                ? null
                : preg_replace('/[^0-9]/', '', $rawNikInput);
            if ($nik === '') {
                $nik = null;
            }
            if ($nik !== null && FamilyMember::where('nik', $nik)->exists()) {
                DB::rollBack();
                return back()->withInput()->with('error', "NIK {$nik} sudah terdaftar pada sasaran lain.");
            }

            $isBalita = $validated['target_type'] === 'balita';
            $birthDate = !empty($validated['birth_date'])
                ? $validated['birth_date']
                : ($isBalita ? now()->subYears(2)->toDateString() : '1995-01-01');

            $member = FamilyMember::create([
                'family_id' => $family->id,
                'nik' => $nik,
                'name' => $validated['name'],
                'relationship_status' => $isBalita ? 'anak' : 'ibu',
                'gender' => $isBalita ? ($validated['gender'] ?? 'L') : 'P',
                'birth_date' => $birthDate,
            ]);

            if ($isBalita) {
                $nutritionStatus = $validated['nutrition_status'] ?? 'gizi_kurang';
                $child = Child::create([
                    'family_member_id' => $member->id,
                    'birth_weight' => 3.0,
                    'birth_length' => 49.0,
                    'immunization_status' => 'lengkap',
                    'latest_wasting_status' => in_array($nutritionStatus, ['gizi_kurang', 'gizi_buruk']) ? 'indikasi_wasting' : 'normal',
                    'latest_stunting_status' => $nutritionStatus === 'stunting' ? 'indikasi_stunting' : 'normal',
                    'latest_underweight_status' => $nutritionStatus === 'gizi_buruk' ? 'gizi_buruk' : ($nutritionStatus === 'gizi_kurang' ? 'indikasi_underweight' : 'normal'),
                    'latest_development_status' => 'sesuai',
                    'overall_risk_level' => $nutritionStatus === 'gizi_buruk' ? 'high' : 'medium',
                    'status' => 'active',
                ]);

                $ageMonths = max(0, (int) Carbon::parse($birthDate)->diffInMonths(now()));
                ChildMeasurement::create([
                    'child_id' => $child->id,
                    'measurement_date' => now()->toDateString(),
                    'age_in_months' => $ageMonths,
                    'weight' => $validated['weight_kg'] ?? 8.5,
                    'height' => $validated['height_cm'] ?? 75.0,
                    'bb_u_zscore' => -2.2,
                    'tb_u_zscore' => -1.5,
                    'bb_tb_zscore' => -2.1,
                    'status_bb_tb' => $nutritionStatus === 'gizi_buruk' ? 'gizi_buruk' : ($nutritionStatus === 'gizi_kurang' ? 'gizi_kurang' : 'gizi_baik'),
                    'recorded_by' => $user->id,
                ]);
                $bumil = null;
            } else {
                $weeks = (int) ($validated['gestational_age_weeks'] ?? 16);
                $hpht = !empty($validated['hpht']) ? $validated['hpht'] : now()->subWeeks($weeks)->toDateString();
                $hpl = !empty($validated['hpl']) ? $validated['hpl'] : Carbon::parse($hpht)->addDays(280)->toDateString();
                $lila = (float) ($validated['lila'] ?? 21.5);
                $hb = (float) ($validated['hb'] ?? 10.5);
                $bumil = PregnantMother::create([
                    'family_member_id' => $member->id,
                    'hpht' => $hpht,
                    'hpl' => $hpl,
                    'gestational_age_weeks_init' => $weeks,
                    'initial_lila' => $lila,
                    'initial_hb' => $hb,
                    'is_kek_indicator' => $lila < 23.5,
                    'is_anemia_indicator' => $hb < 11.0,
                    'status' => 'pregnant',
                ]);
                $child = null;
            }

            if (!empty($validated['asn_profile_id'])) {
                $asnProfile = AsnProfile::find($validated['asn_profile_id']);
                if ($asnProfile) {
                    $startDate = now()->toDateString();
                    $endDate = now()->addDays($isBalita ? 56 : 90)->toDateString();
                    $assignment = Assignment::create([
                        'asn_profile_id' => $asnProfile->id,
                        'family_id' => $family->id,
                        'start_date' => $startDate,
                        'end_date' => $endDate,
                        'status' => 'active',
                        'assigned_by' => $user->id,
                        'notes' => "Dialokasikan langsung saat tambah sasaran manual oleh {$user->name}",
                    ]);

                    AssignmentItem::create([
                        'assignment_id' => $assignment->id,
                        'target_type' => $isBalita ? 'child' : 'pregnant_mother',
                        'child_id' => $child?->id,
                        'pregnant_mother_id' => $bumil?->id,
                    ]);
                }
            }

            AuditLog::create([
                'user_id' => $user->id,
                'action' => 'MANUAL_CREATE_SASARAN',
                'module' => 'Data Sasaran',
                'description' => "Menambah sasaran manual ({$validated['target_type']}): {$validated['name']}",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            DB::commit();

            return redirect()->route('targets.index', ['tab' => $isBalita ? 'gizi_kurang' : 'bumil_kek'])
                ->with('status', "Sasaran {$validated['name']} berhasil ditambahkan secara manual.");
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal menambah sasaran manual', ['error' => $e->getMessage(), 'user_id' => $user->id]);
            return back()->withInput()->with('error', 'Gagal menambah sasaran. Silakan periksa kembali data input atau hubungi Administrator.');
        }
    }

    /**
     * Upload Tambahan Data Sasaran Menggunakan Excel (Poin 4 Rapat)
     */
    public function uploadExcelSasaran(Request $request, ExcelImportService $excelService)
    {
        $this->authorizeAdminAction();

        $request->validate([
            'excel_file' => 'required|file|mimes:xlsx,xls,csv,txt|max:25600',
            'target_type' => 'required|in:gizi_kurang,bumil_kek',
        ], [
            'excel_file.required' => 'Silakan pilih berkas Excel atau CSV untuk diunggah.',
            'excel_file.mimes' => 'Format berkas harus berupa .xlsx, .xls, atau .csv.',
            'excel_file.max' => 'Ukuran berkas maksimal 25 MB.',
        ]);

        $file = $request->file('excel_file');
        $result = $excelService->importSasaran($file->getRealPath(), $request->target_type, $file->getClientOriginalName());

        if (!$result['status']) {
            return back()->with('error', 'Gagal Impor Excel: ' . ($result['message'] ?? 'Terjadi kesalahan saat memproses data.'));
        }

        return redirect()->route('targets.index', ['tab' => $request->target_type])
            ->with('status', $result['message']);
    }

    private function authorizeAdminAction()
    {
        $user = Auth::user();
        if (!$user || (!$user->isSuperAdmin() && !$user->isAdminProgram())) {
            abort(403, 'Aksi ini hanya dapat dilakukan oleh Admin Program atau Super Administrator.');
        }

        return $user;
    }

    private function authorizeAssignmentAccess(?Assignment $assignment, bool $allowWrite = false)
    {
        $user = Auth::user();
        if (!$user || !$assignment) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses data penugasan ini.');
        }

        if ($user->isSuperAdmin() || $user->isAdminProgram()) {
            return $user;
        }

        if ($user->asnProfile && (int) $assignment->asn_profile_id === (int) $user->asnProfile->id) {
            return $user;
        }

        $assignment->loadMissing('asnProfile', 'family');

        if (($user->isPimpinan() || $user->isJpt()) && $user->asnProfile?->opd_id) {
            if ((int) $assignment->asnProfile?->opd_id === (int) $user->asnProfile->opd_id) {
                return $user;
            }
        }

        if (!$allowWrite && ($user->isSekda() || $user->isPetugasKesehatan())) {
            return $user;
        }

        if ($user->isPuskesmas() && $assignment->family) {
            $inScope = Family::where('id', $assignment->family_id)
                ->where(fn($q) => $user->scopePuskesmasFamilyQuery($q))
                ->exists();
            if ($inScope) {
                return $user;
            }
        }

        abort(403, 'Anda tidak memiliki izin untuk mengakses data penugasan ini.');
    }

    /**
     * Keluarkan Sasaran Balita (Single Action)
     */
    public function excludeChildTarget(Request $request, $id)
    {
        $this->authorizeAdminAction();
        $request->validate([
            'reason' => 'required|string|max:150',
            'notes' => 'nullable|string|max:500',
        ], [
            'reason.required' => 'Pilih atau masukkan alasan pengeluaran sasaran.',
        ]);

        $child = Child::with(['member.family', 'activeAssignmentItem.assignment'])->findOrFail($id);

        $isOverAge = $child->isOverFiveYears() || str_contains(strtolower($request->reason), '5 tahun') || str_contains(strtolower($request->reason), 'lewat usia');
        $newStatus = $isOverAge ? 'over_5_years' : 'excluded';

        $oldValues = $child->only(['status', 'exclusion_reason', 'exclusion_notes', 'excluded_at', 'excluded_by']);

        $child->update([
            'status' => $newStatus,
            'exclusion_reason' => mb_substr($request->reason, 0, 100),
            'exclusion_notes' => $request->notes,
            'excluded_at' => now(),
            'excluded_by' => Auth::id(),
        ]);

        // Jika balita sedang didampingi ASN, lepaskan item penugasan
        if ($child->activeAssignmentItem) {
            $assignment = $child->activeAssignmentItem->assignment;
            $child->activeAssignmentItem->delete();
            if ($assignment && $assignment->items()->count() === 0) {
                $assignment->update([
                    'status' => 'completed',
                    'notes' => ($assignment->notes ? $assignment->notes . " | " : "") . "Sasaran dikeluarkan: " . $request->reason,
                ]);
            }
        }

        // Update status keluarga jika seluruh sasaran telah dikeluarkan
        $family = $child->member?->family;
        if ($family) {
            $hasOtherActiveChild = $family->members()->whereHas('child', fn($q) => $q->where('status', 'active'))->exists();
            $hasPregnantMother = $family->members()->whereHas('pregnantMother')->exists();
            if (!$hasOtherActiveChild && !$hasPregnantMother) {
                $family->update([
                    'validation_status' => 'invalid',
                    'validation_reason' => mb_substr('Dikeluarkan: ' . $request->reason, 0, 50),
                ]);
            }
        }

        AuditLogService::log(
            'child_target_excluded',
            $child,
            $oldValues,
            $child->only(['status', 'exclusion_reason', 'exclusion_notes', 'excluded_at', 'excluded_by'])
        );

        $childName = $child->member?->name ?? 'Balita';
        return back()->with('status', "Sasaran balita {$childName} berhasil dikeluarkan dari sasaran aktif.");
    }

    /**
     * Pulihkan Sasaran Balita ke Aktif (Restore)
     */
    public function restoreChildTarget(Request $request, $id)
    {
        $this->authorizeAdminAction();

        $child = Child::with('member.family')->findOrFail($id);

        $oldValues = $child->only(['status', 'exclusion_reason', 'exclusion_notes', 'excluded_at', 'excluded_by']);

        $child->update([
            'status' => 'active',
            'exclusion_reason' => null,
            'exclusion_notes' => null,
            'excluded_at' => null,
            'excluded_by' => null,
        ]);

        $family = $child->member?->family;
        if ($family && $family->validation_status === 'invalid') {
            $family->update([
                'validation_status' => 'valid',
                'validation_reason' => null,
            ]);
        }

        AuditLogService::log(
            'child_target_restored',
            $child,
            $oldValues,
            $child->only(['status', 'exclusion_reason', 'exclusion_notes', 'excluded_at', 'excluded_by'])
        );

        $childName = $child->member?->name ?? 'Balita';
        return back()->with('status', "Sasaran balita {$childName} berhasil dipulihkan kembali ke sasaran aktif.");
    }

    /**
     * Edit Data Sasaran Balita (Khusus Admin & Super Admin)
     */
    public function updateChildTarget(Request $request, $id)
    {
        $this->authorizeAdminAction();

        $child = Child::with(['member.family', 'latestMeasurement'])->findOrFail($id);
        $member = $child->member;
        $family = $member->family;

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'nik' => 'nullable|string|max:30',
            'gender' => 'required|in:L,P',
            'birth_date' => 'required|date',
            'head_of_family_name' => 'required|string|max:255',
            'kk_number' => 'nullable|string|max:30',
            'phone_number' => 'nullable|string|max:30',
            'district_id' => 'nullable|exists:districts,id',
            'sub_district_id' => 'nullable|exists:sub_districts,id',
            'village_id' => 'nullable|exists:villages,id',
            'address' => 'nullable|string|max:500',
            'posyandu' => 'nullable|string|max:150',
            'puskesmas' => 'nullable|string|max:150',
            'economic_status' => 'nullable|in:desil_1,desil_2,desil_3,desil_4,non_desil',
            'bpjs_status' => 'nullable|in:pbi_apbn,pbi_apbd,mandiri,non_bpjs',
            'weight_kg' => 'nullable|numeric|min:0.5|max:60',
            'height_cm' => 'nullable|numeric|min:20|max:160',
            'nutrition_status' => 'nullable|in:gizi_kurang,gizi_buruk,stunting,normal',
            'asn_profile_id' => 'nullable|exists:asn_profiles,id',
        ]);

        DB::beginTransaction();
        try {
            if ($family) {
                $familyUpdate = [
                    'head_of_family_name' => $validated['head_of_family_name'],
                    'address' => $this->buildAddressWithFaskes(
                        ($validated['address'] ?? '') !== '' ? $validated['address'] : ($family->address ?? '-'),
                        $validated['posyandu'] ?? null,
                        $validated['puskesmas'] ?? null
                    ),
                ];
                if (!empty($validated['kk_number'])) {
                    $cleanKk = preg_replace('/[^0-9]/', '', $validated['kk_number']);
                    if ($cleanKk !== '') {
                        $familyUpdate['family_card_number'] = $cleanKk;
                    }
                }
                if (array_key_exists('phone_number', $validated)) {
                    $familyUpdate['phone_number'] = $validated['phone_number'];
                }
                if (!empty($validated['village_id'])) {
                    $familyUpdate['village_id'] = $validated['village_id'];
                } elseif (!empty($validated['sub_district_id'])) {
                    $vId = Village::where('sub_district_id', $validated['sub_district_id'])->value('id');
                    if ($vId) {
                        $familyUpdate['village_id'] = $vId;
                    }
                } elseif (!empty($validated['district_id'])) {
                    $sId = SubDistrict::where('district_id', $validated['district_id'])->value('id');
                    $vId = $sId ? Village::where('sub_district_id', $sId)->value('id') : null;
                    if ($vId) {
                        $familyUpdate['village_id'] = $vId;
                    }
                }
                if (!empty($validated['economic_status'])) {
                    $familyUpdate['economic_status'] = $validated['economic_status'];
                    $familyUpdate['is_poor_family'] = $validated['economic_status'] !== 'non_desil';
                }
                if (!empty($validated['bpjs_status'])) {
                    $familyUpdate['bpjs_status'] = $validated['bpjs_status'];
                }
                $family->update($familyUpdate);
            }

            $memberData = [
                'name' => $validated['name'],
                'gender' => $validated['gender'],
                'birth_date' => $validated['birth_date'],
            ];
            $nikError = $this->prepareMemberNikUpdate($member, $validated['nik'] ?? null, $memberData);
            if ($nikError !== null) {
                DB::rollBack();
                return redirect()->back()->withInput()->with('error', $nikError);
            }
            $member->update($memberData);

            if (!empty($validated['nutrition_status'])) {
                $ns = $validated['nutrition_status'];
                $child->update([
                    'latest_wasting_status' => in_array($ns, ['gizi_kurang', 'gizi_buruk']) ? 'indikasi_wasting' : 'normal',
                    'latest_stunting_status' => $ns === 'stunting' ? 'indikasi_stunting' : 'normal',
                    'latest_underweight_status' => $ns === 'gizi_buruk' ? 'gizi_buruk' : ($ns === 'gizi_kurang' ? 'indikasi_underweight' : 'normal'),
                    'overall_risk_level' => $ns === 'gizi_buruk' ? 'high' : ($ns === 'normal' ? 'low' : 'medium'),
                ]);
            }

            if (isset($validated['weight_kg']) || isset($validated['height_cm'])) {
                $latest = $child->latestMeasurement;
                $ageMonths = max(0, (int) Carbon::parse($validated['birth_date'])->diffInMonths(now()));
                $ns = $validated['nutrition_status'] ?? 'gizi_kurang';
                $statusBbTb = $ns === 'gizi_buruk' ? 'gizi_buruk' : ($ns === 'gizi_kurang' ? 'gizi_kurang' : 'gizi_baik');
                if ($latest) {
                    $latest->update([
                        'age_in_months' => $ageMonths,
                        'weight' => $validated['weight_kg'] ?? $latest->weight,
                        'height' => $validated['height_cm'] ?? $latest->height,
                        'status_bb_tb' => $statusBbTb,
                    ]);
                } else {
                    ChildMeasurement::create([
                        'child_id' => $child->id,
                        'measurement_date' => now()->toDateString(),
                        'age_in_months' => $ageMonths,
                        'weight' => $validated['weight_kg'] ?? 8.5,
                        'height' => $validated['height_cm'] ?? 75.0,
                        'status_bb_tb' => $statusBbTb,
                        'recorded_by' => auth()->id(),
                    ]);
                }
            }

            if ($request->has('asn_profile_id')) {
                $this->syncTargetAsnAssignment(
                    $child,
                    'child',
                    $family,
                    !empty($validated['asn_profile_id']) ? (int) $validated['asn_profile_id'] : null
                );
            }

            AuditLogService::log('child_target_updated', $child, [], $validated);
            DB::commit();

            return redirect()->back()
                ->with('status', "Data sasaran balita {$validated['name']} berhasil diperbarui.");
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal memperbarui data sasaran balita', ['error' => $e->getMessage(), 'child_id' => $child->id]);
            return back()->with('error', 'Gagal memperbarui data sasaran balita. Silakan coba lagi atau hubungi Administrator.');
        }
    }

    /**
     * Edit Data Sasaran Ibu Hamil KEK (Khusus Admin & Super Admin)
     */
    public function updateBumilTarget(Request $request, $id)
    {
        $this->authorizeAdminAction();

        $bumil = PregnantMother::with('member.family')->findOrFail($id);
        $member = $bumil->member;
        $family = $member->family;

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'nik' => 'nullable|string|max:30',
            'birth_date' => 'nullable|date',
            'head_of_family_name' => 'required|string|max:255',
            'kk_number' => 'nullable|string|max:30',
            'phone_number' => 'nullable|string|max:30',
            'district_id' => 'nullable|exists:districts,id',
            'sub_district_id' => 'nullable|exists:sub_districts,id',
            'village_id' => 'nullable|exists:villages,id',
            'address' => 'nullable|string|max:500',
            'posyandu' => 'nullable|string|max:150',
            'puskesmas' => 'nullable|string|max:150',
            'economic_status' => 'nullable|in:desil_1,desil_2,desil_3,desil_4,non_desil',
            'bpjs_status' => 'nullable|in:pbi_apbn,pbi_apbd,mandiri,non_bpjs',
            'gestational_age_weeks' => 'nullable|integer|min:0|max:45',
            'initial_lila' => 'nullable|numeric|min:0|max:100',
            'initial_hb' => 'nullable|numeric|min:0|max:30',
            'hpht' => 'nullable|date',
            'hpl' => 'nullable|date',
            'asn_profile_id' => 'nullable|exists:asn_profiles,id',
        ]);

        DB::beginTransaction();
        try {
            if ($family) {
                $familyUpdate = [
                    'head_of_family_name' => $validated['head_of_family_name'],
                    'address' => $this->buildAddressWithFaskes(
                        ($validated['address'] ?? '') !== '' ? $validated['address'] : ($family->address ?? '-'),
                        $validated['posyandu'] ?? null,
                        $validated['puskesmas'] ?? null
                    ),
                ];
                if (!empty($validated['kk_number'])) {
                    $cleanKk = preg_replace('/[^0-9]/', '', $validated['kk_number']);
                    if ($cleanKk !== '') {
                        $familyUpdate['family_card_number'] = $cleanKk;
                    }
                }
                if (array_key_exists('phone_number', $validated)) {
                    $familyUpdate['phone_number'] = $validated['phone_number'];
                }
                if (!empty($validated['village_id'])) {
                    $familyUpdate['village_id'] = $validated['village_id'];
                } elseif (!empty($validated['sub_district_id'])) {
                    $vId = Village::where('sub_district_id', $validated['sub_district_id'])->value('id');
                    if ($vId) {
                        $familyUpdate['village_id'] = $vId;
                    }
                } elseif (!empty($validated['district_id'])) {
                    $sId = SubDistrict::where('district_id', $validated['district_id'])->value('id');
                    $vId = $sId ? Village::where('sub_district_id', $sId)->value('id') : null;
                    if ($vId) {
                        $familyUpdate['village_id'] = $vId;
                    }
                }
                if (!empty($validated['economic_status'])) {
                    $familyUpdate['economic_status'] = $validated['economic_status'];
                    $familyUpdate['is_poor_family'] = $validated['economic_status'] !== 'non_desil';
                }
                if (!empty($validated['bpjs_status'])) {
                    $familyUpdate['bpjs_status'] = $validated['bpjs_status'];
                }
                $family->update($familyUpdate);
            }

            $memberData = [
                'name' => $validated['name'],
            ];
            if (!empty($validated['birth_date'])) {
                $memberData['birth_date'] = $validated['birth_date'];
            }
            $nikError = $this->prepareMemberNikUpdate($member, $validated['nik'] ?? null, $memberData);
            if ($nikError !== null) {
                DB::rollBack();
                return redirect()->back()->withInput()->with('error', $nikError);
            }
            $member->update($memberData);

            $lila = isset($validated['initial_lila']) ? (float) $validated['initial_lila'] : (float) $bumil->initial_lila;
            $hb = isset($validated['initial_hb']) ? (float) $validated['initial_hb'] : (float) $bumil->initial_hb;
            $weeks = isset($validated['gestational_age_weeks']) ? (int) $validated['gestational_age_weeks'] : (int) $bumil->gestational_age_weeks_init;
            $hpht = $validated['hpht'] ?? ($bumil->hpht ? $bumil->hpht->toDateString() : now()->subWeeks(max(1, $weeks))->toDateString());
            $hpl = $validated['hpl'] ?? Carbon::parse($hpht)->addDays(280)->toDateString();

            $bumil->update([
                'gestational_age_weeks_init' => $weeks,
                'initial_lila' => $lila,
                'initial_hb' => $hb,
                'is_kek_indicator' => $lila > 0 && $lila < 23.5,
                'is_anemia_indicator' => $hb > 0 && $hb < 11.0,
                'hpht' => $hpht,
                'hpl' => $hpl,
            ]);

            if ($request->has('asn_profile_id')) {
                $this->syncTargetAsnAssignment(
                    $bumil,
                    'pregnant_mother',
                    $family,
                    !empty($validated['asn_profile_id']) ? (int) $validated['asn_profile_id'] : null
                );
            }

            AuditLogService::log('bumil_target_updated', $bumil, [], $validated);
            DB::commit();

            return redirect()->back()
                ->with('status', "Data sasaran ibu hamil {$validated['name']} berhasil diperbarui.");
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal memperbarui data sasaran ibu hamil', ['error' => $e->getMessage(), 'bumil_id' => $bumil->id]);
            return back()->with('error', 'Gagal memperbarui data sasaran ibu hamil. Silakan coba lagi atau hubungi Administrator.');
        }
    }

    /**
     * Validasi & siapkan pembaruan NIK (termasuk membersihkan bentrok pada data soft-deleted
     * dan menampilkan pesan error jelas jika NIK sudah dipakai sasaran aktif lain).
     */
    private function prepareMemberNikUpdate(FamilyMember $member, ?string $rawNik, array &$memberData): ?string
    {
        $rawNik = trim((string) ($rawNik ?? ''));
        if ($rawNik === '' || $rawNik === '-') {
            $memberData['nik'] = null;
            return null;
        }
        if ($rawNik === $member->nik) {
            return null;
        }

        $cleanNik = preg_replace('/[^0-9]/', '', $rawNik);
        if ($cleanNik === '') {
            return 'Format NIK tidak valid. Harap masukkan angka NIK (16 digit).';
        }

        if ($cleanNik === $member->nik) {
            return null;
        }

        $existing = FamilyMember::withTrashed()
            ->where('nik', $cleanNik)
            ->where('id', '!=', $member->id)
            ->first();

        if ($existing) {
            if ($existing->trashed()) {
                // Bebaskan unique index dari data yang sudah dihapus (soft delete)
                $existing->update([
                    'nik' => 'DEL-' . $existing->id . '-' . substr($existing->nik, 0, 16),
                ]);
            } else {
                return "NIK {$cleanNik} sudah terdaftar pada sasaran aktif lain ({$existing->name}). Perubahan NIK tidak dapat disimpan.";
            }
        }

        $memberData['nik'] = $cleanNik;

        return null;
    }

    private function buildAddressWithFaskes(string $address, ?string $posyandu, ?string $puskesmas): string
    {
        $clean = preg_replace('/\s*\((?:Posyandu|Puskesmas|Pusk)\s*:?[^)]*\)/i', '', $address);
        $clean = trim((string) $clean, " \t\n\r\0\x0B,");

        $pos = trim((string) ($posyandu ?? ''));
        if ($pos !== '' && $pos !== '-') {
            $clean .= ' (Posyandu: ' . $pos . ')';
        }

        $pusk = trim((string) ($puskesmas ?? ''));
        if ($pusk !== '' && $pusk !== '-') {
            $clean .= ' (Pusk: ' . $pusk . ')';
        }

        return $clean;
    }

    private function syncTargetAsnAssignment($target, string $targetType, ?Family $family, ?int $asnProfileId): void
    {
        $currentItem = $target->activeAssignmentItem;
        if ($currentItem && $currentItem->assignment && (int) $currentItem->assignment->asn_profile_id === (int) $asnProfileId) {
            return;
        }

        if ($currentItem) {
            $oldAssignment = $currentItem->assignment;
            $currentItem->delete();
            if ($oldAssignment && $oldAssignment->items()->count() === 0) {
                $oldAssignment->update([
                    'status' => 'cancelled',
                    'notes' => ($oldAssignment->notes ? $oldAssignment->notes . ' | ' : '') . 'Diubah melalui edit data sasaran',
                ]);
            }
        }

        if ($asnProfileId && $family) {
            $asnProfile = AsnProfile::find($asnProfileId);
            if ($asnProfile) {
                $user = Auth::user();
                $assignment = Assignment::create([
                    'asn_profile_id' => $asnProfile->id,
                    'family_id' => $family->id,
                    'start_date' => now()->toDateString(),
                    'end_date' => now()->addDays($targetType === 'child' ? 56 : 90)->toDateString(),
                    'status' => 'active',
                    'assigned_by' => $user?->id,
                    'notes' => 'Dialokasikan melalui edit data sasaran oleh ' . ($user?->name ?? 'Admin'),
                ]);

                AssignmentItem::create([
                    'assignment_id' => $assignment->id,
                    'target_type' => $targetType,
                    'child_id' => $targetType === 'child' ? $target->id : null,
                    'pregnant_mother_id' => $targetType === 'pregnant_mother' ? $target->id : null,
                ]);
            }
        }
    }

    /**
     * Keluarkan Sasaran Ibu Hamil KEK (Khusus Admin & Super Admin)
     */
    public function excludeBumilTarget(Request $request, $id)
    {
        $this->authorizeAdminAction();

        $request->validate([
            'reason' => 'required|string|max:150',
            'notes' => 'nullable|string|max:500',
        ], [
            'reason.required' => 'Pilih atau masukkan alasan pengeluaran sasaran.',
        ]);

        $bumil = PregnantMother::with(['member.family', 'activeAssignmentItem.assignment'])->findOrFail($id);
        $oldValues = $bumil->only(['status', 'exclusion_reason', 'exclusion_notes', 'excluded_at', 'excluded_by']);

        $reasonLower = strtolower($request->reason);
        $newStatus = str_contains($reasonLower, 'melahirkan')
            ? 'delivered'
            : ((str_contains($reasonLower, 'abortus') || str_contains($reasonLower, 'keguguran')) ? 'aborted' : 'moved');

        $bumil->update([
            'status' => $newStatus,
            'exclusion_reason' => $request->reason,
            'exclusion_notes' => $request->notes,
            'excluded_at' => now(),
            'excluded_by' => Auth::id(),
        ]);

        // Lepaskan penugasan ASN aktif jika ada
        if ($bumil->activeAssignmentItem) {
            $assignment = $bumil->activeAssignmentItem->assignment;
            $bumil->activeAssignmentItem->delete();
            if ($assignment && $assignment->items()->count() === 0) {
                $assignment->update([
                    'status' => 'completed',
                    'notes' => ($assignment->notes ? $assignment->notes . ' | ' : '') . 'Sasaran ibu hamil dikeluarkan: ' . $request->reason,
                ]);
            }
        }

        AuditLogService::log(
            'bumil_target_excluded',
            $bumil,
            $oldValues,
            $bumil->only(['status', 'exclusion_reason', 'exclusion_notes', 'excluded_at', 'excluded_by'])
        );

        $bumilName = $bumil->member?->name ?? 'Ibu Hamil';
        return back()->with('status', "Sasaran ibu hamil {$bumilName} berhasil dikeluarkan dari sasaran aktif.");
    }

    /**
     * Pulihkan Sasaran Ibu Hamil KEK ke Aktif (Khusus Admin & Super Admin)
     */
    public function restoreBumilTarget(Request $request, $id)
    {
        $this->authorizeAdminAction();

        $bumil = PregnantMother::with('member.family')->findOrFail($id);
        $oldValues = $bumil->only(['status', 'exclusion_reason', 'exclusion_notes', 'excluded_at', 'excluded_by']);

        $bumil->update([
            'status' => 'pregnant',
            'exclusion_reason' => null,
            'exclusion_notes' => null,
            'excluded_at' => null,
            'excluded_by' => null,
        ]);

        AuditLogService::log(
            'bumil_target_restored',
            $bumil,
            $oldValues,
            $bumil->only(['status', 'exclusion_reason', 'exclusion_notes', 'excluded_at', 'excluded_by'])
        );

        $bumilName = $bumil->member?->name ?? 'Ibu Hamil';
        return back()->with('status', "Sasaran ibu hamil {$bumilName} berhasil dipulihkan kembali ke sasaran aktif.");
    }

    /**
     * Keluarkan Seluruh Balita yang Telah Berusia di Atas 5 Tahun (Bulk Action)
     */
    public function bulkExcludeOverAgeChildren(Request $request)
    {
        $user = $this->authorizeAdminAction();
        $cutoff5Years = now()->subMonths(60)->toDateString();

        $query = Child::where('status', 'active')
            ->whereHas('member', fn($m) => $m->where('birth_date', '<=', $cutoff5Years))
            ->with(['member.family', 'activeAssignmentItem.assignment']);

        if ($user->isPuskesmas()) {
            $this->applyPuskesmasScope($query, $user);
        }

        $overAgeChildren = $query->get();
        $count = $overAgeChildren->count();

        if ($count === 0) {
            return back()->with('info', 'Tidak ada balita aktif yang berusia di atas 5 tahun (≥ 60 bulan).');
        }

        DB::transaction(function () use ($overAgeChildren, $user) {
            $now = now();
            $familyIds = [];

            foreach ($overAgeChildren as $child) {
                $child->update([
                    'status' => 'over_5_years',
                    'exclusion_reason' => 'Telah melewati batas usia balita 5 tahun (≥ 60 bulan)',
                    'exclusion_notes' => 'Dikeluarkan secara massal melalui fitur deteksi sasaran balita > 5 tahun',
                    'excluded_at' => $now,
                    'excluded_by' => $user->id,
                ]);

                if ($child->activeAssignmentItem) {
                    $assignment = $child->activeAssignmentItem->assignment;
                    $child->activeAssignmentItem->delete();
                    if ($assignment && $assignment->items()->count() === 0) {
                        $assignment->update([
                            'status' => 'completed',
                            'notes' => ($assignment->notes ? $assignment->notes . " | " : "") . "Sasaran lewat usia 5 tahun",
                        ]);
                    }
                }

                if ($child->member && $child->member->family_id) {
                    $familyIds[$child->member->family_id] = true;
                }
            }

            if (!empty($familyIds)) {
                $families = Family::whereIn('id', array_keys($familyIds))->get();
                foreach ($families as $family) {
                    $hasOtherActiveChild = $family->members()->whereHas('child', fn($q) => $q->where('status', 'active'))->exists();
                    $hasPregnantMother = $family->members()->whereHas('pregnantMother')->exists();
                    if (!$hasOtherActiveChild && !$hasPregnantMother) {
                        $family->update([
                            'validation_status' => 'invalid',
                            'validation_reason' => 'Semua sasaran balita telah melewati usia 5 tahun',
                        ]);
                    }
                }
            }

            AuditLogService::log('bulk_exclude_over_age_children', null, null, [
                'total_excluded' => $overAgeChildren->count(),
                'excluded_by' => $user->name,
            ]);
        });

        return back()->with('status', "Berhasil mengeluarkan {$count} balita yang telah melewati batas usia 5 tahun (≥ 60 bulan) dari sasaran aktif.");
    }

    /**
     * Halaman Peran ASN Pendamping (Poin 1 Rapat: Sebelumnya Skrining & Rencana)
     */
    public function skriningIndex(Request $request)
    {
        $user = Auth::user();
        $query = Assignment::where('status', 'active')
            ->with([
                'family.village.subDistrict.district', 
                'asnProfile.opd', 
                'items.child.member', 
                'items.pregnantMother.member', 
                'followUps',
                'eggDistributions',
                'visits',
                'checklistAssessments'
            ]);

        if ($user->isPimpinan() || $user->isJpt()) {
            $userOpdId = $user->asnProfile?->opd_id;
            if ($userOpdId) {
                $query->whereHas('asnProfile', function ($ap) use ($userOpdId) {
                    $ap->where('opd_id', $userOpdId);
                });
            }
        } elseif ($user->isAsnPendamping() && $user->asnProfile) {
            $query->where('asn_profile_id', $user->asnProfile->id);
        }

        if ($request->filled('q')) {
            $search = $request->q;
            $query->where(function ($q) use ($search) {
                $q->whereHas('asnProfile', function ($ap) use ($search) {
                    $ap->where('name', 'like', "%{$search}%")
                      ->orWhere('nip', 'like', "%{$search}%");
                })->orWhereHas('family', function ($f) use ($search) {
                    $f->where('head_of_family_name', 'like', "%{$search}%")
                      ->orWhere('address', 'like', "%{$search}%");
                });
            });
        }

        $assignments = $query->latest()->paginate(15);

        return view('interventions.screening', compact('assignments'));
    }

    /**
     * Proses Rencana Intervensi Peran ASN Pendamping
     */
    public function generateInterventionPlan(Request $request)
    {
        $request->validate([
            'assignment_id' => 'required|exists:assignments,id',
        ]);

        $assignment = Assignment::findOrFail($request->assignment_id);
        $this->authorizeAssignmentAccess($assignment, true);

        $screeningData = [
            'is_bumil' => $request->boolean('is_bumil'),
            'anemia' => $request->boolean('anemia'),
            'kek' => $request->boolean('kek'),
            'anc' => $request->boolean('anc'),
            'akses' => $request->boolean('akses'),
            
            'is_child' => $request->boolean('is_child'),
            'stunting' => $request->boolean('stunting'),
            'wasting' => $request->boolean('wasting'),
            'bb_tidak_naik' => $request->boolean('bb_tidak_naik'),
            'sakit' => $request->boolean('sakit'),

            'faktor_sosial' => $request->faktor_sosial,
        ];

        EarlyWarningService::generateComprehensivePlan($assignment, $screeningData, Auth::id());

        AuditLogService::log('updated', $assignment, null, ['screening_performed' => true]);

        return redirect()->route('interventions.screening')->with('status', 'Rencana peran pendampingan berhasil diperbarui.');
    }

    /**
     * Halaman Rekap Pemberian PMT & Telur oleh ASN (Poin 1 Rapat: Sebelumnya Monitoring Intervensi)
     * Dilengkapi Search NIP, Dinas / Unit Kerja, Nama Sasaran, Alamat Sasaran serta Daftar Tilik.
     */
    public function monitoringIntervensiIndex(Request $request)
    {
        $query = Assignment::where('status', 'active')->with([
            'asnProfile.opd', 
            'asnProfile.unitKerja', 
            'family.village.subDistrict.district',
            'items.child.member',
            'items.pregnantMother.member',
            'eggDistributions',
            'visits',
            'checklistAssessments'
        ]);

        $user = Auth::user();
        if ($user->isPimpinan() || $user->isJpt()) {
            // Kepala Dinas / Pimpinan OPD: memantau seluruh ASN di lingkup dinasnya
            $userOpdId = $user->asnProfile?->opd_id;
            if ($userOpdId) {
                $query->whereHas('asnProfile', function ($ap) use ($userOpdId) {
                    $ap->where('opd_id', $userOpdId);
                });
            }
        } elseif ($user->isAsnPendamping() && $user->asnProfile) {
            $query->where('asn_profile_id', $user->asnProfile->id);
        }

        if ($user->isPuskesmas()) {
            $query->whereHas('family', function ($f) use ($user) {
                $user->scopePuskesmasFamilyQuery($f);
            });
        }

        // 1. Search NIP
        if ($request->filled('search_nip')) {
            $nip = trim($request->search_nip);
            $query->whereHas('asnProfile', function ($ap) use ($nip) {
                $ap->where('nip', 'like', "%{$nip}%");
            });
        }

        // 2. Search Dinas / Unit Kerja
        if ($request->filled('search_dinas')) {
            $dinas = trim($request->search_dinas);
            $query->whereHas('asnProfile', function ($ap) use ($dinas) {
                $ap->whereHas('opd', function ($opd) use ($dinas) {
                    $opd->where('name', 'like', "%{$dinas}%");
                })->orWhereHas('unitKerja', function ($u) use ($dinas) {
                    $u->where('name', 'like', "%{$dinas}%");
                });
            });
        }

        // 3. Search Nama Sasaran
        if ($request->filled('search_sasaran')) {
            $sasaran = trim($request->search_sasaran);
            $query->where(function ($q) use ($sasaran) {
                $q->whereHas('items.child.member', function ($cm) use ($sasaran) {
                    $cm->where('name', 'like', "%{$sasaran}%");
                })->orWhereHas('items.pregnantMother.member', function ($pm) use ($sasaran) {
                    $pm->where('name', 'like', "%{$sasaran}%");
                })->orWhereHas('family', function ($f) use ($sasaran) {
                    $f->where('head_of_family_name', 'like', "%{$sasaran}%");
                });
            });
        }

        // 4. Search Alamat Sasaran
        if ($request->filled('search_alamat')) {
            $alamat = trim($request->search_alamat);
            $query->whereHas('family', function ($f) use ($alamat) {
                $f->where('address', 'like', "%{$alamat}%")
                  ->orWhereHas('village', function ($v) use ($alamat) {
                      $v->where('name', 'like', "%{$alamat}%")
                        ->orWhereHas('subDistrict', function ($sd) use ($alamat) {
                            $sd->where('name', 'like', "%{$alamat}%")
                              ->orWhereHas('district', function ($d) use ($alamat) {
                                  $d->where('name', 'like', "%{$alamat}%");
                              });
                        });
                  });
            });
        }

        $assignments = $query->latest()->paginate(15)->withQueryString();
        $allOpds = Opd::orderBy('name')->get();

        return view('interventions.index', compact('assignments', 'allOpds'));
    }

    /**
     * Simpan Isian Form Daftar Tilik Pemantauan Pendampingan ASN (Poin 1 Rapat)
     * Mengadopsi 28 butir instrumen baku Balita Gizi Kurang & Bumil KEK
     */
    public function storeChecklistAssessment(Request $request)
    {
        $request->validate([
            'assignment_id' => 'required|exists:assignments,id',
            'assessment_date' => 'required|date',
            'answers' => 'nullable|array',
            'temuan_utama' => 'nullable|string',
            'tindak_lanjut' => 'nullable|string',
            'jadwal_berikutnya' => 'nullable|date',
        ]);

        $assignment = Assignment::with(['asnProfile', 'items'])->findOrFail($request->assignment_id);
        $this->authorizeAssignmentAccess($assignment, true);

        $targetItem = $assignment->items->first();
        $targetType = $targetItem?->target_type ?? 'child';
        $targetId = $targetItem?->child_id ?? ($targetItem?->pregnant_mother_id ?? 0);

        $assessmentId = $request->input('assessment_id');
        $assessmentDate = $request->input('assessment_date');

        $assessment = null;
        if ($assessmentId) {
            $assessment = ChecklistAssessment::where('id', $assessmentId)
                ->where('assignment_id', $assignment->id)
                ->first();
        }

        if (!$assessment) {
            // Cek apakah sudah pernah ada skrining di tanggal yang persis sama untuk sasaran ini
            $assessment = ChecklistAssessment::where('assignment_id', $assignment->id)
                ->where('assessment_date', $assessmentDate)
                ->first();
        }

        $payload = [
            'assignment_id' => $assignment->id,
            'asn_profile_id' => $assignment->asn_profile_id,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'assessment_date' => $assessmentDate,
            'answers' => $request->input('answers', []),
            'rekapitulasi' => [
                'bb_awal' => $request->input('rekap_bb_awal'),
                'bb_akhir' => $request->input('rekap_bb_akhir'),
                'tb_awal' => $request->input('rekap_tb_awal'),
                'tb_akhir' => $request->input('rekap_tb_akhir'),
                'lila_awal' => $request->input('rekap_lila_awal'),
                'lila_akhir' => $request->input('rekap_lila_akhir'),
                'status_gizi' => $request->input('rekap_status_gizi'),
                'kepatuhan_konsumsi' => $request->input('rekap_kepatuhan_konsumsi'),
                'kendala_utama_keluarga' => $request->input('kendala_utama_keluarga'),
                'usia_kehamilan' => $request->input('usia_kehamilan'),
                'kontak_faskes' => $request->input('kontak_faskes'),
                'kunjungan_ke' => $request->input('kunjungan_ke'),
                'bantuan_koordinasi' => $request->input('bantuan_koordinasi'),
            ],
            'temuan_utama' => $request->input('temuan_utama') ?: $request->input('kendala_ibu'),
            'kendala_options' => $request->input('kendala_options', []),
            'kendala_lainnya' => $request->input('kendala_lainnya'),
            'tindak_lanjut' => $request->input('tindak_lanjut'),
            'pihak_terlibat' => $request->input('pihak_terlibat', []),
            'pihak_lainnya' => $request->input('pihak_lainnya'),
            'jadwal_berikutnya' => $request->input('jadwal_berikutnya'),
            'created_by' => Auth::id(),
        ];

        if ($assessment) {
            $assessment->update($payload);
        } else {
            $assessment = ChecklistAssessment::create($payload);
        }

        return back()->with('status', 'Daftar Tilik Pemantauan Pendampingan ASN berhasil disimpan!');
    }

    /**
     * Ambil Detail Daftar Tilik (JSON)
     */
    public function showChecklistAssessment($id)
    {
        $checklist = ChecklistAssessment::with(['assignment.family.village', 'assignment.asnProfile', 'asnProfile.opd'])->findOrFail($id);
        $this->authorizeAssignmentAccess($checklist->assignment, false);
        return response()->json($checklist);
    }
}
