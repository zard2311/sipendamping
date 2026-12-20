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
        $statusFilter = $request->query('status');
        $deficitFilter = $request->query('deficit');

        $currentMonth = Carbon::now();
        $daysInMonth = $currentMonth->daysInMonth;

        $jptUsers = User::with([
            'asnProfile.opd',
            'asnProfile.jabatan',
            'asnProfile.activeAssignments.family',
            'asnProfile.activeAssignments.items.child.member',
            'asnProfile.activeAssignments.items.pregnantMother.member',
            'asnProfile.activeAssignments.visits',
        ])
            ->where(function ($q) {
                $q->whereHas('asnProfile.jabatan', fn($j) => $j->whereIn('code', ['JPT', 'SEKDA']))
                  ->orWhere('role', 'pimpinan');
            })
            ->orderBy('name', 'asc')
            ->get();

        // Hitung partisipasi ASN per OPD
        $opdStats = [];
        $allAsnProfiles = AsnProfile::withCount('activeAssignments')->get();
        foreach ($allAsnProfiles as $prof) {
            if (!$prof->opd_id) {
                continue;
            }
            if (!isset($opdStats[$prof->opd_id])) {
                $opdStats[$prof->opd_id] = ['total' => 0, 'active' => 0];
            }
            $opdStats[$prof->opd_id]['total']++;
            if ($prof->active_assignments_count > 0) {
                $opdStats[$prof->opd_id]['active']++;
            }
        }

        $allRows = $jptUsers->map(function ($u) use ($currentMonth, $daysInMonth, $opdStats) {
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

            $opdTotalAsn = $asn && $asn->opd_id ? ($opdStats[$asn->opd_id]['total'] ?? 0) : 0;
            $opdActiveAsn = $asn && $asn->opd_id ? ($opdStats[$asn->opd_id]['active'] ?? 0) : 0;
            $opdParticipationPct = $opdTotalAsn > 0 ? round(($opdActiveAsn / $opdTotalAsn) * 100, 1) : 0;

            return [
                'user' => $u,
                'asn' => $asn,
                'name' => $u->name,
                'nip' => $asn?->nip ?? '-',
                'jabatan' => $asn?->jabatan?->name ?? 'Pejabat Pimpinan Tinggi',
                'opd_id' => $asn?->opd_id,
                'opd_name' => $asn?->opd?->name ?? 'Pemerintah Provinsi Jawa Barat',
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

        $filtered = $allRows->filter(function ($row) use ($search, $opdId, $statusFilter, $deficitFilter) {
            if ($search !== '') {
                $haystack = strtolower($row['name'] . ' ' . $row['nip'] . ' ' . $row['opd_name']);
                if (!str_contains($haystack, strtolower($search))) {
                    return false;
                }
            }
            if ($opdId && (string) $row['opd_id'] !== (string) $opdId) {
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
        })->values();

        return compact('allRows', 'filtered', 'kpis', 'search', 'opdId', 'statusFilter', 'deficitFilter');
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
            'statusFilter' => $data['statusFilter'],
            'deficitFilter' => $data['deficitFilter'],
        ]);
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
                'Jabatan',
                'Perangkat Daerah (OPD)',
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
                    $r['name'],
                    $r['nip'],
                    $r['jabatan'],
                    $r['opd_name'],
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
