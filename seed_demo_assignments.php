<?php

use App\Models\User;
use App\Models\AsnProfile;
use App\Models\Family;
use App\Models\Child;
use App\Models\PregnantMother;
use App\Models\Assignment;
use App\Models\AssignmentItem;
use App\Models\Visit;
use App\Models\EggDistribution;
use App\Models\ChecklistAssessment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "=== SEEDING REAL DEMO ASSIGNMENTS (BANDUNG RAYA) ===\n";

// 1. Merge OPD duplicates
DB::update("UPDATE asn_profiles SET opd_id = 1 WHERE opd_id = 12");
DB::update("UPDATE unit_kerjas SET opd_id = 1 WHERE opd_id = 12");
DB::update("UPDATE asn_profiles SET opd_id = 2 WHERE opd_id = 30");
DB::update("UPDATE unit_kerjas SET opd_id = 2 WHERE opd_id = 30");
DB::update("UPDATE asn_profiles SET opd_id = 3 WHERE opd_id = 8");
DB::update("UPDATE unit_kerjas SET opd_id = 3 WHERE opd_id = 8");
DB::delete("DELETE FROM opds WHERE id IN (12, 30, 8)");

echo "OPD duplicates merged.\n";

// 2. Find Dr. Raden Vini Adiani Dewi (JPT Kepala Dinas)
$viniProfile = AsnProfile::where('nip', '196811221998032002')->first();
if (!$viniProfile) {
    $viniUser = User::find(8);
    $viniProfile = $viniUser?->asnProfile;
}

if ($viniProfile) {
    echo "Processing Dr. Vini (NIP: {$viniProfile->nip})...\n";
    
    // Clear any previous assignments
    $oldAssignIds = Assignment::where('asn_profile_id', $viniProfile->id)->pluck('id');
    EggDistribution::whereIn('assignment_id', $oldAssignIds)->delete();
    Visit::whereIn('assignment_id', $oldAssignIds)->delete();
    ChecklistAssessment::whereIn('assignment_id', $oldAssignIds)->delete();
    AssignmentItem::whereIn('assignment_id', $oldAssignIds)->delete();
    Assignment::where('asn_profile_id', $viniProfile->id)->delete();

    // Pick 5 Balita Gizi Kurang and 5 Bumil KEK from Bandung Raya
    $balitas = Child::whereHas('member.family', fn($q) => $q->whereDoesntHave('activeAssignment'))
        ->with('member.family')
        ->take(5)
        ->get();

    $bumils = PregnantMother::whereHas('member.family', fn($q) => $q->whereDoesntHave('activeAssignment'))
        ->with('member.family')
        ->take(5)
        ->get();

    foreach ($balitas as $child) {
        $assign = Assignment::create([
            'asn_profile_id' => $viniProfile->id,
            'family_id' => $child->member->family_id,
            'start_date' => Carbon::now()->subMonths(1)->toDateString(),
            'status' => 'active',
            'validation_status' => 'valid',
            'notes' => 'Sasaran Balita Gizi Kurang Mandiri JPT',
            'assigned_by' => $viniProfile->user_id,
        ]);

        AssignmentItem::create([
            'assignment_id' => $assign->id,
            'target_type' => 'child',
            'child_id' => $child->id,
        ]);

        EggDistribution::create([
            'assignment_id' => $assign->id,
            'child_id' => $child->id,
            'distribution_date' => Carbon::now()->subDays(3)->toDateString(),
            'quantity_given' => 14,
            'is_consumed_reported' => 1,
            'delivery_method' => 'diantar_langsung',
            'notes' => 'Penyaluran 14 butir telur (mingguan)',
        ]);

        Visit::create([
            'assignment_id' => $assign->id,
            'visit_date' => Carbon::now()->subDays(5)->toDateString(),
            'visit_type' => 'home_visit',
            'general_condition' => 'Kondisi anak aktif, nafsu makan membaik.',
            'identified_problems' => 'Berat badan masih di bawah garis hijau.',
            'action_taken' => 'Pemberian edukasi gizi dan pemantauan konsumsi telur.',
        ]);

        ChecklistAssessment::create([
            'assignment_id' => $assign->id,
            'asn_profile_id' => $viniProfile->id,
            'target_type' => 'child',
            'target_id' => $child->id,
            'assessment_date' => Carbon::now()->subDays(4)->toDateString(),
            'answers' => json_encode(['bb' => '8.5', 'tb' => '75', 'telur_harian' => '2']),
            'rekapitulasi' => 'Pertumbuhan terpantau baik.',
            'temuan_utama' => 'Nafsu makan membaik setelah konsumsi telur teratur.',
            'tindak_lanjut' => 'Lanjutkan program 2 telur per hari.',
            'created_by' => $viniProfile->user_id,
        ]);
    }

    foreach ($bumils as $bumil) {
        $assign = Assignment::create([
            'asn_profile_id' => $viniProfile->id,
            'family_id' => $bumil->member->family_id,
            'start_date' => Carbon::now()->subMonths(1)->toDateString(),
            'status' => 'active',
            'validation_status' => 'valid',
            'notes' => 'Sasaran Bumil KEK Mandiri JPT',
            'assigned_by' => $viniProfile->user_id,
        ]);

        AssignmentItem::create([
            'assignment_id' => $assign->id,
            'target_type' => 'pregnant_mother',
            'pregnant_mother_id' => $bumil->id,
        ]);

        EggDistribution::create([
            'assignment_id' => $assign->id,
            'pregnant_mother_id' => $bumil->id,
            'distribution_date' => Carbon::now()->subDays(2)->toDateString(),
            'quantity_given' => 14,
            'is_consumed_reported' => 1,
            'delivery_method' => 'diantar_langsung',
            'notes' => 'Penyaluran 14 butir telur untuk Ibu Hamil KEK',
        ]);

        Visit::create([
            'assignment_id' => $assign->id,
            'visit_date' => Carbon::now()->subDays(4)->toDateString(),
            'visit_type' => 'home_visit',
            'general_condition' => 'Ibu sehat, LiLA masih 22.8 cm.',
            'identified_problems' => 'Kurang asupan protein hewani.',
            'action_taken' => 'Motivasi rutin konsumsi 2 butir telur/hari & tablet tambah darah.',
        ]);

        ChecklistAssessment::create([
            'assignment_id' => $assign->id,
            'asn_profile_id' => $viniProfile->id,
            'target_type' => 'pregnant_mother',
            'target_id' => $bumil->id,
            'assessment_date' => Carbon::now()->subDays(3)->toDateString(),
            'answers' => json_encode(['lila' => '23.0', 'hb' => '11.2', 'telur_harian' => '2']),
            'rekapitulasi' => 'Ibu mengalami kenaikan LiLA dari 22.5 menjadi 23.0 cm.',
            'temuan_utama' => 'Rutin konsumsi tablet Fe dan 2 butir telur.',
            'tindak_lanjut' => 'Pertahankan asupan gizi seimbang hingga persalinan.',
            'created_by' => $viniProfile->user_id,
        ]);
    }

    echo "Assigned 10 targets to Dr. Vini.\n";
}

