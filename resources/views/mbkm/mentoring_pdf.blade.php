<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kartu Bimbingan MBKM - {{ $registration->student?->identifier }}</title>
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
        table.meta td.label { width: 145px; font-weight: bold; color: #334155; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.data tr { page-break-inside: avoid; }
        table.data th, table.data td { border: 1px solid #334155; padding: 6px 7px; vertical-align: top; font-size: 9px; }
        table.data th { background: #f1f5f9; font-size: 8.5px; text-transform: uppercase; text-align: center; }
        .text-center { text-align: center; }
        .sign-grid { width: 100%; margin-top: 26px; page-break-inside: avoid; }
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

    <div class="doc-title">Kartu Bimbingan Kegiatan MBKM / Praktik Kerja</div>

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
            <td>: {{ $registration->partner_name }}</td>
        </tr>
        <tr>
            <td class="label">Periode Akademik</td>
            <td>: {{ $registration->academicPeriod?->name ?? '-' }}</td>
            <td class="label">Pembimbing 1</td>
            <td>: {{ $registration->supervisor?->name ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Judul Kegiatan</td>
            <td>: {{ $registration->activity_title }}</td>
            <td class="label">Pembimbing 2</td>
            <td>: {{ $registration->second_supervisor_name }}</td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width: 24px;">No</th>
                <th style="width: 68px;">Tanggal</th>
                <th style="width: 95px;">Pembimbing</th>
                <th>Topik &amp; Catatan Bimbingan</th>
                <th>Arahan Pembimbing</th>
                <th style="width: 68px;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($registration->mentoringSessions as $idx => $ms)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="text-center">
                        {{ $ms->session_date?->format('d/m/Y') ?? '-' }}
                        @if($ms->session_time)
                            <br><span style="font-size: 8px; color: #475569;">{{ $ms->session_time }} WIB</span>
                        @endif
                    </td>
                    <td>
                        {{ $ms->supervisor?->name ?? '-' }}<br>
                        <span style="font-size: 8px; color: #475569;">({{ $ms->supervisor_slot === 'pembimbing_2' ? 'Pembimbing 2' : 'Pembimbing 1' }})</span>
                    </td>
                    <td>
                        <strong>{{ $ms->topic }}</strong>
                        @if($ms->location_or_link)
                            <span style="font-size: 8px; color: #475569;">&middot; {{ $ms->location_or_link }}</span>
                        @endif
                        <br>
                        {{ $ms->student_notes ?: '-' }}
                    </td>
                    <td>{{ $ms->supervisor_feedback ?: '-' }}</td>
                    <td class="text-center">{{ \App\Models\MbkmMentoringSession::STATUSES[$ms->status] ?? $ms->status }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center">Belum ada catatan bimbingan MBKM.</td>
                </tr>
            @endforelse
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
                Mengetahui,<br>Pembimbing 1 (Dosen Prodi)
                <div class="sign-space"></div>
                <strong>{{ $registration->supervisor?->name ?? '________________________' }}</strong>
            </td>
            <td>
                Subang, {{ now()->locale('id')->translatedFormat('d F Y') }}<br>Pembimbing 2 (Dosen / Mitra)
                <div class="sign-space"></div>
                <strong>{{ $registration->second_supervisor_name !== '-' ? $registration->second_supervisor_name : '________________________' }}</strong>
            </td>
        </tr>
    </table>
</body>
</html>
