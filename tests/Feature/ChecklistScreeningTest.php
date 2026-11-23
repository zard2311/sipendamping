<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Assignment;
use App\Models\ChecklistAssessment;

class ChecklistScreeningTest extends TestCase
{
    public function test_skrining_button_opens_daftar_tilik_modal_and_can_be_saved(): void
    {
        $asnUser = User::where('role', 'asn_pendamping')->whereHas('asnProfile.assignments')->first();
        $this->assertNotNull($asnUser, 'ASN user with active assignment must exist in test DB');

        $this->actingAs($asnUser);

        $assignment = Assignment::where('asn_profile_id', $asnUser->asnProfile->id)
            ->where('status', 'active')
            ->first();
        $this->assertNotNull($assignment);

        // 1. Visit Dashboard ASN
        $response = $this->get('/dashboard');
        $response->assertStatus(200);

        // Verify button opens modalDaftarTilik instead of redirecting to /peran-asn
        $response->assertSee('data-bs-target="#modalDaftarTilik' . $assignment->id . '"', false);
        $response->assertDontSee('href="http://localhost/peran-asn" class="btn btn-sm btn-outline-primary rounded-pill px-3"', false);

        // Verify modal content corresponds to the specific target type (Bumil KEK vs Balita Gizi Kurang)
        $isBumil = $assignment->items->where('target_type', 'pregnant_mother')->isNotEmpty();
        if ($isBumil) {
            $response->assertSee('IBU HAMIL KEK / RISIKO KEK');
            $response->assertSee('A. IDENTITAS PEMANTAUAN IBU HAMIL');
            $response->assertSee('1. DUKUNGAN DAN KONDISI KELUARGA');
            $response->assertSee('2. DUKUNGAN KONSUMSI MAKANAN DAN TELUR PROGRAM');
            $response->assertSee('C. CATATAN SINGKAT DAN TINDAK LANJUT');
        } else {
            $response->assertSee('BALITA GIZI KURANG');
            $response->assertSee('A. IDENTITAS SASARAN BALITA');
            $response->assertSee('I. KUNJUNGAN DAN PENDAMPINGAN KELUARGA');
            $response->assertSee('II. KEPATUHAN KONSUMSI INTERVENSI PANGAN');
            $response->assertSee('C. REKAPITULASI PERKEMBANGAN BALITA');
            $response->assertSee('D. HASIL PENDAMPINGAN DAN TINDAK LANJUT');
        }
        $response->assertSee('Simpan Daftar Tilik');

        // 2. Submit Checklist Assessment
        $postData = [
            'assignment_id' => $assignment->id,
            'assessment_date' => now()->format('Y-m-d'),
            'answers' => [
                1 => ['status' => 'ya', 'notes' => 'Kunjungan rutin'],
                5 => ['status' => 'ya', 'notes' => 'Telur diterima rutin'],
            ],
            'rekap_bb_akhir' => 8.7,
            'rekap_tb_akhir' => 75.5,
            'rekap_kepatuhan_konsumsi' => 'Sangat Patuh',
            'temuan_utama' => 'Kondisi anak aktif dan nafsu makan membaik.',
            'kendala_options' => ['Sasaran sulit makan / GTM'],
            'tindak_lanjut' => 'Edukasi variasi olahan telur bersama keluarga.',
            'pihak_terlibat' => ['Keluarga', 'Kader Posyandu'],
            'jadwal_berikutnya' => now()->addDays(7)->format('Y-m-d'),
        ];

        $postResponse = $this->from('/dashboard')->post(route('checklist.store'), $postData);
        $postResponse->assertRedirect('/dashboard');
        $postResponse->assertSessionHas('status', 'Daftar Tilik Pemantauan Pendampingan ASN berhasil disimpan!');

        // Verify record in database
        $assessment = ChecklistAssessment::where('assignment_id', $assignment->id)->latest()->first();
        $this->assertNotNull($assessment);
        $this->assertEquals('Kondisi anak aktif dan nafsu makan membaik.', $assessment->temuan_utama);

        // 3. Re-visit Dashboard to see the filled date indicator
        $responseAfter = $this->get('/dashboard');
        $responseAfter->assertStatus(200);
        $responseAfter->assertSee('modalDaftarTilik' . $assignment->id);
        $responseAfter->assertSee(now()->format('d/m/Y'));

        // Clean up created assessment to leave DB clean
        $assessment->delete();
    }

