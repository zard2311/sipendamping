<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $typeTitle }} - SIPENDAMPING</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #1e293b; margin: 14px; }
        .header { border-bottom: 2px solid #064e3b; padding-bottom: 8px; margin-bottom: 10px; }
        .header h2 { margin: 0 0 3px 0; font-size: 13px; color: #064e3b; text-transform: uppercase; }
        .header p { margin: 0; font-size: 9.5px; color: #475569; }
        .summary { background: #ecfdf5; border: 1px solid #a7f3d0; padding: 7px 10px; margin-bottom: 10px; border-radius: 4px; }
        .summary span { margin-right: 18px; font-weight: bold; color: #065f46; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        th { background: #059669; color: #ffffff; padding: 6px 5px; border: 1px solid #047857; text-align: left; font-size: 8.5px; }
        td { padding: 5px; border: 1px solid #cbd5e1; vertical-align: top; word-wrap: break-word; font-size: 8.5px; }
        tbody tr:nth-child(even) { background: #f8fafc; }
        .text-center { text-align: center; }
        .fw-bold { font-weight: bold; }
        .muted { color: #64748b; font-size: 7.8px; }
        .target-item { margin-bottom: 3px; padding-bottom: 3px; border-bottom: 1px dashed #e2e8f0; }
        .target-item:last-child { margin-bottom: 0; padding-bottom: 0; border-bottom: none; }
        .footer { margin-top: 10px; font-size: 8px; color: #64748b; text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <h2>{{ $typeTitle }}</h2>
        <p><strong>Instansi / OPD:</strong> {{ $scopeTitle }} &nbsp;|&nbsp; <strong>Dicetak:</strong> {{ $generatedAt }}</p>
    </div>

    <div class="summary">
        <span>Total Pegawai ASN: {{ number_format($totalAsn) }}</span>
        @if($type === 'assigned')
            <span>Total Sasaran Aktif: {{ number_format($totalTargets) }}</span>
            <span>Total Distribusi Telur: {{ number_format($totalEggs) }} Butir</span>
            <span>Total Kunjungan: {{ number_format($totalVisits) }}x</span>
        @else
            <span>Status: Belum Memilih Sasaran Dampingan</span>
        @endif
    </div>

    <table>
        <thead>
            @if($type === 'assigned')
                <tr>
                    <th style="width: 4%;" class="text-center">No</th>
                    <th style="width: 17%;">Nama ASN &amp; NIP</th>
                    <th style="width: 15%;">Jabatan &amp; OPD</th>
                    <th style="width: 7%;" class="text-center">Kuota</th>
                    <th style="width: 45%;">Daftar Sasaran yang Dipilih (Nama, Wilayah &amp; Puskesmas)</th>
                    <th style="width: 6%;" class="text-center">Telur</th>
                    <th style="width: 6%;" class="text-center">Kunj.</th>
                </tr>
            @else
                <tr>
                    <th style="width: 4%;" class="text-center">No</th>
                    <th style="width: 20%;">Nama ASN &amp; NIP</th>
                    <th style="width: 16%;">Jabatan</th>
                    <th style="width: 22%;">Perangkat Daerah (OPD) &amp; Unit Kerja</th>
                    <th style="width: 7%;" class="text-center">Kuota</th>
                    <th style="width: 20%;">Domisili Tinggal</th>
                    <th style="width: 11%;">Kontak</th>
                </tr>
            @endif
        </thead>
        <tbody>
            @forelse($rows as $idx => $r)
                @if($type === 'assigned')
                    <tr>
                        <td class="text-center fw-bold">{{ $idx + 1 }}</td>
                        <td>
                            <div class="fw-bold">{{ $r->name }}</div>
                            <div class="muted">NIP: {{ $r->nip }}</div>
                        </td>
                        <td>
                            <div class="fw-bold">{{ $r->jabatan }}</div>
                            <div class="muted">{{ $r->opd_name }}</div>
                        </td>
                        <td class="text-center fw-bold">{{ $r->active_count }}/{{ $r->quota }}</td>
                        <td>
                            @foreach($r->targets as $tIdx => $t)
                                <div class="target-item">
                                    <strong>{{ $tIdx + 1 }}. {{ $t->name }}</strong><br>
                                    <span class="muted">{{ $t->location }} &bull; Pusk: {{ $t->puskesmas }}</span>
                                </div>
                            @endforeach
                        </td>
                        <td class="text-center fw-bold">{{ number_format($r->total_eggs) }}</td>
                        <td class="text-center">{{ number_format($r->total_visits) }}x</td>
                    </tr>
                @else
                    <tr>
                        <td class="text-center fw-bold">{{ $idx + 1 }}</td>
                        <td>
                            <div class="fw-bold">{{ $r->name }}</div>
                            <div class="muted">NIP: {{ $r->nip }}</div>
                        </td>
                        <td>{{ $r->jabatan }}</td>
                        <td>
                            <div class="fw-bold">{{ $r->opd_name }}</div>
                            <div class="muted">{{ $r->unit_kerja }}</div>
                        </td>
                        <td class="text-center fw-bold">{{ $r->quota }}</td>
                        <td>{{ $r->domicile }}</td>
                        <td>{{ $r->contact }}</td>
                    </tr>
                @endif
            @empty
                <tr>
                    <td colspan="7" class="text-center" style="padding: 16px;">Tidak ada data pegawai ASN sesuai filter.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Dokumen dihasilkan otomatis oleh Sistem Informasi Pendampingan Stunting (SIPENDAMPING) Pemerintah Provinsi Jawa Barat
    </div>
</body>
</html>
