<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Child;
use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\Jabatan;
use App\Models\Opd;
use App\Models\PregnantMother;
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

    public function test_admin_can_edit_and_exclude_restore_bumil_and_balita_while_non_admin_forbidden(): void
    {
        $adminProgram = User::create([
            'name' => 'Admin Program',
            'email' => 'ap_edit@test.local',
            'password' => Hash::make('StrongPass@2026!'),
            'role' => 'admin_program',
            'is_active' => true,
        ]);

        $puskesmas = User::create([
            'name' => 'Petugas Puskesmas',
            'email' => 'pusk_edit@test.local',
            'password' => Hash::make('StrongPass@2026!'),
            'role' => 'puskesmas',
            'is_active' => true,
        ]);

        $dist = District::create(['code' => '3273', 'name' => 'Kota Bandung']);
        $sub = SubDistrict::create(['district_id' => $dist->id, 'code' => '327301', 'name' => 'Buahbatu']);
        $vil = Village::create(['sub_district_id' => $sub->id, 'code' => '32730101', 'name' => 'Margasari']);

        $family = Family::create([
            'family_card_number' => '3273010101010001',
            'head_of_family_name' => 'Suami Awal',
            'address' => 'Jl. Margasari',
            'village_id' => $vil->id,
            'economic_status' => 'desil_1',
            'is_poor_family' => true,
            'bpjs_status' => 'pbi_apbn',
        ]);

        $bumilMember = FamilyMember::create([
            'family_id' => $family->id,
            'nik' => '3273010101010002',
            'name' => 'Ibu Awal',
            'relationship_status' => 'ibu',
            'gender' => 'P',
            'birth_date' => '1996-05-10',
        ]);
        $bumil = PregnantMother::create([
            'family_member_id' => $bumilMember->id,
            'hpht' => now()->subWeeks(16)->toDateString(),
            'hpl' => now()->addWeeks(24)->toDateString(),
            'gestational_age_weeks_init' => 16,
            'initial_lila' => 21.5,
            'initial_hb' => 10.5,
            'is_kek_indicator' => true,
            'is_anemia_indicator' => true,
            'status' => 'pregnant',
        ]);

        $childMember = FamilyMember::create([
            'family_id' => $family->id,
            'nik' => '3273010101010003',
            'name' => 'Balita Awal',
            'relationship_status' => 'anak',
            'gender' => 'L',
            'birth_date' => '2024-01-10',
        ]);
        $child = Child::create([
            'family_member_id' => $childMember->id,
            'birth_weight' => 3.0,
            'birth_length' => 49.0,
            'overall_risk_level' => 'high',
            'status' => 'active',
        ]);

        // Non-admin tidak boleh melihat tombol aksi atau memanggil endpoint edit/exclude
        $this->actingAs($puskesmas)->get(route('targets.index', ['tab' => 'bumil_kek']))
            ->assertOk()
            ->assertDontSee('btn-open-edit-bumil-modal')
            ->assertDontSee('btn-open-exclude-bumil-modal');

        $this->actingAs($puskesmas)->put(route('targets.bumil.update', $bumil->id), [
            'name' => 'Hack',
            'head_of_family_name' => 'Hack',
            'address' => 'Hack',
        ])->assertForbidden();

        $this->actingAs($puskesmas)->post(route('targets.bumil.exclude', $bumil->id), [
            'reason' => 'Pindah Domisili / Tidak Ditemukan',
        ])->assertForbidden();

        // Admin Program bisa melihat dan melakukan Edit, Keluarkan, Pulihkan
        $this->actingAs($adminProgram)->get(route('targets.index', ['tab' => 'bumil_kek']))
            ->assertOk()
            ->assertSee('btn-open-edit-bumil-modal')
            ->assertSee('btn-open-exclude-bumil-modal');

        $this->actingAs($adminProgram)->put(route('targets.bumil.update', $bumil->id), [
            'name' => 'Ibu Diperbarui',
            'head_of_family_name' => 'Suami Diperbarui',
            'kk_number' => '3273010101019999',
            'phone_number' => '081234567890',
            'address' => 'Jl. Margasari Baru',
            'economic_status' => 'desil_2',
            'bpjs_status' => 'mandiri',
            'gestational_age_weeks' => 24,
            'initial_lila' => 22.0,
            'initial_hb' => 11.2,
        ])->assertRedirect();

        $this->assertSame('Ibu Diperbarui', $bumilMember->fresh()->name);
        $this->assertSame('Suami Diperbarui', $family->fresh()->head_of_family_name);
        $this->assertSame('3273010101019999', $family->fresh()->family_card_number);
        $this->assertSame('081234567890', $family->fresh()->phone_number);
        $this->assertSame('desil_2', $family->fresh()->economic_status);
        $this->assertSame('mandiri', $family->fresh()->bpjs_status);
        $this->assertSame(24, $bumil->fresh()->gestational_age_weeks_init);

        $this->actingAs($adminProgram)->put(route('targets.children.update', $child->id), [
            'name' => 'Balita Diperbarui',
            'gender' => 'P',
            'birth_date' => '2024-02-15',
            'head_of_family_name' => 'Suami Diperbarui',
            'address' => 'Jl. Margasari Baru',
            'weight_kg' => 9.2,
            'height_cm' => 78.5,
            'nutrition_status' => 'stunting',
        ])->assertRedirect();

        $this->assertSame('Balita Diperbarui', $childMember->fresh()->name);
        $this->assertEquals(9.2, (float) $child->fresh()->latestMeasurement->weight);

        // Exclude Balita dengan alasan panjang (> 50 karakter) tidak boleh error truncation
        $this->actingAs($adminProgram)->post(route('targets.children.exclude', $child->id), [
            'reason' => 'Telah melewati batas usia balita 5 tahun (≥ 60 bulan)',
        ])->assertRedirect();
        $this->assertSame('over_5_years', $child->fresh()->status);

        // Exclude & Restore Bumil
        $this->actingAs($adminProgram)->post(route('targets.bumil.exclude', $bumil->id), [
            'reason' => 'Sudah Melahirkan / Lewat HPL',
            'notes' => 'Lahir normal',
        ])->assertRedirect();

        $bumil->refresh();
        $this->assertTrue($bumil->isExcluded());
        $this->assertSame('delivered', $bumil->status);

        $this->actingAs($adminProgram)->post(route('targets.bumil.restore', $bumil->id))
            ->assertRedirect();

        $bumil->refresh();
        $this->assertFalse($bumil->isExcluded());
        $this->assertSame('pregnant', $bumil->status);
    }

    public function test_admin_can_auto_search_asn_and_assign_on_manual_sasaran_create(): void
    {
        $admin = User::create([
            'name' => 'Super Admin',
            'email' => 'sa_asn_search@test.local',
            'password' => Hash::make('StrongPass@2026!'),
            'role' => 'super_admin',
            'is_active' => true,
        ]);

        $opd = Opd::create(['code' => 'DINKES', 'name' => 'Dinas Kesehatan']);
        $jabatan = Jabatan::create(['code' => 'JF_MUDA', 'name' => 'JF Ahli Muda', 'default_quota' => 1]);

        $asnUser = User::create([
            'name' => 'Rina Kartika',
            'email' => 'rina@test.local',
            'password' => Hash::make('StrongPass@2026!'),
            'role' => 'asn_pendamping',
            'is_active' => true,
        ]);
        $asnProfile = AsnProfile::create([
            'user_id' => $asnUser->id,
            'nip' => '198805122015012001',
            'name' => 'Rina Kartika',
            'opd_id' => $opd->id,
            'jabatan_id' => $jabatan->id,
            'quota_target' => 1,
        ]);

        $this->actingAs($admin)
            ->getJson(route('targets.asn.search', ['q' => '198805']))
            ->assertOk()
            ->assertJsonFragment([
                'id' => $asnProfile->id,
                'name' => 'Rina Kartika',
                'nip' => '198805122015012001',
            ]);

        $dist = District::create(['code' => '3273', 'name' => 'Kota Bandung']);
        $sub = SubDistrict::create(['district_id' => $dist->id, 'code' => '327301', 'name' => 'Coblong']);
        Village::create(['sub_district_id' => $sub->id, 'code' => '32730101', 'name' => 'Dago']);

        $this->actingAs($admin)->post(route('targets.store'), [
            'target_type' => 'balita',
            'name' => 'Balita Dengan ASN',
            'birth_date' => '2024-05-01',
            'gender' => 'L',
            'head_of_family_name' => 'Bapak Rina',
            'district_id' => $dist->id,
            'address' => 'Jl. Dago No. 10',
            'asn_profile_id' => $asnProfile->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('assignments', [
            'asn_profile_id' => $asnProfile->id,
            'status' => 'active',
        ]);

        // Tambah Sasaran Manual untuk Ibu Hamil KEK (tanpa birth_date)
        $this->actingAs($admin)->post(route('targets.store'), [
            'target_type' => 'bumil_kek',
            'name' => 'Ibu Hamil Manual',
            'head_of_family_name' => 'Suami Manual',
            'district_id' => $dist->id,
            'address' => 'Jl. Dago No. 20',
            'gestational_age_weeks' => 20,
            'lila' => 21.0,
            'hb' => 10.2,
        ])->assertRedirect(route('targets.index', ['tab' => 'bumil_kek']));

        $this->assertDatabaseHas('family_members', [
            'name' => 'Ibu Hamil Manual',
            'relationship_status' => 'ibu',
        ]);
        $this->assertDatabaseHas('pregnant_mothers', [
            'is_kek_indicator' => true,
            'status' => 'pregnant',
        ]);

        // Akun JPT dapat mengakses /sasaran (tab gizi_kurang maupun bumil_kek) tanpa error Collection::links
        $jptJabatan = Jabatan::create(['code' => 'JPT', 'name' => 'JPT Pratama', 'default_quota' => 10]);
        $jptUser = User::create([
            'name' => 'Pejabat JPT',
            'email' => 'jpt_sasaran@test.local',
            'password' => Hash::make('StrongPass@2026!'),
            'role' => 'pimpinan',
            'is_active' => true,
        ]);
        AsnProfile::create([
            'user_id' => $jptUser->id,
            'nip' => '197001011995011001',
            'name' => 'Pejabat JPT',
            'opd_id' => $opd->id,
            'jabatan_id' => $jptJabatan->id,
            'quota_target' => 10,
        ]);
        $this->actingAs($jptUser)->get('/sasaran')->assertOk();
        $this->actingAs($jptUser)->get('/sasaran?tab=bumil_kek')->assertOk();
    }
}
