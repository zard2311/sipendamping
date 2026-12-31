<?php

namespace App\Services;

use App\Models\District;
use App\Models\SubDistrict;
use App\Models\Village;
use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\Child;
use App\Models\ChildMeasurement;
use App\Models\PregnantMother;
use App\Models\User;
use App\Models\AsnProfile;
use App\Models\Opd;
use App\Models\UnitKerja;
use App\Models\Jabatan;
use App\Models\AuditLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class ExcelImportService
{
    /**
     * Cache internal untuk percepatan lookup wilayah & master data
     */
    protected array $districtCache = [];
    protected array $subDistrictCache = [];
    protected array $villageCache = [];
    protected array $opdCache = [];
    protected array $jabatanCache = [];

    public function __construct()
    {
        $this->warmupCaches();
    }

    protected function warmupCaches(): void
    {
        foreach (District::all() as $d) {
            $this->districtCache[strtoupper(trim($d->name))] = $d->id;
        }

        foreach (SubDistrict::all() as $s) {
            $key = $s->district_id . '_' . strtoupper(trim($s->name));
            $this->subDistrictCache[$key] = $s->id;
        }

        foreach (Village::all() as $v) {
            $key = $v->sub_district_id . '_' . strtoupper(trim($v->name));
            $this->villageCache[$key] = $v->id;
        }

        foreach (Opd::all() as $o) {
            $this->opdCache[strtoupper(trim($o->name))] = $o->id;
            $this->opdCache[strtoupper(trim($o->code))] = $o->id;
        }

        foreach (Jabatan::all() as $j) {
            $this->jabatanCache[strtoupper(trim($j->code))] = $j;
            $this->jabatanCache[strtoupper(trim($j->name))] = $j;
        }
    }

    /**
     * Buat Template Excel Sasaran Balita (Gizi Kurang & Stunting)
     */
    public function generateBalitaTemplate(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Sasaran Balita');

        $headers = [
            'nik_balita' => 'NIK BALITA (16 DIGIT)*',
            'nama_balita' => 'NAMA LENGKAP BALITA*',
            'jenis_kelamin' => 'JENIS KELAMIN (L/P)*',
            'tanggal_lahir' => 'TANGGAL LAHIR (YYYY-MM-DD)*',
            'berat_badan_kg' => 'BERAT BADAN (KG)*',
            'tinggi_badan_cm' => 'TINGGI / PANJANG BADAN (CM)*',
            'status_gizi' => 'STATUS GIZI (gizi_kurang / stunting / gizi_buruk / normal)*',
            'no_kk' => 'NOMOR KARTU KELUARGA (16 DIGIT)*',
            'nama_orang_tua' => 'NAMA ORANG TUA / AYAH / IBU*',
            'kab_kota' => 'KABUPATEN / KOTA*',
            'kecamatan' => 'KECAMATAN*',
            'desa_kelurahan' => 'DESA / KELURAHAN*',
            'posyandu' => 'NAMA POSYANDU',
            'puskesmas' => 'NAMA PUSKESMAS',
            'alamat_lengkap' => 'ALAMAT LENGKAP RT/RW*',
            'status_ekonomi' => 'STATUS EKONOMI (desil_1/desil_2/desil_3/desil_4/non_desil)',
            'bpjs_status' => 'BPJS STATUS (pbi_apbn/pbi_apbd/mandiri/non_bpjs)',
            'hpht' => 'HPHT (YYYY-MM-DD)',
            'hpl' => 'HPL (YYYY-MM-DD)',
        ];

        $col = 'A';
        foreach ($headers as $label) {
            $sheet->setCellValue("{$col}1", $label);
            $col++;
        }

        // Contoh Data 1 & 2 Balita
        $row1 = [
            '3217012405230001',
            'Ahmad Fauzan Nugraha',
            'L',
            '2024-05-15',
            '7.8',
            '74.5',
            'gizi_kurang',
            '3217012405100005',
            'Dedi Supriyadi',
            'KABUPATEN BANDUNG BARAT',
            'PARONGPONG',
            'CIHANJUANG',
            'Posyandu Melati 03',
            'Puskesmas Cihanjuang',
            'Kp. Cihanjuang RT 02 RW 05',
            'desil_1',
            'pbi_apbn',
        ];

        $row2 = [
            '3217016508230002',
            'Siti Aisyah Rahma',
            'P',
            '2024-02-10',
            '8.1',
            '71.0',
            'stunting',
            '3217016508120008',
            'Asep Hidayat',
            'KABUPATEN BANDUNG BARAT',
            'PARONGPONG',
            'CIHANJUANG RAHAYU',
            'Posyandu Mawar 02',
            'Puskesmas Cihanjuang',
            'Jl. Rahayu No. 12 RT 01 RW 04',
            'desil_1',
            'pbi_apbn',
        ];

        $this->fillRowExplicit($sheet, 2, $row1);
        $this->fillRowExplicit($sheet, 3, $row2);

        $lastCol = chr(ord('A') + count($headers) - 1);
        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '198754'], // Hijau Balita
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '0D5F38']],
            ],
        ]);

        $sheet->getRowDimension(1)->setRowHeight(36);
        for ($c = 'A'; $c <= $lastCol; $c++) {
            $sheet->getColumnDimension($c)->setAutoSize(true);
        }

        return $spreadsheet;
    }

    /**
     * Buat Template Excel Sasaran Ibu Hamil KEK (Kurang Energi Kronis & Anemia)
     */
    public function generateBumilTemplate(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Sasaran Bumil KEK');

        $headers = [
            'nik_ibu' => 'NIK IBU HAMIL (16 DIGIT)*',
            'nama_ibu_hamil' => 'NAMA LENGKAP IBU HAMIL*',
            'tanggal_lahir' => 'TANGGAL LAHIR (YYYY-MM-DD)*',
            'usia_kehamilan_minggu' => 'USIA KEHAMILAN (MINGGU)*',
            'lila_cm' => 'LILA (CM) [BATAS KEK < 23.5]*',
            'hb_g_dl' => 'KADAR HB (G/DL) [BATAS ANEMIA < 11.0]',
            'status_bumil' => 'STATUS BUMIL (kek / anemia / normal)*',
            'no_kk' => 'NOMOR KARTU KELUARGA (16 DIGIT)*',
            'nama_suami' => 'NAMA SUAMI / KEPALA KELUARGA*',
            'kab_kota' => 'KABUPATEN / KOTA*',
            'kecamatan' => 'KECAMATAN*',
            'desa_kelurahan' => 'DESA / KELURAHAN*',
            'posyandu' => 'NAMA POSYANDU',
            'puskesmas' => 'NAMA PUSKESMAS',
            'alamat_lengkap' => 'ALAMAT LENGKAP RT/RW*',
            'status_ekonomi' => 'STATUS EKONOMI (desil_1/desil_2/desil_3/desil_4/non_desil)',
            'bpjs_status' => 'BPJS STATUS (pbi_apbn/pbi_apbd/mandiri/non_bpjs)',
            'hpht' => 'HPHT (YYYY-MM-DD)',
            'hpl' => 'HPL (YYYY-MM-DD)',
        ];

        $col = 'A';
        foreach ($headers as $label) {
            $sheet->setCellValue("{$col}1", $label);
            $col++;
        }

        // Contoh Data 1 & 2 Ibu Hamil
        $row1 = [
            '3217016508980002',
            'Siti Maryam',
            '1998-08-25',
            '16',
            '21.5',
            '10.2',
            'kek',
            '3217016508120008',
            'Rahmat Hidayat',
            'KABUPATEN BANDUNG BARAT',
            'PARONGPONG',
            'CIHANJUANG',
            'Posyandu Melati 01',
            'Puskesmas Cihanjuang',
            'Jl. Cihanjuang No. 45 RT 01 RW 03',
            'desil_1',
            'pbi_apbn',
            '2026-08-30',
            '2027-06-06',
        ];

        $row2 = [
            '3217015403990005',
            'Nurul Fauziah',
            '1999-03-14',
            '22',
            '20.8',
            '9.8',
            'kek',
            '3217015403150007',
            'Iwan Setiawan',
            'KABUPATEN BANDUNG BARAT',
            'PARONGPONG',
            'SARIWANGI',
            'Posyandu Anggrek 04',
            'Puskesmas Cihanjuang',
            'Kp. Sariwangi RT 03 RW 02',
            'desil_1',
            'pbi_apbn',
            '2026-07-19',
            '2027-04-25',
        ];

        $this->fillRowExplicit($sheet, 2, $row1);
        $this->fillRowExplicit($sheet, 3, $row2);

        $lastCol = chr(ord('A') + count($headers) - 1);
        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'D63384'], // Pink/Magenta Bumil KEK
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'A61E4D']],
            ],
        ]);

        $sheet->getRowDimension(1)->setRowHeight(36);
        for ($c = 'A'; $c <= $lastCol; $c++) {
            $sheet->getColumnDimension($c)->setAutoSize(true);
        }

        return $spreadsheet;
    }

    /**
     * Buat Template Excel Sasaran Gabungan (Opsional)
     */
    public function generateSasaranTemplate(): Spreadsheet
    {
        return $this->generateBalitaTemplate();
    }

    /**
     * Buat Template Excel ASN Pendamping
     */
    public function generateAsnTemplate(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template ASN Pendamping');

        $headers = [
            'nip' => 'NIP (18 DIGIT)*',
            'nama_lengkap' => 'NAMA LENGKAP & GELAR*',
            'email' => 'EMAIL (OPSIONAL, DEFAULT NIP@SIPENDAMPING.ID)',
            'no_hp' => 'NOMOR HP / WHATSAPP*',
            'opd' => 'NAMA DINAS / BADAN / OPD*',
            'unit_kerja' => 'UNIT KERJA / BIDANG / BAGIAN',
            'jabatan' => 'JABATAN (JPT / Administrator / Pengawas / JF_MADYA / JF_MUDA / Pelaksana)*',
            'pangkat_golongan' => 'PANGKAT / GOLONGAN (misal: Pembina / IV.a)',
            'status_asn' => 'STATUS ASN (pns / pppk)',
            'kuota_target' => 'KUOTA TARGET SASARAN (1 - 10, DEFAULT SESUAI JABATAN)',
            'kab_kota_domisili' => 'KABUPATEN / KOTA DOMISILI',
            'kecamatan_domisili' => 'KECAMATAN DOMISILI',
            'desa_kelurahan_domisili' => 'DESA / KELURAHAN DOMISILI',
            'alamat_domisili' => 'ALAMAT DOMISILI LENGKAP',
        ];

        $col = 'A';
        foreach ($headers as $label) {
            $sheet->setCellValue("{$col}1", $label);
            $col++;
        }

        // Contoh Data 1: Administrator (Kuota 5)
        $row1 = [
            '197908152005011004',
            'Dr. H. Ahmad Suhendar, M.Si',
            'ahmad.suhendar@jabarprov.go.id',
            '081223344551',
            'Dinas Kesehatan Provinsi Jawa Barat',
            'Bidang Kesehatan Masyarakat',
            'Administrator',
            'Pembina / IV.a',
            'pns',
            '5',
            'KABUPATEN BANDUNG BARAT',
            'PARONGPONG',
            'CIHANJUANG',
            'Jl. Cihanjuang Indah No. 12 RT 03 RW 08',
        ];

        // Contoh Data 2: JF Ahli Muda (Kuota 1)
        $row2 = [
            '199004202018022003',
            'Dewi Sartika, S.ST',
            'dewi.sartika@jabarprov.go.id',
            '081398765432',
            'Dinas Kesehatan Provinsi Jawa Barat',
            'Puskesmas Cihanjuang',
            'JF_MUDA',
            'Penata / III.c',
            'pns',
            '1',
            'KABUPATEN BANDUNG BARAT',
            'PARONGPONG',
            'CIHANJUANG',
            'Komplek Cihanjuang Asri Blok B No. 7',
        ];

        $this->fillRowExplicit($sheet, 2, $row1);
        $this->fillRowExplicit($sheet, 3, $row2);

        // Styling Header Biru
        $lastCol = chr(ord('A') + count($headers) - 1);
        $headerRange = "A1:{$lastCol}1";

        $sheet->getStyle($headerRange)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '0D6EFD'], // Biru Primary
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '0A58CA']],
            ],
        ]);

        $sheet->getRowDimension(1)->setRowHeight(36);

        for ($c = 'A'; $c <= $lastCol; $c++) {
            $sheet->getColumnDimension($c)->setAutoSize(true);
        }

        return $spreadsheet;
    }

    protected function fillRowExplicit($sheet, int $rowIdx, array $values): void
    {
        $col = 'A';
        foreach ($values as $val) {
            $sheet->setCellValueExplicit("{$col}{$rowIdx}", (string)$val, DataType::TYPE_STRING);
            $col++;
        }
    }

    /**
     * Impor Data Sasaran (Balita Gizi Kurang & Bumil KEK)
     */
    /**
     * Muat spreadsheet dengan allowlist reader aman (Xlsx, Xls, Csv) dan batas resource.
     */
    protected function loadSpreadsheetRowsSafely(string $filePath, ?string $originalFilename = null, int $maxRows = 50000): array
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(180);
        }
        @ini_set('memory_limit', '512M');

        $ext = strtolower(pathinfo((string) ($originalFilename ?: $filePath), PATHINFO_EXTENSION));
        $allowedReaders = [
            'xlsx' => 'Xlsx',
            'xls' => 'Xls',
            'csv' => 'Csv',
            'txt' => 'Csv',
        ];

        $readerType = $allowedReaders[$ext] ?? IOFactory::identify($filePath);
        if (!in_array($readerType, ['Xlsx', 'Xls', 'Csv'], true)) {
            throw new \InvalidArgumentException('Format berkas spreadsheet tidak diizinkan.');
        }

        $reader = IOFactory::createReader($readerType);
        if (method_exists($reader, 'setReadDataOnly')) {
            $reader->setReadDataOnly(true);
        }

        $spreadsheet = $reader->load($filePath);
        $sheet = $spreadsheet->getActiveSheet();
        $highestRow = (int) $sheet->getHighestDataRow();
        if ($highestRow > $maxRows) {
            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);
            throw new \RuntimeException("Jumlah baris berkas melebihi batas maksimum ({$maxRows} baris). Pecah berkas menjadi beberapa bagian.");
        }

        $rows = $sheet->toArray(null, true, true, false);
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        return $rows;
    }

    public function importSasaran(string $filePath, ?string $forceTargetType = null, ?string $originalFilename = null): array
    {
        try {
            $rows = $this->loadSpreadsheetRowsSafely($filePath, $originalFilename);
        } catch (\Throwable $e) {
            return [
                'status' => false,
                'processed' => 0,
                'success' => 0,
                'errors' => [$e->getMessage()],
                'message' => 'Gagal membaca berkas Excel: ' . $e->getMessage(),
            ];
        }

        if (empty($rows) || count($rows) < 2) {
            return [
                'status' => false,
                'processed' => 0,
                'success' => 0,
                'errors' => ['File Excel kosong atau hanya berisi baris header.'],
                'message' => 'Berkas Excel tidak memiliki data untuk diimpor.',
            ];
        }

        // Cari baris header
        $headerRowIdx = 0;
        $headers = [];
        foreach ($rows as $idx => $row) {
            $cleaned = array_map(fn($v) => strtoupper(trim((string)$v)), $row);
            if (in_array('NIK', $cleaned) || in_array('NAMA', $cleaned) || in_array('NAMA LENGKAP', $cleaned) || in_array('NAMA LENGKAP BALITA*', $cleaned) || in_array('NIK BALITA (16 DIGIT)*', $cleaned) || in_array('NAMA LENGKAP IBU HAMIL*', $cleaned) || in_array('NIK IBU HAMIL (16 DIGIT)*', $cleaned) || in_array('JENIS SASARAN (BALITA / IBU_HAMIL)*', $cleaned)) {
                $headerRowIdx = $idx;
                $headers = $row;
                break;
            }
        }

        if (empty($headers)) {
            $headers = $rows[0];
            $headerRowIdx = 0;
        }

        $headerMap = [];
        foreach ($headers as $cIdx => $hVal) {
            $norm = strtolower(trim((string)$hVal));
            $norm = preg_replace('/[^a-z0-9_]/', '_', $norm);
            $norm = trim(preg_replace('/_+/', '_', $norm), '_');
            if ($norm) {
                $headerMap[$norm] = $cIdx;
            }
        }

        $processed = 0;
        $success = 0;
        $errors = [];
        $dataRows = array_slice($rows, $headerRowIdx + 1);
        $existingNiks = array_flip(FamilyMember::whereNotNull('nik')->pluck('nik')->all());
        $batchManifest = [
            'family_ids' => [],
            'member_ids' => [],
            'child_ids' => [],
            'pregnant_mother_ids' => [],
        ];

        foreach ($dataRows as $lineIdx => $row) {
            $rowNum = $headerRowIdx + $lineIdx + 2;

            // Lewati baris kosong
            if (empty(array_filter($row, fn($v) => !is_null($v) && trim((string)$v) !== ''))) {
                continue;
            }

            $processed++;

            try {
                $get = function(array $aliases, $default = '') use ($row, $headerMap) {
                    foreach ($aliases as $alias) {
                        $cleanAlias = strtolower(trim($alias));
                        $cleanAlias = preg_replace('/[^a-z0-9_]/', '_', $cleanAlias);
                        $cleanAlias = trim(preg_replace('/_+/', '_', $cleanAlias), '_');
                        if (isset($headerMap[$cleanAlias])) {
                            $idx = $headerMap[$cleanAlias];
                            if (isset($row[$idx]) && !is_null($row[$idx]) && trim((string)$row[$idx]) !== '') {
                                return trim((string)$row[$idx]);
                            }
                        }
                    }
                    return $default;
                };

                // Identifikasi jenis sasaran
                $rawJenis = strtoupper($get(['jenis_sasaran', 'sasaran', 'target_type', 'kategori'], ''));
                $targetType = 'balita';
                if ($forceTargetType === 'bumil_kek' || str_contains($rawJenis, 'BUMIL') || str_contains($rawJenis, 'HAMIL') || str_contains($rawJenis, 'IBU')) {
                    $targetType = 'ibu_hamil';
                }

                // Identifikasi NIK & Nama
                $rawNik = $this->cleanNik($get(['nik', 'nik_sasaran', 'nik_anak', 'nik_ibu', 'nik_balita_16_digit', 'nik_ibu_hamil_16_digit']));
                $nama = $get(['nama_lengkap', 'nama', 'nama_lengkap_sasaran', 'nama_anak', 'nama_ibu', 'nama_lengkap_balita', 'nama_lengkap_ibu_hamil']);

                // Izinkan nama sasaran kosong tanpa menolak baris data

                // JAMINAN TIDAK MENIMPA DATA LAMA & SELALU MENAMBAH ROW DATA:
                if (empty($rawNik) || $rawNik === '-') {
                    // Jika NIK di Excel kosong atau '-', simpan sebagai NULL (tampil '-' di layar)
                    $rawNik = null;
                } else {
                    // Jika NIK sudah ada di database, JANGAN menimpa data lama!
                    if (isset($existingNiks[$rawNik])) {
                        $rawNik = null;
                    } else {
                        $existingNiks[$rawNik] = true;
                    }
                }

                // Wilayah
                $kabRaw = $get(['kab_kota', 'kabupaten', 'kota', 'kabupaten_kota'], 'KABUPATEN BANDUNG BARAT');
                $kecRaw = $get(['kecamatan', 'kec'], 'PARONGPONG');
                $desaRaw = $get(['desa_kelurahan', 'desa', 'kelurahan', 'desa_kel'], 'CIHANJUANG');
                $posyandu = $get(['posyandu', 'nama_posyandu'], '');
                $puskesmas = $get(['puskesmas', 'nama_puskesmas'], '');
                $alamatDetail = $get(['alamat_lengkap', 'alamat', 'alamat_lengkap_rt_rw'], 'Jawa Barat');

                $districtId = $this->resolveDistrict($kabRaw);
                $subDistrictId = $this->resolveSubDistrict($districtId, $kecRaw);
                $villageId = $this->resolveVillage($subDistrictId, $desaRaw);

                $fullAlamat = $alamatDetail;
                if ($posyandu && !str_contains($fullAlamat, $posyandu)) {
                    $fullAlamat .= " (Posyandu: {$posyandu})";
                }
                if ($puskesmas && !str_contains($fullAlamat, $puskesmas)) {
                    $fullAlamat .= " (Pusk: {$puskesmas})";
                }

                // Keluarga
                $noKk = $this->cleanNik($get(['no_kk', 'nomor_kartu_keluarga', 'nomor_kartu_keluarga_16_digit', 'kk'], ''));
                if (empty($noKk)) {
                    $noKk = '32' . date('ym') . str_pad((string)mt_rand(1, 9999999999), 10, '0', STR_PAD_LEFT);
                }
                $namaKepala = $get(['nama_kepala_keluarga', 'nama_kepala_keluarga_ayah', 'nama_ortu', 'nama_ayah', 'nama_suami', 'nama_orang_tua_ayah_ibu', 'nama_suami_kepala_keluarga'], $nama !== '' ? "Keluarga {$nama}" : 'Keluarga');
                $statusEkonomi = $get(['status_ekonomi', 'desil', 'status_ekonomi_desil_1_desil_2_desil_3_desil_4_non_desil'], 'desil_1');
                if (!in_array($statusEkonomi, ['desil_1', 'desil_2', 'desil_3', 'desil_4', 'non_desil'])) {
                    $statusEkonomi = 'desil_1';
                }

                $bpjsStatus = $get(['bpjs_status', 'bpjs', 'bpjs_status_pbi_apbn_pbi_apbd_mandiri_non_bpjs'], 'pbi_apbn');
                if (!in_array($bpjsStatus, ['pbi_apbn', 'pbi_apbd', 'mandiri', 'non_bpjs'])) {
                    $bpjsStatus = 'pbi_apbn';
                }

                $jk = strtoupper($get(['jenis_kelamin', 'jk', 'jenis_kelamin_l_p'], $targetType === 'ibu_hamil' ? 'P' : 'L'));
                if (!in_array($jk, ['L', 'P'])) {
                    $jk = ($targetType === 'ibu_hamil') ? 'P' : 'L';
                }

                $tglLahir = $this->parseDate($get(['tanggal_lahir', 'tgl_lahir', 'tanggal_lahir_yyyy_mm_dd']), $targetType === 'ibu_hamil' ? '1998-01-01' : '2024-01-01');

                DB::beginTransaction();

                // 1. Simpan atau Temukan Family (Data keluarga lama tidak ditimpa)
                $family = Family::where('family_card_number', $noKk)->first();
                $isNewFamily = false;
                if (!$family) {
                    $family = Family::create([
                        'family_card_number' => $noKk,
                        'head_of_family_name' => $namaKepala,
                        'address' => $fullAlamat,
                        'village_id' => $villageId,
                        'economic_status' => $statusEkonomi,
                        'is_poor_family' => ($statusEkonomi !== 'non_desil'),
                        'bpjs_status' => $bpjsStatus,
                    ]);
                    $isNewFamily = true;
                }

                // 2. Simpan Family Member SELALU Sebagai Row Baru (Data orang lama tidak ditimpa)
                $member = FamilyMember::create([
                    'family_id' => $family->id,
                    'nik' => $rawNik,
                    'name' => ucwords(strtolower($nama)),
                    'relationship_status' => ($targetType === 'ibu_hamil') ? 'ibu' : 'anak',
                    'gender' => $jk,
                    'birth_date' => $tglLahir,
                ]);

                // 3. Simpan Entitas Sasaran SELALU Sebagai Row Baru (Menambah row data)
                if ($targetType === 'balita') {
                    $bb = (float)str_replace(',', '.', $get(['berat_badan_kg', 'berat', 'berat_badan', 'bb'], '8.0'));
                    $tb = (float)str_replace(',', '.', $get(['tinggi_badan_cm', 'tinggi', 'tinggi_badan', 'tb', 'tinggi_panjang_badan_cm'], '75.0'));
                    $statusGizi = strtolower($get(['status_gizi_balita', 'status_gizi', 'status', 'status_gizi_gizi_kurang_stunting_gizi_buruk_normal'], 'gizi_kurang'));

                    $underweightStatus = str_contains($statusGizi, 'buruk') ? 'gizi_buruk' : 'indikasi_underweight';
                    $stuntingStatus = str_contains($statusGizi, 'stunting') ? 'indikasi_stunting' : 'normal';

                    $child = Child::create([
                        'family_member_id' => $member->id,
                        'birth_weight' => max(1.5, min(5.0, $bb)),
                        'birth_length' => max(40.0, min(60.0, $tb)),
                        'latest_underweight_status' => $underweightStatus,
                        'latest_stunting_status' => $stuntingStatus,
                        'overall_risk_level' => 'high',
                    ]);

                    // Buat pengukuran awal riwayat KMS
                    $tglUkur = date('Y-m-d');
                    ChildMeasurement::create([
                        'child_id' => $child->id,
                        'measurement_date' => $tglUkur,
                        'age_in_months' => max(1, Carbon::parse($tglLahir)->diffInMonths(Carbon::now())),
                        'weight' => max(2.0, $bb),
                        'height' => max(45.0, $tb),
                        'status_bb_u' => 'berat_kurang',
                        'status_tb_u' => ($stuntingStatus !== 'normal') ? 'pendek' : 'normal',
                        'status_bb_tb' => 'gizi_kurang',
                        'stunting_risk_indication' => ($stuntingStatus !== 'normal'),
                        'wasting_risk_indication' => true,
                        'notes' => 'Impor Excel Tambahan Sasaran Baru',
                        'recorded_by' => auth()->id() ?? 1,
                    ]);
                } else {
                    $usiaHamil = (int)$get(['usia_kehamilan_minggu', 'usia_hamil', 'gestational_age'], 16);
                    $lila = (float)str_replace(',', '.', $get(['lila_cm', 'lila', 'initial_lila', 'lila_cm_batas_kek_23_5'], '21.5'));
                    $hb = (float)str_replace(',', '.', $get(['hb_g_dl', 'hb', 'initial_hb', 'kadar_hb_g_dl_batas_anemia_11_0'], '10.5'));
                    $statusBumil = strtolower($get(['status_bumil', 'status', 'status_bumil_kek_anemia_normal'], 'kek'));

                    $isKek = ($lila > 0 && $lila < 23.5) || str_contains($statusBumil, 'kek');
                    $isAnemia = ($hb > 0 && $hb < 11.0) || str_contains($statusBumil, 'anemia');

                    $rawHpht = $get(['hpht', 'hpht_yyyy_mm_dd'], '');
                    $rawHpl = $get(['hpl', 'hpl_yyyy_mm_dd'], '');
                    $hpht = $rawHpht !== ''
                        ? $this->parseDate($rawHpht, Carbon::now()->subWeeks(max(1, $usiaHamil))->toDateString())
                        : Carbon::now()->subWeeks(max(1, $usiaHamil))->toDateString();
                    $hpl = $rawHpl !== ''
                        ? $this->parseDate($rawHpl, Carbon::parse($hpht)->addDays(280)->toDateString())
                        : Carbon::parse($hpht)->addDays(280)->toDateString();

                    $bumil = PregnantMother::create([
                        'family_member_id' => $member->id,
                        'hpht' => $hpht,
                        'hpl' => $hpl,
                        'gestational_age_weeks_init' => $usiaHamil,
                        'initial_lila' => max(15.0, $lila),
                        'initial_hb' => max(5.0, $hb),
                        'is_kek_indicator' => $isKek,
                        'is_anemia_indicator' => $isAnemia,
                        'status' => 'pregnant',
                    ]);
                }

                DB::commit();
                if ($isNewFamily) {
                    $batchManifest['family_ids'][] = $family->id;
                }
                $batchManifest['member_ids'][] = $member->id;
                if ($targetType === 'balita' && isset($child)) {
                    $batchManifest['child_ids'][] = $child->id;
                } elseif (isset($bumil)) {
                    $batchManifest['pregnant_mother_ids'][] = $bumil->id;
                }
                $success++;
            } catch (\Exception $e) {
                DB::rollBack();
                $errors[] = "Baris #{$rowNum}: " . $e->getMessage();
            }
        }

        // Simpan manifest batch untuk kebutuhan rollback impor
        $batchId = null;
        if ($success > 0) {
            $batchId = 'sasaran_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4));
            $batchDir = storage_path('app/import_batches');
            if (!is_dir($batchDir)) {
                @mkdir($batchDir, 0775, true);
            }
            file_put_contents($batchDir . DIRECTORY_SEPARATOR . $batchId . '.json', json_encode($batchManifest));
        }

        // Catat Audit Trail
        $fileLabel = $originalFilename ? basename($originalFilename) : basename($filePath);
        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'IMPORT_EXCEL_SASARAN',
            'module' => 'Data Sasaran',
            'description' => "Impor Excel Sasaran ({$fileLabel}): diproses {$processed} baris, {$success} berhasil, " . count($errors) . " kendala.",
            'new_values' => [
                'filename' => $fileLabel,
                'batch_id' => $batchId,
                'processed' => $processed,
                'success' => $success,
                'errors_count' => count($errors),
            ],
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        return [
            'status' => $success > 0,
            'processed' => $processed,
            'success' => $success,
            'errors' => $errors,
            'message' => "Proses impor sasaran selesai: {$success} dari {$processed} data berhasil disimpan.",
        ];
    }

    /**
     * Rollback / Batalkan Batch Impor Sasaran Berdasarkan AuditLog
     */
    public function rollbackSasaranBatch(AuditLog $log): array
    {
        if ($log->action !== 'IMPORT_EXCEL_SASARAN') {
            return ['status' => false, 'message' => 'Hanya log impor sasaran yang dapat di-rollback.'];
        }

        $meta = $log->new_values ?? [];
        if (!empty($meta['rolled_back_at'])) {
            return ['status' => false, 'message' => 'Batch impor ini sudah pernah di-rollback sebelumnya.'];
        }

        $batchId = $meta['batch_id'] ?? null;
        if (!$batchId) {
            return ['status' => false, 'message' => 'Log impor lama tidak memiliki data batch untuk di-rollback otomatis.'];
        }

        $batchFile = storage_path('app/import_batches' . DIRECTORY_SEPARATOR . basename($batchId) . '.json');
        if (!is_file($batchFile)) {
            return ['status' => false, 'message' => 'Berkas manifest batch impor tidak ditemukan.'];
        }

        $manifest = json_decode((string) file_get_contents($batchFile), true);
        if (!is_array($manifest)) {
            return ['status' => false, 'message' => 'Data manifest batch impor rusak atau tidak valid.'];
        }

        $childIds = array_values(array_unique(array_map('intval', $manifest['child_ids'] ?? [])));
        $bumilIds = array_values(array_unique(array_map('intval', $manifest['pregnant_mother_ids'] ?? [])));
        $memberIds = array_values(array_unique(array_map('intval', $manifest['member_ids'] ?? [])));
        $familyIds = array_values(array_unique(array_map('intval', $manifest['family_ids'] ?? [])));

        $deletedTargets = 0;

        DB::beginTransaction();
        try {
            foreach (array_chunk($childIds, 500) as $chunk) {
                ChildMeasurement::whereIn('child_id', $chunk)->delete();
                \App\Models\AssignmentItem::whereIn('child_id', $chunk)->delete();
                $deletedTargets += Child::whereIn('id', $chunk)->forceDelete();
            }

            foreach (array_chunk($bumilIds, 500) as $chunk) {
                \App\Models\AssignmentItem::whereIn('pregnant_mother_id', $chunk)->delete();
                $deletedTargets += PregnantMother::whereIn('id', $chunk)->forceDelete();
            }

            foreach (array_chunk($memberIds, 500) as $chunk) {
                FamilyMember::whereIn('id', $chunk)->forceDelete();
            }

            foreach (array_chunk($familyIds, 500) as $chunk) {
                Family::whereIn('id', $chunk)
                    ->whereDoesntHave('members')
                    ->whereDoesntHave('assignments')
                    ->forceDelete();
            }

            $meta['rolled_back_at'] = now()->toDateTimeString();
            $meta['rolled_back_by'] = auth()->user()?->name ?? 'Administrator';
            $meta['rolled_back_count'] = $deletedTargets;
            $log->update(['new_values' => $meta]);

            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'ROLLBACK_IMPORT_SASARAN',
                'module' => 'Data Sasaran',
                'description' => "Rollback impor sasaran (" . ($meta['filename'] ?? $batchId) . "): {$deletedTargets} data sasaran dibatalkan/dihapus.",
                'new_values' => [
                    'source_audit_log_id' => $log->id,
                    'filename' => $meta['filename'] ?? null,
                    'deleted_targets' => $deletedTargets,
                ],
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return ['status' => false, 'message' => 'Gagal melakukan rollback impor: ' . $e->getMessage()];
        }

        @unlink($batchFile);

        return [
            'status' => true,
            'deleted' => $deletedTargets,
            'message' => "Rollback berhasil: {$deletedTargets} data sasaran dari file " . ($meta['filename'] ?? $batchId) . " telah dibatalkan dan dihapus.",
        ];
    }

    /**
     * Impor Data ASN Pendamping
     */
    public function importAsn(string $filePath, ?string $originalFilename = null): array
    {
        try {
            $rows = $this->loadSpreadsheetRowsSafely($filePath, $originalFilename);
        } catch (\Throwable $e) {
            return [
                'status' => false,
                'processed' => 0,
                'success' => 0,
                'errors' => [$e->getMessage()],
                'message' => 'Gagal membaca berkas Excel ASN: ' . $e->getMessage(),
            ];
        }

        if (empty($rows) || count($rows) < 2) {
            return [
                'status' => false,
                'processed' => 0,
                'success' => 0,
                'errors' => ['File Excel kosong atau hanya berisi baris header.'],
                'message' => 'Berkas Excel ASN tidak memiliki data untuk diimpor.',
            ];
        }

        $headerRowIdx = 0;
        $headers = [];
        foreach ($rows as $idx => $row) {
            $cleaned = array_map(fn($v) => strtoupper(trim((string)$v)), $row);
            if (in_array('NIP', $cleaned) || in_array('NIP (18 DIGIT)*', $cleaned) || in_array('NAMA', $cleaned) || in_array('NAMA LENGKAP & GELAR*', $cleaned)) {
                $headerRowIdx = $idx;
                $headers = $row;
                break;
            }
        }

        if (empty($headers)) {
            $headers = $rows[0];
            $headerRowIdx = 0;
        }

        $headerMap = [];
        foreach ($headers as $cIdx => $hVal) {
            $norm = strtolower(trim((string)$hVal));
            $norm = preg_replace('/[^a-z0-9_]/', '_', $norm);
            $norm = trim(preg_replace('/_+/', '_', $norm), '_');
            if ($norm) {
                $headerMap[$norm] = $cIdx;
            }
        }

        $processed = 0;
        $success = 0;
        $errors = [];
        $dataRows = array_slice($rows, $headerRowIdx + 1);
        $existingNiks = array_flip(FamilyMember::whereNotNull('nik')->pluck('nik')->all());
        $batchManifest = [
            'family_ids' => [],
            'member_ids' => [],
            'child_ids' => [],
            'pregnant_mother_ids' => [],
        ];

        foreach ($dataRows as $lineIdx => $row) {
            $rowNum = $headerRowIdx + $lineIdx + 2;

            if (empty(array_filter($row, fn($v) => !is_null($v) && trim((string)$v) !== ''))) {
                continue;
            }

            $processed++;

            try {
                $get = function(array $aliases, $default = '') use ($row, $headerMap) {
                    foreach ($aliases as $alias) {
                        $cleanAlias = strtolower(trim($alias));
                        $cleanAlias = preg_replace('/[^a-z0-9_]/', '_', $cleanAlias);
                        $cleanAlias = trim(preg_replace('/_+/', '_', $cleanAlias), '_');
                        if (isset($headerMap[$cleanAlias])) {
                            $idx = $headerMap[$cleanAlias];
                            if (isset($row[$idx]) && !is_null($row[$idx]) && trim((string)$row[$idx]) !== '') {
                                return trim((string)$row[$idx]);
                            }
                        }
                    }
                    return $default;
                };

                $nip = $this->cleanNik($get(['nip', 'nip_18_digit', 'nomor_induk_pegawai']));
                $nama = $get(['nama_lengkap', 'nama', 'nama_lengkap_gelar', 'nama_pegawai']);

                if (empty($nip)) {
                    $baseNip = '99' . date('ymd');
                    do {
                        $nip = $baseNip . str_pad((string)mt_rand(1, 9999999999), 10, '0', STR_PAD_LEFT);
                    } while (AsnProfile::where('nip', $nip)->exists());
                }

                $email = strtolower($get(['email', 'alamat_email'], "{$nip}@sipendamping.id"));
                $phone = $get(['no_hp', 'telepon', 'whatsapp', 'nomor_hp'], '081234567890');
                $opdName = $get(['opd', 'nama_opd', 'nama_dinas_badan_opd', 'perangkat_daerah'], 'Dinas Kesehatan Provinsi Jawa Barat');
                $unitKerjaName = $get(['unit_kerja', 'bidang', 'bagian', 'seksi'], '');
                $jabatanRaw = $get(['jabatan', 'eselon', 'nama_jabatan'], 'JF_MUDA');
                $pangkat = $get(['pangkat_golongan', 'pangkat', 'golongan'], 'Penata / III.c');
                $statusAsn = strtolower($get(['status_asn', 'status'], 'pns'));
                if (!in_array($statusAsn, ['pns', 'pppk', 'other'])) {
                    $statusAsn = 'pns';
                }

                // Resolusi OPD
                $opdId = $this->resolveOpd($opdName);

                // Resolusi Unit Kerja
                $unitKerjaId = null;
                if (!empty($unitKerjaName)) {
                    $unit = UnitKerja::firstOrCreate(
                        ['opd_id' => $opdId, 'name' => trim($unitKerjaName)]
                    );
                    $unitKerjaId = $unit->id;
                }

                // Resolusi Jabatan & Kuota
                $jabatan = $this->resolveJabatan($jabatanRaw);
                $kuotaInput = (int)$get(['kuota_target', 'kuota', 'target_kuota'], 0);
                $quota = ($kuotaInput > 0) ? $kuotaInput : ($jabatan->default_quota ?? 1);

                // Resolusi Wilayah Domisili ASN
                $kabDom = $get(['kab_kota_domisili', 'kab_domisili', 'kabupaten_domisili'], '');
                $kecDom = $get(['kecamatan_domisili', 'kec_domisili'], '');
                $desaDom = $get(['desa_kelurahan_domisili', 'desa_domisili'], '');
                $alamatDom = $get(['alamat_domisili', 'alamat_rumah', 'domisili_address'], '');

                $distId = !empty($kabDom) ? $this->resolveDistrict($kabDom) : null;
                $subId = ($distId && !empty($kecDom)) ? $this->resolveSubDistrict($distId, $kecDom) : null;
                $vilId = ($subId && !empty($desaDom)) ? $this->resolveVillage($subId, $desaDom) : null;

                DB::beginTransaction();

                // 1. Simpan atau Update Akun User
                $user = User::where('email', $email)->orWhereHas('asnProfile', function ($p) use ($nip) {
                    $p->where('nip', $nip);
                })->first();

                if (!$user) {
                    $tempPassword = \Illuminate\Support\Str::password(14, letters: true, numbers: true, symbols: true);
                    $user = User::create([
                        'name' => $nama,
                        'email' => $email,
                        'phone_number' => $phone,
                        'password' => Hash::make($tempPassword),
                        'role' => 'asn_pendamping',
                        'is_active' => true,
                        'must_change_password' => true,
                    ]);

                    AsnProfile::create([
                        'user_id' => $user->id,
                        'nip' => $nip,
                        'name' => $nama,
                        'jabatan_id' => $jabatan->id,
                        'rank_group' => $pangkat,
                        'opd_id' => $opdId,
                        'unit_kerja_id' => $unitKerjaId,
                        'quota_target' => $quota,
                        'status_asn' => $statusAsn,
                        'district_id' => $distId,
                        'sub_district_id' => $subId,
                        'village_id' => $vilId,
                        'domicile_address' => $alamatDom ?: ($desaDom ? "{$desaDom}, Kec. {$kecDom}, {$kabDom}" : null),
                    ]);
                } else {
                    // JANGAN MENIMPA DATA LAMA ASN:
                    // Jika profil sudah ada di database, pertahankan data domisili, kuota, dan penugasan yang sudah ada
                    $profile = $user->asnProfile;
                    if ($profile) {
                        $updateData = [];
                        // Hanya melengkapi jika di database masih kosong (non-destructive)
                        if (empty($profile->domicile_address) && (!empty($alamatDom) || !empty($desaDom))) {
                            $updateData['domicile_address'] = $alamatDom ?: "{$desaDom}, Kec. {$kecDom}, {$kabDom}";
                            if ($distId && empty($profile->district_id)) $updateData['district_id'] = $distId;
                            if ($subId && empty($profile->sub_district_id)) $updateData['sub_district_id'] = $subId;
                            if ($vilId && empty($profile->village_id)) $updateData['village_id'] = $vilId;
                        }
                        if (empty($profile->unit_kerja_id) && $unitKerjaId) {
                            $updateData['unit_kerja_id'] = $unitKerjaId;
                        }
                        if (!empty($updateData)) {
                            $profile->update($updateData);
                        }
                    }
                }

                DB::commit();
                $success++;
            } catch (\Exception $e) {
                DB::rollBack();
                $errors[] = "Baris #{$rowNum} (NIP: {$nip}): " . $e->getMessage();
            }
        }

        $fileLabel = $originalFilename ? basename($originalFilename) : basename($filePath);
        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'IMPORT_EXCEL_ASN',
            'module' => 'Administrasi ASN',
            'description' => "Impor Excel ASN ({$fileLabel}): diproses {$processed} baris, {$success} berhasil, " . count($errors) . " kendala.",
            'new_values' => [
                'filename' => $fileLabel,
                'processed' => $processed,
                'success' => $success,
                'errors_count' => count($errors),
            ],
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        return [
            'status' => $success > 0,
            'processed' => $processed,
            'success' => $success,
            'errors' => $errors,
            'message' => "Proses impor ASN selesai: {$success} dari {$processed} pegawai ASN berhasil disimpan/diperbarui.",
        ];
    }

    // ==========================================
    // HELPER INTERNAL RESOLUSI WILAYAH & MASTER
    // ==========================================

    public function resolveDistrict(string $rawName): int
    {
        $rawUpper = strtoupper(trim($rawName));
        $normalizedFull = preg_replace('/^KAB\.?\s+/i', 'KABUPATEN ', $rawUpper);
        $normalizedFull = trim(preg_replace('/\s+/', ' ', $normalizedFull));

        // Cek exact match terlebih dahulu (membedakan Kota vs Kabupaten)
        if ($normalizedFull !== '' && isset($this->districtCache[$normalizedFull])) {
            return $this->districtCache[$normalizedFull];
        }

        $isExplicitKota = (bool) preg_match('/^KOTA\b/i', $normalizedFull);
        $isExplicitKab = (bool) preg_match('/^KABUPATEN\b/i', $normalizedFull);

        $clean = preg_replace('/^(KABUPATEN|KOTA|KAB\.?)\s+/i', '', $rawUpper);
        $clean = trim($clean);

        if (empty($clean) || $clean === 'NAN') {
            $clean = 'BANDUNG BARAT';
        }

        foreach ($this->districtCache as $cachedName => $id) {
            if ($isExplicitKota && !str_starts_with($cachedName, 'KOTA ')) {
                continue;
            }
            if ($isExplicitKab && !str_starts_with($cachedName, 'KABUPATEN ')) {
                continue;
            }
            if ($cachedName === $normalizedFull || str_contains($cachedName, $clean) || str_contains($clean, $cachedName)) {
                return $id;
            }
        }

        // Cari di DB langsung dengan memperhatikan prefix Kota/Kabupaten
        $distQuery = District::where('name', 'LIKE', "%{$clean}%");
        if ($isExplicitKota) {
            $distQuery->where('name', 'LIKE', 'Kota %');
        } elseif ($isExplicitKab) {
            $distQuery->where('name', 'LIKE', 'Kabupaten %');
        }
        $dist = $distQuery->first();

        if ($dist) {
            $this->districtCache[strtoupper(trim($dist->name))] = $dist->id;
            return $dist->id;
        }

        // Buat baru jika belum ada
        $code = 'DIST_' . str_pad((string)(count($this->districtCache) + 1), 3, '0', STR_PAD_LEFT);
        $newDist = District::create([
            'code' => $code,
            'name' => ucwords(strtolower($rawName)),
        ]);

        $this->districtCache[strtoupper(trim($newDist->name))] = $newDist->id;
        return $newDist->id;
    }

    public function resolveSubDistrict(int $districtId, string $rawName): int
    {
        $clean = strtoupper(trim($rawName));
        $clean = preg_replace('/^(KECAMATAN|KEC\.?)\s+/i', '', $clean);
        $clean = trim($clean);

        if (empty($clean) || $clean === 'NAN') {
            $clean = 'WILAYAH LAIN';
        }

        $cacheKey = "{$districtId}_{$clean}";
        if (isset($this->subDistrictCache[$cacheKey])) {
            return $this->subDistrictCache[$cacheKey];
        }

        $sub = SubDistrict::where('district_id', $districtId)
            ->where(function($q) use ($clean) {
                $q->where('name', 'LIKE', "%{$clean}%")
                  ->orWhereRaw('UPPER(name) = ?', [$clean]);
            })->first();

        if ($sub) {
            $this->subDistrictCache[$cacheKey] = $sub->id;
            return $sub->id;
        }

        $code = "SUB_{$districtId}_" . str_pad((string)(count($this->subDistrictCache) + 1), 4, '0', STR_PAD_LEFT);
        $newSub = SubDistrict::create([
            'district_id' => $districtId,
            'code' => $code,
            'name' => ucwords(strtolower($rawName)),
        ]);

        $this->subDistrictCache[$cacheKey] = $newSub->id;
        return $newSub->id;
    }

    public function resolveVillage(int $subDistrictId, string $rawName): int
    {
        $clean = strtoupper(trim($rawName));
        $clean = preg_replace('/^(DESA|KELURAHAN|DES\.?|KEL\.?)\s+/i', '', $clean);
        $clean = trim($clean);

        if (empty($clean) || $clean === 'NAN') {
            $clean = 'DESA LAIN';
        }

        $cacheKey = "{$subDistrictId}_{$clean}";
        if (isset($this->villageCache[$cacheKey])) {
            return $this->villageCache[$cacheKey];
        }

        $vil = Village::where('sub_district_id', $subDistrictId)
            ->where(function($q) use ($clean) {
                $q->where('name', 'LIKE', "%{$clean}%")
                  ->orWhereRaw('UPPER(name) = ?', [$clean]);
            })->first();

        if ($vil) {
            $this->villageCache[$cacheKey] = $vil->id;
            return $vil->id;
        }

        $code = "VIL_{$subDistrictId}_" . strtoupper(substr(md5($cacheKey), 0, 6));
        while (Village::where('code', $code)->exists()) {
            $code = "VIL_{$subDistrictId}_" . strtoupper(substr(md5($cacheKey . mt_rand(1, 9999)), 0, 6));
        }
        $newVil = Village::create([
            'sub_district_id' => $subDistrictId,
            'code' => $code,
            'name' => ucwords(strtolower($rawName)),
        ]);

        $this->villageCache[$cacheKey] = $newVil->id;
        return $newVil->id;
    }

    public function resolveOpd(string $rawName): int
    {
        $clean = strtoupper(trim($rawName));
        if (isset($this->opdCache[$clean])) {
            return $this->opdCache[$clean];
        }

        $opd = Opd::where('name', 'LIKE', "%{$rawName}%")
            ->orWhere('code', 'LIKE', "%{$rawName}%")
            ->first();

        if ($opd) {
            $this->opdCache[$clean] = $opd->id;
            return $opd->id;
        }

        $code = 'OPD_' . str_pad((string)(Opd::count() + 1), 3, '0', STR_PAD_LEFT);
        $newOpd = Opd::create([
            'code' => $code,
            'name' => ucwords(strtolower($rawName)),
        ]);

        $this->opdCache[$clean] = $newOpd->id;
        return $newOpd->id;
    }

    public function resolveJabatan(string $rawName): Jabatan
    {
        $clean = strtoupper(trim($rawName));

        // Prioritas pencocokan kata kunci
        if (str_contains($clean, 'SEKDA') || str_contains($clean, 'SEKRETARIS DAERAH')) {
            $match = Jabatan::where('code', 'SEKDA')->first();
            if ($match) return $match;
        }

        if (str_contains($clean, 'JPT') || str_contains($clean, 'ESELON II') || str_contains($clean, 'KEPALA DINAS')) {
            $match = Jabatan::where('code', 'JPT')->first();
            if ($match) return $match;
        }

        if (str_contains($clean, 'ADMINISTRATOR') || str_contains($clean, 'ESELON III') || str_contains($clean, 'KABID') || str_contains($clean, 'SEKRETARIS')) {
            $match = Jabatan::where('code', 'ADMINISTRATOR')->first();
            if ($match) return $match;
        }

        if (str_contains($clean, 'PENGAWAS') || str_contains($clean, 'ESELON IV') || str_contains($clean, 'KASI') || str_contains($clean, 'KASUBAG')) {
            $match = Jabatan::where('code', 'PENGAWAS')->first();
            if ($match) return $match;
        }

        if (str_contains($clean, 'UTAMA')) {
            $match = Jabatan::where('code', 'JF_UTAMA')->first();
            if ($match) return $match;
        }

        if (str_contains($clean, 'MADYA')) {
            $match = Jabatan::where('code', 'JF_MADYA')->first();
            if ($match) return $match;
        }

        if (str_contains($clean, 'MUDA') || str_contains($clean, 'JF') || str_contains($clean, 'FUNGSIONAL')) {
            $match = Jabatan::where('code', 'JF_MUDA')->first();
            if ($match) return $match;
        }

        // Cek langsung dari cache atau name
        foreach ($this->jabatanCache as $key => $j) {
            if (str_contains($clean, $key) || str_contains($key, $clean)) {
                return $j;
            }
        }

        return Jabatan::first() ?? Jabatan::create([
            'code' => 'JF_MUDA',
            'name' => 'Jabatan Fungsional Ahli Muda',
            'default_quota' => 1,
        ]);
    }

    protected function cleanNik(string $nik): string
    {
        $cleaned = trim($nik);
        $cleaned = preg_replace('/\.0$/', '', $cleaned);
        $cleaned = preg_replace('/[^a-zA-Z0-9_]/', '', $cleaned);
        return $cleaned;
    }

    protected function parseDate(?string $dateStr, string $default): string
    {
        $dateStr = trim((string)$dateStr);
        if ($dateStr === '' || $dateStr === '-' || $dateStr === '0' || preg_match('/^0{2,4}[-\/]0{1,2}[-\/]0{1,4}$/', $dateStr)) {
            return $default;
        }

        // Cek apakah angka serial Excel
        if (is_numeric($dateStr) && (float)$dateStr > 20000) {
            try {
                $dt = ExcelDate::excelToDateTimeObject((float)$dateStr);
                $year = (int)$dt->format('Y');
                if ($year >= 1900 && $year <= 2100) {
                    return $dt->format('Y-m-d');
                }
            } catch (\Exception $e) {
                // Lanjut ke string parse
            }
        }

        try {
            $parsed = Carbon::parse($dateStr);
            if ($parsed->year < 1900 || $parsed->year > 2100) {
                return $default;
            }
            return $parsed->format('Y-m-d');
        } catch (\Exception $e) {
            return $default;
        }
    }
}
