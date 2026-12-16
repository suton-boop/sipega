<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Monitoring Bukti Fisik Bulanan</title>
    <style>
        @page { size: A4 landscape; margin: 1.4cm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9pt; color: #111827; line-height: 1.35; }
        .header { text-align: center; margin-bottom: 14px; }
        .header h1 { font-size: 13pt; margin: 0 0 4px 0; text-transform: uppercase; }
        .header p { font-size: 9pt; margin: 0; color: #4b5563; }
        .summary { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .summary td { border: 1px solid #cbd5e1; padding: 6px 10px; text-align: center; font-weight: bold; font-size: 8.5pt; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th, table.data td { border: 1px solid #334155; padding: 5px 6px; vertical-align: middle; }
        table.data th { background: #0f1e38; color: #ffffff; font-size: 8pt; text-transform: uppercase; text-align: center; }
        .badge-ok { background: #d1fae5; color: #065f46; padding: 2px 6px; border-radius: 4px; font-weight: bold; font-size: 7.5pt; }
        .badge-warn { background: #fef3c7; color: #92400e; padding: 2px 6px; border-radius: 4px; font-weight: bold; font-size: 7.5pt; }
        .badge-no { background: #fee2e2; color: #991b1b; padding: 2px 6px; border-radius: 4px; font-weight: bold; font-size: 7.5pt; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Rekapitulasi Monitoring Bukti Fisik Pegawai Bulanan</h1>
        <p>SIPEGA BPMP Kalimantan Timur &bull; Periode: {{ $monthLabel }} &bull; Dicetak: {{ now('Asia/Makassar')->translatedFormat('d F Y H:i') }} WITA</p>
    </div>

    <table class="summary">
        <tr>
            <td>Total Pegawai: {{ $stats['total_employees'] }}</td>
            <td style="background:#d1fae5; color:#065f46;">Lengkap: {{ $stats['complete_count'] }}</td>
            <td style="background:#fef3c7; color:#92400e;">Sebagian: {{ $stats['partial_count'] }}</td>
            <td style="background:#fee2e2; color:#991b1b;">Belum Ada: {{ $stats['empty_count'] }}</td>
            <td>Total Berkas SKP: {{ $stats['total_skp_files'] }} | Lap. Perjadin: {{ $stats['total_travel_reports'] }}</td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width:4%;">No</th>
                <th style="width:24%; text-align:left;">Nama / NIP</th>
                <th style="width:18%; text-align:left;">Jabatan / Gugus</th>
                <th style="width:12%;">Realisasi Agenda</th>
                <th style="width:14%;">Bukti SKP (Foto/PDF/Lamp)</th>
                <th style="width:12%;">Dinas Luar &amp; Perjadin</th>
                <th style="width:16%;">Kelengkapan</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rows as $idx => $row)
                @php
                    $emp = $row['user'];
                    $cls = $row['completeness_status'] === 'lengkap' ? 'badge-ok' : ($row['completeness_status'] === 'sebagian' ? 'badge-warn' : 'badge-no');
                @endphp
                <tr>
                    <td style="text-align:center;">{{ $idx + 1 }}</td>
                    <td>
                        <strong>{{ $emp->name }}</strong><br>
                        <span style="font-size:8pt; color:#475569;">NIP: {{ $emp->nip ?: '-' }}</span>
                    </td>
                    <td>
                        {{ $emp->position ?: '-' }}<br>
                        <span style="font-size:8pt; color:#475569;">{{ $emp->gugus_mutu ?: '-' }}</span>
                    </td>
                    <td style="text-align:center;">
                        {{ $row['realized_days'] }}/{{ $row['agenda_days'] }} hari<br>
                        ({{ $row['items_completed'] }}/{{ $row['items_total'] }} item)
                    </td>
                    <td style="text-align:center;">
                        Foto: {{ $row['image_proof_count'] }} | PDF: {{ $row['pdf_proof_count'] }} | Lamp: {{ $row['attachment_count'] }}
                    </td>
                    <td style="text-align:center;">
                        {{ $row['st_reported_count'] }}/{{ $row['st_count'] }} ST<br>
                        {{ $row['travel_reports_count'] }} Lap. ({{ $row['travel_photos_count'] }} foto)
                    </td>
                    <td style="text-align:center;">
                        <span class="{{ $cls }}">{{ number_format($row['completeness_pct'], 0) }}% ({{ strtoupper($row['completeness_status']) }})</span>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
