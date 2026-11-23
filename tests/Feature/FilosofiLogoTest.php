<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\AsnProfile;
use App\Models\Opd;
use App\Models\Jabatan;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class FilosofiLogoTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Memastikan rute publik filosofi logo dapat diakses oleh guest (200 OK) beserta fitur interaktifnya.
     */
    public function test_guest_can_access_filosofi_logo_page(): void
    {
        $response = $this->get(route('filosofi.logo'));

        $response->assertStatus(200);
        $response->assertSee('Filosofi Logo');
        $response->assertSee('SIPENDAMPING');
        $response->assertSee('Bedah Titik Interaktif Logo');
        $response->assertSee('selectHotspot');
        $response->assertSee('Varian Horizontal Resmi');
        $response->assertSee('Kolaborasi Tripartit');
        $response->assertSee('Tunas Tri-Harmoni');
        $response->assertSee('switchShowcaseLogo');
        $response->assertSee('logo-sipendamping-horizontal.png');
        $response->assertSee('logo-sipendamping-emblem.png');
        $response->assertDontSee('Panduan Penggunaan Logo Resmi (Do\'s & Don\'ts)', false);
        $response->assertDontSee('ANJURAN (DO\'S)', false);
        $response->assertDontSee('LARANGAN (DON\'TS)', false);
        $response->assertSee('copyColorCode');
        $response->assertSee('Ibu Hamil KEK');
        $response->assertSee('Balita Ceria');
        $response->assertSee('ASN Pendamping');
        $response->assertSee('Dekapan Hati & Tangan', false);
        $response->assertSee('Tunas Daun Bertumbuh');
        $response->assertSee('Hijau Toska Sehat');
        $response->assertSee('Kuning Emas Jabar');
        $response->assertSee('Jabar Merawat Navy');
        $response->assertSee('Maternal Rose Pink');
        $response->assertSee('Jemput Bola');
        $response->assertSee('Akuntabel');
        $response->assertSee('Berdampak');
        $response->assertSee('Asih & Asuh', false);
        $response->assertSee('Responsif');
        $response->assertSee('Di balik setiap angka stunting ada senyum anak');
    }

    /**
     * Memastikan user terotentikasi dapat mengakses halaman filosofi logo.
     */
    public function test_authenticated_user_can_access_filosofi_logo(): void
    {
        $user = User::factory()->create([
            'role' => 'asn_pendamping',
        ]);

        $response = $this->actingAs($user)->get(route('filosofi.logo'));

        $response->assertStatus(200);
        $response->assertSee('Dashboard Utama');
    }

    /**
     * Memastikan halaman login memiliki tautan ke Filosofi Logo.
     */
    public function test_login_page_contains_link_to_filosofi_logo(): void
    {
        $response = $this->get(route('login'));

        $response->assertStatus(200);
        $response->assertSee(route('filosofi.logo'));
        $response->assertSee('Filosofi & Identitas Logo', false);
    }

    /**
     * Memastikan sidebar dan navbar dashboard memiliki menu Filosofi Logo.
     */
    public function test_dashboard_layout_contains_filosofi_logo_menu(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin_program',
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertSee(route('filosofi.logo'));
        $response->assertSee('Filosofi Logo');
    }
}
