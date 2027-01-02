<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Berita Acara Seminar {{ strtoupper($seminar->stage) }} MBKM</title>
    <style>
        @page { margin: 15mm 18mm 18mm 18mm; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #1e293b; line-height: 1.45; }
        .kop-surat { width: 100%; margin-bottom: 14px; text-align: center; }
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
        .doc-title { text-align: center; font-size: 13px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.6px; margin: 6px 0 14px; text-decoration: underline; }
        table.meta { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        table.meta td { padding: 3px 6px; vertical-align: top; font-size: 9.5px; }
        table.meta td.label { width: 155px; font-weight: bold; color: #334155; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.data th, table.data td { border: 1px solid #334155; padding: 6px 8px; vertical-align: top; font-size: 9.5px; }
        table.data th { background: #f1f5f9; font-size: 8.5px; text-transform: uppercase; text-align: center; }
        .text-center { text-align: center; }
        .sign-grid { width: 100%; margin-top: 28px; page-break-inside: avoid; }
        .sign-grid td { width: 33.33%; text-align: center; vertical-align: top; font-size: 9.5px; }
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

    <div class="doc-title">Berita Acara {{ $seminar->stage_label }} MBKM</div>

    <table class="meta">
        <tr><td class="label">Nama Mahasiswa</td><td>: {{ $seminar->student?->name ?? '-' }}</td></tr>
        <tr><td class="label">NPM / Program Studi</td><td>: {{ $seminar->student?->identifier ?? '-' }} / {{ $seminar->student?->study_program ?? '-' }}</td></tr>
        <tr><td class="label">Periode Akademik</td><td>: {{ $registration?->academicPeriod?->name ?? '-' }}</td></tr>
        <tr><td class="label">Program BKP / Mitra</td><td>: {{ $registration?->program_label ?? '-' }} &mdash; {{ $registration?->partner_name ?? '-' }}</td></tr>
        <tr><td class="label">Judul Kegiatan</td><td>: {{ $registration?->activity_title ?? '-' }}</td></tr>
        <tr><td class="label">Tanggal &amp; Waktu</td><td>: {{ $seminar->seminar_date?->locale('id')->translatedFormat('l, d F Y') ?? '-' }} {{ $seminar->start_time ? '(' . $seminar->start_time . ($seminar->end_time ? ' - ' . $seminar->end_time : '') . ' WIB)' : '' }}</td></tr>
    </table>

    @php $isP2Mitra = $registration?->isSupervisor2Mitra() ?? false; @endphp
    <table class="data">
        <thead>
            <tr>
                <th style="width: 140px;">Peran Penilai</th>
                <th style="width: 155px;">Nama</th>
                @if($seminar->stage === 'uas')
                    <th style="width: 65px;">Nilai</th>
                @endif
                <th>Catatan / Masukan Revisi</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Pembimbing 1 (Dosen Prodi — 30%)</td>
                <td>{{ $registration?->supervisor?->name ?? '-' }}</td>
                @if($seminar->stage === 'uas')
                    <td class="text-center">{{ $seminar->supervisor1_score !== null ? number_format($seminar->supervisor1_score, 2) : '-' }}</td>
                @endif
                <td>{!! nl2br(e($seminar->supervisor1_notes ?: '-')) !!}</td>
            </tr>
            @if(! $isP2Mitra || $seminar->stage === 'uas')
            <tr>
                <td>Pembimbing 2 (Dosen/Mitra — 40%)</td>
                <td>{{ $registration?->second_supervisor_name ?? '-' }}</td>
                @if($seminar->stage === 'uas')
                    <td class="text-center">{{ $seminar->supervisor2_score !== null ? number_format($seminar->supervisor2_score, 2) : '-' }}</td>
                @endif
                <td>{!! $isP2Mitra ? '-' : nl2br(e($seminar->supervisor2_notes ?: '-')) !!}</td>
            </tr>
            @endif
            <tr>
                <td>Dosen Penguji (30%)</td>
                <td>{{ $seminar->examiner?->name ?? '-' }}</td>
                @if($seminar->stage === 'uas')
                    <td class="text-center">{{ $seminar->examiner_score !== null ? number_format($seminar->examiner_score, 2) : '-' }}</td>
                @endif
                <td>{!! nl2br(e($seminar->examiner_notes ?: '-')) !!}</td>
            </tr>
            @if($seminar->stage === 'uas')
                <tr>
                    <td colspan="2" style="text-align: right;"><strong>Nilai Akhir Seminar UAS (30% P1 + 40% P2/Mitra + 30% Penguji)</strong></td>
                    <td class="text-center"><strong>{{ $seminar->final_score !== null ? number_format($seminar->final_score, 2) . ' (' . $seminar->final_grade . ')' : '-' }}</strong></td>
                    <td></td>
                </tr>
            @endif
        </tbody>
    </table>

    <table class="sign-grid">
        <tr>
            <td>
                Pembimbing 1,<br><br>
                <div class="sign-space"></div>
                <strong>{{ $registration?->supervisor?->name ?? '________________________' }}</strong>
            </td>
            <td>
                Pembimbing 2 / Mitra,<br><br>
                <div class="sign-space"></div>
                <strong>{{ ($registration?->second_supervisor_name && $registration?->second_supervisor_name !== '-') ? $registration->second_supervisor_name : '________________________' }}</strong>
            </td>
            <td>
                Subang, {{ now()->locale('id')->translatedFormat('d F Y') }}<br>Dosen Penguji
                <div class="sign-space"></div>
                <strong>{{ $seminar->examiner?->name ?? '________________________' }}</strong>
            </td>
        </tr>
    </table>
</body>
</html>
