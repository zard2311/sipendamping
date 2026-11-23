<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\AsnProfile;
use App\Models\Jabatan;
use Illuminate\Foundation\Testing\RefreshDatabase;

class PanduanPendampinganTest extends TestCase
{
    public function test_guest_is_redirected_to_login()
    {
        $response = $this->get(route('panduan.pendampingan'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_asn_can_access_panduan_pendampingan()
    {
        $asn = AsnProfile::with('user')->whereNotNull('user_id')->first();
        $this->assertNotNull($asn);
        $user = $asn->user;

        $response = $this->actingAs($user)->get(route('panduan.pendampingan'));


        $response->assertStatus(200);
        $response->assertSee('Alur');
        $response->assertSee('Pemetaan Domisili');
        $response->assertSee('Kunjungan Rumah Perdana');
        $response->assertSee('Distribusi Rutin 2 Butir Telur/Hari');
        $response->assertSee('28 Butir');
        $response->assertSee('Selesai Pendampingan');

    }
}
