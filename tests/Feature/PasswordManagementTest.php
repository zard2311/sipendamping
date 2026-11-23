<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\AsnProfile;
use Illuminate\Support\Facades\Hash;

class PasswordManagementTest extends TestCase
{
    public function test_login_page_contains_password_modal_and_link(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('Ganti / Lupa Sandi?');
        $response->assertSee('modalChangePassword');
        $response->assertSee('NIP ASN');
        $response->assertDontSee('NIP ASN / Alamat Email');
        $response->assertSee('Masukkan 18 Digit NIP ASN');
    }

    public function test_change_password_page_renders_successfully(): void
    {
        $response = $this->get('/ganti-password');
        $response->assertStatus(200);
        $response->assertSee('Pengaturan Kata Sandi');
    }

    public function test_user_can_change_password_with_valid_old_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('password-lama'),
            'role' => 'asn_pendamping',
            'is_active' => true,
        ]);

        $response = $this->post('/ganti-password', [
            'login_id' => $user->email,
            'old_password' => 'password-lama',
            'new_password' => 'password-baru-123',
            'new_password_confirmation' => 'password-baru-123',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHas('status');

        $user->refresh();
        $this->assertTrue(Hash::check('password-baru-123', $user->password));

        $user->delete();
    }

    public function test_user_can_reset_password_with_matching_nip_and_email(): void
    {
        $unique = uniqid();
        $email = "test.asn.{$unique}@jabarprov.go.id";
        $nip = "1999" . rand(10000000000000, 99999999999999);

        $user = User::factory()->create([
            'email' => $email,
            'password' => Hash::make('old-password'),
            'role' => 'asn_pendamping',
            'is_active' => true,
        ]);

        $opd = \App\Models\Opd::first();
        $jabatan = \App\Models\Jabatan::first();

        $profile = AsnProfile::create([
            'user_id' => $user->id,
            'nip' => $nip,
            'name' => 'Testing ASN Reset',
            'jabatan_id' => $jabatan->id,
            'opd_id' => $opd->id,
            'quota_target' => 1,
            'domicile_address' => 'Bandung',
        ]);

        $response = $this->post('/reset-password-asn', [
            'nip' => $nip,
            'email' => $email,
            'new_password' => 'new-secret-999',
            'new_password_confirmation' => 'new-secret-999',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHas('status');

        $user->refresh();
        $this->assertTrue(Hash::check('new-secret-999', $user->password));

        $profile->forceDelete();
        $user->delete();
    }

    public function test_change_password_fails_with_wrong_old_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('correct-password'),
            'role' => 'asn_pendamping',
            'is_active' => true,
        ]);

        $response = $this->from('/ganti-password')->post('/ganti-password', [
            'login_id' => $user->email,
            'old_password' => 'wrong-password',
            'new_password' => 'new-password-123',
            'new_password_confirmation' => 'new-password-123',
        ]);

        $response->assertRedirect('/ganti-password');
        $response->assertSessionHasErrors('change_error');

        $user->delete();
    }
}
