<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Formulir Cuti ASN - {{ $leave->employee_name }}</title>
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

        $applicantSig = \App\Models\User::imagePathToDataUri($leave->signature_applicant);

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
            margin: 8mm 14mm 10mm 14mm;
        }

        body {
            font-family: 'Bookman', 'Bookman Old Style', 'Times New Roman', serif;
            font-size: 9.5pt;
            color: #000;
            line-height: 1.25;
            letter-spacing: normal;
            word-spacing: normal;
            margin: 0;
            padding: 0;
        }

        .kop-surat {
            width: 100%;
            margin-bottom: 8px;
        }

        .kop-surat img {
            width: 100%;
            height: auto;
            display: block;
        }

        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
            font-size: 9.5pt;
            line-height: 1.3;
        }

        .meta-table td {
            border: none;
            padding: 0;
            vertical-align: top;
        }

        .header-title {
            text-align: center;
            font-weight: bold;
            font-size: 11.5pt;
            margin: 8px 0 8px 0;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .table-form {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
            font-size: 9.5pt;
            line-height: 1.25;
        }

        .table-form th,
        .table-form td {
            border: 1px solid #000;
            padding: 3px 6px;
            vertical-align: top;
            word-wrap: break-word;
        }

        .table-form th.section-title {
            text-align: left;
            background-color: #f8fafc;
            font-weight: bold;
        }

        .table-form tr.sub-header th {
            text-align: center;
            font-size: 9pt;
            font-weight: bold;
        }

        .table-nested {
            width: 100%;
            border-collapse: collapse;
            font-size: 9pt;
            line-height: 1.25;
        }

        .table-nested td {
            border: none;
            padding: 2px 5px;
            vertical-align: top;
        }

        .table-notes-right {
            width: 100%;
            border-collapse: collapse;
            font-size: 9pt;
            line-height: 1.25;
        }

        .table-notes-right td {
            border: none;
            padding: 2px 0;
            vertical-align: top;
        }

        .table-notes-right td.note-val {
            text-align: right;
            white-space: nowrap;
            width: 18%;
            padding-left: 6px;
        }

        .check-mark {
            font-family: 'DejaVu Sans', sans-serif;
            font-weight: bold;
            font-size: 10.5pt;
            line-height: 1;
        }

        .check-mark-lg {
            font-family: 'DejaVu Sans', sans-serif;
            font-weight: bold;
            font-size: 13pt;
            line-height: 1;
        }

        .page-break {
            page-break-after: always;
        }

        .footnotes {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 9pt;
            line-height: 1.5;
            margin-top: 28px;
        }
    </style>
</head>
<body>

    <!-- HALAMAN 1 -->
    <!-- KOP SURAT RESMI BPMP KALIMANTAN TIMUR -->
    <div class="kop-surat">
        @if($kopBase64)
            <img src="{{ $kopBase64 }}" alt="Kop Surat BPMP Kalimantan Timur">
        @elseif(file_exists($kopPath))
            <img src="{{ $kopPath }}" alt="Kop Surat BPMP Kalimantan Timur">
        @endif
    </div>

    <!-- Tanggal & Tujuan Surat -->
    <table class="meta-table">
        <tr>
            <td style="width: 50%;"></td>
            <td style="width: 50%; text-align: left;">
                Samarinda, {{ $leave->request_date->translatedFormat('d F Y') }}<br><br>
                Kepada<br>
                Yth. Kepala BPMP Kalimantan Timur<br>
                di Samarinda
            </td>
        </tr>
    </table>

    <!-- Judul Dokumen Resmi -->
    <div class="header-title">
        FORMULIR PERMINTAAN DAN PEMBERIAN CUTI
    </div>

    <!-- I. DATA PEGAWAI -->
    <table class="table-form">
        <colgroup>
            <col style="width: 15%;">
            <col style="width: 35%;">
            <col style="width: 16%;">
            <col style="width: 34%;">
        </colgroup>
        <thead>
            <tr>
                <th colspan="4" class="section-title">I. DATA PEGAWAI</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td style="width: 15%; font-weight: bold;">Nama</td>
                <td style="width: 35%;">{{ $leave->employee_name }}</td>
                <td style="width: 16%; font-weight: bold;">NIP</td>
                <td style="width: 34%;">{{ $leave->employee_nip }}</td>
            </tr>
            <tr>
                <td style="font-weight: bold;">Jabatan</td>
                <td>{{ $leave->employee_position }}</td>
                <td style="font-weight: bold;">Masa Kerja</td>
                <td>{{ $leave->work_duration }}</td>
            </tr>
            <tr>
                <td style="font-weight: bold;">Unit Kerja</td>
                <td colspan="3">{{ $leave->work_unit }}</td>
            </tr>
        </tbody>
    </table>

    <!-- II. JENIS CUTI YANG DIAMBIL -->
    <table class="table-form">
        <colgroup>
            <col style="width: 41%;">
            <col style="width: 9%;">
            <col style="width: 41%;">
            <col style="width: 9%;">
        </colgroup>
        <thead>
            <tr>
                <th colspan="4" class="section-title">II. JENIS CUTI YANG DIAMBIL**</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td style="width: 41%;">1. Cuti Tahunan</td>
                <td style="width: 9%; text-align: center;">
                    @if($leave->leave_type === 'cuti_tahunan')<span class="check-mark">&#10003;</span>@endif
                </td>
                <td style="width: 41%;">2. Cuti Besar</td>
                <td style="width: 9%; text-align: center;">
                    @if($leave->leave_type === 'cuti_besar')<span class="check-mark">&#10003;</span>@endif
                </td>
            </tr>
            <tr>
                <td>3. Cuti Sakit</td>
                <td style="text-align: center;">
                    @if($leave->leave_type === 'cuti_sakit')<span class="check-mark">&#10003;</span>@endif
                </td>
                <td>4. Cuti Melahirkan</td>
                <td style="text-align: center;">
                    @if($leave->leave_type === 'cuti_melahirkan')<span class="check-mark">&#10003;</span>@endif
                </td>
            </tr>
            <tr>
                <td>5. Cuti Karena Alasan Penting</td>
                <td style="text-align: center;">
                    @if($leave->leave_type === 'cuti_alasan_penting')<span class="check-mark">&#10003;</span>@endif
                </td>
                <td>6. Cuti di Luar Tanggungan Negara</td>
                <td style="text-align: center;">
                    @if($leave->leave_type === 'cuti_cltn')<span class="check-mark">&#10003;</span>@endif
                </td>
            </tr>
        </tbody>
    </table>

    <!-- III. ALASAN CUTI -->
    <table class="table-form">
        <thead>
            <tr>
                <th class="section-title">III. ALASAN CUTI</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td style="padding: 6px 7px; height: 24px;">{{ $leave->reason }}</td>
            </tr>
        </tbody>
    </table>

    <!-- IV. LAMANYA CUTI -->
    <table class="table-form">
        <colgroup>
            <col style="width: 11%;">
            <col style="width: 15%;">
            <col style="width: 19%;">
            <col style="width: 24%;">
            <col style="width: 7%;">
            <col style="width: 24%;">
        </colgroup>
        <thead>
            <tr>
                <th colspan="6" class="section-title">IV. LAMANYA CUTI</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td style="width: 11%; font-weight: bold;">Selama</td>
                <td style="width: 15%;">{{ $leave->duration_amount }} ({{ $leave->duration_unit }})*</td>
                <td style="width: 19%; font-weight: bold;">Mulai Tanggal</td>
                <td style="width: 24%;">{{ $leave->start_date->translatedFormat('d F Y') }}</td>
                <td style="width: 7%; text-align: center; font-weight: bold;">s.d</td>
                <td style="width: 24%;">{{ $leave->end_date->translatedFormat('d F Y') }}</td>
            </tr>
        </tbody>
    </table>

    <!-- V. CATATAN CUTI -->
    <table class="table-form">
        <colgroup>
            <col style="width: 47%;">
            <col style="width: 53%;">
        </colgroup>
        <thead>
            <tr>
                <th colspan="2" class="section-title">V. CATATAN CUTI***</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <!-- Kolom 1 Cuti Tahunan -->
                <td style="width: 47%; padding: 0;">
                    <table class="table-nested">
                        <colgroup>
                            <col style="width: 24%;">
                            <col style="width: 22%;">
                            <col style="width: 54%;">
                        </colgroup>
                        <tr>
                            <td colspan="3" style="font-weight: bold; border-bottom: 1px solid #000; padding: 3px 6px;">1. CUTI TAHUNAN</td>
                        </tr>
                        <tr style="text-align: center; font-weight: bold; background-color: #fafafa;">
                            <td style="border-bottom: 1px solid #000; border-right: 1px solid #000;">Tahun</td>
                            <td style="border-bottom: 1px solid #000; border-right: 1px solid #000;">Sisa</td>
                            <td style="border-bottom: 1px solid #000;">Keterangan</td>
                        </tr>
                        <tr style="text-align: center;">
                            <td style="border-bottom: 1px solid #000; border-right: 1px solid #000;">N-2</td>
                            <td style="border-bottom: 1px solid #000; border-right: 1px solid #000;">{{ $leave->quota_n2 }}</td>
                            <td style="border-bottom: 1px solid #000;">{{ $leave->year_n2 }}</td>
                        </tr>
                        <tr style="text-align: center;">
                            <td style="border-bottom: 1px solid #000; border-right: 1px solid #000;">N-1</td>
                            <td style="border-bottom: 1px solid #000; border-right: 1px solid #000;">{{ $leave->quota_n1 }}</td>
                            <td style="border-bottom: 1px solid #000;">{{ $leave->year_n1 }}</td>
                        </tr>
                        <tr style="text-align: center; font-weight: bold;">
                            <td style="border-right: 1px solid #000;">N</td>
                            <td style="border-right: 1px solid #000;">{{ $leave->quota_n }}</td>
                            <td>{{ $leave->year_n }}</td>
                        </tr>
                    </table>
                </td>
                <!-- Kolom 2 Cuti Lainnya -->
                <td style="width: 53%; padding: 4px 8px; vertical-align: top;">
                    <table class="table-notes-right">
                        <tr>
                            <td>2. CUTI BESAR</td>
                            <td class="note-val">{{ $leave->note_cuti_besar ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td>3. CUTI SAKIT</td>
                            <td class="note-val">{{ $leave->note_cuti_sakit ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td>4. CUTI MELAHIRKAN</td>
                            <td class="note-val">{{ $leave->note_cuti_melahirkan ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td>5. CUTI KARENA ALASAN PENTING</td>
                            <td class="note-val">{{ $leave->note_cuti_alasan_penting ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td>6. CUTI DI LUAR TANGGUNGAN NEGARA</td>
                            <td class="note-val">{{ $leave->note_cltn ?? '-' }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>

    <!-- VI. ALAMAT SELAMA MENJALANKAN CUTI -->
    <table class="table-form">
        <colgroup>
            <col style="width: 53%;">
            <col style="width: 13%;">
            <col style="width: 34%;">
        </colgroup>
        <thead>
            <tr>
                <th colspan="3" class="section-title">VI. ALAMAT SELAMA MENJALANKAN CUTI</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td rowspan="2" style="width: 53%; padding: 6px 8px;">
                    {{ $leave->leave_address }}
                </td>
                <td style="width: 13%; font-weight: bold;">TELP</td>
                <td style="width: 34%;">{{ $leave->phone_number }}</td>
            </tr>
            <tr>
                <td colspan="2" style="text-align: left; padding: 5px 7px; vertical-align: bottom;">
                    Hormat saya,<br>
                    @if($applicantSig)
                        <img src="{{ $applicantSig }}" style="height: 46px; max-width: 155px; display: block; margin: 3px 0;">
                    @else
                        <br><br><br>
                    @endif
                    <strong>{{ $leave->employee_name }}</strong><br>
                    NIP {{ $leave->employee_nip }}
                </td>
            </tr>
        </tbody>
    </table>

    <div class="page-break"></div>

    <!-- HALAMAN 2 -->
    <!-- VII. PERTIMBANGAN ATASAN LANGSUNG -->
    <table class="table-form" style="margin-top: 20px;">
        <colgroup>
            <col style="width: 21%;">
            <col style="width: 24%;">
            <col style="width: 27%;">
            <col style="width: 28%;">
        </colgroup>
        <thead>
            <tr>
                <th colspan="4" class="section-title">VII. PERTIMBANGAN ATASAN LANGSUNG**</th>
            </tr>
            <tr class="sub-header">
                <th style="width: 21%;">DISETUJUI</th>
                <th style="width: 24%;">PERUBAHAN****</th>
                <th style="width: 27%;">DITANGGUHKAN****</th>
                <th style="width: 28%;">TIDAK DISETUJUI****</th>
            </tr>
        </thead>
        <tbody>
            <tr style="text-align: center;">
                <td style="height: 30px; vertical-align: middle;">
                    @if($leave->supervisor_decision === 'DISETUJUI')<span class="check-mark-lg">&#10003;</span>@endif
                </td>
                <td style="height: 30px; vertical-align: middle;">
                    @if($leave->supervisor_decision === 'PERUBAHAN')<span class="check-mark-lg">&#10003;</span>@endif
                </td>
                <td style="height: 30px; vertical-align: middle;">
                    @if($leave->supervisor_decision === 'DITANGGUHKAN')<span class="check-mark-lg">&#10003;</span>@endif
                </td>
                <td style="height: 30px; vertical-align: middle;">
                    @if($leave->supervisor_decision === 'TIDAK DISETUJUI')<span class="check-mark-lg">&#10003;</span>@endif
                </td>
            </tr>
            <tr>
                <td colspan="2" style="border-right: none; font-size: 9pt; color: #555; vertical-align: bottom; padding: 8px;">
                    @if($leave->supervisor_notes)
                        Catatan: {{ $leave->supervisor_notes }}
                    @endif
                </td>
                <td colspan="2" style="border-left: none; text-align: left; padding: 10px; font-size: 10pt;">
                    <br><br><br>
                    <strong>{{ $leave->effective_supervisor_name }}</strong><br>
                    NIP {{ $leave->effective_supervisor_nip }}
                </td>
            </tr>
        </tbody>
    </table>

    <!-- VIII. KEPUTUSAN PEJABAT YANG BERWENANG MEMBERIKAN CUTI -->
    <table class="table-form">
        <colgroup>
            <col style="width: 21%;">
            <col style="width: 24%;">
            <col style="width: 27%;">
            <col style="width: 28%;">
        </colgroup>
        <thead>
            <tr>
                <th colspan="4" class="section-title">VIII. KEPUTUSAN PEJABAT YANG BERWENANG MEMBERIKAN CUTI**</th>
            </tr>
            <tr class="sub-header">
                <th style="width: 21%;">DISETUJUI</th>
                <th style="width: 24%;">PERUBAHAN****</th>
                <th style="width: 27%;">DITANGGUHKAN****</th>
                <th style="width: 28%;">TIDAK DISETUJUI****</th>
            </tr>
        </thead>
        <tbody>
            <tr style="text-align: center;">
                <td style="height: 30px; vertical-align: middle;">
                    @if($leave->approver_decision === 'DISETUJUI')<span class="check-mark-lg">&#10003;</span>@endif
                </td>
                <td style="height: 30px; vertical-align: middle;">
                    @if($leave->approver_decision === 'PERUBAHAN')<span class="check-mark-lg">&#10003;</span>@endif
                </td>
                <td style="height: 30px; vertical-align: middle;">
                    @if($leave->approver_decision === 'DITANGGUHKAN')<span class="check-mark-lg">&#10003;</span>@endif
                </td>
                <td style="height: 30px; vertical-align: middle;">
                    @if($leave->approver_decision === 'TIDAK DISETUJUI')<span class="check-mark-lg">&#10003;</span>@endif
                </td>
            </tr>
            <tr>
                <td colspan="2" style="border-right: none; font-size: 9pt; color: #555; vertical-align: bottom; padding: 8px;">
                    @if($leave->approver_notes)
                        Catatan: {{ $leave->approver_notes }}
                    @endif
                </td>
                <td colspan="2" style="border-left: none; text-align: left; padding: 10px; font-size: 10pt;">
                    <br><br><br>
                    <strong>{{ $leave->effective_approver_name }}</strong><br>
                    NIP {{ $leave->effective_approver_nip }}
                </td>
            </tr>
        </tbody>
    </table>

    <!-- CATATAN KAKI RESMI BKN -->
    <div class="footnotes">
        <strong>Catatan:</strong><br>
        * Coret yang tidak perlu<br>
        ** Pilih salah satu dengan memberi tanda centang (v)<br>
        *** Diisi oleh pejabat yang menangani bidang kepegawaian sebelum PNS mengajukan cuti<br>
        **** diberi tanda centang dan alasannya<br>
        N = Cuti tahun berjalan<br>
        N-1 = Sisa cuti 1 tahun sebelumnya<br>
        N-2 = Sisa cuti 2 tahun sebelumnya
    </div>

</body>
</html>
