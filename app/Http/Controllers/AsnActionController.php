<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Assignment;
use App\Models\AssignmentItem;
use App\Models\Visit;
use App\Models\EggDistribution;
use App\Models\ChildMeasurement;
use App\Models\DangerSign;
use App\Models\DangerSignCatalog;
use App\Models\Alert;
use App\Models\Child;
use App\Models\PregnantMother;
use App\Services\AuditLogService;
use Carbon\Carbon;

class AsnActionController extends Controller
{
    /**
     * 1. Simpan Kunjungan Rumah
     */
    public function storeVisit(Request $request)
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
        $assignment = Assignment::findOrFail($request->assignment_id);
        $isAdmin = $user->isSuperAdmin() || $user->isAdminProgram();
        $isOwner = $user->asnProfile && (int) $assignment->asn_profile_id === (int) $user->asnProfile->id;
        if (!$isAdmin && !$isOwner) {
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

        return back()->with('status', 'Log kunjungan pendampingan berhasil disimpan.');
    }

    /**
     * 2. Simpan Pembagian Telur
     */
    public function storeEggDistribution(Request $request)
    {
        $maxUpload = ini_get('upload_max_filesize') ?: '2M';
        $validated = $request->validate([
            'assignment_id' => 'required|exists:assignments,id',
            'child_id' => 'nullable|exists:children,id',
            'pregnant_mother_id' => 'nullable|exists:pregnant_mothers,id',
            'distribution_date' => 'required|date',
            'quantity_given' => 'required|integer|min:1|max:500',
            'delivery_method' => 'nullable|in:diantar_langsung,melalui_kader,kemitraan_umkm',
            'is_consumed_reported' => 'nullable|boolean',
            'proof_photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'notes' => 'nullable|string|max:1000',
        ], [
            'assignment_id.required' => 'Sasaran penerima telur wajib dipilih.',
            'assignment_id.exists' => 'Data penugasan sasaran tidak ditemukan.',
            'distribution_date.required' => 'Tanggal distribusi wajib diisi.',
            'distribution_date.date' => 'Format tanggal distribusi tidak valid.',
            'quantity_given.required' => 'Jumlah butir telur wajib diisi.',
            'quantity_given.integer' => 'Jumlah butir telur harus berupa angka bulat.',
            'quantity_given.min' => 'Jumlah butir telur minimal 1 butir.',
            'quantity_given.max' => 'Jumlah butir telur maksimal 500 butir per pencatatan.',
            'delivery_method.in' => 'Metode pengiriman telur tidak valid.',
            'proof_photo.uploaded' => "Foto bukti gagal diunggah (kemungkinan ukuran file melebihi batas upload server {$maxUpload} atau koneksi terputus). Silakan gunakan foto JPG/PNG/WebP yang lebih kecil.",
            'proof_photo.image' => 'Bukti foto harus berupa file gambar.',
            'proof_photo.mimes' => 'Format bukti foto harus JPG, JPEG, PNG, atau WebP.',
            'proof_photo.max' => 'Ukuran bukti foto maksimal 5 MB.',
            'notes.max' => 'Catatan maksimal 1000 karakter.',
        ]);

        $user = Auth::user();
        $assignment = Assignment::with('items')->findOrFail($validated['assignment_id']);

        $isAdmin = $user->isSuperAdmin() || $user->isAdminProgram();
        $isOwner = $user->asnProfile && (int) $assignment->asn_profile_id === (int) $user->asnProfile->id;

        if (!$isAdmin && !$isOwner) {
            abort(403, 'Anda tidak memiliki izin untuk mencatat distribusi telur pada sasaran ini.');
        }

        $childId = $validated['child_id'] ?? null;
        $pregnantMotherId = $validated['pregnant_mother_id'] ?? null;

        // Pastikan assignment_id sinkron dengan target (jika assignment_id non-aktif atau berbeda dari child/bumil)
        if ($childId || $pregnantMotherId) {
            $matchesChild = $childId && $assignment->items->contains('child_id', (int) $childId);
            $matchesBumil = $pregnantMotherId && $assignment->items->contains('pregnant_mother_id', (int) $pregnantMotherId);
            if ($assignment->status !== 'active' || (!$matchesChild && !$matchesBumil)) {
                $candidate = Assignment::where('asn_profile_id', $assignment->asn_profile_id)
                    ->where('status', 'active')
                    ->whereHas('items', function ($q) use ($childId, $pregnantMotherId) {
                        if ($childId) {
                            $q->where('child_id', (int) $childId);
                        } else {
                            $q->where('pregnant_mother_id', (int) $pregnantMotherId);
                        }
                    })
                    ->latest('id')
                    ->with('items')
                    ->first();
                if ($candidate) {
                    $assignment = $candidate;
                }
            }
        }

        // Auto-resolve target jika belum terisi dari dropdown
        if (!$childId && !$pregnantMotherId) {
            $childItem = $assignment->items->firstWhere('target_type', 'child');
            $bumilItem = $assignment->items->firstWhere('target_type', 'pregnant_mother');
            if ($childItem) {
                $childId = $childItem->child_id;
            } elseif ($bumilItem) {
                $pregnantMotherId = $bumilItem->pregnant_mother_id;
            }
        }

        $photoPath = null;
        if ($request->hasFile('proof_photo')) {
            $photoPath = $request->file('proof_photo')->store('eggs', 'public');
        }

        $egg = EggDistribution::create([
            'assignment_id' => $assignment->id,
            'child_id' => $childId,
            'pregnant_mother_id' => $pregnantMotherId,
            'distribution_date' => $validated['distribution_date'],
            'quantity_given' => $validated['quantity_given'],
            'delivery_method' => $request->input('delivery_method') ?: 'diantar_langsung',
            'is_consumed_reported' => $request->has('is_consumed_reported') ? $request->boolean('is_consumed_reported') : true,
            'proof_photo_path' => $photoPath,
            'notes' => $validated['notes'] ?? null,
        ]);

        AuditLogService::log('created', $egg, null, $egg->toArray());

        return back()->with('status', 'Catatan penyerahan ' . $validated['quantity_given'] . ' butir telur berhasil disimpan.');
    }

