<?php

namespace App\Http\Controllers;

use App\Models\AsnProfile;
use App\Models\EggDistribution;
use App\Models\Opd;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OpdMonitoringController extends Controller
{
    private function authorizeAccess()
    {
        $user = Auth::user();
        if (!$user || (!$user->isSuperAdmin() && !$user->isAdminProgram() && !$user->isSekda())) {
            abort(403, 'Akses khusus Sekda, Super Administrator, dan Admin Program.');
        }

        return $user;
    }

    private function buildOpdRows(Request $request): array
    {
        $search = trim((string) $request->query('search', ''));
        $statusFilter = $request->query('status', '');

        $currentMonth = Carbon::now();
        $daysInMonth = $currentMonth->daysInMonth;

        $opds = Opd::with([
            'asnProfiles.activeAssignments.items',
            'asnProfiles.activeAssignments.visits',
        ])->orderBy('name', 'asc')->get();

        $allRows = $opds->map(function ($opd) use ($currentMonth, $daysInMonth) {
            $profiles = $opd->asnProfiles;
            $totalAsn = $profiles->count();
            $activeAsn = $profiles->filter(fn($p) => $p->activeAssignments->isNotEmpty())->count();
            $totalQuota = $profiles->sum(fn($p) => (int) ($p->quota_target ?? 1));

            $assignments = $profiles->flatMap->activeAssignments;
            $assignmentIds = $assignments->pluck('id');
            $totalFamilies = $assignments->count();
            $totalTargets = $assignments->flatMap->items->count();
            $totalVisits = $assignments->sum(fn($a) => $a->visits->count());

            $eggTarget = $totalTargets * 2 * $daysInMonth;
            $eggRealization = $assignmentIds->isNotEmpty()
                ? (int) EggDistribution::whereIn('assignment_id', $assignmentIds)
                    ->whereYear('distribution_date', $currentMonth->year)
                    ->whereMonth('distribution_date', $currentMonth->month)
                    ->sum('quantity_given')
                : 0;

            $participationPct = $totalAsn > 0 ? round(($activeAsn / $totalAsn) * 100, 1) : 0;
            $quotaPct = $totalQuota > 0 ? min(100, round(($totalFamilies / $totalQuota) * 100, 1)) : 0;

            $status = $participationPct >= 80
                ? 'optimal'
                : ($participationPct > 0 ? 'berjalan' : 'belum');

            return [
                'id' => $opd->id,
                'code' => $opd->code,
                'name' => $opd->name,
                'total_asn' => $totalAsn,
                'active_asn' => $activeAsn,
                'total_quota' => $totalQuota,
                'total_families' => $totalFamilies,
                'total_targets' => $totalTargets,
                'total_visits' => $totalVisits,
                'egg_target' => $eggTarget,
                'egg_realization' => $eggRealization,
                'participation_pct' => $participationPct,
                'quota_pct' => $quotaPct,
                'status' => $status,
            ];
        })->sortByDesc('participation_pct')->values();

        $kpis = [
            'total_opd' => $allRows->count(),
            'opd_optimal' => $allRows->where('status', 'optimal')->count(),
            'total_asn' => $allRows->sum('total_asn'),
            'active_asn' => $allRows->sum('active_asn'),
            'total_targets' => $allRows->sum('total_targets'),
            'total_egg_realization' => $allRows->sum('egg_realization'),
        ];

        $filtered = $allRows->filter(function ($row) use ($search, $statusFilter) {
            if ($search !== '' && !str_contains(strtolower($row['name'] . ' ' . $row['code']), strtolower($search))) {
                return false;
            }
            if ($statusFilter !== '' && $row['status'] !== $statusFilter) {
                return false;
            }
            return true;
        })->values();

        return compact('allRows', 'filtered', 'kpis', 'search', 'statusFilter');
    }

    public function index(Request $request)
    {
        $user = $this->authorizeAccess();
        $data = $this->buildOpdRows($request);

        $statusChart = [
            'optimal' => $data['allRows']->where('status', 'optimal')->count(),
            'berjalan' => $data['allRows']->where('status', 'berjalan')->count(),
            'belum' => $data['allRows']->where('status', 'belum')->count(),
        ];

        $top10Opd = $data['allRows']->take(10)->values();

        return view('dashboard.opd_monitoring', [
            'user' => $user,
            'rows' => $data['filtered'],
            'kpis' => $data['kpis'],
            'statusChart' => $statusChart,
            'top10Opd' => $top10Opd,
            'search' => $data['search'],
            'statusFilter' => $data['statusFilter'],
        ]);
    }

    public function exportCsv(Request $request)
    {
        $this->authorizeAccess();
        $data = $this->buildOpdRows($request);

        $filename = 'monitoring_opd_jabar_' . date('Ymd_His') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        return response()->stream(function () use ($data) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Peringkat',
                'Kode OPD',
                'Nama Perangkat Daerah (OPD)',
                'Total ASN',
                'ASN Aktif',
                'Partisipasi (%)',
                'Total Kuota',
                'Keluarga Didampingi',
                'Sasaran Aktif',
                'Realisasi Telur (Butir)',
                'Total Kunjungan',
            ]);

            foreach ($data['filtered'] as $idx => $r) {
                fputcsv($out, [
                    $idx + 1,
                    $r['code'],
                    $r['name'],
                    $r['total_asn'],
                    $r['active_asn'],
                    $r['participation_pct'],
                    $r['total_quota'],
                    $r['total_families'],
                    $r['total_targets'],
                    $r['egg_realization'],
                    $r['total_visits'],
                ]);
            }

            fclose($out);
        }, 200, $headers);
    }
}
