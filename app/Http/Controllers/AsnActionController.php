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
        $request->validate([
            'assignment_id' => 'required|exists:assignments,id',
            'visit_date' => 'required|date',
            'visit_type' => 'required|in:home_visit,health_facility,online,admin_check',
            'general_condition' => 'required|string',
            'identified_problems' => 'nullable|string',
            'action_taken' => 'nullable|string',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('visits', 'public');
        }

        $visit = Visit::create([
            'assignment_id' => $request->assignment_id,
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
        $request->validate([
            'assignment_id' => 'required|exists:assignments,id',
            'child_id' => 'nullable|exists:children,id',
            'pregnant_mother_id' => 'nullable|exists:pregnant_mothers,id',
            'distribution_date' => 'required|date',
            'quantity_given' => 'required|integer|min:1',
            'delivery_method' => 'nullable|in:diantar_langsung,melalui_kader,kemitraan_umkm',
            'is_consumed_reported' => 'nullable|boolean',
            'proof_photo' => 'nullable|image|max:3072',
            'notes' => 'nullable|string',
        ]);

        $childId = $request->child_id;
        $pregnantMotherId = $request->pregnant_mother_id;

        // Auto-resolve target jika belum terisi dari dropdown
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

        return back()->with('status', 'Catatan penyerahan ' . $request->quantity_given . ' butir telur berhasil disimpan.');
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

        $child = Child::with('member')->findOrFail($request->child_id);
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

        $assignment = Assignment::with('items')->findOrFail($request->assignment_id);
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
