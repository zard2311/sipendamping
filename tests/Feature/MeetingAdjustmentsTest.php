<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\AsnProfile;
use App\Models\Family;
use App\Models\Child;
use App\Models\PregnantMother;
use App\Models\Assignment;
use App\Models\AssignmentItem;
use App\Models\Opd;
use App\Models\Jabatan;

class MeetingAdjustmentsTest extends TestCase
{
    public function test_authenticated_pages_render_successfully(): void
    {
        $admin = User::where('role', 'super_admin')->first();
        $this->assertNotNull($admin);

        $this->actingAs($admin);

        // 1. Dashboard
        $response = $this->get('/dashboard');
        $response->assertStatus(200);

        // 2. Data Sasaran (Tab Balita & Tab Bumil)
        $response = $this->get('/sasaran?tab=gizi_kurang');
        $response->assertStatus(200);
        $response = $this->get('/sasaran?tab=bumil_kek');
        $response->assertStatus(200);

        // 3. Peran ASN Pendamping
        $response = $this->get('/peran-asn');
        $response->assertStatus(200);

        // 4. Rekap PMT & Telur ASN
        $response = $this->get('/intervensi');
        $response->assertStatus(200);

        // 5. Alokasi Wilayah Domisili
        $response = $this->get('/alokasi-wilayah');
        $response->assertStatus(200);

        // 6. Master Parameter & Intervensi
        $response = $this->get('/admin/master-parameter');
        $response->assertStatus(200);
        $response->assertSee('Katalog Intervensi Stunting');
        $response->assertSee('Katalog Tanda Bahaya');

        // 7. Kelola Data ASN (/admin/asn)
        $response = $this->get('/admin/asn');
        $response->assertStatus(200);
        $response->assertSee('Kelola ASN & Kuota Pendampingan', false);
    }

    public function test_quota_rules_and_target_locking(): void
    {
        $jpt = Jabatan::where('code', 'JPT')->first();
        $this->assertEquals(10, $jpt->default_quota);

        $jfMadya = Jabatan::where('code', 'JF_MADYA')->first();
        $this->assertEquals(5, $jfMadya->default_quota);

        $adminJabatan = Jabatan::where('code', 'ADMINISTRATOR')->first();
        $this->assertEquals(5, $adminJabatan->default_quota);

        $jfMuda = Jabatan::where('code', 'JF_MUDA')->first();
        $this->assertEquals(1, $jfMuda->default_quota);

        $jfUtama = Jabatan::where('code', 'JF_UTAMA')->first();
        $this->assertEquals(5, $jfUtama->default_quota);

        $pengawas = Jabatan::where('code', 'PENGAWAS')->first();
        $this->assertEquals(1, $pengawas->default_quota);

        $sekda = Jabatan::where('code', 'SEKDA')->first();
        $this->assertEquals(10, $sekda->default_quota);

        // Verify exact ASN counts matching spreadsheet (with minimum baseline)
        $this->assertEquals(352, AsnProfile::where('jabatan_id', $adminJabatan->id)->count());
        $this->assertGreaterThanOrEqual(628, AsnProfile::where('jabatan_id', $jfMadya->id)->count());
        $this->assertGreaterThanOrEqual(1289, AsnProfile::where('jabatan_id', $jfMuda->id)->count());
        $this->assertEquals(21, AsnProfile::where('jabatan_id', $jfUtama->id)->count());
        $this->assertGreaterThanOrEqual(51, AsnProfile::where('jabatan_id', $jpt->id)->count());
        $this->assertGreaterThanOrEqual(214, AsnProfile::where('jabatan_id', $pengawas->id)->count());
        $this->assertEquals(1, AsnProfile::where('jabatan_id', $sekda->id)->count());
        $this->assertGreaterThanOrEqual(2556, AsnProfile::count());

        // Test ASN Model Helper
        $asn = AsnProfile::first();
        $this->assertNotNull($asn);
        $rules = $asn->getQuotaRules();
        $this->assertIsArray($rules);
        $this->assertArrayHasKey('total', $rules);
        $this->assertArrayHasKey('gizi_kurang', $rules);
        $this->assertArrayHasKey('bumil_kek', $rules);
    }

