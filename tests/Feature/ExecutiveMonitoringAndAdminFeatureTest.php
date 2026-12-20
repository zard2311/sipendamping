<?php

namespace Tests\Feature;

use App\Models\Jabatan;
use App\Models\Opd;
use App\Models\User;
use App\Models\AsnProfile;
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
}
