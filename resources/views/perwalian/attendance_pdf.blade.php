<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Hadir Perwalian Akademik</title>
    <style>
        @page { margin: 14mm 16mm 16mm 16mm; }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 9.5px;
            color: #1e293b;
            line-height: 1.4;
        }
        .kop-surat {
            width: 100%;
            margin-bottom: 12px;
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
            border-collapse: collapse;
        }
        .kop-surat td { padding: 0; vertical-align: middle; }
        .logo-cell { width: 80px; text-align: left; }
        .logo-img { width: 70px; height: auto; }
        .info-cell { text-align: center; padding-right: 80px; }
        .univ-name { font-family: 'DejaVu Serif', 'Times New Roman', serif; font-size: 14px; }
        .faculty-name { font-family: 'DejaVu Serif', 'Times New Roman', serif; font-size: 17px; font-weight: bold; }
        .accreditation { font-size: 9px; font-weight: bold; margin: 2px 0; }
        .address, .email { font-size: 8px; margin: 1px 0; }

        .doc-title {
            text-align: center;
            font-size: 12.5px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            margin: 6px 0 12px;
            text-decoration: underline;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .meta-table td { padding: 2.5px 5px; font-size: 9px; vertical-align: top; }
        .meta-label { width: 108px; font-weight: bold; color: #334155; }
        .meta-sep { width: 10px; }

        .summary-strip {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .summary-strip td {
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            padding: 5px 8px;
            text-align: center;
            font-size: 8.5px;
        }
        .summary-strip strong { font-size: 11px; display: block; color: #0f172a; }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        .data-table tr { page-break-inside: avoid; }
        .data-table th, .data-table td {
            border: 1px solid #334155;
            padding: 5px 6px;
            font-size: 8.5px;
            vertical-align: middle;
        }
        .data-table th {
            background-color: #f1f5f9;
            color: #0f172a;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 8px;
            text-align: center;
        }
        .center { text-align: center; }
        .badge-hadir { color: #047857; font-weight: bold; }
        .badge-izin { color: #b45309; font-weight: bold; }
        .badge-alpha { color: #b91c1c; font-weight: bold; }
        .badge-belum { color: #64748b; }

        .sign-wrapper {
            width: 100%;
            margin-top: 22px;
            border-collapse: collapse;
        }
        .sign-wrapper td { vertical-align: top; font-size: 9px; }
        .sig-img { height: 42px; max-width: 110px; margin: 4px 0; }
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

    <div class="doc-title">Daftar Hadir Perwalian Akademik</div>

    <table class="meta-table">
        <tr>
            <td class="meta-label">Periode Akademik</td>
            <td class="meta-sep">:</td>
            <td>{{ $period?->name ?? 'Semua Periode' }}</td>
            <td class="meta-label">Tanggal Cetak</td>
            <td class="meta-sep">:</td>
            <td>{{ now()->locale('id')->translatedFormat('d M Y, H:i') }} WIB</td>
        </tr>
        <tr>
            <td class="meta-label">Dosen Wali (PA)</td>
            <td class="meta-sep">:</td>
            <td>{{ $isAdminAll ? 'Seluruh Dosen PA' : ($advisor?->name ?? '-') }}</td>
            <td class="meta-label">NIDN</td>
            <td class="meta-sep">:</td>
            <td>{{ $isAdminAll ? '-' : ($advisor?->identifier ?? '-') }}</td>
        </tr>
    </table>

    <table class="summary-strip">
        <tr>
            <td>Total Mahasiswa<strong>{{ $counts['total'] }}</strong></td>
            <td>Hadir<strong style="color: #047857;">{{ $counts['hadir'] }}</strong></td>
            <td>Izin<strong style="color: #b45309;">{{ $counts['izin'] }}</strong></td>
            <td>Tidak Hadir<strong style="color: #b91c1c;">{{ $counts['tidak_hadir'] }}</strong></td>
            <td>Belum Diabsen<strong style="color: #64748b;">{{ $counts['belum'] }}</strong></td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 24px;">No</th>
                <th style="width: 78px;">NPM</th>
                <th>Nama Mahasiswa</th>
                <th style="width: 44px;">Angk.</th>
                @if($isAdminAll)
                    <th style="width: 110px;">Dosen PA</th>
                @endif
                <th style="width: 72px;">Kehadiran</th>
                <th style="width: 76px;">Waktu / Metode</th>
                <th>Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($students as $idx => $student)
                @php
                    $att = $student->advisingAttendances->first();
                    $statusLabel = $att?->status_label ?? 'Belum Diabsen';
                    $statusClass = match ($att?->status) {
                        'hadir' => 'badge-hadir',
                        'izin' => 'badge-izin',
                        'tidak_hadir' => 'badge-alpha',
                        default => 'badge-belum',
                    };
                @endphp
                <tr>
                    <td class="center">{{ $idx + 1 }}</td>
                    <td class="center">{{ $student->identifier ?? '-' }}</td>
                    <td>{{ $student->name }}</td>
                    <td class="center">{{ $student->entry_year ?? '-' }}</td>
                    @if($isAdminAll)
                        <td>{{ $student->academicAdvisorAssignment?->advisor?->name ?? '-' }}</td>
                    @endif
                    <td class="center {{ $statusClass }}">{{ $statusLabel }}</td>
                    <td class="center">
                        @if($att)
                            {{ $att->checked_in_at?->locale('id')->translatedFormat('d/m H:i') ?? $att->updated_at?->locale('id')->translatedFormat('d/m H:i') }}
                            <br><span style="font-size: 7.5px; color: #64748b;">({{ strtoupper((string) $att->check_in_method) }})</span>
                        @else
                            -
                        @endif
                    </td>
                    <td>{{ $att?->notes ?: '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $isAdminAll ? 8 : 7 }}" class="center" style="padding: 16px; color: #64748b;">
                        Belum ada mahasiswa bimbingan terdaftar.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if(! $isAdminAll)
        <table class="sign-wrapper">
            <tr>
                <td style="width: 60%;"></td>
                <td style="width: 40%; text-align: center;">
                    <div>Subang, {{ now()->locale('id')->translatedFormat('d F Y') }}</div>
                    <div>Dosen Pembimbing Akademik,</div>
                    <div style="min-height: 48px; margin: 4px 0;">
                        @if(!empty($advisorSignature))
                            <img src="{{ $advisorSignature }}" class="sig-img" alt="TTD Dosen PA">
                        @endif
                    </div>
                    <div style="font-weight: bold; text-decoration: underline;">{{ $advisor?->name ?? '-' }}</div>
                    <div>NIDN. {{ $advisor?->identifier ?? '-' }}</div>
                </td>
            </tr>
        </table>
    @endif
</body>
</html>
