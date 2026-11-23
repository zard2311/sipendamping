<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\Child;
use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\District;
use App\Models\SubDistrict;
use App\Models\Village;
use App\Models\AsnProfile;
use App\Models\Assignment;
use App\Models\AssignmentItem;

class ChildAgeDetectionAndExclusionTest extends TestCase
{
    protected $admin;
    protected $district;
    protected $subDistrict;
    protected $village;
    protected $createdFamilies = [];
    protected $createdAsns = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin_program',
            'email' => 'admin_test_' . uniqid() . '@jabarprov.go.id',
        ]);

        $this->district = District::first();
        $this->subDistrict = SubDistrict::where('district_id', $this->district->id)->first();
        $this->village = Village::where('sub_district_id', $this->subDistrict->id)->first();
    }

    protected function tearDown(): void
    {
        foreach ($this->createdFamilies as $fam) {
            foreach ($fam->members as $m) {
                if ($m->child) $m->child->forceDelete();
                $m->forceDelete();
            }
            $fam->forceDelete();
        }

        foreach ($this->createdAsns as $asn) {
            $user = $asn->user;
            $asn->forceDelete();
            if ($user) $user->forceDelete();
        }

        if ($this->admin) {
            $this->admin->forceDelete();
        }
        parent::tearDown();
    }

    private function createFamilyWithChild(string $birthDate, string $childStatus = 'active'): array
    {
        $family = Family::create([
            'village_id' => $this->village->id,
            'family_card_number' => 'KK_' . uniqid(),
            'head_of_family_name' => 'Kepala Keluarga Test ' . uniqid(),
            'address' => 'Jl. Dago No. ' . rand(1, 100),
            'latitude' => -6.8850,
            'longitude' => 107.6130,
            'economic_status' => 'desil_1',
            'validation_status' => 'valid',
        ]);
        $this->createdFamilies[] = $family;

        $member = FamilyMember::create([
            'family_id' => $family->id,
            'nik' => '3273' . rand(100000000000, 999999999999),
            'name' => 'Anak Test ' . uniqid(),
            'gender' => 'L',
            'birth_date' => $birthDate,
            'relationship_status' => 'anak',
        ]);

        $child = Child::create([
            'family_member_id' => $member->id,
            'birth_weight' => 3.1,
            'birth_length' => 49.0,
            'status' => $childStatus,
            'latest_underweight_status' => 'Gizi Kurang',
        ]);

        return [$family, $member, $child];
    }

    public function test_detection_counts_children_over_five_years_correctly()
    {
        // 1 anak usia 2 tahun (24 bulan)
        $this->createFamilyWithChild(now()->subYears(2)->toDateString());

        // 1 anak usia 5 tahun 2 bulan (62 bulan)
        $this->createFamilyWithChild(now()->subYears(5)->subMonths(2)->toDateString());

        // 1 anak usia 5 tahun pas (60 bulan)
        $this->createFamilyWithChild(now()->subYears(5)->toDateString());

        $response = $this->actingAs($this->admin)->get(route('targets.index', ['tab' => 'gizi_kurang']));

        $response->assertStatus(200);
        $response->assertSee('Deteksi Usia: Ditemukan');
        $response->assertSee('Lewat 5 Thn');
    }

    public function test_single_child_can_be_excluded_from_target()
    {
        [$family, $member, $child] = $this->createFamilyWithChild(now()->subYears(5)->subMonths(1)->toDateString());

        $this->assertEquals('active', $child->status);

        $response = $this->actingAs($this->admin)->post(route('targets.children.exclude', $child->id), [
            'reason' => 'Telah melewati batas usia balita 5 tahun (≥ 60 bulan)',
            'notes' => 'Dikeluarkan pada audit berkala sasaran balita.',
        ]);

        $response->assertSessionHas('status');

        $child->refresh();
        $this->assertEquals('over_5_years', $child->status);
        $this->assertEquals('Telah melewati batas usia balita 5 tahun (≥ 60 bulan)', $child->exclusion_reason);
        $this->assertNotNull($child->excluded_at);
        $this->assertEquals($this->admin->id, $child->excluded_by);

        // Keluarga seharusnya ditandai invalid jika tidak memiliki sasaran aktif lainnya
        $family->refresh();
        $this->assertEquals('invalid', $family->validation_status);
    }

    public function test_excluded_child_can_be_restored_to_active()
    {
        [$family, $member, $child] = $this->createFamilyWithChild(now()->subYears(3)->toDateString(), 'excluded');
        $child->update([
            'exclusion_reason' => 'Pindah Domisili ke Luar Daerah',
            'excluded_at' => now(),
            'excluded_by' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin)->post(route('targets.children.restore', $child->id));

        $response->assertSessionHas('status');

        $child->refresh();
        $this->assertEquals('active', $child->status);
        $this->assertNull($child->exclusion_reason);
        $this->assertNull($child->excluded_at);
        $this->assertNull($child->excluded_by);
    }

    public function test_bulk_exclude_over_age_children()
    {
        // Buat 3 balita lewat 5 tahun
        [$fam1, $mem1, $child1] = $this->createFamilyWithChild(now()->subYears(5)->subMonths(1)->toDateString());
        [$fam2, $mem2, $child2] = $this->createFamilyWithChild(now()->subYears(5)->subMonths(3)->toDateString());
        [$fam3, $mem3, $child3] = $this->createFamilyWithChild(now()->subMonths(61)->toDateString());

        // Buat 1 balita normal (3 tahun)
        [$fam4, $mem4, $childNormal] = $this->createFamilyWithChild(now()->subYears(3)->toDateString());

        $response = $this->actingAs($this->admin)->post(route('targets.children.bulk-exclude-over-age'));

        $response->assertSessionHas('status');

        $child1->refresh();
        $child2->refresh();
        $child3->refresh();
        $childNormal->refresh();

        $this->assertEquals('over_5_years', $child1->status);
        $this->assertEquals('over_5_years', $child2->status);
        $this->assertEquals('over_5_years', $child3->status);
        $this->assertEquals('active', $childNormal->status);
    }

    public function test_excluded_child_cannot_be_selected_by_asn()
    {
        [$family, $member, $child] = $this->createFamilyWithChild(now()->subYears(5)->subMonths(2)->toDateString(), 'over_5_years');
        $child->update([
            'exclusion_reason' => 'Telah melewati batas usia balita 5 tahun (≥ 60 bulan)',
        ]);

        $asn = AsnProfile::with('user')->first();
        $asnUser = $asn->user;

        $response = $this->actingAs($asnUser)->post(route('allocations.manual-assign'), [
            'asn_profile_id' => $asn->id,
            'family_id' => $family->id,
            'target_type' => 'child',
            'target_id' => $child->id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addMonths(3)->toDateString(),
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('assignments', [
            'family_id' => $family->id,
            'status' => 'active',
        ]);
    }
}
