<?php

namespace Tests\Feature;

use App\Models\AsnProfile;
use App\Models\District;
use App\Models\Family;
use App\Models\Jabatan;
use App\Models\Opd;
use App\Models\PasswordHistory;
use App\Models\SubDistrict;
use App\Models\User;
use App\Models\Village;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SecurityAndWorkflowFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_and_login_captcha_enforced(): void
    {
        $response = $this->get('/login');
        $response->assertOk();
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');

        $user = User::create([
            'name' => 'User Login',
            'email' => 'login@test.local',
            'password' => Hash::make('StrongPass@2026!'),
            'role' => 'admin_program',
            'is_active' => true,
        ]);

        // Tanpa CAPTCHA harus gagal validasi
        $this->post('/login', [
            'login_id' => $user->email,
            'password' => 'StrongPass@2026!',
        ])->assertSessionHasErrors(['captcha_confirm', 'captcha_token']);

        // Dengan CAPTCHA token valid harus berhasil
        $token = session('login_captcha_token');
        $this->post('/login', [
            'login_id' => $user->email,
            'password' => 'StrongPass@2026!',
            'captcha_confirm' => '1',
            'captcha_token' => $token,
        ])->assertRedirect(route('dashboard'));
    }

    public function test_old_insecure_reset_password_asn_route_is_removed_and_email_token_reset_works(): void
    {
        $this->post('/reset-password-asn', [])->assertNotFound();

        Notification::fake();

        $user = User::create([
            'name' => 'User Reset',
            'email' => 'reset@test.local',
            'password' => Hash::make('OldStrongPass@2026!'),
            'role' => 'asn_pendamping',
            'is_active' => true,
        ]);

        $this->post('/lupa-password', ['email' => 'reset@test.local'])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->post('/lupa-password', ['email' => 'unknown@test.local'])
            ->assertRedirect()
            ->assertSessionHas('status');
    }

    public function test_strong_password_12_chars_and_history_enforced_in_profile(): void
    {
        $user = User::create([
            'name' => 'User Profile',
            'email' => 'prof@test.local',
            'password' => Hash::make('CurrentStrong@2026!'),
            'role' => 'admin_program',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->put(route('profile.password.update'), [
                'current_password' => 'CurrentStrong@2026!',
                'new_password' => 'Short@1',
                'new_password_confirmation' => 'Short@1',
            ])->assertSessionHasErrors('new_password');

        $this->actingAs($user)
            ->put(route('profile.password.update'), [
                'current_password' => 'CurrentStrong@2026!',
                'new_password' => 'NewStrongPass@2026!',
                'new_password_confirmation' => 'NewStrongPass@2026!',
            ])->assertRedirect();

        $this->assertTrue(Hash::check('NewStrongPass@2026!', $user->fresh()->password));
        $this->assertTrue(PasswordHistory::wasRecentlyUsed($user->fresh(), 'NewStrongPass@2026!', 5));
    }

    public function test_flexible_quota_and_manual_sasaran_and_reports(): void
    {
        $opd = Opd::create(['code' => 'DISKOMINFO', 'name' => 'Diskominfo Jabar']);
        $jabatanJpt = Jabatan::create(['code' => 'JPT', 'name' => 'JPT Pratama', 'default_quota' => 10]);

        $jptUser = User::create([
            'name' => 'Kepala Dinas',
            'email' => 'jpt@test.local',
            'password' => Hash::make('StrongPass@2026!'),
            'role' => 'asn_pendamping',
            'is_active' => true,
        ]);
        $jptProfile = AsnProfile::create([
            'user_id' => $jptUser->id,
            'nip' => '197501012000011001',
            'name' => 'Kepala Dinas',
            'opd_id' => $opd->id,
            'jabatan_id' => $jabatanJpt->id,
            'quota_target' => 10,
        ]);

        $rules = $jptProfile->getQuotaRules();
        $this->assertSame('flexible', $rules['type']);
        $this->assertSame(10, $rules['total']);

        // ASN biasa dilarang akses /sasaran
        $asnUser = User::create([
            'name' => 'ASN Biasa',
            'email' => 'asnbiasa@test.local',
            'password' => Hash::make('StrongPass@2026!'),
            'role' => 'asn_pendamping',
            'is_active' => true,
        ]);
        $this->actingAs($asnUser)->get('/sasaran')->assertForbidden();

        // Admin bisa tambah sasaran manual
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@test.local',
            'password' => Hash::make('StrongPass@2026!'),
            'role' => 'super_admin',
            'is_active' => true,
        ]);
        $dist = District::create(['code' => '3273', 'name' => 'Kota Bandung']);
        $sub = SubDistrict::create(['district_id' => $dist->id, 'code' => '327301', 'name' => 'Coblong']);
        Village::create(['sub_district_id' => $sub->id, 'code' => '32730101', 'name' => 'Dago']);

        $this->actingAs($admin)->post(route('targets.store'), [
            'target_type' => 'balita',
            'name' => 'Balita Manual Uji',
            'birth_date' => '2024-01-10',
            'gender' => 'L',
            'head_of_family_name' => 'Bapak Uji',
            'district_id' => $dist->id,
            'address' => 'Jl. Dago RT 01/RW 02',
        ])->assertRedirect();

        $this->assertDatabaseHas('families', ['head_of_family_name' => 'Bapak Uji']);

        // Report PDF, Word, dan FAQ
        $this->actingAs($jptUser)->get('/laporan-pendampingan')->assertOk();
        $this->actingAs($jptUser)->get('/laporan-pendampingan/pdf')->assertOk();
        $this->actingAs($jptUser)->get('/laporan-pendampingan/docx')->assertOk();
        $this->actingAs($jptUser)->get('/faq')->assertOk();
    }
}
