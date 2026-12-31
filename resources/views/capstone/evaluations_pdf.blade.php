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
    @php
        $isCapstoneObe = ! $isCombined && array_key_exists(\App\Models\CapstoneEvaluation::COURSE_CAPSTONE, $selectedCourses);
        $isWorkshopObe = ! $isCombined && array_key_exists(\App\Models\CapstoneEvaluation::COURSE_WORKSHOP, $selectedCourses);
        $isApsiObe = ! $isCombined && array_key_exists(\App\Models\CapstoneEvaluation::COURSE_APSI, $selectedCourses);
    @endphp
    <div class="header">
        <h1>{{ $isWorkshopObe ? 'REKAP NILAI WORKSHOP PEMROGRAMAN' : ($isApsiObe ? 'REKAP NILAI APSI LANJUT' : 'REKAP NILAI CAPSTONE PROJECT') }}</h1>
        <h2>Fakultas Ilmu Komputer — Universitas Subang</h2>
        @if($isCapstoneObe)
            <p>Program Studi Sistem Informasi · Format OBE (CPL-2: CPMK-14, CPMK-15, CPMK-16 · Total Bobot SIBIMA 95)</p>
        @elseif($isWorkshopObe)
            <p>Program Studi Sistem Informasi · Format OBE (CPL-3 &amp; CPL-2: CPMK-09, CPMK-10, CPMK-11 · Total Bobot SIBIMA 95: UTS 25 + UAS 70)</p>
        @elseif($isApsiObe)
            <p>Program Studi Sistem Informasi · Format OBE (CPL-3 &amp; CPL-2: CPMK-07, CPMK-08, CPMK-16 · Total Bobot SIBIMA 95: UTS 40 + UAS 55)</p>
        @else
            <p>Program Studi Sistem Informasi · Rekap Gabungan 3 Mata Kuliah (Capstone Project, APSI Lanjut, Workshop Pemrograman)</p>
        @endif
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

    @if($isCapstoneObe)
        <table class="data" style="font-size: 6.4pt; table-layout: fixed;">
            <thead>
                <tr>
                    <th rowspan="5" style="width: 18px; background: #f8fafc;">No</th>
                    <th rowspan="5" style="width: 48px; background: #f8fafc;">Kelompok</th>
                    <th rowspan="5" style="width: 48px; background: #f8fafc;">NPM</th>
                    <th rowspan="5" style="width: 96px; background: #f8fafc;">Nama Mahasiswa</th>
                    <th style="background: #fff2cc;">CPL-2</th>
                    <th style="background: #fff2cc;">CPL-2</th>
                    <th style="background: #e2efda;">CPL-2</th>
                    <th style="background: #e2efda;">CPL-2</th>
                    <th style="background: #fff2cc;">CPL-2</th>
                    <th style="background: #fff2cc;">CPL-2</th>
                    <th style="background: #e2efda;">CPL-2</th>
                    <th style="background: #fce4d6;">CPL-2</th>
                    <th style="background: #e2efda;">CPL-2</th>
                    <th style="background: #e2efda;">CPL-2</th>
                    <th colspan="3" style="background: #f1f5f9;">Nilai per CPMK</th>
                </tr>
                <tr>
                    <th style="background: #fff2cc;">CPMK-15</th>
                    <th style="background: #fff2cc;">CPMK-15</th>
                    <th style="background: #e2efda;">CPMK-16</th>
                    <th style="background: #e2efda;">CPMK-16</th>
                    <th style="background: #fff2cc;">CPMK-15</th>
                    <th style="background: #fff2cc;">CPMK-15</th>
                    <th style="background: #e2efda;">CPMK-16</th>
                    <th style="background: #fce4d6;">CPMK-14</th>
                    <th style="background: #e2efda;">CPMK-16</th>
                    <th style="background: #e2efda;">CPMK-16</th>
                    <th style="background: #f1f5f9;">CPMK-14</th>
                    <th style="background: #f1f5f9;">CPMK-15</th>
                    <th style="background: #f1f5f9;">CPMK-16</th>
                </tr>
                <tr>
                    <th style="background: #fff2cc;">UTS</th>
                    <th style="background: #fff2cc;">UTS</th>
                    <th style="background: #e2efda;">UTS</th>
                    <th style="background: #e2efda;">UTS</th>
                    <th style="background: #fff2cc;">UAS</th>
                    <th style="background: #fff2cc;">UAS</th>
                    <th style="background: #e2efda;">UAS</th>
                    <th style="background: #fce4d6;">UAS</th>
                    <th style="background: #e2efda;">UAS</th>
                    <th style="background: #e2efda;">UAS</th>
                    <th style="background: #f1f5f9;"></th>
                    <th style="background: #f1f5f9;"></th>
                    <th style="background: #f1f5f9;"></th>
                </tr>
                <tr>
                    <th style="background: #fff2cc; font-size: 5.8pt;">Rencana dan capaian milestone</th>
                    <th style="background: #fff2cc; font-size: 5.8pt;">Pengendalian dan integrasi awal</th>
                    <th style="background: #e2efda; font-size: 5.8pt;">Etika dan kerja tim</th>
                    <th style="background: #e2efda; font-size: 5.8pt;">Presentasi progres</th>
                    <th style="background: #fff2cc; font-size: 5.8pt;">Integrasi dan kesiapan produk</th>
                    <th style="background: #fff2cc; font-size: 5.8pt;">Evaluasi dan nilai solusi</th>
                    <th style="background: #e2efda; font-size: 5.8pt;">Laporan dan presentasi akhir</th>
                    <th style="background: #fce4d6; font-size: 5.8pt;">Artikel ilmiah</th>
                    <th style="background: #e2efda; font-size: 5.8pt;">Kehadiran Bimbingan</th>
                    <th style="background: #e2efda; font-size: 5.8pt;">Orisinalitas dan kontribusi individu</th>
                    <th style="background: #f1f5f9;">15</th>
                    <th style="background: #f1f5f9;">50</th>
                    <th style="background: #f1f5f9;">30</th>
                </tr>
                <tr>
                    <th style="background: #fff2cc;">15</th>
                    <th style="background: #fff2cc;">10</th>
                    <th style="background: #e2efda;">8</th>
                    <th style="background: #e2efda;">7</th>
                    <th style="background: #fff2cc;">18</th>
                    <th style="background: #fff2cc;">7</th>
                    <th style="background: #e2efda;">5</th>
                    <th style="background: #fce4d6;">15</th>
                    <th style="background: #e2efda;">5</th>
                    <th style="background: #e2efda;">5</th>
                    <th style="background: #a6a6a6;"></th>
                    <th style="background: #a6a6a6;"></th>
                    <th style="background: #a6a6a6;"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    @php
                        $raw = $row['capstone_raw_scores'] ?? [];
                        $cpmkMap = $row['capstone_cpmk']['cpmk'] ?? [];
                    @endphp
                    <tr>
                        <td class="center" style="padding: 3px 2px;">{{ $row['no'] }}</td>
                        <td style="padding: 3px 3px;">{{ $row['group_label'] }}</td>
                        <td class="center mono" style="font-size: 6pt; padding: 3px 2px;">{{ $row['npm'] }}</td>
                        <td class="bold" style="padding: 3px 3px;">{{ $row['name'] }}</td>
                        @foreach([
                            'rencana_capaian_milestone',
                            'pengendalian_integrasi_awal',
                            'etika_kerja_tim',
                            'presentasi_progres',
                            'integrasi_kesiapan_produk',
                            'evaluasi_nilai_solusi',
                            'laporan_presentasi_akhir',
                            'artikel_ilmiah',
                            'kehadiran_bimbingan',
                            'orisinalitas_kontribusi_individu',
                        ] as $rk)
                            <td class="center" style="padding: 3px 2px;">{{ $raw[$rk] !== null ? $raw[$rk] : '-' }}</td>
                        @endforeach
                        @foreach(['CPMK-14', 'CPMK-15', 'CPMK-16'] as $cCode)
                            @php $cEntry = $cpmkMap[$cCode] ?? null; @endphp
                            <td class="center bold" style="padding: 3px 2px;">
                                {{ ($cEntry && $cEntry['is_complete']) ? number_format((float) $cEntry['score_100'], 2) : '-' }}
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="17" class="empty">Belum ada data mahasiswa pada filter periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @elseif($isWorkshopObe)
        <table class="data" style="font-size: 6.6pt; table-layout: fixed;">
            <thead>
                <tr>
                    <th rowspan="5" style="width: 18px; background: #f8fafc;">No</th>
                    <th rowspan="5" style="width: 50px; background: #f8fafc;">Kelompok</th>
                    <th rowspan="5" style="width: 50px; background: #f8fafc;">NPM</th>
                    <th rowspan="5" style="width: 100px; background: #f8fafc;">Nama Mahasiswa</th>
                    <th style="background: #fff2cc;">CPL-3</th>
                    <th style="background: #e2efda;">CPL-3</th>
                    <th style="background: #e2efda;">CPL-3</th>
                    <th style="background: #fff2cc;">CPL-2</th>
                    <th style="background: #e2efda;">CPL-2</th>
                    <th style="background: #e2efda;">CPL-2</th>
                    <th style="background: #e2efda;">CPL-2</th>
                    <th style="background: #fce4d6;">CPL-2</th>
                    <th colspan="3" style="background: #f1f5f9;">Nilai per CPMK</th>
                </tr>
                <tr>
                    <th style="background: #fff2cc;">CPMK-09</th>
                    <th style="background: #e2efda;">CPMK-10</th>
                    <th style="background: #e2efda;">CPMK-10</th>
                    <th style="background: #fff2cc;">CPMK-09</th>
                    <th style="background: #e2efda;">CPMK-10</th>
                    <th style="background: #e2efda;">CPMK-10</th>
                    <th style="background: #e2efda;">CPMK-10</th>
                    <th style="background: #fce4d6;">CPMK-11</th>
                    <th style="background: #f1f5f9;">CPMK-09</th>
                    <th style="background: #f1f5f9;">CPMK-10</th>
                    <th style="background: #f1f5f9;">CPMK-11</th>
                </tr>
                <tr>
                    <th style="background: #fff2cc;">UTS</th>
                    <th style="background: #e2efda;">UTS</th>
                    <th style="background: #e2efda;">UTS</th>
                    <th style="background: #fff2cc;">UAS</th>
                    <th style="background: #e2efda;">UAS</th>
                    <th style="background: #e2efda;">UAS</th>
                    <th style="background: #e2efda;">UAS</th>
                    <th style="background: #fce4d6;">UAS</th>
                    <th style="background: #f1f5f9;"></th>
                    <th style="background: #f1f5f9;"></th>
                    <th style="background: #f1f5f9;"></th>
                </tr>
                <tr>
                    <th style="background: #fff2cc; font-size: 5.9pt;">Logika, struktur &amp; penguasaan kode</th>
                    <th style="background: #e2efda; font-size: 5.9pt;">Lingkungan, arsitektur &amp; Git</th>
                    <th style="background: #e2efda; font-size: 5.9pt;">Prototype &amp; modul dasar</th>
                    <th style="background: #fff2cc; font-size: 5.9pt;">Kualitas &amp; keamanan kode</th>
                    <th style="background: #e2efda; font-size: 5.9pt;">Fungsionalitas sistem &amp; API</th>
                    <th style="background: #e2efda; font-size: 5.9pt;">Pengujian STD/STR &amp; perbaikan bug</th>
                    <th style="background: #e2efda; font-size: 5.9pt;">Deployment &amp; dokumentasi teknis</th>
                    <th style="background: #fce4d6; font-size: 5.9pt;">Fitur pendukung AI/IoT</th>
                    <th style="background: #f1f5f9;">25</th>
                    <th style="background: #f1f5f9;">60</th>
                    <th style="background: #f1f5f9;">10</th>
                </tr>
                <tr>
                    <th style="background: #fff2cc;">10</th>
                    <th style="background: #e2efda;">5</th>
                    <th style="background: #e2efda;">10</th>
                    <th style="background: #fff2cc;">15</th>
                    <th style="background: #e2efda;">20</th>
                    <th style="background: #e2efda;">10</th>
                    <th style="background: #e2efda;">15</th>
                    <th style="background: #fce4d6;">10</th>
                    <th style="background: #a6a6a6;"></th>
                    <th style="background: #a6a6a6;"></th>
                    <th style="background: #a6a6a6;"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    @php
                        $raw = $row['workshop_raw_scores'] ?? [];
                        $cpmkMap = $row['workshop_cpmk']['cpmk'] ?? [];
                    @endphp
                    <tr>
                        <td class="center" style="padding: 3px 2px;">{{ $row['no'] }}</td>
                        <td style="padding: 3px 3px;">{{ $row['group_label'] }}</td>
                        <td class="center mono" style="font-size: 6pt; padding: 3px 2px;">{{ $row['npm'] }}</td>
                        <td class="bold" style="padding: 3px 3px;">{{ $row['name'] }}</td>
                        @foreach([
                            'logika_struktur_penguasaan_kode',
                            'lingkungan_arsitektur_git',
                            'prototype_modul_dasar',
                            'kualitas_keamanan_kode',
                            'fungsionalitas_sistem_api',
                            'pengujian_std_str_bug',
                            'deployment_dokumentasi_teknis',
                            'fitur_pendukung_ai_iot',
                        ] as $rk)
                            <td class="center" style="padding: 3px 2px;">{{ $raw[$rk] !== null ? $raw[$rk] : '-' }}</td>
                        @endforeach
                        @foreach(['CPMK-09', 'CPMK-10', 'CPMK-11'] as $cCode)
                            @php $cEntry = $cpmkMap[$cCode] ?? null; @endphp
                            <td class="center bold" style="padding: 3px 2px;">
                                {{ ($cEntry && $cEntry['is_complete']) ? number_format((float) $cEntry['score_100'], 2) : '-' }}
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="15" class="empty">Belum ada data mahasiswa pada filter periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @elseif($isApsiObe)
        <table class="data" style="font-size: 6.4pt; table-layout: fixed;">
            <thead>
                <tr>
                    <th rowspan="5" style="width: 18px; background: #f8fafc;">No</th>
                    <th rowspan="5" style="width: 48px; background: #f8fafc;">Kelompok</th>
                    <th rowspan="5" style="width: 48px; background: #f8fafc;">NPM</th>
                    <th rowspan="5" style="width: 98px; background: #f8fafc;">Nama Mahasiswa</th>
                    <th style="background: #fff2cc;">CPL-3</th>
                    <th style="background: #fff2cc;">CPL-3</th>
                    <th style="background: #fff2cc;">CPL-3</th>
                    <th style="background: #e2efda;">CPL-3</th>
                    <th style="background: #fff2cc;">CPL-2</th>
                    <th style="background: #fff2cc;">CPL-2</th>
                    <th style="background: #e2efda;">CPL-2</th>
                    <th style="background: #e2efda;">CPL-2</th>
                    <th style="background: #fce4d6;">CPL-2</th>
                    <th colspan="3" style="background: #f1f5f9;">Nilai per CPMK</th>
                </tr>
                <tr>
                    <th style="background: #fff2cc;">CPMK-07</th>
                    <th style="background: #fff2cc;">CPMK-07</th>
                    <th style="background: #fff2cc;">CPMK-07</th>
                    <th style="background: #e2efda;">CPMK-08</th>
                    <th style="background: #fff2cc;">CPMK-07</th>
                    <th style="background: #fff2cc;">CPMK-07</th>
                    <th style="background: #e2efda;">CPMK-08</th>
                    <th style="background: #e2efda;">CPMK-08</th>
                    <th style="background: #fce4d6;">CPMK-16</th>
                    <th style="background: #f1f5f9;">CPMK-07</th>
                    <th style="background: #f1f5f9;">CPMK-08</th>
                    <th style="background: #f1f5f9;">CPMK-16</th>
                </tr>
                <tr>
                    <th style="background: #fff2cc;">UTS</th>
                    <th style="background: #fff2cc;">UTS</th>
                    <th style="background: #fff2cc;">UTS</th>
                    <th style="background: #e2efda;">UTS</th>
                    <th style="background: #fff2cc;">UAS</th>
                    <th style="background: #fff2cc;">UAS</th>
                    <th style="background: #e2efda;">UAS</th>
                    <th style="background: #e2efda;">UAS</th>
                    <th style="background: #fce4d6;">UAS</th>
                    <th style="background: #f1f5f9;"></th>
                    <th style="background: #f1f5f9;"></th>
                    <th style="background: #f1f5f9;"></th>
                </tr>
                <tr>
                    <th style="background: #fff2cc; font-size: 5.8pt;">Identifikasi kebutuhan</th>
                    <th style="background: #fff2cc; font-size: 5.8pt;">Analisis proses bisnis</th>
                    <th style="background: #fff2cc; font-size: 5.8pt;">Pemodelan awal UML/BPMN</th>
                    <th style="background: #e2efda; font-size: 5.8pt;">Draf SRS</th>
                    <th style="background: #fff2cc; font-size: 5.8pt;">Konsistensi model sistem</th>
                    <th style="background: #fff2cc; font-size: 5.8pt;">Arsitektur, basis data, UI</th>
                    <th style="background: #e2efda; font-size: 5.8pt;">Kelengkapan SRS dan SDD</th>
                    <th style="background: #e2efda; font-size: 5.8pt;">Ketertelusuran dan kesesuaian implementasi</th>
                    <th style="background: #fce4d6; font-size: 5.8pt;">Argumentasi dan kolaborasi</th>
                    <th style="background: #f1f5f9;">60</th>
                    <th style="background: #f1f5f9;">25</th>
                    <th style="background: #f1f5f9;">10</th>
                </tr>
                <tr>
                    <th style="background: #fff2cc;">8</th>
                    <th style="background: #fff2cc;">10</th>
                    <th style="background: #fff2cc;">12</th>
                    <th style="background: #e2efda;">10</th>
                    <th style="background: #fff2cc;">15</th>
                    <th style="background: #fff2cc;">15</th>
                    <th style="background: #e2efda;">5</th>
                    <th style="background: #e2efda;">10</th>
                    <th style="background: #fce4d6;">10</th>
                    <th style="background: #a6a6a6;"></th>
                    <th style="background: #a6a6a6;"></th>
                    <th style="background: #a6a6a6;"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    @php
                        $raw = $row['apsi_raw_scores'] ?? [];
                        $cpmkMap = $row['apsi_cpmk']['cpmk'] ?? [];
                    @endphp
                    <tr>
                        <td class="center" style="padding: 3px 2px;">{{ $row['no'] }}</td>
                        <td style="padding: 3px 3px;">{{ $row['group_label'] }}</td>
                        <td class="center mono" style="font-size: 6pt; padding: 3px 2px;">{{ $row['npm'] }}</td>
                        <td class="bold" style="padding: 3px 3px;">{{ $row['name'] }}</td>
                        @foreach([
                            'identifikasi_kebutuhan',
                            'analisis_proses_bisnis',
                            'pemodelan_awal_uml_bpmn',
                            'draf_srs',
                            'konsistensi_model_sistem',
                            'arsitektur_basis_data_ui',
                            'kelengkapan_srs_sdd',
                            'ketertelusuran_kesesuaian_implementasi',
                            'argumentasi_kolaborasi',
                        ] as $rk)
                            <td class="center" style="padding: 3px 2px;">{{ $raw[$rk] !== null ? $raw[$rk] : '-' }}</td>
                        @endforeach
                        @foreach(['CPMK-07', 'CPMK-08', 'CPMK-16'] as $cCode)
                            @php $cEntry = $cpmkMap[$cCode] ?? null; @endphp
                            <td class="center bold" style="padding: 3px 2px;">
                                {{ ($cEntry && $cEntry['is_complete']) ? number_format((float) $cEntry['score_100'], 2) : '-' }}
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="16" class="empty">Belum ada data mahasiswa pada filter periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @else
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
                        @foreach($selectedCourses as $cKey => $cLabel)
                            @php
                                $w = \App\Models\CapstoneEvaluation::stageWeightsFor($cKey);
                                $utsPct = (int) round($w['uts'] * 100);
                                $uasPct = (int) round($w['uas'] * 100);
                            @endphp
                            <th style="width: 34px;">UTS ({{ $utsPct }}%)</th>
                            <th style="width: 34px;">UAS ({{ $uasPct }}%)</th>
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
                            <td class="center bold">{{ $cData['grade'] ?? '-' }}</td>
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
    @endif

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
