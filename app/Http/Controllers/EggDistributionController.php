<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\EggDistribution;
use App\Models\Assignment;
use App\Models\Child;
use App\Models\AsnProfile;
use App\Services\AuditLogService;
use Carbon\Carbon;

class EggDistributionController extends Controller
{
    /**
     * Halaman Utama Modul Distribusi Telur
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $query = EggDistribution::with(['assignment.family.village', 'assignment.asnProfile', 'child.member', 'pregnantMother.member'])
            ->latest('distribution_date');

        if ($user->isPimpinan() || $user->isJpt()) {
            $userOpdId = $user->asnProfile?->opd_id;
            if ($userOpdId) {
                $query->whereHas('assignment.asnProfile', function ($ap) use ($userOpdId) {
                    $ap->where('opd_id', $userOpdId);
                });
            }
        } elseif ($user->isAsnPendamping() && $user->asnProfile) {
            $asn = $user->asnProfile;
            $query->whereHas('assignment', function ($q) use ($asn) {
                $q->where('asn_profile_id', $asn->id);
            });
        }

        if ($request->filled('month')) {
            $query->whereMonth('distribution_date', $request->month);
        } else {
            $query->whereMonth('distribution_date', Carbon::now()->month);
        }

        if ($request->filled('year')) {
            $query->whereYear('distribution_date', $request->year);
        } else {
            $query->whereYear('distribution_date', Carbon::now()->year);
        }

        $distributions = $query->paginate(20);

        // Kalkulasi Statistik
        $activeAssignments = collect();
        if ($user->isPimpinan() || $user->isJpt()) {
            $userOpdId = $user->asnProfile?->opd_id;
            $activeAssignments = Assignment::where('status', 'active')
                ->whereHas('asnProfile', fn($ap) => $ap->where('opd_id', $userOpdId))
                ->with(['items.child.member', 'family.village', 'eggDistributions'])
                ->get();
        } elseif ($user->isAsnPendamping() && $user->asnProfile) {
            $activeAssignments = Assignment::where('asn_profile_id', $user->asnProfile->id)
                ->where('status', 'active')
                ->with(['items.child.member', 'family.village', 'eggDistributions'])
                ->get();
        } else {
            $activeAssignments = Assignment::where('status', 'active')
                ->with(['items.child.member', 'family.village', 'eggDistributions'])
                ->get();
        }

        $totalChildren = $activeAssignments->flatMap->items->where('target_type', 'child')->count();
        $daysInMonth = Carbon::now()->daysInMonth;
        $targetMonthly = $totalChildren * 2 * $daysInMonth;
        
        $realizationMonthly = $query->sum('quantity_given');
        $complianceRate = $targetMonthly > 0 ? round(($realizationMonthly / $targetMonthly) * 100, 1) : 0;

        $deficitAssignments = $activeAssignments->filter(function ($assign) {
            return $assign->egg_compliance_status['is_deficit'];
        });
        $totalEggDeficit = (int) $deficitAssignments->sum(function ($assign) {
            return $assign->egg_compliance_status['deficit'];
        });

        return view('eggs.index', compact(
            'distributions', 'activeAssignments', 'totalChildren',
            'targetMonthly', 'realizationMonthly', 'complianceRate',
            'deficitAssignments', 'totalEggDeficit'
        ));
    }

    /**
     * Simpan Distribusi Telur Baru
     */
    public function store(Request $request)
    {
        $request->validate([
            'assignment_id' => 'required|exists:assignments,id',
            'child_id' => 'nullable|exists:children,id',
            'pregnant_mother_id' => 'nullable|exists:pregnant_mothers,id',
            'distribution_date' => 'required|date',
            'quantity_given' => 'required|integer|min:1',
            'delivery_method' => 'nullable|in:diantar_langsung,melalui_kader',
            'is_consumed_reported' => 'nullable|boolean',
            'proof_photo' => 'nullable|image|max:3072',
            'notes' => 'nullable|string',
        ]);

        $childId = $request->child_id;
        $pregnantMotherId = $request->pregnant_mother_id;

        if (!$childId && !$pregnantMotherId) {
            $assignment = Assignment::with('items')->find($request->assignment_id);
            if ($assignment) {
                $childItem = $assignment->items->firstWhere('target_type', 'child');
                $bumilItem = $assignment->items->firstWhere('target_type', 'pregnant_mother');
                if ($childItem) {
                    $childId = $childItem->child_id;
                } elseif ($bumilItem) {
                    $pregnantMotherId = $bumilItem->pregnant_mother_id;
                }
            }
        }

        $photoPath = null;
        if ($request->hasFile('proof_photo')) {
            $photoPath = $request->file('proof_photo')->store('eggs', 'public');
        }

        $egg = EggDistribution::create([
            'assignment_id' => $request->assignment_id,
            'child_id' => $childId,
            'pregnant_mother_id' => $pregnantMotherId,
            'distribution_date' => $request->distribution_date,
            'quantity_given' => $request->quantity_given,
            'delivery_method' => $request->input('delivery_method', 'diantar_langsung'),
            'is_consumed_reported' => $request->has('is_consumed_reported') ? $request->boolean('is_consumed_reported') : true,
            'proof_photo_path' => $photoPath,
            'notes' => $request->notes,
        ]);

        AuditLogService::log('created', $egg, null, $egg->toArray());

        return redirect()->route('eggs.index')->with('status', 'Catatan distribusi ' . $request->quantity_given . ' butir telur berhasil disimpan.');
    }
}
