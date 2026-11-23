<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Jabatan;
use App\Models\AsnProfile;
use App\Models\User;
use App\Models\Opd;
use App\Models\UnitKerja;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class JabatanQuotaRulesTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Memastikan seluruh 7 jabatan memiliki kuota default tepat sesuai ketentuan:
     * - JPT: 10
     * - Sekda: 10
     * - Administrator: 5
     * - Jabfung Utama: 5
     * - Jabfung Madya: 5
     * - Pengawas: 1
     * - Jabfung Muda: 1
     */
    public function test_all_seven_jabatan_quotas_match_exact_specification(): void
    {
        $expectedQuotas = [
            'JPT' => 10,
            'SEKDA' => 10,
            'ADMINISTRATOR' => 5,
            'JF_UTAMA' => 5,
            'JF_MADYA' => 5,
            'PENGAWAS' => 1,
            'JF_MUDA' => 1,
        ];

        foreach ($expectedQuotas as $code => $expectedQuota) {
            $jabatan = Jabatan::where('code', $code)->first();
            $this->assertNotNull($jabatan, "Jabatan dengan kode {$code} harus terdaftar di sistem.");
            $this->assertEquals(
                $expectedQuota,
                $jabatan->default_quota,
                "Kuota jabatan {$code} ({$jabatan->name}) harus {$expectedQuota}, saat ini: {$jabatan->default_quota}"
            );
        }
    }

    /**
     * Memastikan rumus getQuotaRules() pada AsnProfile menghasilkan kuota dan komposisi yang akurat.
     */
    public function test_asn_profile_quota_rules_calculation(): void
    {
        $testCases = [
            'JPT' => ['total' => 10, 'gizi_kurang' => 5, 'bumil_kek' => 5, 'type' => 'fixed'],
            'SEKDA' => ['total' => 10, 'gizi_kurang' => 5, 'bumil_kek' => 5, 'type' => 'fixed'],
            'ADMINISTRATOR' => ['total' => 5, 'gizi_kurang' => 3, 'bumil_kek' => 2, 'type' => 'fixed'],
            'JF_UTAMA' => ['total' => 5, 'gizi_kurang' => 3, 'bumil_kek' => 2, 'type' => 'fixed'],
            'JF_MADYA' => ['total' => 5, 'gizi_kurang' => 3, 'bumil_kek' => 2, 'type' => 'fixed'],
            'PENGAWAS' => ['total' => 1, 'gizi_kurang' => 1, 'bumil_kek' => 1, 'type' => 'flexible'],
            'JF_MUDA' => ['total' => 1, 'gizi_kurang' => 1, 'bumil_kek' => 1, 'type' => 'flexible'],
        ];

        foreach ($testCases as $code => $expected) {
            $jabatan = Jabatan::where('code', $code)->first();
            $this->assertNotNull($jabatan);

            $asn = new AsnProfile();
            $asn->setRelation('jabatan', $jabatan);

            $rules = $asn->getQuotaRules();

            $this->assertEquals($expected['total'], $rules['total'], "Total kuota {$code} harus {$expected['total']}");
            $this->assertEquals($expected['gizi_kurang'], $rules['gizi_kurang'], "Gizi kurang {$code} harus {$expected['gizi_kurang']}");
            $this->assertEquals($expected['bumil_kek'], $rules['bumil_kek'], "Bumil KEK {$code} harus {$expected['bumil_kek']}");
            $this->assertEquals($expected['type'], $rules['type'], "Tipe kuota {$code} harus {$expected['type']}");
        }
    }

    /**
     * Memastikan seluruh data ASN yang tersimpan di database memiliki quota_target yang cocok dengan default jabatannya.
     */
    public function test_existing_asns_have_consistent_quota_targets(): void
    {
        $asns = AsnProfile::with('jabatan')->get();
        $this->assertNotEmpty($asns);

        foreach ($asns as $asn) {
            $this->assertNotNull($asn->jabatan, "ASN ID {$asn->id} NIP {$asn->nip} harus memiliki relasi jabatan.");
            $this->assertEquals(
                $asn->jabatan->default_quota,
                $asn->quota_target,
                "ASN ID {$asn->id} memiliki quota_target {$asn->quota_target} yang tidak sesuai dengan default jabatan {$asn->jabatan->default_quota}"
            );
        }
    }
}
