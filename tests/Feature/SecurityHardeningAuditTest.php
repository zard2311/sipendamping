<?php

namespace Tests\Feature;

use App\Models\AsnProfile;
use App\Models\Assignment;
use App\Models\AssignmentItem;
use App\Models\ChecklistAssessment;
use App\Models\Child;
use App\Models\DangerSignCatalog;
use App\Models\District;
use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\Jabatan;
use App\Models\Opd;
use App\Models\SubDistrict;
use App\Models\User;
use App\Models\Village;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class SecurityHardeningAuditTest extends TestCase
{
    use RefreshDatabase;

    protected User $asnA;
    protected User $asnB;
    protected User $puskesmasUser;
    protected User $admin;
    protected Assignment $assignmentA;
    protected Child $childA;
    protected ChecklistAssessment $checklistA;
    protected DangerSignCatalog $dangerCatalog;

    protected function setUp(): void
    {
        parent::setUp();

        $jabatan = Jabatan::create(['code' => 'JF_MUDA', 'name' => 'JF Ahli Muda', 'default_quota' => 1]);
        $opdA = Opd::create(['code' => 'OPD_A', 'name' => 'Dinas A']);
        $opdB = Opd::create(['code' => 'OPD_B', 'name' => 'Dinas B']);
        $district = District::create(['code' => '3273', 'name' => 'Kota Bandung']);
        $sub = SubDistrict::create(['district_id' => $district->id, 'code' => '327301', 'name' => 'Coblong']);
        $village = Village::create(['sub_district_id' => $sub->id, 'code' => '3273011001', 'name' => 'Dago']);

        $this->admin = User::factory()->create(['role' => 'super_admin', 'is_active' => true]);

        $this->asnA = User::factory()->create(['role' => 'asn_pendamping', 'is_active' => true]);
        $profileA = AsnProfile::create([
            'user_id' => $this->asnA->id,
            'nip' => '198001012010011001',
            'name' => 'ASN A',
            'jabatan_id' => $jabatan->id,
            'opd_id' => $opdA->id,
            'quota_target' => 1,
            'status_asn' => 'pns',
        ]);

        $this->asnB = User::factory()->create(['role' => 'asn_pendamping', 'is_active' => true]);
        AsnProfile::create([
            'user_id' => $this->asnB->id,
            'nip' => '198001012010011002',
            'name' => 'ASN B',
            'jabatan_id' => $jabatan->id,
            'opd_id' => $opdB->id,
            'quota_target' => 1,
            'status_asn' => 'pns',
        ]);

        $this->puskesmasUser = User::factory()->create([
            'role' => 'puskesmas',
            'puskesmas_name' => 'Puskesmas Lain',
            'district_id' => $district->id,
            'sub_district_id' => $sub->id,
            'is_active' => true,
        ]);

        $family = Family::create([
            'family_card_number' => '3273010101010101',
            'head_of_family_name' => 'KK Uji Keamanan',
            'address' => 'Jl. Dago No. 1 (Pusk: Dago)',
            'village_id' => $village->id,
            'economic_status' => 'desil_1',
            'is_poor_family' => true,
            'bpjs_status' => 'pbi_apbn',
        ]);

        $member = FamilyMember::create([
            'family_id' => $family->id,
            'nik' => '3273010101240101',
            'name' => 'Balita Uji',
            'relationship_status' => 'anak',
            'gender' => 'L',
            'birth_date' => now()->subMonths(18)->toDateString(),
        ]);

        $this->childA = Child::create([
            'family_member_id' => $member->id,
            'birth_weight' => 3.0,
            'birth_length' => 49.0,
            'latest_underweight_status' => 'indikasi_underweight',
            'latest_stunting_status' => 'normal',
            'overall_risk_level' => 'high',
            'status' => 'active',
        ]);

        $this->assignmentA = Assignment::create([
            'asn_profile_id' => $profileA->id,
            'family_id' => $family->id,
            'start_date' => now()->subDays(5)->toDateString(),
            'end_date' => now()->addDays(51)->toDateString(),
            'status' => 'active',
        ]);

        AssignmentItem::create([
            'assignment_id' => $this->assignmentA->id,
            'target_type' => 'child',
            'child_id' => $this->childA->id,
        ]);

        $this->checklistA = ChecklistAssessment::create([
            'assignment_id' => $this->assignmentA->id,
            'asn_profile_id' => $profileA->id,
            'target_type' => 'child',
            'target_id' => $this->childA->id,
            'assessment_date' => now()->toDateString(),
            'answers' => [],
            'created_by' => $this->asnA->id,
        ]);

        $this->dangerCatalog = DangerSignCatalog::create([
            'target_type' => 'child',
            'sign_code' => 'CH_FEVER',
            'sign_name' => 'Demam Tinggi',
            'severity_level' => 'critical',
            'guidance_action' => 'Segera ke Puskesmas',
        ]);
    }

    public function test_regular_asn_cannot_upload_excel_or_bulk_exclude_children(): void
    {
        $fakeCsv = UploadedFile::fake()->create('sasaran.csv', 10, 'text/csv');

        $this->actingAs($this->asnB)
            ->post(route('targets.upload-excel'), [
                'excel_file' => $fakeCsv,
                'target_type' => 'gizi_kurang',
            ])
            ->assertStatus(403);

        $this->actingAs($this->asnB)
            ->post(route('targets.children.bulk-exclude-over-age'))
            ->assertStatus(403);
    }

    public function test_idor_protections_on_checklist_intervention_allocation_visit_kms_and_danger_signs(): void
    {
        // Checklist GET/POST & Intervention Plan
        $this->actingAs($this->asnB)
            ->get(route('checklist.show', $this->checklistA->id))
            ->assertStatus(403);

        $this->actingAs($this->asnB)
            ->post(route('checklist.store'), [
                'assignment_id' => $this->assignmentA->id,
                'assessment_date' => now()->toDateString(),
            ])
            ->assertStatus(403);

        $this->actingAs($this->asnB)
            ->post(route('interventions.generate'), [
                'assignment_id' => $this->assignmentA->id,
            ])
            ->assertStatus(403);

        // Pemilik tetap boleh mengakses checklist miliknya
        $this->actingAs($this->asnA)
            ->get(route('checklist.show', $this->checklistA->id))
            ->assertStatus(200);

        // Allocation: manualAssign & release/updatePeriod/validateTarget
        $this->actingAs($this->asnB)
            ->post(route('allocations.manual-assign'), [
                'asn_profile_id' => $this->asnA->asnProfile->id,
                'family_id' => $this->assignmentA->family_id,
            ])
            ->assertStatus(403);

        $this->actingAs($this->puskesmasUser)
            ->post(route('allocations.release', $this->assignmentA->id))
            ->assertStatus(403);

        $this->actingAs($this->asnB)
            ->post(route('allocations.update-period', $this->assignmentA->id), [
                'start_date' => now()->toDateString(),
                'end_date' => now()->addDays(30)->toDateString(),
            ])
            ->assertStatus(403);

        // Visit, KMS, Danger Sign
        $this->actingAs($this->asnB)
            ->post(route('visits.store'), [
                'assignment_id' => $this->assignmentA->id,
                'visit_date' => now()->toDateString(),
                'visit_type' => 'home_visit',
                'general_condition' => 'Test',
            ])
            ->assertStatus(403);

        $this->actingAs($this->asnB)
            ->post(route('kms.store'), [
                'child_id' => $this->childA->id,
                'measurement_date' => now()->toDateString(),
                'weight' => 8.0,
                'height' => 70.0,
            ])
            ->assertStatus(403);

        $this->actingAs($this->asnB)
            ->post(route('danger-signs.store'), [
                'assignment_id' => $this->assignmentA->id,
                'target_type' => 'child',
                'catalog_id' => $this->dangerCatalog->id,
                'notes' => 'Palsu',
            ])
            ->assertStatus(403);

        $this->actingAs($this->asnB)
            ->post(route('asn.actions.kms'), [
                'child_id' => $this->childA->id,
                'measurement_date' => now()->toDateString(),
                'weight' => 8.0,
                'height' => 70.0,
            ])
            ->assertStatus(403);

        $this->actingAs($this->asnB)
            ->post(route('asn.actions.danger'), [
                'assignment_id' => $this->assignmentA->id,
                'target_type' => 'child',
                'catalog_id' => $this->dangerCatalog->id,
                'notes' => 'Palsu',
            ])
            ->assertStatus(403);
    }

    public function test_logout_rejects_get_method(): void
    {
        $this->actingAs($this->asnA)
            ->get('/logout')
            ->assertStatus(405);
    }

    public function test_admin_store_asn_sets_must_change_password_and_random_password(): void
    {
        $opd = Opd::first();
        $jabatan = Jabatan::first();

        $this->actingAs($this->admin)
            ->post(route('admin.asn.store'), [
                'name' => 'ASN Baru Aman',
                'nip' => '199901012025011099',
                'email' => 'asn.baru.aman@jabarprov.go.id',
                'jabatan_id' => $jabatan->id,
                'opd_id' => $opd->id,
                'domicile_address' => 'Jl. Aman No. 1',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $created = User::where('email', 'asn.baru.aman@jabarprov.go.id')->first();
        $this->assertNotNull($created);
        $this->assertTrue((bool) $created->must_change_password);
        $this->assertFalse(\Illuminate\Support\Facades\Hash::check('asnpendamping', $created->password));
    }

    public function test_timezone_warning_flash_login_defaults_and_dom_xss_hardening(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));

        // Login page: remember not pre-checked and dead fillAccount removed
        $loginResponse = $this->get(route('login'))->assertStatus(200);
        $loginHtml = $loginResponse->getContent();
        $this->assertStringNotContainsString('function fillAccount', $loginHtml);
        $this->assertDoesNotMatchRegularExpression('/id="remember"[^>]*\bchecked\b/', $loginHtml);

        // Warning/info flash rendered in layout
        $this->actingAs($this->asnA)
            ->withSession(['warning' => 'Pesan peringatan uji', 'info' => 'Pesan info uji'])
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Pesan peringatan uji')
            ->assertSee('Pesan info uji');

        // Targets view: no innerHTML interpolation of item.name
        $targetsBlade = file_get_contents(resource_path('views/targets/index.blade.php'));
        $this->assertStringNotContainsString('${item.name}', $targetsBlade);
        $this->assertStringContainsString('nameEl.textContent = item.name', $targetsBlade);
    }

    public function test_manual_assign_transaction_assigns_once_and_blocks_duplicate(): void
    {
        // Buat keluarga baru tanpa penugasan aktif
        $village = Village::first();
        $fam = Family::create([
            'family_card_number' => '3273010101010999',
            'head_of_family_name' => 'KK Baru Race Test',
            'address' => 'Jl. Baru No. 9',
            'village_id' => $village->id,
            'economic_status' => 'desil_1',
            'is_poor_family' => true,
            'bpjs_status' => 'pbi_apbn',
        ]);
        $mem = FamilyMember::create([
            'family_id' => $fam->id,
            'nik' => '3273010101240999',
            'name' => 'Balita Baru Race',
            'relationship_status' => 'anak',
            'gender' => 'P',
            'birth_date' => now()->subMonths(12)->toDateString(),
        ]);
        $newChild = Child::create([
            'family_member_id' => $mem->id,
            'birth_weight' => 2.9,
            'birth_length' => 48.0,
            'latest_underweight_status' => 'indikasi_underweight',
            'latest_stunting_status' => 'normal',
            'overall_risk_level' => 'high',
            'status' => 'active',
        ]);

        // ASN B berhasil memilih
        $this->actingAs($this->asnB)
            ->post(route('allocations.manual-assign'), [
                'asn_profile_id' => $this->asnB->asnProfile->id,
                'family_id' => $fam->id,
                'target_type' => 'child',
                'target_id' => $newChild->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('assignment_items', ['child_id' => $newChild->id]);
        $this->assertSame(1, AssignmentItem::where('child_id', $newChild->id)->count());

        // Percobaan kedua oleh ASN lain (melalui admin) harus ditolak karena sudah terkunci
        $this->actingAs($this->admin)
            ->post(route('allocations.manual-assign'), [
                'asn_profile_id' => $this->asnA->asnProfile->id,
                'family_id' => $fam->id,
                'target_type' => 'child',
                'target_id' => $newChild->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(1, AssignmentItem::where('child_id', $newChild->id)->count());
    }
}
