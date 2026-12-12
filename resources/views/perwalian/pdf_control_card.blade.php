<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kartu Kendali Perwalian Akademik</title>
    <style>
        @page { margin: 15mm 18mm 18mm 18mm; }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 10px;
            color: #1e293b;
            line-height: 1.45;
        }
        .kop-surat {
            width: 100%;
            margin-bottom: 14px;
            text-align: center;
        }
        .kop-img {
            width: 100%;
            height: auto;
            display: block;
        }
        .kop-table-wrapper {
            border-bottom: 3px double #000;
            padding-bottom: 6px;
        }
        .kop-surat table {
            width: 100%;
            border: none;
            border-collapse: collapse;
        }
        .kop-surat td {
            border: none;
            padding: 0;
            vertical-align: middle;
        }
        .kop-surat .logo-cell {
            width: 85px;
            text-align: left;
        }
        .kop-surat .logo-img {
            width: 75px;
            height: auto;
        }
        .kop-surat .info-cell {
            text-align: center;
            padding-right: 85px;
        }
        .kop-surat .univ-name {
            font-family: 'DejaVu Serif', 'Times New Roman', serif;
            font-size: 15px;
            margin: 0;
        }
        .kop-surat .faculty-name {
            font-family: 'DejaVu Serif', 'Times New Roman', serif;
            font-size: 18px;
            font-weight: bold;
            margin: 0;
        }
        .kop-surat .accreditation {
            font-size: 9.5px;
            font-weight: bold;
            margin: 2px 0;
        }
        .kop-surat .address,
        .kop-surat .email {
            font-size: 8.5px;
            margin: 1px 0;
        }
        .doc-title {
            text-align: center;
            font-size: 13px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            margin: 6px 0 4px;
            text-decoration: underline;
        }
        .doc-period {
            text-align: center;
            font-size: 10px;
            color: #475569;
            margin-bottom: 14px;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .meta-table td {
            padding: 3px 6px;
            vertical-align: top;
            font-size: 9.5px;
        }
        .meta-label { width: 118px; font-weight: bold; color: #334155; }
        .meta-sep { width: 10px; }
        .sessions-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
        }
        .sessions-table tr {
            page-break-inside: avoid;
        }
        .sessions-table th,
        .sessions-table td {
            border: 1px solid #334155;
            padding: 6px 7px;
            vertical-align: middle;
            font-size: 9px;
        }
        .sessions-table th {
            background-color: #f1f5f9;
            color: #0f172a;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 8.5px;
            text-align: center;
        }
        .sig-cell {
            text-align: center;
            height: 46px;
        }
        .sig-img {
            height: 36px;
            max-width: 82px;
        }
        .sign-table {
            width: 100%;
            margin-top: 22px;
            border-collapse: collapse;
        }
        .sign-table td {
            vertical-align: top;
            font-size: 9.5px;
        }
        .qr-box {
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 8px;
            background: #f8fafc;
            display: inline-block;
        }
    </style>
</head>
<body>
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

    <div class="doc-title">Kartu Kendali Perwalian Akademik</div>
    <div class="doc-period">
        Periode Akademik: <strong>{{ $period ? $period->name : 'Seluruh Periode' }}</strong>
    </div>

    <table class="meta-table">
        <tr>
            <td class="meta-label">Nama Mahasiswa</td>
            <td class="meta-sep">:</td>
            <td>{{ $student->name }}</td>
            <td class="meta-label">Dosen Wali (PA)</td>
            <td class="meta-sep">:</td>
            <td>{{ $advisor?->name ?? 'Belum Ditetapkan' }}</td>
        </tr>
        <tr>
            <td class="meta-label">NPM</td>
            <td class="meta-sep">:</td>
            <td>{{ $student->identifier ?? '-' }}</td>
            <td class="meta-label">NIDN Dosen Wali</td>
            <td class="meta-sep">:</td>
            <td>{{ $advisor?->identifier ?? '-' }}</td>
        </tr>
        <tr>
            <td class="meta-label">Program Studi</td>
            <td class="meta-sep">:</td>
            <td>{{ $student->study_program ?? '-' }}</td>
            <td class="meta-label">Angkatan</td>
            <td class="meta-sep">:</td>
            <td>{{ $student->entry_year ?? '-' }}</td>
        </tr>
    </table>

    <table class="sessions-table">
        <thead>
            <tr>
                <th style="width: 26px;">No</th>
                <th style="width: 72px;">Tanggal</th>
                <th style="width: 96px;">Semester</th>
                <th>Catatan Konsultasi Perwalian</th>
                <th style="width: 90px;">TTD Mahasiswa</th>
                <th style="width: 90px;">TTD Dosen Wali</th>
            </tr>
        </thead>
        <tbody>
            @forelse($sessions as $idx => $session)
                <tr>
                    <td style="text-align: center;">{{ $idx + 1 }}</td>
                    <td style="text-align: center;">{{ $session->session_date->locale('id')->translatedFormat('d M Y') }}</td>
                    <td style="text-align: center;">{{ $session->academicPeriod?->name ?? '-' }}</td>
                    <td style="vertical-align: top;">
                        @if($session->advisor_notes)
                            {{ $session->advisor_notes }}
                        @else
                            {{ $session->study_plan }}
                        @endif
                        @if($session->student_notes)
                            <br><span style="color: #475569;"><em>Catatan Mahasiswa: {{ $session->student_notes }}</em></span>
                        @endif
                    </td>
                    <td class="sig-cell">
                        @if(!empty($studentSignature))
                            <img src="{{ $studentSignature }}" class="sig-img" alt="TTD Mahasiswa">
                        @endif
                    </td>
                    <td class="sig-cell">
                        @if($session->status === 'approved' && !empty($advisorSignature))
                            <img src="{{ $advisorSignature }}" class="sig-img" alt="TTD Dosen Wali">
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="text-align: center; padding: 18px; color: #64748b;">
                        Belum ada catatan konsultasi perwalian pada periode ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="sign-table">
        <tr>
            <td style="width: 55%;">
                @if($approvedSession && $qrSvgBase64)
                    <div class="qr-box">
                        <table style="border-collapse: collapse;">
                            <tr>
                                <td style="width: 68px;">
                                    <img src="data:image/svg+xml;base64,{{ $qrSvgBase64 }}" style="width: 60px; height: 60px;" alt="QR Verifikasi">
                                </td>
                                <td style="padding-left: 8px; font-size: 8px; color: #475569;">
                                    <strong style="color: #0f172a; font-size: 8.5px;">Dokumen Terverifikasi Elektronik</strong><br>
                                    Disetujui PA pada {{ $approvedSession->reviewed_at?->locale('id')->translatedFormat('d M Y H:i') ?? '-' }} WIB<br>
                                    Pindai QR untuk memvalidasi keaslian dokumen di portal SIBIMA.
                                </td>
                            </tr>
                        </table>
                    </div>
                @endif
            </td>
            <td style="width: 45%; text-align: center;">
                Subang, {{ now()->locale('id')->translatedFormat('d F Y') }}<br>
                Dosen Pembimbing Akademik (PA),<br>
                @if(!empty($advisorSignature))
                    <div style="margin: 8px 0;">
                        <img src="{{ $advisorSignature }}" style="height: 54px; max-width: 150px;" alt="TTD Digital PA">
                    </div>
                @else
                    <div style="height: 54px;"></div>
                @endif
                <strong><u>{{ $advisor?->name ?? '........................' }}</u></strong><br>
                NIDN: {{ $advisor?->identifier ?? '-' }}
            </td>
        </tr>
    </table>
</body>
</html>
