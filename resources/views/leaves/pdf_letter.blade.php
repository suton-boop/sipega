<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Permohonan Cuti - {{ $leave->employee_name }}</title>
    @php
        $kopPath = file_exists(public_path('images/kop-surat-bpmp-kaltim-2026.png'))
            ? public_path('images/kop-surat-bpmp-kaltim-2026.png')
            : public_path('images/kop-bpmp-prov-kaltim.png');
        $kopBase64 = file_exists($kopPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($kopPath)) : '';

        // Embed Bookman Old Style sebagai Base64 agar konsisten di lokal maupun hosting & tidak rusak di DomPDF
        $fontRegPath = public_path('fonts/BOOKOS.TTF');
        $fontBoldPath = public_path('fonts/BOOKOSB.TTF');
        $fontItalicPath = public_path('fonts/BOOKOSI.TTF');
        $fontBoldItalicPath = public_path('fonts/BOOKOSBI.TTF');

        $fontRegBase64 = file_exists($fontRegPath) ? base64_encode(file_get_contents($fontRegPath)) : '';
        $fontBoldBase64 = file_exists($fontBoldPath) ? base64_encode(file_get_contents($fontBoldPath)) : '';
        $fontItalicBase64 = file_exists($fontItalicPath) ? base64_encode(file_get_contents($fontItalicPath)) : '';
        $fontBoldItalicBase64 = file_exists($fontBoldItalicPath) ? base64_encode(file_get_contents($fontBoldItalicPath)) : '';

        \Carbon\Carbon::setLocale('id');
    @endphp
    <style>
        @if($fontRegBase64)
        @font-face {
            font-family: 'Bookman';
            src: url(data:font/truetype;charset=utf-8;base64,{{ $fontRegBase64 }}) format('truetype');
            font-weight: normal;
            font-style: normal;
        }
        @endif
        @if($fontBoldBase64)
        @font-face {
            font-family: 'Bookman';
            src: url(data:font/truetype;charset=utf-8;base64,{{ $fontBoldBase64 }}) format('truetype');
            font-weight: bold;
            font-style: normal;
        }
        @endif
        @if($fontItalicBase64)
        @font-face {
            font-family: 'Bookman';
            src: url(data:font/truetype;charset=utf-8;base64,{{ $fontItalicBase64 }}) format('truetype');
            font-weight: normal;
            font-style: italic;
        }
        @endif
        @if($fontBoldItalicBase64)
        @font-face {
            font-family: 'Bookman';
            src: url(data:font/truetype;charset=utf-8;base64,{{ $fontBoldItalicBase64 }}) format('truetype');
            font-weight: bold;
            font-style: italic;
        }
        @endif

        @page {
            size: a4 portrait;
            margin: 15mm 20mm 20mm 20mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Bookman', 'Bookman Old Style', 'Times New Roman', serif;
            font-size: 12pt;
            color: #000;
            line-height: 1.6;
            letter-spacing: normal;
            word-spacing: normal;
            margin: 0;
            padding: 0;
        }

        .kop-surat {
            width: 100%;
            margin-bottom: 20px;
        }

        .kop-surat img {
            width: 100%;
            height: auto;
            display: block;
        }

        .content {
            padding-top: 10px;
        }

        .identity-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            font-size: 12pt;
        }

        .identity-table td {
            border: none;
            padding: 3px 0;
            vertical-align: top;
        }

        .signature-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            font-size: 12pt;
        }

        .signature-table td {
            border: none;
            padding: 0;
            vertical-align: top;
        }
    </style>
</head>
<body>

    <!-- KOP SURAT RESMI BPMP KALIMANTAN TIMUR -->
    <div class="kop-surat">
        @if($kopBase64)
            <img src="{{ $kopBase64 }}" alt="Kop Surat BPMP Kalimantan Timur">
        @elseif(file_exists($kopPath))
            <img src="{{ $kopPath }}" alt="Kop Surat BPMP Kalimantan Timur">
        @endif
    </div>

    <div class="content">
        <p style="margin: 0 0 25px 0;">
            Kepada Yth.<br>
            Kepala BPMP Provinsi Kalimantan Timur<br>
            c.q Kepala Subbagian Umum<br>
            di tempat
        </p>

        <p style="margin: 0 0 15px 0;">Dengan Hormat,</p>
        <p style="margin: 0 0 10px 0;">Saya yang bertandatangan di bawah ini :</p>

        <table class="identity-table">
            <tr>
                <td style="width: 120px;">Nama</td>
                <td style="width: 15px;">:</td>
                <td style="font-weight: bold;">{{ $leave->employee_name }}</td>
            </tr>
            <tr>
                <td>NIP</td>
                <td>:</td>
                <td>{{ $leave->employee_nip }}</td>
            </tr>
            <tr>
                <td>Jabatan</td>
                <td>:</td>
                <td>{{ $leave->employee_position }}</td>
            </tr>
        </table>

        <p style="text-align: justify; margin: 0 0 20px 0;">
            Dengan ini mengajukan Permohonan Cuti untuk {{ $leave->reason }} {{ $leave->duration_amount }} {{ $leave->duration_unit }} pada tanggal {{ $leave->start_date->translatedFormat('d F Y') }}@if($leave->start_date->format('Y-m-d') !== $leave->end_date->format('Y-m-d')) s.d {{ $leave->end_date->translatedFormat('d F Y') }}@endif.
        </p>

        <p style="margin: 0 0 35px 0;">
            Besar harapan saya permohonan ini dapat disetujui, atas perhatiannya saya ucapkan terimakasih.
        </p>

        <table class="signature-table">
            <tr>
                <td style="width: 50%;"></td>
                <td style="width: 50%; text-align: left;">
                    Samarinda, {{ $leave->request_date->translatedFormat('d F Y') }}<br>
                    Pemohon,<br><br><br><br>
                    <strong style="text-decoration: underline;">{{ $leave->employee_name }}</strong><br>
                    NIP. {{ $leave->employee_nip }}
                </td>
            </tr>
        </table>
    </div>

</body>
</html>
