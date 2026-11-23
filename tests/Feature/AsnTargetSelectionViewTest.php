<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\AsnProfile;
use App\Models\Opd;
use App\Models\Jabatan;
use App\Models\Village;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class AsnTargetSelectionViewTest extends TestCase
{
    use DatabaseTransactions;

    public function test_asn_pendamping_directly_sees_target_selection_without_asn_list_table(): void
    {
        $opd = Opd::first();
        $jabatan = Jabatan::first();
        $village = Village::first();

        $uniq = uniqid();
        $user = User::factory()->create([
            'email' => "asn_selection_{$uniq}@example.com",
            'role' => 'asn_pendamping',
            'is_active' => true,
        ]);

        AsnProfile::create([
            'user_id' => $user->id,
            'nip' => "1995{$uniq}",
            'name' => "ASN Pendamping {$uniq}",
            'opd_id' => $opd->id,
            'jabatan_id' => $jabatan->id,
            'village_id' => $village->id,
            'domicile_address' => 'Jl. Merdeka No. 10',
        ]);

        $response = $this->actingAs($user)->get(route('allocations.index'));

        $response->assertStatus(200);

        // Header disesuaikan untuk ASN
        $response->assertSee('Pilih Sasaran Dampingan');
        $response->assertSee('Profil dan Ketentuan Kuota Anda');

        // Langsung melihat sasaran / rekomendasi
        $response->assertSee('Rekomendasi Sasaran Terdekat');
        $response->assertSee('Filter Pencarian Sasaran');

        // Kolom Skor Kedekatan diganti dengan Wilayah Kerja Puskesmas / Posyandu
        $response->assertSee('Wilayah Kerja Puskesmas / Posyandu');
        $response->assertDontSee('Skor Kedekatan');

        // TIDAK menampilkan tabel rekap ASN yang membingungkan ASN
        $response->assertDontSee('Total Pegawai ASN (Jabar)');
        $response->assertDontSee('Daftar ASN yang Belum Memilih Sasaran');
        $response->assertDontSee('Filter & Pencarian ASN Belum Memilih Sasaran');
        $response->assertDontSee('Daftar ASN yang Sudah Memilih Sasaran');
    }

    public function test_admin_still_sees_full_recap_and_tabs(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin_test_' . uniqid() . '@example.com',
            'role' => 'admin_program',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->get(route('allocations.index'));

        $response->assertStatus(200);
        $response->assertSee('Total Pegawai ASN (Jabar)');
        $response->assertSee('Daftar ASN yang Belum Memilih Sasaran');
        $response->assertSee('Daftar ASN yang Sudah Memilih Sasaran');
    }

    public function test_target_name_case_and_parent_or_spouse_format(): void
    {
        $opd = Opd::first();
        $jabatan = Jabatan::first();
        $village = Village::first();

        $uniq = uniqid();
        $user = User::factory()->create([
            'email' => "asn_fmt_{$uniq}@example.com",
            'role' => 'asn_pendamping',
            'is_active' => true,
        ]);

        AsnProfile::create([
            'user_id' => $user->id,
            'nip' => "1994{$uniq}",
            'name' => "Pegawai Format {$uniq}",
            'opd_id' => $opd->id,
            'jabatan_id' => $jabatan->id,
            'village_id' => $village->id,
            'domicile_address' => 'Jl. Braga',
        ]);

        // Cek halaman pencarian atau rekomendasi
        $response = $this->actingAs($user)->get(route('allocations.index', ['tab' => 'mandiri']));

        $response->assertStatus(200);
        // Memastikan tabel memiliki kolom 'Sasaran & Jenis Kasus'
        $response->assertSee('Sasaran & Jenis Kasus', false);
        // Memastikan ada label suami atau orang tua di dalam baris sasaran
        $content = $response->getContent();
        $hasParentOrSpouse = str_contains($content, 'Suami:') || str_contains($content, 'Orang Tua:');
        $this->assertTrue($hasParentOrSpouse);
    }

    public function test_target_filter_provides_all_27_west_java_districts(): void
    {
        $admin = User::where('role', 'super_admin')->first() ?? User::factory()->create([
            'role' => 'super_admin',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->get(route('targets.index'));

        $response->assertStatus(200);

        // Memastikan ke-27 nama Kab/Kota Jawa Barat tersedia dalam filter sasaran
        $districts = \App\Models\District::all();
        $this->assertCount(27, $districts);

        foreach ($districts as $district) {
            $response->assertSee($district->name);
        }
    }

    public function test_all_unassigned_targets_are_browsable_and_paginated(): void
    {
        $opd = Opd::first();
        $jabatan = Jabatan::first();
        $village = Village::first();

        $uniq = uniqid();
        $user = User::factory()->create([
            'email' => "asn_all_targets_{$uniq}@example.com",
            'role' => 'asn_pendamping',
            'is_active' => true,
        ]);

        AsnProfile::create([
            'user_id' => $user->id,
            'nip' => "1991{$uniq}",
            'name' => "Pegawai Semua Sasaran {$uniq}",
            'opd_id' => $opd->id,
            'jabatan_id' => $jabatan->id,
            'village_id' => $village->id,
            'domicile_address' => 'Jl. Diponegoro',
        ]);

        $response = $this->actingAs($user)->get(route('allocations.index', ['tab' => 'mandiri']));

        $response->assertStatus(200);
        $response->assertSee('Calon Sasaran Belum Dipilih');
        $response->assertSee('sasaran_page=2');
    }
}
