<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Logbook Kegiatan MBKM - {{ $registration->student?->identifier }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #1e293b; line-height: 1.4; }
        .header { text-align: center; border-bottom: 2px solid #0f172a; padding-bottom: 8px; margin-bottom: 12px; }
        .header h1 { font-size: 13px; margin: 0; text-transform: uppercase; }
        .header p { font-size: 9.5px; margin: 3px 0 0; color: #475569; }
        table.meta { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        table.meta td { padding: 2px 5px; vertical-align: top; }
        table.meta td.label { width: 165px; font-weight: bold; color: #334155; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.data th, table.data td { border: 1px solid #94a3b8; padding: 6px 6px; vertical-align: top; }
        table.data th { background: #f1f5f9; font-size: 8.5px; text-transform: uppercase; text-align: center; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .sign-cell { height: 28px; }
        .sign-grid { width: 100%; margin-top: 26px; page-break-inside: avoid; }
        .sign-grid td { width: 33.33%; text-align: center; vertical-align: top; }
        .sign-space { height: 52px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Logbook Kegiatan MBKM / Praktik Kerja</h1>
        <p>Fakultas Ilmu Komputer &mdash; Universitas Subang</p>
    </div>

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
            <td>: {{ $registration->partner_name }}{{ $registration->partner_location ? ' (' . $registration->partner_location . ')' : '' }}</td>
        </tr>
        <tr>
            <td class="label">Periode Akademik</td>
            <td>: {{ $registration->academicPeriod?->name ?? '-' }}</td>
            <td class="label">Judul / Posisi Kegiatan</td>
            <td>: {{ $registration->activity_title }}</td>
        </tr>
        <tr>
            <td class="label">Dosen Pembimbing 1</td>
            <td>: {{ $registration->supervisor?->name ?? '-' }}</td>
            <td class="label">Pembimbing 2 (Dosen/Mitra)</td>
            <td>: {{ $registration->second_supervisor_name }}</td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width: 26px;">No</th>
                <th style="width: 72px;">Tanggal</th>
                <th style="width: 55px;">Jam Mulai</th>
                <th style="width: 55px;">Jam Selesai</th>
                <th style="width: 52px;">Durasi (Jam)</th>
                <th>Penjelasan Kegiatan</th>
                <th style="width: 78px;">TTD Mahasiswa</th>
                <th style="width: 78px;">TTD Pembimbing 1</th>
                <th style="width: 82px;">TTD Pembimbing 2 / Mitra</th>
            </tr>
        </thead>
        <tbody>
            @forelse($registration->logbooks as $idx => $log)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="text-center">{{ $log->log_date?->format('d/m/Y') ?? '-' }}</td>
                    <td class="text-center">{{ $log->start_time ?? '-' }}</td>
                    <td class="text-center">{{ $log->end_time ?? '-' }}</td>
                    <td class="text-center">{{ number_format((float) $log->hours, 2) }}</td>
                    <td>{{ $log->activity_summary }}</td>
                    <td class="sign-cell"></td>
                    <td class="sign-cell"></td>
                    <td class="sign-cell"></td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center">Belum ada catatan logbook kegiatan.</td>
                </tr>
            @endforelse
            <tr>
                <td colspan="4" class="text-right"><strong>Total Durasi Jam</strong></td>
                <td class="text-center"><strong>{{ number_format($totalHours, 2) }}</strong></td>
                <td colspan="4"></td>
            </tr>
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
                Mengetahui,<br>Dosen Pembimbing 1
                <div class="sign-space"></div>
                <strong>{{ $registration->supervisor?->name ?? '________________________' }}</strong>
            </td>
            <td>
                Subang, {{ now()->locale('id')->translatedFormat('d F Y') }}<br>Dosen Pembimbing 2 / Mitra
                <div class="sign-space"></div>
                <strong>{{ $registration->second_supervisor_name !== '-' ? $registration->second_supervisor_name : '________________________' }}</strong>
            </td>
        </tr>
    </table>
</body>
</html>
