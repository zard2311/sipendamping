<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Assignment;
use App\Models\AssignmentItem;
use App\Models\Child;
use App\Models\PregnantMother;
use App\Models\EggDistribution;
use App\Models\Alert;
use App\Models\AsnProfile;
use App\Models\Opd;
use App\Models\ChecklistAssessment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Pagination\LengthAwarePaginator;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        // Akun JPT (Kepala Dinas / Kepala Badan / Sekda) diarahkan ke Dashboard Pemantauan Pimpinan OPD
        if ($user->isPimpinan() || $user->isJpt()) {
            return $this->leaderDashboard($user, $request);
        }

        if ($user->isAsnPendamping()) {
            return $this->asnDashboard($user);
        }

        if ($user->isPetugasKesehatan()) {
            return $this->healthDashboard($user);
        }

        if ($user->isPuskesmas()) {
            return $this->puskesmasDashboard($user, $request);
        }

        return $this->adminDashboard($user, $request);
    }

    private function asnDashboard($user)
    {
        $asn = $user->asnProfile;
        if (!$asn) {
            return redirect()->route('profile.index')->with('warning', 'Silakan lengkapi profil ASN Anda terlebih dahulu.');
        }

        $activeAssignments = Assignment::where('asn_profile_id', $asn->id)
            ->where('status', 'active')
            ->with([
                'family.village.subDistrict.district',
                'items.child.member',
                'items.pregnantMother.member',
                'visits',
                'eggDistributions',
                'checklistAssessments',
                'asnProfile.opd'
            ])
            ->get();

        $totalFamilies = $activeAssignments->count();
        $totalChildren = $activeAssignments->flatMap->items->where('target_type', 'child')->count();
        $totalPregnantMothers = $activeAssignments->flatMap->items->where('target_type', 'pregnant_mother')->count();

        // Egg Calculation for Current Month
        $currentMonthDays = Carbon::now()->daysInMonth;
        $eggTarget = ($totalChildren + $totalPregnantMothers) * 2 * $currentMonthDays;
        
        $assignmentIds = $activeAssignments->pluck('id');
        $eggRealization = EggDistribution::whereIn('assignment_id', $assignmentIds)
            ->whereYear('distribution_date', Carbon::now()->year)
            ->whereMonth('distribution_date', Carbon::now()->month)
            ->sum('quantity_given');

        $eggComplianceRate = $eggTarget > 0 ? round(($eggRealization / $eggTarget) * 100, 1) : 0;

        $totalVisits = \App\Models\Visit::whereIn('assignment_id', $assignmentIds)->count();
        $checklistCount = ChecklistAssessment::whereIn('assignment_id', $assignmentIds)->count();

        // Notifikasi / Reminder Defisit Telur Harian
        $deficitAssignments = $activeAssignments->filter(function ($assign) {
            return $assign->egg_compliance_status['is_deficit'];
        });
        $totalEggDeficit = (int) $deficitAssignments->sum(function ($assign) {
            return $assign->egg_compliance_status['deficit'];
        });

        return view('dashboard.asn', compact(
            'user', 'asn', 'activeAssignments', 'totalFamilies', 'totalChildren',
            'totalPregnantMothers', 'eggTarget', 'eggRealization', 'eggComplianceRate', 'totalVisits', 'checklistCount',
            'deficitAssignments', 'totalEggDeficit'
        ));
    }

    /**
     * Dashboard Khusus Kepala Dinas (Poin 5 Rapat: Disesuaikan dengan Dinasnya)
     */
    private function leaderDashboard($user, Request $request)
    {
        $allOpds = Opd::withCount('asnProfiles')->orderBy('name')->get();

        // Deteksi OPD Kepala Dinas
        $userOpdId = $user->asnProfile?->opd_id;
        $opdId = $request->query('opd_id', $userOpdId);

        if (!$opdId && $allOpds->isNotEmpty()) {
            // Default ke Dinas Kesehatan atau OPD pertama yang memiliki pegawai
            $dinkes = $allOpds->first(fn($o) => str_contains(strtoupper($o->name), 'KESEHATAN'));
            $opdId = $dinkes ? $dinkes->id : $allOpds->first()->id;
        }

        $selectedOpd = Opd::withCount('asnProfiles')->find($opdId);

        // Jika JPT (non-Sekda) memimpin UOBK (Rumah Sakit) atau Biro, batasi staf pada unit_kerja_id miliknya
        $scopedUnitKerjaId = null;
        if (!$user->isSekda() && !$user->isSuperAdmin() && !$user->isAdminProgram() && $user->asnProfile?->unit_kerja_id) {
            $unitUpper = strtoupper((string) ($user->asnProfile->unitKerja?->name ?? ''));
            if (str_contains($unitUpper, 'UNIT ORGANISASI BERSIFAT KHUSUS') || str_contains($unitUpper, 'UOBK') || str_contains($unitUpper, 'RUMAH SAKIT') || str_contains($unitUpper, 'BIRO')) {
                $scopedUnitKerjaId = $user->asnProfile->unit_kerja_id;
            }
        }

        // Statistik Terfilter Khusus OPD / UOBK / Biro Tersebut
        $opdAsnQuery = AsnProfile::where('opd_id', $opdId)
            ->when($scopedUnitKerjaId, fn($q) => $q->where('unit_kerja_id', $scopedUnitKerjaId));
        $totalAsnInOpd = (clone $opdAsnQuery)->count();
        $asnWithTargetCount = (clone $opdAsnQuery)->whereHas('activeAssignments')->count();
        $rawParticipation = $totalAsnInOpd > 0 ? ($asnWithTargetCount / $totalAsnInOpd) * 100 : 0;
        $participationRate = ($rawParticipation > 0 && $rawParticipation < 1) ? round($rawParticipation, 2) : round($rawParticipation, 1);

        // Sasaran Dampingan OPD / UOBK / Biro ini
        $opdAssignmentIds = Assignment::whereHas('asnProfile', function ($q) use ($opdId, $scopedUnitKerjaId) {
                $q->where('opd_id', $opdId);
                if ($scopedUnitKerjaId) {
                    $q->where('unit_kerja_id', $scopedUnitKerjaId);
                }
            })
            ->where('status', 'active')
            ->pluck('id');

        $totalSasaranOpd = $opdAssignmentIds->count();
        $totalChildOpd = AssignmentItem::whereIn('assignment_id', $opdAssignmentIds)->where('target_type', 'child')->count();
        $totalBumilOpd = AssignmentItem::whereIn('assignment_id', $opdAssignmentIds)->where('target_type', 'pregnant_mother')->count();

        // Realisasi Telur & PMT OPD
        $currentMonthDays = Carbon::now()->daysInMonth;
        $eggTargetOpd = $totalSasaranOpd * 2 * $currentMonthDays;
        $eggRealizationOpd = EggDistribution::whereIn('assignment_id', $opdAssignmentIds)
            ->whereYear('distribution_date', Carbon::now()->year)
            ->whereMonth('distribution_date', Carbon::now()->month)
            ->sum('quantity_given');
        $eggComplianceOpd = $eggTargetOpd > 0 ? round(($eggRealizationOpd / $eggTargetOpd) * 100, 1) : 0;

        // Daftar Tilik & Log Kunjungan Rumah Terisi di Dinas Ini
        $totalTilikOpd = ChecklistAssessment::whereIn('assignment_id', $opdAssignmentIds)->count();
        $totalVisitsOpd = \App\Models\Visit::whereIn('assignment_id', $opdAssignmentIds)->count();

        // Filter Pencarian Pegawai ASN di Dinas / UOBK / Biro Ini
        $searchAsn = trim($request->query('search_asn', ''));
        $statusFilter = $request->query('status_filter', '');

        $asnListQuery = AsnProfile::where('opd_id', $opdId)
            ->when($scopedUnitKerjaId, fn($q) => $q->where('unit_kerja_id', $scopedUnitKerjaId));
        if ($searchAsn !== '') {
            $asnListQuery->where(function ($q) use ($searchAsn) {
                $q->where('name', 'like', "%{$searchAsn}%")
                  ->orWhere('nip', 'like', "%{$searchAsn}%");
            });
        }
        if ($statusFilter === 'assigned') {
            $asnListQuery->whereHas('activeAssignments');
        } elseif ($statusFilter === 'unassigned') {
            $asnListQuery->whereDoesntHave('activeAssignments');
        }

        $asnInOpdList = $asnListQuery
            ->with([
                'jabatan',
                'unitKerja',
                'activeAssignments.family.village.subDistrict',
                'activeAssignments.items.child.member',
                'activeAssignments.items.pregnantMother.member',
                'activeAssignments.eggDistributions.child.member',
                'activeAssignments.eggDistributions.pregnantMother.member',
                'activeAssignments.visits',
                'activeAssignments.checklistAssessments'
            ])
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $districtStats = $this->getDistrictStats();

        // Data Pendampingan Pribadi untuk Akun JPT / Pimpinan
        $myAsnProfile = $user->asnProfile;
        $myActiveAssignments = $myAsnProfile ? $myAsnProfile->activeAssignments()
            ->with([
                'family.village.subDistrict.district',
                'items.child.member',
                'items.pregnantMother.member',
                'eggDistributions',
                'checklistAssessments',
                'visits'
            ])->get() : collect();

        $myTotalChildren = $myActiveAssignments->flatMap->items->where('target_type', 'child')->count();
        $myTotalPregnantMothers = $myActiveAssignments->flatMap->items->where('target_type', 'pregnant_mother')->count();
        $myEggTarget = ($myTotalChildren + $myTotalPregnantMothers) * 2 * $currentMonthDays;
        $myAssignmentIds = $myActiveAssignments->pluck('id');
        $myEggRealization = EggDistribution::whereIn('assignment_id', $myAssignmentIds)
            ->whereYear('distribution_date', Carbon::now()->year)
            ->whereMonth('distribution_date', Carbon::now()->month)
            ->sum('quantity_given');
        $myEggComplianceRate = $myEggTarget > 0 ? round(($myEggRealization / $myEggTarget) * 100, 1) : 0;
        $myChecklistCount = ChecklistAssessment::whereIn('assignment_id', $myAssignmentIds)->count();
        $myVisitsCount = \App\Models\Visit::whereIn('assignment_id', $myAssignmentIds)->count();

        // Notifikasi / Reminder Defisit Telur Harian untuk Akun JPT
        $activeAssignments = $myActiveAssignments;
        $deficitAssignments = $activeAssignments->filter(function ($assign) {
            return $assign->egg_compliance_status['is_deficit'];
        });
        $totalEggDeficit = (int) $deficitAssignments->sum(function ($assign) {
            return $assign->egg_compliance_status['deficit'];
        });

        return view('dashboard.leader', compact(
            'user', 'allOpds', 'selectedOpd', 'totalAsnInOpd', 'asnWithTargetCount',
            'participationRate', 'totalSasaranOpd', 'totalChildOpd', 'totalBumilOpd',
            'eggTargetOpd', 'eggRealizationOpd', 'eggComplianceOpd', 'totalTilikOpd', 'totalVisitsOpd',
            'asnInOpdList', 'districtStats', 'currentMonthDays',
            'searchAsn', 'statusFilter',
            'myAsnProfile', 'myActiveAssignments', 'myTotalChildren', 'myTotalPregnantMothers',
            'myEggTarget', 'myEggRealization', 'myEggComplianceRate', 'myChecklistCount', 'myVisitsCount',
            'activeAssignments', 'deficitAssignments', 'totalEggDeficit'
        ));
    }

    private function healthDashboard($user)
    {
        $highRiskChildren = Child::where('overall_risk_level', 'high')->with(['member.family.village', 'latestMeasurement'])->limit(20)->get();
        $kekMothers = PregnantMother::where('is_kek_indicator', true)->where('status', 'pregnant')->with(['member.family.village', 'latestMonitoring'])->limit(20)->get();
        $criticalAlerts = Alert::where('severity', 'red')->where('is_resolved', false)->with(['assignment.asnProfile', 'assignment.family'])->limit(20)->get();

        return view('dashboard.health', compact('highRiskChildren', 'kekMothers', 'criticalAlerts'));
    }

    /**
     * Dashboard Khusus Puskesmas (Hanya Menampilkan Sasaran di Wilayah Kerjanya)
     */
    private function puskesmasDashboard($user, Request $request)
    {
        $puskesmasName = $user->puskesmas_name ?? $user->name;
        $subDistrict = $user->subDistrict;
        $district = $user->district;

        // Base Scope Wilayah Kerja Puskesmas (Ketat per Faskes Binaan)
        $familyScope = function ($q) use ($user) {
            $user->scopePuskesmasFamilyQuery($q);
        };

        // 1. Data Sasaran di Wilayah Kerja
        $childrenQuery = Child::whereHas('member.family', $familyScope);
        $bumilQuery = PregnantMother::whereHas('member.family', $familyScope);

        $totalChildren = (clone $childrenQuery)->count();
        $totalPregnantMothers = (clone $bumilQuery)->count();
        $totalSasaran = $totalChildren + $totalPregnantMothers;

        // 2. Sasaran yang Sudah Didampingi ASN vs Belum
        $assignedChildren = (clone $childrenQuery)->whereHas('activeAssignmentItem')->count();
        $assignedBumil = (clone $bumilQuery)->whereHas('activeAssignmentItem')->count();
        $totalAssigned = $assignedChildren + $assignedBumil;
        $totalUnassigned = max(0, $totalSasaran - $totalAssigned);
        $coverageRate = $totalSasaran > 0 ? round(($totalAssigned / $totalSasaran) * 100, 1) : 0;

        // 3. Penugasan ASN Aktif di Wilayah Kerja Puskesmas Ini
        $activeAssignments = Assignment::where('status', 'active')
            ->whereHas('family', $familyScope)
            ->with([
                'asnProfile.opd', 
                'asnProfile.jabatan', 
                'family.village', 
                'items.child.member', 
                'items.pregnantMother.member',
                'eggDistributions',
                'checklistAssessments'
            ])
            ->paginate(15);

        // 4. Realisasi Telur & Daftar Tilik di Wilayah Ini
        $totalEggsGiven = EggDistribution::whereHas('assignment.family', $familyScope)->sum('quantity_given');
        $totalChecklists = ChecklistAssessment::whereHas('assignment.family', $familyScope)->count();

        // 5. Early Warning & Kasus Berisiko Tinggi di Wilayah Puskesmas
        $highRiskChildren = Child::whereHas('member.family', $familyScope)
            ->where(function ($q) {
                $q->where('overall_risk_level', 'high')
                  ->orWhere('latest_underweight_status', 'indikasi_underweight');
            })
            ->with(['member.family.village', 'latestMeasurement'])
            ->limit(10)
            ->get();

        $kekMothers = PregnantMother::whereHas('member.family', $familyScope)
            ->where(function ($q) {
                $q->where('is_kek_indicator', true)
                  ->orWhere('is_anemia_indicator', true);
            })
            ->with(['member.family.village', 'latestMonitoring'])
            ->limit(10)
            ->get();

        return view('dashboard.puskesmas', compact(
            'user', 'puskesmasName', 'subDistrict', 'district',
            'totalChildren', 'totalPregnantMothers', 'totalSasaran',
            'assignedChildren', 'assignedBumil', 'totalAssigned', 'totalUnassigned', 'coverageRate',
            'activeAssignments', 'totalEggsGiven', 'totalChecklists',
            'highRiskChildren', 'kekMothers'
        ));
    }

    /**
     * Dashboard Admin Lengkap & Analisis Singkat (Poin 6 Rapat)
     */
    private function adminDashboard($user, Request $request)
    {
        $totalAsn = AsnProfile::count();
        $totalChildren = Child::count();
        $totalPregnantMothers = PregnantMother::count();
        $totalSasaranAll = $totalChildren + $totalPregnantMothers;

        $totalAssignedSasaran = Assignment::where('status', 'active')->count();
        $totalUnassignedSasaran = max(0, $totalSasaranAll - $totalAssignedSasaran);
        $rawCoverage = $totalSasaranAll > 0 ? ($totalAssignedSasaran / $totalSasaranAll) * 100 : 0;
        $coverageRate = ($rawCoverage > 0 && $rawCoverage < 1) ? round($rawCoverage, 2) : round($rawCoverage, 1);

        $totalAsnAssigned = AsnProfile::whereHas('activeAssignments')->count();
        $asnHavenotPicked = max(0, $totalAsn - $totalAsnAssigned);
        $rawAsnRate = $totalAsn > 0 ? ($totalAsnAssigned / $totalAsn) * 100 : 0;
        $asnParticipationRate = ($rawAsnRate > 0 && $rawAsnRate < 1) ? round($rawAsnRate, 2) : round($rawAsnRate, 1);

        // Distribusi Telur
        $totalEggDistributed = EggDistribution::sum('quantity_given');
        $totalChecklists = ChecklistAssessment::count();

        // Statistik per Eselon / Jabatan
        $jptCount = AsnProfile::where('jabatan_id', 1)->count();
        $jfMadyaCount = AsnProfile::where('jabatan_id', 2)->count();
        $jaCount = AsnProfile::where('jabatan_id', 3)->count();
        $jfMudaCount = AsnProfile::where('jabatan_id', 4)->count();

        // Seluruh Peringkat Kinerja OPD & Biro (Sekretariat Daerah) dengan Paginasi 10 per Halaman
        $opdRankingItems = Opd::has('asnProfiles')->withCount([
            'asnProfiles',
            'asnProfiles as assigned_asn_count' => function ($q) {
                $q->whereHas('activeAssignments');
            }
        ])
        ->get()
        ->map(function ($opd) {
            return (object) [
                'id' => $opd->id,
                'name' => $opd->name,
                'code' => $opd->code,
                'is_biro' => false,
                'parent_opd_name' => null,
                'asn_profiles_count' => (int) $opd->asn_profiles_count,
                'assigned_asn_count' => (int) $opd->assigned_asn_count,
                'rate' => $opd->asn_profiles_count > 0 ? round(($opd->assigned_asn_count / $opd->asn_profiles_count) * 100, 1) : 0,
            ];
        });

        $biroRankingItems = \App\Models\UnitKerja::whereHas('opd', fn($q) => $q->where('name', 'like', '%SEKRETARIAT DAERAH%'))
            ->where('name', 'like', '%BIRO%')
            ->has('asnProfiles')
            ->with('opd')
            ->withCount([
                'asnProfiles',
                'asnProfiles as assigned_asn_count' => function ($q) {
                    $q->whereHas('activeAssignments');
                }
            ])
            ->get()
            ->map(function ($uk) {
                return (object) [
                    'id' => $uk->opd_id,
                    'unit_kerja_id' => $uk->id,
                    'name' => $uk->name,
                    'code' => ($uk->opd?->code ?? 'SETDA') . ' · BIRO',
                    'is_biro' => true,
                    'parent_opd_name' => $uk->opd?->name ?? 'SEKRETARIAT DAERAH',
                    'asn_profiles_count' => (int) $uk->asn_profiles_count,
                    'assigned_asn_count' => (int) $uk->assigned_asn_count,
                    'rate' => $uk->asn_profiles_count > 0 ? round(($uk->assigned_asn_count / $uk->asn_profiles_count) * 100, 1) : 0,
                ];
            });

        $allOpdsRanking = $opdRankingItems->concat($biroRankingItems)
            ->sort(function ($a, $b) {
                if ($a->assigned_asn_count !== $b->assigned_asn_count) {
                    return $b->assigned_asn_count <=> $a->assigned_asn_count;
                }
                return $b->asn_profiles_count <=> $a->asn_profiles_count;
            })
            ->values();

        $perPage = 10;
        $currentPage = max(1, (int) $request->input('opd_page', 1));
        $currentItems = $allOpdsRanking->slice(($currentPage - 1) * $perPage, $perPage)->values();

        $opdsRanking = new LengthAwarePaginator(
            $currentItems,
            $allOpdsRanking->count(),
            $perPage,
            $currentPage,
            [
                'path' => $request->url(),
                'query' => $request->query(),
                'pageName' => 'opd_page',
            ]
        );

        // Statistik Sasaran & Pendampingan per Kabupaten / Kota
        $districtStats = $this->getDistrictStats();
        $activeDistrictsCount = $districtStats->where('total_sasaran', '>', 0)->count();

        // Sintesis Analisis Singkat Eksekutif (Poin 6 Rapat)
        $analysisSummary = [
            'total_target_analysis' => "Sebanyak " . number_format($totalSasaranAll) . " sasaran terdata di " . $activeDistrictsCount . " Kabupaten/Kota aktif (terdiri dari " . number_format($totalChildren) . " Balita Gizi Kurang dan " . number_format($totalPregnantMothers) . " Ibu Hamil KEK).",
            'capacity_analysis' => "Kapasitas potensi dampingan ASN Pemprov Jabar (" . number_format($totalAsn) . " pegawai dengan total kuota terakumulasi > 15.000 sasaran) mencukupi untuk mengintervensi seluruh target gizi kurang secara tuntas.",
            'active_participation' => "Saat ini sebanyak " . number_format($totalAsnAssigned) . " ASN (" . $asnParticipationRate . "%) telah memilih sasaran dampingan aktif di sekitar wilayah tempat tinggal masing-masing.",
            'recommendations' => [
                "Akselerasi bagi Kepala OPD untuk memastikan 100% pegawai ASN di dinasnya telah memilih sasaran melalui modul Alokasi Wilayah Domisili.",
                "Menjaga keteraturan penyerahan 2 butir telur/hari serta pengisian 28 butir instrumen Daftar Tilik pemantauan berkala.",
                "Prioritaskan intervensi ganda pada keluarga dengan balita gizi kurang sekaligus ibu hamil KEK di wilayah satu desa."
            ]
        ];

        return view('dashboard.admin', compact(
            'totalAsn', 'totalChildren', 'totalPregnantMothers', 'totalSasaranAll',
            'totalAssignedSasaran', 'totalUnassignedSasaran', 'coverageRate',
            'totalAsnAssigned', 'asnHavenotPicked', 'asnParticipationRate',
            'totalEggDistributed', 'totalChecklists', 'jptCount', 'jfMadyaCount', 'jaCount', 'jfMudaCount',
            'opdsRanking', 'analysisSummary', 'districtStats'
        ));
    }

    /**
     * Hitung Statistik Jumlah Sasaran dan Sasaran yang Sudah Dipilih ASN per Kabupaten / Kota
     */
    private function getDistrictStats()
    {
        $targetsPerDistrict = DB::table('districts')
            ->leftJoin('sub_districts', 'districts.id', '=', 'sub_districts.district_id')
            ->leftJoin('villages', 'sub_districts.id', '=', 'villages.sub_district_id')
            ->leftJoin('families', 'villages.id', '=', 'families.village_id')
            ->leftJoin('family_members', 'families.id', '=', 'family_members.family_id')
            ->leftJoin('children', 'family_members.id', '=', 'children.family_member_id')
            ->leftJoin('pregnant_mothers', 'family_members.id', '=', 'pregnant_mothers.family_member_id')
            ->select(
                'districts.id',
                'districts.name',
                'districts.code',
                DB::raw('COUNT(DISTINCT children.id) as total_balita'),
                DB::raw('COUNT(DISTINCT pregnant_mothers.id) as total_bumil')
            )
            ->groupBy('districts.id', 'districts.name', 'districts.code')
            ->get()
            ->keyBy('id');

        $assignmentsPerDistrict = DB::table('districts')
            ->leftJoin('sub_districts', 'districts.id', '=', 'sub_districts.district_id')
            ->leftJoin('villages', 'sub_districts.id', '=', 'villages.sub_district_id')
            ->leftJoin('families', 'villages.id', '=', 'families.village_id')
            ->leftJoin('assignments', function ($join) {
                $join->on('families.id', '=', 'assignments.family_id')
                     ->where('assignments.status', '=', 'active');
            })
            ->leftJoin('assignment_items', 'assignments.id', '=', 'assignment_items.assignment_id')
            ->select(
                'districts.id',
                DB::raw('COUNT(DISTINCT CASE WHEN assignment_items.target_type = "child" THEN assignment_items.child_id END) as assigned_balita'),
                DB::raw('COUNT(DISTINCT CASE WHEN assignment_items.target_type = "pregnant_mother" THEN assignment_items.pregnant_mother_id END) as assigned_bumil'),
                DB::raw('COUNT(DISTINCT assignments.id) as total_assigned')
            )
            ->groupBy('districts.id')
            ->get()
            ->keyBy('id');

        return $targetsPerDistrict->map(function ($t) use ($assignmentsPerDistrict) {
            $a = $assignmentsPerDistrict->get($t->id);
            $totalBalita = (int) $t->total_balita;
            $totalBumil = (int) $t->total_bumil;
            $totalSasaran = $totalBalita + $totalBumil;

            $assignedBalita = $a ? (int) $a->assigned_balita : 0;
            $assignedBumil = $a ? (int) $a->assigned_bumil : 0;
            $totalAssigned = $a ? max((int) $a->total_assigned, $assignedBalita + $assignedBumil) : 0;
            $unassigned = max(0, $totalSasaran - $totalAssigned);
            $rate = $totalSasaran > 0 ? round(($totalAssigned / $totalSasaran) * 100, 1) : 0;

            return (object) [
                'id' => $t->id,
                'name' => $t->name,
                'code' => $t->code,
                'total_balita' => $totalBalita,
                'total_bumil' => $totalBumil,
                'total_sasaran' => $totalSasaran,
                'assigned_balita' => $assignedBalita,
                'assigned_bumil' => $assignedBumil,
                'total_assigned' => $totalAssigned,
                'unassigned' => $unassigned,
                'coverage_rate' => $rate,
            ];
        })
        ->sortByDesc('total_sasaran')
        ->values();
    }

    /**
     * Halaman Alur & Panduan Terstruktur Pendampingan ASN
     * Dari Pemilihan Sasaran, Distribusi Telur, Kunjungan Rumah, Daftar Tilik, hingga Selesai Pendampingan
     */
    public function panduanPendampingan()
    {
        return view('panduan_pendampingan');
    }

    /**
     * Halaman FAQ & Pusat Bantuan ASN
     */
    public function faq()
    {
        return view('faq');
    }
}

