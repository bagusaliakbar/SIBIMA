<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Berita Acara Presentasi {{ strtoupper($presentation->stage) }} Capstone Project</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 18mm 18mm;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9.5pt;
            color: #0f172a;
            margin: 0;
            padding: 0;
            line-height: 1.45;
        }
        .kop {
            text-align: center;
            border-bottom: 2.5px solid #0f172a;
            padding-bottom: 8px;
            margin-bottom: 16px;
        }
        .kop h1 { font-size: 13pt; margin: 0; }
        .kop h2 { font-size: 11pt; margin: 2px 0 0 0; }
        .kop p { font-size: 8.5pt; margin: 2px 0 0 0; color: #334155; }
        .title {
            text-align: center;
            margin-bottom: 14px;
        }
        .title h3 {
            font-size: 11.5pt;
            margin: 0;
            text-decoration: underline;
        }
        .title p {
            font-size: 9pt;
            margin: 3px 0 0 0;
            color: #475569;
        }
        table.meta {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            font-size: 9pt;
        }
        table.meta td {
            padding: 3px 4px;
            vertical-align: top;
        }
        table.meta td.label {
            width: 145px;
            font-weight: bold;
            color: #334155;
        }
        table.grid {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5pt;
            margin-top: 8px;
            margin-bottom: 12px;
        }
        table.grid th, table.grid td {
            border: 0.7px solid #64748b;
            padding: 5px 6px;
            vertical-align: middle;
        }
        table.grid th {
            background-color: #f1f5f9;
            font-weight: bold;
            text-align: center;
        }
        .center { text-align: center; }
        .mono { font-family: DejaVu Sans Mono, monospace; font-size: 8pt; }
        .notes {
            border: 0.7px solid #94a3b8;
            background-color: #f8fafc;
            padding: 8px 10px;
            min-height: 46px;
            font-size: 8.5pt;
            margin-bottom: 18px;
        }
        table.sigs {
            width: 100%;
            border-collapse: collapse;
            margin-top: 14px;
            font-size: 8.5pt;
        }
        table.sigs td {
            width: 33.33%;
            text-align: center;
            vertical-align: top;
            padding: 6px 8px;
        }
        .sig-space { height: 52px; }
        .bold { font-weight: bold; }
        .underline { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="kop">
        <h1>UNIVERSITAS SUBANG</h1>
        <h2>FAKULTAS ILMU KOMPUTER</h2>
        <p>Program Studi Sistem Informasi · Jalan R.A. Kartini KM 3 Subang · fasilkom@unsub.ac.id</p>
    </div>

    <div class="title">
        <h3>BERITA ACARA PRESENTASI {{ $presentation->stage === 'uas' ? 'UAS (DEMO FINAL 100%)' : 'UTS (PROGRES ±50%)' }}</h3>
        <p>CAPSTONE PROJECT TERINTEGRASI (CAPSTONE PROJECT, APSI LANJUT &amp; WORKSHOP PEMROGRAMAN)</p>
    </div>

    <p style="font-size: 9pt; margin-bottom: 10px;">
        Pada hari ini, <strong>{{ $presentation->scheduled_date?->locale('id')->translatedFormat('l, d F Y') }}</strong>,
        pukul <strong>{{ $presentation->time_range }}</strong>,
        bertempat di <strong>{{ $presentation->location ?: (\App\Models\CapstonePresentation::MODES[$presentation->mode] ?? '-') }}</strong>,
        telah dilaksanakan presentasi {{ strtoupper($presentation->stage) }} Capstone Project oleh:
    </p>

    <table class="meta">
        <tr>
            <td class="label">Nama Kelompok</td>
            <td>: <strong>{{ $project->team_name }}</strong></td>
        </tr>
        <tr>
            <td class="label">Judul Proyek</td>
            <td>: {{ $project->title }}</td>
        </tr>
        <tr>
            <td class="label">Periode Akademik</td>
            <td>: {{ $project->academicPeriod?->name ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Metode Pelaksanaan</td>
            <td>: {{ \App\Models\CapstonePresentation::MODES[$presentation->mode] ?? $presentation->mode }}</td>
        </tr>
    </table>

    <p class="bold" style="margin: 10px 0 4px 0; font-size: 9pt;">Daftar Anggota &amp; Ringkasan Nilai {{ strtoupper($presentation->stage) }}</p>
    <table class="grid">
        <thead>
            <tr>
                <th style="width: 26px;">No</th>
                <th style="width: 82px;">NPM</th>
                <th>Nama Mahasiswa</th>
                <th style="width: 68px;">Capstone</th>
                <th style="width: 62px;">APSI</th>
                <th style="width: 68px;">Workshop</th>
            </tr>
        </thead>
        <tbody>
            @foreach($project->members as $idx => $member)
                @php $mScores = $stageScoresByMember[$member->id] ?? []; @endphp
                <tr>
                    <td class="center">{{ $idx + 1 }}</td>
                    <td class="center mono">{{ $member->student?->identifier ?? '-' }}</td>
                    <td class="bold">{{ $member->student?->name ?? '-' }}</td>
                    @foreach(['capstone_project', 'apsi_lanjut', 'workshop_pemrograman'] as $cKey)
                        @php $ev = $mScores[$cKey] ?? null; @endphp
                        <td class="center">{{ $ev ? number_format($ev->score_100, 1) . ' (' . $ev->grade . ')' : '-' }}</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>

    <p class="bold" style="margin: 10px 0 4px 0; font-size: 9pt;">Catatan &amp; Saran Perbaikan Tim Penguji</p>
    <div class="notes">
        {{ $presentation->minutes_notes ?: 'Tidak ada catatan tambahan.' }}
    </div>

    <p style="font-size: 8.5pt; text-align: right; margin-bottom: 4px;">
        Subang, {{ $presentation->scheduled_date?->locale('id')->translatedFormat('d F Y') ?? $generatedAt->locale('id')->translatedFormat('d F Y') }}
    </p>
    <table class="sigs">
        <tr>
            <td>
                Penguji MK Capstone Project
                <div class="sig-space"></div>
                <div class="bold underline">{{ $presentation->examinerCapstone?->name ?? '................................' }}</div>
                @if($presentation->examinerCapstone?->identifier)
                    <div>NIDN. {{ $presentation->examinerCapstone->identifier }}</div>
                @endif
            </td>
            <td>
                Penguji MK APSI Lanjut
                <div class="sig-space"></div>
                <div class="bold underline">{{ $presentation->examinerApsi?->name ?? '................................' }}</div>
                @if($presentation->examinerApsi?->identifier)
                    <div>NIDN. {{ $presentation->examinerApsi->identifier }}</div>
                @endif
            </td>
            <td>
                Penguji MK Workshop Pemrograman
                <div class="sig-space"></div>
                <div class="bold underline">{{ $presentation->examinerWorkshop?->name ?? '................................' }}</div>
                @if($presentation->examinerWorkshop?->identifier)
                    <div>NIDN. {{ $presentation->examinerWorkshop->identifier }}</div>
                @endif
            </td>
        </tr>
    </table>
</body>
</html>
