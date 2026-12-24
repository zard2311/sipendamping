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
use Tests\TestCase;

class OpdAsnExportTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $jptDinkes;
    protected User $regularAsn;
    protected Opd $opdDinkes;
    protected Opd $opdBappeda;

    protected function setUp(): void
    {
        parent::setUp();

        $jabJpt = Jabatan::create(['code' => 'JPT', 'name' => 'Jabatan Pimpinan Tinggi', 'default_quota' => 10]);
        $jabMuda = Jabatan::create(['code' => 'JF_MUDA', 'name' => 'JF Ahli Muda', 'default_quota' => 1]);

        $this->opdDinkes = Opd::create(['code' => 'DINKES', 'name' => 'Dinas Kesehatan Provinsi Jawa Barat']);
        $this->opdBappeda = Opd::create(['code' => 'BAPPEDA', 'name' => 'Badan Perencanaan Pembangunan Daerah']);

        $this->superAdmin = User::factory()->create([
            'name' => 'Super Admin',
            'email' => 'superadmin@sipendamping.id',
            'role' => 'super_admin',
            'is_active' => true,
            'password_changed_at' => now(),
        ]);

        $this->jptDinkes = User::factory()->create([
            'name' => 'Kepala Dinkes',
            'email' => 'kadinkes@jabarprov.go.id',
            'role' => 'asn_pendamping',
            'is_active' => true,
            'password_changed_at' => now(),
        ]);
        $jptProfile = AsnProfile::create([
            'user_id' => $this->jptDinkes->id,
            'nip' => '197201011998032001',
            'name' => 'Kepala Dinkes',
            'jabatan_id' => $jabJpt->id,
            'opd_id' => $this->opdDinkes->id,
            'quota_target' => 10,
            'status_asn' => 'pns',
        ]);

        // ASN Dinkes belum memilih
        $this->regularAsn = User::factory()->create([
            'name' => 'ASN Belum Memilih',
            'email' => 'asn.belum@jabarprov.go.id',
            'role' => 'asn_pendamping',
            'is_active' => true,
            'password_changed_at' => now(),
        ]);
        AsnProfile::create([
            'user_id' => $this->regularAsn->id,
            'nip' => '198601012011011002',
            'name' => 'ASN Belum Memilih',
            'jabatan_id' => $jabMuda->id,
            'opd_id' => $this->opdDinkes->id,
            'quota_target' => 1,
            'status_asn' => 'pns',
        ]);

        // ASN Bappeda belum memilih
        $bappedaUser = User::factory()->create([
            'name' => 'ASN Bappeda',
            'email' => 'asn.bappeda@jabarprov.go.id',
            'role' => 'asn_pendamping',
            'is_active' => true,
            'password_changed_at' => now(),
        ]);
        AsnProfile::create([
            'user_id' => $bappedaUser->id,
            'nip' => '198701012012011003',
            'name' => 'ASN Bappeda',
            'jabatan_id' => $jabMuda->id,
            'opd_id' => $this->opdBappeda->id,
            'quota_target' => 1,
            'status_asn' => 'pns',
        ]);

        // 1 sasaran aktif untuk Kepala Dinkes
        $district = District::create(['code' => '3273', 'name' => 'Kota Bandung']);
        $subDistrict = SubDistrict::create(['district_id' => $district->id, 'code' => '327301', 'name' => 'Coblong']);
        $village = Village::create(['sub_district_id' => $subDistrict->id, 'code' => '3273011001', 'name' => 'Dago']);

        $family = Family::create([
            'family_card_number' => '3273010101010055',
            'head_of_family_name' => 'Ayah Sasaran',
            'address' => 'Jl. Dago No. 5 (Pusk: DAGO)',
            'village_id' => $village->id,
            'economic_status' => 'desil_1',
            'is_poor_family' => true,
            'bpjs_status' => 'pbi_apbn',
        ]);

        $member = FamilyMember::create([
            'family_id' => $family->id,
            'nik' => '3273011005240055',
            'name' => 'Balita Terpilih',
            'relationship_status' => 'anak',
            'gender' => 'L',
            'birth_date' => '2024-05-10',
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
            'asn_profile_id' => $jptProfile->id,
            'family_id' => $family->id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(56)->toDateString(),
            'status' => 'active',
        ]);

        AssignmentItem::create([
            'assignment_id' => $assignment->id,
            'target_type' => 'child',
            'child_id' => $child->id,
        ]);

        EggDistribution::create([
            'assignment_id' => $assignment->id,
            'child_id' => $child->id,
            'distribution_date' => now()->toDateString(),
            'quantity_given' => 14,
            'delivery_method' => 'diantar_langsung',
        ]);
    }

    public function test_super_admin_can_download_assigned_and_unassigned_in_excel_and_pdf(): void
    {
        $assignedExcel = $this->actingAs($this->superAdmin)
            ->get(route('opd.asn.export', ['type' => 'assigned', 'format' => 'excel']));
        $assignedExcel->assertStatus(200);
        $this->assertStringContainsString('spreadsheetml', (string) $assignedExcel->headers->get('Content-Type'));
        $this->assertStringStartsWith('PK', $assignedExcel->streamedContent());

        $assignedPdf = $this->actingAs($this->superAdmin)
            ->get(route('opd.asn.export', ['type' => 'assigned', 'format' => 'pdf', 'opd_id' => $this->opdDinkes->id]));
        $assignedPdf->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $assignedPdf->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $assignedPdf->getContent());

        $unassignedExcel = $this->actingAs($this->superAdmin)
            ->get(route('opd.asn.export', ['type' => 'unassigned', 'format' => 'excel']));
        $unassignedExcel->assertStatus(200);
        $this->assertStringStartsWith('PK', $unassignedExcel->streamedContent());

        $unassignedPdf = $this->actingAs($this->superAdmin)
            ->get(route('opd.asn.export', ['type' => 'unassigned', 'format' => 'pdf']));
        $unassignedPdf->assertStatus(200);
        $this->assertStringStartsWith('%PDF', $unassignedPdf->getContent());
    }

    public function test_jpt_can_download_own_opd_rekap_and_regular_asn_is_forbidden(): void
    {
        $this->actingAs($this->jptDinkes)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Rekap Sudah Memilih')
            ->assertSee('Rekap Belum Memilih');

        $this->actingAs($this->jptDinkes)
            ->get(route('opd.asn.export', ['type' => 'assigned', 'format' => 'excel']))
            ->assertStatus(200);

        $this->actingAs($this->jptDinkes)
            ->get(route('opd.asn.export', ['type' => 'unassigned', 'format' => 'pdf']))
            ->assertStatus(200);

        $this->actingAs($this->regularAsn)
            ->get(route('opd.asn.export', ['type' => 'assigned', 'format' => 'excel']))
            ->assertStatus(403);

        $this->actingAs($this->regularAsn)
            ->get(route('opd.asn.export', ['type' => 'unassigned', 'format' => 'pdf']))
            ->assertStatus(403);
    }
}
