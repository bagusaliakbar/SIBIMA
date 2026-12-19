<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Audit Perkuliahan LMS (AMI)</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; }
        h1 { font-size: 15px; margin: 0 0 4px 0; color: #0f172a; }
        .meta { font-size: 10px; color: #475569; margin-bottom: 12px; }
        .kpi-row { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .kpi-row td { border: 1px solid #cbd5e1; padding: 6px 8px; background: #f8fafc; width: 25%; }
        .kpi-label { font-size: 9px; color: #64748b; text-transform: uppercase; }
        .kpi-val { font-size: 13px; font-weight: bold; color: #0f172a; margin-top: 2px; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th, table.data td { border: 1px solid #cbd5e1; padding: 5px 6px; text-align: left; }
        table.data th { background: #1e293b; color: #ffffff; font-size: 9px; text-transform: uppercase; }
        .center { text-align: center !important; }
        .badge-ok { color: #065f46; font-weight: bold; }
        .badge-warn { color: #92400e; font-weight: bold; }
        .badge-bad { color: #9f1239; font-weight: bold; }
    </style>
</head>
<body>
    <h1>Laporan Audit Perkuliahan E-Learning (LMS Unsub) — AMI</h1>
    <div class="meta">
        Periode: <strong>{{ $selectedPeriod?->name ?? 'Semua Periode' }}</strong> &middot;
        Dicetak: {{ $generatedAt->translatedFormat('d M Y H:i') }} WIB
    </div>

    <table class="kpi-row">
        <tr>
            <td><div class="kpi-label">Kelas Diaudit</div><div class="kpi-val">{{ $kpis['courses_audited'] }}</div></td>
            <td><div class="kpi-label">Rata-rata Kelengkapan</div><div class="kpi-val">{{ $kpis['avg_completeness'] }}%</div></td>
            <td><div class="kpi-label">Kelas Lengkap (&ge;75%)</div><div class="kpi-val">{{ $kpis['complete_courses'] }}</div></td>
            <td><div class="kpi-label">Perlu Lengkapi (&lt;50%)</div><div class="kpi-val">{{ $kpis['needs_attention_courses'] }}</div></td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th class="center">No</th>
                <th>Mata Kuliah</th>
                <th>Dosen Pengampu</th>
                <th class="center">Mhs (Aktif/Total)</th>
                <th class="center">Pertemuan Terisi</th>
                <th class="center">Materi</th>
                <th class="center">Tugas/Kuis</th>
                <th class="center">Skor</th>
                <th class="center">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($audits as $idx => $audit)
                @php
                    $teachers = collect($audit->teachers ?? [])->pluck('fullname')->filter()->implode(', ');
                    $cls = $audit->completeness_score >= 75 ? 'badge-ok' : ($audit->completeness_score >= 50 ? 'badge-warn' : 'badge-bad');
                @endphp
                <tr>
                    <td class="center">{{ $idx + 1 }}</td>
                    <td>
                        <strong>{{ $audit->fullname }}</strong><br>
                        <span style="color:#64748b;font-size:8px;">{{ $audit->shortname ?: '-' }}</span>
                    </td>
                    <td>{{ $teachers !== '' ? $teachers : '-' }}</td>
                    <td class="center">{{ $audit->active_student_count }}/{{ $audit->student_count }}</td>
                    <td class="center">{{ $audit->filled_section_count }}/{{ $audit->section_count }}</td>
                    <td class="center">{{ $audit->resource_count }}</td>
                    <td class="center">{{ $audit->assignment_count }} / {{ $audit->quiz_count }}</td>
                    <td class="center {{ $cls }}">{{ $audit->completeness_score }}%</td>
                    <td class="center {{ $cls }}">{{ $audit->status_label }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="center">Belum ada data audit kelas LMS pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
