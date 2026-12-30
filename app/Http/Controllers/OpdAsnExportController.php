<?php

namespace App\Http\Controllers;

use App\Models\AsnProfile;
use App\Models\Opd;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class OpdAsnExportController extends Controller
{
    /**
     * Ekspor Rekap Pegawai ASN Dinas (Sudah Memilih + Daftar Sasaran ATAU Belum Memilih)
     * Format: excel (.xlsx) | pdf (.pdf)
     * Hak Akses: Super Admin, Admin Program, Sekda, dan JPT / Pimpinan OPD
     */
    public function export(Request $request, string $type, string $format)
    {
        $user = Auth::user();
        $canExport = $user && (
            $user->isSuperAdmin()
            || $user->isAdminProgram()
            || $user->isSekda()
            || $user->isPimpinan()
            || $user->isJpt()
        );

        if (!$canExport) {
            abort(403, 'Akses ekspor rekap ASN Dinas khusus untuk Administrator, Sekda, dan JPT/Pimpinan OPD.');
        }

        $isGlobalViewer = $user->isSuperAdmin() || $user->isAdminProgram() || $user->isSekda();

        // Tentukan cakupan OPD / UOBK / Biro
        $selectedOpd = null;
        $scopedUnitKerja = null;
        if (!$isGlobalViewer) {
            $opdId = $user->asnProfile?->opd_id;
            if (!$opdId) {
                abort(403, 'Profil OPD Pimpinan belum terhubung.');
            }
            $selectedOpd = Opd::find($opdId);
            if ($user->asnProfile?->unit_kerja_id) {
                $unitUpper = strtoupper((string) ($user->asnProfile->unitKerja?->name ?? ''));
                if (str_contains($unitUpper, 'UNIT ORGANISASI BERSIFAT KHUSUS') || str_contains($unitUpper, 'UOBK') || str_contains($unitUpper, 'RUMAH SAKIT') || str_contains($unitUpper, 'BIRO')) {
                    $scopedUnitKerja = $user->asnProfile->unitKerja;
                }
            }
        } elseif ($request->filled('opd_filter') || $request->filled('unassigned_opd_filter')) {
            $opdFilter = trim((string) ($request->input('opd_filter') ?? $request->input('unassigned_opd_filter')));
            if (str_starts_with($opdFilter, 'opd:')) {
                $selectedOpd = Opd::find((int) substr($opdFilter, 4));
            } elseif (str_starts_with($opdFilter, 'biro:')) {
                $scopedUnitKerja = \App\Models\UnitKerja::find((int) substr($opdFilter, 5));
                if ($scopedUnitKerja?->opd_id) {
                    $selectedOpd = Opd::find($scopedUnitKerja->opd_id);
                }
            }
        } elseif ($request->filled('opd_id')) {
            $selectedOpd = Opd::find((int) $request->input('opd_id'));
            if ($request->filled('unit_kerja_id')) {
                $scopedUnitKerja = \App\Models\UnitKerja::find((int) $request->input('unit_kerja_id'));
            }
        } elseif ($request->filled('unit_kerja_id')) {
            $scopedUnitKerja = \App\Models\UnitKerja::find((int) $request->input('unit_kerja_id'));
            if ($scopedUnitKerja?->opd_id) {
                $selectedOpd = Opd::find($scopedUnitKerja->opd_id);
            }
        }

        $query = AsnProfile::query()
            ->with([
                'user',
                'jabatan',
                'opd',
                'unitKerja',
                'district',
                'subDistrict',
                'village',
            ]);

        if ($selectedOpd) {
            $query->where('opd_id', $selectedOpd->id);
        } else {
            $searchOpd = trim((string) ($request->input('search_opd') ?? $request->input('unassigned_opd') ?? ''));
            if ($searchOpd !== '') {
                $query->whereHas('opd', function ($q) use ($searchOpd) {
                    $q->where('name', 'like', "%{$searchOpd}%")
                      ->orWhere('code', 'like', "%{$searchOpd}%");
                });
            }
        }

        if ($scopedUnitKerja) {
            $query->where('unit_kerja_id', $scopedUnitKerja->id);
        }

        // Filter pencarian nama / NIP
        $searchText = trim((string) (
            $request->input('search_asn')
            ?? $request->input('search_nip')
            ?? $request->input('unassigned_nip')
            ?? $request->input('unassigned_name')
            ?? ''
        ));
        if ($searchText !== '') {
            $query->where(function ($q) use ($searchText) {
                $q->where('name', 'like', "%{$searchText}%")
                  ->orWhere('nip', 'like', "%{$searchText}%");
            });
        }

        if ($type === 'assigned') {
            $query->whereHas('activeAssignments')
                ->with([
                    'activeAssignments.family.village.subDistrict.district',
                    'activeAssignments.items.child.member',
                    'activeAssignments.items.pregnantMother.member',
                    'activeAssignments.eggDistributions',
                    'activeAssignments.visits',
                ]);

            $searchSasaran = trim((string) $request->input('search_sasaran', ''));
            if ($searchSasaran !== '') {
                $query->whereHas('activeAssignments', function ($aq) use ($searchSasaran) {
                    $aq->whereHas('family', fn($fq) => $fq->where('head_of_family_name', 'like', "%{$searchSasaran}%"))
                       ->orWhereHas('items.child.member', fn($mq) => $mq->where('name', 'like', "%{$searchSasaran}%"))
                       ->orWhereHas('items.pregnantMother.member', fn($mq) => $mq->where('name', 'like', "%{$searchSasaran}%"));
                });
            }
        } else {
            $query->whereDoesntHave('activeAssignments');
        }

        $profiles = $query->orderBy('opd_id')->orderBy('name')->get();

        // Bentuk struktur baris siap cetak Excel & PDF
        $rows = $profiles->map(function (AsnProfile $asn) use ($type) {
            $quotaRules = $asn->getQuotaRules();
            $quota = (int) ($quotaRules['total'] ?? ($asn->quota_target ?: 1));

            $targets = [];
            $totalEggs = 0;
            $totalVisits = 0;

            if ($type === 'assigned') {
                foreach ($asn->activeAssignments as $assign) {
                    $totalEggs += (int) $assign->eggDistributions->sum('quantity_given');
                    $totalVisits += $assign->visits->count();

                    $family = $assign->family;
                    $village = $family?->village?->name ?? '-';
                    $subDistrict = $family?->village?->subDistrict?->name ?? '-';
                    $district = $family?->village?->subDistrict?->district?->name ?? '-';
                    $puskesmas = $family?->puskesmas_name ?? '-';

                    $itemLabels = [];
                    foreach ($assign->items as $item) {
                        if ($item->target_type === 'child' && $item->child?->member) {
                            $itemLabels[] = '[Balita] ' . $item->child->member->name;
                        } elseif ($item->target_type === 'pregnant_mother' && $item->pregnantMother?->member) {
                            $itemLabels[] = '[Bumil KEK] ' . $item->pregnantMother->member->name;
                        }
                    }

                    $targetName = !empty($itemLabels)
                        ? implode(', ', $itemLabels)
                        : ('Kel. ' . ($family?->head_of_family_name ?? '-'));

                    $targets[] = (object) [
                        'name' => $targetName,
                        'kk_name' => $family?->head_of_family_name ?? '-',
                        'location' => "Ds. {$village}, Kec. {$subDistrict}, {$district}",
                        'puskesmas' => $puskesmas,
                        'eggs' => (int) $assign->eggDistributions->sum('quantity_given'),
                        'visits' => $assign->visits->count(),
                    ];
                }
            }

            $domicileParts = array_filter([
                $asn->domicile_address,
                $asn->village ? 'Ds. ' . $asn->village->name : null,
                $asn->subDistrict ? 'Kec. ' . $asn->subDistrict->name : null,
                $asn->district?->name,
            ]);

            return (object) [
                'name' => $asn->name,
                'nip' => (string) ($asn->nip ?? '-'),
                'jabatan' => $asn->jabatan?->name ?? '-',
                'jabatan_code' => $asn->jabatan?->code ?? '-',
                'opd_name' => $asn->opd?->name ?? '-',
                'unit_kerja' => $asn->unitKerja?->name ?? '-',
                'quota' => $quota,
                'active_count' => count($targets),
                'targets' => $targets,
                'total_eggs' => $totalEggs,
                'total_visits' => $totalVisits,
                'domicile' => !empty($domicileParts) ? implode(', ', $domicileParts) : 'Belum dilengkapi',
                'contact' => $asn->user?->phone_number ?: ($asn->user?->email ?? '-'),
            ];
        });

        $scopeTitle = $scopedUnitKerja
            ? ($scopedUnitKerja->name . ($selectedOpd ? ' (' . $selectedOpd->name . ')' : ''))
            : ($selectedOpd ? $selectedOpd->name : 'Seluruh Perangkat Daerah Pemprov Jawa Barat');
        $scopeSlug = $scopedUnitKerja
            ? Str::slug($scopedUnitKerja->name, '_')
            : ($selectedOpd ? Str::slug($selectedOpd->code ?: $selectedOpd->name, '_') : 'Semua_OPD');
        $typeTitle = $type === 'assigned'
            ? 'Rekap Pegawai ASN Sudah Memilih Sasaran & Daftar Sasaran'
            : 'Rekap Pegawai ASN Belum Memilih Sasaran';
        $typeSlug = $type === 'assigned' ? 'ASN_Sudah_Memilih_dan_Sasaran' : 'ASN_Belum_Memilih';
        $generatedAt = Carbon::now()->translatedFormat('d F Y, H:i') . ' WIB';
        $filenameBase = "SIPENDAMPING_{$typeSlug}_{$scopeSlug}_" . date('Ymd_His');

        if ($format === 'pdf') {
            $pdf = Pdf::loadView('reports.opd_asn_export_pdf', [
                'type' => $type,
                'typeTitle' => $typeTitle,
                'scopeTitle' => $scopeTitle,
                'generatedAt' => $generatedAt,
                'rows' => $rows,
                'totalAsn' => $rows->count(),
                'totalTargets' => (int) $rows->sum('active_count'),
                'totalEggs' => (int) $rows->sum('total_eggs'),
                'totalVisits' => (int) $rows->sum('total_visits'),
            ])->setPaper('a4', 'landscape');

            return $pdf->download($filenameBase . '.pdf');
        }

        // Format Excel (.xlsx)
        return $this->downloadExcel($type, $typeTitle, $scopeTitle, $generatedAt, $rows, $filenameBase . '.xlsx');
    }

    private function excelSafe(?string $value): string
    {
        $val = (string) ($value ?? '');
        if ($val !== '' && in_array($val[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $val;
        }
        return $val;
    }

    protected function downloadExcel(string $type, string $typeTitle, string $scopeTitle, string $generatedAt, $rows, string $filename)
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle($type === 'assigned' ? 'ASN Sudah Memilih' : 'ASN Belum Memilih');

        $headers = $type === 'assigned'
            ? ['No', 'Nama Pegawai ASN', 'NIP', 'Jabatan', 'Perangkat Daerah (OPD)', 'Unit Kerja', 'Kuota', 'Jml Sasaran', 'Daftar Sasaran yang Dipilih (Nama, Wilayah & Puskesmas)', 'Total Telur (Butir)', 'Total Kunjungan']
            : ['No', 'Nama Pegawai ASN', 'NIP', 'Jabatan', 'Perangkat Daerah (OPD)', 'Unit Kerja', 'Kuota Jabatan', 'Domisili Tinggal', 'Kontak / Email'];

        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($headers));

        // Judul Laporan
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', strtoupper($typeTitle));
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 13, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '064E3B']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->setCellValue('A2', "Instansi: {$scopeTitle}  |  Dicetak: {$generatedAt}  |  Total Pegawai: " . $rows->count() . ' ASN');
        $sheet->getStyle('A2')->applyFromArray([
            'font' => ['italic' => true, 'size' => 10, 'color' => ['rgb' => '1E293B']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'ECFDF5']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(22);

        // Header Kolom (Baris 4)
        $headerRow = 4;
        foreach ($headers as $colIdx => $label) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx + 1);
            $sheet->setCellValue("{$colLetter}{$headerRow}", $label);
        }
        $sheet->getStyle("A{$headerRow}:{$lastCol}{$headerRow}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '059669']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(26);

        // Isi Data
        $rowNum = $headerRow + 1;
        foreach ($rows as $idx => $r) {
            $sheet->setCellValue("A{$rowNum}", $idx + 1);
            $sheet->setCellValueExplicit("B{$rowNum}", $this->excelSafe($r->name), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("C{$rowNum}", $r->nip, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("D{$rowNum}", $this->excelSafe($r->jabatan), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("E{$rowNum}", $this->excelSafe($r->opd_name), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("F{$rowNum}", $this->excelSafe($r->unit_kerja), DataType::TYPE_STRING);
            $sheet->setCellValue("G{$rowNum}", $r->quota);

            if ($type === 'assigned') {
                $sheet->setCellValue("H{$rowNum}", $r->active_count);
                $targetLines = [];
                foreach ($r->targets as $tIdx => $t) {
                    $num = $tIdx + 1;
                    $targetLines[] = "{$num}. {$t->name} — {$t->location} (Pusk: {$t->puskesmas})";
                }
                $sheet->setCellValueExplicit("I{$rowNum}", $this->excelSafe(implode("\n", $targetLines)), DataType::TYPE_STRING);
                $sheet->setCellValue("J{$rowNum}", $r->total_eggs);
                $sheet->setCellValue("K{$rowNum}", $r->total_visits);
            } else {
                $sheet->setCellValueExplicit("H{$rowNum}", $this->excelSafe($r->domicile), DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("I{$rowNum}", $this->excelSafe($r->contact), DataType::TYPE_STRING);
            }

            $sheet->getStyle("A{$rowNum}:{$lastCol}{$rowNum}")->applyFromArray([
                'alignment' => ['vertical' => Alignment::VERTICAL_TOP, 'wrapText' => true],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']]],
            ]);
            if ($idx % 2 === 1) {
                $sheet->getStyle("A{$rowNum}:{$lastCol}{$rowNum}")->getFill()
                    ->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F8FAFC');
            }
            $rowNum++;
        }

        // Lebar Kolom
        $widths = $type === 'assigned'
            ? ['A' => 6, 'B' => 28, 'C' => 22, 'D' => 24, 'E' => 30, 'F' => 24, 'G' => 9, 'H' => 12, 'I' => 54, 'J' => 14, 'K' => 14]
            : ['A' => 6, 'B' => 30, 'C' => 22, 'D' => 26, 'E' => 32, 'F' => 26, 'G' => 14, 'H' => 42, 'I' => 28];

        foreach ($widths as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }
}
