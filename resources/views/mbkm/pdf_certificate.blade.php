<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Sertifikat MBKM - {{ $registration->student?->identifier ?? 'Mahasiswa' }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 12mm 14mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: 'DejaVu Sans', sans-serif;
            color: #0f172a;
            font-size: 11px;
            line-height: 1.45;
            background: #ffffff;
        }

        .cert-outer {
            background: #fffdf8;
            border: 4px solid #1e3a5f;
            padding: 6px;
        }

        .cert-inner {
            height: 165mm;
            border: 1.5px solid #c59b27;
            padding: 14px 28px 14px;
            position: relative;
        }

        .text-center {
            text-align: center;
        }

        .uni-name {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 2.2px;
            color: #1e3a5f;
            text-transform: uppercase;
            margin-top: 4px;
        }

        .fak-name {
            font-size: 9.5px;
            font-weight: 600;
            letter-spacing: 1.2px;
            color: #475569;
            text-transform: uppercase;
        }

        .cert-title {
            font-family: 'DejaVu Serif', Georgia, serif;
            font-size: 30px;
            font-weight: 700;
            letter-spacing: 5px;
            color: #1e3a5f;
            margin-top: 4px;
        }

        .cert-number {
            font-size: 10.5px;
            font-weight: 700;
            color: #92400e;
            letter-spacing: 0.4px;
            margin-top: 2px;
        }

        .gold-line {
            width: 140px;
            height: 2px;
            background: #c59b27;
            margin: 6px auto 10px;
        }

        .intro-text {
            font-size: 11px;
            color: #475569;
        }

        .student-name {
            font-family: 'DejaVu Serif', Georgia, serif;
            font-size: 25px;
            font-weight: 700;
            color: #0f172a;
            margin-top: 3px;
        }

        .student-npm {
            font-size: 11px;
            font-weight: 600;
            color: #475569;
            margin-top: 2px;
            margin-bottom: 10px;
        }

        .cert-desc {
            font-size: 11.2px;
            color: #1e293b;
            line-height: 1.55;
            width: 88%;
            margin: 0 auto;
        }

        .sign-date {
            text-align: center;
            font-size: 10px;
            color: #334155;
            margin-top: 12px;
            margin-bottom: 2px;
        }

        .footer-table {
            width: 78%;
            border-collapse: collapse;
            margin: 0 auto;
        }

        .footer-table td {
            vertical-align: top;
        }

        .verify-bar {
            position: absolute;
            left: 28px;
            right: 28px;
            bottom: 12px;
            padding-top: 8px;
            border-top: 1px solid #e5dcc5;
            text-align: left;
        }

        .qr-wrap {
            border: 1px solid #cbd5e1;
            background: #ffffff;
            padding: 3px;
            display: inline-block;
            border-radius: 4px;
        }

        .qr-meta {
            font-size: 8.5px;
            color: #475569;
            line-height: 1.35;
            padding-left: 8px;
        }

        .sign-box {
            text-align: center;
            font-size: 10px;
            color: #334155;
        }

        .sign-space {
            height: 44px;
        }

        .sign-space-kaprodi {
            display: block;
            position: relative;
            width: 220px;
            height: 100px;
            margin: 0 auto;
            text-align: center;
        }

        .stamp-img {
            position: absolute;
            left: 10px;
            top: 6px;
            width: 86px;
            height: auto;
            opacity: 0.85;
            z-index: 10;
        }

        .signer-img {
            position: absolute;
            left: 48px;
            top: -6px;
            height: 116px;
            width: auto;
            z-index: 5;
        }

        .sign-name {
            font-weight: 700;
            color: #0f172a;
            border-top: 1px solid #94a3b8;
            padding-top: 3px;
            display: inline-block;
            min-width: 185px;
        }

        .sign-id {
            font-size: 9px;
            color: #64748b;
            margin-top: 1px;
        }

        /* ===== PAGE 2: LAMPIRAN KONVERSI SKS ===== */
        .page-break {
            page-break-before: always;
        }

        .p2-header {
            width: 100%;
            border-bottom: 2px solid #1e3a5f;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }

        .p2-title {
            font-size: 14px;
            font-weight: 700;
            color: #1e3a5f;
            text-transform: uppercase;
        }

        .p2-sub {
            font-size: 10px;
            color: #475569;
        }

        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
        }

        .meta-table td {
            padding: 7px 10px;
            border-right: 1px solid #e2e8f0;
            vertical-align: top;
        }

        .meta-table td:last-child {
            border-right: none;
        }

        .meta-lbl {
            font-size: 8.5px;
            text-transform: uppercase;
            color: #64748b;
            font-weight: 700;
            display: block;
        }

        .meta-val {
            font-size: 10.5px;
            font-weight: 700;
            color: #0f172a;
        }

        .conv-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }

        .conv-table th {
            background: #1e3a5f;
            color: #ffffff;
            padding: 7px 9px;
            font-size: 9.5px;
            text-transform: uppercase;
            text-align: left;
            border: 1px solid #1e3a5f;
        }

        .conv-table td {
            padding: 6px 9px;
            border: 1px solid #cbd5e1;
            font-size: 10px;
            color: #1e293b;
        }

        .conv-table tfoot td {
            background: #f1f5f9;
            font-weight: 700;
            color: #0f172a;
        }

        .p2-footer {
            width: 100%;
            margin-top: 10px;
        }
    </style>
