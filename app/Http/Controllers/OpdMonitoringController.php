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
            'asnProfiles.unitKerja',
            'asnProfiles.activeAssignments.items',
            'asnProfiles.activeAssignments.visits',
        ])->orderBy('name', 'asc')->get();

        $buildRow = function ($profiles, array $meta) use ($currentMonth, $daysInMonth) {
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

            return array_merge($meta, [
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
            ]);
        };

        $opdLevelRows = collect();
        $biroRows = collect();

        foreach ($opds as $opd) {
            $profiles = $opd->asnProfiles;
            $opdLevelRows->push($buildRow($profiles, [
                'id' => $opd->id,
                'unit_kerja_id' => null,
                'is_biro' => false,
                'parent_opd_name' => null,
                'code' => $opd->code,
                'name' => $opd->name,
            ]));

            // Tampilkan juga rincian masing-masing Biro di bawah Sekretariat Daerah
            if (str_contains(strtoupper($opd->name), 'SEKRETARIAT DAERAH')) {
                $groupedByBiro = $profiles
                    ->filter(fn($p) => $p->unitKerja && str_contains(strtoupper($p->unitKerja->name), 'BIRO'))
                    ->groupBy('unit_kerja_id');

                foreach ($groupedByBiro as $ukId => $biroProfiles) {
                    $ukName = $biroProfiles->first()->unitKerja->name;
                    $biroRows->push($buildRow($biroProfiles, [
                        'id' => $opd->id,
                        'unit_kerja_id' => (int) $ukId,
                        'is_biro' => true,
                        'parent_opd_name' => $opd->name,
                        'code' => $opd->code . ' · BIRO',
                        'name' => $ukName,
                    ]));
                }
            }
        }

        $allRows = $opdLevelRows->concat($biroRows)
            ->sort(function ($a, $b) {
                if ($b['participation_pct'] !== $a['participation_pct']) {
                    return $b['participation_pct'] <=> $a['participation_pct'];
                }
                $group = function ($row) {
                    $n = strtoupper($row['name']);
                    if ($row['is_biro']) return 3;
                    if (str_contains($n, 'DINAS')) return 1;
                    if (str_contains($n, 'BADAN')) return 2;
                    return 4;
                };
                $ga = $group($a);
                $gb = $group($b);
                if ($ga !== $gb) {
                    return $ga <=> $gb;
                }
                return strcmp(strtoupper($a['name']), strtoupper($b['name']));
            })
            ->values();

        // KPI global dihitung dari level OPD induk agar tidak double-count dengan rincian Biro
        $kpis = [
            'total_opd' => $opdLevelRows->count(),
            'opd_optimal' => $opdLevelRows->where('status', 'optimal')->count(),
            'total_asn' => $opdLevelRows->sum('total_asn'),
            'active_asn' => $opdLevelRows->sum('active_asn'),
            'total_targets' => $opdLevelRows->sum('total_targets'),
            'total_egg_realization' => $opdLevelRows->sum('egg_realization'),
        ];

        $filtered = $allRows->filter(function ($row) use ($search, $statusFilter) {
            if ($search !== '' && !str_contains(strtolower($row['name'] . ' ' . $row['code'] . ' ' . ($row['parent_opd_name'] ?? '')), strtolower($search))) {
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
                    $this->csvSafe($r['code']),
                    $this->csvSafe($r['name']),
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