// 3. Find Ani Kartini (NIP: 198010022006042015)
$aniProfile = AsnProfile::where('nip', '198010022006042015')->first();
if ($aniProfile) {
    echo "Processing Ani Kartini (NIP: {$aniProfile->nip})...\n";

    // Clear old
    $oldAssignIds = Assignment::where('asn_profile_id', $aniProfile->id)->pluck('id');
    EggDistribution::whereIn('assignment_id', $oldAssignIds)->delete();
    Visit::whereIn('assignment_id', $oldAssignIds)->delete();
    ChecklistAssessment::whereIn('assignment_id', $oldAssignIds)->delete();
    AssignmentItem::whereIn('assignment_id', $oldAssignIds)->delete();
    Assignment::where('asn_profile_id', $aniProfile->id)->delete();

    $child = Child::whereHas('member.family', fn($q) => $q->whereDoesntHave('activeAssignment'))
        ->with('member.family')
        ->first();

    if ($child) {
        $assign = Assignment::create([
            'asn_profile_id' => $aniProfile->id,
            'family_id' => $child->member->family_id,
            'start_date' => Carbon::now()->subMonths(1)->toDateString(),
            'status' => 'active',
            'validation_status' => 'valid',
            'notes' => 'Sasaran Dampingan Ani Kartini',
            'assigned_by' => $aniProfile->user_id,
        ]);

        AssignmentItem::create([
            'assignment_id' => $assign->id,
            'target_type' => 'child',
            'child_id' => $child->id,
        ]);

        EggDistribution::create([
            'assignment_id' => $assign->id,
            'child_id' => $child->id,
            'distribution_date' => Carbon::now()->subDays(1)->toDateString(),
            'quantity_given' => 14,
            'is_consumed_reported' => 1,
            'delivery_method' => 'diantar_langsung',
            'notes' => 'Penyaluran telur berkala',
        ]);

        Visit::create([
            'assignment_id' => $assign->id,
            'visit_date' => Carbon::now()->subDays(3)->toDateString(),
            'visit_type' => 'home_visit',
            'general_condition' => 'Anak ceria, nafsu makan baik.',
            'identified_problems' => 'Perlu monitoring berat badan berkala di posyandu.',
            'action_taken' => 'Mengingatkan ibu untuk rutin ke posyandu.',
        ]);

        ChecklistAssessment::create([
            'assignment_id' => $assign->id,
            'asn_profile_id' => $aniProfile->id,
            'target_type' => 'child',
            'target_id' => $child->id,
            'assessment_date' => Carbon::now()->subDays(2)->toDateString(),
            'answers' => json_encode(['bb' => '8.2', 'tb' => '74', 'telur_harian' => '2']),
            'rekapitulasi' => 'Pertumbuhan terpantau baik.',
            'temuan_utama' => 'Nafsu makan membaik setelah konsumsi telur teratur.',
            'tindak_lanjut' => 'Lanjutkan program 2 telur per hari.',
            'created_by' => $aniProfile->user_id,
        ]);

        echo "Assigned 1 target and screening to Ani Kartini.\n";
    }
}

echo "=== COMPLETED ===\n";
