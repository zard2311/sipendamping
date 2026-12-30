<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\DangerSign;
use App\Models\DangerSignCatalog;
use App\Models\Assignment;
use App\Models\Alert;
use App\Services\AuditLogService;

class DangerSignController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        if ($user->isPuskesmas()) {
            return redirect()->route('dashboard');
        }

        $query = DangerSign::with(['assignment.family.village', 'assignment.asnProfile.opd', 'catalog', 'reportedBy'])
            ->latest('reported_at');

        if ($user->isAsnPendamping() && $user->asnProfile) {
            $asn = $user->asnProfile;
            $query->whereHas('assignment', function ($q) use ($asn) {
                $q->where('asn_profile_id', $asn->id);
            });
        }

        $dangerSigns = $query->paginate(15);
        $catalogs = DangerSignCatalog::all();

        $activeAssignments = collect();
        if ($user->isAsnPendamping() && $user->asnProfile) {
            $activeAssignments = Assignment::where('asn_profile_id', $user->asnProfile->id)
                ->where('status', 'active')
                ->with(['family.village', 'items.child.member', 'items.pregnantMother.member'])
                ->get();
        } elseif ($user->isPuskesmas()) {
            $activeAssignments = Assignment::where('status', 'active')
                ->whereHas('family', function ($f) use ($user) {
                    $f->where(function ($q) use ($user) {
                        if ($user->sub_district_id) {
                            $subId = $user->sub_district_id;
                            $q->whereHas('village', fn($v) => $v->where('sub_district_id', $subId));
                        } elseif ($user->district_id) {
                            $distId = $user->district_id;
                            $q->whereHas('village.subDistrict', fn($sd) => $sd->where('district_id', $distId));
                        }
                        if ($user->village_id) {
                            $q->where('village_id', $user->village_id);
                        }
                        if ($user->puskesmas_name) {
                            $clean = trim(str_ireplace(['puskesmas', 'pusk'], '', $user->puskesmas_name));
                            if ($clean !== '') {
                                $q->orWhere('address', 'like', "%{$clean}%");
                            }
                        }
                    });
                })
                ->with(['family.village', 'items.child.member', 'items.pregnantMother.member'])
                ->get();
        } else {
            $activeAssignments = Assignment::where('status', 'active')
                ->with(['family.village', 'items.child.member', 'items.pregnantMother.member'])
                ->get();
        }

        return view('danger-signs.index', compact('dangerSigns', 'catalogs', 'activeAssignments'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'assignment_id' => 'required|exists:assignments,id',
            'target_type' => 'required|in:mother,child',
            'catalog_id' => 'required|exists:danger_sign_catalogs,id',
            'notes' => 'required|string',
        ]);

        $assignment = Assignment::with(['items', 'asnProfile'])->findOrFail($request->assignment_id);
        $user = Auth::user();
        $isAdminOrHealth = $user->isSuperAdmin() || $user->isAdminProgram() || $user->isPetugasKesehatan();
        $isOwner = $user->asnProfile && (int) $assignment->asn_profile_id === (int) $user->asnProfile->id;
        $isOpdJpt = ($user->isPimpinan() || $user->isJpt()) && $user->asnProfile?->opd_id
            && (int) $assignment->asnProfile?->opd_id === (int) $user->asnProfile->opd_id;
        if (!$isAdminOrHealth && !$isOwner && !$isOpdJpt) {
            abort(403, 'Anda tidak memiliki izin untuk melaporkan tanda bahaya pada sasaran ini.');
        }
        $catalog = DangerSignCatalog::findOrFail($request->catalog_id);

        $childId = $assignment->items->where('target_type', 'child')->first()?->child_id;
        $pregnantMotherId = $assignment->items->where('target_type', 'pregnant_mother')->first()?->pregnant_mother_id;

        $danger = DangerSign::create([
            'assignment_id' => $assignment->id,
            'target_type' => $request->target_type,
            'child_id' => $request->target_type === 'child' ? $childId : null,
            'pregnant_mother_id' => $request->target_type === 'mother' ? $pregnantMotherId : null,
            'catalog_id' => $catalog->id,
            'reported_at' => now(),
            'notes' => $request->notes,
            'status' => 'unhandled',
            'reported_by' => Auth::id(),
        ]);

        // Buat ALERT Merah Otomatis
        Alert::create([
            'assignment_id' => $assignment->id,
            'alert_type' => 'danger_sign_critical',
            'severity' => 'red',
            'title' => 'KEGAWATAN DARURAT: ' . $catalog->sign_name,
            'message' => 'Laporan dari ASN ' . Auth::user()->name . ': ' . $request->notes . ' | Tindakan: ' . $catalog->guidance_action,
            'is_resolved' => false,
        ]);

        AuditLogService::log('created', $danger, null, $danger->toArray());

        return redirect()->route('danger-signs.index')->with('error', '🔴 TANDA BAHAYA TERKIRIM: Petugas Kesehatan & Pimpinan telah menerima notifikasi darurat!');
    }
}
