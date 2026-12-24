<?php

namespace Tests\Feature;

use App\Models\AsnProfile;
use App\Models\AuditLog;
use App\Models\Jabatan;
use App\Models\Opd;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminEditAsnTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_edit_asn_profile_and_regular_asn_is_forbidden(): void
    {
        $jabMuda = Jabatan::create(['code' => 'JF_MUDA', 'name' => 'JF Ahli Muda', 'default_quota' => 1]);
        $jabMadya = Jabatan::create(['code' => 'JF_MADYA', 'name' => 'JF Ahli Madya', 'default_quota' => 5]);
        $opd1 = Opd::create(['code' => 'DINKES', 'name' => 'Dinas Kesehatan']);
        $opd2 = Opd::create(['code' => 'SETDA', 'name' => 'Sekretariat Daerah']);

        $superAdmin = User::factory()->create([
            'name' => 'Super Admin',
            'email' => 'superadmin@sipendamping.id',
            'role' => 'super_admin',
            'is_active' => true,
            'password_changed_at' => now(),
        ]);

        $asnUser = User::factory()->create([
            'name' => 'Pegawai Lama',
            'email' => 'pegawai.lama@jabarprov.go.id',
            'role' => 'asn_pendamping',
            'is_active' => true,
            'password_changed_at' => now(),
        ]);

        $profile = AsnProfile::create([
            'user_id' => $asnUser->id,
            'nip' => '198501012010011001',
            'name' => 'Pegawai Lama',
            'jabatan_id' => $jabMuda->id,
            'opd_id' => $opd1->id,
            'quota_target' => 1,
            'status_asn' => 'pns',
            'domicile_address' => 'Bandung',
        ]);

        // Tombol Edit tampil pada halaman Kelola ASN
        $this->actingAs($superAdmin)
            ->get(route('admin.asn.index'))
            ->assertStatus(200)
            ->assertSee('editAsnModal')
            ->assertSee('Edit Data Pegawai ASN');

        // Update ASN (naik jenjang ke JF Madya, pindah ke Biro Perekonomian)
        $response = $this->actingAs($superAdmin)->put(route('admin.asn.update', $asnUser->id), [
            'name' => 'Pegawai Baru, M.Si.',
            'nip' => '198501012010011099',
            'email' => 'pegawai.baru@jabarprov.go.id',
            'phone_number' => '081299998888',
            'opd_id' => $opd2->id,
            'jabatan_id' => $jabMadya->id,
            'quota_target' => 5,
            'rank_group' => 'IV/a',
            'unit_kerja_name' => 'BIRO PEREKONOMIAN',
            'domicile_address' => 'Jl. Diponegoro No. 22',
            'is_active' => '1',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status');

        $asnUser->refresh();
        $profile->refresh();

        $this->assertSame('Pegawai Baru, M.Si.', $asnUser->name);
        $this->assertSame('pegawai.baru@jabarprov.go.id', $asnUser->email);
        $this->assertSame('198501012010011099', $profile->nip);
        $this->assertSame($opd2->id, $profile->opd_id);
        $this->assertSame($jabMadya->id, $profile->jabatan_id);
        $this->assertSame(5, (int) $profile->quota_target);
        $this->assertSame('BIRO PEREKONOMIAN', $profile->unitKerja?->name);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'UPDATE_ASN',
            'module' => 'Administrasi ASN',
        ]);

        // ASN biasa ditolak
        $this->actingAs($asnUser)
            ->put(route('admin.asn.update', $asnUser->id), [
                'name' => 'Coba Ubah',
                'nip' => '198501012010011099',
                'email' => 'pegawai.baru@jabarprov.go.id',
                'opd_id' => $opd2->id,
                'jabatan_id' => $jabMadya->id,
                'is_active' => '1',
            ])
            ->assertStatus(403);
    }
}
