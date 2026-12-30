<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Child;
use App\Models\ChildMeasurement;
use App\Models\Assignment;
use App\Services\GrowthCalculationService;
use App\Services\AuditLogService;
use Carbon\Carbon;

class KmsDigitalController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        if ($user->isPuskesmas()) {
            return redirect()->route('dashboard');
        }

        $query = Child::with(['member.family.village', 'measurements', 'latestMeasurement']);

        if ($user->isAsnPendamping() && $user->asnProfile) {
            $asn = $user->asnProfile;
            $query->whereHas('member.family.assignments', function ($q) use ($asn) {
                $q->where('asn_profile_id', $asn->id)->where('status', 'active');
            });
        }

        $children = $query->paginate(12);

        $selectedChildId = $request->child_id ?? $children->first()?->id;
        $selectedChild = $selectedChildId ? Child::with(['member.family.village', 'measurements.recordedBy'])->find($selectedChildId) : null;

        return view('kms.index', compact('children', 'selectedChild'));
    }

    public function storeMeasurement(Request $request)
    {
        $request->validate([
            'child_id' => 'required|exists:children,id',
            'measurement_date' => 'required|date',
            'weight' => 'required|numeric|min:1|max:40',
            'height' => 'required|numeric|min:30|max:150',
            'head_circumference' => 'nullable|numeric',
            'arm_circumference' => 'nullable|numeric',
            'notes' => 'nullable|string',
        ]);

        $child = Child::with(['member.family.assignments.asnProfile'])->findOrFail($request->child_id);
        $user = Auth::user();
        $isAdminOrHealth = $user->isSuperAdmin() || $user->isAdminProgram() || $user->isPetugasKesehatan();
        $isOwner = $user->asnProfile && $child->member?->family?->assignments
            ?->where('status', 'active')
            ->contains(fn($a) => (int) $a->asn_profile_id === (int) $user->asnProfile->id);
        $isOpdJpt = ($user->isPimpinan() || $user->isJpt()) && $user->asnProfile?->opd_id
            && $child->member?->family?->assignments
                ?->where('status', 'active')
                ->contains(fn($a) => (int) $a->asnProfile?->opd_id === (int) $user->asnProfile->opd_id);
        if (!$isAdminOrHealth && !$isOwner && !$isOpdJpt) {
            abort(403, 'Anda tidak memiliki izin untuk mencatat pengukuran KMS balita ini.');
        }
        $birthDate = Carbon::parse($child->member->birth_date);
        $ageInMonths = (int) $birthDate->diffInMonths(Carbon::parse($request->measurement_date));

        $stuntingIndication = false;
        $wastingIndication = false;
        if ($ageInMonths >= 12 && $ageInMonths <= 24) {
            if ($request->height < 74.0) $stuntingIndication = true;
            if ($request->weight < 8.2) $wastingIndication = true;
        }

        $measurement = ChildMeasurement::create([
            'child_id' => $child->id,
            'measurement_date' => $request->measurement_date,
            'age_in_months' => $ageInMonths,
            'weight' => $request->weight,
            'height' => $request->height,
            'head_circumference' => $request->head_circumference,
            'arm_circumference' => $request->arm_circumference,
            'status_bb_u' => $wastingIndication ? 'berat_kurang' : 'normal',
            'status_tb_u' => $stuntingIndication ? 'pendek' : 'normal',
            'status_bb_tb' => $wastingIndication ? 'gizi_kurang' : 'gizi_baik',
            'stunting_risk_indication' => $stuntingIndication,
            'wasting_risk_indication' => $wastingIndication,
            'notes' => $request->notes,
            'recorded_by' => Auth::id(),
        ]);

        $child->update([
            'latest_stunting_status' => $stuntingIndication ? 'indikasi_stunting' : 'normal',
            'latest_wasting_status' => $wastingIndication ? 'indikasi_wasting' : 'normal',
            'overall_risk_level' => ($stuntingIndication || $wastingIndication) ? 'high' : 'low',
        ]);

        AuditLogService::log('created', $measurement, null, $measurement->toArray());

        return redirect()->route('kms.index', ['child_id' => $child->id])->with('status', 'Pengukuran antropometri KMS berhasil disimpan.');
    }
}
