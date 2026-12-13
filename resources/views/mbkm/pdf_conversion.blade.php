<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Lembar Konversi SKS MBKM - {{ $registration->student?->identifier }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; line-height: 1.45; }
        .header { text-align: center; border-bottom: 2px solid #0f172a; padding-bottom: 10px; margin-bottom: 16px; }
        .header h1 { font-size: 14px; margin: 0; text-transform: uppercase; }
        .header p { font-size: 10px; margin: 3px 0 0; color: #475569; }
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
    <div class="header">
        <h1>Lembar Penilaian &amp; Konversi SKS MBKM / Praktik Kerja</h1>
        <p>Fakultas Ilmu Komputer — Universitas Subang</p>
    </div>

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
