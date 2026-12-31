<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use ZipArchive;

class AsnReportDocxService
{
    /**
     * Generate Microsoft Word (.docx) Report Summary Pendampingan ASN
     */
    public function generate(User $user, Collection $assignments, string $title = 'LAPORAN RINGKASAN PENDAMPINGAN ASN'): string
    {
        $asn = $user->asnProfile;
        $tmpPath = storage_path('app/report_asn_' . $user->id . '_' . Str::uuid()->toString() . '.docx');

        $lines = [];
        $lines[] = ['text' => 'PEMERINTAH DAERAH PROVINSI JAWA BARAT', 'bold' => true, 'size' => 28, 'center' => true];
        $lines[] = ['text' => 'PROGRAM SIPENDAMPING — KINERJA JABAR', 'bold' => true, 'size' => 22, 'center' => true];
        $lines[] = ['text' => 'Jl. Diponegoro No. 22, Bandung, Jawa Barat', 'bold' => false, 'size' => 18, 'center' => true];
        $lines[] = ['text' => str_repeat('=', 65), 'bold' => false, 'size' => 18, 'center' => true];
        $lines[] = ['text' => '', 'bold' => false, 'size' => 18, 'center' => false];
        $lines[] = ['text' => $title, 'bold' => true, 'size' => 24, 'center' => true];
        $lines[] = ['text' => 'Tanggal Cetak: ' . now()->format('d/m/Y H:i'), 'bold' => false, 'size' => 18, 'center' => true];
        $lines[] = ['text' => '', 'bold' => false, 'size' => 18, 'center' => false];

        $lines[] = ['text' => 'A. IDENTITAS ASN PENDAMPING', 'bold' => true, 'size' => 22, 'center' => false];
        $lines[] = ['text' => 'Nama Lengkap : ' . ($user->name ?? '-'), 'bold' => false, 'size' => 20, 'center' => false];
        $lines[] = ['text' => 'NIP          : ' . ($asn?->nip ?? '-'), 'bold' => false, 'size' => 20, 'center' => false];
        $lines[] = ['text' => 'Jabatan      : ' . ($asn?->jabatan?->name ?? 'ASN Pendamping'), 'bold' => false, 'size' => 20, 'center' => false];
        $lines[] = ['text' => 'OPD          : ' . ($asn?->opd?->name ?? '-'), 'bold' => false, 'size' => 20, 'center' => false];
        $lines[] = ['text' => 'Total Sasaran: ' . $assignments->count() . ' Keluarga Dampingan', 'bold' => false, 'size' => 20, 'center' => false];
        $lines[] = ['text' => '', 'bold' => false, 'size' => 18, 'center' => false];

        $lines[] = ['text' => 'B. RINGKASAN SASARAN & REALISASI PENDAMPINGAN', 'bold' => true, 'size' => 22, 'center' => false];

        if ($assignments->isEmpty()) {
            $lines[] = ['text' => 'Belum ada sasaran pendampingan aktif.', 'bold' => false, 'size' => 20, 'center' => false];
        } else {
            foreach ($assignments as $idx => $assign) {
                $num = $idx + 1;
                $family = $assign->family;
                $targetNames = $assign->items->map(function ($item) {
                    if ($item->child) {
                        return ($item->child->member->name ?? 'Balita') . ' (Balita)';
                    }
                    if ($item->pregnantMother) {
                        return ($item->pregnantMother->member->name ?? 'Ibu Hamil') . ' (Ibu Hamil)';
                    }
                    return 'Sasaran';
                })->implode(', ');

                $totalEggs = (int) $assign->eggDistributions->sum('quantity_given');
                $totalVisits = $assign->visits->count();
                $totalChecklist = $assign->checklistAssessments->count();

                $lines[] = ['text' => "{$num}. Keluarga: " . ($family->head_of_family_name ?? '-'), 'bold' => true, 'size' => 20, 'center' => false];
                $lines[] = ['text' => '   Sasaran   : ' . ($targetNames ?: '-'), 'bold' => false, 'size' => 20, 'center' => false];
                $lines[] = ['text' => '   Wilayah   : ' . ($family->village->name ?? '-') . ', Kec. ' . ($family->village->subDistrict->name ?? '-') . ', ' . ($family->village->subDistrict->district->name ?? '-'), 'bold' => false, 'size' => 20, 'center' => false];
                $lines[] = ['text' => '   Alamat    : ' . ($family->address ?? '-'), 'bold' => false, 'size' => 20, 'center' => false];
                $lines[] = ['text' => "   Realisasi : Telur {$totalEggs} butir | Kunjungan {$totalVisits}x | Daftar Tilik {$totalChecklist}x", 'bold' => false, 'size' => 20, 'center' => false];
                $lines[] = ['text' => '', 'bold' => false, 'size' => 16, 'center' => false];
            }
        }

        $paragraphsXml = '';
        foreach ($lines as $line) {
            $text = htmlspecialchars($line['text'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $jc = $line['center'] ? '<w:jc w:val="center"/>' : '';
            $b = $line['bold'] ? '<w:b/>' : '';
            $sz = '<w:sz w:val="' . (int) $line['size'] . '"/><w:szCs w:val="' . (int) $line['size'] . '"/>';
            $paragraphsXml .= "<w:p><w:pPr>{$jc}</w:pPr><w:r><w:rPr>{$b}{$sz}</w:rPr><w:t xml:space=\"preserve\">{$text}</w:t></w:r></w:p>";
        }

        $documentXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:body>' . $paragraphsXml . '<w:sectPr/></w:body>'
            . '</w:document>';

        $contentTypesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            . '</Types>';

        $relsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            . '</Relationships>';

        $zip = new ZipArchive();
        if ($zip->open($tmpPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Gagal membuat dokumen Word (.docx).');
        }

        $zip->addFromString('[Content_Types].xml', $contentTypesXml);
        $zip->addFromString('_rels/.rels', $relsXml);
        $zip->addFromString('word/document.xml', $documentXml);
        $zip->close();

        return $tmpPath;
    }
}
