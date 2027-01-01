<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Capstone Project - {{ $project->team_name }}</title>
    <style>
        @page { margin: 2.2cm 2cm 2.2cm 2.5cm; }
        body {
            font-family: "Times New Roman", Times, DejaVu Serif, serif;
            font-size: 11pt;
            line-height: 1.55;
            color: #111827;
            margin: 0;
            padding: {{ !empty($isPrintPreview) ? '0' : '0' }};
            background: {{ !empty($isPrintPreview) ? '#f1f5f9' : '#ffffff' }};
        }
        .preview-bar {
            background: #0f172a;
            color: #f8fafc;
            padding: 12px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-family: Arial, sans-serif;
            font-size: 12px;
            position: sticky;
            top: 0;
            z-index: 50;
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
        .sheet {
            background: #fff;
            {{ !empty($isPrintPreview) ? 'max-width: 210mm; margin: 20px auto; padding: 20mm 18mm; box-shadow: 0 4px 20px rgba(0,0,0,0.08);' : '' }}
        }
        .page-break { page-break-after: always; }
        .cover { text-align: center; padding-top: 2.5cm; }
        .cover-title { font-size: 15pt; font-weight: bold; letter-spacing: 0.04em; margin-bottom: 18px; }
        .cover-project { font-size: 13.5pt; font-weight: bold; text-transform: uppercase; margin: 20px 0 36px; line-height: 1.4; }
        .cover-team { font-size: 12pt; font-weight: bold; margin-bottom: 16px; }
        .cover-footer { margin-top: 4cm; font-size: 12pt; font-weight: bold; line-height: 1.6; }
        h1.chapter { font-size: 13pt; font-weight: bold; text-align: center; text-transform: uppercase; margin: 0 0 18px; line-height: 1.35; }
        h2 { font-size: 12pt; font-weight: bold; margin: 14px 0 6px; }
        h3 { font-size: 11pt; font-weight: bold; margin: 12px 0 5px; }
        h4 { font-size: 10.5pt; font-weight: bold; margin: 10px 0 4px; }
        p { text-align: justify; margin: 6px 0; }
        ul, ol { margin: 6px 0; padding-left: 22px; }
        li { margin: 3px 0; text-align: justify; }
        table { width: 100%; border-collapse: collapse; margin: 12px 0; font-size: 9.5pt; }
        th, td { border: 1px solid #64748b; padding: 6px 8px; text-align: left; vertical-align: top; }
        th { background: #f1f5f9; font-weight: bold; }
        table.sig-table, table.sig-table td { border: none; text-align: center; }
        pre { background: #f8fafc; border: 1px solid #cbd5e1; padding: 8px 10px; font-family: "Courier New", monospace; font-size: 8.5pt; white-space: pre-wrap; word-break: break-word; }
        img { max-width: 100%; height: auto; display: block; margin: 10px auto; }
        figure.capstone-figure { display: block; margin: 12px auto; text-align: center; page-break-inside: avoid; }
        figure.capstone-figure.w-25 { width: 25%; }
        figure.capstone-figure.w-50 { width: 50%; }
        figure.capstone-figure.w-75 { width: 75%; }
        figure.capstone-figure.w-100 { width: 100%; }
        figure.capstone-figure.align-left { margin-left: 0; margin-right: auto; text-align: left; }
        figure.capstone-figure.align-center { margin-left: auto; margin-right: auto; text-align: center; }
        figure.capstone-figure.align-right { margin-left: auto; margin-right: 0; text-align: right; }
        figure.capstone-figure img { width: 100%; max-width: 100%; height: auto; display: block; margin: 0 auto 4px; }
        figure.capstone-figure figcaption { font-size: 9.5pt; font-style: italic; color: #334155; margin-top: 4px; }
        .text-left { text-align: left !important; }
        .text-center { text-align: center !important; }
        .text-right { text-align: right !important; }
        .text-justify { text-align: justify !important; }
        mark { background: #fef08a; padding: 0 2px; }
        s, del { text-decoration: line-through; }
        sub { font-size: 75%; vertical-align: sub; }
        sup { font-size: 75%; vertical-align: super; }
        hr { border: none; border-top: 1px solid #cbd5e1; margin: 12px 0; }
        blockquote { border-left: 3px solid #64748b; padding-left: 10px; color: #334155; font-style: italic; margin: 8px 0; }
        .muted { color: #64748b; font-style: italic; }
        .toc-item { display: flex; justify-content: space-between; border-bottom: 1px dotted #cbd5e1; padding: 4px 0; font-size: 10.5pt; }
        @media print {
            .preview-bar { display: none; }
            body { background: #fff; }
            .sheet { margin: 0; padding: 0; box-shadow: none; max-width: none; }
        }
    </style>
</head>
<body>
    @if(!empty($isPrintPreview))
        <div class="preview-bar">
            <div>
                <strong>Live Preview Laporan Capstone</strong> &mdash; {{ $project->team_name }}
            </div>
            <div>
                <a href="{{ route('capstone.report.index', ['project_id' => $project->id]) }}" class="btn-back">Kembali ke Editor</a>
                <button type="button" onclick="window.print()" class="btn-print">Cetak</button>
                <a href="{{ route('capstone.report.export-pdf', $project) }}" class="btn-pdf">Unduh PDF</a>
                <a href="{{ route('capstone.report.export-word', $project) }}" class="btn-word">Unduh Word</a>
            </div>
        </div>
    @endif

    <div class="sheet">
        {{-- 1. SAMPUL --}}
        <div class="cover page-break">
            <div class="cover-title">LAPORAN CAPSTONE PROJECT</div>
            <div class="cover-project">{{ $project->title }}</div>
            <div class="cover-team">{{ $project->team_name }}</div>

            @if($project->members->isNotEmpty())
                <p style="text-align: center; font-weight: bold; margin-bottom: 10px;">Disusun Oleh:</p>
                <table style="width: 82%; margin: 0 auto;">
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
                                <td>{{ $member->student?->identifier ?? '-' }}</td>
                                <td>{{ $roleLabel }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            <div class="cover-footer">
                PROGRAM STUDI SISTEM INFORMASI<br>
                UNIVERSITAS SUBANG<br>
                {{ $project->academicPeriod?->name ?? now()->year }}
            </div>
        </div>

        {{-- 2. LEMBAR PENGESAHAN --}}
        <div class="page-break">
            <h1 class="chapter">LEMBAR PENGESAHAN</h1>
            <p style="margin-top: 24px;">
                Laporan Capstone Project berjudul <strong>&ldquo;{{ $project->title }}&rdquo;</strong> yang disusun oleh
                <strong>{{ $project->team_name }}</strong> telah diperiksa dan disetujui untuk memenuhi persyaratan akademik pada
                Program Studi Sistem Informasi, Universitas Subang.
            </p>

            @if($project->supervisor)
                <p style="margin-top: 14px;"><strong>Dosen Pembimbing:</strong> {{ $project->supervisor->name }}</p>
            @elseif($plottedLecturers->isNotEmpty())
                <p style="margin-top: 14px;"><strong>Tim Dosen Capstone:</strong> {{ $plottedLecturers->pluck('dosen.name')->filter()->implode(', ') }}</p>
            @endif

            <table class="sig-table" style="margin-top: 48px;">
                <tr>
                    <td style="width: 50%;">
                        Menyetujui,<br>
                        Dosen Pembimbing<br><br><br><br>
                        <strong><u>{{ $project->supervisor?->name ?? ($plottedLecturers->first()?->dosen?->name ?? '________________________') }}</u></strong>
                    </td>
                    <td style="width: 50%;">
                        Mengetahui,<br>
                        Ketua Program Studi<br><br><br><br>
                        <strong><u>{{ $kaprodiUser?->name ?? '________________________' }}</u></strong>
                    </td>
                </tr>
            </table>

            <p style="text-align: center; margin-top: 48px; font-size: 10pt;">
                Subang, {{ now()->locale('id')->translatedFormat('d F Y') }}
            </p>
        </div>

        {{-- 3. ABSTRAK DAN KATA KUNCI --}}
        @php $abstrak = $renderedSections['abstrak']; @endphp
        <div class="page-break">
            <h1 class="chapter">ABSTRAK</h1>
            @if($abstrak['html'] !== '')
                {!! $abstrak['html'] !!}
            @else
                <p class="muted">(Bagian abstrak belum diisi oleh tim.)</p>
            @endif
            @if(filled($abstrak['record']?->keywords))
                <p style="margin-top: 16px;"><strong>Kata Kunci:</strong> <em>{{ $abstrak['record']->keywords }}</em></p>
            @endif
        </div>

        {{-- 4. ABSTRACT AND KEYWORD --}}
        @php $abstractEn = $renderedSections['abstract_en']; @endphp
        <div class="page-break">
            <h1 class="chapter">ABSTRACT</h1>
            @if($abstractEn['html'] !== '')
                {!! $abstractEn['html'] !!}
            @else
                <p class="muted">(Abstract section has not been filled yet.)</p>
            @endif
            @if(filled($abstractEn['record']?->keywords))
                <p style="margin-top: 16px;"><strong>Keywords:</strong> <em>{{ $abstractEn['record']->keywords }}</em></p>
            @endif
        </div>

        {{-- 5. DAFTAR ISI --}}
        <div class="page-break">
            <h1 class="chapter">DAFTAR ISI</h1>
            <div class="toc-item"><span>Cover</span><span>i</span></div>
            <div class="toc-item"><span>Lembar Pengesahan</span><span>ii</span></div>
            <div class="toc-item"><span>Abstrak dan Kata Kunci</span><span>iii</span></div>
            <div class="toc-item"><span>Abstract and Keyword</span><span>iv</span></div>
            <div class="toc-item"><span>Daftar Isi</span><span>v</span></div>
            <div class="toc-item"><span>Daftar Gambar</span><span>vi</span></div>
            <div class="toc-item"><span>Daftar Tabel (Jika Ada)</span><span>vii</span></div>
            @foreach($sectionDefs as $sKey => $sMeta)
                @if(in_array($sKey, ['abstrak', 'abstract_en'], true))
                    @continue
                @endif
                <div class="toc-item">
                    <span>{{ $sMeta['title'] }}</span>
                    <span>&bull;</span>
                </div>
            @endforeach
        </div>

        {{-- 6. DAFTAR GAMBAR --}}
        <div class="page-break">
            <h1 class="chapter">DAFTAR GAMBAR</h1>
            @if(!empty($figureItems))
                <ol>
                    @foreach($figureItems as $fig)
                        <li>[{{ $fig['section'] }}] {{ $fig['label'] }}</li>
                    @endforeach
                </ol>
            @else
                <p class="muted">Tidak ada gambar yang terdeteksi pada isi laporan.</p>
            @endif
        </div>

        {{-- 7. DAFTAR TABEL (JIKA ADA) --}}
        <div class="page-break">
            <h1 class="chapter">DAFTAR TABEL (JIKA ADA)</h1>
            @if(!empty($tableItems))
                <ol>
                    @foreach($tableItems as $tbl)
                        <li>[{{ $tbl['section'] }}] {{ $tbl['label'] }}</li>
                    @endforeach
                </ol>
            @else
                <p class="muted">Tidak ada tabel yang terdeteksi pada isi laporan.</p>
            @endif
        </div>

        {{-- BAB I - VII, DAFTAR PUSTAKA, LAMPIRAN --}}
        @foreach($renderedSections as $sKey => $secData)
            @if(in_array($sKey, ['abstrak', 'abstract_en'], true))
                @continue
            @endif
            <div class="{{ $loop->last ? '' : 'page-break' }}">
                <h1 class="chapter">{{ $secData['meta']['title'] }}</h1>
                @if($secData['html'] !== '')
                    {!! $secData['html'] !!}
                @else
                    <p class="muted">(Bagian ini belum diisi oleh tim.)</p>
                @endif

                @if($sKey === 'lampiran')
                    @if($project->mentoringLogs->isNotEmpty())
                        <h2 style="margin-top: 20px;">Lampiran Logbook Bimbingan</h2>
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
                                        <td>{{ $log->session_date?->format('d/m/Y') ?? '-' }}</td>
                                        <td>{{ $log->topic }}</td>
                                        <td>{{ $log->progress_notes }}</td>
                                        <td>{{ $log->submitter?->name ?? '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif

                    @if($project->milestones->isNotEmpty())
                        <h2 style="margin-top: 20px;">Lampiran Rekap Milestone Project (Gantt Chart)</h2>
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
                                        <td>{{ $ms->start_date?->format('d/m/Y') ?? '-' }} &ndash; {{ $ms->end_date?->format('d/m/Y') ?? '-' }}</td>
                                        <td>{{ $ms->progress }}%</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                @endif
            </div>
        @endforeach
    </div>
</body>
</html>
