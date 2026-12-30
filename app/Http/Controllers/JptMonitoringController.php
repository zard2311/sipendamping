<?php

namespace App\Http\Controllers;

use App\Models\AsnProfile;
use App\Models\EggDistribution;
use App\Models\Opd;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class JptMonitoringController extends Controller
{
    private function authorizeSekdaOrSuperAdmin(): User
    {
        $user = Auth::user();
        if (!$user || (!$user->isSuperAdmin() && !$user->isSekda())) {
            abort(403, 'Akses khusus Sekretaris Daerah dan Super Administrator.');
        }

        return $user;
    }

    private function buildJptRows(Request $request): array
    {
        $search = trim((string) $request->query('search', ''));
        $opdId = $request->query('opd_id');
        $categoryFilter = $request->query('category');
        $statusFilter = $request->query('status');
        $deficitFilter = $request->query('deficit');

        $currentMonth = Carbon::now();
        $daysInMonth = $currentMonth->daysInMonth;

        $jptUsers = User::with([
            'asnProfile.opd',
            'asnProfile.unitKerja',
            'asnProfile.jabatan',
            'asnProfile.activeAssignments.family',
            'asnProfile.activeAssignments.items.child.member',
            'asnProfile.activeAssignments.items.pregnantMother.member',
            'asnProfile.activeAssignments.visits',
        ])
            ->whereNotIn('email', ['pimpinan@sipendamping.id', 'asn.jpt@sipendamping.id'])
            ->where(function ($q) {
                $q->whereHas('asnProfile.jabatan', fn($j) => $j->whereIn('code', ['JPT', 'SEKDA']))
                  ->orWhere('role', 'pimpinan');
            })
            ->orderBy('name', 'asc')
            ->get();

        // Hitung partisipasi ASN per OPD & per Unit Kerja (UOBK / Biro)
        $opdStats = [];
        $unitStats = [];
        $allAsnProfiles = AsnProfile::withCount('activeAssignments')->get();
        foreach ($allAsnProfiles as $prof) {
            if ($prof->opd_id) {
                if (!isset($opdStats[$prof->opd_id])) {
                    $opdStats[$prof->opd_id] = ['total' => 0, 'active' => 0];
                }
                $opdStats[$prof->opd_id]['total']++;
                if ($prof->active_assignments_count > 0) {
                    $opdStats[$prof->opd_id]['active']++;
                }
            }
            if ($prof->unit_kerja_id) {
                if (!isset($unitStats[$prof->unit_kerja_id])) {
                    $unitStats[$prof->unit_kerja_id] = ['total' => 0, 'active' => 0];
                }
                $unitStats[$prof->unit_kerja_id]['total']++;
                if ($prof->active_assignments_count > 0) {
                    $unitStats[$prof->unit_kerja_id]['active']++;
                }
            }
        }

        $allRows = $jptUsers->map(function ($u) use ($currentMonth, $daysInMonth, $opdStats, $unitStats) {
            $asn = $u->asnProfile;
            $assignments = $asn ? $asn->activeAssignments : collect();
            $assignmentIds = $assignments->pluck('id');

            $quota = (int) ($asn?->quota_target ?? 10);
            $activeTargets = $assignments->flatMap->items->count();
            $activeFamilies = $assignments->count();

            $eggTarget = $activeTargets * 2 * $daysInMonth;
            $eggRealization = $assignmentIds->isNotEmpty()
                ? (int) EggDistribution::whereIn('assignment_id', $assignmentIds)
                    ->whereYear('distribution_date', $currentMonth->year)
                    ->whereMonth('distribution_date', $currentMonth->month)
                    ->sum('quantity_given')
                : 0;

            $eggDeficit = max(0, $eggTarget - $eggRealization);
            $hasDeficit = $assignments->contains(fn($a) => $a->egg_compliance_status['is_deficit'] ?? false) || $eggDeficit > 0;
            $visitCount = $assignments->sum(fn($a) => $a->visits->count());

            $progressPct = $quota > 0 ? min(100, round(($activeFamilies / $quota) * 100, 1)) : 0;
            $status = $activeFamilies >= $quota
                ? 'lengkap'
                : ($activeFamilies > 0 ? 'sebagian' : 'belum');

            $opdName = $asn?->opd?->name ?? 'Pemerintah Provinsi Jawa Barat';
            $unitKerjaName = $asn?->unitKerja?->name ?? '';
            $jabCode = strtoupper((string) ($asn?->jabatan?->code ?? ''));
            $opdUpper = strtoupper($opdName);
            $unitUpper = strtoupper($unitKerjaName);

            $isUobk = str_contains($unitUpper, 'UNIT ORGANISASI BERSIFAT KHUSUS')
                || str_contains($unitUpper, 'UOBK')
                || str_contains($unitUpper, 'RUMAH SAKIT');
            $isBiro = str_contains($unitUpper, 'BIRO');

            if (($isUobk || $isBiro) && $asn && $asn->unit_kerja_id && isset($unitStats[$asn->unit_kerja_id])) {
                $opdTotalAsn = $unitStats[$asn->unit_kerja_id]['total'];
                $opdActiveAsn = $unitStats[$asn->unit_kerja_id]['active'];
                $staffScopeLabel = $isUobk ? 'UOBK' : 'Biro';
            } else {
                $opdTotalAsn = $asn && $asn->opd_id ? ($opdStats[$asn->opd_id]['total'] ?? 0) : 0;
                $opdActiveAsn = $asn && $asn->opd_id ? ($opdStats[$asn->opd_id]['active'] ?? 0) : 0;
                $staffScopeLabel = 'OPD';
            }
            $opdParticipationPct = $opdTotalAsn > 0 ? round(($opdActiveAsn / $opdTotalAsn) * 100, 1) : 0;

            if ($jabCode === 'SEKDA') {
                $jptCategory = 'sekda';
                $jptCategoryLabel = 'Sekretaris Daerah';
                $jptBadgeClass = 'bg-warning text-dark';
            } elseif (str_contains($unitUpper, 'BIRO')) {
                $jptCategory = 'kepala_biro';
                $jptCategoryLabel = 'Kepala Biro';
                $jptBadgeClass = 'bg-info bg-opacity-10 text-info border border-info-subtle';
            } elseif (str_contains($unitUpper, 'ASISTEN') || str_contains($unitUpper, 'STAF AHLI')) {
                $jptCategory = 'asisten_staf_ahli';
                $jptCategoryLabel = str_contains($unitUpper, 'ASISTEN') ? 'Asisten Sekda' : 'Staf Ahli';
                $jptBadgeClass = 'bg-secondary bg-opacity-10 text-secondary border';
            } elseif (str_contains($opdUpper, 'BADAN')) {
                $jptCategory = 'kepala_badan';
                $jptCategoryLabel = 'Kepala Badan';
                $jptBadgeClass = 'bg-primary bg-opacity-10 text-primary border border-primary-subtle';
            } elseif (str_contains($unitUpper, 'RUMAH SAKIT')) {
                $jptCategory = 'kepala_opd_lainnya';
                $jptCategoryLabel = 'Direktur RSUD/RSJ';
                $jptBadgeClass = 'bg-success bg-opacity-10 text-success border border-success-subtle';
            } elseif (str_contains($opdUpper, 'DINAS')) {
                $jptCategory = 'kepala_dinas';
                $jptCategoryLabel = 'Kepala Dinas / OPD';
                $jptBadgeClass = 'bg-success bg-opacity-10 text-success border border-success-subtle';
            } else {
                $jptCategory = 'kepala_opd_lainnya';
                $jptCategoryLabel = 'Kepala OPD / Inspektur / Setwan';
                $jptBadgeClass = 'bg-dark bg-opacity-10 text-dark border';
            }

            return [
                'user' => $u,
                'asn' => $asn,
                'name' => $u->name,
                'nip' => $asn?->nip ?? '-',
                'jabatan' => $asn?->jabatan?->name ?? 'Pejabat Pimpinan Tinggi',
                'jpt_category' => $jptCategory,
                'jpt_category_label' => $jptCategoryLabel,
                'jpt_badge_class' => $jptBadgeClass,
                'opd_id' => $asn?->opd_id,
                'opd_name' => $opdName,
                'unit_kerja_name' => $unitKerjaName !== '' && strtoupper($unitKerjaName) !== $opdUpper ? $unitKerjaName : '',
                'quota' => $quota,
                'active_families' => $activeFamilies,
                'active_targets' => $activeTargets,
                'progress_pct' => $progressPct,
                'status' => $status,
                'egg_target' => $eggTarget,
                'egg_realization' => $eggRealization,
                'egg_deficit' => $eggDeficit,
                'has_deficit' => $hasDeficit,
                'visit_count' => $visitCount,
                'opd_total_asn' => $opdTotalAsn,
                'opd_active_asn' => $opdActiveAsn,
                'opd_participation_pct' => $opdParticipationPct,
                'staff_scope_label' => $staffScopeLabel,
                'assignments' => $assignments,
            ];
        });

        $kpis = [
            'total_jpt' => $allRows->count(),
            'jpt_active' => $allRows->where('active_families', '>', 0)->count(),
            'total_targets' => $allRows->sum('active_targets'),
            'total_egg_realization' => $allRows->sum('egg_realization'),
            'jpt_deficit' => $allRows->where('has_deficit', true)->count(),
            'opd_avg_participation' => $allRows->count() > 0 ? round($allRows->avg('opd_participation_pct'), 1) : 0,
        ];

        $categoryOrder = [
            'sekda' => 0,
            'kepala_dinas' => 1,
            'kepala_badan' => 2,
            'kepala_biro' => 3,
            'asisten_staf_ahli' => 4,
            'kepala_opd_lainnya' => 5,
        ];

        $filtered = $allRows->filter(function ($row) use ($search, $opdId, $categoryFilter, $statusFilter, $deficitFilter) {
            if ($search !== '') {
                $haystack = strtolower($row['name'] . ' ' . $row['nip'] . ' ' . $row['opd_name'] . ' ' . $row['unit_kerja_name'] . ' ' . $row['jpt_category_label']);
                if (!str_contains($haystack, strtolower($search))) {
                    return false;
                }
            }
            if ($opdId && (string) $row['opd_id'] !== (string) $opdId) {
                return false;
            }
            if ($categoryFilter && $row['jpt_category'] !== $categoryFilter) {
                return false;
            }
            if ($statusFilter && $row['status'] !== $statusFilter) {
                return false;
            }
            if ($deficitFilter === 'deficit' && !$row['has_deficit']) {
                return false;
            }
            if ($deficitFilter === 'aman' && $row['has_deficit']) {
                return false;
            }
            return true;
        })->sort(function ($a, $b) use ($categoryOrder) {
            $oa = $categoryOrder[$a['jpt_category']] ?? 9;
            $ob = $categoryOrder[$b['jpt_category']] ?? 9;
            if ($oa !== $ob) {
                return $oa <=> $ob;
            }
            $labelA = strtoupper($a['unit_kerja_name'] ?: $a['opd_name']);
            $labelB = strtoupper($b['unit_kerja_name'] ?: $b['opd_name']);
            if ($labelA !== $labelB) {
                return strcmp($labelA, $labelB);
            }
            return strcmp(strtoupper($a['name']), strtoupper($b['name']));
        })->values();

        return compact('allRows', 'filtered', 'kpis', 'search', 'opdId', 'categoryFilter', 'statusFilter', 'deficitFilter');
    }

    public function index(Request $request)
    {
        $user = $this->authorizeSekdaOrSuperAdmin();
        $data = $this->buildJptRows($request);
        $opds = Opd::orderBy('name', 'asc')->get();

        $statusChart = [
            'lengkap' => $data['allRows']->where('status', 'lengkap')->count(),
            'sebagian' => $data['allRows']->where('status', 'sebagian')->count(),
            'belum' => $data['allRows']->where('status', 'belum')->count(),
        ];

        $top10Jpt = $data['allRows']
            ->sortByDesc('progress_pct')
            ->take(10)
            ->values();

        return view('dashboard.jpt_monitoring', [
            'user' => $user,
            'rows' => $data['filtered'],
            'kpis' => $data['kpis'],
            'opds' => $opds,
            'statusChart' => $statusChart,
            'top10Jpt' => $top10Jpt,
            'search' => $data['search'],
            'opdId' => $data['opdId'],
            'categoryFilter' => $data['categoryFilter'],
            'statusFilter' => $data['statusFilter'],
            'deficitFilter' => $data['deficitFilter'],
        ]);
    }

    private function csvSafe(?string $value): string
    {
        $val = (string) ($value ?? '');
        if ($val !== '' && in_array($val[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $val;
        }
        return $val;
    }

    public function exportCsv(Request $request)
    {
        $this->authorizeSekdaOrSuperAdmin();
        $data = $this->buildJptRows($request);

        $filename = 'monitoring_jpt_jabar_' . date('Ymd_His') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        return response()->stream(function () use ($data) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Nama Pejabat JPT',
                'NIP',
                'Kategori JPT',
                'Perangkat Daerah (OPD)',
                'Unit Kerja / Biro',
                'Kuota',
                'Keluarga Didampingi',
                'Progres (%)',
                'Realisasi Telur (Butir)',
                'Defisit Telur (Butir)',
                'Kunjungan',
                'Partisipasi ASN OPD (%)',
            ]);

            foreach ($data['filtered'] as $r) {
                fputcsv($out, [
                    $this->csvSafe($r['name']),
                    "'" . $r['nip'],
                    $this->csvSafe($r['jpt_category_label']),
                    $this->csvSafe($r['opd_name']),
                    $this->csvSafe($r['unit_kerja_name'] ?: '-'),
                    $r['quota'],
                    $r['active_families'],
                    $r['progress_pct'],
                    $r['egg_realization'],
                    $r['egg_deficit'],
                    $r['visit_count'],
                    $r['opd_participation_pct'],
                ]);
            }

            fclose($out);
        }, 200, $headers);
    }
}
