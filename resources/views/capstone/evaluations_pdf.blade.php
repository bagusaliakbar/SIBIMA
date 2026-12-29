<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap Nilai Capstone Project</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 16mm 14mm;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9pt;
            color: #0f172a;
            margin: 0;
            padding: 0;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .header h1 {
            font-size: 13pt;
            margin: 0;
            letter-spacing: 0.3px;
        }
        .header h2 {
            font-size: 10.5pt;
            margin: 3px 0 0 0;
            font-weight: normal;
            color: #334155;
        }
        .header p {
            font-size: 8.5pt;
            margin: 2px 0 0 0;
            color: #475569;
        }
        .meta {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            font-size: 8.5pt;
        }
        .meta td {
            padding: 2px 4px;
            vertical-align: top;
        }
        .meta .label {
            width: 130px;
            font-weight: bold;
            color: #334155;
        }
        table.data {
            width: 100%;
            border-collapse: collapse;
            font-size: 8pt;
        }
        table.data th, table.data td {
            border: 0.7px solid #94a3b8;
            padding: 5px 5px;
            vertical-align: middle;
        }
        table.data thead tr.main th {
            background-color: #1e293b;
            color: #ffffff;
            font-weight: bold;
            text-align: center;
        }
        table.data thead tr.sub th {
            background-color: #f1f5f9;
            color: #0f172a;
            font-weight: bold;
            text-align: center;
            font-size: 7.5pt;
        }
        table.data tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .center { text-align: center; }
        .mono { font-family: DejaVu Sans Mono, monospace; font-size: 7.5pt; }
        .bold { font-weight: bold; }
        .muted { color: #64748b; }
        .sig-wrap {
            width: 100%;
            margin-top: 22px;
        }
        .sig-box {
            width: 240px;
            float: right;
            text-align: center;
            font-size: 8.5pt;
        }
        .sig-space {
            height: 52px;
        }
        .empty {
            text-align: center;
            padding: 18px;
            color: #64748b;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>REKAP NILAI CAPSTONE PROJECT</h1>
        <h2>Fakultas Ilmu Komputer — Universitas Subang</h2>
        <p>Program Studi Sistem Informasi · Bobot Nilai Akhir: 40% UTS + 55% UAS + 5% Absensi</p>
    </div>

    <table class="meta">
        <tr>
            <td class="label">Cakupan Nilai</td>
            <td>: {{ $courseTitle }}</td>
            <td class="label">Periode Akademik</td>
            <td>: {{ $periodName }}</td>
        </tr>
        <tr>
            <td class="label">Dosen Pengampu</td>
            <td>:
                @foreach($selectedCourses as $cKey => $cLabel)
                    {{ $cLabel }} ({{ $lecturerMap[$cKey] }})@if(!$loop->last); @endif
                @endforeach
            </td>
            <td class="label">Tanggal Cetak</td>
            <td>: {{ $generatedAt->locale('id')->translatedFormat('d F Y, H:i') }} WIB</td>
        </tr>
    </table>

    <table class="data">
        <thead>
            @if($isCombined)
                <tr class="main">
                    <th rowspan="2" style="width: 26px;">No</th>
                    <th rowspan="2" style="width: 72px;">NPM</th>
                    <th rowspan="2">Nama Mahasiswa</th>
                    <th rowspan="2" style="width: 82px;">Kelompok</th>
                    <th rowspan="2" style="width: 48px;">Absensi (5%)</th>
                    @foreach($selectedCourses as $cLabel)
                        <th colspan="4">{{ $cLabel }}</th>
                    @endforeach
                    <th colspan="2">Rata-rata 3 MK</th>
                </tr>
                <tr class="sub">
                    @foreach($selectedCourses as $cLabel)
                        <th style="width: 34px;">UTS (40%)</th>
                        <th style="width: 34px;">UAS (55%)</th>
                        <th style="width: 38px;">Akhir</th>
                        <th style="width: 28px;">HM</th>
                    @endforeach
                    <th style="width: 40px;">Nilai</th>
                    <th style="width: 28px;">HM</th>
                </tr>
            @else
                <tr class="main">
                    <th style="width: 32px;">No</th>
                    <th style="width: 95px;">NPM</th>
                    <th>Nama Mahasiswa</th>
                    <th style="width: 120px;">Kelompok</th>
                    <th style="width: 68px;">Absensi (5%)</th>
                    <th style="width: 68px;">UTS (40%)</th>
                    <th style="width: 68px;">UAS (55%)</th>
                    <th style="width: 82px;">Nilai Akhir</th>
                    <th style="width: 56px;">Huruf Mutu</th>
                </tr>
            @endif
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr>
                    <td class="center">{{ $row['no'] }}</td>
                    <td class="center mono">{{ $row['npm'] }}</td>
                    <td class="bold">{{ $row['name'] }}</td>
                    <td>{{ $row['group_label'] }}</td>
                    <td class="center">{{ number_format((float) ($row['attendance_score'] ?? 0), 0) }} <span class="muted">({{ $row['attendance_ratio'] ?? '0/0' }})</span></td>
                    @foreach(array_keys($selectedCourses) as $cKey)
                        @php $cData = $row['courses'][$cKey]; @endphp
                        <td class="center">{{ $cData['uts'] !== null ? number_format($cData['uts'], 1) : '-' }}</td>
                        <td class="center">{{ $cData['uas'] !== null ? number_format($cData['uas'], 1) : '-' }}</td>
                        <td class="center bold">{{ $cData['is_complete'] && $cData['score'] !== null ? number_format($cData['score'], 2) : '-' }}</td>
                        <td class="center bold">{{ $cData['is_complete'] && $cData['grade'] ? $cData['grade'] : '-' }}</td>
                    @endforeach
                    @if($isCombined)
                        <td class="center bold">{{ $row['overall_score'] !== null ? number_format($row['overall_score'], 2) : '-' }}</td>
                        <td class="center bold">{{ $row['overall_grade'] ?? '-' }}</td>
                    @endif
                </tr>
            @empty
                <tr>
                    <td colspan="{{ 5 + (count($selectedCourses) * 4) + ($isCombined ? 2 : 0) }}" class="empty">
                        Belum ada data mahasiswa pada filter periode ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="sig-wrap">
        <div class="sig-box">
            <p>Subang, {{ $generatedAt->locale('id')->translatedFormat('d F Y') }}</p>
            <p>{{ $isCombined ? 'Ketua Program Studi Sistem Informasi' : 'Dosen Pengampu Mata Kuliah' }}</p>
            <div class="sig-space"></div>
            <p class="bold" style="text-decoration: underline;">{{ $user->name }}</p>
            @if($user->identifier)
                <p class="muted">NIDN/NIP. {{ $user->identifier }}</p>
            @endif
        </div>
    </div>
</body>
</html>
