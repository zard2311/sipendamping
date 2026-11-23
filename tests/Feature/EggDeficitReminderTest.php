<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\AsnProfile;
use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\Child;
use App\Models\Assignment;
use App\Models\AssignmentItem;
use App\Models\EggDistribution;
use App\Models\Opd;
use App\Models\Jabatan;
use App\Models\Village;
use Carbon\Carbon;

use Illuminate\Foundation\Testing\DatabaseTransactions;

class EggDeficitReminderTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-10-25 10:00:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_egg_compliance_calculation_and_deficit_reminder(): void
    {
        $opd = Opd::first();
        $jabatan = Jabatan::first();
        $village = Village::first();

        $uniq = uniqid();
        $user = User::factory()->create([
            'email' => "asn_telur_{$uniq}@example.com",
            'role' => 'asn_pendamping',
            'is_active' => true,
        ]);

        $asn = AsnProfile::create([
            'user_id' => $user->id,
            'nip' => "1999{$uniq}",
            'name' => "Pegawai Telur {$uniq}",
            'opd_id' => $opd->id,
            'jabatan_id' => $jabatan->id,
            'village_id' => $village->id,
        ]);

        $family = Family::create([
            'village_id' => $village->id,
            'family_card_number' => '3201' . rand(100000000000, 999999999999),
            'head_of_family_name' => "Keluarga Sasaran {$uniq}",
            'address' => 'Jl. Pengujian Telur No. 10',
            'economic_status' => 'desil_1',
            'latitude' => -6.8,
            'longitude' => 107.5,
        ]);

        $member = FamilyMember::create([
            'family_id' => $family->id,
            'nik' => '3201' . rand(100000000000, 999999999999),
            'name' => "Balita Uji {$uniq}",
            'gender' => 'P',
            'birth_date' => Carbon::now()->subMonths(18)->toDateString(),
            'relationship_status' => 'anak',
        ]);

        $child = Child::create([
            'family_member_id' => $member->id,
            'birth_weight' => 3.1,
            'birth_length' => 49.0,
            'overall_risk_level' => 'high',
        ]);

        // Start date 10 days ago (so today is day 10, inclusive: Oct 16 to Oct 25 = 10 days)
        $startDate = Carbon::now()->subDays(9)->toDateString(); // diff is 9 days, +1 = 10 days elapsed
        $assignment = Assignment::create([
            'asn_profile_id' => $asn->id,
            'family_id' => $family->id,
            'start_date' => $startDate,
            'end_date' => Carbon::now()->addMonths(3)->toDateString(),
            'status' => 'active',
            'assigned_by' => $user->id,
        ]);

        $item = AssignmentItem::create([
            'assignment_id' => $assignment->id,
            'target_type' => 'child',
            'target_id' => $child->id,
        ]);

        // Scenario: 10 days elapsed, expected eggs = 20 (10 days * 2 eggs/day).
        // ASN has only distributed 10 eggs.
        EggDistribution::create([
            'assignment_id' => $assignment->id,
            'child_id' => $child->id,
            'distribution_date' => Carbon::now()->subDays(5)->toDateString(),
            'quantity_given' => 10,
            'is_consumed_reported' => true,
        ]);

        $assignment->refresh();
        $status = $assignment->egg_compliance_status;

        $this->assertEquals(10, $status['days_elapsed']);
        $this->assertEquals(20, $status['expected_eggs']);
        $this->assertEquals(10, $status['actual_eggs']);
        $this->assertEquals(10, $status['deficit']);
        $this->assertTrue($status['is_deficit']);

        // Check ASN Dashboard View
        $response = $this->actingAs($user)->get(route('dashboard'));
        $response->assertStatus(200);
        $response->assertSee('Pengingat: Kekurangan Distribusi Telur Sasaran Dampingan');
        $response->assertSee('Kurang 10 Butir');
        $response->assertSee('Seharusnya Diterima (2 butir/hari):');
        $response->assertSee('20 Butir');

        // Check Eggs Distribution View
        $responseEggs = $this->actingAs($user)->get(route('eggs.index'));
        $responseEggs->assertStatus(200);
        $responseEggs->assertSee('Pengingat: Terdapat Sasaran yang Masih Kekurangan Distribusi Telur');
        $responseEggs->assertSee('Kurang 10 Butir');

        // Now add the remaining 10 eggs so total is 20
        EggDistribution::create([
            'assignment_id' => $assignment->id,
            'child_id' => $child->id,
            'distribution_date' => Carbon::now()->toDateString(),
            'quantity_given' => 10,
            'is_consumed_reported' => true,
        ]);

        $assignment->refresh();
        $newStatus = $assignment->egg_compliance_status;

        $this->assertEquals(20, $newStatus['actual_eggs']);
        $this->assertEquals(0, $newStatus['deficit']);
        $this->assertFalse($newStatus['is_deficit']);

        // Re-check dashboard: Deficit alert banner should no longer appear, status should be Terpenuhi
        $responseFulfilled = $this->actingAs($user)->get(route('dashboard'));
        $responseFulfilled->assertStatus(200);
        $responseFulfilled->assertDontSee('Pengingat: Kekurangan Distribusi Telur Sasaran Dampingan');
        $responseFulfilled->assertSee('Terpenuhi (20/20 butir)');
    }

    public function test_egg_delivery_method_and_proof_photo_upload(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $opd = Opd::first();
        $jabatan = Jabatan::first();
        $village = Village::first();

        $uniq = uniqid();
        $user = User::factory()->create([
            'email' => "asn_deliv_{$uniq}@example.com",
            'role' => 'asn_pendamping',
            'is_active' => true,
        ]);

        $asn = AsnProfile::create([
            'user_id' => $user->id,
            'nip' => "1998{$uniq}",
            'name' => "Pegawai Delivery {$uniq}",
            'opd_id' => $opd->id,
            'jabatan_id' => $jabatan->id,
            'village_id' => $village->id,
        ]);

        $family = Family::create([
            'village_id' => $village->id,
            'family_card_number' => '3201' . rand(100000000000, 999999999999),
            'head_of_family_name' => "Keluarga Delivery {$uniq}",
            'address' => 'Jl. Pengujian Delivery No. 12',
            'economic_status' => 'desil_1',
            'latitude' => -6.8,
            'longitude' => 107.5,
        ]);

        $member = FamilyMember::create([
            'family_id' => $family->id,
            'nik' => '3201' . rand(100000000000, 999999999999),
            'name' => "Balita Delivery {$uniq}",
            'gender' => 'L',
            'birth_date' => Carbon::now()->subMonths(12)->toDateString(),
            'relationship_status' => 'anak',
        ]);

        $child = Child::create([
            'family_member_id' => $member->id,
            'birth_weight' => 3.2,
            'birth_length' => 49.5,
            'overall_risk_level' => 'medium',
        ]);

        $assignment = Assignment::create([
            'asn_profile_id' => $asn->id,
            'family_id' => $family->id,
            'start_date' => Carbon::now()->subDays(3)->toDateString(),
            'end_date' => Carbon::now()->addMonths(3)->toDateString(),
            'status' => 'active',
            'assigned_by' => $user->id,
        ]);

        $item = AssignmentItem::create([
            'assignment_id' => $assignment->id,
            'target_type' => 'child',
            'target_id' => $child->id,
        ]);

        // Check forms contain new delivery method fields
        $responseDash = $this->actingAs($user)->get(route('dashboard'));
        $responseDash->assertSee('Konfirmasi Pengiriman Telur');
        $responseDash->assertSee('1. Diantar langsung ke sasaran');
        $responseDash->assertSee('2. Dikirim melalui kader');
        $responseDash->assertSee('Bukti Upload Foto Pengiriman Telur');

        // Submit distribution with proof photo and delivery method 'melalui_kader'
        $fakePhoto = \Illuminate\Http\UploadedFile::fake()->image('bukti_kirim.jpg');

        $responsePost = $this->actingAs($user)->post(route('asn.actions.egg'), [
            'assignment_id' => $assignment->id,
            'child_id' => $child->id,
            'distribution_date' => Carbon::now()->toDateString(),
            'quantity_given' => 6,
            'delivery_method' => 'melalui_kader',
            'proof_photo' => $fakePhoto,
            'notes' => 'Dititipkan ke Ibu Kader RT 02',
        ]);

        $responsePost->assertRedirect();

        $dist = EggDistribution::where('assignment_id', $assignment->id)->first();
        $this->assertNotNull($dist);
        $this->assertEquals('melalui_kader', $dist->delivery_method);
        $this->assertEquals('Dikirim melalui kader', $dist->delivery_method_label);
        $this->assertNotNull($dist->proof_photo_path);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($dist->proof_photo_path);

        // Check eggs index table displays 'Melalui Kader' and proof photo link
        $responseEggs = $this->actingAs($user)->get(route('eggs.index'));
        $responseEggs->assertSee('Melalui Kader');
        $responseEggs->assertSee('Bukti Foto');

        // Check sidebar navigation for ASN: ONLY shows Dashboard, Peran ASN, Keluarga Dampingan, Distribusi Telur, Log Kunjungan
        $responseDash->assertSee('Dashboard');
        $responseDash->assertSee('Peran ASN Pendamping');
        $responseDash->assertSee('href="' . route('targets.index') . '"', false);
        $responseDash->assertSee('Distribusi Telur');
        $responseDash->assertSee('Kunjungan Rumah');

        $responseDash->assertDontSee('Kelola ASN & Kuota');

        $responseDash->assertDontSee('Data Keluarga & Sasaran');
        $responseDash->assertDontSee('Rekap PMT & Telur ASN');
        $responseDash->assertDontSee('Alokasi Wilayah Domisili');
    }

    public function test_egg_recording_auto_populates_target_name_for_pregnant_mother(): void
    {
        $opd = Opd::first();
        $jabatan = Jabatan::first();
        $village = Village::first();

        $uniq = uniqid();
        $user = User::factory()->create([
            'email' => "asn_bumil_{$uniq}@example.com",
            'role' => 'asn_pendamping',
            'is_active' => true,
        ]);

        $asn = AsnProfile::create([
            'user_id' => $user->id,
            'nip' => "1997{$uniq}",
            'name' => "Pegawai Bumil {$uniq}",
            'opd_id' => $opd->id,
            'jabatan_id' => $jabatan->id,
            'village_id' => $village->id,
        ]);

        $family = Family::create([
            'village_id' => $village->id,
            'family_card_number' => '3201' . rand(100000000000, 999999999999),
            'head_of_family_name' => "Suami Bumil {$uniq}",
            'address' => 'Jl. Pengujian Bumil No. 9',
            'economic_status' => 'desil_1',
            'latitude' => -6.8,
            'longitude' => 107.5,
        ]);

        $member = FamilyMember::create([
            'family_id' => $family->id,
            'nik' => '3201' . rand(100000000000, 999999999999),
            'name' => "Ibu Hamil KEK {$uniq}",
            'gender' => 'P',
            'birth_date' => Carbon::now()->subYears(26)->toDateString(),
            'relationship_status' => 'ibu',
        ]);

        $bumil = \App\Models\PregnantMother::create([
            'family_member_id' => $member->id,
            'hpht' => '2026-03-03',
            'hpl' => '2026-12-08',
            'gestational_age_weeks_init' => 16,
            'pregnancy_number' => 1,
            'number_of_living_children' => 0,
            'initial_lila' => 21.5,
            'is_kek_indicator' => true,
            'status' => 'pregnant',
        ]);

        $assignment = Assignment::create([
            'asn_profile_id' => $asn->id,
            'family_id' => $family->id,
            'start_date' => Carbon::now()->subDays(2)->toDateString(),
            'end_date' => Carbon::now()->addMonths(3)->toDateString(),
            'status' => 'active',
            'assigned_by' => $user->id,
        ]);

        AssignmentItem::create([
            'assignment_id' => $assignment->id,
            'target_type' => 'pregnant_mother',
            'pregnant_mother_id' => $bumil->id,
        ]);

        // Verifikasi nama sasaran ibu hamil otomatis muncul di dropdown modal catat telur
        $responseDash = $this->actingAs($user)->get(route('dashboard'));
        $responseDash->assertStatus(200);
        $responseDash->assertSee("Ibu Hamil KEK {$uniq}");
        $responseDash->assertSee('Sasaran Penerima Telur');

        // Simpan catatan telur untuk ibu hamil
        $responsePost = $this->actingAs($user)->post(route('asn.actions.egg'), [
            'assignment_id' => $assignment->id,
            'pregnant_mother_id' => $bumil->id,
            'distribution_date' => Carbon::now()->toDateString(),
            'quantity_given' => 4,
            'delivery_method' => 'diantar_langsung',
            'notes' => 'Pemberian 4 butir telur untuk Ibu Hamil KEK',
        ]);

        $responsePost->assertRedirect();

        $dist = EggDistribution::where('assignment_id', $assignment->id)->first();
        $this->assertNotNull($dist);
        $this->assertEquals($bumil->id, $dist->pregnant_mother_id);
        $this->assertEquals(4, $dist->quantity_given);
        $this->assertStringContainsString("Ibu Hamil KEK {$uniq}", $dist->recipient_name);
    }
}
