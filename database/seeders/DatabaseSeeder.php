<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Jabatan;
use App\Models\Opd;
use App\Models\UnitKerja;
use App\Models\District;
use App\Models\SubDistrict;
use App\Models\Village;
use App\Models\MasterParameter;
use App\Models\DangerSignCatalog;
use App\Models\InterventionCatalog;
use App\Models\DevelopmentMilestone;
use App\Models\User;
use App\Models\AsnProfile;
use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\Child;
use App\Models\PregnantMother;
use App\Models\Assignment;
use App\Models\AssignmentItem;
use App\Models\Visit;
use App\Models\EggDistribution;
use App\Models\ChildMeasurement;
use App\Models\PregnancyMonitoring;
use App\Models\FollowUp;
use App\Models\Alert;
use App\Models\ClinicalReferral;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed Jabatans (Sesuai Ketentuan Resmi: JPT=10, SEKDA=10, Administrator=5, JF Utama=5, JF Madya=5, Pengawas=1, JF Muda=1)
        $sekda = Jabatan::updateOrCreate(['code' => 'SEKDA'], [
            'name' => 'Sekretaris Daerah',
            'default_quota' => 10,
            'description' => 'Mendampingi 10 anak/keluarga binaan stunting (5 Balita Gizi Kurang & 5 Bumil KEK)',
        ]);

        $jpt = Jabatan::updateOrCreate(['code' => 'JPT'], [
            'name' => 'Jabatan Pimpinan Tinggi',
            'default_quota' => 10,
            'description' => 'Mendampingi 10 anak/keluarga binaan stunting (5 Balita Gizi Kurang & 5 Bumil KEK)',
        ]);

        $admin = Jabatan::updateOrCreate(['code' => 'ADMINISTRATOR'], [
            'name' => 'Administrator',
            'default_quota' => 5,
            'description' => 'Mendampingi 5 anak/keluarga binaan stunting (3 Balita Gizi Kurang & 2 Bumil KEK)',
        ]);

        $jfUtama = Jabatan::updateOrCreate(['code' => 'JF_UTAMA'], [
            'name' => 'Jabatan Fungsional Ahli Utama',
            'default_quota' => 5,
            'description' => 'Mendampingi 5 anak/keluarga binaan stunting (3 Balita Gizi Kurang & 2 Bumil KEK)',
        ]);

        $jfMadya = Jabatan::updateOrCreate(['code' => 'JF_MADYA'], [
            'name' => 'Jabatan Fungsional Ahli Madya',
            'default_quota' => 5,
            'description' => 'Mendampingi 5 anak/keluarga binaan stunting (3 Balita Gizi Kurang & 2 Bumil KEK)',
        ]);

        $pengawas = Jabatan::updateOrCreate(['code' => 'PENGAWAS'], [
            'name' => 'Pengawas',
            'default_quota' => 1,
            'description' => 'Mendampingi 1 anak/keluarga binaan stunting (Pilihan Balita Gizi Kurang / Bumil KEK)',
        ]);

        $jfMuda = Jabatan::updateOrCreate(['code' => 'JF_MUDA'], [
            'name' => 'Jabatan Fungsional Ahli Muda',
            'default_quota' => 1,
            'description' => 'Mendampingi 1 anak/keluarga binaan stunting (Pilihan Balita Gizi Kurang / Bumil KEK)',
        ]);

        // 2. Seed OPD & Unit Kerja
        $dinkes = Opd::firstOrCreate(['code' => 'DINKES'], ['name' => 'Dinas Kesehatan Provinsi Jawa Barat']);
        $dp3akb = Opd::firstOrCreate(['code' => 'DP3AKB'], ['name' => 'Dinas Pemberdayaan Perempuan, Perlindungan Anak dan KB']);
        $dinsos = Opd::firstOrCreate(['code' => 'DINSOS'], ['name' => 'Dinas Sosial Provinsi Jawa Barat']);
        $bappeda = Opd::firstOrCreate(['code' => 'BAPPEDA'], ['name' => 'Badan Perencanaan Pembangunan Daerah']);

        $sekretariatDinkes = UnitKerja::create(['opd_id' => $dinkes->id, 'name' => 'Sekretariat']);
        UnitKerja::create(['opd_id' => $dinkes->id, 'name' => 'Bidang Kesehatan Masyarakat & Gizi']);
        UnitKerja::create(['opd_id' => $dinkes->id, 'name' => 'Puskesmas Soreang']);
        UnitKerja::create(['opd_id' => $dp3akb->id, 'name' => 'Bidang Ketahanan Keluarga & Penurunan Stunting']);
        UnitKerja::create(['opd_id' => $bappeda->id, 'name' => 'Bidang Pembangunan Manusia']);

        // 3. Seed Wilayah (Kabupaten Bandung & Bandung Barat)
        $district1 = District::create(['code' => '32.04', 'name' => 'Kabupaten Bandung']);
        $subDistrict1 = SubDistrict::create(['district_id' => $district1->id, 'code' => '32.04.05', 'name' => 'Kecamatan Soreang']);
        $village1 = Village::create(['sub_district_id' => $subDistrict1->id, 'code' => '32.04.05.2001', 'name' => 'Desa Sadu']);
        $village2 = Village::create(['sub_district_id' => $subDistrict1->id, 'code' => '32.04.05.2002', 'name' => 'Desa Pamekaran']);
        $village3 = Village::create(['sub_district_id' => $subDistrict1->id, 'code' => '32.04.05.2003', 'name' => 'Desa Sekarwangi']);

        // Wilayah Domisili Parongpong (Bandung Barat)
        $districtKbb = District::create(['code' => '32.17', 'name' => 'Kabupaten Bandung Barat']);
        $subParongpong = SubDistrict::create(['district_id' => $districtKbb->id, 'code' => '32.17.08', 'name' => 'Kecamatan Parongpong']);
        $vilCihanjuang = Village::create(['sub_district_id' => $subParongpong->id, 'code' => '32.17.08.2001', 'name' => 'Desa Cihanjuang']);
        $vilKaryawangi = Village::create(['sub_district_id' => $subParongpong->id, 'code' => '32.17.08.2002', 'name' => 'Desa Karyawangi']);
        $vilCigugur = Village::create(['sub_district_id' => $subParongpong->id, 'code' => '32.17.08.2003', 'name' => 'Desa Cigugur Girang']);

        // 4. Seed Master Parameters
        $params = [
            ['category' => 'clinical_threshold', 'param_key' => 'threshold_lila_kek_cm', 'param_value' => '23.5', 'value_type' => 'float', 'label' => 'Batas LiLA KEK Ibu Hamil (cm)', 'description' => 'LiLA < 23.5 cm mengindikasikan risiko KEK'],
            ['category' => 'clinical_threshold', 'param_key' => 'threshold_hb_anemia_trimester_1_3', 'param_value' => '11.0', 'value_type' => 'float', 'label' => 'Batas Hb Anemia Trimester 1 & 3 (g/dL)', 'description' => 'Hb < 11.0 g/dL mengindikasikan anemia'],
            ['category' => 'clinical_threshold', 'param_key' => 'threshold_hb_anemia_trimester_2', 'param_value' => '10.5', 'value_type' => 'float', 'label' => 'Batas Hb Anemia Trimester 2 (g/dL)', 'description' => 'Hb < 10.5 g/dL mengindikasikan anemia pada trimester kedua'],
            ['category' => 'egg_compliance', 'param_key' => 'egg_daily_quota_per_child', 'param_value' => '2', 'value_type' => 'integer', 'label' => 'Target Butir Telur Harian per Anak', 'description' => 'Standar program pemberian 2 butir telur/hari'],
            ['category' => 'egg_compliance', 'param_key' => 'egg_compliance_good_percentage', 'param_value' => '90', 'value_type' => 'integer', 'label' => 'Ambang Batas Kepatuhan Baik (%)', 'description' => 'Capaian >= 90% dikategorikan Baik'],
            ['category' => 'egg_compliance', 'param_key' => 'egg_compliance_warning_percentage', 'param_value' => '70', 'value_type' => 'integer', 'label' => 'Ambang Batas Kepatuhan Perhatian (%)', 'description' => 'Capaian 70-89% dikategorikan Perlu Perhatian'],
            ['category' => 'visit_policy', 'param_key' => 'max_days_between_visits', 'param_value' => '14', 'value_type' => 'integer', 'label' => 'Batas Maksimal Hari Antar Kunjungan', 'description' => 'Alert kuning dihasilkan jika tidak ada kunjungan > 14 hari'],
        ];

        foreach ($params as $p) {
            MasterParameter::create($p);
        }

        // 5. Seed Danger Sign Catalog
        $dangerSigns = [
            ['target_type' => 'mother', 'sign_code' => 'BUMIL_PERDARAHAN', 'sign_name' => 'Perdarahan dari jalan lahir', 'severity_level' => 'critical', 'guidance_action' => 'Segera hubungi Bidan Desa/Puskesmas dan bawa ke IGD Rumah Sakit terdekat.'],
            ['target_type' => 'mother', 'sign_code' => 'BUMIL_KEJANG', 'sign_name' => 'Kejang pada ibu hamil', 'severity_level' => 'critical', 'guidance_action' => 'Amankan jalan napas, jangan beri makan/minum, segera rujuk ke RS (Indikasi Eklampsia).'],
            ['target_type' => 'mother', 'sign_code' => 'BUMIL_SAKIT_KEPALA_HEBAT', 'sign_name' => 'Sakit kepala hebat disertai pandangan kabur', 'severity_level' => 'high', 'guidance_action' => 'Periksa tekanan darah segera di Poskesdes/Puskesmas.'],
            ['target_type' => 'child', 'sign_code' => 'ANAK_SESAK_NAPAS', 'sign_name' => 'Napas cepat / sesak napas (tarikan dinding dada)', 'severity_level' => 'critical', 'guidance_action' => 'Bawa segera ke IGD Puskesmas/RS terdekat.'],
            ['target_type' => 'child', 'sign_code' => 'ANAK_MUNTAH_TERUS', 'sign_name' => 'Muntah terus-menerus dan tidak mau minum/makan', 'severity_level' => 'critical', 'guidance_action' => 'Cegah dehidrasi, berikan oralit dan bawa langsung ke faskes.'],
        ];

        foreach ($dangerSigns as $ds) {
            DangerSignCatalog::create($ds);
        }

        // 5b. Seed Intervention Catalog
        $interventions = [
            ['code' => 'PMT_PEMULIHAN', 'name' => 'Pemberian Makanan Tambahan (PMT) Pemulihan', 'category' => 'spesifik', 'target_group' => 'balita', 'default_frequency' => 'Setiap hari (56 Hari)', 'description' => 'Pemberian makanan tambahan lokal kaya protein hewani untuk balita gizi kurang.'],
            ['code' => 'TELUR_PROTEIN', 'name' => 'Pemberian Telur Ayam Berprotein', 'category' => 'spesifik', 'target_group' => 'balita', 'default_frequency' => '1-2 butir / hari', 'description' => 'Bantuan telur bergizi dari ASN pendamping.'],
            ['code' => 'TTD_BUMIL', 'name' => 'Tablet Tambah Darah (TTD) Ibu Hamil', 'category' => 'spesifik', 'target_group' => 'bumil', 'default_frequency' => '1 tablet / hari (min. 90 butir)', 'description' => 'Pencegahan anemia pada ibu hamil KEK.'],
            ['code' => 'ANC_TERPADU', 'name' => 'Pemeriksaan Kehamilan (ANC Terpadu)', 'category' => 'spesifik', 'target_group' => 'bumil', 'default_frequency' => 'Minimal 6 kali (2x dokter)', 'description' => 'Pemeriksaan standar USG dan klinis kehamilan di faskes.'],
            ['code' => 'VIT_A_BALITA', 'name' => 'Suplementasi Kapsul Vitamin A', 'category' => 'spesifik', 'target_group' => 'balita', 'default_frequency' => '2 kali / tahun (Feb & Ags)', 'description' => 'Meningkatkan daya tahan tubuh dan kesehatan mata balita.'],
            ['code' => 'IMUNISASI_DASAR', 'name' => 'Imunisasi Dasar Lengkap (IDL)', 'category' => 'spesifik', 'target_group' => 'balita', 'default_frequency' => 'Sesuai jadwal usia', 'description' => 'Perlindungan dari PD3I untuk balita sasaran.'],
            ['code' => 'AIR_SANITASI', 'name' => 'Akses Air Bersih & Sanitasi Jamban Sehat', 'category' => 'sensitif', 'target_group' => 'keluarga', 'default_frequency' => 'Berkelanjutan', 'description' => 'Intervensi lingkungan mencegah infeksi berulang pemicu stunting.'],
            ['code' => 'KIE_POLA_ASUH', 'name' => 'Edukasi KIE Gizi & Pola Asuh 1.000 HPK', 'category' => 'sensitif', 'target_group' => 'keluarga', 'default_frequency' => 'Setiap bulan di Posyandu', 'description' => 'Penyuluhan langsung oleh ASN pendamping bersama kader posyandu.'],
        ];

        foreach ($interventions as $inv) {
            InterventionCatalog::create($inv);
        }

        // 6. Seed Milestone Perkembangan
        $milestones = [
            ['age_group_months' => 6, 'domain' => 'gross_motor', 'question_text' => 'Apakah bayi dapat tengkurap dan berguling sendiri?'],
            ['age_group_months' => 6, 'domain' => 'fine_motor', 'question_text' => 'Apakah bayi dapat meraih dan menggenggam benda di dekatnya?'],
            ['age_group_months' => 12, 'domain' => 'gross_motor', 'question_text' => 'Apakah anak dapat berdiri sendiri tanpa berpegangan selama beberapa detik?'],
            ['age_group_months' => 12, 'domain' => 'language', 'question_text' => 'Apakah anak dapat mengucapkan minimal satu kata bermakna (mama, papa)?'],
            ['age_group_months' => 24, 'domain' => 'gross_motor', 'question_text' => 'Apakah anak dapat berlari dan menendang bola ke depan?'],
        ];

        foreach ($milestones as $m) {
            DevelopmentMilestone::create($m);
        }

        // 7. Seed Akun Pengguna
        $superAdmin = User::create([
            'name' => 'Super Administrator SIPENDAMPING',
            'email' => 'admin@sipendamping.id',
            'phone_number' => '081122334455',
            'password' => Hash::make('asnpendamping'),
            'role' => 'super_admin',
            'is_active' => true,
        ]);

        $adminProgram = User::create([
            'name' => 'Admin Program TPPS Stunting Jabar',
            'email' => 'program@sipendamping.id',
            'phone_number' => '081122334466',
            'password' => Hash::make('asnpendamping'),
            'role' => 'admin_program',
            'is_active' => true,
        ]);

        $pimpinan = User::create([
            'name' => 'Dr. H. Bambang Prawira, M.Si (Kepala Dinas)',
            'email' => 'pimpinan@sipendamping.id',
            'phone_number' => '081122334477',
            'password' => Hash::make('asnpendamping'),
            'role' => 'pimpinan',
            'is_active' => true,
        ]);

        $nakes = User::create([
            'name' => 'Bd. Siti Rahmawati, S.Tr.Keb (Bidan Koordinator)',
            'email' => 'nakes@sipendamping.id',
            'phone_number' => '081234567890',
            'password' => Hash::make('asnpendamping'),
            'role' => 'petugas_kesehatan',
            'is_active' => true,
        ]);

        // Akun Role Puskesmas (Pembatasan Wilayah Kerja)
        $puskesmasParongpong = User::create([
            'name' => 'Puskesmas Parongpong',
            'puskesmas_name' => 'Puskesmas Parongpong',
            'email' => 'puskesmas.parongpong@sipendamping.id',
            'phone_number' => '082212345001',
            'password' => Hash::make('asnpendamping'),
            'role' => 'puskesmas',
            'district_id' => $districtKbb->id,
            'sub_district_id' => $subParongpong->id,
            'is_active' => true,
        ]);

        $subCileunyi = SubDistrict::firstOrCreate(
            ['district_id' => $district1->id, 'name' => 'Kecamatan Cileunyi'],
            ['code' => '32.04.15']
        );

        $puskesmasCileunyi = User::create([
            'name' => 'Puskesmas Cileunyi',
            'puskesmas_name' => 'Puskesmas Cileunyi',
            'email' => 'puskesmas.cileunyi@sipendamping.id',
            'phone_number' => '082212345002',
            'password' => Hash::make('asnpendamping'),
            'role' => 'puskesmas',
            'district_id' => $district1->id,
            'sub_district_id' => $subCileunyi->id,
            'is_active' => true,
        ]);

        // ASN 1: JPT (Kuota 5)
        $userJpt = User::create([
            'name' => 'Ir. Hendra Gunawan, MT (Bappeda)',
            'email' => 'asn.jpt@sipendamping.id',
            'phone_number' => '081298765432',
            'password' => Hash::make('asnpendamping'),
            'role' => 'asn_pendamping',
            'is_active' => true,
        ]);
        $asnJpt = AsnProfile::create([
            'user_id' => $userJpt->id,
            'nip' => '197505121998031002',
            'name' => 'Ir. Hendra Gunawan, MT',
            'jabatan_id' => $jpt->id,
            'rank_group' => 'Pembina Utama Madya / IV.d',
            'opd_id' => $bappeda->id,
            'quota_target' => 5,
            'status_asn' => 'pns',
            'village_id' => $village1->id,
        ]);

        // ASN 2: JA (Kuota 2) - Contoh Profil Utama (Domisili Parongpong, KBB)
        $userJa = User::create([
            'name' => 'Ani Kartini, ST., M.Kom',
            'email' => 'ani.kartini@sipendamping.id',
            'phone_number' => '081223344556',
            'password' => Hash::make('asnpendamping'),
            'role' => 'asn_pendamping',
            'is_active' => true,
        ]);
        $asnJa = AsnProfile::create([
            'user_id' => $userJa->id,
            'nip' => '198010022006042015',
            'name' => 'Ani Kartini, ST., M.Kom',
            'jabatan_id' => $ja->id,
            'rank_group' => 'Pembina / IV.a',
            'opd_id' => $dinkes->id,
            'unit_kerja_id' => $sekretariatDinkes->id,
            'quota_target' => 2,
            'status_asn' => 'pns',
            'district_id' => $districtKbb->id,
            'sub_district_id' => $subParongpong->id,
            'village_id' => $vilCihanjuang->id,
        ]);

        // ASN 3: JF (Kuota 1)
        $userJf = User::create([
            'name' => 'Rina Marlina, S.KM (Dinkes)',
            'email' => 'asn.jf@sipendamping.id',
            'phone_number' => '081398765431',
            'password' => Hash::make('asnpendamping'),
            'role' => 'asn_pendamping',
            'is_active' => true,
        ]);
        $asnJf = AsnProfile::create([
            'user_id' => $userJf->id,
            'nip' => '199203102019032008',
            'name' => 'Rina Marlina, S.KM',
            'jabatan_id' => $jf->id,
            'rank_group' => 'Penata Muda / III.a',
            'opd_id' => $dinkes->id,
            'quota_target' => 1,
            'status_asn' => 'pns',
            'district_id' => $district1->id,
            'sub_district_id' => $subDistrict1->id,
            'village_id' => $village2->id,
        ]);

        // =========================================================================
        // DATASET UJI COBA KELUARGA TERDEKAT DOMISILI PARONGPONG & KELUARGA LAINNYA
        // =========================================================================

        // --- KELUARGA PARONGPONG 1: Satu Desa Cihanjuang dengan Ani Kartini ---
        $famParongpong1 = Family::create([
            'family_card_number' => '3217081201200001',
            'head_of_family_name' => 'Jajang Nurjaman',
            'nik_head' => '3217081005850001',
            'phone_number' => '081233445566',
            'address' => 'Jl. Cihanjuang Rahayu RT 03 RW 02, Desa Cihanjuang',
            'village_id' => $vilCihanjuang->id,
            'economic_status' => 'desil_1',
            'is_poor_family' => true,
            'bpjs_status' => 'pbi_apbn',
            'latitude' => -6.85214000,
            'longitude' => 107.57410000,
        ]);
        $ibuParongpong1 = FamilyMember::create([
            'family_id' => $famParongpong1->id,
            'nik' => '3217085208880002',
            'name' => 'Rini Anggraeni',
            'relationship_status' => 'ibu',
            'gender' => 'P',
            'birth_date' => '1990-06-15',
        ]);
        $bumilParongpong1 = PregnantMother::create([
            'family_member_id' => $ibuParongpong1->id,
            'hpht' => Carbon::now()->subWeeks(18)->toDateString(),
            'hpl' => Carbon::now()->addWeeks(22)->toDateString(),
            'gestational_age_weeks_init' => 18,
            'pregnancy_number' => 2,
            'initial_lila' => 21.8, // KEK (< 23.5)
            'initial_hb' => 10.1,   // Anemia
            'is_kek_indicator' => true,
            'is_anemia_indicator' => true,
            'status' => 'pregnant',
        ]);

        // --- KELUARGA PARONGPONG 2: Satu Desa Cihanjuang (Balita Stunting) ---
        $famParongpong2 = Family::create([
            'family_card_number' => '3217081201200002',
            'head_of_family_name' => 'Agus Setiawan',
            'nik_head' => '3217081406830003',
            'phone_number' => '087822114433',
            'address' => 'Kampung Babakan RT 01 RW 05, Desa Cihanjuang',
            'village_id' => $vilCihanjuang->id,
            'economic_status' => 'desil_1',
            'is_poor_family' => true,
        ]);
        $anakParongpong2 = FamilyMember::create([
            'family_id' => $famParongpong2->id,
            'nik' => '3217081805240004',
            'name' => 'Alvaro Kenzo Pratama',
            'relationship_status' => 'anak',
            'gender' => 'L',
            'birth_date' => Carbon::now()->subMonths(16)->toDateString(),
        ]);
        $childParongpong2 = Child::create([
            'family_member_id' => $anakParongpong2->id,
            'birth_weight' => 2.6,
            'birth_length' => 46.5,
            'latest_stunting_status' => 'indikasi_stunting',
            'latest_wasting_status' => 'indikasi_wasting',
            'overall_risk_level' => 'high',
        ]);

        // --- KELUARGA PARONGPONG 3: Tetangga Kecamatan (Desa Karyawangi, Parongpong) ---
        $famParongpong3 = Family::create([
            'family_card_number' => '3217081201200003',
            'head_of_family_name' => 'Eman Sulaeman',
            'nik_head' => '3217081909840005',
            'phone_number' => '085611223399',
            'address' => 'Desa Karyawangi RT 02 RW 01, Parongpong',
            'village_id' => $vilKaryawangi->id,
            'economic_status' => 'desil_2',
            'is_poor_family' => true,
        ]);
        $anakParongpong3 = FamilyMember::create([
            'family_id' => $famParongpong3->id,
            'nik' => '3217082002230006',
            'name' => 'Zaskia Adya Putri',
            'relationship_status' => 'anak',
            'gender' => 'P',
            'birth_date' => Carbon::now()->subMonths(22)->toDateString(),
        ]);
        $childParongpong3 = Child::create([
            'family_member_id' => $anakParongpong3->id,
            'birth_weight' => 3.0,
            'birth_length' => 48.0,
            'latest_stunting_status' => 'normal',
            'latest_underweight_status' => 'indikasi_underweight',
            'overall_risk_level' => 'medium',
        ]);

        // Alokasikan 2 Keluarga di Desa Cihanjuang ke Ani Kartini (Sesuai Kuota 2)
        $assignAni1 = Assignment::create([
            'asn_profile_id' => $asnJa->id,
            'family_id' => $famParongpong1->id,
            'start_date' => Carbon::now()->startOfMonth()->toDateString(),
            'status' => 'active',
            'assigned_by' => $adminProgram->id,
            'notes' => 'Alokasi wilayah terdekat: Satu Desa Cihanjuang, Parongpong (Bumil KEK Trimester 2).',
        ]);
        AssignmentItem::create(['assignment_id' => $assignAni1->id, 'target_type' => 'pregnant_mother', 'pregnant_mother_id' => $bumilParongpong1->id]);

        $assignAni2 = Assignment::create([
            'asn_profile_id' => $asnJa->id,
            'family_id' => $famParongpong2->id,
            'start_date' => Carbon::now()->startOfMonth()->toDateString(),
            'status' => 'active',
            'assigned_by' => $adminProgram->id,
            'notes' => 'Alokasi wilayah terdekat: Satu Desa Cihanjuang, Parongpong (Balita Stunting 16 bln).',
        ]);
        AssignmentItem::create(['assignment_id' => $assignAni2->id, 'target_type' => 'child', 'child_id' => $childParongpong2->id]);

        // Seed 14 Log Telur untuk Alvaro Kenzo
        for ($d = 14; $d >= 1; $d--) {
            EggDistribution::create([
                'assignment_id' => $assignAni2->id,
                'child_id' => $childParongpong2->id,
                'distribution_date' => Carbon::now()->subDays($d)->toDateString(),
                'quantity_given' => 2,
                'is_consumed_reported' => true,
                'notes' => 'Pemberian 2 butir telur harian oleh ASN Ani Kartini.',
            ]);
        }

        // Seed Riwayat Penimbangan KMS Digital (6 Bulan Pengukuran Beruntun untuk Grafik)
        $measurementsData = [
            ['months_ago' => 6, 'age' => 10, 'weight' => 7.2, 'height' => 68.0, 'stunting' => true, 'wasting' => true],
            ['months_ago' => 5, 'age' => 11, 'weight' => 7.4, 'height' => 69.2, 'stunting' => true, 'wasting' => true],
            ['months_ago' => 4, 'age' => 12, 'weight' => 7.6, 'height' => 70.5, 'stunting' => true, 'wasting' => false],
            ['months_ago' => 3, 'age' => 13, 'weight' => 7.9, 'height' => 71.8, 'stunting' => true, 'wasting' => false],
            ['months_ago' => 2, 'age' => 14, 'weight' => 8.2, 'height' => 73.0, 'stunting' => false, 'wasting' => false],
            ['months_ago' => 1, 'age' => 15, 'weight' => 8.5, 'height' => 74.2, 'stunting' => false, 'wasting' => false],
            ['months_ago' => 0, 'age' => 16, 'weight' => 8.8, 'height' => 75.5, 'stunting' => false, 'wasting' => false],
        ];

        foreach ($measurementsData as $m) {
            ChildMeasurement::create([
                'child_id' => $childParongpong2->id,
                'measurement_date' => Carbon::now()->subMonths($m['months_ago'])->toDateString(),
                'age_in_months' => $m['age'],
                'weight' => $m['weight'],
                'height' => $m['height'],
                'head_circumference' => 45.0 + ($m['age'] * 0.1),
                'arm_circumference' => 12.0 + ($m['age'] * 0.05),
                'status_bb_u' => $m['wasting'] ? 'berat_kurang' : 'normal',
                'status_tb_u' => $m['stunting'] ? 'pendek' : 'normal',
                'status_bb_tb' => $m['wasting'] ? 'gizi_kurang' : 'gizi_baik',
                'stunting_risk_indication' => $m['stunting'],
                'wasting_risk_indication' => $m['wasting'],
                'weight_faltering_detected' => false,
                'notes' => 'Penimbangan rutin Posyandu Cihanjuang (Pendampingan ASN Ani Kartini)',
                'recorded_by' => $userJa->id,
            ]);
        }

        // Rencana Intervensi Khusus Wilayah Domisili
        FollowUp::create([
            'assignment_id' => $assignAni1->id,
            'issue_description' => 'Bumil KEK & Anemia Desa Cihanjuang (LiLA: 21.8 cm)',
            'action_plan' => 'Koordinasi dengan Bidan Desa Cihanjuang & Puskesmas Parongpong untuk PMT dan evaluasi kepatuhan konsumsi TTD.',
            'assigned_to_user_id' => $userJa->id,
            'due_date' => Carbon::now()->addDays(5)->toDateString(),
            'status' => 'in_progress',
        ]);
        FollowUp::create([
            'assignment_id' => $assignAni2->id,
            'issue_description' => 'Balita Indikasi Stunting & Wasting (Alvaro 16 bln)',
            'action_plan' => 'Pemantauan rutin konsumsi 2 butir telur/hari, pengukuran KMS di Posyandu Cihanjuang, dan edukasi pola asuh.',
            'assigned_to_user_id' => $userJa->id,
            'due_date' => Carbon::now()->addDays(8)->toDateString(),
            'status' => 'in_progress',
        ]);

        // =========================================================================
        // DATASET LENGKAP UJI COBA KELUARGA, SASARAN, TELUR, & RENCANA INTERVENSI
        // =========================================================================

        // --- KELUARGA 1: Balita Stunting & Bumil KEK (Dampingan ASN JA) ---
        $fam1 = Family::create([
            'family_card_number' => '3204051201200001',
            'head_of_family_name' => 'Asep Saepudin',
            'nik_head' => '3204051004850001',
            'phone_number' => '085712345678',
            'address' => 'Kampung Sadu RT 02 RW 04',
            'village_id' => $village1->id,
            'economic_status' => 'desil_1',
            'is_poor_family' => true,
            'bpjs_status' => 'pbi_apbn',
            'latitude' => -7.03214500,
            'longitude' => 107.52145800,
        ]);

        $ibu1 = FamilyMember::create([
            'family_id' => $fam1->id,
            'nik' => '3204055208880002',
            'name' => 'Siti Aminah',
            'relationship_status' => 'ibu',
            'gender' => 'P',
            'birth_date' => '1988-08-12',
        ]);
        $bumil1 = PregnantMother::create([
            'family_member_id' => $ibu1->id,
            'hpht' => Carbon::now()->subWeeks(24)->toDateString(),
            'hpl' => Carbon::now()->addWeeks(16)->toDateString(),
            'gestational_age_weeks_init' => 24,
            'pregnancy_number' => 2,
            'initial_lila' => 22.0, // KEK
            'initial_hb' => 10.2,   // Anemia
            'is_kek_indicator' => true,
            'is_anemia_indicator' => true,
            'status' => 'pregnant',
        ]);

        $anak1 = FamilyMember::create([
            'family_id' => $fam1->id,
            'nik' => '3204051805240003',
            'name' => 'Muhammad Rizky Pratama',
            'relationship_status' => 'anak',
            'gender' => 'L',
            'birth_date' => Carbon::now()->subMonths(14)->toDateString(),
        ]);
        $child1 = Child::create([
            'family_member_id' => $anak1->id,
            'birth_weight' => 2.7,
            'birth_length' => 47.0,
            'latest_stunting_status' => 'indikasi_stunting',
            'latest_wasting_status' => 'indikasi_wasting',
            'overall_risk_level' => 'high',
        ]);

        $assign1 = Assignment::create([
            'asn_profile_id' => $asnJa->id,
            'family_id' => $fam1->id,
            'start_date' => Carbon::now()->startOfMonth()->toDateString(),
            'status' => 'active',
            'assigned_by' => $adminProgram->id,
            'notes' => 'Keluarga prioritas: Balita 14 bulan stunting & Bumil KEK.',
        ]);
        AssignmentItem::create(['assignment_id' => $assign1->id, 'target_type' => 'child', 'child_id' => $child1->id]);
        AssignmentItem::create(['assignment_id' => $assign1->id, 'target_type' => 'pregnant_mother', 'pregnant_mother_id' => $bumil1->id]);

        // Kunjungan & 14 Log Telur
        $visit1 = Visit::create([
            'assignment_id' => $assign1->id,
            'visit_date' => Carbon::now()->subDays(3)->toDateString(),
            'visit_type' => 'home_visit',
            'general_condition' => 'Anak kurang nafsu makan, ibu mengeluh pusing.',
            'identified_problems' => 'Kurang asupan protein hewani, belum tertib TTD.',
            'action_taken' => 'Distribusi bantuan telur dan edukasi konsumsi gizi.',
        ]);
        for ($d = 14; $d >= 1; $d--) {
            EggDistribution::create([
                'assignment_id' => $assign1->id,
                'child_id' => $child1->id,
                'distribution_date' => Carbon::now()->subDays($d)->toDateString(),
                'quantity_given' => 2,
                'is_consumed_reported' => true,
                'notes' => 'Terkonsumsi 2 butir matang.',
            ]);
        }

        // Intervensi Keluarga 1 (Sesuai Konsep 4 Prinsip Layanan)
        FollowUp::create([
            'assignment_id' => $assign1->id,
            'issue_description' => 'Risiko Anemia & KEK Ibu Hamil',
            'action_plan' => 'Evaluasi kepatuhan konsumsi TTD, PMT Bumil KEK dari Puskesmas, dan pemeriksaan Hb ulang.',
            'assigned_to_user_id' => $userJa->id,
            'due_date' => Carbon::now()->addDays(5)->toDateString(),
            'status' => 'in_progress',
        ]);
        FollowUp::create([
            'assignment_id' => $assign1->id,
            'issue_description' => 'Pertumbuhan Linear Balita (Stunting & Wasting)',
            'action_plan' => 'Pemberian rutin 2 butir telur/hari, pemantauan berat badan mingguan di Posyandu.',
            'assigned_to_user_id' => $userJa->id,
            'due_date' => Carbon::now()->addDays(10)->toDateString(),
            'status' => 'in_progress',
        ]);

        // --- KELUARGA 2: Balita Weight Faltering (Dampingan ASN JA) ---
        $fam2 = Family::create([
            'family_card_number' => '3204051201200002',
            'head_of_family_name' => 'Dadang Hidayat',
            'nik_head' => '3204051506820004',
            'phone_number' => '081299887766',
            'address' => 'Kampung Sadu RT 05 RW 01',
            'village_id' => $village1->id,
            'economic_status' => 'desil_2',
            'is_poor_family' => true,
            'bpjs_status' => 'pbi_apbd',
        ]);
        $anak2 = FamilyMember::create([
            'family_id' => $fam2->id,
            'nik' => '3204052002230005',
            'name' => 'Aisyah Putri Azzahra',
            'relationship_status' => 'anak',
            'gender' => 'P',
            'birth_date' => Carbon::now()->subMonths(20)->toDateString(),
        ]);
        $child2 = Child::create([
            'family_member_id' => $anak2->id,
            'birth_weight' => 3.1,
            'birth_length' => 49.0,
            'latest_stunting_status' => 'normal',
            'latest_underweight_status' => 'indikasi_underweight',
            'overall_risk_level' => 'medium',
        ]);
        $assign2 = Assignment::create([
            'asn_profile_id' => $asnJa->id,
            'family_id' => $fam2->id,
            'start_date' => Carbon::now()->startOfMonth()->toDateString(),
            'status' => 'active',
            'assigned_by' => $adminProgram->id,
            'notes' => 'Balita mengalami penurunan nafsu makan pasca diare.',
        ]);
        AssignmentItem::create(['assignment_id' => $assign2->id, 'target_type' => 'child', 'child_id' => $child2->id]);
        for ($d = 10; $d >= 1; $d--) {
            EggDistribution::create([
                'assignment_id' => $assign2->id,
                'child_id' => $child2->id,
                'distribution_date' => Carbon::now()->subDays($d)->toDateString(),
                'quantity_given' => 2,
                'is_consumed_reported' => true,
            ]);
        }
        FollowUp::create([
            'assignment_id' => $assign2->id,
            'issue_description' => 'Weight Faltering Pasca Diare',
            'action_plan' => 'Pemberian zink & oralit dari Puskesmas, konseling MPASI padat energi, dan telur 2 butir/hari.',
            'assigned_to_user_id' => $userJa->id,
            'due_date' => Carbon::now()->addDays(7)->toDateString(),
            'status' => 'completed',
            'completion_date' => Carbon::now()->toDateString(),
            'completion_notes' => 'Diare teratasi, anak mulai lahap makan telur rebus.',
        ]);

        // --- KELUARGA 3: Ibu Hamil KEK Trimester 1 (Dampingan ASN JF) ---
        $fam3 = Family::create([
            'family_card_number' => '3204051201200003',
            'head_of_family_name' => 'Ujang Suherman',
            'nik_head' => '3204051111860006',
            'phone_number' => '087811223344',
            'address' => 'Desa Pamekaran RT 01 RW 03',
            'village_id' => $village2->id,
            'economic_status' => 'desil_1',
            'is_poor_family' => true,
        ]);
        $ibu3 = FamilyMember::create([
            'family_id' => $fam3->id,
            'nik' => '3204056012920007',
            'name' => 'Neng Lilis',
            'relationship_status' => 'ibu',
            'gender' => 'P',
            'birth_date' => '1992-12-20',
        ]);
        $bumil3 = PregnantMother::create([
            'family_member_id' => $ibu3->id,
            'hpht' => Carbon::now()->subWeeks(10)->toDateString(),
            'hpl' => Carbon::now()->addWeeks(30)->toDateString(),
            'gestational_age_weeks_init' => 10,
            'pregnancy_number' => 1,
            'initial_lila' => 21.5, // KEK berat
            'initial_hb' => 11.2,
            'is_kek_indicator' => true,
            'is_anemia_indicator' => false,
            'status' => 'pregnant',
        ]);
        $assign3 = Assignment::create([
            'asn_profile_id' => $asnJf->id,
            'family_id' => $fam3->id,
            'start_date' => Carbon::now()->startOfMonth()->toDateString(),
            'status' => 'active',
            'assigned_by' => $adminProgram->id,
        ]);
        AssignmentItem::create(['assignment_id' => $assign3->id, 'target_type' => 'pregnant_mother', 'pregnant_mother_id' => $bumil3->id]);
        FollowUp::create([
            'assignment_id' => $assign3->id,
            'issue_description' => 'KEK Trimester 1 (LiLA: 21.5 cm)',
            'action_plan' => 'Fasilitasi PMT biskuit ibu hamil dan pendampingan konsumsi makanan berprotein tinggi.',
            'assigned_to_user_id' => $userJf->id,
            'due_date' => Carbon::now()->addDays(8)->toDateString(),
            'status' => 'open',
        ]);

        // --- KELUARGA 4 & 5: Dampingan ASN JPT (Hendra Gunawan - Kuota 5) ---
        $fam4 = Family::create([
            'family_card_number' => '3204051201200004',
            'head_of_family_name' => 'Cecep Mulyana',
            'nik_head' => '3204051909800008',
            'phone_number' => '082144556677',
            'address' => 'Desa Sekarwangi RT 03 RW 02',
            'village_id' => $village3->id,
            'economic_status' => 'desil_1',
            'is_poor_family' => true,
        ]);
        $anak4 = FamilyMember::create([
            'family_id' => $fam4->id,
            'nik' => '3204051408230009',
            'name' => 'Fathan Al-Ghifari',
            'relationship_status' => 'anak',
            'gender' => 'L',
            'birth_date' => Carbon::now()->subMonths(18)->toDateString(),
        ]);
        $child4 = Child::create([
            'family_member_id' => $anak4->id,
            'birth_weight' => 2.9,
            'birth_length' => 48.0,
            'latest_stunting_status' => 'indikasi_stunting',
            'overall_risk_level' => 'high',
        ]);
        $assign4 = Assignment::create([
            'asn_profile_id' => $asnJpt->id,
            'family_id' => $fam4->id,
            'start_date' => Carbon::now()->startOfMonth()->toDateString(),
            'status' => 'active',
            'assigned_by' => $adminProgram->id,
        ]);
        AssignmentItem::create(['assignment_id' => $assign4->id, 'target_type' => 'child', 'child_id' => $child4->id]);
        for ($d = 12; $d >= 1; $d--) {
            EggDistribution::create([
                'assignment_id' => $assign4->id,
                'child_id' => $child4->id,
                'distribution_date' => Carbon::now()->subDays($d)->toDateString(),
                'quantity_given' => 2,
                'is_consumed_reported' => true,
            ]);
        }
        FollowUp::create([
            'assignment_id' => $assign4->id,
            'issue_description' => 'Sanitasi Jamban & Akses Air Bersih',
            'action_plan' => 'Koordinasi dengan Dinas Perkim & Desa untuk program sanitasi sehat keluarga stunting.',
            'assigned_to_user_id' => $userJpt->id,
            'due_date' => Carbon::now()->addDays(14)->toDateString(),
            'status' => 'in_progress',
        ]);

        // Riwayat KMS Muhammad Rizky Pratama (Keluarga 1 - Tren Pemulihan Stunting)
        $rizkyMeasurements = [
            ['months_ago' => 5, 'age' => 9, 'weight' => 6.8, 'height' => 66.0, 'stunting' => true, 'wasting' => true],
            ['months_ago' => 4, 'age' => 10, 'weight' => 7.0, 'height' => 67.5, 'stunting' => true, 'wasting' => true],
            ['months_ago' => 3, 'age' => 11, 'weight' => 7.3, 'height' => 69.0, 'stunting' => true, 'wasting' => true],
            ['months_ago' => 2, 'age' => 12, 'weight' => 7.6, 'height' => 70.2, 'stunting' => true, 'wasting' => false],
            ['months_ago' => 1, 'age' => 13, 'weight' => 7.9, 'height' => 71.8, 'stunting' => true, 'wasting' => false],
            ['months_ago' => 0, 'age' => 14, 'weight' => 8.2, 'height' => 73.0, 'stunting' => true, 'wasting' => false],
        ];
        foreach ($rizkyMeasurements as $rm) {
            ChildMeasurement::create([
                'child_id' => $child1->id,
                'measurement_date' => Carbon::now()->subMonths($rm['months_ago'])->toDateString(),
                'age_in_months' => $rm['age'],
                'weight' => $rm['weight'],
                'height' => $rm['height'],
                'head_circumference' => 44.0 + ($rm['age'] * 0.1),
                'arm_circumference' => 11.5 + ($rm['age'] * 0.05),
                'status_bb_u' => $rm['wasting'] ? 'berat_kurang' : 'normal',
                'status_tb_u' => $rm['stunting'] ? 'pendek' : 'normal',
                'status_bb_tb' => $rm['wasting'] ? 'gizi_kurang' : 'gizi_baik',
                'stunting_risk_indication' => $rm['stunting'],
                'wasting_risk_indication' => $rm['wasting'],
                'notes' => 'Penimbangan Posyandu Desa Sadu - Pendampingan Rutin',
                'recorded_by' => $userJa->id,
            ]);
        }

        // Riwayat KMS Aisyah Putri Azzahra (Keluarga 2 - Tren Pemulihan Diare & Weight Faltering)
        $aisyahMeasurements = [
            ['months_ago' => 6, 'age' => 14, 'weight' => 8.8, 'height' => 75.0, 'stunting' => false, 'wasting' => false],
            ['months_ago' => 5, 'age' => 15, 'weight' => 9.0, 'height' => 76.2, 'stunting' => false, 'wasting' => false],
            ['months_ago' => 4, 'age' => 16, 'weight' => 9.2, 'height' => 77.4, 'stunting' => false, 'wasting' => false],
            ['months_ago' => 3, 'age' => 17, 'weight' => 8.9, 'height' => 78.0, 'stunting' => false, 'wasting' => true],
            ['months_ago' => 2, 'age' => 18, 'weight' => 9.3, 'height' => 79.1, 'stunting' => false, 'wasting' => false],
            ['months_ago' => 1, 'age' => 19, 'weight' => 9.7, 'height' => 80.3, 'stunting' => false, 'wasting' => false],
            ['months_ago' => 0, 'age' => 20, 'weight' => 10.1, 'height' => 81.5, 'stunting' => false, 'wasting' => false],
        ];
        foreach ($aisyahMeasurements as $am) {
            ChildMeasurement::create([
                'child_id' => $child2->id,
                'measurement_date' => Carbon::now()->subMonths($am['months_ago'])->toDateString(),
                'age_in_months' => $am['age'],
                'weight' => $am['weight'],
                'height' => $am['height'],
                'head_circumference' => 46.0 + ($am['age'] * 0.1),
                'arm_circumference' => 13.0 + ($am['age'] * 0.05),
                'status_bb_u' => $am['wasting'] ? 'berat_kurang' : 'normal',
                'status_tb_u' => $am['stunting'] ? 'pendek' : 'normal',
                'status_bb_tb' => $am['wasting'] ? 'gizi_kurang' : 'gizi_baik',
                'stunting_risk_indication' => $am['stunting'],
                'wasting_risk_indication' => $am['wasting'],
                'notes' => 'Penimbangan Posyandu Desa Sadu (Intervensi Pemulihan Nutrisi Telur)',
                'recorded_by' => $userJa->id,
            ]);
        }

        // Buat Alert Aktif untuk Pimpinan & Nakes
        Alert::create([
            'assignment_id' => $assign1->id,
            'alert_type' => 'danger_sign_critical',
            'severity' => 'red',
            'title' => 'Indikasi Kegawatan Ibu Hamil & Balita Stunting',
            'message' => 'Ibu Hamil Siti Aminah mengalami LiLA 22.0 cm & Hb 10.2 g/dL disertai keluhan pusing berat. Balita mengalami indikasi stunting.',
            'is_resolved' => false,
        ]);

        Alert::create([
            'assignment_id' => $assign4->id,
            'alert_type' => 'growth_faltering',
            'severity' => 'yellow',
            'title' => 'Balita Fathan Belum Naik Berat Badan',
            'message' => 'Perlu evaluasi asupan MPASI dan percepatan intervensi sanitasi rumah.',
            'is_resolved' => false,
        ]);
    }
}
