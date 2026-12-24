<?php

namespace Tests\Feature;

use App\Models\AsnProfile;
use App\Models\Assignment;
use App\Models\AssignmentItem;
use App\Models\Child;
use App\Models\District;
use App\Models\EggDistribution;
use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\Jabatan;
use App\Models\Opd;
use App\Models\SubDistrict;
use App\Models\User;
use App\Models\Village;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EditEggDistributionTest extends TestCase
{
    use RefreshDatabase;

    protected User $ownerAsn;
    protected User $otherAsn;
    protected User $superAdmin;
    protected EggDistribution $eggDistribution;

    protected function setUp(): void
    {
        parent::setUp();

        $jabatan = Jabatan::create(['code' => 'JF_MUDA', 'name' => 'JF Ahli Muda', 'default_quota' => 1]);
        $opd = Opd::create(['code' => 'DINKES', 'name' => 'Dinas Kesehatan Provinsi Jawa Barat']);
        $district = District::create(['code' => '3273', 'name' => 'Kota Bandung']);
        $subDistrict = SubDistrict::create(['district_id' => $district->id, 'code' => '327301', 'name' => 'Coblong']);
        $village = Village::create(['sub_district_id' => $subDistrict->id, 'code' => '3273011001', 'name' => 'Dago']);

        $this->superAdmin = User::factory()->create([
            'name' => 'Super Admin',
            'email' => 'superadmin@sipendamping.id',
            'role' => 'super_admin',
            'is_active' => true,
            'password_changed_at' => now(),
        ]);

        $this->ownerAsn = User::factory()->create([
            'name' => 'ASN Pemilik',
            'email' => 'asn.owner@jabarprov.go.id',
            'role' => 'asn_pendamping',
            'is_active' => true,
            'password_changed_at' => now(),
        ]);
        $ownerProfile = AsnProfile::create([
            'user_id' => $this->ownerAsn->id,
            'nip' => '198501012010011011',
            'name' => 'ASN Pemilik',
            'jabatan_id' => $jabatan->id,
            'opd_id' => $opd->id,
            'quota_target' => 1,
            'status_asn' => 'pns',
        ]);

        $this->otherAsn = User::factory()->create([
            'name' => 'ASN Lain',
            'email' => 'asn.other@jabarprov.go.id',
            'role' => 'asn_pendamping',
            'is_active' => true,
            'password_changed_at' => now(),
        ]);
        AsnProfile::create([
            'user_id' => $this->otherAsn->id,
            'nip' => '198501012010011022',
            'name' => 'ASN Lain',
            'jabatan_id' => $jabatan->id,
            'opd_id' => $opd->id,
            'quota_target' => 1,
            'status_asn' => 'pns',
        ]);

        $family = Family::create([
            'family_card_number' => '3273010101010077',
            'head_of_family_name' => 'Keluarga Contoh',
            'address' => 'Jl. Dago No. 7',
            'village_id' => $village->id,
            'economic_status' => 'desil_1',
            'is_poor_family' => true,
            'bpjs_status' => 'pbi_apbn',
        ]);

        $member = FamilyMember::create([
            'family_id' => $family->id,
            'nik' => '3273010101240077',
            'name' => 'Balita Contoh',
            'relationship_status' => 'anak',
            'gender' => 'L',
            'birth_date' => now()->subMonths(20)->toDateString(),
        ]);

        $child = Child::create([
            'family_member_id' => $member->id,
            'birth_weight' => 2.9,
            'birth_length' => 48.0,
            'latest_underweight_status' => 'indikasi_underweight',
            'latest_stunting_status' => 'normal',
            'overall_risk_level' => 'high',
        ]);

        $assignment = Assignment::create([
            'asn_profile_id' => $ownerProfile->id,
            'family_id' => $family->id,
            'start_date' => now()->startOfMonth()->toDateString(),
            'end_date' => now()->addDays(56)->toDateString(),
            'status' => 'active',
        ]);

        AssignmentItem::create([
            'assignment_id' => $assignment->id,
            'target_type' => 'child',
            'child_id' => $child->id,
        ]);

        $this->eggDistribution = EggDistribution::create([
            'assignment_id' => $assignment->id,
            'child_id' => $child->id,
            'distribution_date' => now()->toDateString(),
            'quantity_given' => 30,
            'delivery_method' => 'diantar_langsung',
            'notes' => 'Salah input 30 butir',
        ]);
    }

    public function test_owner_asn_can_edit_egg_distribution_quantity_and_details(): void
    {
        Storage::fake('public');

        $this->actingAs($this->ownerAsn)
            ->get(route('eggs.index'))
            ->assertStatus(200)
            ->assertSee('btn-edit-telur')
            ->assertSee('Edit Catatan Distribusi Telur');

        $newPhoto = UploadedFile::fake()->image('bukti_baru.jpg', 400, 300);

        $response = $this->actingAs($this->ownerAsn)
            ->put(route('eggs.update', $this->eggDistribution->id), [
                'distribution_date' => now()->subDay()->toDateString(),
                'quantity_given' => 15,
                'delivery_method' => 'melalui_kader',
                'notes' => 'Koreksi menjadi 15 butir',
                'proof_photo' => $newPhoto,
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('status');

        $this->eggDistribution->refresh();
        $this->assertSame(15, (int) $this->eggDistribution->quantity_given);
        $this->assertSame('melalui_kader', $this->eggDistribution->delivery_method);
        $this->assertSame('Koreksi menjadi 15 butir', $this->eggDistribution->notes);
        $this->assertNotNull($this->eggDistribution->proof_photo_path);
        Storage::disk('public')->assertExists($this->eggDistribution->proof_photo_path);
    }

    public function test_super_admin_can_edit_and_other_asn_is_forbidden(): void
    {
        $this->actingAs($this->otherAsn)
            ->put(route('eggs.update', $this->eggDistribution->id), [
                'distribution_date' => now()->toDateString(),
                'quantity_given' => 10,
                'delivery_method' => 'diantar_langsung',
            ])
            ->assertStatus(403);

        $this->eggDistribution->refresh();
        $this->assertSame(30, (int) $this->eggDistribution->quantity_given);

        $this->actingAs($this->superAdmin)
            ->put(route('eggs.update', $this->eggDistribution->id), [
                'distribution_date' => now()->toDateString(),
                'quantity_given' => 14,
                'delivery_method' => 'diantar_langsung',
                'notes' => 'Dikoreksi oleh Super Admin',
            ])
            ->assertRedirect();

        $this->eggDistribution->refresh();
        $this->assertSame(14, (int) $this->eggDistribution->quantity_given);
    }

    public function test_eggs_form_dropdown_lists_both_balita_and_bumil_kek_and_saves_bumil_egg_distribution(): void
    {
        $ownerProfile = $this->ownerAsn->asnProfile;
        $village = Village::first();

        $bumilFamily = Family::create([
            'family_card_number' => '3273010101010089',
            'head_of_family_name' => 'Suami Bumil Contoh',
            'address' => 'Jl. Dago No. 89',
            'village_id' => $village->id,
            'economic_status' => 'desil_1',
            'is_poor_family' => true,
            'bpjs_status' => 'pbi_apbn',
        ]);

        $bumilMember = FamilyMember::create([
            'family_id' => $bumilFamily->id,
            'nik' => '3273015203960089',
            'name' => 'Ibu Hamil Contoh',
            'relationship_status' => 'ibu',
            'gender' => 'P',
            'birth_date' => '1996-03-12',
        ]);

        $bumil = \App\Models\PregnantMother::create([
            'family_member_id' => $bumilMember->id,
            'gestational_age_weeks_init' => 16,
            'initial_lila' => 21.5,
            'initial_hb' => 10.5,
            'is_kek_indicator' => true,
            'is_anemia_indicator' => true,
            'hpht' => now()->subWeeks(16)->toDateString(),
            'hpl' => now()->addWeeks(24)->toDateString(),
        ]);

        $bumilAssign = Assignment::create([
            'asn_profile_id' => $ownerProfile->id,
            'family_id' => $bumilFamily->id,
            'start_date' => now()->startOfMonth()->toDateString(),
            'end_date' => now()->addDays(90)->toDateString(),
            'status' => 'active',
        ]);

        AssignmentItem::create([
            'assignment_id' => $bumilAssign->id,
            'target_type' => 'pregnant_mother',
            'pregnant_mother_id' => $bumil->id,
        ]);

        // Dropdown di /telur harus menampilkan Balita DAN Ibu Hamil KEK
        $this->actingAs($this->ownerAsn)
            ->get(route('eggs.index'))
            ->assertStatus(200)
            ->assertSee('Balita Contoh')
            ->assertSee('Ibu Hamil Contoh')
            ->assertSee('bumil_' . $bumil->id);

        // Simpan distribusi telur untuk Ibu Hamil KEK
        $this->actingAs($this->ownerAsn)
            ->post(route('eggs.store'), [
                'assignment_id' => $bumilAssign->id,
                'pregnant_mother_id' => $bumil->id,
                'distribution_date' => now()->toDateString(),
                'quantity_given' => 14,
                'delivery_method' => 'diantar_langsung',
                'notes' => 'Telur rutin Bumil KEK',
            ])
            ->assertRedirect(route('eggs.index'));

        $this->assertDatabaseHas('egg_distributions', [
            'assignment_id' => $bumilAssign->id,
            'pregnant_mother_id' => $bumil->id,
            'quantity_given' => 14,
        ]);
    }
}