</head>

<body>
    @php
        $studentName = $registration->student?->name ?? 'Mahasiswa';
        $studentNpm = $registration->student?->identifier ?? '-';
        $studyProgram = $registration->student?->study_program ?? 'S1 Sistem Informasi';
        $startStr = $registration->start_date ? $registration->start_date->locale('id')->translatedFormat('d F Y') : '-';
        $endStr = $registration->end_date ? $registration->end_date->locale('id')->translatedFormat('d F Y') : '-';
        $partnerName = $registration->partner?->name ?? $registration->partner_name ?? '-';
        $activityTitle = $registration->activity_title ?? '-';
        $programType = (string) $registration->program_type;
        $programLabel = $registration->program_label;
        $hoursFormatted = number_format((float) $totalHours, 1, ',', '.');
        $scoreText = $registration->final_score !== null
            ? number_format((float) $registration->final_score, 1, ',', '.') . ($registration->final_grade ? ' / ' . $registration->final_grade : '')
            : null;
    @endphp

    <!-- HALAMAN 1: SERTIFIKAT -->
    <div class="cert-outer">
        <div class="cert-inner">
            <div class="text-center">
                @if(!empty($logoBase64))
                    <img src="data:image/png;base64,{{ $logoBase64 }}" alt="Logo Universitas Subang"
                        style="height: 44px; width: auto; margin: 0 auto;">
                @endif
                <div class="uni-name">Universitas Subang</div>
                <div class="fak-name">Fakultas Ilmu Komputer &middot; Program Studi S1 Sistem Informasi</div>
                <div class="cert-title">SERTIFIKAT</div>
                <div class="cert-number">Nomor: {{ $certificateNumber }}</div>
                <div class="gold-line"></div>
            </div>

            <div class="text-center">
                <div class="intro-text">Diberikan kepada:</div>
                <div class="student-name">{{ $studentName }}</div>

                <div class="cert-desc">
                    @if($programType === 'magang')
                        Telah menyelesaikan program <strong>Merdeka Belajar Kampus Merdeka (MBKM) &mdash;
                            {{ $programLabel }}</strong>
                        di <strong>{{ $partnerName }}</strong>
                    @elseif($programType === 'proyek_independen')
                        Telah menyelesaikan program <strong>Merdeka Belajar Kampus Merdeka (MBKM) &mdash;
                            {{ $programLabel }}</strong>
                        melalui pengembangan proyek <strong>{{ $activityTitle }}</strong>
                        @if($partnerName !== '-' && $partnerName !== '')
                            yang bekerja sama dengan <strong>{{ $partnerName }}</strong>
                        @endif
                    @elseif($programType === 'studi_independen')
                        Telah menyelesaikan program <strong>Merdeka Belajar Kampus Merdeka (MBKM) &mdash;
                            {{ $programLabel }}</strong>
                        dengan Learning Path <strong>&ldquo;{{ $activityTitle }}&rdquo;</strong>
                        bersama mitra penyelenggara <strong>{{ $partnerName }}</strong>
                    @elseif(in_array($programType, ['kewirausahaan', 'wirausaha'], true))
                        Telah menyelesaikan program <strong>Merdeka Belajar Kampus Merdeka (MBKM) &mdash;
                            {{ $programLabel }}</strong>
                        dengan pengembangan rintisan usaha <strong>&ldquo;{{ $activityTitle }}&rdquo;</strong>
                        @if($partnerName !== '-' && $partnerName !== '')
                            (Mitra/Inkubator: <strong>{{ $partnerName }}</strong>)
                        @endif
                    @else
                        Telah menyelesaikan program <strong>Merdeka Belajar Kampus Merdeka (MBKM) &mdash;
                            {{ $programLabel }}</strong>
                        dengan kegiatan <strong>&ldquo;{{ $activityTitle }}&rdquo;</strong>
                        di <strong>{{ $partnerName }}</strong>
                    @endif
                    pada periode <strong>{{ $startStr }} s.d. {{ $endStr }}</strong>
                    @if($programType === 'magang')
                        dengan total {{ $hoursFormatted }} jam kegiatan
                    @else
                        ({{ $hoursFormatted }} jam kegiatan)
                    @endif
                    @if($scoreText)
                        dengan predikat <strong>{{ $predicate }} ({{ $scoreText }})</strong>
                    @endif
                    @if($totalSks > 0)
                        serta memperoleh pengakuan konversi sebanyak <strong>{{ $totalSks }} SKS</strong>.
                    @else
                        .
                    @endif
                </div>
            </div>

            <div class="sign-date">Subang, {{ now()->locale('id')->translatedFormat('d F Y') }}</div>
            <table class="footer-table">
                <tr>
                    @if($showMitraSignatory ?? true)
                        <td class="sign-box" style="width: 50%;">
                            <div>Ketua Program Studi Sistem Informasi</div>
                            <div class="sign-space-kaprodi">
                                @if(!empty($stampBase64))
                                    <img src="data:image/png;base64,{{ $stampBase64 }}" class="stamp-img" alt="Cap Fakultas">
                                @endif
                                @if(!empty($kaprodiSignature))
                                    <img src="{{ $kaprodiSignature }}" class="signer-img" alt="Tanda Tangan Kaprodi">
                                @endif
                            </div>
                            <div><div class="sign-name">{{ $kaprodiName }}</div></div>
                        </td>
                        <td class="sign-box" style="width: 50%;">
                            <div>Mitra MBKM</div>
                            <div class="sign-space" style="height: 100px;"></div>
                            <div class="sign-name">{{ $mitraSignatoryName }}</div>
                        </td>
                    @else
                        <td class="sign-box" style="width: 100%;">
                            <div>Ketua Program Studi Sistem Informasi</div>
                            <div class="sign-space-kaprodi">
                                @if(!empty($stampBase64))
                                    <img src="data:image/png;base64,{{ $stampBase64 }}" class="stamp-img" alt="Cap Fakultas">
                                @endif
                                @if(!empty($kaprodiSignature))
                                    <img src="{{ $kaprodiSignature }}" class="signer-img" alt="Tanda Tangan Kaprodi">
                                @endif
                            </div>
                            <div><div class="sign-name">{{ $kaprodiName }}</div></div>
                        </td>
                    @endif
                </tr>
            </table>
            <div class="verify-bar">
                <table style="border-collapse: collapse;">
                    <tr>
                        <td style="vertical-align: middle;">
                            <div class="qr-wrap">
                                @if(!empty($qrBase64))
                                    <img src="{{ $qrBase64 }}" alt="QR Verifikasi"
                                        style="width: 42px; height: 42px; display: block;">
                                @endif
                            </div>
                        </td>
                        <td class="qr-meta" style="vertical-align: middle; text-align: left;">
                            <strong>Verifikasi Keaslian Sertifikat</strong> &middot; Kode: <strong>{{ $certificateToken }}</strong><br>
                            Scan QR atau kunjungi: <span style="color: #1e3a5f;">{{ $verifyUrl }}</span>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
    </div>

    <!-- HALAMAN 2: LAMPIRAN CAPAIAN & KONVERSI SKS -->
    <div class="page-break">
        <table class="p2-header">
            <tr>
                <td>
                    <div class="p2-title">Lampiran Konversi SKS MBKM</div>
                    <div class="p2-sub">Fakultas Ilmu Komputer &middot; Program Studi S1 Sistem Informasi &middot;
                        Universitas Subang</div>
                </td>
                <td style="text-align: right; font-size: 9.5px; color: #475569;">
                    No. Sertifikat: <strong>{{ $certificateNumber }}</strong><br>
                    Periode Akademik: <strong>{{ $registration->academicPeriod?->name ?? '-' }}</strong>
                </td>
            </tr>
        </table>

        <table class="meta-table">
            <tr>
                <td style="width: 28%;">
                    <span class="meta-lbl">Nama Mahasiswa</span>
                    <span class="meta-val">{{ $studentName }} ({{ $studentNpm }})</span>
                </td>
                <td style="width: 24%;">
                    <span class="meta-lbl">Program BKP</span>
                    <span class="meta-val">{{ $programLabel }}</span>
                </td>
                <td style="width: 28%;">
                    <span class="meta-lbl">Mitra / Instansi</span>
                    <span class="meta-val">{{ $partnerName }}</span>
                </td>
                <td style="width: 20%;">
                    <span class="meta-lbl">Kehadiran &amp; Durasi</span>
                    <span class="meta-val">{{ $totalPresentDays }} Hari &middot; {{ $hoursFormatted }} Jam</span>
                </td>
            </tr>
        </table>

        <table class="conv-table">
            <thead>
                <tr>
                    <th style="width: 34px; text-align: center;">No</th>
                    <th style="width: 110px;">Kode MK</th>
                    <th>Nama Mata Kuliah Konversi</th>
                    <th style="width: 60px; text-align: center;">SKS</th>
                    <th style="width: 90px; text-align: center;">Nilai Angka</th>
                    <th style="width: 80px; text-align: center;">Huruf</th>
                </tr>
            </thead>
            <tbody>
                @forelse($registration->conversions as $idx => $conv)
                    <tr>
                        <td style="text-align: center;">{{ $idx + 1 }}</td>
                        <td>{{ $conv->course_code }}</td>
                        <td>{{ $conv->course_name }}</td>
                        <td style="text-align: center;">{{ (int) $conv->sks }}</td>
                        <td style="text-align: center;">
                            {{ $conv->numeric_score !== null ? number_format((float) $conv->numeric_score, 1, ',', '.') : '-' }}
                        </td>
                        <td style="text-align: center; font-weight: 700;">{{ $conv->grade_letter ?: '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align: center; color: #64748b; padding: 14px;">
                            Belum ada daftar mata kuliah konversi SKS yang ditetapkan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3" style="text-align: right;">Total SKS Konversi Diakui / Nilai Akhir Program</td>
                    <td style="text-align: center;">{{ $totalSks }} SKS</td>
                    <td style="text-align: center;">
                        {{ $registration->final_score !== null ? number_format((float) $registration->final_score, 1, ',', '.') : '-' }}
                    </td>
                    <td style="text-align: center;">{{ $registration->final_grade ?: '-' }}</td>
                </tr>
            </tfoot>
        </table>

    </div>
</body>

</html>