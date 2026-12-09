<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kartu Kendali Perwalian Akademik</title>
    <style>
        @page { margin: 18mm 18mm 18mm 18mm; }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 10px;
            color: #1e293b;
            line-height: 1.45;
        }
        .header-table {
            width: 100%;
            border-bottom: 2.5px solid #0f172a;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .header-table td { vertical-align: middle; }
        .kop-title { font-size: 13px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.3px; }
        .kop-sub { font-size: 11px; font-weight: bold; color: #c2410c; text-transform: uppercase; }
        .kop-addr { font-size: 8.5px; color: #475569; margin-top: 2px; }
        .doc-title {
            text-align: center;
            font-size: 13px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            margin: 8px 0 4px;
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
        .meta-label { width: 120px; font-weight: bold; color: #334155; }
        .meta-sep { width: 10px; }
        .sessions-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
        }
        .sessions-table th,
        .sessions-table td {
            border: 1px solid #cbd5e1;
            padding: 6px 7px;
            vertical-align: top;
            font-size: 9px;
        }
        .sessions-table th {
            background-color: #f8fafc;
            color: #0f172a;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 8.5px;
            text-align: left;
        }
        .badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 8px;
            font-weight: bold;
        }
        .badge-approved { background: #dcfce7; color: #166534; }
        .badge-pending { background: #fef3c7; color: #92400e; }
        .badge-revision { background: #ffe4e6; color: #9f1239; }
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
    <table class="header-table">
        <tr>
            @if($logoBase64)
                <td style="width: 56px;">
                    <img src="data:image/png;base64,{{ $logoBase64 }}" style="width: 48px; height: 48px;" alt="Logo UNSUB">
                </td>
            @endif
            <td>
                <div class="kop-title">Universitas Subang</div>
                <div class="kop-sub">Fakultas Ilmu Komputer &middot; Sistem Informasi Bimbingan Mahasiswa (SIBIMA)</div>
                <div class="kop-addr">Jl. R.A. Kartini KM. 3, Subang, Jawa Barat &middot; Kartu Kendali Perwalian Akademik</div>
            </td>
        </tr>
    </table>

    <div class="doc-title">Kartu Kendali Perwalian Akademik</div>
    <div class="doc-period">
        Periode Akademik: <strong>{{ $period ? $period->name : 'Seluruh Periode' }}</strong>
    </div>

    <table class="meta-table">
        <tr>
            <td class="meta-label">Nama Mahasiswa</td>
            <td class="meta-sep">:</td>
            <td>{{ $student->name }}</td>
            <td class="meta-label">Dosen PA</td>
            <td class="meta-sep">:</td>
            <td>{{ $advisor?->name ?? 'Belum Ditetapkan' }}</td>
        </tr>
        <tr>
            <td class="meta-label">NPM</td>
            <td class="meta-sep">:</td>
            <td>{{ $student->identifier ?? '-' }}</td>
            <td class="meta-label">NIDN Dosen PA</td>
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
                <th style="width: 24px;">No</th>
                <th style="width: 72px;">Tanggal</th>
                <th style="width: 96px;">Jenis Perwalian</th>
                <th style="width: 78px;">IPS / IPK / SKS</th>
                <th>Rencana Studi &amp; Catatan Konsultasi</th>
                <th style="width: 72px;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($sessions as $idx => $session)
                @php
                    $badgeClass = match($session->status) {
                        'approved' => 'badge-approved',
                        'revision' => 'badge-revision',
                        default => 'badge-pending',
                    };
                @endphp
                <tr>
                    <td style="text-align: center;">{{ $idx + 1 }}</td>
                    <td>{{ $session->session_date->locale('id')->translatedFormat('d M Y') }}</td>
                    <td>{{ $session->session_type_label }}</td>
                    <td>
                        IPS: {{ $session->ips_previous !== null ? number_format((float) $session->ips_previous, 2) : '-' }}<br>
                        IPK: {{ $session->ipk_current !== null ? number_format((float) $session->ipk_current, 2) : '-' }}<br>
                        SKS: {{ $session->sks_planned ?? '-' }}
                    </td>
                    <td>
                        <strong>Rencana Studi:</strong> {{ $session->study_plan }}
                        @if($session->student_notes)
                            <br><strong>Catatan Mahasiswa:</strong> {{ $session->student_notes }}
                        @endif
                        @if($session->advisor_notes)
                            <br><strong>Arahan PA:</strong> {{ $session->advisor_notes }}
                        @endif
                    </td>
                    <td>
                        <span class="badge {{ $badgeClass }}">{{ $session->status_label }}</span>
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
                @if($advisorSignature)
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
