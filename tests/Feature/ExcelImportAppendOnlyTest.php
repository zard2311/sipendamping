<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Child;
use App\Models\PregnantMother;
use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\AsnProfile;
use App\Models\District;
use App\Models\SubDistrict;
use App\Models\Village;
use App\Models\Opd;
use App\Models\Jabatan;
use App\Services\ExcelImportService;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class ExcelImportAppendOnlyTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = User::where('role', 'super_admin')->first();
        if ($admin) {
            $this->actingAs($admin);
        }
    }

    /**
     * Uji bahwa mengimpor sasaran balita tidak menimpa sasaran lama,
     * melainkan selalu menambah baris (row) data baru.
     */
    public function test_import_balita_appends_rows_and_does_not_overwrite_existing()
    {
        $service = app(ExcelImportService::class);

        $initialChildCount = Child::count();
        $initialMemberCount = FamilyMember::count();

        // 1. Buat file Excel dengan 2 baris balita
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['NIK', 'Nama Lengkap', 'Jenis Kelamin', 'Tanggal Lahir', 'Berat Badan (kg)', 'Tinggi Badan (cm)', 'Status Gizi', 'No KK', 'Nama Kepala Keluarga', 'Kab/Kota', 'Kecamatan', 'Desa/Kelurahan', 'Alamat Lengkap'],
            ['3201019900010001', 'Ananda Satu Uji', 'L', '2024-02-10', '7.8', '72.5', 'gizi_kurang', '3201019900019999', 'Bapak Satu', 'KABUPATEN BANDUNG BARAT', 'PARONGPONG', 'CIHANJUANG', 'Jl. Uji No. 1'],
            ['3201019900010002', 'Ananda Dua Uji', 'P', '2024-03-15', '8.1', '74.0', 'gizi_kurang', '3201019900019999', 'Bapak Satu', 'KABUPATEN BANDUNG BARAT', 'PARONGPONG', 'CIHANJUANG', 'Jl. Uji No. 2'],
        ]);

        $tempPath1 = tempnam(sys_get_temp_dir(), 'test_balita_1_') . '.xlsx';
        (new Xlsx($spreadsheet))->save($tempPath1);

        // Impor pertama
        $result1 = $service->importSasaran($tempPath1, 'balita');
        $this->assertTrue($result1['status']);
        $this->assertEquals(2, $result1['success']);

        $countAfterBatch1 = Child::count();
        $this->assertEquals($initialChildCount + 2, $countAfterBatch1, 'Jumlah balita harus bertambah 2');

        // Catat data balita pertama yang sudah masuk
        $firstSavedMember = FamilyMember::where('name', 'Ananda Satu Uji')->first();
        $this->assertNotNull($firstSavedMember);
        $originalBirthDate = $firstSavedMember->birth_date;

        // 2. Buat file Excel kedua dengan data tambahan (termasuk jika ada NIK yang sama atau data baru)
        $spreadsheet2 = new Spreadsheet();
        $sheet2 = $spreadsheet2->getActiveSheet();
        $sheet2->fromArray([
            ['NIK', 'Nama Lengkap', 'Jenis Kelamin', 'Tanggal Lahir', 'Berat Badan (kg)', 'Tinggi Badan (cm)', 'Status Gizi', 'No KK', 'Nama Kepala Keluarga', 'Kab/Kota', 'Kecamatan', 'Desa/Kelurahan', 'Alamat Lengkap'],
            // Baris dengan NIK yang sama (harus menambah row baru tanpa menimpa data lama)
            ['3201019900010001', 'Ananda Tiga Uji Tambahan', 'L', '2024-05-01', '7.5', '71.0', 'gizi_kurang', '3201019900019999', 'Bapak Satu', 'KABUPATEN BANDUNG BARAT', 'PARONGPONG', 'CIHANJUANG', 'Jl. Uji No. 3'],
            // Baris dengan NIK baru
            ['3201019900010004', 'Ananda Empat Uji Tambahan', 'P', '2024-06-01', '8.0', '73.0', 'gizi_kurang', '3201019900019999', 'Bapak Satu', 'KABUPATEN BANDUNG BARAT', 'PARONGPONG', 'CIHANJUANG', 'Jl. Uji No. 4'],
        ]);

        $tempPath2 = tempnam(sys_get_temp_dir(), 'test_balita_2_') . '.xlsx';
        (new Xlsx($spreadsheet2))->save($tempPath2);

        // Impor kedua
        $result2 = $service->importSasaran($tempPath2, 'balita');
        $this->assertTrue($result2['status']);
        $this->assertEquals(2, $result2['success']);

        $countAfterBatch2 = Child::count();
        $this->assertEquals($countAfterBatch1 + 2, $countAfterBatch2, 'Jumlah balita harus kembali bertambah 2 row baru');

        // Pastikan data lama TIDAK tertimpa
        $firstSavedMemberAgain = FamilyMember::find($firstSavedMember->id);
        $this->assertEquals('Ananda Satu Uji', $firstSavedMemberAgain->name, 'Nama balita pertama lama tidak boleh tertimpa');
        $this->assertEquals($originalBirthDate, $firstSavedMemberAgain->birth_date, 'Tanggal lahir lama tidak boleh tertimpa');

        // Bersihkan file temporer
        @unlink($tempPath1);
        @unlink($tempPath2);
    }

    /**
     * Uji bahwa mengimpor sasaran ibu hamil KEK tidak menimpa sasaran lama,
     * melainkan selalu menambah baris (row) data baru.
     */
    public function test_import_bumil_appends_rows_and_does_not_overwrite_existing()
    {
        $service = app(ExcelImportService::class);

        $initialPregnantCount = PregnantMother::count();

        // Buat file Excel 1 Bumil
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['NIK', 'Nama Lengkap', 'Tanggal Lahir', 'Usia Kehamilan (Minggu)', 'LILA (cm)', 'Hb (g/dL)', 'Status Bumil', 'No KK', 'Nama Suami', 'Kab/Kota', 'Kecamatan', 'Desa/Kelurahan', 'Alamat Lengkap'],
            ['3201019900020001', 'Ibu Hamil Uji Satu', '1997-04-12', '14', '21.0', '10.2', 'kek', '3201019900029999', 'Suami Satu', 'KABUPATEN BANDUNG BARAT', 'PARONGPONG', 'CIHANJUANG', 'Jl. Melati No. 1'],
        ]);

        $tempPath1 = tempnam(sys_get_temp_dir(), 'test_bumil_1_') . '.xlsx';
        (new Xlsx($spreadsheet))->save($tempPath1);

        $result1 = $service->importSasaran($tempPath1, 'bumil_kek');
        $this->assertTrue($result1['status']);
        $this->assertEquals(1, $result1['success']);

        $this->assertEquals($initialPregnantCount + 1, PregnantMother::count(), 'Jumlah bumil harus bertambah 1');

        $firstBumil = PregnantMother::whereHas('member', function ($q) {
            $q->where('name', 'Ibu Hamil Uji Satu');
        })->first();
        $this->assertNotNull($firstBumil);
        $this->assertEquals(21.0, (float)$firstBumil->initial_lila);

        // Impor file 2 dengan data bumil kedua
        $spreadsheet2 = new Spreadsheet();
        $sheet2 = $spreadsheet2->getActiveSheet();
        $sheet2->fromArray([
            ['NIK', 'Nama Lengkap', 'Tanggal Lahir', 'Usia Kehamilan (Minggu)', 'LILA (cm)', 'Hb (g/dL)', 'Status Bumil', 'No KK', 'Nama Suami', 'Kab/Kota', 'Kecamatan', 'Desa/Kelurahan', 'Alamat Lengkap'],
            ['3201019900020002', 'Ibu Hamil Uji Dua', '1999-08-20', '20', '20.5', '9.8', 'kek', '3201019900029998', 'Suami Dua', 'KABUPATEN BANDUNG BARAT', 'PARONGPONG', 'CIHANJUANG', 'Jl. Melati No. 2'],
        ]);

        $tempPath2 = tempnam(sys_get_temp_dir(), 'test_bumil_2_') . '.xlsx';
        (new Xlsx($spreadsheet2))->save($tempPath2);

        $result2 = $service->importSasaran($tempPath2, 'bumil_kek');
        $this->assertTrue($result2['status']);
        $this->assertEquals(1, $result2['success']);

        $this->assertEquals($initialPregnantCount + 2, PregnantMother::count(), 'Jumlah bumil harus bertambah 2 row data');

        // Pastikan data bumil pertama tidak berubah
        $firstBumilAgain = PregnantMother::find($firstBumil->id);
        $this->assertEquals(21.0, (float)$firstBumilAgain->initial_lila);

        @unlink($tempPath1);
        @unlink($tempPath2);
    }
}