    public function test_unassigned_asn_tab_and_export(): void
    {
        $admin = User::where('role', 'super_admin')->first();
        $this->actingAs($admin);

        // 1. Check tab unassigned loads successfully
        $response = $this->get('/alokasi-wilayah?tab=unassigned');
        $response->assertStatus(200);
        $response->assertSee('Daftar ASN yang Belum Memilih Sasaran');
        $response->assertSee('Filter & Pencarian ASN Belum Memilih Sasaran', false);

        // 2. Check search by NIP
        $sampleAsn = AsnProfile::first();
        $responseFiltered = $this->get('/alokasi-wilayah?tab=unassigned&unassigned_nip=' . $sampleAsn->nip);
        $responseFiltered->assertStatus(200);
        $responseFiltered->assertSee($sampleAsn->name);

        // 3. Check CSV Export
        $exportResponse = $this->get('/alokasi-wilayah/export-unassigned');
        $exportResponse->assertStatus(200);
        $this->assertTrue(str_contains((string) $exportResponse->headers->get('content-disposition'), 'asn_belum_memilih_sasaran_'));
    }

    public function test_admin_sidebar_has_no_duplicate_menu_items(): void
    {
        $admin = User::where('role', 'super_admin')->first();
        $this->actingAs($admin);

        $response = $this->get('/dashboard');
        $response->assertStatus(200);

        $content = $response->getContent();

        // Ambil blok sidebar
        $this->assertStringContainsString('class="sidebar-nav"', $content);
        preg_match('/<nav class="sidebar-nav">(.*?)<\/nav>/s', $content, $matches);
        $sidebarHtml = $matches[1] ?? '';

        // Pastikan setiap menu unik hanya muncul tepat 1 kali di sidebar
        $this->assertEquals(1, substr_count($sidebarHtml, 'Kelola ASN & Kuota'));
        $this->assertEquals(1, substr_count($sidebarHtml, 'Data Keluarga & Sasaran'));
        $this->assertEquals(1, substr_count($sidebarHtml, 'Alokasi Wilayah Domisili'));
        $this->assertEquals(0, substr_count($sidebarHtml, 'Alokasi Dampingan'));
    }

    public function test_allocation_percentage_precision_shows_accurate_figures(): void
    {
        $admin = User::where('role', 'super_admin')->first();
        $this->actingAs($admin);

        $response = $this->get('/alokasi-wilayah');
        $response->assertStatus(200);

        // Ketika ada ASN yang sudah memilih sasaran, persentase tidak boleh 0%
        $totalAssigned = AsnProfile::whereHas('activeAssignments')->count();
        $totalUnassigned = AsnProfile::whereDoesntHave('activeAssignments')->count();
        $totalAsn = $totalAssigned + $totalUnassigned;

        if ($totalAssigned > 0 && $totalAsn > 0) {
            $expectedAssignedPct = number_format(($totalAssigned / $totalAsn) * 100, 2) . '%';
            $expectedUnassignedPct = number_format(($totalUnassigned / $totalAsn) * 100, 2) . '%';

            $response->assertSee($expectedAssignedPct);
            $response->assertSee($expectedUnassignedPct);
            $response->assertDontSee("({$totalAssigned} (0%))");
        }
    }

    public function test_jpt_kepala_dinas_sees_opd_monitoring_dashboard(): void
    {
        $vini = User::find(8);
        $this->assertNotNull($vini);
        $this->assertTrue($vini->isJpt());
        $this->assertTrue($vini->isPimpinan());

        $response = $this->actingAs($vini)->get('/dashboard');
        $response->assertStatus(200);

        // Memastikan melihat Dashboard Khusus JPT / Pimpinan OPD
        $response->assertSee('Dashboard Jabatan Pimpinan Tinggi (JPT)');
        $response->assertSee('Dinas Kesehatan Provinsi Jawa Barat');
        $response->assertSee('Pemantauan ASN Dinas Kesehatan Provinsi Jawa Barat');
        $response->assertSee('Pendampingan Mandiri Saya (Kuota JPT)');
        $response->assertSee('Daftar Pegawai ASN Dinas Kesehatan', false);
        
        // Memastikan sidebar navigasi menyediakan menu monitoring dinas dan pendampingan JPT
        $response->assertSee('Dashboard Monitoring Dinas');
        $response->assertSee('Alokasi Wilayah Domisili');
        $response->assertDontSee('Kelola ASN & Kuota');
        $response->assertSee('Rekap PMT & Telur Dinas', false);
        $response->assertSee('Pilih Sasaran Mandiri JPT');
        $response->assertSee('Data Semua Sasaran');

        // Memastikan ada kolom pemantauan distribusi telur dan log kunjungan rumah per pegawai
        $response->assertSee('Distribusi Telur');
        $response->assertSee('Log Kunjungan Rumah');
        $response->assertSee('Log Kinerja ASN');
    }

