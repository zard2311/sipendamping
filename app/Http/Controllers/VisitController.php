<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Visit;
use App\Models\Assignment;
use App\Services\AuditLogService;
use Carbon\Carbon;

class VisitController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $query = Visit::with(['assignment.family.village', 'assignment.asnProfile.opd', 'assignment.items.child.member', 'assignment.items.pregnantMother.member'])
            ->latest('visit_date');

        if ($user->isPimpinan() || $user->isJpt()) {
            $userOpdId = $user->asnProfile?->opd_id;
            if ($userOpdId) {
                $query->whereHas('assignment.asnProfile', function ($ap) use ($userOpdId) {
                    $ap->where('opd_id', $userOpdId);
                });
            }
        } elseif ($user->isAsnPendamping() && $user->asnProfile) {
            $query->whereHas('assignment', function ($q) use ($user) {
                $q->where('asn_profile_id', $user->asnProfile->id);
            });
        }

        $visits = $query->paginate(15);

        $activeAssignments = collect();
        if ($user->isPimpinan() || $user->isJpt()) {
            $userOpdId = $user->asnProfile?->opd_id;
            $activeAssignments = Assignment::where('status', 'active')
                ->whereHas('asnProfile', fn($ap) => $ap->where('opd_id', $userOpdId))
                ->with(['family.village', 'items.child.member', 'items.pregnantMother.member'])
                ->get();
        } elseif ($user->isAsnPendamping() && $user->asnProfile) {
            $activeAssignments = Assignment::where('asn_profile_id', $user->asnProfile->id)
                ->where('status', 'active')
                ->with(['family.village', 'items.child.member', 'items.pregnantMother.member'])
                ->get();
        } else {
            $activeAssignments = Assignment::where('status', 'active')
                ->with(['family.village', 'items.child.member', 'items.pregnantMother.member'])
                ->get();
        }

        return view('visits.index', compact('visits', 'activeAssignments'));
    }

    public function store(Request $request)
    {
        $maxUpload = ini_get('upload_max_filesize') ?: '2M';
        $request->validate([
            'assignment_id' => 'required|exists:assignments,id',
            'visit_date' => 'required|date',
            'visit_type' => 'required|in:home_visit,health_facility,online,admin_check',
            'general_condition' => 'required|string',
            'identified_problems' => 'nullable|string',
            'action_taken' => 'nullable|string',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ], [
            'photo.uploaded' => "Foto kunjungan gagal diunggah (kemungkinan ukuran file melebihi batas upload server {$maxUpload} atau koneksi terputus). Silakan gunakan foto JPG/PNG/WebP yang lebih kecil.",
            'photo.image' => 'Foto kunjungan harus berupa file gambar.',
            'photo.mimes' => 'Format foto kunjungan harus JPG, JPEG, PNG, atau WebP.',
            'photo.max' => 'Ukuran foto kunjungan maksimal 5 MB.',
        ]);

        $user = Auth::user();
        $assignment = Assignment::with('asnProfile')->findOrFail($request->assignment_id);
        $isAdmin = $user->isSuperAdmin() || $user->isAdminProgram();
        $isOwner = $user->asnProfile && (int) $assignment->asn_profile_id === (int) $user->asnProfile->id;
        $isOpdJpt = ($user->isPimpinan() || $user->isJpt()) && $user->asnProfile?->opd_id
            && (int) $assignment->asnProfile?->opd_id === (int) $user->asnProfile->opd_id;

        if (!$isAdmin && !$isOwner && !$isOpdJpt) {
            abort(403, 'Anda tidak memiliki izin untuk mencatat kunjungan pada sasaran ini.');
        }

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('visits', 'public');
        }

        $visit = Visit::create([
            'assignment_id' => $assignment->id,
            'visit_date' => $request->visit_date,
            'visit_type' => $request->visit_type,
            'general_condition' => $request->general_condition,
            'identified_problems' => $request->identified_problems,
            'action_taken' => $request->action_taken,
            'photo_path' => $photoPath,
        ]);

        AuditLogService::log('created', $visit, null, $visit->toArray());

        return redirect()->route('visits.index')->with('status', 'Log kunjungan pendampingan berhasil disimpan.');
    }
}
