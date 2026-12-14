<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Lembar Konversi SKS MBKM - {{ $registration->student?->identifier }}</title>
    <style>
        @page { margin: 15mm 18mm 18mm 18mm; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #1e293b; line-height: 1.45; }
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
        table.meta td { padding: 3px 6px; vertical-align: top; }
        table.meta td.label { width: 170px; font-weight: bold; color: #334155; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.data th, table.data td { border: 1px solid #cbd5e1; padding: 6px 8px; }
        table.data th { background: #f1f5f9; font-size: 10px; text-transform: uppercase; text-align: left; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .sign-grid { width: 100%; margin-top: 32px; }
        .sign-grid td { width: 50%; text-align: center; vertical-align: top; }
        .sign-space { height: 55px; }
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

    <div class="doc-title">Lembar Penilaian &amp; Konversi SKS MBKM / Praktik Kerja</div>

    <table class="meta">
        <tr><td class="label">Nama Mahasiswa</td><td>: {{ $registration->student?->name ?? '-' }}</td></tr>
        <tr><td class="label">NPM / Program Studi</td><td>: {{ $registration->student?->identifier ?? '-' }} / {{ $registration->student?->study_program ?? '-' }}</td></tr>
        <tr><td class="label">Periode Akademik</td><td>: {{ $registration->academicPeriod?->name ?? '-' }}</td></tr>
        <tr><td class="label">Program BKP</td><td>: {{ $registration->program_label }}</td></tr>
        <tr><td class="label">Judul / Posisi Kegiatan</td><td>: {{ $registration->activity_title }}</td></tr>
        <tr><td class="label">Instansi / Mitra</td><td>: {{ $registration->partner_name }} {{ $registration->partner_location ? '(' . $registration->partner_location . ')' : '' }}</td></tr>
        <tr><td class="label">Pembimbing 1 (Dosen Prodi)</td><td>: {{ $registration->supervisor?->name ?? '-' }}</td></tr>
        <tr><td class="label">Pembimbing 2 (Dosen/Mitra)</td><td>: {{ $registration->second_supervisor_name }}</td></tr>
        <tr><td class="label">Nilai Akhir</td><td>: {{ $registration->final_score !== null ? number_format($registration->final_score, 2) . ' (' . $registration->final_grade . ')' : '-' }}</td></tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th class="text-center" style="width: 30px;">No</th>
                <th style="width: 90px;">Kode MK</th>
                <th>Nama Mata Kuliah Konversi</th>
                <th class="text-center" style="width: 50px;">SKS</th>
                <th class="text-center" style="width: 70px;">Nilai Angka</th>
                <th class="text-center" style="width: 60px;">Huruf</th>
            </tr>
        </thead>
        <tbody>
            @forelse($registration->conversions as $idx => $conv)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td>{{ $conv->course_code }}</td>
                    <td>{{ $conv->course_name }}</td>
                    <td class="text-center">{{ $conv->sks }}</td>
                    <td class="text-center">{{ $conv->numeric_score !== null ? number_format($conv->numeric_score, 2) : '-' }}</td>
                    <td class="text-center"><strong>{{ $conv->grade_letter ?? '-' }}</strong></td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center">Belum ada daftar mata kuliah konversi SKS.</td>
                </tr>
            @endforelse
            <tr>
                <td colspan="3" class="text-right"><strong>Total SKS Diakui</strong></td>
                <td class="text-center"><strong>{{ $totalSks }}</strong></td>
                <td colspan="2"></td>
            </tr>
        </tbody>
    </table>

    <table class="sign-grid">
        <tr>
            <td>
                Mengetahui,<br>Pembimbing 1 (Dosen Prodi)
                <div class="sign-space"></div>
                <strong>{{ $registration->supervisor?->name ?? '________________________' }}</strong>
            </td>
            <td>
                Subang, {{ now()->locale('id')->translatedFormat('d F Y') }}<br>Ketua Program Studi
                <div class="sign-space"></div>
                <strong>________________________</strong>
            </td>
        </tr>
    </table>
</body>
</html>
