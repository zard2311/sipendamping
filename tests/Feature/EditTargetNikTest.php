<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\District;
use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\PregnantMother;
use App\Models\SubDistrict;
use App\Models\User;
use App\Models\Village;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EditTargetNikTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected Family $family;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::factory()->create([
            'name' => 'Super Admin',
            'email' => 'superadmin@sipendamping.id',
            'role' => 'super_admin',
            'is_active' => true,
            'password_changed_at' => now(),
        ]);

        $district = District::create(['code' => '3273', 'name' => 'Kota Bandung']);
        $subDistrict = SubDistrict::create(['district_id' => $district->id, 'code' => '327301', 'name' => 'Coblong']);
        $village = Village::create(['sub_district_id' => $subDistrict->id, 'code' => '3273011001', 'name' => 'Dago']);

        $this->family = Family::create([
            'family_card_number' => '3273010101010011',
            'head_of_family_name' => 'Ayah Contoh',
            'address' => 'Jl. Dago No. 10',
            'village_id' => $village->id,
            'economic_status' => 'desil_1',
            'is_poor_family' => true,
            'bpjs_status' => 'pbi_apbn',
        ]);
    }

    public function test_admin_can_replace_dummy_nik_with_real_nik_on_balita_and_bumil(): void
    {
        $childMember = FamilyMember::create([
            'family_id' => $this->family->id,
            'nik' => 'DMY-BALITA-001',
            'name' => 'Balita Dummy',
            'relationship_status' => 'anak',
            'gender' => 'L',
            'birth_date' => '2024-05-10',
        ]);
        $child = Child::create([
            'family_member_id' => $childMember->id,
            'birth_weight' => 2.9,
            'birth_length' => 48.0,
            'latest_underweight_status' => 'indikasi_underweight',
            'latest_stunting_status' => 'normal',
            'overall_risk_level' => 'medium',
        ]);

        // Juga buat record soft-deleted dengan NIK asli yang sama untuk menguji pembebasan unique index
        $trashedMember = FamilyMember::create([
            'family_id' => $this->family->id,
            'nik' => '3273011005240001',
            'name' => 'Data Terhapus',
            'relationship_status' => 'anak',
            'gender' => 'L',
            'birth_date' => '2024-05-10',
        ]);
        $trashedMember->delete();

        $response = $this->actingAs($this->superAdmin)->put(route('targets.children.update', $child->id), [
            'name' => 'Balita Dummy',
            'nik' => '3273011005240001',
            'gender' => 'L',
            'birth_date' => '2024-05-10',
            'head_of_family_name' => 'Ayah Contoh',
            'address' => 'Jl. Dago No. 10',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status');

        $childMember->refresh();
        $this->assertSame('3273011005240001', $childMember->nik);

        // Uji juga untuk Ibu Hamil KEK
        $bumilMember = FamilyMember::create([
            'family_id' => $this->family->id,
            'nik' => 'DMY-BUMIL-002',
            'name' => 'Ibu Dummy',
            'relationship_status' => 'ibu',
            'gender' => 'P',
            'birth_date' => '1996-03-12',
        ]);
        $bumil = PregnantMother::create([
            'family_member_id' => $bumilMember->id,
            'gestational_age_weeks_init' => 16,
            'initial_lila' => 21.5,
            'initial_hb' => 10.8,
            'is_kek_indicator' => true,
            'is_anemia_indicator' => true,
            'hpht' => now()->subWeeks(16)->toDateString(),
            'hpl' => now()->addWeeks(24)->toDateString(),
        ]);

        $bumilResp = $this->actingAs($this->superAdmin)->put(route('targets.bumil.update', $bumil->id), [
            'name' => 'Ibu Dummy',
            'nik' => '3273015203960002',
            'head_of_family_name' => 'Ayah Contoh',
            'address' => 'Jl. Dago No. 10',
        ]);

        $bumilResp->assertRedirect();
        $bumilResp->assertSessionHas('status');

        $bumilMember->refresh();
        $this->assertSame('3273015203960002', $bumilMember->nik);
    }

    public function test_duplicate_active_nik_shows_clear_error_instead_of_silent_skip(): void
    {
        FamilyMember::create([
            'family_id' => $this->family->id,
            'nik' => '3273011005249999',
            'name' => 'Balita Aktif Lain',
            'relationship_status' => 'anak',
            'gender' => 'L',
            'birth_date' => '2024-05-10',
        ]);

        $childMember = FamilyMember::create([
            'family_id' => $this->family->id,
            'nik' => 'DMY-BALITA-003',
            'name' => 'Balita Edit',
            'relationship_status' => 'anak',
            'gender' => 'L',
            'birth_date' => '2024-05-10',
        ]);
        $child = Child::create([
            'family_member_id' => $childMember->id,
            'birth_weight' => 2.9,
            'birth_length' => 48.0,
            'latest_underweight_status' => 'indikasi_underweight',
            'latest_stunting_status' => 'normal',
            'overall_risk_level' => 'medium',
        ]);

        $response = $this->actingAs($this->superAdmin)->put(route('targets.children.update', $child->id), [
            'name' => 'Balita Edit',
            'nik' => '3273011005249999',
            'gender' => 'L',
            'birth_date' => '2024-05-10',
            'head_of_family_name' => 'Ayah Contoh',
            'address' => 'Jl. Dago No. 10',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');

        $childMember->refresh();
        $this->assertSame('DMY-BALITA-003', $childMember->nik);
    }
}
