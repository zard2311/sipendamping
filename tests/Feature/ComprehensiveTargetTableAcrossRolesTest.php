<?php

namespace Tests\Feature;

use App\Models\AsnProfile;
use App\Models\Assignment;
use App\Models\AssignmentItem;
use App\Models\Child;
use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\Jabatan;
use App\Models\Opd;
use App\Models\PregnantMother;
use App\Models\User;
use App\Models\Village;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ComprehensiveTargetTableAcrossRolesTest extends TestCase
{
    use DatabaseTransactions;

    public function test_all_asn_roles_have_comprehensive_target_table()
    {
        $opd = Opd::first() ?? Opd::create(['name' => 'Badan Kepegawaian Daerah', 'code' => 'BKD', 'target_families' => 50]);
        $village = Village::first();
        if (!$village) {
            $district = \App\Models\District::first() ?? \App\Models\District::create(['code' => '3201', 'name' => 'Kabupaten Bandung Barat']);
            $subDistrict = \App\Models\SubDistrict::first() ?? \App\Models\SubDistrict::create(['district_id' => $district->id, 'code' => '320101', 'name' => 'Kecamatan Parongpong']);
            $village = Village::create(['sub_district_id' => $subDistrict->id, 'code' => '3201012001', 'name' => 'Cihanjuang']);
        }

        $rolesToTest = [
            'SEKDA',
            'JPT',
            'JF_MADYA',
            'JF_UTAMA',
            'JF_MUDA',
            'PENGAWAS',
            'ADMINISTRATOR',
        ];

        foreach ($rolesToTest as $jabatanCode) {
            $jabatan = Jabatan::firstOrCreate(
                ['code' => $jabatanCode],
                ['name' => 'Jabatan ' . $jabatanCode, 'level' => 1]
            );

            $userRole = in_array($jabatanCode, ['SEKDA', 'JPT']) ? 'pimpinan' : 'asn_pendamping';

            $user = User::factory()->create([
                'name' => 'User ' . $jabatanCode,
                'email' => strtolower($jabatanCode) . '_test@jabarprov.go.id',
                'role' => $userRole,
            ]);

            $asn = AsnProfile::create([
                'user_id' => $user->id,
                'opd_id' => $opd->id,
                'jabatan_id' => $jabatan->id,
                'nip' => '19800101' . rand(10000000, 99999999),
                'name' => 'User ' . $jabatanCode,
                'quota' => in_array($jabatanCode, ['SEKDA', 'JPT']) ? 10 : 2,
            ]);

            // Create target assignment
            $family = Family::create([
                'village_id' => $village->id,
                'family_card_number' => '3201' . rand(10000000, 99999999),
                'head_of_family_name' => 'KK Binaan ' . $jabatanCode,
                'address' => 'Jl. Binaan No. ' . rand(1, 100),
                'economic_status' => 'desil_1',
            ]);

            $assignment = Assignment::create([
                'family_id' => $family->id,
                'asn_profile_id' => $asn->id,
                'assigned_at' => now(),
                'status' => 'active',
                'start_date' => now()->toDateString(),
                'end_date' => now()->addMonths(3)->toDateString(),
                'period_start' => now()->startOfDay(),
                'period_end' => now()->addMonths(3)->endOfDay(),
                'validation_status' => 'unvalidated',
            ]);

            $member = FamilyMember::create([
                'family_id' => $family->id,
                'nik' => '3201' . rand(10000000, 99999999),
                'name' => 'Anak ' . $jabatanCode,
                'relationship_status' => 'anak',
                'gender' => 'L',
                'birth_date' => now()->subMonths(24)->toDateString(),
            ]);

            $child = Child::create([
                'family_member_id' => $member->id,
                'birth_weight' => 2.8,
                'birth_length' => 48,
                'latest_underweight_status' => 'indikasi_underweight',
                'overall_risk_level' => 'high',
            ]);

            AssignmentItem::create([
                'assignment_id' => $assignment->id,
                'child_id' => $child->id,
                'target_type' => 'child',
            ]);

            // Request dashboard as this user
            $response = $this->actingAs($user)->get(route('dashboard'));
            $response->assertStatus(200);

            // Assert comprehensive active target table is present
            $response->assertSee('Daftar Sasaran Dampingan Aktif');
            $response->assertSee('Pilih / Ganti Sasaran Dampingan');
            $response->assertSee('Sasaran Terdata & Alamat', false);
            $response->assertSee('Validasi Sasaran');
            $response->assertSee('Periode Pendampingan');
            $response->assertSee('Input Kunjungan Rumah');
            $response->assertSee('Catat Pembagian Telur');
            $response->assertSee('Aksi & Pilihan', false);

            // Assert interactive action elements & modals
            $response->assertSee('modalValidasi');
            $response->assertSee('modalPeriod');
            $response->assertSee('modalKunjungan');
            $response->assertSee('modalTelur');
            $response->assertSee('modalDaftarTilik');
            $response->assertSee('Skrining');
            $response->assertSee('Input Kunjungan');
            $assignment->items()->delete();
            $assignment->delete();
            $child->delete();
            $member->delete();
            $family->delete();
            $asn->delete();
            $user->delete();
        }
    }
}
