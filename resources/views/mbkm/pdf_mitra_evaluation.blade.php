<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Form Penilaian Evaluasi Akhir Semester Magang MBKM - Pembimbing Lapangan</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 15mm 18mm 16mm 18mm;
        }
        body {
            font-family: "Times New Roman", Times, serif;
            font-size: 11pt;
            color: #111827;
            line-height: 1.4;
            margin: 0;
        }
        .kop-surat { width: 100%; margin-bottom: 12px; text-align: center; }
        .kop-img { width: 100%; height: auto; display: block; }
        .kop-table-wrapper { border-bottom: 3px double #000; padding-bottom: 6px; }
        .kop-surat table { width: 100%; border: none; border-collapse: collapse; }
        .kop-surat td { border: none; padding: 0; vertical-align: middle; }
        .kop-surat .logo-cell { width: 85px; text-align: left; }
        .kop-surat .logo-img { width: 75px; height: auto; }
        .kop-surat .info-cell { text-align: center; padding-right: 85px; }
        .kop-surat .univ-name { font-family: 'DejaVu Serif', 'Times New Roman', serif; font-size: 15px; margin: 0; }
        .kop-surat .faculty-name { font-family: 'DejaVu Serif', 'Times New Roman', serif; font-size: 18px; font-weight: bold; margin: 0; }
        .kop-surat .accreditation { font-size: 9.5px; font-weight: bold; margin: 2px 0; }
        .kop-surat .address, .kop-surat .email { font-size: 8.5px; margin: 1px 0; }
        .header-title {
            text-align: center;
            font-weight: bold;
            font-size: 11.5pt;
            text-transform: uppercase;
            margin-bottom: 14px;
        }
        .header-title div + div {
            margin-top: 4px;
        }
        .identity-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        .identity-table td {
            padding: 3px 4px;
            vertical-align: top;
        }
        .identity-no {
            width: 24px;
        }
        .identity-label {
            width: 210px;
            text-transform: uppercase;
        }
        .identity-colon {
            width: 14px;
            text-align: center;
        }
        .identity-value {
            border-bottom: 1px dotted #4b5563;
            min-height: 18px;
        }
        .criteria-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .criteria-table th,
        .criteria-table td {
            border: 1px solid #111827;
            padding: 6px 10px;
        }
        .criteria-table th {
            text-align: center;
            font-weight: bold;
            background-color: #f8fafc;
        }
        .criteria-no {
            width: 40px;
            text-align: center;
        }
        .criteria-score {
            width: 130px;
            text-align: center;
            font-weight: bold;
        }
        .saran-label {
            margin-top: 6px;
            margin-bottom: 6px;
        }
        .saran-box {
            min-height: 76px;
            margin-bottom: 16px;
        }
        .saran-text {
            padding: 4px 0;
            border-bottom: 1px dotted #4b5563;
            white-space: pre-line;
        }
        .dotted-line {
            border-bottom: 1px dotted #4b5563;
            height: 22px;
        }
        .closing-note {
            margin-top: 12px;
            margin-bottom: 10px;
        }
        .catatan-row {
            margin-bottom: 24px;
        }
        .catatan-value {
            display: inline-block;
            min-width: 220px;
            border-bottom: 1px dotted #4b5563;
            padding: 0 4px;
        }
        .signature-wrap {
            width: 100%;
            margin-top: 10px;
        }
        .signature-box {
            width: 240px;
            margin-left: auto;
            text-align: left;
        }
        .signature-space {
            height: 68px;
        }
    </style>
</head>
<body>
    @php
        $startStr = $registration->start_date ? $registration->start_date->translatedFormat('d M Y') : '';
        $endStr = $registration->end_date ? $registration->end_date->translatedFormat('d M Y') : '';
        $waktuStr = ($startStr || $endStr) ? trim("{$startStr} s.d. {$endStr}") : ($registration->academicPeriod?->name ?? '');
    @endphp

    <div class="kop-surat">
        @if(!empty($kopBase64))
            <img src="data:image/png;base64,{{ $kopBase64 }}" class="kop-img" alt="Kop Surat FASILKOM UNSUB">
        @else
            <div class="kop-table-wrapper">
                <table>
                    <tr>
                        <td class="logo-cell">
                            @if(!empty($logoBase64))
                                <img src="data:image/png;base64,{{ $logoBase64 }}" class="logo-img" alt="Logo UNSUB">
                            @endif
                        </td>
                        <td class="info-cell">
                            <div class="univ-name">UNIVERSITAS SUBANG</div>
                            <div class="faculty-name">FAKULTAS ILMU KOMPUTER</div>
                            <div class="accreditation">Akreditasi BAIK SEKALI No. 110/SK/LAM-INFOKOM/Ak/S/VIII/2025</div>
                            <div class="address">Jalan R.A Kartini KM 3 Telp (0260) 411415 Subang</div>
                            <div class="email">E-Mail : <span style="color: #1d4ed8; text-decoration: underline;">fasilkom@unsub.ac.id</span></div>
                        </td>
                    </tr>
                </table>
            </div>
        @endif
    </div>

    <div class="header-title">
        <div>FORM PENILAIAN EVALUASI AKHIR SEMESTER MAGANG MBKM</div>
        <div>PEMBIMBING LAPANGAN</div>
    </div>

    <table class="identity-table">
        <tr>
            <td class="identity-no">1.</td>
            <td class="identity-label">NAMA</td>
            <td class="identity-colon">:</td>
            <td class="identity-value">{{ $registration->student?->name ?? '' }}</td>
        </tr>
        <tr>
            <td class="identity-no">2.</td>
            <td class="identity-label">NPM</td>
            <td class="identity-colon">:</td>
            <td class="identity-value">{{ $registration->student?->identifier ?? '' }}</td>
        </tr>
        <tr>
            <td class="identity-no">3.</td>
            <td class="identity-label">DIVISI KERJA</td>
            <td class="identity-colon">:</td>
            <td class="identity-value">{{ $registration->partner_name ?? '' }}</td>
        </tr>
        <tr>
            <td class="identity-no">4.</td>
            <td class="identity-label">JENIS/BIDANG/NAMA PEKERJAAN</td>
            <td class="identity-colon">:</td>
            <td class="identity-value">{{ $registration->activity_title ?? '' }}</td>
        </tr>
        <tr>
            <td class="identity-no">5.</td>
            <td class="identity-label">WAKTU</td>
            <td class="identity-colon">:</td>
            <td class="identity-value">{{ $waktuStr }}</td>
        </tr>
    </table>

    <table class="criteria-table">
        <thead>
            <tr>
                <th class="criteria-no">No</th>
                <th>Kriteria Penilaian</th>
                <th class="criteria-score">Nilai (1-100)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($criteria as $key => $label)
                @php $val = $scores[$key] ?? null; @endphp
                <tr>
                    <td class="criteria-no">{{ $loop->iteration }}</td>
                    <td>{{ $label }}</td>
                    <td class="criteria-score">{{ $val !== null && $val !== '' ? number_format((float) $val, 2) : '' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="saran-label">Saran</div>
    <div class="saran-box">
        @if(! empty($registration->mitra_suggestion))
            <div class="saran-text">{{ $registration->mitra_suggestion }}</div>
            <div class="dotted-line"></div>
        @else
            <div class="dotted-line"></div>
            <div class="dotted-line"></div>
            <div class="dotted-line"></div>
        @endif
    </div>

    <div class="closing-note">
        Demikian Keputusan nilai yang diberikan, harap dapat dipergunakan sebaik-baiknya.
    </div>

    <div class="catatan-row">
        Catatan:
        <span class="catatan-value">
            @if($registration->mitra_score !== null)
                Nilai Rata-rata: {{ number_format((float) $registration->mitra_score, 2) }} ({{ \App\Models\MbkmRegistration::scoreToGrade((float) $registration->mitra_score) }})
            @endif
        </span>
    </div>

    <div class="signature-wrap">
        <div class="signature-box">
            <div>Subang, {{ now()->translatedFormat('d / m / Y') }}</div>
            <div>Pembimbing Lapangan,</div>
            <div class="signature-space"></div>
            <div><strong>{{ $mentorName ?: '........................................' }}</strong></div>
            @if(!empty($mentorNip))
                <div>NIP/NIK : {{ $mentorNip }}</div>
            @endif
        </div>
    </div>
</body>
</html>