    /**
     * 3. Simpan Pengukuran KMS Balita
     */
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

        // Klasifikasi Indikasi Non-Medis (Z-Score approximation standar Kemenkes)
        $stuntingIndication = false;
        $wastingIndication = false;
        
        // Contoh threshold aproksimasi usia 1-2 tahun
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

        // Update status terkini di tabel anak
        $child->update([
            'latest_stunting_status' => $stuntingIndication ? 'indikasi_stunting' : 'normal',
            'latest_wasting_status' => $wastingIndication ? 'indikasi_wasting' : 'normal',
            'overall_risk_level' => ($stuntingIndication || $wastingIndication) ? 'high' : 'low',
        ]);

        AuditLogService::log('created', $measurement, null, $measurement->toArray());

        return back()->with('status', 'Data pengukuran KMS Balita berhasil disimpan dan dihitung otomatis.');
    }

    /**
     * 4. Lapor Tanda Bahaya Darurat (Generate Instant Red Alert)
     */
    public function storeDangerSign(Request $request)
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

        // Buat ALERT MERAH Otomatis untuk Petugas Kesehatan & Pimpinan
        Alert::create([
            'assignment_id' => $assignment->id,
            'alert_type' => 'danger_sign_critical',
            'severity' => 'red',
            'title' => 'KEGAWATAN DARURAT: ' . $catalog->sign_name,
            'message' => 'Laporan dari ASN ' . Auth::user()->name . ': ' . $request->notes . ' | Petunjuk Tindakan: ' . $catalog->guidance_action,
            'is_resolved' => false,
        ]);

        AuditLogService::log('created', $danger, null, $danger->toArray());

        return back()->with('error', '🔴 TANDA BAHAYA TERLAPOR: Sistem telah mengirimkan Alert Merah ke Petugas Kesehatan & Pimpinan! Segera ikuti petunjuk tindakan: ' . $catalog->guidance_action);
    }
}
