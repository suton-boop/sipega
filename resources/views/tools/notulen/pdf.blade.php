<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Notulen - {{ $note->title }}</title>
    @php
        $kopPath = public_path('images/kop-surat-bpmp-kaltim-2026.png');
        $kopBase64 = file_exists($kopPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($kopPath)) : '';

        \Carbon\Carbon::setLocale('id');
        $hariTanggal = $note->meeting_date ? $note->meeting_date->translatedFormat('l, d F Y') : '-';
        $tglTtd = $note->meeting_date ? $note->meeting_date->translatedFormat('d F Y') : date('d F Y');
    @endphp
    <style>
        @page {
            margin: 1.5cm 2cm 1.8cm 2cm;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10.5pt;
            color: #111827;
            line-height: 1.45;
            margin: 0;
        }
        .kop-img {
            width: 100%;
            height: auto;
            margin-bottom: 10px;
        }
        .doc-title {
            text-align: center;
            font-size: 13pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 8px 0 2px 0;
        }
        .doc-number {
            text-align: center;
            font-size: 10pt;
            color: #374151;
            margin-bottom: 14px;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
            font-size: 10pt;
        }
        .meta-table td {
            padding: 3px 4px;
            vertical-align: top;
        }
        .section-heading {
            font-size: 10.5pt;
            font-weight: bold;
            text-transform: uppercase;
            background-color: #f1f5f9;
            border-left: 4px solid #0f172a;
            padding: 5px 8px;
            margin: 12px 0 6px 0;
        }
        .content-box {
            padding: 4px 6px;
            white-space: pre-line;
            text-align: justify;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9.5pt;
            margin-top: 4px;
        }
        .data-table th, .data-table td {
            border: 1px solid #334155;
            padding: 5px 7px;
            vertical-align: top;
        }
        .data-table th {
            background-color: #e2e8f0;
            text-align: left;
            font-weight: bold;
        }
        .ttd-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 28px;
            page-break-inside: avoid;
        }
        .ttd-table td {
            width: 50%;
            vertical-align: top;
            text-align: center;
            font-size: 10pt;
        }
        .ttd-space {
            height: 58px;
        }
    </style>
</head>
<body>
    @if($kopBase64)
        <img src="{{ $kopBase64 }}" class="kop-img" alt="Kop Surat">
    @endif

    <div class="doc-title">NOTULEN RAPAT / KEGIATAN</div>
    @if($note->number)
        <div class="doc-number">Nomor: {{ $note->number }}</div>
    @endif

    <table class="meta-table">
        <tr>
            <td width="140"><strong>Judul / Kegiatan</strong></td>
            <td width="12">:</td>
            <td><strong>{{ $note->title }}</strong></td>
        </tr>
        <tr>
            <td><strong>Hari, Tanggal</strong></td>
            <td>:</td>
            <td>{{ $hariTanggal }}</td>
        </tr>
        <tr>
            <td><strong>Waktu</strong></td>
            <td>:</td>
            <td>{{ $note->start_time ?: '-' }}{{ $note->end_time ? ' s.d ' . $note->end_time : '' }}</td>
        </tr>
        <tr>
            <td><strong>Tempat / Ruang</strong></td>
            <td>:</td>
            <td>{{ $note->location ?: '-' }}</td>
        </tr>
        <tr>
            <td><strong>Pimpinan Rapat</strong></td>
            <td>:</td>
            <td>{{ $note->chairperson ?: '-' }}</td>
        </tr>
        <tr>
            <td><strong>Notulis</strong></td>
            <td>:</td>
            <td>{{ $note->notulis_name ?: ($note->user?->name ?? '-') }}</td>
        </tr>
    </table>

    @if(!empty($note->participants))
        <div class="section-heading">I. Peserta Rapat</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th width="8%" style="text-align:center;">No.</th>
                    <th width="54%">Nama Peserta</th>
                    <th width="38%">Jabatan / Peran</th>
                </tr>
            </thead>
            <tbody>
                @foreach($note->participants as $idx => $p)
                    <tr>
                        <td style="text-align:center;">{{ $idx + 1 }}.</td>
                        <td>{{ $p['name'] ?? '-' }}</td>
                        <td>{{ $p['role'] ?: '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if(!empty($note->agenda))
        <div class="section-heading">II. Susunan Acara / Agenda</div>
        <div class="content-box">{{ $note->agenda }}</div>
    @endif

    <div class="section-heading">{{ !empty($note->agenda) ? 'III' : 'II' }}. Uraian Pembahasan</div>
    <div class="content-box">{{ $note->discussion }}</div>

    @if(!empty($note->decisions))
        <div class="section-heading">{{ !empty($note->agenda) ? 'IV' : 'III' }}. Kesimpulan / Keputusan</div>
        <div class="content-box"><strong>{{ $note->decisions }}</strong></div>
    @endif

    @if(!empty($note->follow_ups))
        <div class="section-heading">Rencana Tindak Lanjut</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th width="7%" style="text-align:center;">No.</th>
                    <th width="45%">Tugas / Langkah Tindak Lanjut</th>
                    <th width="23%">Penanggung Jawab</th>
                    <th width="14%">Batas Waktu</th>
                    <th width="11%" style="text-align:center;">Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($note->follow_ups as $fIdx => $fu)
                    <tr>
                        <td style="text-align:center;">{{ $fIdx + 1 }}.</td>
                        <td>{{ $fu['task'] ?? '-' }}</td>
                        <td>{{ $fu['pic'] ?: '-' }}</td>
                        <td>{{ $fu['deadline'] ?: '-' }}</td>
                        <td style="text-align:center;">{{ $fu['status'] ?? 'Belum' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <table class="ttd-table">
        <tr>
            <td>
                Mengetahui,<br>
                Pimpinan Rapat
                <div class="ttd-space"></div>
                <strong>{{ $note->chairperson ?: '........................................' }}</strong>
            </td>
            <td>
                Samarinda, {{ $tglTtd }}<br>
                Notulis
                <div class="ttd-space"></div>
                <strong>{{ $note->notulis_name ?: ($note->user?->name ?? '........................................') }}</strong><br>
                @if($note->notulis_nip)
                    NIP. {{ $note->notulis_nip }}
                @endif
            </td>
        </tr>
    </table>
</body>
</html>
