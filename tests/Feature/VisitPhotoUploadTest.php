<?php

namespace Tests\Feature;

use App\Models\AsnProfile;
use App\Models\Assignment;
use App\Models\District;
use App\Models\Family;
use App\Models\Jabatan;
use App\Models\Opd;
use App\Models\SubDistrict;
use App\Models\User;
use App\Models\Village;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VisitPhotoUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_asn_can_upload_visit_proof_photo_from_dashboard_modal_and_view_it_on_visits_page(): void
    {
        Storage::fake('public');

        $jabatan = Jabatan::create(['code' => 'JF_MUDA', 'name' => 'JF Ahli Muda', 'default_quota' => 1]);
        $opd = Opd::create(['code' => 'DINKES', 'name' => 'Dinas Kesehatan Provinsi Jawa Barat']);
        $district = District::create(['code' => '3273', 'name' => 'Kota Bandung']);
        $subDistrict = SubDistrict::create(['district_id' => $district->id, 'code' => '327301', 'name' => 'Coblong']);
        $village = Village::create(['sub_district_id' => $subDistrict->id, 'code' => '3273011001', 'name' => 'Dago']);

        $user = User::factory()->create([
            'name' => 'ASN Penguji',
            'email' => 'asn.visit@jabarprov.go.id',
            'role' => 'asn_pendamping',
            'is_active' => true,
            'password_changed_at' => now(),
        ]);

        $profile = AsnProfile::create([
            'user_id' => $user->id,
            'nip' => '198501012010011009',
            'name' => 'ASN Penguji',
            'jabatan_id' => $jabatan->id,
            'opd_id' => $opd->id,
            'district_id' => $district->id,
            'sub_district_id' => $subDistrict->id,
            'village_id' => $village->id,
            'quota_target' => 1,
            'status_asn' => 'pns',
        ]);

        $family = Family::create([
            'family_card_number' => '3273010101010088',
            'head_of_family_name' => 'Keluarga Sherin',
            'address' => 'Cangkuang Kulon',
            'village_id' => $village->id,
            'economic_status' => 'desil_1',
            'is_poor_family' => true,
            'bpjs_status' => 'pbi_apbn',
        ]);

        $assignment = Assignment::create([
            'asn_profile_id' => $profile->id,
            'family_id' => $family->id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(56)->toDateString(),
            'status' => 'active',
        ]);

        // 1. Modal di Dashboard menampilkan input choose file bukti kunjungan rumah
        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Upload Bukti Foto Kunjungan Rumah')
            ->assertSee('name="photo"', false);

        // 2. Upload foto kunjungan via modal dashboard (POST /aksi-asn/kunjungan)
        $fakePhoto = UploadedFile::fake()->image('bukti_kunjungan.jpg', 640, 480);

        $response = $this->actingAs($user)->post(route('asn.actions.visit'), [
            'assignment_id' => $assignment->id,
            'visit_date' => now()->toDateString(),
            'visit_type' => 'home_visit',
            'general_condition' => 'Balita sehat dan nafsu makan membaik',
            'identified_problems' => 'Tidak ada keluhan',
            'action_taken' => 'Edukasi gizi dan distribusi telur',
            'photo' => $fakePhoto,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status');

        $visit = Visit::first();
        $this->assertNotNull($visit);
        $this->assertNotNull($visit->photo_path);
        Storage::disk('public')->assertExists($visit->photo_path);

        // 3. Halaman Log Kunjungan menampilkan thumbnail bukti foto
        $this->actingAs($user)
            ->get(route('visits.index'))
            ->assertStatus(200)
            ->assertSee('Bukti Foto')
            ->assertSee('storage/' . $visit->photo_path);
    }
}
