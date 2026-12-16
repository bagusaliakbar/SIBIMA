<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Data Alumni SIBIMA</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #1e293b; margin: 18px; }
        .kop { width: 100%; border-bottom: 3px solid #0f172a; padding-bottom: 8px; margin-bottom: 12px; }
        .kop td { vertical-align: middle; }
        .title { text-align: center; font-size: 13px; font-weight: bold; text-transform: uppercase; margin: 8px 0 4px; }
        .subtitle { text-align: center; font-size: 9.5px; color: #475569; margin-bottom: 12px; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.data th, table.data td { border: 1px solid #cbd5e1; padding: 4px 6px; }
        table.data th { background: #f1f5f9; font-weight: bold; text-align: left; }
        .tc { text-align: center; }
    </style>
</head>
<body>
    <table class="kop">
        <tr>
            <td style="width: 64px;">
                @if(extension_loaded('gd') && file_exists(public_path('logo_unsub.png')))
                    <img src="{{ public_path('logo_unsub.png') }}" alt="UNSUB" style="width: 54px; height: auto;">
                @endif
            </td>
            <td style="text-align: center;">
                <div style="font-size: 12px; font-weight: bold;">UNIVERSITAS SUBANG</div>
                <div style="font-size: 13px; font-weight: bold;">FAKULTAS ILMU KOMPUTER</div>
                <div style="font-size: 9px; color: #475569;">Sistem Informasi Bimbingan Mahasiswa (SIBIMA)</div>
            </td>
            <td style="width: 64px;"></td>
        </tr>
    </table>

    <div class="title">Laporan Direktori &amp; Pelacakan Karier Alumni</div>
    <div class="subtitle">
        Dicetak: {{ $generatedAt->translatedFormat('d F Y H:i') }} WIB |
        Total: {{ $kpis['total_alumni'] }} Alumni |
        Keterserapan: {{ $kpis['absorption_rate'] }}% |
        Rata-rata Masa Tunggu: {{ $kpis['avg_waiting_months'] }} Bulan
    </div>

    <table class="data">
        <thead>
            <tr>
                <th class="tc" style="width: 28px;">No</th>
                <th>NIM</th>
                <th>Nama Lengkap</th>
                <th>Program Studi</th>
                <th class="tc">Lulus</th>
                <th class="tc">IPK</th>
                <th>Status Karier</th>
                <th>Perusahaan / Jabatan</th>
                <th>Kota</th>
            </tr>
        </thead>
        <tbody>
            @forelse($alumniList as $idx => $item)
                <tr>
                    <td class="tc">{{ $idx + 1 }}</td>
                    <td>{{ $item->nim }}</td>
                    <td>{{ $item->name }}</td>
                    <td>{{ $item->study_program ?? '-' }}</td>
                    <td class="tc">{{ $item->graduation_year ?? '-' }}</td>
                    <td class="tc">{{ $item->gpa !== null ? number_format((float) $item->gpa, 2) : '-' }}</td>
                    <td>{{ $item->statusLabel() }}</td>
                    <td>{{ trim(($item->job_title ?? '') . ($item->company_name ? ' - ' . $item->company_name : ''), ' -') ?: '-' }}</td>
                    <td>{{ $item->current_city ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="tc">Belum ada data alumni.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
