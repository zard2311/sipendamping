<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; }
        .kop { text-align: center; border-bottom: 2px solid #0f172a; padding-bottom: 8px; margin-bottom: 14px; }
        .kop h2 { margin: 0; font-size: 15px; }
        .kop h4 { margin: 2px 0; font-size: 12px; color: #15803d; }
        .kop p { margin: 0; font-size: 10px; color: #475569; }
        .title { text-align: center; font-weight: bold; font-size: 13px; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; vertical-align: top; }
        th { background-color: #f1f5f9; font-weight: bold; }
        .meta td { border: none; padding: 2px 4px; }
    </style>
</head>
<body>
    <div class="kop">
        <h2>PEMERINTAH DAERAH PROVINSI JAWA BARAT</h2>
        <h4>PROGRAM SIPENDAMPING — KINERJA JABAR</h4>
        <p>Jl. Diponegoro No. 22, Bandung, Jawa Barat</p>
    </div>

    <div class="title">{{ $title }}</div>

    <table class="meta">
        <tr><td style="width: 140px;"><strong>Nama ASN</strong></td><td>: {{ $user->name }}</td></tr>
        <tr><td><strong>NIP</strong></td><td>: {{ $asn?->nip ?? '-' }}</td></tr>
        <tr><td><strong>Jabatan</strong></td><td>: {{ $asn?->jabatan?->name ?? '-' }}</td></tr>
        <tr><td><strong>Perangkat Daerah</strong></td><td>: {{ $asn?->opd?->name ?? '-' }}</td></tr>
        <tr><td><strong>Tanggal Cetak</strong></td><td>: {{ now()->format('d/m/Y H:i') }}</td></tr>
    </table>

    <table>
        <thead>
            <tr>
                <th style="width: 28px;">No</th>
                <th>Keluarga &amp; Anggota Sasaran</th>
                <th>Wilayah &amp; Alamat</th>
                <th style="width: 140px;">Realisasi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($assignments as $idx => $assign)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>
                        <strong>{{ $assign->family->head_of_family_name ?? '-' }}</strong><br>
                        @foreach($assign->items as $item)
                            @if($item->child)
                                - {{ $item->child->member->name ?? '-' }} (Balita)<br>
                            @elseif($item->pregnantMother)
                                - {{ $item->pregnantMother->member->name ?? '-' }} (Ibu Hamil)<br>
                            @endif
                        @endforeach
                    </td>
                    <td>
                        {{ $assign->family->village->name ?? '-' }}, Kec. {{ $assign->family->village->subDistrict->name ?? '-' }}, {{ $assign->family->village->subDistrict->district->name ?? '-' }}<br>
                        <small>{{ $assign->family->address ?? '-' }}</small>
                    </td>
                    <td>
                        Telur: {{ number_format($assign->eggDistributions->sum('quantity_given')) }} butir<br>
                        Kunjungan: {{ $assign->visits->count() }}x<br>
                        Daftar Tilik: {{ $assign->checklistAssessments->count() }}x
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" style="text-align: center;">Belum ada sasaran pendampingan aktif.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