    public function test_modal_daftar_tilik_renders_correct_format_for_both_bumil_and_balita(): void
    {
        $admin = User::where('role', 'super_admin')->first();
        $this->actingAs($admin);

        // Cari assignment dengan bumil
        $assignBumil = Assignment::whereHas('items', function ($q) {
            $q->where('target_type', 'pregnant_mother');
        })->with(['items.pregnantMother.member', 'items.child.member', 'family.village', 'asnProfile.opd', 'checklistAssessments'])->first();

        if ($assignBumil) {
            $viewBumil = view('interventions.partials.modal-daftar-tilik', ['assign' => $assignBumil])->render();
            $this->assertStringContainsString('DAFTAR TILIK PEMANTAUAN PENDAMPINGAN ASN — IBU HAMIL KEK', $viewBumil);
            $this->assertStringContainsString('1. DUKUNGAN DAN KONDISI KELUARGA', $viewBumil);
            $this->assertStringContainsString('2. DUKUNGAN KONSUMSI MAKANAN DAN TELUR PROGRAM', $viewBumil);
            $this->assertStringContainsString('3. PEMERIKSAAN KEHAMILAN DAN TINDAK LANJUT', $viewBumil);
            $this->assertStringContainsString('4. DUKUNGAN KELUARGA DAN KEBIASAAN SEHAT', $viewBumil);
            $this->assertStringContainsString('5. KOORDINASI DAN PENCATATAN', $viewBumil);
            $this->assertStringContainsString('PENGUKURAN LILA & EVALUASI GIZI BUMIL', $viewBumil);
        }

        // Cari assignment dengan balita
        $assignBalita = Assignment::whereHas('items', function ($q) {
            $q->where('target_type', 'child');
        })->with(['items.pregnantMother.member', 'items.child.member', 'family.village', 'asnProfile.opd', 'checklistAssessments'])->first();

        if ($assignBalita) {
            $viewBalita = view('interventions.partials.modal-daftar-tilik', ['assign' => $assignBalita])->render();
            $this->assertStringContainsString('DAFTAR TILIK PEMANTAUAN PENDAMPINGAN ASN — BALITA GIZI KURANG', $viewBalita);
            $this->assertStringContainsString('I. KUNJUNGAN DAN PENDAMPINGAN KELUARGA', $viewBalita);
            $this->assertStringContainsString('II. KEPATUHAN KONSUMSI INTERVENSI PANGAN', $viewBalita);
            $this->assertStringContainsString('III. POLA MAKAN DAN ASUPAN BALITA', $viewBalita);
            $this->assertStringContainsString('IV. PEMANTAUAN PERTUMBUHAN DAN STATUS KESEHATAN', $viewBalita);
            $this->assertStringContainsString('V. POLA ASUH DAN PERILAKU HIDUP SEHAT', $viewBalita);
            $this->assertStringContainsString('VI. KOORDINASI DAN TINDAK LANJUT', $viewBalita);
            $this->assertStringContainsString('C. REKAPITULASI PERKEMBANGAN BALITA', $viewBalita);
            $this->assertStringContainsString('D. HASIL PENDAMPINGAN DAN TINDAK LANJUT', $viewBalita);
        }
    }

    public function test_multiple_screenings_can_be_saved_and_all_dates_appear_in_dashboard(): void
    {
        $asnUser = User::where('role', 'asn_pendamping')->whereHas('asnProfile.assignments')->first();
        $this->assertNotNull($asnUser);

        $this->actingAs($asnUser);

        $assignment = Assignment::where('asn_profile_id', $asnUser->asnProfile->id)
            ->where('status', 'active')
            ->first();
        $this->assertNotNull($assignment);

        // Bersihkan screening sebelumnya untuk assignment ini
        ChecklistAssessment::where('assignment_id', $assignment->id)->delete();

        $date1 = now()->subDays(7)->format('Y-m-d');
        $date2 = now()->format('Y-m-d');

        // Simpan skrining ke-1 (7 hari lalu)
        $this->post(route('checklist.store'), [
            'assignment_id' => $assignment->id,
            'assessment_date' => $date1,
            'answers' => [1 => ['status' => 'ya', 'notes' => 'Kunjungan pertama']],
            'kunjungan_ke' => 1,
            'temuan_utama' => 'Kunjungan minggu pertama'
        ])->assertSessionHas('status');

        // Simpan skrining ke-2 (hari ini)
        $this->post(route('checklist.store'), [
            'assignment_id' => $assignment->id,
            'assessment_date' => $date2,
            'answers' => [1 => ['status' => 'ya', 'notes' => 'Kunjungan kedua']],
            'kunjungan_ke' => 2,
            'temuan_utama' => 'Kunjungan minggu kedua'
        ])->assertSessionHas('status');

        $this->assertEquals(2, ChecklistAssessment::where('assignment_id', $assignment->id)->count());

        // Buka dashboard ASN dan cek apakah kedua tanggal muncul di bawah tombol Skrining
        $response = $this->get('/dashboard');
        $response->assertStatus(200);
        $response->assertSee(now()->subDays(7)->format('d/m/Y'));
        $response->assertSee(now()->format('d/m/Y'));
        $response->assertSee('2x');

        // Bersihkan data test
        ChecklistAssessment::where('assignment_id', $assignment->id)->delete();
    }
}
