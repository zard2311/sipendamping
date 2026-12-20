<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Child;
use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\Jabatan;
use App\Models\Opd;
use App\Models\User;
use App\Models\AsnProfile;
use App\Models\District;
use App\Models\SubDistrict;
use App\Models\Village;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ExecutiveMonitoringAndAdminFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_jpt_monitoring_only_accessible_by_sekda_and_super_admin(): void
    {
        $superAdmin = User::create([
            'name' => 'Super Admin',
            'email' => 'sa@test.local',
            'password' => Hash::make('StrongPass@2026!'),
            'role' => 'super_admin',
            'is_active' => true,
        ]);

        $adminProgram = User::create([
            'name' => 'Admin Program',
            'email' => 'ap@test.local',
            'password' => Hash::make('StrongPass@2026!'),
            'role' => 'admin_program',
            'is_active' => true,
        ]);

        $this->actingAs($superAdmin)->get('/monitoring-jpt')->assertOk();
        $this->actingAs($superAdmin)->get('/monitoring-jpt/export')->assertOk();
        $this->actingAs($adminProgram)->get('/monitoring-jpt')->assertForbidden();
    }

    public function test_opd_monitoring_accessible_by_admin_program_and_super_admin(): void
    {
        $adminProgram = User::create([
            'name' => 'Admin Program',
            'email' => 'ap2@test.local',
            'password' => Hash::make('StrongPass@2026!'),
            'role' => 'admin_program',
            'is_active' => true,
        ]);

        $this->actingAs($adminProgram)->get('/monitoring-opd')->assertOk();
        $this->actingAs($adminProgram)->get('/monitoring-opd/export')->assertOk();
    }

    public function test_super_admin_can_delete_asn_with_reason_and_non_super_admin_forbidden(): void
    {
        $superAdmin = User::create([
            'name' => 'Super Admin',
            'email' => 'sa3@test.local',
            'password' => Hash::make('StrongPass@2026!'),
            'role' => 'super_admin',
            'is_active' => true,
        ]);

        $adminProgram = User::create([
            'name' => 'Admin Program',
            'email' => 'ap3@test.local',
            'password' => Hash::make('StrongPass@2026!'),
            'role' => 'admin_program',
            'is_active' => true,
        ]);

        $opd = Opd::create(['code' => 'DINKES', 'name' => 'Dinas Kesehatan']);
        $jabatan = Jabatan::create(['code' => 'JF_MUDA', 'name' => 'JF Ahli Muda', 'default_quota' => 1]);

        $asnUser = User::create([
            'name' => 'ASN Uji',
            'email' => 'asn@test.local',
            'password' => Hash::make('StrongPass@2026!'),
            'role' => 'asn_pendamping',
            'is_active' => true,
        ]);
        AsnProfile::create([
            'user_id' => $asnUser->id,
            'nip' => '199001012020011001',
            'name' => 'ASN Uji',
            'opd_id' => $opd->id,
            'jabatan_id' => $jabatan->id,
            'quota_target' => 1,
        ]);

        $this->actingAs($adminProgram)
            ->delete(route('admin.asn.destroy', $asnUser->id), ['deletion_reason' => 'Pensiun'])
            ->assertForbidden();

        $this->actingAs($superAdmin)
            ->delete(route('admin.asn.destroy', $asnUser->id), ['deletion_reason' => 'Pensiun'])
            ->assertRedirect();

        $this->assertSoftDeleted('users', ['id' => $asnUser->id]);
    }

    public function test_admin_can_rollback_sasaran_import_batch(): void
    {
        $admin = User::create([
            'name' => 'Super Admin',
            'email' => 'sa_rb@test.local',
            'password' => Hash::make('StrongPass@2026!'),
            'role' => 'super_admin',
            'is_active' => true,
        ]);

        $dist = District::create(['code' => '3212', 'name' => 'Kabupaten Indramayu']);
        $sub = SubDistrict::create(['district_id' => $dist->id, 'code' => '321201', 'name' => 'Haurgeulis']);
        $vil = Village::create(['sub_district_id' => $sub->id, 'code' => '32120101', 'name' => 'Haurgeulis']);

        $family = Family::create([
            'family_card_number' => '3212010101010001',
            'head_of_family_name' => 'KK Rollback',
            'address' => 'Indramayu',
            'village_id' => $vil->id,
            'economic_status' => 'desil_1',
            'is_poor_family' => true,
            'bpjs_status' => 'pbi_apbn',
        ]);
        $member = FamilyMember::create([
            'family_id' => $family->id,
            'nik' => '3212010101010002',
            'name' => 'Anak Rollback',
            'relationship_status' => 'anak',
            'gender' => 'L',
            'birth_date' => '2024-01-01',
        ]);
        $child = Child::create([
            'family_member_id' => $member->id,
            'birth_weight' => 3.0,
            'birth_length' => 49.0,
            'overall_risk_level' => 'high',
        ]);

        $batchId = 'sasaran_test_' . uniqid();
        $batchDir = storage_path('app/import_batches');
        if (!is_dir($batchDir)) {
            @mkdir($batchDir, 0775, true);
        }
        file_put_contents($batchDir . DIRECTORY_SEPARATOR . $batchId . '.json', json_encode([
            'family_ids' => [$family->id],
            'member_ids' => [$member->id],
            'child_ids' => [$child->id],
            'pregnant_mother_ids' => [],
        ]));

        $log = AuditLog::create([
            'user_id' => $admin->id,
            'action' => 'IMPORT_EXCEL_SASARAN',
            'module' => 'Data Sasaran',
            'description' => 'Impor Excel Sasaran (test_indramayu.xlsx): diproses 1 baris, 1 berhasil, 0 kendala.',
            'new_values' => [
                'filename' => 'test_indramayu.xlsx',
                'batch_id' => $batchId,
            ],
        ]);

        $this->actingAs($admin)
            ->post(route('admin.import.rollback', $log->id))
            ->assertRedirect(route('admin.import.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('children', ['id' => $child->id]);
        $this->assertDatabaseMissing('family_members', ['id' => $member->id]);
        $this->assertDatabaseMissing('families', ['id' => $family->id]);
        $this->assertNotEmpty($log->fresh()->new_values['rolled_back_at']);
    }
}
