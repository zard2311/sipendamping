<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\AsnProfile;
use App\Models\Opd;
use App\Models\Jabatan;
use App\Models\Village;
use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\PregnantMother;
use App\Models\Child;
use App\Models\Assignment;
use App\Models\AssignmentItem;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class TargetValidationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_target_validation_column_renders_on_asn_dashboard(): void
    {
        $opd = Opd::first();
        $jabatan = Jabatan::first();
        $village = Village::first();

        $uniq = uniqid();
        $user = User::factory()->create([
            'email' => "asn_val_{$uniq}@example.com",
            'role' => 'asn_pendamping',
            'is_active' => true,
        ]);

        $profile = AsnProfile::create([
            'user_id' => $user->id,
            'nip' => "1993{$uniq}",
            'name' => "ASN Validasi {$uniq}",
            'opd_id' => $opd->id,
            'jabatan_id' => $jabatan->id,
            'village_id' => $village->id,
            'domicile_address' => 'Jl. Cisitu No. 5',
        ]);

        $family = Family::create([
            'family_card_number' => '3201' . rand(10000000, 99999999),
            'head_of_family_name' => "Keluarga Val {$uniq}",
            'address' => 'Jl. Cisitu',
            'village_id' => $village->id,
            'economic_status' => 'desil_1',
            'is_poor_family' => true,
        ]);

        $member = FamilyMember::create([
            'family_id' => $family->id,
            'nik' => '3201' . rand(10000000, 99999999),
            'name' => "Balita Val {$uniq}",
            'relationship_status' => 'anak',
            'gender' => 'L',
            'birth_date' => now()->subMonths(18)->toDateString(),
        ]);

        $child = Child::create([
            'family_member_id' => $member->id,
            'birth_weight' => 2.5,
            'birth_length' => 47,
            'latest_underweight_status' => 'indikasi_underweight',
            'overall_risk_level' => 'high',
        ]);

        $assignment = Assignment::create([
            'asn_profile_id' => $profile->id,
            'family_id' => $family->id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addMonths(3)->toDateString(),
            'status' => 'active',
        ]);

        AssignmentItem::create([
            'assignment_id' => $assignment->id,
            'target_type' => 'child',
            'child_id' => $child->id,
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Validasi Sasaran');
        $response->assertSee('Belum Divalidasi');
        $response->assertSee('Validasi Data');
    }

    public function test_asn_can_validate_target_as_valid(): void
    {
        $opd = Opd::first();
        $jabatan = Jabatan::first();
        $village = Village::first();

        $uniq = uniqid();
        $user = User::factory()->create([
            'email' => "asn_val_ok_{$uniq}@example.com",
            'role' => 'asn_pendamping',
            'is_active' => true,
        ]);

        $profile = AsnProfile::create([
            'user_id' => $user->id,
            'nip' => "1992{$uniq}",
            'name' => "ASN Valid Ok {$uniq}",
            'opd_id' => $opd->id,
            'jabatan_id' => $jabatan->id,
            'village_id' => $village->id,
            'domicile_address' => 'Jl. Dipatiukur',
        ]);

        $family = Family::create([
            'family_card_number' => '3202' . rand(10000000, 99999999),
            'head_of_family_name' => "Keluarga Valid {$uniq}",
            'address' => 'Jl. Dipatiukur',
            'village_id' => $village->id,
            'economic_status' => 'desil_1',
            'is_poor_family' => true,
        ]);

        $assignment = Assignment::create([
            'asn_profile_id' => $profile->id,
            'family_id' => $family->id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addMonths(3)->toDateString(),
            'status' => 'active',
        ]);

        $response = $this->actingAs($user)->post(route('allocations.validate-target', $assignment->id), [
            'validation_status' => 'valid',
            'validation_notes' => 'Kondisi riil balita gizi kurang sangat tepat sasaran',
        ]);

        $response->assertSessionHas('status');
        $assignment->refresh();
        $this->assertEquals('valid', $assignment->validation_status);
        $this->assertEquals($user->id, $assignment->validated_by);
        $this->assertNotNull($assignment->validated_at);
        $this->assertEquals('valid', $family->fresh()->validation_status);
    }

    public function test_asn_can_mark_invalid_with_reason_and_auto_release(): void
    {
        $opd = Opd::first();
        $jabatan = Jabatan::first();
        $village = Village::first();

        $uniq = uniqid();
        $user = User::factory()->create([
            'email' => "asn_val_inv_{$uniq}@example.com",
            'role' => 'asn_pendamping',
            'is_active' => true,
        ]);

        $profile = AsnProfile::create([
            'user_id' => $user->id,
            'nip' => "1991{$uniq}",
            'name' => "ASN Valid Invalid {$uniq}",
            'opd_id' => $opd->id,
            'jabatan_id' => $jabatan->id,
            'village_id' => $village->id,
            'domicile_address' => 'Jl. Dago',
        ]);

        $family = Family::create([
            'family_card_number' => '3203' . rand(10000000, 99999999),
            'head_of_family_name' => "Keluarga Melahirkan {$uniq}",
            'address' => 'Jl. Dago',
            'village_id' => $village->id,
            'economic_status' => 'desil_1',
            'is_poor_family' => true,
        ]);

        $member = FamilyMember::create([
            'family_id' => $family->id,
            'nik' => '3203' . rand(10000000, 99999999),
            'name' => "Ibu Melahirkan {$uniq}",
            'relationship_status' => 'ibu',
            'gender' => 'P',
            'birth_date' => now()->subYears(28)->toDateString(),
        ]);

        $pregnantMother = PregnantMother::create([
            'family_member_id' => $member->id,
            'hpht' => now()->subMonths(9)->toDateString(),
            'hpl' => now()->subDays(5)->toDateString(),
            'is_kek_indicator' => true,
            'status' => 'pregnant',
        ]);

        $assignment = Assignment::create([
            'asn_profile_id' => $profile->id,
            'family_id' => $family->id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addMonths(3)->toDateString(),
            'status' => 'active',
        ]);

        AssignmentItem::create([
            'assignment_id' => $assignment->id,
            'target_type' => 'pregnant_mother',
            'pregnant_mother_id' => $pregnantMother->id,
        ]);

        // Submit invalid: ibu sudah melahirkan & release
        $response = $this->actingAs($user)->post(route('allocations.validate-target', $assignment->id), [
            'validation_status' => 'invalid',
            'validation_reason' => 'ibu_sudah_melahirkan',
            'validation_notes' => 'Ibu sudah melahirkan bayi pada minggu lalu',
            'action_after_invalid' => 'release',
        ]);

        $response->assertRedirect(route('allocations.index', ['tab' => 'mandiri']));
        
        $assignment->refresh();
        $this->assertEquals('invalid', $assignment->validation_status);
        $this->assertEquals('ibu_sudah_melahirkan', $assignment->validation_reason);
        $this->assertEquals('released', $assignment->status);
        $this->assertEquals('delivered', $pregnantMother->fresh()->status);
        $this->assertEquals('invalid', $family->fresh()->validation_status);
    }
}