    public function test_jpt_kepala_dinas_sees_opd_rekap_pmt_telur(): void
    {
        $vini = User::find(8);
        $this->assertNotNull($vini);

        $response = $this->actingAs($vini)->get('/intervensi');
        $response->assertStatus(200);

        // Rekap PMT Dinas harus menampilkan pegawai dinas yang memiliki sasaran (misal ANI KARTINI)
        $response->assertSee('Rekap Pemberian PMT dan Telur oleh ASN');
        $response->assertSee('Dinas Kesehatan Provinsi Jawa Barat');
        $response->assertSee('ANI KARTINI, ST., M.Kom.');
        $response->assertDontSee('Belum ada catatan pendampingan yang sesuai dengan filter pencarian.');
    }

    public function test_jpt_kepala_dinas_or_badan_allocation_recap_is_scoped_to_their_opd(): void
    {
        $dedi = User::where('name', 'like', '%DEDI SUPANDI%')->first(); // Dr. H. Dedi Supandi (Kepala BKD)
        $this->assertNotNull($dedi);

        $response = $this->actingAs($dedi)->get(route('allocations.index'));
        $response->assertStatus(200);

        // Header Card harus menampilkan nama BKD dan jumlah pegawai BKD (41), bukan se-Jabar (2.558)
        $response->assertSee('Total Pegawai (Badan Kepegawaian Daerah)');
        $response->assertSee('41');
        $response->assertDontSee('Total Pegawai ASN (Jabar)');

        // Tab badge harus mencerminkan pegawai BKD
        $response->assertSee('Daftar ASN yang Sudah Memilih Sasaran');
        $response->assertSee('Daftar ASN yang Belum Memilih Sasaran');
    }

    public function test_kelola_asn_is_only_accessible_to_admin_and_forbidden_for_asn_and_kepala_dinas(): void
    {
        // 1. Regular ASN Pendamping
        $regularAsn = User::where('role', 'asn_pendamping')->whereHas('asnProfile', function ($q) {
            $q->whereDoesntHave('jabatan', function ($j) {
                $j->whereIn('code', ['JPT', 'SEKDA']);
            });
        })->first();
        $this->assertNotNull($regularAsn);

        $response = $this->actingAs($regularAsn)->get('/admin/asn');
        $response->assertStatus(403);

        $dashboardResponse = $this->actingAs($regularAsn)->get('/dashboard');
        $dashboardResponse->assertStatus(200);
        $dashboardResponse->assertDontSee('Kelola ASN & Kuota');

        // 2. Kepala Dinas / Kepala Badan (JPT)
        $jpt = User::find(8); // Dr. Vini (Kadinkes)
        $this->assertNotNull($jpt);

        $response = $this->actingAs($jpt)->get('/admin/asn');
        $response->assertStatus(403);

        $dashboardResponse = $this->actingAs($jpt)->get('/dashboard');
        $dashboardResponse->assertDontSee('Kelola ASN & Kuota');
        $dashboardResponse->assertDontSee('Data Pegawai & Kuota Dinas');

        // 3. Admin Program / Super Admin
        $admin = User::where('role', 'super_admin')->first();
        $this->assertNotNull($admin);

        $response = $this->actingAs($admin)->get('/admin/asn');
        $response->assertStatus(200);
        $response->assertSee('Kelola ASN & Kuota Pendampingan', false);

        $dashboardResponse = $this->actingAs($admin)->get('/dashboard');
        $dashboardResponse->assertSee('Kelola ASN & Kuota', false);
    }
}
