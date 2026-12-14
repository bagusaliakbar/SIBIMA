<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Logbook Kegiatan MBKM - {{ $registration->student?->identifier }}</title>
    <style>
        @page { margin: 12mm 15mm 14mm 15mm; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9.5px; color: #1e293b; line-height: 1.4; }
        .kop-surat { width: 100%; margin-bottom: 12px; text-align: center; }
        .kop-img { max-width: 195mm; width: 100%; height: auto; display: block; margin: 0 auto; }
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
        .doc-title { text-align: center; font-size: 13px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.6px; margin: 6px 0 12px; text-decoration: underline; }
        table.meta { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        table.meta td { padding: 2px 5px; vertical-align: top; }
        table.meta td.label { width: 165px; font-weight: bold; color: #334155; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.data th, table.data td { border: 1px solid #94a3b8; padding: 6px 6px; vertical-align: top; }
        table.data th { background: #f1f5f9; font-size: 8.5px; text-transform: uppercase; text-align: center; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .sign-cell { height: 28px; }
        .sign-grid { width: 100%; margin-top: 26px; page-break-inside: avoid; }
        .sign-grid td { width: 33.33%; text-align: center; vertical-align: top; }
        .sign-space { height: 52px; }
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

    <div class="doc-title">Logbook Kegiatan MBKM / Praktik Kerja</div>

    <table class="meta">
        <tr>
            <td class="label">Nama Mahasiswa</td>
            <td>: {{ $registration->student?->name ?? '-' }}</td>
            <td class="label">Program BKP</td>
            <td>: {{ $registration->program_label }}</td>
        </tr>
        <tr>
            <td class="label">NPM / Program Studi</td>
            <td>: {{ $registration->student?->identifier ?? '-' }} / {{ $registration->student?->study_program ?? '-' }}</td>
            <td class="label">Instansi / Mitra</td>
            <td>: {{ $registration->partner_name }}{{ $registration->partner_location ? ' (' . $registration->partner_location . ')' : '' }}</td>
        </tr>
        <tr>
            <td class="label">Periode Akademik</td>
            <td>: {{ $registration->academicPeriod?->name ?? '-' }}</td>
            <td class="label">Judul / Posisi Kegiatan</td>
            <td>: {{ $registration->activity_title }}</td>
        </tr>
        <tr>
            <td class="label">Dosen Pembimbing 1</td>
            <td>: {{ $registration->supervisor?->name ?? '-' }}</td>
            <td class="label">Pembimbing 2 (Dosen/Mitra)</td>
            <td>: {{ $registration->second_supervisor_name }}</td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width: 26px;">No</th>
                <th style="width: 72px;">Tanggal</th>
                <th style="width: 55px;">Jam Mulai</th>
                <th style="width: 55px;">Jam Selesai</th>
                <th style="width: 52px;">Durasi (Jam)</th>
                <th>Penjelasan Kegiatan</th>
                <th style="width: 78px;">TTD Mahasiswa</th>
                <th style="width: 78px;">TTD Pembimbing 1</th>
                <th style="width: 82px;">TTD Pembimbing 2 / Mitra</th>
            </tr>
        </thead>
        <tbody>
            @forelse($registration->logbooks as $idx => $log)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="text-center">{{ $log->log_date?->format('d/m/Y') ?? '-' }}</td>
                    <td class="text-center">{{ $log->start_time ?? '-' }}</td>
                    <td class="text-center">{{ $log->end_time ?? '-' }}</td>
                    <td class="text-center">{{ number_format((float) $log->hours, 2) }}</td>
                    <td>{{ $log->activity_summary }}</td>
                    <td class="sign-cell"></td>
                    <td class="sign-cell"></td>
                    <td class="sign-cell"></td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center">Belum ada catatan logbook kegiatan.</td>
                </tr>
            @endforelse
            <tr>
                <td colspan="4" class="text-right"><strong>Total Durasi Jam</strong></td>
                <td class="text-center"><strong>{{ number_format($totalHours, 2) }}</strong></td>
                <td colspan="4"></td>
            </tr>
        </tbody>
    </table>

    <table class="sign-grid">
        <tr>
            <td>
                Mahasiswa,<br><br>
                <div class="sign-space"></div>
                <strong>{{ $registration->student?->name ?? '________________________' }}</strong><br>
                <span>NPM. {{ $registration->student?->identifier ?? '-' }}</span>
            </td>
            <td>
                Mengetahui,<br>Dosen Pembimbing 1
                <div class="sign-space"></div>
                <strong>{{ $registration->supervisor?->name ?? '________________________' }}</strong>
            </td>
            <td>
                Subang, {{ now()->locale('id')->translatedFormat('d F Y') }}<br>Dosen Pembimbing 2 / Mitra
                <div class="sign-space"></div>
                <strong>{{ $registration->second_supervisor_name !== '-' ? $registration->second_supervisor_name : '________________________' }}</strong>
            </td>
        </tr>
    </table>
</body>
</html>
