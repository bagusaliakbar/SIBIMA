<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Capstone Project - {{ $project->team_name }}</title>
    <style>
        /* Margin standar akademik A4: Atas 3cm, Kanan 3cm, Bawah 3cm, Kiri 4cm */
        @page {
            size: A4 portrait;
            margin: 3cm 3cm 3cm 4cm;
        }
        body {
            font-family: "Times New Roman", Times, DejaVu Serif, serif;
            font-size: 12pt;
            line-height: 2;
            color: #111827;
            margin: 0;
            padding: 0;
            background: {{ !empty($isPrintPreview) ? '#e2e8f0' : '#ffffff' }};
        }
        .preview-bar {
            background: #0f172a;
            color: #f8fafc;
            padding: 12px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 12px;
            position: sticky;
            top: 0;
            z-index: 50;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.25);
        }
        .preview-bar a, .preview-bar button {
            display: inline-block;
            padding: 7px 14px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
            font-size: 12px;
            border: none;
            cursor: pointer;
            margin-left: 8px;
        }
        .btn-pdf { background: #dc2626; color: #fff; }
        .btn-word { background: #2563eb; color: #fff; }
        .btn-print { background: #ea580c; color: #fff; }
        .btn-back { background: #334155; color: #fff; }

        /* A4 Pages Layout */
        @if(!empty($isPrintPreview))
            .pages-container {
                padding: 24px 16px 48px;
            }
            .page {
                width: 210mm;
                min-height: 297mm;
                margin: 0 auto 24px;
                padding: 3cm 3cm 3cm 4cm;
                background: #ffffff;
                box-shadow: 0 8px 28px rgba(15, 23, 42, 0.14);
                border: 1px solid #cbd5e1;
                box-sizing: border-box;
                position: relative;
            }
            .page-number-badge {
                position: absolute;
                bottom: 1.2cm;
                left: 0;
                right: 0;
                text-align: center;
                font-family: "Times New Roman", Times, DejaVu Serif, serif;
                font-size: 10pt;
                color: #475569;
                line-height: 1;
            }
        @else
            .page {
                page-break-after: always;
            }
            .page:last-child {
                page-break-after: auto;
            }
            .page-number-badge {
                display: none;
            }
        @endif

        /* Cover Layout */
        .cover {
            text-align: center;
        }
        .cover-title {
            font-size: 16pt;
            font-weight: bold;
            letter-spacing: 0.03em;
            line-height: 2;
            margin: 0 0 12pt 0;
            text-align: center;
        }
        .cover-project {
            font-size: 14pt;
            font-weight: bold;
            text-transform: uppercase;
            line-height: 1.5;
            margin: 8pt 0 24pt 0;
            text-align: center;
        }
        .cover-logo {
            display: block;
            margin: 12pt auto 20pt;
            height: 110px;
            width: auto;
        }
        .cover-team {
            font-size: 12pt;
            font-weight: bold;
            line-height: 1.5;
            margin: 0 0 6pt 0;
            text-align: center;
        }
        .cover-footer {
            margin-top: 48pt;
            font-size: 12pt;
            font-weight: bold;
            line-height: 1.4;
            text-align: center;
        }

        /* Standar Format Penulisan Resmi Fasilkom UNSUB */
        /* Heading 1 (Bab): TNR 16pt, Bold, Before 0, After 12pt, Double, Center */
        h1.chapter {
            font-family: "Times New Roman", Times, DejaVu Serif, serif;
            font-size: 16pt;
            font-weight: bold;
            text-align: center;
            text-transform: uppercase;
            margin: 0 0 12pt 0;
            line-height: 2;
        }
        /* Heading 2 (SubBab): TNR 14pt, Bold, Before 6pt, After 6pt, Double, Left */
        h2 {
            font-family: "Times New Roman", Times, DejaVu Serif, serif;
            font-size: 14pt;
            font-weight: bold;
            text-align: left;
            margin: 6pt 0;
            line-height: 2;
        }
        /* Heading 3 (SubSubBab): TNR 14pt, Bold, Before 6pt, After 6pt, Double, Left */
        h3 {
            font-family: "Times New Roman", Times, DejaVu Serif, serif;
            font-size: 14pt;
            font-weight: bold;
            text-align: left;
            margin: 6pt 0;
            line-height: 2;
        }
        /* Heading 4 (SubSubSubBab): TNR 13pt, Bold, Before 6pt, After 6pt, Double, Left */
        h4 {
            font-family: "Times New Roman", Times, DejaVu Serif, serif;
            font-size: 13pt;
            font-weight: bold;
            text-align: left;
            margin: 6pt 0;
            line-height: 2;
        }
        /* Normal (Paragraf): TNR 12pt, Before 0, After 6pt, Double, Justified */
        p {
            font-family: "Times New Roman", Times, DejaVu Serif, serif;
            font-size: 12pt;
            text-align: justify;
            margin: 0 0 6pt 0;
            line-height: 2;
        }
        /* Normal_bernomor (Paragraf Bernomor / Daftar): TNR 12pt, Before 0, After 6pt, Double, Justified */
        ul, ol {
            margin: 0 0 6pt 0;
            padding-left: 1.25cm;
        }
        li {
            font-family: "Times New Roman", Times, DejaVu Serif, serif;
            font-size: 12pt;
            text-align: justify;
            margin: 0 0 6pt 0;
            line-height: 2;
        }
        /* Kutipan: TNR 12pt, Before 0, After 6pt, Single, Justified, Left Indent 1.25cm */
        blockquote {
            font-family: "Times New Roman", Times, DejaVu Serif, serif;
            font-size: 12pt;
            text-align: justify;
            margin: 0 0 6pt 1.25cm;
            line-height: 1.15;
            border: none;
            padding: 0;
            color: #111827;
            font-style: normal;
        }
        /* Script: Lucida Console 10pt, Before 0, After 0, Single, Left */
        pre {
            font-family: "Lucida Console", "DejaVu Sans Mono", "Courier New", monospace;
            font-size: 10pt;
            line-height: 1.15;
            text-align: left;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            padding: 6pt 8pt;
            margin: 0 0 6pt 0;
            white-space: pre-wrap;
            word-break: break-word;
        }
        pre code {
            font-family: "Lucida Console", "DejaVu Sans Mono", "Courier New", monospace;
            font-size: 10pt;
            line-height: 1.15;
        }
        /* Table_header & Tabel_isi: Arial 9pt */
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 6pt 0 10pt 0;
            font-family: Arial, Helvetica, DejaVu Sans, sans-serif;
            font-size: 9pt;
            line-height: 1.15;
        }
        th {
            font-family: Arial, Helvetica, DejaVu Sans, sans-serif;
            font-size: 9pt;
            font-weight: bold;
            text-align: center;
            vertical-align: middle;
            border: 1px solid #64748b;
            padding: 3pt 6pt;
            line-height: 1.15;
            background: #f1f5f9;
        }
        td {
            font-family: Arial, Helvetica, DejaVu Sans, sans-serif;
            font-size: 9pt;
            text-align: left;
            vertical-align: top;
            border: 1px solid #64748b;
            padding: 2.5pt 6pt;
            line-height: 1.15;
        }
        table.sig-table {
            font-family: "Times New Roman", Times, DejaVu Serif, serif;
            font-size: 12pt;
            margin-top: 12pt;
        }
        table.sig-table td {
            border: none;
            text-align: center;
            font-family: "Times New Roman", Times, DejaVu Serif, serif;
            font-size: 12pt;
            line-height: 1.25;
            padding: 4pt 8pt;
        }
        /* Gambar & Gambar_Judul: TNR 10pt, Before 6pt, After 6pt, Single, Centered */
        img {
            max-width: 100%;
            height: auto;
            display: block;
            margin: 8pt auto;
        }
        figure.image,
        figure.capstone-figure {
            display: block;
            margin: 10pt auto;
            text-align: center;
            page-break-inside: avoid;
        }
        figure.capstone-figure.w-25 { width: 25%; }
        figure.capstone-figure.w-50 { width: 50%; }
        figure.capstone-figure.w-75 { width: 75%; }
        figure.capstone-figure.w-100 { width: 100%; }
        figure.capstone-figure.align-left { margin-left: 0; margin-right: auto; text-align: left; }
        figure.capstone-figure.align-center { margin-left: auto; margin-right: auto; text-align: center; }
        figure.capstone-figure.align-right { margin-left: auto; margin-right: 0; text-align: right; }
        figure.image img,
        figure.capstone-figure img { width: 100%; max-width: 100%; height: auto; display: block; margin: 0 auto 4pt; }
        figure.image figcaption,
        figure.capstone-figure figcaption {
            font-family: "Times New Roman", Times, DejaVu Serif, serif;
            font-size: 10pt;
            font-style: normal;
            color: #111827;
            margin: 6pt 0;
            line-height: 1.15;
            text-align: center;
        }
        /* Daftar Pustaka: TNR 12pt, Single, Left, Special Hanging 1.25cm */
        .daftar-pustaka p,
        .daftar-pustaka li {
            font-family: "Times New Roman", Times, DejaVu Serif, serif;
            font-size: 12pt;
            line-height: 1.15;
            text-align: left;
            margin: 0 0 6pt 0;
            padding-left: 1.25cm;
            text-indent: -1.25cm;
        }
        .daftar-pustaka ul,
        .daftar-pustaka ol {
            list-style: none;
            padding-left: 0;
            margin: 0;
        }
        .text-left { text-align: left !important; }
        .text-center { text-align: center !important; }
        .text-right { text-align: right !important; }
        .text-justify { text-align: justify !important; }
        .font-tnr { font-family: "Times New Roman", Times, DejaVu Serif, serif !important; }
        .font-arial { font-family: Arial, Helvetica, DejaVu Sans, sans-serif !important; }
        .font-mono { font-family: "Lucida Console", "DejaVu Sans Mono", "Courier New", monospace !important; }
        .fs-9 { font-size: 9pt !important; }
        .fs-10 { font-size: 10pt !important; }
        .fs-11 { font-size: 11pt !important; }
        .fs-12 { font-size: 12pt !important; }
        .fs-13 { font-size: 13pt !important; }
        .fs-14 { font-size: 14pt !important; }
        .fs-16 { font-size: 16pt !important; }
        .fs-18 { font-size: 18pt !important; }
        .fs-20 { font-size: 20pt !important; }
        .fs-24 { font-size: 24pt !important; }
        .lh-10 { line-height: 1 !important; }
        .lh-115 { line-height: 1.15 !important; }
        .lh-15 { line-height: 1.5 !important; }
        .lh-20 { line-height: 2 !important; }
        .tc-slate { color: #475569 !important; }
        .tc-red { color: #dc2626 !important; }
        .tc-blue { color: #2563eb !important; }
        .tc-green { color: #15803d !important; }
        .tc-orange { color: #ea580c !important; }
        mark { background: #fef08a; padding: 0 2px; }
        s, del { text-decoration: line-through; }
        sub { font-size: 75%; vertical-align: sub; }
        sup { font-size: 75%; vertical-align: super; }
        hr { border: none; border-top: 1px solid #cbd5e1; margin: 12px 0; }
        .muted { color: #64748b; font-style: italic; }
        .toc-item {
            display: flex;
            justify-content: space-between;
            border-bottom: 1px dotted #94a3b8;
            padding: 3pt 0;
            font-size: 12pt;
            line-height: 1.5;
        }
        .nidn-text {
            font-size: 10pt;
            color: #334155;
            margin-top: 2pt;
        }
        @media print {
            .preview-bar { display: none !important; }
            body { background: #fff !important; }
            .pages-container { padding: 0 !important; }
            .page {
                width: auto !important;
                min-height: auto !important;
                margin: 0 !important;
                padding: 0 !important;
                box-shadow: none !important;
                border: none !important;
                page-break-after: always;
            }
            .page:last-child { page-break-after: auto; }
            .page-number-badge { display: none !important; }
        }
    </style>
</head>
<body>
    @if(!empty($isPrintPreview))
        <div class="preview-bar">
            <div>
                <strong>Live Preview Laporan Capstone</strong> &mdash; {{ $project->team_name }}
                <span style="opacity: 0.7; margin-left: 8px;">(A4 &middot; Margin 4-3-3-3 cm &middot; Standar Fasilkom)</span>
            </div>
            <div>
                <a href="{{ route('capstone.report.index', ['project_id' => $project->id]) }}" class="btn-back">Kembali ke Editor</a>
                <button type="button" onclick="window.print()" class="btn-print">Cetak</button>
                <a href="{{ route('capstone.report.export-pdf', $project) }}" class="btn-pdf">Unduh PDF</a>
                <a href="{{ route('capstone.report.export-word', $project) }}" class="btn-word">Unduh Word</a>
            </div>
        </div>
    @endif

    <div class="pages-container">
        {{-- 1. SAMPUL / COVER --}}
        <section class="page cover">
            @if(($renderedSections['cover']['html'] ?? '') !== '')
                {!! $renderedSections['cover']['html'] !!}
            @else
                <div class="cover-title">LAPORAN CAPSTONE PROJECT</div>
                <div class="cover-project">{{ $project->title }}</div>

                @if(!empty($logoUrl))
                    <img src="{{ $logoUrl }}" alt="Logo Universitas Subang" class="cover-logo">
                @endif

                <div class="cover-team">{{ $project->team_name }}</div>

                @if($project->members->isNotEmpty())
                    <p style="text-align: center; font-weight: bold; margin: 0 0 8pt 0; line-height: 1.5;">Disusun Oleh:</p>
                    <table style="width: 88%; margin: 0 auto;">
                        <thead>
                            <tr>
                                <th style="width: 46%;">Nama Lengkap</th>
                                <th style="width: 24%;">NPM</th>
                                <th style="width: 30%;">Peran</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($project->members as $member)
                                @php
                                    $roleLabel = $memberRoleLabels[(int) $member->student_id]
                                        ?? ($member->member_role === 'leader' ? 'Project Manager' : 'Anggota');
                                @endphp
                                <tr>
                                    <td>{{ $member->student?->name ?? '-' }}</td>
                                    <td style="text-align: center;">{{ $member->student?->identifier ?? '-' }}</td>
                                    <td>{{ $roleLabel }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif

                <div class="cover-footer">
                    PROGRAM STUDI SISTEM INFORMASI<br>
                    FAKULTAS ILMU KOMPUTER<br>
                    UNIVERSITAS SUBANG<br>
                    {{ $project->academicPeriod?->name ?? now()->year }}
                </div>
            @endif
            <div class="page-number-badge">Halaman Sampul</div>
        </section>

        {{-- 2. LEMBAR PENGESAHAN --}}
        @php
            $supervisorUser = $project->supervisor ?? $plottedLecturers->first()?->dosen;
        @endphp
        <section class="page">
            <h1 class="chapter">LEMBAR PENGESAHAN</h1>
            @if(($renderedSections['lembar_pengesahan']['html'] ?? '') !== '')
                {!! $renderedSections['lembar_pengesahan']['html'] !!}
            @else
                <p style="margin-top: 12pt;">
                    Laporan Capstone Project berjudul <strong>&ldquo;{{ $project->title }}&rdquo;</strong> yang disusun oleh
                    <strong>{{ $project->team_name }}</strong> telah diperiksa dan disetujui untuk memenuhi persyaratan akademik pada
                    Program Studi Sistem Informasi, Fakultas Ilmu Komputer, Universitas Subang.
                </p>

                @if($project->supervisor)
                    <p style="margin-top: 6pt; line-height: 1.5;"><strong>Dosen Pembimbing:</strong> {{ $project->supervisor->name }}</p>
                @elseif($plottedLecturers->isNotEmpty())
                    <p style="margin-top: 6pt; line-height: 1.5;"><strong>Tim Dosen Capstone:</strong> {{ $plottedLecturers->pluck('dosen.name')->filter()->implode(', ') }}</p>
                @endif

                <p style="text-align: center; margin-top: 28pt; margin-bottom: 12pt; line-height: 1.15;">
                    Subang, {{ now()->locale('id')->translatedFormat('d F Y') }}
                </p>

                <table class="sig-table">
                    <tr>
                        <td style="width: 50%;">
                            Menyetujui,<br>
                            Dosen Pembimbing<br><br><br><br>
                            <strong><u>{{ $supervisorUser?->name ?? '________________________' }}</u></strong>
                            @if(filled($supervisorUser?->identifier))
                                <div class="nidn-text">NIDN. {{ $supervisorUser->identifier }}</div>
                            @endif
                        </td>
                        <td style="width: 50%;">
                            Mengetahui,<br>
                            Ketua Program Studi<br><br><br><br>
                            <strong><u>{{ $kaprodiUser?->name ?? '________________________' }}</u></strong>
                            @if(filled($kaprodiUser?->identifier))
                                <div class="nidn-text">NIDN. {{ $kaprodiUser->identifier }}</div>
                            @endif
                        </td>
                    </tr>
                </table>
            @endif
            <div class="page-number-badge">ii</div>
        </section>

        {{-- 3. ABSTRAK DAN KATA KUNCI --}}
        @php $abstrak = $renderedSections['abstrak']; @endphp
        <section class="page">
            <h1 class="chapter">ABSTRAK</h1>
            @if($abstrak['html'] !== '')
                {!! $abstrak['html'] !!}
            @else
                <p class="muted">(Bagian abstrak belum diisi oleh tim.)</p>
            @endif
            @if(filled($abstrak['record']?->keywords))
                <p style="margin-top: 12pt; line-height: 1.5;"><strong>Kata Kunci:</strong> <em>{{ $abstrak['record']->keywords }}</em></p>
            @endif
            <div class="page-number-badge">iii</div>
        </section>

        {{-- 4. ABSTRACT AND KEYWORD --}}
        @php $abstractEn = $renderedSections['abstract_en']; @endphp
        <section class="page">
            <h1 class="chapter">ABSTRACT</h1>
            @if($abstractEn['html'] !== '')
                {!! $abstractEn['html'] !!}
            @else
                <p class="muted">(Abstract section has not been filled yet.)</p>
            @endif
            @if(filled($abstractEn['record']?->keywords))
                <p style="margin-top: 12pt; line-height: 1.5;"><strong>Keywords:</strong> <em>{{ $abstractEn['record']->keywords }}</em></p>
            @endif
            <div class="page-number-badge">iv</div>
        </section>

        {{-- 5. DAFTAR ISI --}}
        <section class="page">
            <h1 class="chapter">DAFTAR ISI</h1>
            @if(($renderedSections['daftar_isi']['html'] ?? '') !== '')
                {!! $renderedSections['daftar_isi']['html'] !!}
            @else
                <div class="toc-item"><span>Cover</span><span>i</span></div>
                <div class="toc-item"><span>Lembar Pengesahan</span><span>ii</span></div>
                <div class="toc-item"><span>Abstrak dan Kata Kunci</span><span>iii</span></div>
                <div class="toc-item"><span>Abstract and Keyword</span><span>iv</span></div>
                <div class="toc-item"><span>Daftar Isi</span><span>v</span></div>
                <div class="toc-item"><span>Daftar Gambar</span><span>vi</span></div>
                <div class="toc-item"><span>Daftar Tabel (Jika Ada)</span><span>vii</span></div>
                @foreach($sectionDefs as $sKey => $sMeta)
                    @if(in_array($sKey, array_merge(\App\Models\CapstoneReportSection::AUTO_GENERATED_SECTIONS, ['abstrak', 'abstract_en']), true))
                        @continue
                    @endif
                    <div class="toc-item">
                        <span>{{ $sMeta['title'] }}</span>
                        <span>&bull;</span>
                    </div>
                @endforeach
            @endif
            <div class="page-number-badge">v</div>
        </section>

        {{-- 6. DAFTAR GAMBAR --}}
        <section class="page">
            <h1 class="chapter">DAFTAR GAMBAR</h1>
            @if(($renderedSections['daftar_gambar']['html'] ?? '') !== '')
                {!! $renderedSections['daftar_gambar']['html'] !!}
            @elseif(!empty($figureItems))
                <ol>
                    @foreach($figureItems as $fig)
                        <li style="line-height: 1.5;">[{{ $fig['section'] }}] {{ $fig['label'] }}</li>
                    @endforeach
                </ol>
            @else
                <p class="muted">Tidak ada gambar yang terdeteksi pada isi laporan.</p>
            @endif
            <div class="page-number-badge">vi</div>
        </section>

        {{-- 7. DAFTAR TABEL (JIKA ADA) --}}
        <section class="page">
            <h1 class="chapter">DAFTAR TABEL (JIKA ADA)</h1>
            @if(($renderedSections['daftar_tabel']['html'] ?? '') !== '')
                {!! $renderedSections['daftar_tabel']['html'] !!}
            @elseif(!empty($tableItems))
                <ol>
                    @foreach($tableItems as $tbl)
                        <li style="line-height: 1.5;">[{{ $tbl['section'] }}] {{ $tbl['label'] }}</li>
                    @endforeach
                </ol>
            @else
                <p class="muted">Tidak ada tabel yang terdeteksi pada isi laporan.</p>
            @endif
            <div class="page-number-badge">vii</div>
        </section>

        {{-- BAB I - VII, DAFTAR PUSTAKA, LAMPIRAN --}}
        @foreach($renderedSections as $sKey => $secData)
            @if(in_array($sKey, array_merge(\App\Models\CapstoneReportSection::AUTO_GENERATED_SECTIONS, ['abstrak', 'abstract_en']), true))
                @continue
            @endif
            <section class="page {{ $sKey === 'daftar_pustaka' ? 'daftar-pustaka' : '' }}">
                <h1 class="chapter">{{ $secData['meta']['title'] }}</h1>
                @if($secData['html'] !== '')
                    {!! $secData['html'] !!}
                @else
                    <p class="muted">(Bagian ini belum diisi oleh tim.)</p>
                @endif

                @if($sKey === 'lampiran')
                    @if($project->mentoringLogs->isNotEmpty())
                        <h2 style="margin-top: 14pt;">Lampiran Logbook Bimbingan</h2>
                        <table>
                            <thead>
                                <tr>
                                    <th style="width: 15%;">Tanggal</th>
                                    <th style="width: 25%;">Topik</th>
                                    <th style="width: 42%;">Catatan Hasil Bimbingan</th>
                                    <th style="width: 18%;">Pencatat</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($project->mentoringLogs->sortBy('session_date') as $log)
                                    <tr>
                                        <td style="text-align: center;">{{ $log->session_date?->format('d/m/Y') ?? '-' }}</td>
                                        <td>{{ $log->topic }}</td>
                                        <td>{{ $log->progress_notes }}</td>
                                        <td>{{ $log->submitter?->name ?? '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif

                    @if($project->milestones->isNotEmpty())
                        <h2 style="margin-top: 14pt;">Lampiran Rekap Milestone Project (Gantt Chart)</h2>
                        <table>
                            <thead>
                                <tr>
                                    <th style="width: 38%;">Tugas / Deliverable</th>
                                    <th style="width: 22%;">PIC</th>
                                    <th style="width: 26%;">Jadwal</th>
                                    <th style="width: 14%;">Progres</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($project->milestones as $ms)
                                    <tr>
                                        <td>{{ $ms->title }}</td>
                                        <td>{{ $ms->pic?->name ?? '-' }}</td>
                                        <td style="text-align: center;">{{ $ms->start_date?->format('d/m/Y') ?? '-' }} &ndash; {{ $ms->end_date?->format('d/m/Y') ?? '-' }}</td>
                                        <td style="text-align: center;">{{ $ms->progress }}%</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                @endif
                <div class="page-number-badge">{{ $secData['meta']['code'] }}</div>
            </section>
        @endforeach
    </div>
</body>
</html>
